<?php
// =============================
// Change Password Page
// =============================
// Allows a logged-in user to change their password securely
// =============================

require_once 'includes/auth.php';    // Auth/session helpers
require_once 'includes/functions.php';
require_once 'includes/db.php';
require_once 'models/User.php';      // User model
ensure_session_started();

// Redirect to login if not logged in
require_login();

// -----------------------------
// Initialize DB and User
// -----------------------------
$db = get_database_connection();
$user = new User($db);
$user->getById(get_user_id());
// NOTE: The User model should set $user->password in getById for password_verify to work

// -----------------------------
// Form Variables
// -----------------------------
$current_password = $new_password = $confirm_password = '';
$current_password_err = $new_password_err = $confirm_password_err = '';
$update_err = '';

// -----------------------------
// Handle Form Submission
// -----------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate current password
    if (empty(trim($_POST["current_password"]))) {
        $current_password_err = "الرجاء إدخال كلمة المرور الحالية.";
    } else {
        $current_password = trim($_POST["current_password"]);
        // Verify current password
        if (!password_verify($current_password, $user->password)) {
            $current_password_err = "كلمة المرور الحالية غير صحيحة.";
        }
    }

    // Validate new password
    if (empty(trim($_POST["new_password"]))) {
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
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "الرجاء تأكيد كلمة المرور الجديدة.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($new_password_err) && ($new_password != $confirm_password)) {
            $confirm_password_err = "كلمتا المرور غير متطابقتين.";
        }
    }

    // If no errors, update password
    if (empty($current_password_err) && empty($new_password_err) && empty($confirm_password_err)) {
        if ($user->updatePassword($new_password)) {
            $_SESSION['success'] = "تم تحديث كلمة المرور بنجاح.";
            header("location: profile.php");
            exit();
        } else {
            $update_err = "حدث خطأ أثناء تحديث كلمة المرور. يرجى المحاولة مرة أخرى لاحقاً.";
        }
    }
}

// -----------------------------
// Page Title & Header
// -----------------------------
$page_title = "تغيير كلمة المرور";
include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">تغيير كلمة المرور</h4>
                </div>
                <div class="card-body">
                    <?php 
                    // Display success message
                    if (isset($_SESSION['success'])) {
                        echo '<div class="alert alert-success">' . safe_output($_SESSION['success']) . '</div>';
                        unset($_SESSION['success']);
                    }
                    // Display error message
                    if (!empty($update_err)) {
                        echo '<div class="alert alert-danger">' . safe_output($update_err) . '</div>';
                    }
                    ?>
                    <form action="<?php echo safe_url($_SERVER["PHP_SELF"]); ?>" method="post">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">كلمة المرور الحالية</label>
                            <input type="password" class="form-control <?php echo (!empty($current_password_err)) ? 'is-invalid' : ''; ?>" 
                                   id="current_password" name="current_password">
                            <?php if (!empty($current_password_err)) echo '<div class="invalid-feedback">' . safe_output($current_password_err) . '</div>'; ?>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">كلمة المرور الجديدة</label>
                            <input type="password" class="form-control <?php echo (!empty($new_password_err)) ? 'is-invalid' : ''; ?>" 
                                   id="new_password" name="new_password">
                            <?php if (!empty($new_password_err)) echo '<div class="invalid-feedback">' . safe_output($new_password_err) . '</div>'; ?>
                            <div class="form-text">يجب أن تتكون كلمة المرور من 8 أحرف على الأقل وتحتوي على حرف كبير وحرف صغير ورقم ورمز خاص.</div>
                        </div>
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">تأكيد كلمة المرور الجديدة</label>
                            <input type="password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>" 
                                   id="confirm_password" name="confirm_password">
                            <?php if (!empty($confirm_password_err)) echo '<div class="invalid-feedback">' . safe_output($confirm_password_err) . '</div>'; ?>
                        </div>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fas fa-save me-1"></i> حفظ التغييرات
                            </button>
                            <a href="profile.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i> إلغاء
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?>
