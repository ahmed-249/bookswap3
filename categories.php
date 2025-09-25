<?php
// =============================
// Book Categories Page
// =============================
// Shows all book categories with book counts
// Security: All output is escaped, no user input in queries
// =============================

require_once 'includes/auth.php';    // Auth/session helpers
require_once 'includes/functions.php';
require_once 'includes/db.php';

// -----------------------------
// Page Title
// -----------------------------
$page_title = "تصنيفات الكتب";

// -----------------------------
// Database Connection
// -----------------------------
ensure_session_started();
$db = get_database_connection();

// -----------------------------
// Fetch All Categories with Book Counts
// -----------------------------
// Get current user ID to exclude their books from counts
$current_user_id = is_logged_in() ? get_user_id() : 0;

// Uses a subquery to count books per category, excluding current user's books
if ($current_user_id > 0) {
    // For logged-in users, exclude their books
    $query = "SELECT c.*, 
              (SELECT COUNT(*) 
               FROM book_categories bc 
               INNER JOIN books b ON bc.book_id = b.id 
               WHERE bc.category_id = c.id 
               AND b.status = 'available'
               AND b.user_id != :current_user_id) as book_count
              FROM categories c
              ORDER BY c.name ASC";
} else {
    // For non-logged-in users, count all available books
    $query = "SELECT c.*, 
              (SELECT COUNT(*) 
               FROM book_categories bc 
               INNER JOIN books b ON bc.book_id = b.id 
               WHERE bc.category_id = c.id 
               AND b.status = 'available') as book_count
              FROM categories c
              ORDER BY c.name ASC";
}
$stmt = $db->prepare($query);
if ($current_user_id > 0) {
    $stmt->bindParam(':current_user_id', $current_user_id, PDO::PARAM_INT);
}
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// -----------------------------
// Include Header
// -----------------------------
include_once 'includes/header.php';
?>

<div class="container py-5">
    <!-- Page Header -->
    <div class="row mb-5">
        <div class="col-12 text-center">
            <h1 class="display-5 fw-bold mb-3">
                <i class="fas fa-tags text-primary me-2"></i>
                تصنيفات الكتب
            </h1>
            <p class="lead text-muted">
                استكشف مجموعتنا المتنوعة من الكتب المصنفة حسب الموضوع
            </p>
            <div class="d-flex justify-content-center gap-3 mt-4">
                <a href="books.php" class="btn btn-outline-primary">
                    <i class="fas fa-book me-2"></i>تصفح جميع الكتب
                </a>
                <?php if (!is_logged_in()): ?>
                    <a href="register.php" class="btn btn-primary">
                        <i class="fas fa-user-plus me-2"></i>انضم إلينا
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Categories Grid -->
    <div class="row g-4">
        <?php
        // Icon mapping for known categories
        $icons = [
            'أدب' => 'fa-book-open',
            'علوم' => 'fa-flask',
            'تكنولوجيا' => 'fa-laptop-code',
            'تطوير ذاتي' => 'fa-user-graduate',
            'تاريخ' => 'fa-landmark',
            'فلسفة' => 'fa-brain',
            'دين' => 'fa-mosque',
            'أطفال' => 'fa-child',
            'طبخ' => 'fa-utensils',
            'فنون' => 'fa-palette'
        ];
        ?>
        <?php foreach ($categories as $category): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm hover-scale">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <div class="category-icon bg-primary bg-opacity-10 p-3 rounded-circle me-3">
                                <i class="fas fa-fw <?php echo $icons[$category['name']] ?? 'fa-tag'; ?> text-primary"></i>
                            </div>
                            <div>
                                <h3 class="h5 mb-0">
                                    <a href="books.php?category=<?php echo (int)$category['id']; ?>" class="text-dark text-decoration-none">
                                        <?php echo safe_output($category['name']); ?>
                                    </a>
                                </h3>
                                <span class="badge bg-primary bg-opacity-10 text-primary">
                                    <?php echo (int)$category['book_count']; ?> كتاب
                                </span>
                            </div>
                        </div>
                        <p class="text-muted mb-0">
                            <?php echo safe_output($category['description']); ?>
                        </p>
                    </div>
                    <div class="card-footer bg-transparent border-top-0 pt-0">
                        <a href="books.php?category=<?php echo (int)$category['id']; ?>" class="btn btn-sm btn-outline-primary w-100">
                            <i class="fas fa-eye me-1"></i> تصفح الكتب
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Call to Action for Guests -->
    <?php if (!is_logged_in()): ?>
        <div class="row mt-5">
            <div class="col-12">
                <div class="card border-0 bg-light">
                    <div class="card-body p-4 text-center">
                        <h3 class="h4 mb-3">هل ترغب في إضافة كتبك الخاصة للمبادلة؟</h3>
                        <p class="text-muted mb-4">انضم إلى مجتمع BookSwap وابدأ في مشاركة وتبادل الكتب مع القراء الآخرين</p>
                        <a href="register.php" class="btn btn-primary px-4">
                            <i class="fas fa-user-plus me-2"></i>سجل حساباً جديداً
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>



<?php include_once 'includes/footer.php'; ?>
