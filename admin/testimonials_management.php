<?php
/**
 * Testimonials and Contact Messages Management
 * 
 * Admin panel for managing user testimonials and contact form messages.
 * Provides functionality to approve, reject, delete, and manage status of both
 * testimonials and contact messages with proper pagination and filtering.
 * 
 * @author BookSwap Team
 * @version 1.0
 */

// =============================
// Security & Initialization
// =============================
define('IN_ADMIN', true);
ob_start();

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =============================
// Authentication & Authorization
// =============================
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    // Include path utilities which defines URL constants
    require_once __DIR__ . '/../includes/path_utils.php';
    
    // Redirect to home page if not admin
    header('Location: ' . rtrim(ROOT_URL, '/') . '/index.php');
    exit();
}

// =============================
// Include Common Functions
// =============================
require_once __DIR__ . '/../includes/functions.php';

// =============================
// Database Connection
// =============================
require_once __DIR__ . '/../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Check database connection
if (!$database->isConnected()) {
    $_SESSION['error'] = 'حدث خطأ في الاتصال بقاعدة البيانات: ' . $database->getError();
    error_log('Database connection failed: ' . $database->getError());
}

// =============================
// Configuration Constants
// =============================
// Get items per page from settings, default to 10
$items_per_page = (int)get_setting('items_per_page', 10);
const ALLOWED_TESTIMONIAL_STATUSES = ['pending', 'approved', 'rejected'];
const ALLOWED_MESSAGE_STATUSES = ['unread', 'read', 'replied', 'spam'];
const ALLOWED_ACTIONS = ['approved', 'rejected', 'pending', 'read', 'unread', 'replied', 'spam', 'delete', 'mark_all_read'];

// =============================
// Request Processing
// =============================
// DEBUG: Log POST data for troubleshooting delete issues
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log('DEBUG POST DATA (testimonials_management.php): ' . print_r($_POST, true));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['id'])) {
    $itemId = (int)$_POST['id'];
    $action = trim($_POST['action']);
    $itemType = isset($_POST['item_type']) ? trim($_POST['item_type']) : 'testimonial';
    
    // Validate action
    if (!in_array($action, ALLOWED_ACTIONS)) {
        $_SESSION['error'] = 'إجراء غير صالح';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
    
    try {
        if (in_array($action, ['approved', 'rejected', 'pending', 'read', 'unread', 'replied', 'spam'])) {
            // Update status
            if ($itemType === 'testimonial') {
                $query = "UPDATE testimonials SET status = :status, updated_at = NOW() WHERE id = :id";
                $successMsg = 'تم تحديث حالة الرأي بنجاح';
                $errorMsg = 'حدث خطأ أثناء تحديث حالة الرأي';
            } else { // contact message
                $query = "UPDATE contact_messages SET status = :status WHERE id = :id";
                $successMsg = 'تم تحديث حالة الرسالة بنجاح';
                $errorMsg = 'حدث خطأ أثناء تحديث حالة الرسالة';
            }
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':status', $action);
            $stmt->bindParam(':id', $itemId, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = $successMsg;
            } else {
                $_SESSION['error'] = $errorMsg;
            }
        } elseif ($action === 'delete') {
            // Delete item
            if ($itemType === 'testimonial') {
                $query = "DELETE FROM testimonials WHERE id = :id";
                $successMsg = 'تم حذف الرأي بنجاح';
                $errorMsg = 'حدث خطأ أثناء حذف الرأي';
            } else { // contact message
                $query = "DELETE FROM contact_messages WHERE id = :id";
                $successMsg = 'تم حذف الرسالة بنجاح';
                $errorMsg = 'حدث خطأ أثناء حذف الرسالة';
            }
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $itemId, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = $successMsg;
            } else {
                $_SESSION['error'] = $errorMsg;
            }
        } elseif ($action === 'mark_all_read' && $itemType === 'contact_messages') {
            // Mark all unread messages as read
            $query = "UPDATE contact_messages SET status = 'read' WHERE status = 'unread'";
            $stmt = $db->prepare($query);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = 'تم تحديد جميع الرسائل كمقروءة بنجاح';
            } else {
                $_SESSION['error'] = 'حدث خطأ أثناء تحديث حالة الرسائل';
            }
        }
    } catch (PDOException $e) {
        error_log("Error in $itemType management: " . $e->getMessage());
        $_SESSION['error'] = 'حدث خطأ في قاعدة البيانات';
    }
    
    // Redirect back with the same tab and status filter
    $tab = isset($_POST['current_tab']) ? trim($_POST['current_tab']) : 'testimonials';
    $status = isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : '';
    header('Location: ' . $_SERVER['PHP_SELF'] . '?tab=' . urlencode($tab) . $status);
    exit();
}

