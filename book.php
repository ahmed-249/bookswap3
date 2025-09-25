<?php
/**
 * Book Details Page for BookSwap
 *
 * Shows details for a single book, allows messaging the owner, and displays other books by the same user.
 */
// Start session at the very top for session variable usage
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';
ensure_session_started();

// ================= BOOK VALIDATION =================
// Check if book ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    set_flash_message('danger', 'معرف الكتاب غير صالح');
    header('Location: books.php');
    exit();
}
$book_id = (int)$_GET['id'];

// ================= FETCH BOOK DETAILS =================
$db = get_database_connection();
$query = "SELECT b.*, 
                 u.id as user_id, u.username, u.email, u.phone, u.profile_image, u.created_at as member_since,
                 c.name as city_name, s.name as state_name,
                 (SELECT COUNT(*) FROM books WHERE user_id = u.id AND status = 'available') as user_books_count
          FROM books b 
          JOIN users u ON b.user_id = u.id 
          JOIN cities c ON u.city_id = c.id 
          JOIN states s ON c.state_id = s.id 
          WHERE b.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $book_id, PDO::PARAM_INT);
$stmt->execute();
$book = $stmt->fetch(PDO::FETCH_ASSOC);
// Check if book exists
if (!$book) {
    set_flash_message('danger', 'الكتاب غير موجود أو تم حذفه');
    header('Location: books.php');
    exit();
}

// ================= FETCH OTHER BOOKS BY USER =================
$other_books_query = "SELECT b.*, 
                             u.username, 
                             c.name as city_name, 
                             s.name as state_name
                      FROM books b
                      LEFT JOIN users u ON b.user_id = u.id
                      LEFT JOIN cities c ON u.city_id = c.id
                      LEFT JOIN states s ON c.state_id = s.id
                      WHERE b.user_id = :user_id 
                      AND b.id != :book_id 
                      AND b.status = 'available'
                      LIMIT 4";
$other_books_stmt = $db->prepare($other_books_query);
$other_books_stmt->bindParam(':user_id', $book['user_id'], PDO::PARAM_INT);
$other_books_stmt->bindParam(':book_id', $book_id, PDO::PARAM_INT);
$other_books_stmt->execute();
$other_books = $other_books_stmt->fetchAll(PDO::FETCH_ASSOC);

// ================= HANDLE CONTACT FORM SUBMISSION =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_owner'])) {
    if (!is_logged_in()) {
        set_flash_message('warning', 'يجب تسجيل الدخول أولاً للتواصل مع مالك الكتاب');
        $_SESSION['redirect_after_login'] = 'book.php?id=' . $book_id;
        header('Location: login.php');
        exit();
    }
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    $errors = [];
    // Validate message
    if (empty($message)) {
        $errors[] = 'الرجاء إدخال رسالتك';
    } elseif (strlen($message) < 10) {
        $errors[] = 'يجب أن تحتوي الرسالة على الأقل على 10 أحرف';
    }
    if (empty($errors)) {
        $current_user = get_logged_in_user();
        $sender_id = $current_user['id'];
        $receiver_id = $book['user_id'];
        $insert_query = "INSERT INTO exchange_messages (sender_id, receiver_id, book_id, message, sent_at) 
                        VALUES (:sender_id, :receiver_id, :book_id, :message, NOW())";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bindParam(':sender_id', $sender_id, PDO::PARAM_INT);
        $insert_stmt->bindParam(':receiver_id', $receiver_id, PDO::PARAM_INT);
        $insert_stmt->bindParam(':book_id', $book_id, PDO::PARAM_INT);
        $insert_stmt->bindParam(':message', $message);
        if ($insert_stmt->execute()) {
            set_flash_message('success', 'تم إرسال رسالتك إلى مالك الكتاب بنجاح');
            header('Location: book.php?id=' . $book_id);
            exit();
        } else {
            $errors[] = 'حدث خطأ أثناء إرسال الرسالة. يرجى المحاولة مرة أخرى.';
        }
    }
    if (!empty($errors)) {
        foreach ($errors as $error) {
            set_flash_message('danger', $error);
        }
    }
}

