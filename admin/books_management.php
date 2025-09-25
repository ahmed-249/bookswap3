<?php
/**
 * Books Management Page
 * 
 * Admin interface for managing books in the BookSwap system.
 * Provides functionality for viewing, searching, filtering, editing, and deleting books.
 * 
 * @author BookSwap Team
 * @version 1.0
 */

// =============================
// Security & Initialization
// =============================
define('IN_ADMIN', true);

// Start output buffering to prevent headers already sent errors
ob_start();

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    // Include path utilities which defines URL constants
    require_once __DIR__ . '/../includes/path_utils.php';
    
    // Redirect to home page if not admin
    header('Location: ' . rtrim(ROOT_URL, '/') . '/index.php');
    exit();
}

// Include database configuration
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// DEBUG: Log POST data for troubleshooting delete issues
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log('DEBUG POST DATA (books_management.php): ' . print_r($_POST, true));
}

// =============================
// Constants & Configuration
// =============================
// Get items per page from settings, default to 10
$items_per_page = (int)get_setting('items_per_page', 10);
const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
const MAX_IMAGE_SIZE = 2 * 1024 * 1024; // 2MB

// =============================
// Status and Condition Options
// =============================
$statusOptions = [
    'available' => 'متاح',
    'exchanged' => 'تم التبادل'
];

$conditionOptions = [
    'new' => 'جديد',
    'excellent' => 'ممتاز',
    'good' => 'جيد',
    'fair' => 'مقبول'
];

// =============================
// Handle Book Deletion (POST from modal)
// =============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_book']) && isset($_POST['book_id'])) {
    $book_id = (int)$_POST['book_id'];
    try {
        // Begin transaction
        $db->beginTransaction();
        // First, delete from book_categories
        $delete_cats = $db->prepare("DELETE FROM book_categories WHERE book_id = ?");
        $delete_cats->execute([$book_id]);
        // Get book image path before deletion
        $get_image = $db->prepare("SELECT image_path FROM books WHERE id = ?");
        $get_image->execute([$book_id]);
        $book_image = $get_image->fetchColumn();
        // Then delete the book
        $delete_book = $db->prepare("DELETE FROM books WHERE id = ?");
        if ($delete_book->execute([$book_id])) {
            // Delete physical image file if exists
            if ($book_image && file_exists($book_image) && strpos($book_image, 'assets/books/') === 0) {
                @unlink($book_image);
            }
            $db->commit();
            $_SESSION['success'] = 'تم حذف الكتاب بنجاح';
        } else {
            throw new Exception('فشل في حذف الكتاب');
        }
    } catch (Exception $e) {
        $db->rollBack();
        error_log('Error deleting book: ' . $e->getMessage());
        $_SESSION['error'] = 'حدث خطأ في قاعدة البيانات';
    }
    header('Location: books_management.php');
    exit();
}

// =============================
// Pagination Setup
// =============================
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $items_per_page;

// =============================
// Build Search & Filter Query
// =============================
$where = [];
$params = [];

// Search filter
if (!empty($_GET['search'])) {
    $search = '%' . trim($_GET['search']) . '%';
    $where[] = "(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

// Status filter
if (!empty($_GET['status']) && array_key_exists($_GET['status'], $statusOptions)) {
    $where[] = "b.status = ?";
    $params[] = $_GET['status'];
}

// Condition filter
if (!empty($_GET['condition']) && array_key_exists($_GET['condition'], $conditionOptions)) {
    $where[] = "b.condition = ?";
    $params[] = $_GET['condition'];
}

// Category filter
if (!empty($_GET['category']) && is_numeric($_GET['category'])) {
    $where[] = "bc.category_id = ?";
    $params[] = (int)$_GET['category'];
}

// User filter
if (!empty($_GET['user']) && is_numeric($_GET['user'])) {
    $where[] = "b.user_id = ?";
    $params[] = (int)$_GET['user'];
}

// Build WHERE clause
$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// =============================
// Get Total Count for Pagination
// =============================
try {
    $countQuery = "SELECT COUNT(DISTINCT b.id) as total 
                  FROM books b 
                  LEFT JOIN book_categories bc ON b.id = bc.book_id 
                  $whereClause";

    $countStmt = $db->prepare($countQuery);
    $countStmt->execute($params);
    $totalItems = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalItems / $items_per_page);
} catch (PDOException $e) {
    error_log('Error getting book count: ' . $e->getMessage());
    $totalItems = 0;
    $totalPages = 1;
}