// =============================
// Page Setup & Variables
// =============================
$activeTab = isset($_GET['tab']) && in_array($_GET['tab'], ['testimonials', 'contact_messages']) 
    ? $_GET['tab'] 
    : 'testimonials';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$status = isset($_GET['status']) ? trim($_GET['status']) : ($activeTab === 'contact_messages' ? 'unread' : 'all');
$offset = ($page - 1) * $items_per_page;

// =============================
// Data Fetching
// =============================
if ($activeTab === 'testimonials') {
    // Fetch testimonials data
    $whereClause = '';
    $params = [];

    if (in_array($status, ALLOWED_TESTIMONIAL_STATUSES)) {
        $whereClause = 'WHERE t.status = :status';
        $params[':status'] = $status;
    }

    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM testimonials t $whereClause";
    $stmt = $db->prepare($countQuery);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $totalItems = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalItems / $items_per_page);

    // Get testimonials with user information
    $query = "SELECT t.*, u.username 
              FROM testimonials t 
              LEFT JOIN users u ON t.user_id = u.id 
              $whereClause 
              ORDER BY t.created_at DESC 
              LIMIT :limit OFFSET :offset";

    $stmt = $db->prepare($query);

    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Fetch contact messages data
    $whereClause = '';
    $params = [];

    if (in_array($status, ALLOWED_MESSAGE_STATUSES)) {
        $whereClause = 'WHERE status = :status';
        $params[':status'] = $status;
    }

    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM contact_messages $whereClause";
    $stmt = $db->prepare($countQuery);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $totalItems = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalItems / $items_per_page);

    // Get contact messages
    $query = "SELECT * FROM contact_messages 
              $whereClause 
              ORDER BY created_at DESC 
              LIMIT :limit OFFSET :offset";

    $stmt = $db->prepare($query);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unread count for badge
    $unreadCount = $db->query("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'")->fetch(PDO::FETCH_ASSOC)['count'];
}

// =============================
// Include Header
// =============================
require_once __DIR__ . '/../includes/header.php';
?>

