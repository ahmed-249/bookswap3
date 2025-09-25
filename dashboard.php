<?php
// =============================
// User Dashboard Page
// =============================
// Shows user's books, profile, and stats
// =============================

// -----------------------------
// Admin Access Redirect
// -----------------------------
$current_uri = $_SERVER['REQUEST_URI'];
if (strpos($current_uri, '/admin/') !== false) {
    $new_uri = str_replace('/admin/', '/', $current_uri);
    if ($new_uri !== $current_uri) {
        header('Location: ' . $new_uri);
        exit();
    }
}

// -----------------------------
// Includes & Auth
// -----------------------------
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'models/User.php';
require_once 'models/Book.php';

// Redirect to login if not logged in
if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}

// DEBUG: Log POST data for troubleshooting delete issues
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log('DEBUG POST DATA (dashboard.php): ' . print_r($_POST, true));
}

// -----------------------------
// Handle Delete Book Request
// -----------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_book'])) {
    $book_id = (int)$_POST['book_id'];
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $_SESSION['error'] = 'رمز التحقق من النموذج غير صالح. يرجى المحاولة مرة أخرى.';
    } else {
        try {
            $db = get_database_connection();
            
            // Get book details for image deletion
            $stmt = $db->prepare("SELECT image_path FROM books WHERE id = ? AND user_id = ?");
            $stmt->execute([$book_id, get_user_id()]);
            $book = $stmt->fetch();
            
            if ($book) {
                // Delete the book from the database
                $stmt = $db->prepare("DELETE FROM books WHERE id = ?");
                $stmt->execute([$book_id]);
                
                // Delete the book image if it exists
                if (!empty($book['image_path']) && file_exists($book['image_path'])) {
                    unlink($book['image_path']);
                }
                
                // Delete book categories
                $stmt = $db->prepare("DELETE FROM book_categories WHERE book_id = ?");
                $stmt->execute([$book_id]);
                
                $_SESSION['success'] = 'تم حذف الكتاب بنجاح';
            } else {
                $_SESSION['error'] = 'الكتاب غير موجود أو ليس لديك صلاحية لحذفه';
            }
        } catch (PDOException $e) {
            error_log('Error deleting book: ' . $e->getMessage());
            $_SESSION['error'] = 'حدث خطأ أثناء حذف الكتاب';
        }
    }
    
    // Redirect back to dashboard
    header('Location: dashboard.php');
    exit();
}

// -----------------------------
// DB Connection & Models
// -----------------------------
$db = get_database_connection();
$user = new User($db);
$user->getById(get_user_id());
$book = new Book($db);

// -----------------------------
// Fetch User's Books
// -----------------------------
$books_query = "SELECT 
    b.*, 
    (SELECT GROUP_CONCAT(c.name SEPARATOR ', ') 
     FROM categories c 
     JOIN book_categories bc ON c.id = bc.category_id 
     WHERE bc.book_id = b.id) as categories,
    CASE 
        WHEN b.image_path IS NULL OR b.image_path = '' THEN 'assets/books/default.jpg'
        WHEN b.image_path LIKE 'http%' THEN b.image_path
        WHEN b.image_path NOT LIKE 'assets/books/%' THEN CONCAT('assets/books/', TRIM(LEADING '/' FROM b.image_path))
        ELSE b.image_path 
    END as image
    FROM books b 
    WHERE b.user_id = ? 
    ORDER BY b.created_at DESC";
$stmt = $db->prepare($books_query);
$stmt->execute([get_user_id()]);
$user_books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch incoming contact requests for books owned by the user
$requests_query = "SELECT cr.id, cr.requester_id, cr.book_id, cr.status, cr.timestamp, u.username AS requester_username, b.title AS book_title
    FROM contact_requests cr
    JOIN users u ON cr.requester_id = u.id
    JOIN books b ON cr.book_id = b.id
    WHERE cr.book_owner_id = ?
    ORDER BY cr.timestamp DESC";
$requests_stmt = $db->prepare($requests_query);
$requests_stmt->execute([get_user_id()]);
$incoming_requests = $requests_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch outgoing contact requests sent by the user
$outgoing_query = "SELECT cr.id, cr.book_owner_id, cr.book_id, cr.status, cr.timestamp, u.username AS owner_username, b.title AS book_title
    FROM contact_requests cr
    JOIN users u ON cr.book_owner_id = u.id
    JOIN books b ON cr.book_id = b.id
    WHERE cr.requester_id = ?
    ORDER BY cr.timestamp DESC";
