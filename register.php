<?php
/**
 * User Registration Page
 * Allows new users to register for BookSwap
 */

// =============================
// Includes & Redirects
// =============================
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';
require_once 'models/User.php';
ensure_session_started();
redirect_if_logged_in();

// =============================
// Check if registration is enabled
// =============================
if (!is_feature_enabled('enable_registration')) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>التسجيل معطل - BookSwap</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">

    </head>
    <body>
        <div class="disabled-container">
            <div class="disabled-card">
                <div class="disabled-icon">
                    <i class="fas fa-user-slash"></i>
                </div>
                <h1 class="mb-4">التسجيل معطل مؤقتاً</h1>
                <p class="lead mb-4">عذراً، التسجيل غير متاح حالياً. يرجى المحاولة لاحقاً.</p>
                <a href="index.php" class="btn btn-primary">
                    <i class="fas fa-home me-2"></i>العودة للصفحة الرئيسية
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// =============================
// Initialize Variables
// =============================
$username = $email = $phone = $city_id = '';
$username_err = $email_err = $phone_err = $password_err = $confirm_password_err = $city_err = '';
$states = [];
$cities = [];
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (!isset($_SESSION['register_attempts'])) {
    $_SESSION['register_attempts'] = [];
}
if (!isset($_SESSION['register_attempts'][$ip])) {
    $_SESSION['register_attempts'][$ip] = ['count' => 0, 'last' => 0, 'blocked_until' => 0];
}
$attempt = &$_SESSION['register_attempts'][$ip];
if ($attempt['blocked_until'] > time()) {
    die('تم حظر التسجيل مؤقتاً بسبب محاولات متكررة. الرجاء المحاولة بعد 15 دقيقة.');
}

// =============================
// Handle Registration Form Submission
// =============================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $attempt['count']++;
    $attempt['last'] = time();
    if ($attempt['count'] >= 5) {
        $attempt['blocked_until'] = time() + 15 * 60;
    }
    // CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        die('Invalid CSRF token');
    }
    // Username Validation
    if (empty(trim($_POST["username"]))) {
        $username_err = "الرجاء إدخال اسم المستخدم.";
    } else {
        $username = trim($_POST["username"]);
    }
    // Email Validation
    if (empty(trim($_POST["email"]))) {
        $email_err = "الرجاء إدخال البريد الإلكتروني.";
    } else {
        $email = trim($_POST["email"]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email_err = "البريد الإلكتروني غير صالح.";
        }
    }
    // Phone Validation
    if (empty(trim($_POST["phone"]))) {
        $phone_err = "الرجاء إدخال رقم الهاتف.";
    } else {
        $phone = trim($_POST["phone"]);
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        if (str_starts_with($phone, '00249')) {
            $phone = '0' . substr($phone, 5);
        } elseif (str_starts_with($phone, '+249')) {
            $phone = '0' . substr($phone, 4);
        }
        if (!preg_match("/^(09|01)[0-9]{8}$/", $phone)) {
            $phone_err = "رقم الهاتف غير صالح. الرجاء إدخال رقم سوداني صحيح (مثال: 0912345678 أو +24912345678)";
        }
    }
    // Password Validation
    if (empty(trim($_POST["password"]))) {
        $password_err = "الرجاء إدخال كلمة المرور.";
    } elseif (strlen(trim($_POST["password"])) < 8 ||
        !preg_match('/[A-Z]/', $_POST["password"]) ||
        !preg_match('/[a-z]/', $_POST["password"]) ||
        !preg_match('/[0-9]/', $_POST["password"]) ||
        !preg_match('/[^a-zA-Z0-9]/', $_POST["password"])) {
        $password_err = "يجب أن تتكون كلمة المرور من 8 أحرف على الأقل وتحتوي على حرف كبير وحرف صغير ورقم ورمز خاص.";
    } else {
        $password = trim($_POST["password"]);
    }
    // Confirm Password Validation
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "الرجاء تأكيد كلمة المرور.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password != $confirm_password)) {
            $confirm_password_err = "كلمتا المرور غير متطابقتين.";
        }
    }
    // City Validation
    if (empty(trim($_POST["city_id"] ?? ''))) {
        $city_err = "الرجاء اختيار المدينة.";
    } else {
        $city_id = trim($_POST["city_id"]);
    }
    // If no errors, proceed to register
    if (empty($username_err) && empty($email_err) && empty($phone_err) &&
        empty($password_err) && empty($confirm_password_err) && empty($city_err)) {
        $db = get_database_connection();
        $user = new User($db);
        $user->email = $email;
        if ($user->emailExists()) {
            $email_err = "البريد الإلكتروني مسجل مسبقاً.";
        } else {
            $user->username = $username;
            $user->password = $password;
            $user->phone = $phone;
            $user->city_id = $city_id;
            $user->is_admin = 0;
            if ($user->create()) {
                set_flash_message('success', 'تم التسجيل بنجاح! يمكنك الآن تسجيل الدخول.');
                header("location: login.php");
                exit();
            } else {
                set_flash_message('danger', 'حدث خطأ ما. الرجاء المحاولة مرة أخرى لاحقاً.');
            }
        }
    }
}

