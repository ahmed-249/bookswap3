<?php
// Start session for user state and CSRF
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";

ensure_session_started();

// Initialize database connection
$pdo = get_database_connection();

// Initialize variables for form and error handling
$new_password = $confirm_password = "";
$new_password_err = $confirm_password_err = "";
$token_err = "";
$error = "";

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Validate token from URL
if (empty(trim($_GET["token"] ?? ''))) {
    $token_err = "رابط إعادة تعيين كلمة المرور غير صالح أو منتهي الصلاحية.";
} else {
    $token = trim($_GET["token"]);
    // Token must be a valid hex string
    if (!ctype_xdigit($token)) {
        $token_err = "رابط إعادة تعيين كلمة المرور غير صالح.";
    } else {
        // Check token validity and expiration in DB
        $sql = "SELECT id, reset_expires, reset_token FROM users WHERE reset_token = :token AND reset_expires > UTC_TIMESTAMP()";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':token', $token, PDO::PARAM_STR);
            if ($stmt->execute()) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($user && hash_equals($user['reset_token'], $token)) {
                    $user_id = $user['id'];
                    // Handle form submission
                    if ($_SERVER["REQUEST_METHOD"] == "POST") {
                        // CSRF token validation
                        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                            $error = "رمز الحماية غير صالح. يرجى إعادة تحميل الصفحة والمحاولة مرة أخرى.";
                        } else {
                            // Validate new password
                            if (empty(trim($_POST["new_password"] ?? ''))) {
                                $new_password_err = "الرجاء إدخال كلمة المرور الجديدة.";
                            } elseif (strlen(trim($_POST["new_password"])) < 8 ||
                                !preg_match('/[A-Z]/', $_POST["new_password"]) ||
                                !preg_match('/[a-z]/', $_POST["new_password"]) ||
                                !preg_match('/[0-9]/', $_POST["new_password"]) ||
                                !preg_match('/[^a-zA-Z0-9]/', $_POST["new_password"])) {
                                $new_password_err = "يجب أن تتكون كلمة المرور من 8 أحرف على الأقل وتحتوي على حرف كبير وحرف صغير ورقم ورمز خاص.";
                            } else {
                                $new_password = trim($_POST["new_password"]);
                            }
                            // Validate confirm password
                            if (empty(trim($_POST["confirm_password"] ?? ''))) {
                                $confirm_password_err = "الرجاء تأكيد كلمة المرور.";
                            } else {
                                $confirm_password = trim($_POST["confirm_password"]);
                                if (empty($new_password_err) && ($new_password != $confirm_password)) {
                                    $confirm_password_err = "كلمتا المرور غير متطابقتين.";
                                }
                            }
                            // If no errors, update password in DB
                            if (empty($new_password_err) && empty($confirm_password_err)) {
                                $update_sql = "UPDATE users SET password = :password, reset_token = NULL, reset_expires = NULL WHERE id = :id";
                                try {
                                    $update_stmt = $pdo->prepare($update_sql);
                                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                                    $update_stmt->bindParam(':password', $hashed_password, PDO::PARAM_STR);
                                    $update_stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
                                    if ($update_stmt->execute()) {
                                        // Success: clear CSRF token and redirect
                                        unset($_SESSION['csrf_token']);
                                        $_SESSION['success_msg'] = "تم إعادة تعيين كلمة المرور بنجاح. يمكنك الآن تسجيل الدخول.";
                                        header("location: login.php");
                                        exit();
                                    } else {
                                        $error = "عذراً، حدث خطأ ما. يرجى المحاولة مرة أخرى لاحقاً.";
                                    }
                                } catch (PDOException $e) {
                                    $error = "عذراً، حدث خطأ ما. يرجى المحاولة مرة أخرى لاحقاً.";
                                }
                            }
                        }
                    }
                } else {
                    $token_err = "رابط إعادة تعيين كلمة المرور غير صالح أو منتهي الصلاحية.";
                }
            } else {
                $token_err = "عذراً، حدث خطأ ما. يرجى المحاولة مرة أخرى لاحقاً.";
            }
        } catch (PDOException $e) {
            $token_err = "عذراً، حدث خطأ ما. يرجى المحاولة مرة أخرى لاحقاً.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعادة تعيين كلمة المرور - BookSwap</title>
    <!-- Bootstrap RTL CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">

</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="text-center mb-4">
                    <a href="index.php">
                        <img src="assets/logo.png" alt="BookSwap Logo" class="logo">
                    </a>
                </div>
                <div class="card">
                    <div class="card-header bg-primary text-white text-center py-3">
                        <h4 class="mb-0">إعادة تعيين كلمة المرور</h4>
                    </div>
                    <div class="card-body p-4">
                        <?php 
                        if (!empty($token_err)) {
                            echo '<div class="alert alert-danger">' . $token_err . '</div>';
                        } else {
                        if (!empty($error)) {
                            echo '<div class="alert alert-danger">' . $error . '</div>';
                        }
                        ?>
                        <p class="text-muted mb-4">الرجاء إدخال كلمة المرور الجديدة.</p>
                        <form action="<?php echo safe_url($_SERVER["PHP_SELF"]) . '?token=' . urlencode($token); ?>" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo safe_output($csrf_token); ?>">
                            <div class="mb-3">
                                <label for="new_password" class="form-label">كلمة المرور الجديدة <span class="text-danger">*</span></label>
                                <div class="password-wrapper">
                                    <input type="password" class="form-control <?php echo (!empty($new_password_err)) ? 'is-invalid' : ''; ?>" 
                                           id="new_password" name="new_password">
                                    <i class="fas fa-eye-slash password-toggle" onclick="togglePassword('new_password')"></i>
                                    <div class="invalid-feedback"><?php echo $new_password_err; ?></div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">تأكيد كلمة المرور <span class="text-danger">*</span></label>
                                <div class="password-wrapper">
                                    <input type="password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>" 
                                           id="confirm_password" name="confirm_password">
                                    <i class="fas fa-eye-slash password-toggle" onclick="togglePassword('confirm_password')"></i>
                                    <div class="invalid-feedback"><?php echo $confirm_password_err; ?></div>
                                </div>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">تغيير كلمة المرور</button>
                            </div>
                        </form>
                        <div class="text-center mt-3">
                            <p class="mb-0">تذكرت كلمة المرور؟ <a href="login.php">تسجيل الدخول</a></p>
                        </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling;
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }
        }
    </script>
</body>
</html>