// =============================
// Fetch Books with Categories
// =============================
try {
    $query = "SELECT b.*, 
              GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') as categories,
              u.username as owner_name
              FROM books b
              LEFT JOIN book_categories bc ON b.id = bc.book_id
              LEFT JOIN categories c ON bc.category_id = c.id
              LEFT JOIN users u ON b.user_id = u.id
              $whereClause
              GROUP BY b.id
              ORDER BY b.created_at DESC
              LIMIT ? OFFSET ?";

    // Add limit and offset to params
    $params[] = $items_per_page;
    $params[] = $offset;

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Error fetching books: ' . $e->getMessage());
    $books = [];
    $_SESSION['error'] = 'حدث خطأ في تحميل الكتب';
}

// =============================
// Fetch Categories for Filter
// =============================
try {
    $categories = $db->query("SELECT id, name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Error fetching categories: ' . $e->getMessage());
    $categories = [];
}

// =============================
// Fetch Users for Filter
// =============================
try {
    $users = $db->query("SELECT id, username FROM users ORDER BY username")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Error fetching users: ' . $e->getMessage());
    $users = [];
}

// =============================
// Include Header
// =============================
require_once __DIR__ . '/../includes/header.php';
?>



<!-- =============================
     Success/Error Messages
     ============================= -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($_SESSION['success']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($_SESSION['error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<!-- =============================
     Main Content
     ============================= -->
<div class="container mt-4">
    <!-- Page Header -->
    <div class="mb-4">
        <h1><i class="fas fa-book me-2"></i>إدارة الكتب</h1>
        <p class="text-muted">إدارة جميع الكتب في النظام</p>
    </div>
    
    <!-- Search and Filter Section -->
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="fas fa-search me-2"></i>البحث والفلترة</h5>
        </div>
        <div class="card-body">
            <form method="get" action="" class="row g-3">
                <!-- Search Input -->
                <div class="col-md-2">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" 
                               placeholder="ابحث عن كتاب..." 
                               value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                        <button class="btn btn-outline-secondary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Category Filter -->
                <div class="col-md-2">
                    <select class="form-select" name="category">
                        <option value="">جميع التصنيفات</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>" 
                                <?= (isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- User Filter -->
                <div class="col-md-2">
                    <select class="form-select" name="user">
                        <option value="">جميع المستخدمين</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= $user['id'] ?>" 
                                <?= (isset($_GET['user']) && $_GET['user'] == $user['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($user['username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Status Filter -->
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="">حالة الكتاب</option>
                        <?php foreach ($statusOptions as $value => $label): ?>
                            <option value="<?= $value ?>" 
                                <?= (isset($_GET['status']) && $_GET['status'] === $value) ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Condition Filter -->
                <div class="col-md-2">
                    <select class="form-select" name="condition">
                        <option value="">حالة الكتاب الفنية</option>
                        <?php foreach ($conditionOptions as $value => $label): ?>
                            <option value="<?= $value ?>" 
                                <?= (isset($_GET['condition']) && $_GET['condition'] === $value) ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Filter Buttons -->
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter me-1"></i> تطبيق
                    </button>
                </div>
                
                <!-- Reset Button -->
                <?php if (!empty($_GET)): ?>
                    <div class="col-md-1">
                        <a href="books_management.php" class="btn btn-outline-secondary w-100" title="إعادة تعيين">
                            <i class="fas fa-times"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <!-- Books Table Section -->
    <div class="card">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-list me-2"></i>قائمة الكتب</h5>
            <div class="d-flex align-items-center">
                <?php if (!empty($_GET)): ?>
                    <small class="text-muted me-3">
                        <i class="fas fa-filter me-1"></i>
                        تم تطبيق الفلتر: 
                        <?php
                        $activeFilters = [];
                        if (!empty($_GET['search'])) $activeFilters[] = 'البحث';
                        if (!empty($_GET['category'])) $activeFilters[] = 'التصنيف';
                        if (!empty($_GET['user'])) $activeFilters[] = 'المستخدم';
                        if (!empty($_GET['status'])) $activeFilters[] = 'الحالة';
                        if (!empty($_GET['condition'])) $activeFilters[] = 'الحالة الفنية';
                        echo implode(', ', $activeFilters);
                        ?>
                    </small>
                <?php endif; ?>
                <span class="badge bg-primary"><?= $totalItems ?> كتاب</span>
            </div>
        </div>
        <div class="card-body">
            <?php if ($totalItems > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>الكتاب</th>
                                <th>المؤلف</th>
                                <th>المالك</th>
                                <th>التصنيف</th>
                                <th>الحالة</th>
                                <th>تاريخ الإضافة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $index => $book): 
                                $rowNumber = ($page - 1) * $items_per_page + $index + 1;
                                $statusClass = $book['status'] === 'available' ? 'success' : 'secondary';
                                $statusText = $statusOptions[$book['status']] ?? $book['status'];
                                $conditionText = $conditionOptions[$book['condition']] ?? $book['condition'];
                            ?>
                                <tr>
                                    <td><?= $rowNumber ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="icon-circle bg-primary-light me-3">
                                                <i class="fas fa-book text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?= htmlspecialchars($book['title']) ?></div>
                                                <small class="text-muted">
                                                    <?= !empty($book['isbn']) ? htmlspecialchars($book['isbn']) : '--' ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($book['author']) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="icon-circle bg-info-light me-2">
                                                <i class="fas fa-user text-info"></i>
                                            </div>
                                            <span><?= htmlspecialchars($book['owner_name'] ?? 'غير محدد') ?></span>
                                        </div>
                                    </td>
                                    <td><?= !empty($book['categories']) ? htmlspecialchars($book['categories']) : '--' ?></td>
                                    <td>
                                        <span class="badge bg-<?= $statusClass ?> me-1"><?= $statusText ?></span>
                                        <small class="text-muted" title="حالة الكتاب: <?= $conditionText ?>">
                                            <i class="fas fa-info-circle"></i>
                                        </small>
                                    </td>
                                    <td><?= date('Y-m-d', strtotime($book['created_at'])) ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-primary edit-book-btn"
                                                    data-book-id="<?= $book['id'] ?>"
                                                    data-book-title="<?= htmlspecialchars($book['title'], ENT_QUOTES) ?>"
                                                    data-book-author="<?= htmlspecialchars($book['author'], ENT_QUOTES) ?>"
                                                    data-book-status="<?= $book['status'] ?>"
                                                    data-book-condition="<?= $book['condition'] ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" 
                                            class="btn btn-sm btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#deleteModal"
                                            data-delete-url="books_management.php"
                                            data-item-name="<?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-item-id="<?= $book['id'] ?>"
                                            data-form-book-id="<?= $book['id'] ?>"
                                            data-form-item-type="book"
                                            data-form-delete-book="1">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <!-- Previous Page -->
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" aria-label="السابق">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                            
                            <!-- Page Numbers -->
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <!-- Next Page -->
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" aria-label="التالي">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
                
            <?php else: ?>
                <!-- Empty State -->
                <div class="text-center py-5">
                    <div class="display-1 text-muted mb-3">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <h4 class="text-muted">لا توجد كتب متاحة</h4>
                    <p class="text-muted">
                        <?= !empty($_GET) ? 'لم يتم العثور على كتب تطابق معايير البحث المحددة' : 'لم يتم إضافة أي كتب بعد' ?>
                    </p>
                    <?php if (!empty($_GET)): ?>
                        <a href="books_management.php" class="btn btn-primary mt-3">
                            <i class="fas fa-undo me-1"></i> عرض جميع الكتب
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- =============================
     JavaScript Functions
     ============================= -->
<script>
// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    let editModal = null;
    
    // Handle edit book button clicks
    document.querySelectorAll('.edit-book-btn').forEach(button => {
        button.addEventListener('click', function() {
            const bookId = this.getAttribute('data-book-id');
            const bookTitle = this.getAttribute('data-book-title');
            const bookAuthor = this.getAttribute('data-book-author');
            const bookStatus = this.getAttribute('data-book-status');
            const bookCondition = this.getAttribute('data-book-condition');
            
            // Set values in the form
            document.getElementById('editBookId').value = bookId;
            document.getElementById('editTitle').value = bookTitle;
            document.getElementById('editAuthor').value = bookAuthor;
            document.getElementById('editStatus').value = bookStatus;
            document.getElementById('editCondition').value = bookCondition;
            
            // Show the modal
            const modalElement = document.getElementById('editBookModal');
            editModal = new bootstrap.Modal(modalElement);
            editModal.show();
        });
    });

    // Handle edit form submission
    const editForm = document.getElementById('editBookForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('update_book.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('تم تحديث الكتاب بنجاح', 'success');
                    // Close modal properly
                    if (editModal) {
                        editModal.hide();
                    }
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    showAlert(data.message || 'حدث خطأ أثناء تحديث الكتاب', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('حدث خطأ أثناء تحديث الكتاب', 'danger');
            });
        });
    }
    
    // Handle modal hidden event to ensure proper cleanup
    const modalElement = document.getElementById('editBookModal');
    if (modalElement) {
        modalElement.addEventListener('hidden.bs.modal', function () {
            // Reset form
            editForm.reset();
            
            // Clear any error states
            const inputs = editForm.querySelectorAll('.is-invalid');
            inputs.forEach(input => input.classList.remove('is-invalid'));
            
            // Remove modal backdrop if it exists
            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) {
                backdrop.remove();
            }
            
            // Remove modal-open class from body
            document.body.classList.remove('modal-open');
            document.body.style.paddingRight = '';
            
            // Reset modal instance
            editModal = null;
        });
    }
    
    // Handle escape key and backdrop click
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && editModal) {
            editModal.hide();
        }
    });
    
    // Handle backdrop click
    modalElement.addEventListener('click', function(e) {
        if (e.target === this) {
            editModal.hide();
        }
    });
});
</script>

