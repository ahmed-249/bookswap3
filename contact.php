<?php
// =============================
// Contact & Testimonials Page
// =============================
// Allows users to submit testimonials and contact messages
// =============================

// Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://unpkg.com 'unsafe-inline'; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://unpkg.com data:; script-src 'self' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://code.jquery.com https://unpkg.com 'unsafe-inline';");
if (defined('FORCE_HTTPS') && FORCE_HTTPS) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
}

require_once 'config/database.php'; // DB connection
require_once 'includes/auth.php';    // Auth/session helpers
require_once 'includes/functions.php'; // Utility functions
require_once 'includes/db.php';      // Database helper functions

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// =============================
// Check if testimonials are enabled
// =============================
if (!is_feature_enabled('enable_testimonials')) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>الآراء معطلة - BookSwap</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
        <style>
            .star-rating {
                direction: rtl;
                display: inline-flex;
                flex-direction: row-reverse;
                font-size: 2.2rem;
                gap: 0;
                user-select: none;
                position: relative;
            }
            .star-rating input[type="radio"] {
                display: none !important;
            }
            .star-rating label {
                color: #ddd !important;
                cursor: pointer;
                transition: color 0.2s, transform 0.2s;
                padding: 0 2px;
                margin: 0;
                position: relative;
                z-index: 1;
            }
            .star-rating label i {
                pointer-events: none;
            }
            .star-rating label:hover,
            .star-rating label:hover ~ label {
                color: #ffc107 !important;
                transform: scale(1.1) rotate(-8deg);
            }
            .star-rating input[type="radio"]:checked ~ label {
                color: #ffc107 !important;
                transform: scale(1.1) rotate(-8deg);
            }
            .star-rating input[type="radio"]:focus + label {
                outline: 2px solid #0d6efd;
                outline-offset: 2px;
            }
        </style>
    </head>
    <body>
        <div class="disabled-container">
            <div class="disabled-card">
                <div class="disabled-icon">
                    <i class="fas fa-comment-slash"></i>
                </div>
                <h1 class="mb-4">مشاركة الآراء معطلة مؤقتاً</h1>
                <p class="lead mb-4">عذراً، مشاركة الآراء غير متاحة حالياً. يرجى المحاولة لاحقاً.</p>
                <a href="index.php" class="btn btn-primary">
                    <i class="fas fa-home me-2"></i>العودة للصفحة الرئيسية
                </a>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Star rating hover/selection effect
            const ratingInputs = document.querySelectorAll('.star-rating input[type="radio"]');
            const ratingError = document.getElementById('ratingError');
            const form = document.getElementById('testimonialForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    let ratingChecked = false;
                    ratingInputs.forEach(input => { if (input.checked) ratingChecked = true; });
                    if (!ratingChecked) {
                        ratingError.style.display = 'block';
                        e.preventDefault();
                        e.stopPropagation();
                    } else {
                        ratingError.style.display = 'none';
                    }
                });
                ratingInputs.forEach(input => {
                    input.addEventListener('change', function() {
                        ratingError.style.display = 'none';
                    });
                });
            }
        });
        </script>
    </body>
    </html>
    <?php
    exit();
}

// -----------------------------
// Page Title
// -----------------------------
$page_title = "اتصل بنا - مشاركة آرائكم وتقييماتكم";

// -----------------------------
// Database Connection
// -----------------------------
$db = get_database_connection();

$success = '';
$errors = [];

// -----------------------------
// Check for Existing Testimonial
// -----------------------------
$existing_testimonial = null;
if (is_logged_in()) {
    try {
        $check_stmt = $db->prepare("SELECT * FROM testimonials WHERE user_id = :user_id");
        $check_stmt->execute([':user_id' => get_user_id()]);
        $existing_testimonial = $check_stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Error checking existing testimonial: ' . $e->getMessage());
    }
}

