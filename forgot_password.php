<?php
// =============================
// Forgot Password Page
// =============================
// Allows a user to request a password reset link
// =============================

// -----------------------------
// Session & Includes
// -----------------------------
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
require_once "includes/path_utils.php";
// Add PHPMailer
require_once __DIR__ . '/vendor/autoload.php';

ensure_session_started();

// -----------------------------
// DB Connection
// -----------------------------
$mysqli = get_database_connection();

// -----------------------------
// Form Variables
// -----------------------------
$email = "";
$email_err = "";
$success_msg = "";

// -----------------------------
// Handle Form Submission
// -----------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate email
    if (empty(trim($_POST["email"]))) {
        $email_err = "الرجاء إدخال البريد الإلكتروني.";
    } else {
        $email = trim($_POST["email"]);
        // Check if email exists
        $sql = "SELECT id, username FROM users WHERE email = :email";
        try {
            $stmt = $mysqli->prepare($sql);
            $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            if ($stmt->execute()) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($user) {
                    // Generate a secure token and expiration time in UTC
                    $token = bin2hex(random_bytes(32));
                    $original_timezone = date_default_timezone_get();
                    date_default_timezone_set('UTC');
                    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    date_default_timezone_set($original_timezone);
                    // Store token in database
                    $update_sql = "UPDATE users SET reset_token = :token, reset_expires = :expires WHERE email = :email";
                    $update_stmt = $mysqli->prepare($update_sql);
                    $update_stmt->bindParam(':token', $token, PDO::PARAM_STR);
                    $update_stmt->bindParam(':expires', $expires, PDO::PARAM_STR);
                    $update_stmt->bindParam(':email', $email, PDO::PARAM_STR);
                    if ($update_stmt->execute()) {
                        // Build reset link with absolute URL
                        $reset_link = get_base_url(true) . "reset_password.php?token=" . $token;
                        // Send email using PHPMailer
                        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                        try {
                            $mail->isSMTP();
                            $mail->Host = 'smtp.gmail.com';
                            $mail->SMTPAuth = true;
                            $mail->Username = 'bookswap379@gmail.com';
                            $mail->Password = 'ieecfqoenapeswnt';
                            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                            $mail->Port = 587;
                            $mail->CharSet = 'UTF-8';
                            $mail->setFrom('bookswap379@gmail.com', 'BookSwap');
                            $mail->addAddress($email, $user['username']);
                            $mail->isHTML(true);
                            $mail->Subject = 'إعادة تعيين كلمة المرور - BookSwap';
                            $mail->Body = '<p>مرحباً ' . htmlspecialchars($user['username']) . ',</p>' .
                                '<p>لقد طلبت إعادة تعيين كلمة المرور الخاصة بك. اضغط على الرابط أدناه لإعادة تعيين كلمة المرور:</p>' .
                                '<p><a href="' . htmlspecialchars($reset_link) . '">' . htmlspecialchars($reset_link) . '</a></p>' .
                                '<p>إذا لم تطلب ذلك، يمكنك تجاهل هذه الرسالة.</p>';
                            $mail->AltBody = "مرحباً " . $user['username'] . ",\n\nلقد طلبت إعادة تعيين كلمة المرور الخاصة بك. استخدم الرابط التالي:\n" . $reset_link . "\nإذا لم تطلب ذلك، يمكنك تجاهل هذه الرسالة.";
                            $mail->send();
                        } catch (Exception $e) {
                            error_log('Mail error: ' . $mail->ErrorInfo);
                        }
                    }
                }
                // Always show the same message for security
                $success_msg = "إذا كان البريد الإلكتروني مسجلاً، فسيصلك رابط إعادة تعيين كلمة المرور.";
            } else {
                $success_msg = "عذراً، حدث خطأ ما. يرجى المحاولة مرة أخرى لاحقاً.";
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $success_msg = "عذراً، حدث خطأ ما. يرجى المحاولة مرة أخرى لاحقاً.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نسيت كلمة المرور - BookSwap</title>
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
                        <img src="assets/images/logo.png" alt="BookSwap Logo" class="logo">
                    </a>
                </div>
                <div class="card">
                    <div class="card-header bg-primary text-white text-center py-3">
                        <h4 class="mb-0">إعادة تعيين كلمة المرور</h4>
                    </div>
                    <div class="card-body p-4">
                        <?php 
                        if (!empty($success_msg)) {
                            echo '<div class="alert alert-success">' . $success_msg . '</div>';
                        }
                        ?>
                        <p class="text-muted mb-4">أدخل بريدك الإلكتروني وسنرسل لك رابطاً لإعادة تعيين كلمة المرور الخاصة بك.</p>
                        
                        <form action="<?php echo safe_url($_SERVER["PHP_SELF"]); ?>" method="post">
                            <div class="mb-3">
                                <label for="email" class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
                                <input type="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" 
                                       id="email" name="email" value="<?php echo safe_form_value($email); ?>">
                                <div class="invalid-feedback"><?php echo $email_err; ?></div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">إرسال رابط إعادة التعيين</button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-3">
                            <p class="mb-0">تذكرت كلمة المرور؟ <a href="login.php">تسجيل الدخول</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
