<?php
/**
 * User Profile Page
 * Allows users to view and update their profile information,
 * including changing their password and editing profile details.
 */

// =============================
// Handle Profile Update (AJAX) EARLY EXIT
// =============================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['action']) && $_POST['action'] === 'update_profile' &&
    (
        (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (function_exists('is_ajax') && is_ajax())
    )
) {
    require_once 'includes/auth.php';
    require_once 'config/database.php';
    require_once 'includes/db.php';
    require_once 'models/User.php';
    require_once 'models/City.php';
    require_once 'includes/functions.php';
    $db = get_database_connection();
    $user_id = get_user_id();
    $json = ['success' => false, 'message' => '', 'field_errors' => []];
    try {
        if (!is_logged_in()) {
            $json['message'] = 'انتهت الجلسة. يرجى تسجيل الدخول مرة أخرى.';
            $json['redirect'] = 'login.php';
            json_response($json);
        }
        if (!verify_csrf('edit_profile')) {
            $json['message'] = 'رمز التحقق من النموذج غير صالح. يرجى تحديث الصفحة والمحاولة مرة أخرى.';
            json_response($json);
        }
        $userObj = new User($db);
        if (!$userObj->getById($user_id)) {
            $json['message'] = 'المستخدم غير موجود.';
            json_response($json);
        }
        $username = clean_input($_POST['username'] ?? '', 'string');
        $email = clean_input($_POST['email'] ?? '', 'email');
        $phone = clean_input($_POST['phone'] ?? '', 'string');
        $state_id = isset($_POST['state_id']) ? (int)$_POST['state_id'] : null;
        $city_id = isset($_POST['city_id']) ? (int)$_POST['city_id'] : null;
        if (!$username || strlen($username) < 3) {
            $json['field_errors']['username'] = 'اسم المستخدم يجب أن يكون على الأقل 3 أحرف';
        }
        if (!$email) {
            $json['field_errors']['email'] = 'يرجى إدخال بريد إلكتروني صحيح';
        } else {
            $stmt = $db->prepare('SELECT id FROM users WHERE email = :email AND id != :id');
            $stmt->execute([':email' => $email, ':id' => $user_id]);
            if ($stmt->rowCount() > 0) {
                $json['field_errors']['email'] = 'البريد الإلكتروني مسجل مسبقاً';
            }
        }
        if ($phone && !preg_match('/^0[1-9][0-9]{8}$/', $phone)) {
            $json['field_errors']['phone'] = 'يرجى إدخال رقم هاتف صحيح (10 أرقام)';
        }
        if ($state_id) {
            // Validate state exists
            $stateObj = new State($db);
            $stateObj->id = $state_id;
            if (!$stateObj->readOne()) {
                $json['field_errors']['state_id'] = 'الولاية غير صالحة';
            }
        }
        if ($city_id) {
            $cityObj = new City($db);
            $cityObj->id = $city_id;
            if (!$cityObj->readOne() || ($state_id && $cityObj->state_id != $state_id)) {
                $json['field_errors']['city_id'] = 'المدينة غير صالحة أو لا تتبع الولاية المختارة';
            }
        }
        $profile_image_path = $userObj->profile_image;
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'assets/profiles/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $filename = $_FILES['profile_image']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $_FILES['profile_image']['tmp_name']);
            finfo_close($finfo);
            if (!in_array($ext, $allowed_exts) || !in_array($mime_type, $allowed_mimes)) {
                $json['field_errors']['profile_image'] = 'نوع الملف غير مدعوم. يرجى تحميل صورة بصيغة JPG أو PNG أو GIF.';
            } elseif ($_FILES['profile_image']['size'] > 2 * 1024 * 1024) {
                $json['field_errors']['profile_image'] = 'حجم الصورة كبير جداً. الحد الأقصى 2 ميجابايت.';
            } else {
                $filename = 'profile_' . $user_id . '_' . time() . '.' . $ext;
                $target_path = $upload_dir . $filename;
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_path)) {
                    if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                        optimize_image($target_path, $target_path, 80, 400);
                    }
                    if ($profile_image_path && $profile_image_path !== 'assets/profiles/default.png' && file_exists($profile_image_path)) {
                        @unlink($profile_image_path);
                    }
                    $profile_image_path = $target_path;
                } else {
                    $json['field_errors']['profile_image'] = 'حدث خطأ أثناء تحميل الصورة. يرجى المحاولة مرة أخرى.';
                }
            }
        }
        if (!empty($json['field_errors'])) {
            $json['message'] = 'يرجى تصحيح الأخطاء أدناه.';
            json_response($json);
        }
        $userObj->username = $username;
        $userObj->email = $email;
        $userObj->phone = $phone;
        $userObj->city_id = $city_id;
        if ($profile_image_path !== $userObj->profile_image) {
            $userObj->updateProfileImage($profile_image_path);
        }
        if (!$userObj->update()) {
            $json['message'] = 'حدث خطأ أثناء تحديث البيانات. يرجى المحاولة مرة أخرى.';
            json_response($json);
        }
        $_SESSION['user_username'] = $username;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_phone'] = $phone;
        $_SESSION['city_id'] = $city_id;
        $_SESSION['profile_image'] = $profile_image_path;
        set_flash_message('success', 'تم التحديث بنجاح');
        $json['success'] = true;
        $json['reload'] = true;
        json_response($json);
    } catch (Exception $e) {
        $json['message'] = $e->getMessage();
        json_response($json);
    }
    exit;
}