// -----------------------------
// Handle Form Submission
// -----------------------------
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (!isset($_SESSION['contact_attempts'])) {
    $_SESSION['contact_attempts'] = [];
}
if (!isset($_SESSION['contact_attempts'][$ip])) {
    $_SESSION['contact_attempts'][$ip] = ['count' => 0, 'last' => 0, 'blocked_until' => 0];
}
$attempt = &$_SESSION['contact_attempts'][$ip];
if ($attempt['blocked_until'] > time()) {
    die('تم حظر إرسال الرسائل مؤقتاً بسبب محاولات متكررة. الرجاء المحاولة بعد 15 دقيقة.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'رمز الحماية غير صالح. الرجاء إعادة تحميل الصفحة والمحاولة مجدداً.';
    }
    $attempt['count']++;
    $attempt['last'] = time();
    if ($attempt['count'] >= 5) {
        $attempt['blocked_until'] = time() + 15 * 60;
    }
    // Get form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rating = (int)($_POST['rating'] ?? 0);
    $testimonial = trim($_POST['testimonial'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $user_id = is_logged_in() ? get_user_id() : null;

    // Use extracted validation logic
    $validation_errors = validate_testimonial_input($_POST);
    $errors = array_merge($errors, $validation_errors);

    // If no errors, save to database
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            // Save or update testimonial
            if ($existing_testimonial) {
                // Update existing testimonial
                $testimonial_query = "UPDATE testimonials 
                                    SET name = :name, 
                                        email = :email, 
                                        rating = :rating, 
                                        testimonial = :testimonial,
                                        status = 'pending',
                                        updated_at = NOW()
                                    WHERE id = :id";
                $testimonial_stmt = $db->prepare($testimonial_query);
                $testimonial_stmt->execute([
                    ':id' => $existing_testimonial['id'],
                    ':name' => $name,
                    ':email' => $email,
                    ':rating' => $rating,
                    ':testimonial' => $testimonial
                ]);
                $success = 'شكراً لك! تم تحديث رأيك بنجاح وسيتم مراجعته قبل النشر.';
            } else {
                // Insert new testimonial
                $testimonial_query = "INSERT INTO testimonials 
                                    (user_id, name, email, rating, testimonial, status) 
                                    VALUES (:user_id, :name, :email, :rating, :testimonial, 'pending')";
                $testimonial_stmt = $db->prepare($testimonial_query);
                $testimonial_stmt->execute([
                    ':user_id' => $user_id,
                    ':name' => $name,
                    ':email' => $email,
                    ':rating' => $rating,
                    ':testimonial' => $testimonial
                ]);
                $success = 'شكراً لك! تم استلام رأيك بنجاح وسيتم مراجعته قبل النشر.';
            }
            // Save contact message if subject and message are provided
            if (!empty($subject) && !empty($message)) {
                $contact_query = "INSERT INTO contact_messages 
                                 (name, email, subject, message, ip_address, user_agent) 
                                 VALUES (:name, :email, :subject, :message, :ip, :ua)";
                $contact_stmt = $db->prepare($contact_query);
                $contact_stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':subject' => $subject,
                    ':message' => $message,
                    ':ip' => $_SERVER['REMOTE_ADDR'],
                    ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
                ]);
            }
            $db->commit();
            // Clear form if not logged in or if it's a new submission
            if (!is_logged_in() || !$existing_testimonial) {
                $_POST = [];
            } else {
                // Keep the updated values in the form
                $_POST['name'] = $name;
                $_POST['email'] = $email;
                $_POST['rating'] = $rating;
                $_POST['testimonial'] = $testimonial;
            }
        } catch (PDOException $e) {
            $db->rollBack();
            $errors[] = 'حدث خطأ أثناء حفظ البيانات. الرجاء المحاولة مرة أخرى لاحقاً.';
            error_log('Database error: ' . $e->getMessage());
        }
    }
}

// -----------------------------
// Get Approved Testimonials for Display
// -----------------------------
$testimonials = [];
try {
    $testimonials_query = "SELECT t.id, t.name, t.rating, t.testimonial, t.created_at, u.profile_image, u.username 
                          FROM testimonials t 
                          LEFT JOIN users u ON t.user_id = u.id 
                          WHERE t.status = 'approved' 
                          " . (is_logged_in() ? "AND (t.user_id != :user_id OR t.user_id IS NULL)" : "") . "
                          ORDER BY t.created_at DESC 
                          LIMIT 20";
    $testimonials_stmt = $db->prepare($testimonials_query);
    if (is_logged_in()) {
        $testimonials_stmt->bindValue(':user_id', get_user_id(), PDO::PARAM_INT);
    }
    $testimonials_stmt->execute();
    $testimonials = $testimonials_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Error fetching testimonials: ' . $e->getMessage());
}