<!-- =============================
// Main Content
// ============================= -->
<div class="container mt-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-comments me-2"></i>إدارة التعليقات والرسائل</h1>
        <?php if ($activeTab === 'contact_messages' && isset($unreadCount) && $unreadCount > 0): ?>
            <form method="post" class="d-inline" onsubmit="return confirm('هل أنت متأكد من تحديد جميع الرسائل كمقروءة؟')">
                <input type="hidden" name="action" value="mark_all_read">
                <input type="hidden" name="item_type" value="contact_messages">
                <input type="hidden" name="current_tab" value="<?= htmlspecialchars($activeTab) ?>">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="fas fa-envelope-open-text me-1"></i> تحديد الكل كمقروء
                </button>
            </form>
        <?php endif; ?>
    </div>
    
    <!-- Flash Messages -->
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <!-- Tabs Navigation -->
    <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $activeTab === 'testimonials' ? 'active' : '' ?>" 
               href="?tab=testimonials" 
               role="tab">
                <i class="fas fa-comments me-1"></i> التعليقات والآراء
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link position-relative <?= $activeTab === 'contact_messages' ? 'active' : '' ?>" 
               href="?tab=contact_messages" 
               role="tab">
                <i class="fas fa-envelope me-1"></i> رسائل التواصل
                <?php if (isset($unreadCount) && $unreadCount > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                        <?= (int)$unreadCount ?>
                        <span class="visually-hidden">رسائل غير مقروءة</span>
                    </span>
                <?php endif; ?>
            </a>
        </li>
    </ul>
    
    <!-- Main Content Card -->
    <div class="card">
        <!-- Card Header with Filter Buttons -->
        <?php if ($activeTab === 'testimonials'): ?>
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-comments me-2"></i>
                التعليقات والآراء
            </div>
            <div>
                <div class="btn-group" role="group">
                    <a href="?tab=testimonials&status=all" class="btn btn-outline-primary <?= $status === 'all' ? 'active' : '' ?>">
                        الكل
                    </a>
                    <a href="?tab=testimonials&status=pending" class="btn btn-outline-primary <?= $status === 'pending' ? 'active' : '' ?>">
                        المعلقة
                    </a>
                    <a href="?tab=testimonials&status=approved" class="btn btn-outline-primary <?= $status === 'approved' ? 'active' : '' ?>">
                        المقبولة
                    </a>
                    <a href="?tab=testimonials&status=rejected" class="btn btn-outline-primary <?= $status === 'rejected' ? 'active' : '' ?>">
                        المرفوضة
                    </a>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-envelope me-2"></i>
                رسائل التواصل
            </div>
            <div>
                <div class="btn-group" role="group">
                    <a href="?tab=contact_messages&status=all" class="btn btn-outline-primary <?= $status === 'all' ? 'active' : '' ?>">
                        الكل
                    </a>
                    <a href="?tab=contact_messages&status=unread" class="btn btn-outline-primary <?= $status === 'unread' ? 'active' : '' ?>">
                        غير مقروءة
                        <?php if (isset($unreadCount) && $unreadCount > 0): ?>
                            <span class="badge bg-danger ms-1"><?= (int)$unreadCount ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="?tab=contact_messages&status=read" class="btn btn-outline-primary <?= $status === 'read' ? 'active' : '' ?>">
                        مقروءة
                    </a>
                    <a href="?tab=contact_messages&status=replied" class="btn btn-outline-primary <?= $status === 'replied' ? 'active' : '' ?>">
                        تم الرد
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Card Body -->
        <div class="card-body">
            <?php if (empty($items)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-<?= $activeTab === 'testimonials' ? 'comment-slash' : 'inbox' ?> fa-3x text-muted mb-3"></i>
                    <p class="text-muted">
                        <?= $activeTab === 'testimonials' ? 'لا توجد آراء لعرضها' : 'لا توجد رسائل لعرضها' ?>
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <div class="mb-4 border-bottom pb-3 <?= ($activeTab === 'contact_messages' && $item['status'] === 'unread') ? 'bg-light' : '' ?>">
                        <?php if ($activeTab === 'testimonials'): ?>
                        <!-- Testimonial Item -->
                        <div class="d-flex">
                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center me-3 img-50x50-circle">
                                <i class="fas fa-user text-white"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h5 class="mb-1">
                                            <?= htmlspecialchars($item['name'] ?? 'مستخدم مجهول') ?>
                                        </h5>
                                        <small class="text-muted">
                                            <i class="far fa-clock me-1"></i>
                                            <?= date('Y/m/d H:i', strtotime($item['created_at'])) ?>
                                            <span class="badge bg-<?= $item['status'] === 'approved' ? 'success' : ($item['status'] === 'rejected' ? 'danger' : 'warning') ?>">
                                                <?= $item['status'] === 'approved' ? 'مقبول' : ($item['status'] === 'rejected' ? 'مرفوض' : 'قيد المراجعة') ?>
                                            </span>
                                        </small>
                                    </div>
                                </div>
                                <p class="mb-2"><?= nl2br(htmlspecialchars($item['testimonial'])) ?></p>
                                <div class="d-flex">
                                    <?php if ($item['status'] !== 'approved'): ?>
                                        <button type="button" class="btn btn-sm btn-success me-2"
                                                onclick="showApproveModal(<?= (int)$item['id'] ?>, '<?= htmlspecialchars($item['name'] ?? 'مستخدم مجهول', ENT_QUOTES) ?>')">
                                            <i class="fas fa-check"></i> قبول
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($item['status'] !== 'rejected'): ?>
                                        <button type="button" class="btn btn-sm btn-warning me-2" 
                                                onclick="confirmReject(<?= (int)$item['id'] ?>, '<?= htmlspecialchars($item['name'] ?? 'مستخدم مجهول', ENT_QUOTES) ?>', 'testimonial')">
                                            <i class="fas fa-times"></i> رفض
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button type="button" class="btn btn-sm btn-outline-danger me-2" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#deleteModal"
                                            data-delete-url="testimonials_management.php"
                                            data-item-name="<?php echo htmlspecialchars($item['name'], ENT_QUOTES); ?>"
                                            data-item-id="<?php echo $item['id']; ?>"
                                            data-item-type="<?php echo $activeTab; ?>"
                                            data-form-id="<?php echo $item['id']; ?>"
                                            data-form-action="delete"
                                            data-form-item-type="testimonial"
                                            data-form-current-tab="<?php echo htmlspecialchars($activeTab); ?>">
                                        <i class="fas fa-trash"></i> حذف
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <!-- Contact Message Item -->
                        <div class="d-flex">
                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center me-3 img-50x50-circle">
                                <i class="fas fa-user text-white"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h5 class="mb-1">
                                            <?= htmlspecialchars($item['name']) ?>
                                            <small class="text-muted">
                                                &lt;<?= htmlspecialchars($item['email']) ?>&gt;
                                            </small>
                                            <?php if (!empty($item['phone'])): ?>
                                                <small class="text-muted ms-2">
                                                    <i class="fas fa-phone-alt me-1"></i>
                                                    <?= htmlspecialchars($item['phone']) ?>
                                                </small>
                                            <?php endif; ?>
                                        </h5>
                                        <small class="text-muted">
                                            <i class="far fa-clock me-1"></i>
                                            <?= date('Y/m/d H:i', strtotime($item['created_at'])) ?>
                                            <span class="mx-2">|</span>
                                            <i class="fas fa-tag me-1"></i>
                                            <span class="badge bg-<?= 
                                                $item['status'] === 'unread' ? 'primary' : (
                                                $item['status'] === 'read' ? 'info' : (
                                                $item['status'] === 'replied' ? 'success' : 'secondary'
                                            )) ?>">
                                                <?= 
                                                    $item['status'] === 'unread' ? 'غير مقروءة' : (
                                                    $item['status'] === 'read' ? 'مقروءة' : (
                                                    $item['status'] === 'replied' ? 'تم الرد' : 'مجهولة'
                                                )) ?>
                                            </span>
                                        </small>
                                    </div>
                                </div>
                                <?php if (!empty($item['subject'])): ?>
                                    <h6 class="fw-bold mb-2"><?= htmlspecialchars($item['subject']) ?></h6>
                                <?php endif; ?>
                                <p class="mb-2"><?= nl2br(htmlspecialchars($item['message'])) ?></p>
                                <div class="mt-2 small text-muted">
                                    <div><i class="fas fa-globe me-1"></i> IP: <?= htmlspecialchars($item['ip_address']) ?></div>
                                    <div><i class="fas fa-desktop me-1"></i> <?= htmlspecialchars($item['user_agent']) ?></div>
                                </div>
                            </div>
                            <div class="d-flex">
                                <?php if ($item['status'] === 'unread'): ?>
                                    <form method="post" class="me-2">
                                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                        <input type="hidden" name="action" value="read">
                                        <input type="hidden" name="item_type" value="contact_message">
                                        <input type="hidden" name="current_tab" value="<?= htmlspecialchars($activeTab) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-envelope-open"></i> تحديد كمقروءة
                                        </button>
                                    </form>
                                <?php elseif ($item['status'] === 'read'): ?>
                                    <form method="post" class="me-2">
                                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                        <input type="hidden" name="action" value="replied">
                                        <input type="hidden" name="item_type" value="contact_message">
                                        <input type="hidden" name="current_tab" value="<?= htmlspecialchars($activeTab) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-reply"></i> تم الرد
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <button type="button" class="btn btn-sm btn-outline-danger me-2" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#deleteModal"
                                        data-delete-url="testimonials_management.php"
                                        data-item-name="<?php echo htmlspecialchars($item['name'], ENT_QUOTES); ?>"
                                        data-item-id="<?php echo $item['id']; ?>"
                                        data-item-type="<?php echo $activeTab; ?>"
                                        data-form-id="<?php echo $item['id']; ?>"
                                        data-form-action="delete"
                                        data-form-item-type="contact_message"
                                        data-form-current-tab="<?php echo htmlspecialchars($activeTab); ?>">
                                    <i class="fas fa-trash"></i> حذف
                                </button>
                                
                                <a href="mailto:<?= htmlspecialchars($item['email']) ?>?subject=Re: <?= urlencode($item['subject']) ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-reply"></i> رد
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="card-footer">
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center mb-0">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?tab=<?= htmlspecialchars($activeTab) ?>&page=<?= $page - 1 ?><?= $status !== 'all' ? '&status=' . urlencode($status) : '' ?>" aria-label="Previous">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?tab=<?= htmlspecialchars($activeTab) ?>&page=<?= $i ?><?= $status !== 'all' ? '&status=' . urlencode($status) : '' ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?tab=<?= htmlspecialchars($activeTab) ?>&page=<?= $page + 1 ?><?= $status !== 'all' ? '&status=' . urlencode($status) : '' ?>" aria-label="Next">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- =============================
     JavaScript Functions
     ============================= -->
<script>
// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Handle approval confirmations
    document.querySelectorAll('form[onsubmit*="confirm"]').forEach(form => {
        form.addEventListener('submit', function(e) {
            const action = this.querySelector('input[name="action"]').value;
            const itemType = this.querySelector('input[name="item_type"]').value;
            
            let message = '';
            if (action === 'approved') {
                message = 'هل أنت متأكد من قبول هذا الرأي؟';
            } else if (action === 'read') {
                message = 'هل أنت متأكد من تحديد هذه الرسالة كمقروءة؟';
            } else if (action === 'replied') {
                message = 'هل أنت متأكد من تحديد هذه الرسالة كأنها تم الرد عليها؟';
            }
            
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
});

function showApproveModal(id, name) {
  console.log('Approve ID:', id); // Debug: log the ID being set
  $('#approveItemId').val(id);
  $('#approveModalBody').html(
    `<p>هل أنت متأكد من قبول الرأي المقدم من <strong>${name}</strong>؟</p>`
  );
  var modal = new bootstrap.Modal(document.getElementById('approveModal'));
  modal.show();
}
</script>

<!-- =============================
     Reject Confirmation Modal
     ============================= -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="rejectModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>تأكيد الرفض
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="rejectModalBody">
                <!-- Dynamic content will be inserted here by JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>إلغاء
                </button>
                <form method="post" class="d-inline">
                    <input type="hidden" name="id" id="rejectItemId" value="">
                    <input type="hidden" name="action" value="rejected">
                    <input type="hidden" name="item_type" id="rejectItemType" value="">
                    <input type="hidden" name="current_tab" value="<?= htmlspecialchars($activeTab) ?>">
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-times me-1"></i>رفض
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php 
// Set variables for the centralized delete modal
$item_id = 0; // Will be set dynamically via JavaScript
$item_name = ''; // Will be set dynamically via JavaScript
$delete_url = 'testimonials_management.php';
$item_type = 'التوصية';

// Include the centralized delete modal
include '../includes/delete_modal.php'; 
?>

<!-- =============================
     Approve Confirmation Modal (only one instance on page)
     ============================= -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title" id="approveModalLabel">
          <i class="fas fa-check me-2"></i>تأكيد القبول
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post" class="d-inline"> <!-- Form wraps modal footer for correct submit -->
        <div class="modal-body" id="approveModalBody">
          <!-- Dynamic content will be inserted here by JavaScript -->
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="fas fa-times me-1"></i>إلغاء
          </button>
          <input type="hidden" name="id" id="approveItemId" value="">
          <input type="hidden" name="action" value="approved">
          <input type="hidden" name="item_type" value="testimonial">
          <input type="hidden" name="current_tab" value="<?= htmlspecialchars($activeTab) ?>">
          <button type="submit" class="btn btn-success">
            <i class="fas fa-check me-1"></i>قبول
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Include admin JavaScript -->
<?php require_once __DIR__ . '/../includes/admin-js.php'; ?>