// =============================
// Output Buffering & Includes
// =============================
ob_start();
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/db.php';
require_once 'models/User.php';
require_once 'models/City.php';
require_once 'includes/functions.php';

// Add State model class here
class State {
    private $conn;
    private $table_name = "states";

    public $id;
    public $name;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Fetch all states
    public function read() {
        $query = "SELECT id, name FROM " . $this->table_name . " ORDER BY name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Fetch a single state by ID
    public function readOne() {
        $query = "SELECT id, name FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $this->name = $row['name'];
            return true;
        }
        return false;
    }
}

// =============================
// Auth & DB
// =============================
require_login();
$db = get_database_connection();
$user_id = get_user_id();

// =============================
// Handle Password Change
// =============================
$current_password_err = $new_password_err = $confirm_password_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verify_csrf('password_change')) {
        set_flash_message('error', 'رمز التحقق من النموذج غير صالح. يرجى المحاولة مرة أخرى.');
        header('Location: profile.php');
        exit();
    }
    $current_password = trim($_POST['current_password'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    if (empty($current_password)) {
        $current_password_err = 'الرجاء إدخال كلمة المرور الحالية';
    }
    if (empty($new_password)) {
        $new_password_err = 'الرجاء إدخال كلمة المرور الجديدة';
    } elseif (strlen($new_password) < 8) {
        $new_password_err = 'يجب أن تتكون كلمة المرور من 8 أحرف على الأقل';
    }
    if (empty($confirm_password)) {
        $confirm_password_err = 'الرجاء تأكيد كلمة المرور الجديدة';
    } elseif ($new_password !== $confirm_password) {
        $confirm_password_err = 'كلمتا المرور غير متطابقتين';
    }
    if (empty($current_password_err) && empty($new_password_err) && empty($confirm_password_err)) {
        $userObj = new User($db);
        if ($userObj->getById($user_id)) {
            if (!empty($userObj->password) && password_verify($current_password, $userObj->password)) {
                if ($userObj->updatePassword($new_password)) {
                    set_flash_message('success', 'تم تحديث كلمة المرور بنجاح');
                    header('Location: profile.php');
                    exit();
                } else {
                    set_flash_message('error', 'حدث خطأ أثناء تحديث كلمة المرور. يرجى المحاولة مرة أخرى.');
                }
            } else {
                $current_password_err = 'كلمة المرور الحالية غير صحيحة';
            }
        } else {
            set_flash_message('error', 'لم يتم العثور على المستخدم');
        }
    }
}

// =============================
// Fetch User Data
// =============================
$userObj = new User($db);
$user = [];
if ($userObj->getById($user_id)) {
    $user = [
        'id' => $userObj->id,
        'username' => $userObj->username,
        'email' => $userObj->email,
        'phone' => $userObj->phone,
        'city_id' => $userObj->city_id,
        'profile_image' => $userObj->profile_image,
        'city_name' => $userObj->city_name,
        'state_name' => $userObj->state_name,
        'books_count' => $userObj->books_count,
    ];
} else {
    set_flash_message('error', 'لم يتم العثور على بيانات المستخدم');
    header('Location: index.php');
    exit();
}

// =============================
// Fetch States and Cities for Dropdowns
// =============================
$stateModel = new State($db);
$states = [];
$state_stmt = $stateModel->read();
while ($row = $state_stmt->fetch(PDO::FETCH_ASSOC)) {
    $states[] = [
        'id' => $row['id'],
        'name' => $row['name'],
    ];
}

// Determine user's state from city
$user_city_state_id = null;
if (!empty($user['city_id'])) {
    $cityModel = new City($db);
    $cityModel->id = $user['city_id'];
    if ($cityModel->readOne()) {
        $user_city_state_id = $cityModel->state_id;
    }
}

// Fetch cities for user's state
$cities = [];
if ($user_city_state_id) {
    $city_stmt = $cityModel->readByState($user_city_state_id);
    while ($row = $city_stmt->fetch(PDO::FETCH_ASSOC)) {
        $cities[] = [
            'id' => $row['id'],
            'city_name' => $row['name'],
            'display_name' => $row['name'],
        ];
    }
}

// =============================
// Fetch User's Book Count
// =============================
$book_count = $user['books_count'] ?? 0;

// =============================
// Page Header
// =============================
require_once 'includes/header.php';
?>


<div class="container py-5">
    <div class="row">
        <div class="col-lg-4 mb-4 mb-lg-0">
            <!-- Profile Card -->
            <div class="profile-card card mb-4">
                <div class="profile-bg"></div>
                <div class="card-body text-center position-relative">
                    <img src="<?php echo !empty($user['profile_image']) ? safe_url($user['profile_image']) : 'assets/profiles/default.png'; ?>" 
                         alt="صورة الملف الشخصي" 
                         class="profile-img rounded-circle img-thumbnail mb-3 img-150x150">
                    <h5 class="my-3 profile-username"><?php echo safe_output($user['username']); ?></h5>
                    <div class="info-list">
                        <p class="text-muted mb-1">
                            <i class="fas fa-envelope me-2"></i><?php echo safe_output($user['email']); ?>
                        </p>
                        <?php if (!empty($user['phone'])): ?>
                        <p class="text-muted mb-1">
                            <i class="fas fa-phone me-2"></i><?php echo safe_output($user['phone']); ?>
                        </p>
                        <?php endif; ?>
                        <?php if (!empty($user['city_name'])): ?>
                        <p class="text-muted mb-1">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            <?php 
                            echo safe_output($user['city_name']);
                            if (!empty($user['state_name'])) {
                                echo ' - ' . safe_output($user['state_name']);
                            }
                            ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    <div class="book-count">
                        <i class="fas fa-book me-2"></i>عدد الكتب المرفوعة: <?php echo $book_count; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <!-- Change Password Card -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <span class="section-title"><i class="fas fa-key me-2"></i>تغيير كلمة المرور</span>
                </div>
                <div class="card-body">
                    <?php display_flash_messages(); ?>
                    <form action="<?php echo safe_url($_SERVER['PHP_SELF']); ?>" method="post" class="needs-validation" novalidate>
                        <?php echo csrf_field('password_change'); ?>
                        <div class="mb-3">
                            <label for="current_password" class="form-label">كلمة المرور الحالية</label>
                            <div class="position-relative">
                                <input type="password" class="form-control <?php echo !empty($current_password_err) ? 'is-invalid' : ''; ?>" 
                                       id="current_password" name="current_password" required>
                                <button type="button" class="password-toggle" aria-label="إظهار كلمة المرور" onclick="togglePassword(this, 'current_password')">
                                    <i class="fa fa-eye"></i>
                                </button>
                                <div class="invalid-feedback">
                                    <?php echo $current_password_err ?: 'الرجاء إدخال كلمة المرور الحالية'; ?>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">كلمة المرور الجديدة</label>
                            <div class="position-relative">
                                <input type="password" class="form-control <?php echo !empty($new_password_err) ? 'is-invalid' : ''; ?>" 
                                       id="new_password" name="new_password" required minlength="8">
                                <button type="button" class="password-toggle" aria-label="إظهار كلمة المرور" onclick="togglePassword(this, 'new_password')">
                                    <i class="fa fa-eye"></i>
                                </button>
                                <div class="invalid-feedback">
                                    <?php echo $new_password_err ?: 'يجب أن تتكون كلمة المرور من 8 أحرف على الأقل'; ?>
                                </div>
                            </div>
                            <div class="form-text">يجب أن تتكون كلمة المرور من 8 أحرف على الأقل</div>
                        </div>
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">تأكيد كلمة المرور الجديدة</label>
                            <div class="position-relative">
                                <input type="password" class="form-control <?php echo !empty($confirm_password_err) ? 'is-invalid' : ''; ?>" 
                                       id="confirm_password" name="confirm_password" required>
                                <button type="button" class="password-toggle" aria-label="إظهار كلمة المرور" onclick="togglePassword(this, 'confirm_password')">
                                    <i class="fa fa-eye"></i>
                                </button>
                                <div class="invalid-feedback">
                                    <?php echo $confirm_password_err ?: 'الرجاء تأكيد كلمة المرور الجديدة'; ?>
                                </div>
                            </div>
                        </div>
                        <div class="d-grid">
                            <button type="submit" name="change_password" class="btn btn-primary">
                                <i class="fas fa-key me-1"></i> تغيير كلمة المرور
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <!-- Account Actions -->
            <div class="card account-actions">
                <div class="card-header bg-light">
                    <span class="section-title"><i class="fas fa-cog me-2"></i>إعدادات الحساب</span>
                </div>
                <div class="list-group list-group-flush">
                    <a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                        <span><i class="fas fa-user-edit me-2"></i>تعديل الملف الشخصي</span>
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <a href="my_books.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-book me-2"></i>كتبي</span>
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <a href="logout.php" class="list-group-item list-group-item-action text-danger d-flex justify-content-between align-items-center" 
                       onclick="return confirm('هل أنت متأكد من رغبتك في تسجيل الخروج؟');">
                        <span><i class="fas fa-sign-out-alt me-2"></i>تسجيل الخروج</span>
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
(function () {
    'use strict'
    
    // Fetch all the forms we want to apply custom Bootstrap validation styles to
    var forms = document.querySelectorAll('.needs-validation')
    
    // Loop over them and prevent submission
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            
            form.classList.add('was-validated')
        }, false)
    })
})()

