<?php
/**
 * My Books Page
 * Allows users to view, delete, and update the status of their books
 */

// =============================
// Session & Includes
// =============================
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';
ensure_session_started();

// =============================
// Auth: Redirect if not logged in
// =============================
require_login();

// =============================
// DB Connection
// =============================
$pdo = get_database_connection();

$user_id = get_user_id();
$success_message = '';
$error_message = '';

// =============================
// Handle Book Deletion
// =============================
// DEBUG: Log POST data for troubleshooting delete issues
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log('DEBUG POST DATA: ' . print_r($_POST, true));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_book'])) {
    $book_id = (int)$_POST['book_id'];
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error_message = 'رمز التحقق من النموذج غير صالح. يرجى المحاولة مرة أخرى.';
    } else {
        try {
            $pdo = DB::getInstance();
            
            // Get book details for image deletion
            $stmt = $pdo->prepare("SELECT image_path FROM books WHERE id = ? AND user_id = ?");
            $stmt->execute([$book_id, get_user_id()]);
            $book = $stmt->fetch();
            
            if ($book) {
                // Delete the book from the database
                $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
                $stmt->execute([$book_id]);
                
                // Delete the book image if it exists
                if (!empty($book['image_path']) && file_exists($book['image_path'])) {
                    unlink($book['image_path']);
                }
                
                // Delete book categories
                $stmt = $pdo->prepare("DELETE FROM book_categories WHERE book_id = ?");
                $stmt->execute([$book_id]);
                
                $success_message = 'تم حذف الكتاب بنجاح';
            } else {
                $error_message = 'الكتاب غير موجود أو ليس لديك صلاحية لحذفه';
            }
        } catch (PDOException $e) {
            error_log('Error deleting book: ' . $e->getMessage());
            $error_message = 'حدث خطأ أثناء حذف الكتاب';
        }
    }
}

// =============================
// CSRF Token Generation
// =============================
// CSRF tokens are handled by the auth.php system

// =============================
// Fetch User's Books
// =============================
$stmt = $pdo->prepare("SELECT * FROM books WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =============================
// Page Title & Header
// =============================
$page_title = 'كتبي';
include 'includes/header.php';
?>



<main class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <span class="books-section-title"><i class="fas fa-book me-2"></i>كتبي</span>
            <a href="add_book.php" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> إضافة كتاب جديد
            </a>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($books)): ?>
            <div class="books-empty-state text-center">
                <div class="mb-4">
                    <i class="fas fa-book-open fa-4x"></i>
                </div>
                <h3 class="h5 mb-3">لا توجد كتب مضافة بعد</h3>
                <p class="text-muted mb-4">يمكنك إضافة كتبك الخاصة للمشاركة مع الآخرين</p>
                <a href="add_book.php" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> إضافة كتاب جديد
                </a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($books as $book): ?>
                    <div class="col-md-6 col-lg-4" data-item-id="<?php echo $book['id']; ?>">
                        <div class="book-card card h-100">
                            <?php if (!empty($book['image_path'])): ?>
                                <img src="<?php echo htmlspecialchars($book['image_path']); ?>" class="card-img-top img-250x250" alt="<?php echo htmlspecialchars($book['title']); ?>">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center bg-light-250">
                                    <i class="fas fa-book fa-4x text-muted"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                                <h6 class="card-subtitle mb-2 text-muted"><?php echo htmlspecialchars($book['author']); ?></h6>
                                <?php if (!empty($book['description'])): ?>
                                    <p class="card-text flex-grow-1">
                                        <?php 
                                        $description = strip_tags($book['description']);
                                        echo strlen($description) > 100 ? substr($description, 0, 100) . '...' : $description;
                                        ?>
                                    </p>
                                <?php endif; ?>
                                <div class="mt-3 d-flex align-items-center">
                                    <span class="status-badge badge bg-<?php echo $book['status'] === 'available' ? 'success' : 'secondary'; ?> text-white">
                                        <?php echo $book['status'] === 'available' ? 'متاح للتبادل' : 'تم التبادل'; ?>
                                    </span>
                                    <div class="form-check form-switch mb-0 me-2">
                                        <input class="form-check-input status-toggle" type="checkbox" role="switch" 
                                            data-book-id="<?php echo $book['id']; ?>"
                                            <?php echo $book['status'] === 'available' ? 'checked' : ''; ?>>
                                    </div>
                                </div>
                                <div class="mt-3 d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="edit_book.php?id=<?php echo $book['id']; ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-edit me-1"></i> تعديل
                                    </a>
                                    <button type="button" 
                                            class="btn btn-outline-danger btn-sm" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#deleteModal"
                                            data-delete-url="my_books.php"
                                            data-item-name="<?php echo htmlspecialchars($book['title']); ?>"
                                            data-item-id="<?php echo $book['id']; ?>"
                                            data-form-book-id="<?php echo $book['id']; ?>"
                                            data-form-delete-book="1">
                                        <i class="fas fa-trash-alt me-1"></i> حذف
                                    </button>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-top-0 text-muted small">
                                <i class="far fa-calendar-alt me-1"></i> <?php echo date('Y/m/d', strtotime($book['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php 
// Set variables for the centralized delete modal
$item_id = 0; // Will be set dynamically via JavaScript
$item_name = ''; // Will be set dynamically via JavaScript
$delete_url = 'my_books.php';
$item_type = 'الكتاب';

// Include the centralized delete modal
include 'includes/delete_modal.php'; 
?>

<!-- Add CSRF token for JavaScript -->
<input type="hidden" id="csrf_token" value="<?php echo generate_csrf_token(); ?>">

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle status toggle switch
    document.querySelectorAll('.status-toggle').forEach(toggle => {
        toggle.addEventListener('change', function() {
            const bookId = this.dataset.bookId;
            const newStatus = this.checked ? 'available' : 'exchanged';
            const statusBadge = this.closest('.card-body').querySelector('.status-badge');
            
            // Show loading state
            const originalText = statusBadge.textContent;
            statusBadge.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
            
            // Get fresh CSRF token and then send AJAX request
            fetch('get_csrf_token.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Send AJAX request with fresh token
                        return fetch('update_book_status.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `book_id=${bookId}&status=${newStatus}&csrf_token=${data.csrf_token}`
                        });
                    } else {
                        throw new Error('Failed to get CSRF token');
                    }
                })
                .then(response => response.json())
                .then(data => {
                if (data.success) {
                    // Update UI on success
                    statusBadge.className = `badge bg-${newStatus === 'available' ? 'success' : 'secondary'} text-white status-badge`;
                    statusBadge.textContent = newStatus === 'available' ? 'متاح للتبادل' : 'تم التبادل';
                } else {
                    // Revert toggle on error
                    this.checked = !this.checked;
                    statusBadge.className = `badge bg-${!this.checked ? 'success' : 'secondary'} text-white status-badge`;
                    statusBadge.textContent = !this.checked ? 'متاح للتبادل' : 'تم التبادل';
                    alert(data.message || 'حدث خطأ أثناء تحديث حالة الكتاب');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.checked = !this.checked; // Revert toggle
                statusBadge.className = `badge bg-${!this.checked ? 'success' : 'secondary'} text-white status-badge`;
                statusBadge.textContent = !this.checked ? 'متاح للتبادل' : 'تم التبادل';
                alert('حدث خطأ في الاتصال بالخادم');
            });
        });
    });
});
</script>
