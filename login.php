<?php
/**
 * Login Page
 * Handles user authentication and login functionality
 */

// =============================
// Session & Includes
// =============================
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';
require_once 'models/User.php';
require_once 'includes/path_utils.php';
ensure_session_started();

// =============================
// Redirect if already logged in
// =============================
redirect_if_logged_in();

// =============================
// Form Variables
// =============================
$email = $password = '';
$email_err = $password_err = $login_err = '';

// =============================
// Rate Limiting: Block after 5 failed attempts for 15 minutes
// =============================
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = [];
}
if (!isset($_SESSION['login_attempts'][$ip])) {
    $_SESSION['login_attempts'][$ip] = ['count' => 0, 'last' => 0, 'blocked_until' => 0];
}
$attempt = &$_SESSION['login_attempts'][$ip];
if ($attempt['blocked_until'] > time()) {
    $login_err = 'تم حظر تسجيل الدخول مؤقتاً بسبب محاولات فاشلة متكررة. الرجاء المحاولة بعد 15 دقيقة.';
} else {
    // =============================
    // Handle Form Submission
    // =============================
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        // Validate CSRF token
        if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit();
            }
            die('Invalid CSRF token');
        }
        // Validate email
        if (empty(trim($_POST["email"]))) {
            $email_err = "الرجاء إدخال البريد الإلكتروني.";
        } else {
            $email = trim($_POST["email"]);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email_err = "البريد الإلكتروني غير صحيح.";
            }
        }
        // Validate password
        if (empty(trim($_POST["password"]))) {
            $password_err = "الرجاء إدخال كلمة المرور.";
        } else {
            $password = trim($_POST["password"]);
        }
        // Validate credentials
        if (empty($email_err) && empty($password_err)) {
            try {
                // Create database connection
                $db = get_database_connection();
                // Initialize user object
                $user = new User($db);
                // Check if email exists
                $user->email = $email;
                if ($user->emailExists()) {
                    // Verify password
                    if (password_verify($password, $user->password)) {
                        // Reset failed attempts on success
                        $attempt = ['count' => 0, 'last' => 0, 'blocked_until' => 0];
                        // Password is correct, ensure session is started
                        ensure_session_started();
                        // Store data in session variables
                        $_SESSION["user_id"] = $user->id;
                        $_SESSION["username"] = $user->username;
                        $_SESSION["is_admin"] = $user->is_admin;
                        $_SESSION["city_id"] = $user->city_id;
                        // Store profile image in session if exists
                        if (!empty($user->profile_image)) {
                            $_SESSION["profile_image"] = $user->profile_image;
                        }
                        // Set success message
                        set_flash_message('success', 'تم تسجيل الدخول بنجاح!');
                        
                        // Show safety disclaimer only if not acknowledged in last 24 hours (check DB value)
                        $show_disclaimer = true;
                        if (!empty($user->safety_disclaimer_acknowledged_at)) {
                            $last_ack = strtotime($user->safety_disclaimer_acknowledged_at);
                            if ($last_ack && (time() - $last_ack) < 259200) {
                                $show_disclaimer = false;
                            }
                        }
                        if ($show_disclaimer) {
                            $_SESSION['show_safety_disclaimer'] = true;
                        } else {
                            unset($_SESSION['show_safety_disclaimer']);
                        }
                        
                        $redirect_url = rtrim(BASE_URL, '/') . '/index.php';
                        if ($is_ajax) {
                            header('Content-Type: application/json');
                            echo json_encode(['success' => true, 'redirect' => $redirect_url]);
                            exit();
                        }
                        // Redirect to index.php after successful login
                        // Clear any redirect URL that might be in session
                        if (isset($_SESSION['redirect_url'])) {
                            unset($_SESSION['redirect_url']);
                        }
                        header("Location: " . $redirect_url);
                        exit();
                    } else {
                        // Password is not valid
                        $attempt['count']++;
                        $attempt['last'] = time();
                        if ($attempt['count'] >= 5) {
                            $attempt['blocked_until'] = time() + 15 * 60;
                        }
                        $login_err = "البريد الإلكتروني أو كلمة المرور غير صحيحة.";
                    }
                } else {
                    // Email doesn't exist
                    $attempt['count']++;
                    $attempt['last'] = time();
                    if ($attempt['count'] >= 5) {
                        $attempt['blocked_until'] = time() + 15 * 60;
                    }
                    $login_err = "البريد الإلكتروني أو كلمة المرور غير صحيحة.";
                }
            } catch (Exception $e) {
                error_log('Login error: ' . $e->getMessage());
                $login_err = "حدث خطأ أثناء تسجيل الدخول. يرجى المحاولة مرة أخرى.";
            }
        }
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'email_err' => $email_err,
                'password_err' => $password_err,
                'login_err' => $login_err
            ]);
            exit();
        }
    }
}