<!-- =============================
     Edit Book Modal
     ============================= -->
<div class="modal fade" id="editBookModal" tabindex="-1" aria-labelledby="editBookModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="editBookModalLabel">
                    <i class="fas fa-edit me-2"></i>تعديل بيانات الكتاب
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editBookForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="book_id" id="editBookId">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="editTitle" class="form-label">عنوان الكتاب *</label>
                            <input type="text" class="form-control" id="editTitle" name="title" required>
                        </div>
                        <div class="col-md-6">
                            <label for="editAuthor" class="form-label">المؤلف *</label>
                            <input type="text" class="form-control" id="editAuthor" name="author" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <label for="editStatus" class="form-label">حالة التوفر *</label>
                            <select class="form-select" id="editStatus" name="status" required>
                                <?php foreach ($statusOptions as $value => $label): ?>
                                    <option value="<?= $value ?>"><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="editCondition" class="form-label">حالة الكتاب *</label>
                            <select class="form-select" id="editCondition" name="condition" required>
                                <?php foreach ($conditionOptions as $value => $label): ?>
                                    <option value="<?= $value ?>"><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="editImage" class="form-label">صورة الكتاب (اختياري)</label>
                            <input type="file" class="form-control" id="editImage" name="image" accept="image/*">
                            <small class="text-muted">اتركه فارغًا إذا كنت لا تريد تغيير الصورة</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> إلغاء
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>حفظ التغييرات
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
// Set variables for the centralized delete modal
$item_id = 0; // Will be set dynamically via JavaScript
$item_name = ''; // Will be set dynamically via JavaScript
$delete_url = 'books_management.php';
$item_type = 'الكتاب';

// Include the centralized delete modal
include '../includes/delete_modal.php'; 
?>

<!-- Include admin JavaScript -->
<?php require_once __DIR__ . '/../includes/admin-js.php'; ?>