// -----------------------------
// Pre-fill Form with Existing Testimonial Data
// -----------------------------
if ($existing_testimonial && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_POST['name'] = $existing_testimonial['name'];
    $_POST['email'] = $existing_testimonial['email'];
    $_POST['rating'] = $existing_testimonial['rating'];
    $_POST['testimonial'] = $existing_testimonial['testimonial'];
}

// -----------------------------
// Include Header
// -----------------------------
include_once 'includes/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="text-center mb-5">
                <h1 class="display-5 fw-bold mb-3">
                <i class="fas fa-comment-alt text-primary me-2"></i>
                <?php echo $existing_testimonial ? 'تعديل رأيك' : 'شاركنا رأيك'; ?>
            </h1>
                <p class="lead text-muted">
                <?php if ($existing_testimonial): ?>
                    يمكنك تحديث رأيك السابق أو تعديله. سيتم مراجعة التحديثات قبل النشر.
                <?php else: ?>
                    نقدّر ملاحظاتك واقتراحاتك لتحسين تجربتك معنا
                <?php endif; ?>
            </p>    </p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm mb-5">
                <div class="card-body p-4">
                    <form method="post" id="testimonialForm" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">الاسم بالكامل <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($_POST['name'] ?? (is_logged_in() && isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '')); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? (is_logged_in() && isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '')); ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">تقييمك لموقعنا <span class="text-danger">*</span></label>
                            <div class="star-rating modern-star-rating" id="starRating">
                                <input type="radio" id="star5" name="rating" value="5">
                                <label for="star5" title="5 نجوم"><i class="fas fa-star"></i></label>
                                <input type="radio" id="star4" name="rating" value="4">
                                <label for="star4" title="4 نجوم"><i class="fas fa-star"></i></label>
                                <input type="radio" id="star3" name="rating" value="3">
                                <label for="star3" title="3 نجوم"><i class="fas fa-star"></i></label>
                                <input type="radio" id="star2" name="rating" value="2">
                                <label for="star2" title="نجمتان"><i class="fas fa-star"></i></label>
                                <input type="radio" id="star1" name="rating" value="1">
                                <label for="star1" title="نجمة واحدة"><i class="fas fa-star"></i></label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="testimonial" class="form-label">رأيك <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="testimonial" name="testimonial" rows="4" required><?php echo htmlspecialchars($_POST['testimonial'] ?? ''); ?></textarea>
                            <div class="form-text">شاركنا تجربتك مع الموقع (200 كلمة كحد أقصى)</div>
                        </div>

                        <div class="mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="contactMe" name="contact_me">
                                <label class="form-check-label" for="contactMe">
                                    أود أن يتم التواصل معي بخصوص رأيي
                                </label>
                            </div>
                        </div>

                        <div id="contactFields" class="contact-fields-hidden">
                            <h5 class="mb-3">تفاصيل التواصل</h5>
                            <div class="mb-3">
                                <label for="subject" class="form-label">الموضوع</label>
                                <input type="text" class="form-control" id="subject" name="subject" 
                                       value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label for="message" class="form-label">رسالتك</label>
                                <textarea class="form-control" id="message" name="message" rows="4"><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane me-2"></i>إرسال الرأي
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>

<!-- Modern Star Rating CSS: placed at the very end for maximum priority -->
<style>
.star-rating.modern-star-rating { direction: rtl !important; display: inline-flex !important; flex-direction: row-reverse !important; font-size: 2.2rem !important; gap: 0 !important; user-select: none !important; position: relative !important; }
.star-rating.modern-star-rating input[type="radio"] { display: none !important; }
.star-rating.modern-star-rating label { color: #ddd !important; cursor: pointer !important; transition: color 0.2s, transform 0.2s !important; padding: 0 2px !important; margin: 0 !important; position: relative !important; z-index: 1 !important; }
.star-rating.modern-star-rating label i { pointer-events: none !important; }
.star-rating.modern-star-rating label:hover,
.star-rating.modern-star-rating label:hover ~ label { color: #ffc107 !important; transform: scale(1.1) rotate(-8deg) !important; }
.star-rating.modern-star-rating input[type="radio"]:checked ~ label { color: #ffc107 !important; transform: scale(1.1) rotate(-8deg) !important; }
.star-rating.modern-star-rating input[type="radio"]:focus + label { outline: 2px solid #0d6efd !important; outline-offset: 2px !important; }
</style>