// =============================
// Fetch States and Cities for Dropdowns
// =============================
$db = get_database_connection();
$query = "SELECT * FROM states ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$states = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (isset($_POST['state_id']) && !empty($_POST['state_id'])) {
    $state_id = $_POST['state_id'];
    $query = "SELECT * FROM cities WHERE state_id = :state_id ORDER BY name";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':state_id', $state_id, PDO::PARAM_INT);
    $stmt->execute();
    $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle) {
        return substr($haystack, 0, strlen($needle)) === $needle;
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center py-3">
                    <h4 class="mb-0">إنشاء حساب جديد</h4>
                </div>
                <div class="card-body p-4">
                    <form action="<?php echo safe_url($_SERVER["PHP_SELF"]); ?>" method="post" id="registerForm" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">اسم المستخدم <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" 
                                   id="username" name="username" value="<?php echo safe_form_value($username); ?>">
                            <div class="invalid-feedback"><?php echo $username_err; ?></div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
                            <input type="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" 
                                   id="email" name="email" value="<?php echo safe_form_value($email); ?>">
                            <div class="invalid-feedback"><?php echo $email_err; ?></div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label">رقم الهاتف <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="tel" class="form-control <?php echo (!empty($phone_err)) ? 'is-invalid' : ''; ?>" 
                                       id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>" 
                                       placeholder="0912345678" pattern="(09|01)[0-9]{8}" maxlength="10">
                                <div class="invalid-feedback"><?php echo $phone_err; ?></div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">كلمة المرور <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" 
                                           id="password" name="password">
                                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <div class="invalid-feedback"><?php echo $password_err; ?></div>
                                </div>
                                <small class="text-muted">يجب أن لا تقل كلمة المرور عن 8 أحرف</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">تأكيد كلمة المرور <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>" 
                                           id="confirm_password" name="confirm_password">
                                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#confirm_password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <div class="invalid-feedback"><?php echo $confirm_password_err; ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="state_id" class="form-label">الولاية <span class="text-danger">*</span></label>
                                <select class="form-select" id="state_id" name="state_id">
                                    <option value="">اختر الولاية</option>
                                    <?php foreach ($states as $state): ?>
                                        <option value="<?php echo $state['id']; ?>" 
                                            <?php echo (isset($_POST['state_id']) && $_POST['state_id'] == $state['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($state['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="city_id" class="form-label">المدينة <span class="text-danger">*</span></label>
                                <select class="form-select <?php echo (!empty($city_err)) ? 'is-invalid' : ''; ?>" 
                                        id="city_id" name="city_id" disabled>
                                    <option value="">اختر المدينة</option>
                                    <?php if (!empty($cities) && !empty($_POST['state_id'])): ?>
                                        <?php foreach ($cities as $city): ?>
                                            <option value="<?php echo $city['id']; ?>" 
                                                <?php echo (isset($city_id) && $city_id == $city['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($city['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <option value="custom" class="text-primary fw-bold">مدينتي غير مدرجة</option>
                                </select>
                                <div class="invalid-feedback"><?php echo $city_err; ?></div>
                                
                                <!-- Manual city input (hidden by default) -->
                                <div id="manual_city_input" class="mt-2" style="display: none;">
                                    <div class="input-group">
                                        <input type="text" class="form-control" 
                                               id="custom_city_name" name="custom_city_name" 
                                               placeholder="أدخل اسم مدينتك" maxlength="50">
                                        <button class="btn btn-outline-secondary" type="button" id="add_city_btn">
                                            <i class="fas fa-plus"></i> إضافة
                                        </button>
                                    </div>
                                    <small class="text-muted">أدخل اسم مدينتك وسيتم إضافتها تلقائياً</small>
                                    <div id="city_add_status" class="mt-2"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-check mb-4">
                            <input class="form-check-input <?php echo (!empty($terms_err)) ? 'is-invalid' : ''; ?>" 
                                   type="checkbox" id="terms" name="terms" required>
                            <label class="form-check-label" for="terms">
                                أوافق على <a href="terms.php" target="_blank">شروط الاستخدام</a> و <a href="privacy.php" target="_blank">سياسة الخصوصية</a>
                            </label>
                            <div class="invalid-feedback">يجب الموافقة على الشروط والأحكام</div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">إنشاء الحساب</button>
                        </div>
                    </form>
                </div>
                <div class="card-footer text-center py-3">
                    <p class="mb-0">لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Load cities via AJAX when state is selected
function loadCities(stateId) {
    if (!stateId) return;
    
    const citySelect = document.getElementById('city_id');
    citySelect.innerHTML = '<option value="">جاري التحميل...</option>';
    citySelect.disabled = false; // Enable the city select
    
    fetch('get_cities.php?state_id=' + stateId)
        .then(response => response.json())
        .then(cities => {
            let options = '<option value="">اختر المدينة</option>';
            if (cities && cities.length > 0) {
                cities.forEach(city => {
                    options += `<option value="${city.id}">${city.name}</option>`;
                });
            }
            // Add the "My city is not listed" option
            options += '<option value="custom" class="text-primary fw-bold">مدينتي غير مدرجة</option>';
            citySelect.innerHTML = options;
        })
        .catch(error => {
            console.error('Error loading cities:', error);
            citySelect.innerHTML = '<option value="">حدث خطأ في تحميل المدن</option>';
            citySelect.disabled = true;
        });
}

// Toggle password visibility
const togglePasswordButtons = document.querySelectorAll('.toggle-password');
togglePasswordButtons.forEach(button => {
    button.addEventListener('click', function() {
        const targetId = this.getAttribute('data-target');
        const targetInput = document.querySelector(targetId);
        const icon = this.querySelector('i');
        
        if (targetInput.type === 'password') {
            targetInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            targetInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });
});

// Form validation
(function() {
    'use strict';
    
    // Fetch the form element
    const form = document.getElementById('registerForm');
    
    // Add event listener for form submission
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        form.classList.add('was-validated');
    }, false);
    
    // Phone number formatting
    const phoneInput = document.getElementById('phone');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            // Remove any non-digit characters
            let value = e.target.value.replace(/\D/g, '');
            
            // Ensure it starts with 09 or 01
            if (value.length === 1 && value !== '0') {
                value = '';
            } else if (value.length === 2 && !/^0[19]/.test(value)) {
                value = value[0];
            }
            
            // Limit to 10 digits
            if (value.length > 10) {
                value = value.substring(0, 10);
            }
            
            e.target.value = value;
        });
    }
})();

// Enable city dropdown when state is selected
document.addEventListener('DOMContentLoaded', function() {
    const stateSelect = document.getElementById('state_id');
    const citySelect = document.getElementById('city_id');
    const manualCityInput = document.getElementById('manual_city_input');
    const customCityName = document.getElementById('custom_city_name');
    const addCityBtn = document.getElementById('add_city_btn');
    const cityAddStatus = document.getElementById('city_add_status');
    
    if (stateSelect && citySelect) {
        stateSelect.addEventListener('change', function() {
            if (this.value) {
                // Load cities via AJAX without form submission
                loadCities(this.value);
                // Hide manual input when state changes
                manualCityInput.style.display = 'none';
                cityAddStatus.innerHTML = '';
            } else {
                // Disable city select if no state is selected
                citySelect.disabled = true;
                citySelect.innerHTML = '<option value="">اختر المدينة</option>';
                manualCityInput.style.display = 'none';
                cityAddStatus.innerHTML = '';
            }
        });
    }
    
    // Handle city selection change
    if (citySelect) {
        citySelect.addEventListener('change', function() {
            if (this.value === 'custom') {
                // Show manual city input
                manualCityInput.style.display = 'block';
                customCityName.focus();
                cityAddStatus.innerHTML = '';
            } else {
                // Hide manual city input
                manualCityInput.style.display = 'none';
                cityAddStatus.innerHTML = '';
            }
        });
    }
    
    // Handle add city button click
    if (addCityBtn) {
        addCityBtn.addEventListener('click', function() {
            const cityName = customCityName.value.trim();
            const stateId = stateSelect.value;
            
            if (!cityName) {
                cityAddStatus.innerHTML = '<div class="alert alert-warning">الرجاء إدخال اسم المدينة</div>';
                return;
            }
            
            if (!stateId) {
                cityAddStatus.innerHTML = '<div class="alert alert-warning">الرجاء اختيار الولاية أولاً</div>';
                return;
            }
            
            // Disable button and show loading
            addCityBtn.disabled = true;
            addCityBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإضافة...';
            cityAddStatus.innerHTML = '<div class="alert alert-info">جاري إضافة المدينة...</div>';
            
            // Send request to add city
            const formData = new FormData();
            formData.append('state_id', stateId);
            formData.append('city_name', cityName);
            
            fetch('add_city.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Add the new city to the select dropdown
                    const newOption = document.createElement('option');
                    newOption.value = data.city_id;
                    newOption.textContent = cityName;
                    newOption.selected = true;
                    
                    // Insert before the "custom" option
                    const customOption = citySelect.querySelector('option[value="custom"]');
                    citySelect.insertBefore(newOption, customOption);
                    
                    // Hide manual input
                    manualCityInput.style.display = 'none';
                    customCityName.value = '';
                    
                    // Show success message
                    cityAddStatus.innerHTML = `<div class="alert alert-success">تم إضافة المدينة "${cityName}" بنجاح!</div>`;
                    
                    // Clear status after 3 seconds
                    setTimeout(() => {
                        cityAddStatus.innerHTML = '';
                    }, 3000);
                } else {
                    cityAddStatus.innerHTML = `<div class="alert alert-danger">خطأ: ${data.error}</div>`;
                }
            })
            .catch(error => {
                console.error('Error adding city:', error);
                cityAddStatus.innerHTML = '<div class="alert alert-danger">حدث خطأ أثناء إضافة المدينة</div>';
            })
            .finally(() => {
                // Re-enable button
                addCityBtn.disabled = false;
                addCityBtn.innerHTML = '<i class="fas fa-plus"></i> إضافة';
            });
        });
    }
    
    // Handle Enter key in custom city input
    if (customCityName) {
        customCityName.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addCityBtn.click();
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>