$outgoing_stmt = $db->prepare($outgoing_query);
$outgoing_stmt->execute([get_user_id()]);
$outgoing_requests = $outgoing_stmt->fetchAll(PDO::FETCH_ASSOC);

// Note: Removed notification marking as 'notified' column doesn't exist in database

// -----------------------------
// Page Title & Header
// -----------------------------
$page_title = "لوحة التحكم";
include 'includes/header.php';
?>



<div class="container py-5">
    <!-- Success/Error Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $_SESSION['success']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $_SESSION['error']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <div class="dashboard-sidebar fade-in transition-delay-01">
                <div class="text-center">
                    <div class="position-relative d-inline-block">
                        <img src="<?php echo !empty($user->profile_image) ? $user->profile_image : 'assets/profiles/default.png'; ?>" 
                             alt="صورة الملف الشخصي" 
                             class="dashboard-profile-img scale-in transition-delay-02">
                        <span class="position-absolute bottom-0 end-0 bg-success rounded-circle p-2 border border-3 border-white">
                            <span class="visually-hidden">Online</span>
                        </span>
                    </div>
                    <h5 class="my-3 slide-in-up transition-delay-03"><?php echo htmlspecialchars($user->username); ?></h5>
                    <p class="text-muted mb-1 fade-in transition-delay-04"><?php echo htmlspecialchars($user->email); ?></p>
                    <p class="text-muted mb-4 fade-in transition-delay-05"><?php echo htmlspecialchars($user->phone); ?></p>
                    <div class="d-flex justify-content-center mb-2 scale-in transition-delay-06">
                        <a href="profile.php" class="btn btn-primary">
                            <i class="fas fa-user-edit me-1"></i> تعديل الملف الشخصي
                        </a>
                    </div>
                </div>
                <div class="mt-4">
                    <h5 class="dashboard-section-title mb-3 slide-in-up transition-delay-03">إحصائيات</h5>
                    <ul class="dashboard-stats-list list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center slide-in-up transition-delay-04">
                            <span><i class="fas fa-book me-2 text-primary"></i> الكتب المنشورة</span>
                            <span class="badge bg-primary scale-in transition-delay-05"><?php echo count($user_books); ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center slide-in-up transition-delay-05">
                            <span><i class="fas fa-user-check me-2 text-success"></i> الحساب</span>
                            <span class="badge bg-success scale-in transition-delay-06">نشط</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-lg-9">
                            <div class="dashboard-table-card mb-4 fade-in transition-delay-01">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="dashboard-section-title mb-0 slide-in-up transition-delay-02">
                        <i class="fas fa-book me-2"></i>كتبي
                    </span>
                    <a href="add_book.php" class="btn btn-primary scale-in d-none d-lg-inline-flex transition-delay-03">
                        <i class="fas fa-plus me-1"></i> إضافة كتاب جديد
                    </a>
                </div>
                <div class="card-body">
                    <?php if (count($user_books) > 0): ?>
                        <div class="table-responsive fade-in transition-delay-02">
                            <table class="table table-hover table-striped">
                                <thead class="slide-in-up transition-delay-03">
                                    <tr>
                                        <th>الغلاف</th>
                                        <th>العنوان</th>
                                        <th>التصنيفات</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $row_delay = 0.3;
                                    foreach ($user_books as $index => $book): 
                                        $row_delay = 0.3 + ($index * 0.05);
                                    ?>
                                        <tr class="fade-in" data-row-delay="<?php echo $row_delay; ?>">
                                            <td class="align-middle">
                                                <?php 
                                                $imagePath = !empty($book['image']) ? $book['image'] : 'assets/books/default.jpg';
                                                $fullImagePath = __DIR__ . '/' . ltrim($imagePath, '/');
                                                $cacheBuster = '?v=' . (file_exists($fullImagePath) ? filemtime($fullImagePath) : time());
                                                ?>
                                                <div class="position-relative" style="width: 50px; height: 70px; overflow: hidden; border-radius: 6px; box-shadow: 0 2px 8px rgba(44,62,80,0.10);">
                                                    <img src="<?php echo htmlspecialchars($imagePath) . $cacheBuster; ?>" 
                                                         alt="<?php echo htmlspecialchars($book['title']); ?>" 
                                                         class="img-cover scale-in"
                                                         data-delay="<?php echo $row_delay + 0.05; ?>"
                                                         onerror="this.onerror=null; this.src='assets/books/default.jpg?v=<?php echo time(); ?>'"
                                                         loading="lazy">
                                                </div>
                                            </td>
                                            <td class="align-middle slide-in-up" data-delay="<?php echo $row_delay + 0.1; ?>">
                                                <?php echo htmlspecialchars($book['title']); ?>
                                            </td>
                                            <td class="align-middle fade-in" data-delay="<?php echo $row_delay + 0.15; ?>">
                                                <?php 
                                                $categories = $book['categories'] ?? 'بدون تصنيف';
                                                echo strlen($categories) > 30 ? substr($categories, 0, 30) . '...' : $categories;
                                                ?>
                                            </td>
                                            <td class="align-middle">
                                                <?php 
                                                $status_class = $book['status'] === 'available' ? 'success' : 'secondary';
                                                $status_text = $book['status'] === 'available' ? 'متاح' : 'غير متاح';
                                                ?>
                                                <span class="badge bg-<?php echo $status_class; ?> scale-in" 
                                                      data-delay="<?php echo $row_delay + 0.2; ?>">
                                                    <i class="fas fa-<?php echo $status_class === 'success' ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                                    <?php echo $status_text; ?>
                                                </span>
                                            </td>
                                            <td class="align-middle">
                                                <div class="btn-group" role="group">
                                                    <a href="edit_book.php?id=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-primary" title="تعديل">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-outline-danger delete-book" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#deleteModal"
                                                            data-delete-url="dashboard.php"
                                                            data-item-name="<?php echo htmlspecialchars($book['title']); ?>"
                                                            data-item-id="<?php echo $book['id']; ?>"
                                                            data-form-book-id="<?php echo $book['id']; ?>"
                                                            data-form-item-type="book"
                                                            data-form-delete-book="1"
                                                            title="حذف">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="dashboard-empty-state text-center fade-in transition-delay-02">
                            <div class="mb-4">
                                <i class="fas fa-book-open fa-4x mb-3 slide-in-up transition-delay-03"></i>
                                <h4 class="mb-3 slide-in-up transition-delay-04">لا توجد كتب مضافة حتى الآن</h4>
                                <p class="text-muted mb-4 fade-in transition-delay-05">ابدأ بمشاركة كتبك مع المجتمع الآن</p>
                                <a href="add_book.php" class="btn btn-primary scale-in transition-delay-06">
                                    <i class="fas fa-plus-circle me-1"></i> إضافة كتاب جديد
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Floating Add Book Button for Mobile -->
            <a href="add_book.php" class="btn btn-primary dashboard-add-book-fab d-lg-none" title="إضافة كتاب جديد">
                <i class="fas fa-plus"></i>
            </a>
        </div>
    </div>

    <div class="dashboard-table-card mb-4 fade-in transition-delay-01">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="dashboard-section-title mb-0 slide-in-up transition-delay-02">
                <i class="fas fa-user-friends me-2"></i> طلبات التواصل الواردة
            </span>
        </div>
        <div class="card-body">
            <?php if (count($incoming_requests) > 0): ?>
                <div class="table-responsive fade-in transition-delay-02">
                    <table class="table table-hover table-striped">
                        <thead class="slide-in-up transition-delay-03">
                            <tr>
                                <th>المستخدم</th>
                                <th>الكتاب</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                                <th>تاريخ الطلب</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($incoming_requests as $req): ?>
                            <tr id="request-row-<?php echo $req['id']; ?>">
                                <td>
                                    <?php if (!empty($req['requester_id']) && !empty($req['requester_username'])): ?>
                                        <a href="view_user_profile.php?id=<?= (int)$req['requester_id'] ?>" class="text-decoration-none fw-bold">
                                            <?= htmlspecialchars($req['requester_username']) ?>
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars($req['requester_username']) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($req['book_title']); ?></td>
                                <td>
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <span class="badge bg-warning text-dark">قيد الانتظار</span>
                                    <?php elseif ($req['status'] === 'accepted'): ?>
                                        <span class="badge bg-success">مقبول</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">مرفوض</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-success accept-request-btn" data-request-id="<?php echo $req['id']; ?>">قبول</button>
                                    <button class="btn btn-sm btn-danger reject-request-btn" data-request-id="<?php echo $req['id']; ?>">رفض</button>
                                    <button class="btn btn-sm btn-outline-danger delete-request-btn" data-request-id="<?php echo $req['id']; ?>">حذف</button>
                                </td>
                                <td>
                                    <?php
                                    $ts = $req['timestamp'] ?? '';
                                    echo ($ts && strtotime($ts)) ? date('Y-m-d H:i', strtotime($ts)) : 'تاريخ غير متوفر';
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">لا توجد طلبات تواصل جديدة.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="dashboard-table-card mb-4 fade-in transition-delay-01">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="dashboard-section-title mb-0 slide-in-up transition-delay-02">
                <i class="fas fa-paper-plane me-2"></i> طلبات التواصل المرسلة
            </span>
        </div>
        <div class="card-body">
            <?php if (count($outgoing_requests) > 0): ?>
                <div class="table-responsive fade-in transition-delay-02">
                    <table class="table table-hover table-striped">
                        <thead class="slide-in-up transition-delay-03">
                            <tr>
                                <th>المالك</th>
                                <th>الكتاب</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                                <th>تاريخ الطلب</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($outgoing_requests as $req): ?>
                            <tr id="out-request-row-<?php echo $req['id']; ?>">
                                <td>
                                    <?php if (!empty($req['book_owner_id']) && !empty($req['owner_username'])): ?>
                                        <a href="view_user_profile.php?id=<?= (int)$req['book_owner_id'] ?>" class="text-decoration-none fw-bold">
                                            <?= htmlspecialchars($req['owner_username']) ?>
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars($req['owner_username']) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($req['book_title']); ?></td>
                                <td>
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <span class="badge bg-warning text-dark">قيد الانتظار</span>
                                    <?php elseif ($req['status'] === 'accepted'): ?>
                                        <span class="badge bg-success">مقبول</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">مرفوض</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($req['status'] === 'accepted'): ?>
                                        <?php
                                        $stmt = $db->prepare('SELECT u.phone, b.title FROM users u JOIN books b ON b.id = ? AND b.user_id = u.id WHERE u.id = ?');
                                        $stmt->execute([$req['book_id'], $req['book_owner_id']]);
                                        $row = $stmt->fetch(PDO::FETCH_ASSOC);
                                        $phone = $row ? preg_replace('/[^0-9]/', '', $row['phone']) : '';
                                        if ($phone && strlen($phone) == 9) $phone = '249' . $phone;
                                        elseif ($phone && strlen($phone) == 10 && $phone[0] == '0') $phone = '249' . substr($phone, 1);
                                        $wa_url = $phone ? 'https://wa.me/' . $phone . '?text=' . urlencode('مرحباً، أنا مهتم بكتابك "' . ($row['title'] ?? '') . '" على موقع BookSwap') : '';
                                        ?>
                                        <?php if ($wa_url): ?>
                                            <a href="<?php echo htmlspecialchars($wa_url); ?>" class="btn btn-success btn-sm" target="_blank">
                                                <i class="fab fa-whatsapp me-1"></i> واتساب
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-danger delete-out-request-btn" data-request-id="<?php echo $req['id']; ?>">حذف</button>
                                </td>
                                <td>
                                    <?php
                                    $ts = $req['timestamp'] ?? '';
                                    echo ($ts && strtotime($ts)) ? date('Y-m-d H:i', strtotime($ts)) : 'تاريخ غير متوفر';
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">لا توجد طلبات تواصل مرسلة.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?>