// ================= PAGE TITLE & HEADER =================
$page_title = safe_output($book['title']);
include 'includes/header.php';
?>

<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="books.php">الكتب</a></li>
                                        <li class="breadcrumb-item active" aria-current="page"><?php echo safe_output($book['title']); ?></li>
        </ol>
    </nav>
    <div class="row">
        <!-- Book Images -->
        <div class="col-lg-5">
            <div class="card book-main-card border-0 shadow-sm mb-4">
                <div class="card-body p-0">
                    <div class="book-image-container-modern d-flex align-items-center justify-content-center">
                        <?php 
                        $main_image_src = 'assets/books/default.jpg';
                        if (!empty($book['image_path']) && file_exists($book['image_path'])) {
                            $main_image_src = $book['image_path'];
                        }
                        ?>
                        <img src="<?php echo sanitize_output($main_image_src); ?>" 
                             class="img-fluid book-main-img" 
                             alt="<?php echo safe_output($book['title']); ?>"
                             onerror="this.onerror=null; this.src='assets/books/default.jpg'"
                             loading="lazy"
                        >
                    </div>
                </div>
            </div>
            <!-- Book Actions -->
            <?php if (!is_logged_in()): ?>
                <div class="d-grid gap-2">
                    <a href="login.php?redirect=book.php?id=<?php echo $book_id; ?>" class="btn btn-primary btn-lg">
                        <i class="fas fa-sign-in-alt me-2"></i> سجل الدخول للتواصل مع المالك
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <!-- Book Details -->
        <div class="col-lg-7">
            <div class="card book-main-card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h1 class="h3 mb-2 fw-bold"><?php echo safe_output($book['title']); ?></h1>
                            <p class="text-muted mb-2">
                                <i class="fas fa-user-edit me-1"></i> 
                                <?php echo safe_output($book['author']); ?>
                            </p>
                            <div class="d-flex align-items-center mb-3 gap-2">
                                <span class="badge book-status-badge <?php echo $book['status'] === 'available' ? 'bg-success' : 'bg-secondary'; ?>">
                                    <?php echo $book['status'] === 'available' ? 'متاح للتبادل' : 'تم التبادل'; ?>
                                </span>
                                <span class="badge book-condition-badge bg-info text-dark">
                                    <?php echo sanitize_output($book['condition'] === 'new' ? 'جديد' : ($book['condition'] === 'excellent' ? 'ممتاز' : ($book['condition'] === 'good' ? 'جيد' : 'مستعمل'))); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="mb-4">
                        <h5 class="mb-3 fw-bold">تفاصيل الكتاب</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <?php if (!empty($book['category'])): ?>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-layer-group text-muted me-2"></i>
                                    <span>التصنيف: <?php echo sanitize_output($book['category']); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-language text-muted me-2"></i>
                                    <span>اللغة: <?php echo sanitize_output($book['language']); ?></span>
                                </div>
                                <div class="text-start">
                                    <?php if (!empty($book['pages'])): ?>
                                        <div class="text-muted small">
                                            <i class="fas fa-file-alt me-1"></i> <?php echo sanitize_output($book['pages']); ?> صفحة
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-map-marker-alt text-muted me-2"></i>
                                    <span>الموقع: 
                                        <?php 
                                        $location = [];
                                        if (!empty($book['city_name'])) $location[] = $book['city_name'];
                                        if (!empty($book['state_name'])) $location[] = $book['state_name'];
                                        echo !empty($location) ? sanitize_output(implode(' - ', $location)) : 'غير محدد';
                                        ?>
                                    </span>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-calendar-alt text-muted me-2"></i>
                                    <span>تاريخ الإضافة: <?php echo date('Y/m/d', strtotime($book['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php if (!empty($book['description'])): ?>
                        <div class="mb-4">
                            <h5 class="mb-2 fw-bold">وصف الكتاب</h5>
                            <p class="text-muted"><?php echo nl2br(sanitize_output($book['description'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Owner Information -->
            <div class="card book-owner-card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="flex-shrink-0">
                            <img src="<?php echo !empty($book['profile_image']) ? sanitize_output($book['profile_image']) : 'assets/default/default.jpg'; ?>" 
                                 class="rounded-circle book-owner-avatar" 
                                 width="60" 
                                 height="60" 
                                 alt="<?php echo sanitize_output($book['username']); ?>"
                                 onerror="this.src='assets/profiles/default.png'"
                            >
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h5 class="mb-1 fw-bold">
                                <a href="view_user_profile.php?id=<?php echo sanitize_output($book['user_id']); ?>" class="text-decoration-none">
                                    <?php echo sanitize_output($book['username']); ?>
                                </a>
                            </h5>
                            <p class="text-muted mb-1">
                                <i class="fas fa-map-marker-alt me-1"></i> 
                                <?php echo sanitize_output($book['city_name'] . '، ' . $book['state_name']); ?>
                            </p>
                            <p class="text-muted mb-0 small">
                                <i class="far fa-calendar-alt me-1"></i> 
                                عضو منذ <?php echo date('Y/m/d', strtotime($book['member_since'])); ?>
                            </p>
                            <div class="d-flex gap-2 mt-3">
                                <button type="button" class="btn btn-outline-primary w-50" id="requestContactBtn" data-bs-toggle="modal" data-bs-target="#requestContactModal">
                                    <i class="fas fa-user-plus me-1"></i> طلب التواصل
                                </button>
                                <a href="view_user_profile.php?id=<?php echo (int)$book['user_id']; ?>" class="btn btn-outline-secondary w-50">
                                    <i class="fas fa-user me-1"></i> عرض الملف الشخصي
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <div>
                            <i class="fas fa-book me-1 text-muted"></i>
                            <span class="text-muted"><?php echo sanitize_output($book['user_books_count']); ?> كتب</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Other Books by the Same User -->
    <?php if (!empty($other_books)): ?>
        <div class="row mt-5">
            <div class="col-12">
                <div class="book-other-section-container p-4 p-md-5 mb-4">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
                        <h3 class="h4 fw-bold mb-0">كتب أخرى من <a href="view_user_profile.php?id=<?php echo sanitize_output($book['user_id']); ?>" class="text-decoration-none"><?php echo sanitize_output($book['username']); ?></a></h3>
                        <div class="book-other-divider flex-grow-1 ms-md-3 mt-3 mt-md-0"></div>
                    </div>
                    <div class="row g-4 book-other-grid">
                        <?php foreach ($other_books as $other_book): ?>
                            <div class="col-12 col-sm-6 col-md-4 col-lg-3 d-flex">
                                <div class="card book-other-card h-100 border-0 shadow-sm flex-fill">
                                    <a href="book.php?id=<?php echo sanitize_output($other_book['id']); ?>" class="text-decoration-none">
                                        <div class="book-other-img-container d-flex align-items-center justify-content-center">
                                            <?php 
                                            $image_src = 'assets/books/default.jpg';
                                            if (!empty($other_book['image_path']) && file_exists($other_book['image_path'])) {
                                                $image_src = $other_book['image_path'];
                                            }
                                            ?>
                                            <img src="<?php echo sanitize_output($image_src); ?>" 
                                                 class="img-fluid book-other-img" 
                                                 alt="<?php echo sanitize_output($other_book['title']); ?>"
                                                 onerror="this.onerror=null; this.src='assets/books/default.jpg'"
                                            >
                                        </div>
                                    </a>
                                    <div class="card-body d-flex flex-column">
                                        <h5 class="card-title mb-2 flex-grow-0">
                                            <a href="book.php?id=<?php echo sanitize_output($other_book['id']); ?>" class="text-dark text-decoration-none fw-bold font-size-095">
                                                <?php echo sanitize_output(mb_strlen($other_book['title']) > 30 ? mb_substr($other_book['title'], 0, 30) . '...' : $other_book['title']); ?>
                                            </a>
                                        </h5>
                                        <p class="card-text text-muted small mb-2 flex-grow-0">
                                            <i class="fas fa-user-edit me-1"></i>
                                            <?php echo sanitize_output(mb_strlen($other_book['author']) > 20 ? mb_substr($other_book['author'], 0, 20) . '...' : $other_book['author']); ?>
                                        </p>
                                        <?php if (!empty($other_book['pages'])): ?>
                                        <p class="card-text text-muted small mb-2 flex-grow-0">
                                            <i class="fas fa-file-alt me-1"></i>
                                            <?php echo sanitize_output($other_book['pages']); ?> صفحة
                                        </p>
                                        <?php endif; ?>
                                        <div class="d-flex justify-content-between align-items-center mb-2 flex-grow-0">
                                            <span class="badge book-status-badge <?php echo $other_book['status'] === 'available' ? 'bg-success' : 'bg-secondary'; ?> font-size-07">
                                                <?php echo $other_book['status'] === 'available' ? 'متاح' : 'تم التبادل'; ?>
                                            </span>
                                            <span class="badge book-condition-badge bg-info text-dark font-size-07">
                                                <?php echo sanitize_output($other_book['condition'] === 'new' ? 'جديد' : ($other_book['condition'] === 'excellent' ? 'ممتاز' : ($other_book['condition'] === 'good' ? 'جيد' : 'مستعمل'))); ?>
                                            </span>
                                        </div>
                                        <div class="mt-auto">
                                            <a href="book.php?id=<?php echo sanitize_output($other_book['id']); ?>" class="btn btn-sm btn-outline-primary w-100">
                                                <i class="fas fa-eye me-1"></i> عرض التفاصيل
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Request Contact Modal -->
<div class="modal fade" id="requestContactModal" tabindex="-1" aria-labelledby="requestContactModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content book-modal-modern">
            <div class="modal-header">
                <h5 class="modal-title" id="requestContactModalLabel">طلب التواصل مع <?php echo sanitize_output($book['username']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning mb-3">
                    <strong>تنبيه أمان:</strong> يرجى عدم مشاركة معلوماتك الشخصية أو المالية إلا بعد التأكد من هوية الطرف الآخر. يفضل اللقاء في أماكن عامة وآمنة لإتمام التبادل.
                </div>
                <div id="requestStatusMsg" class="mb-2"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" id="sendRequestBtn">إرسال الطلب</button>
            </div>
        </div>
    </div>
</div>
<!-- Report Modal -->
<div class="modal fade" id="reportModal" tabindex="-1" aria-labelledby="reportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content book-modal-modern">
            <div class="modal-header">
                <h5 class="modal-title" id="reportModalLabel">الإبلاغ عن إساءة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="reportForm" method="post" action="report.php">
                <input type="hidden" name="book_id" value="<?php echo sanitize_output($book_id); ?>">
                <div class="modal-body">
                    <p>الرجاء تحديد سبب الإبلاغ:</p>
                    <div class="mb-3">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="reason" id="reason1" value="محتوى غير لائق" required>
                            <label class="form-check-label" for="reason1">
                                محتوى غير لائق
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="reason" id="reason2" value="محتوى غير قانوني">
                            <label class="form-check-label" for="reason2">
                                محتوى غير قانوني
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="reason" id="reason3" value="احتيال">
                            <label class="form-check-label" for="reason3">
                                احتيال
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="reason" id="reason4" value="محتوى مكرر">
                            <label class="form-check-label" for="reason4">
                                محتوى مكرر
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="reason" id="reason5" value="أخرى">
                            <label class="form-check-label" for="reason5">
                                أخرى
                            </label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="reportDetails" class="form-label">تفاصيل الإبلاغ (اختياري)</label>
                        <textarea class="form-control book-modal-input" id="reportDetails" name="details" rows="3" 
                                 placeholder="يرجى تقديم مزيد من التفاصيل حول المشكلة"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-danger">تأكيد الإبلاغ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var sendRequestBtn = document.getElementById('sendRequestBtn');
    var requestContactBtn = document.getElementById('requestContactBtn');
    var requestStatusMsg = document.getElementById('requestStatusMsg');
    var whatsappBtn = document.getElementById('whatsappBtn');
    var bookId = <?php echo (int)$book_id; ?>;
    var ownerPhone = <?php echo json_encode($book['phone'] ?? ''); ?>;
    var bookTitle = <?php echo json_encode($book['title']); ?>;
    var whatsappUrl = '';
    if (ownerPhone) {
        var phone = ownerPhone.replace(/[^0-9]/g, '');
        if (phone.length === 9) {
            phone = '249' + phone;
        } else if (phone.length === 10 && phone[0] === '0') {
            phone = '249' + phone.substring(1);
        }
        whatsappUrl = 'https://wa.me/' + phone + '?text=' + encodeURIComponent('مرحباً، أنا مهتم بكتابك "' + bookTitle + '" على موقع BookSwap');
    }
    function updateRequestStatus() {
        fetch('contact_request_actions.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'action=check_status&book_id=' + bookId
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'accepted') {
                sendRequestBtn.disabled = true;
                requestContactBtn.innerHTML = `<a href="${whatsappUrl}" class="btn btn-success btn-sm" target="_blank">
                                                <i class="fab fa-whatsapp me-1"></i> واتساب
                                            </a>`;
                requestContactBtn.style.border = 'none';
            } else if (data.status === 'pending') {
                requestStatusMsg.innerHTML = `
                <div class="alert alert-info">
                    طلبك قيد الانتظار. يرجى انتظار موافقة المالك.<br>
                    يمكنك التواصل مع المالك عبر الواتساب بعد موافقته.<br>
                    تفقد لوحة التحكم الخاصة بك.
                </div>
                `;
                requestContactBtn.innerHTML = 'طلبك قيد الانتظار';
                requestContactBtn.disabled = true;
                requestContactBtn.style.color = 'red';
                requestContactBtn.style.fontWeight = 'bold';
                sendRequestBtn.disabled = true;
            } else if (data.status === 'rejected') {
                requestStatusMsg.innerHTML = '<div class="alert alert-danger">تم رفض طلبك من قبل المالك.</div>';
                sendRequestBtn.disabled = false;
            } else {
                requestStatusMsg.innerHTML = '';
                sendRequestBtn.disabled = false;
                requestContactBtn.disabled = false;
            }
        });
    }
    if (sendRequestBtn) {
        sendRequestBtn.addEventListener('click', function() {
            sendRequestBtn.disabled = true;
            requestStatusMsg.innerHTML = '<div class="alert alert-secondary">جاري إرسال الطلب...</div>';
            fetch('contact_request_actions.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'action=send_request&book_id=' + bookId
            })
            .then(async (response) => {
                if (response.ok) {
                    const data = await response.json();
                    requestStatusMsg.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    updateRequestStatus();
                } else {
                    let msg = 'حدث خطأ أثناء إرسال الطلب.';
                    if (response.headers.get('Content-Type') === 'application/json') {
                        try {
                            const errorData = await response.json();
                            if (errorData && errorData.message) msg = errorData.message;
                        } catch {}
                    }
                    requestStatusMsg.innerHTML = '<div class="alert alert-danger">' + msg + '</div>';
                    sendRequestBtn.disabled = false;
                }
            })
            .catch(async (err) => {
                let msg = 'حدث خطأ أثناء إرسال الطلب.';
                if (err && err.response && err.response.json) {
                    try {
                        const errorData = await err.response.json();
                        if (errorData && errorData.message) msg = errorData.message;
                    } catch {}
                }
                requestStatusMsg.innerHTML = '<div class="alert alert-danger">' + msg + '</div>';
                sendRequestBtn.disabled = false;
            });
        });
    }
    // Update status when modal opens
    var requestContactModal = document.getElementById('requestContactModal');
    if (requestContactModal) {
        requestContactModal.addEventListener('show.bs.modal', updateRequestStatus);
    }
    // Also check on page load in case of reload
    updateRequestStatus();
});
</script>

<?php
// Include footer at the very end
include 'includes/footer.php';
?>