// =============================
// Page Title & Header
// =============================
$page_title = "تسجيل الدخول";
include_once 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center py-3">
                    <h4 class="mb-0">تسجيل الدخول</h4>
                </div>
                <div class="card-body p-4">
                    <?php 
                    if (!empty($login_err)) {
                        echo '<div class="alert alert-danger">' . safe_output($login_err) . '</div>';
                    }        
                    ?>
                    <form action="<?php echo safe_url($_SERVER["PHP_SELF"]); ?>" method="post" id="loginForm" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <div class="mb-3">
                            <label for="email" class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
                            <input type="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" 
                                   id="email" name="email" value="<?php echo safe_form_value($email); ?>" required>
                            <div class="invalid-feedback"><?php echo safe_output($email_err); ?></div>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">كلمة المرور <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" 
                                       id="password" name="password" required>
                                <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#password">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <div class="invalid-feedback"><?php echo safe_output($password_err); ?></div>
                            </div>
                        </div>
                        <div class="text-end mb-3">
                            <a href="forgot_password.php" class="text-decoration-none">نسيت كلمة المرور؟</a>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">تسجيل الدخول</button>
                        </div>
                        <div class="text-center mt-3">
                            <p class="mb-0">ليس لديك حساب؟ <a href="register.php">إنشاء حساب جديد</a></p>
                        </div>
                        <div class="text-center mt-4">
                            <p class="text-muted">أو سجل الدخول باستخدام</p>
                            <div class="d-flex justify-content-center gap-3">
                                <a href="#" class="btn btn-outline-primary">
                                    <i class="fab fa-google"></i> جوجل
                                </a>
                                <a href="#" class="btn btn-outline-primary">
                                    <i class="fab fa-facebook-f"></i> فيسبوك
                                </a>
                                <a href="#" class="btn btn-outline-primary">
                                    <i class="fab fa-twitter"></i> تويتر
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle password visibility
document.addEventListener('DOMContentLoaded', function() {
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
    const form = document.getElementById('loginForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            // Remove previous errors
            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            const alert = form.querySelector('.alert');
            if (alert) alert.remove();
            const formData = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    if (data.login_err) {
                        const msg = document.createElement('div');
                        msg.className = 'alert alert-danger';
                        msg.textContent = data.login_err;
                        form.prepend(msg);
                    }
                    if (data.email_err) {
                        const emailInput = document.getElementById('email');
                        emailInput.classList.add('is-invalid');
                        emailInput.nextElementSibling.textContent = data.email_err;
                    }
                    if (data.password_err) {
                        const passInput = document.getElementById('password');
                        passInput.classList.add('is-invalid');
                        passInput.parentElement.querySelector('.invalid-feedback').textContent = data.password_err;
                    }
                }
            })
            .catch(() => {
                const msg = document.createElement('div');
                msg.className = 'alert alert-danger';
                msg.textContent = 'حدث خطأ أثناء الاتصال بالخادم.';
                form.prepend(msg);
            });
        });
    }
});
</script>

<?php include_once 'includes/footer.php'; ?>