<script>
// Initialize tooltips
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
});

// Initialize when DOM is ready
$(document).ready(function() {
    // Handle dynamic transition delays
    $('[data-row-delay], [data-delay]').each(function() {
        var delay = $(this).data('row-delay') || $(this).data('delay');
        if (delay) {
            // Convert to CSS class format (e.g., 0.35 -> transition-delay-035)
            var delayClass = 'transition-delay-' + Math.round(delay * 100);
            $(this).addClass(delayClass);
        }
    });
    
    // Initialize animations on page load
    setTimeout(function() {
        $('.fade-in, .slide-in-up, .scale-in').each(function() {
            var delay = $(this).css('transition-delay') || '0s';
            delay = parseFloat(delay) * 1000;
            
            $(this).css('visibility', 'visible');
            
            // Force reflow
            this.offsetHeight;
            
            $(this).addClass('animate__animated animate__fadeIn');
        });
    }, 100);
    
    // Add ripple effect to buttons
    $('.btn').on('mousedown', function(e) {
        var $this = $(this);
        var $ripple = $('<span class="ripple"></span>');
        
        $this.append($ripple);
        
        // Get the position of the button
        var pos = $this.offset();
        var relativeX = e.pageX - pos.left;
        var relativeY = e.pageY - pos.top;
        
        // Position the ripple
        $ripple.css({
            top: relativeY + 'px',
            left: relativeX + 'px'
        });
        
        // Remove the ripple after animation completes
        setTimeout(function() {
            $ripple.remove();
        }, 600);
    });
    
    // Smooth scroll to top
    $('.btn-scroll-top').on('click', function(e) {
        e.preventDefault();
        $('html, body').animate({ scrollTop: 0 }, 800);
    });
    
    // Show scroll to top button when scrolling
    $(window).on('scroll', function() {
        if ($(this).scrollTop() > 300) {
            $('.btn-scroll-top').addClass('show');
        } else {
            $('.btn-scroll-top').removeClass('show');
        }
    });
});