// Toggle password visibility
function togglePassword(btn, inputId) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    icon.classList.toggle('fa-eye', !isHidden);
    icon.classList.toggle('fa-eye-slash', isHidden);
    btn.setAttribute('aria-label', isHidden ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
    input.focus();
}
</script>

<!-- Edit Profile Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title section-title" id="editProfileModalLabel"><i class="fas fa-user-edit me-2"></i>تعديل الملف الشخصي</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <form id="editProfileForm" enctype="multipart/form-data" method="post" autocomplete="off">
                <div class="modal-body">
                    <?php echo csrf_field('edit_profile'); ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="row mb-3">
                        <div class="col-md-4 text-center">
                            <div class="profile-img-upload mb-3">
                                <img src="<?php echo !empty($user['profile_image']) ? safe_url($user['profile_image']) : 'assets/profiles/default.png'; ?>" 
                                     class="rounded-circle img-thumbnail mb-2" 
                                     id="profileImagePreview" 
                                     class="img-150x150">
                                <div class="upload-btn-wrapper mt-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm">تغيير الصورة</button>
                                    <input type="file" name="profile_image" id="profileImageInput" accept="image/*">
                                </div>
                                <small class="text-muted d-block mt-2">JPG, PNG, GIF (الحد الأقصى 2 ميجابايت)</small>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="username" class="form-label">اسم المستخدم</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo safe_form_value($user['username']); ?>" required>
                                <div class="invalid-feedback">الرجاء إدخال اسم المستخدم</div>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">البريد الإلكتروني</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo safe_form_value($user['email']); ?>" required>
                                <div class="invalid-feedback">الرجاء إدخال بريد إلكتروني صحيح</div>
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label">رقم الهاتف</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>">
                            </div>
                            <div class="mb-3">
                                <label for="state_id" class="form-label">الولاية</label>
                                <select class="form-select" id="state_id" name="state_id">
                                    <option value="">اختر الولاية</option>
                                    <?php foreach ($states as $state): ?>
                                        <option value="<?php echo $state['id']; ?>" <?php echo ($state['id'] == $user_city_state_id) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($state['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="city_id" class="form-label">المدينة</label>
                                <select class="form-select" id="city_id" name="city_id" <?php if (!$user_city_state_id) echo 'disabled'; ?>>
                                    <option value="">اختر المدينة</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?php echo $city['id']; ?>" <?php echo ($city['id'] == $user['city_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($city['display_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary" id="saveProfileBtn">
                        <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                        حفظ التغييرات
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
?>

<script>
// Form validation and AJAX submission for edit profile
$(document).ready(function() {
    // Preview profile image when selected
    $('#profileImageInput').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#profileImagePreview').attr('src', e.target.result);
            }
            reader.readAsDataURL(file);
        }
    });

    // Handle form submission with AJAX
    $('#editProfileForm').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $submitBtn = $('#saveProfileBtn');
        const $spinner = $submitBtn.find('.spinner-border');
        const $buttonText = $submitBtn.contents().filter(function() {
            return this.nodeType === 3 && this.textContent.trim() !== '';
        });
        
        // Show loading state
        $spinner.removeClass('d-none');
        $buttonText.text('جاري الحفظ...');
        $submitBtn.prop('disabled', true);
        
        // Get form data
        const formData = new FormData($form[0]);
        
        // Send AJAX request
        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                try {
                    if (response.redirect) {
                        window.location.href = response.redirect;
                        return;
                    }
                    if (response.success && response.reload) {
                        window.location.reload();
                        return;
                    }
                    if (response.success) {
                        // fallback for legacy
                        window.location.reload();
                        return;
                    }
                    // Show field errors if present
                    if (response.field_errors) {
                        // Remove previous errors
                        $('#editProfileForm .is-invalid').removeClass('is-invalid');
                        $('#editProfileForm .invalid-feedback').text('');
                        // Set new errors
                        Object.keys(response.field_errors).forEach(function(field) {
                            const input = $('#editProfileForm [name="' + field + '"]');
                            input.addClass('is-invalid');
                            input.next('.invalid-feedback').text(response.field_errors[field]);
                        });
                    }
                    showAlert('danger', response.message || 'حدث خطأ ما. يرجى المحاولة مرة أخرى.');
                } catch (e) {
                    console.error('AJAX success handler error:', e);
                    showAlert('danger', 'حدث خطأ غير متوقع في معالجة الاستجابة. يرجى المحاولة مرة أخرى.');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', error, 'Response:', xhr.responseText);
                showAlert('danger', 'حدث خطأ في الاتصال بالخادم. يرجى المحاولة مرة أخرى.');
            },
            complete: function() {
                // Reset button state
                $spinner.addClass('d-none');
                $buttonText.text('حفظ التغييرات');
                $submitBtn.prop('disabled', false);
            }
        });
    });
    
    // Show alert message
    function showAlert(type, message) {
        const $alert = $(
            `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>`
        );
        
        // Remove any existing alerts
        $('.alert-dismissible').alert('close');
        
        // Add new alert
        $('.modal-body').prepend($alert);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $alert.alert('close');
        }, 5000);
    }
    
    // Reset form when modal is closed
    $('#editProfileModal').on('hidden.bs.modal', function() {
        // Reset form validation
        $(this).find('.is-invalid').removeClass('is-invalid');
        
        // Reset form to original values
        const $form = $('#editProfileForm');
        $form[0].reset();
        
        // Reset image preview
        $('#profileImagePreview').attr('src', '<?php echo !empty($user['profile_image']) ? htmlspecialchars($user['profile_image']) : 'assets/profiles/default.png'; ?>');
        // Refresh the page after modal is closed (if just saved)
        if (typeof window.profileJustSaved !== 'undefined' && window.profileJustSaved) {
            window.location.reload();
        }
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const stateSelect = document.getElementById('state_id');
    const citySelect = document.getElementById('city_id');
    if (stateSelect && citySelect) {
        stateSelect.addEventListener('change', function() {
            const stateId = this.value;
            citySelect.innerHTML = '<option value="">جاري التحميل...</option>';
            citySelect.disabled = true;
            if (stateId) {
                fetch('get_cities.php?state_id=' + stateId)
                    .then(response => response.json())
                    .then(cities => {
                        let options = '<option value="">اختر المدينة</option>';
                        if (cities && cities.length > 0) {
                            cities.forEach(city => {
                                options += `<option value="${city.id}">${city.name}</option>`;
                            });
                        }
                        citySelect.innerHTML = options;
                        citySelect.disabled = false;
                    })
                    .catch(() => {
                        citySelect.innerHTML = '<option value="">حدث خطأ في تحميل المدن</option>';
                        citySelect.disabled = true;
                    });
            } else {
                citySelect.innerHTML = '<option value="">اختر المدينة</option>';
                citySelect.disabled = true;
            }
        });
    }
});
</script>