// Add animation to table rows on hover
$(document).on('mouseenter', 'tbody tr', function() {
    $(this).addClass('animate__animated animate__pulse animate__faster');
}).on('mouseleave', 'tbody tr', function() {
    $(this).removeClass('animate__animated animate__pulse animate__faster');
});

// Add loading animation to buttons on click
$(document).on('click', '.btn:not([href^="#"])', function() {
    var $btn = $(this);
    if ($btn.hasClass('disabled') || $btn.attr('disabled')) return;
    
    $btn.addClass('disabled');
    $btn.prepend('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>');
    
    // Re-enable button after 3 seconds if still disabled (in case of no page reload)
    setTimeout(function() {
        if ($btn.hasClass('disabled')) {
            $btn.removeClass('disabled').find('.spinner-border').remove();
        }
    }, 3000);
});

document.addEventListener('DOMContentLoaded', function() {
    function handleRequestAction(requestId, action, isOutgoing = false) {
        var statusCell = document.getElementById((isOutgoing ? 'out-status-' : 'status-') + requestId);
        var row = document.getElementById((isOutgoing ? 'out-request-row-' : 'request-row-') + requestId);
        fetch('contact_request_actions.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'action=' + action + '_request&request_id=' + requestId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (action === 'accept') {
                    // Update status badge in the row
                    var statusCell = row.querySelector('td:nth-child(3)');
                    if (statusCell) {
                        statusCell.innerHTML = '<span class="badge bg-success">مقبول</span>';
                    }
                } else if (action === 'reject') {
                    var statusCell = row.querySelector('td:nth-child(3)');
                    if (statusCell) {
                        statusCell.innerHTML = '<span class="badge bg-danger">مرفوض</span>';
                    }
                } else if (action === 'delete') {
                    row.remove();
                }
                // Do not remove any buttons; keep all action buttons visible
            } else {
                alert(data.message || 'حدث خطأ أثناء معالجة الطلب.');
            }
        })
        .catch((err) => {
            err.response && err.response.json && err.response.json().then(data => {
                alert(data.message || 'حدث خطأ أثناء الاتصال بالخادم.');
            }).catch(() => {
                alert('حدث خطأ أثناء الاتصال بالخادم.');
            });
        });
    }
    document.querySelectorAll('.accept-request-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var requestId = this.getAttribute('data-request-id');
            handleRequestAction(requestId, 'accept');
        });
    });
    document.querySelectorAll('.reject-request-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var requestId = this.getAttribute('data-request-id');
            handleRequestAction(requestId, 'reject');
        });
    });
    document.querySelectorAll('.delete-request-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var requestId = this.getAttribute('data-request-id');
            handleRequestAction(requestId, 'delete');
        });
    });
    document.querySelectorAll('.delete-out-request-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var requestId = this.getAttribute('data-request-id');
            handleRequestAction(requestId, 'delete', true);
        });
    });
});
</script>

<!-- Scroll to Top Button -->
<button type="button" class="btn btn-primary btn-scroll-top rounded-circle shadow" title="العودة للأعلى">
    <i class="fas fa-arrow-up"></i>
</button>

<!-- ============================= -->
<!-- Safety Disclaimer Modal -->
<!-- ============================= -->
<?php include_once 'includes/safety_disclaimer_modal.php'; ?>

<?php 
// Set variables for the centralized delete modal
$item_id = 0; // Will be set dynamically via JavaScript
$item_name = ''; // Will be set dynamically via JavaScript
$delete_url = 'dashboard.php'; // Submit to dashboard for processing
$item_type = 'الكتاب';

// Include the centralized delete modal
include 'includes/delete_modal.php'; 
?>


