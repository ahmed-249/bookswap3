<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';
require_once 'models/User.php';
require_once 'models/Book.php';
ensure_session_started();

// Validate user ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    set_flash_message('danger', 'معرف المستخدم غير صالح');
    header('Location: index.php');
    exit();
}
$user_id = (int)$_GET['id'];

$db = get_database_connection();
$userModel = new User($db);
if (!$userModel->getById($user_id)) {
    set_flash_message('danger', 'المستخدم غير موجود');
    header('Location: index.php');
    exit();
}

$bookModel = new Book($db);
$user_books_stmt = $bookModel->readByUser($user_id);
$user_books = $user_books_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'الملف الشخصي: ' . safe_output($userModel->username);
include 'includes/header.php';
?>
<div class="container py-5 user-profile-page">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card mb-4 shadow-sm border-0 rounded-4">
                <div class="card-body d-flex align-items-center gap-4 flex-wrap flex-md-nowrap">
                    <img src="<?php echo !empty($userModel->profile_image) ? safe_url($userModel->profile_image) : 'assets/profiles/default.png'; ?>" class="rounded-circle border border-3 border-primary" width="110" height="110" alt="<?php echo safe_output($userModel->username); ?>">
                    <div class="flex-grow-1">
                        <h3 class="mb-2 fw-bold text-primary"><?php echo safe_output($userModel->username); ?></h3>
                        <p class="mb-2"><i class="fas fa-envelope me-2"></i><?php echo safe_output($userModel->email); ?></p>
                        <?php if (!empty($userModel->city_name)): ?>
                        <p class="mb-2"><i class="fas fa-map-marker-alt me-2"></i><?php echo safe_output($userModel->city_name); ?><?php if (!empty($userModel->state_name)) echo ' - ' . safe_output($userModel->state_name); ?></p>
                        <?php endif; ?>
                        <p class="mb-0 text-muted small"><i class="far fa-calendar-alt me-2"></i>عضو منذ <?php echo date('Y/m/d', strtotime($userModel->created_at)); ?></p>
                    </div>
                </div>
            </div>
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white border-0 rounded-top-4 pb-2">
                    <h5 class="mb-0 fw-bold text-secondary"><i class="fas fa-book me-2"></i>كتب <?php echo safe_output($userModel->username); ?> <span class="badge bg-primary rounded-pill ms-2"><?php echo (int)$userModel->books_count; ?></span></h5>
                </div>
                <div class="card-body">
                    <?php if (empty($user_books)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-book-open fa-2x mb-3"></i>
                            <div>لا توجد كتب مضافة لهذا المستخدم بعد.</div>
                        </div>
                    <?php else: ?>
                        <div class="row g-4">
                            <?php foreach ($user_books as $book): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="card h-100 border-0 shadow-sm rounded-3">
                                        <img src="<?php echo !empty($book['image_path']) ? safe_url($book['image_path']) : 'assets/books/default.jpg'; ?>" class="card-img-top rounded-top-3" alt="<?php echo safe_output($book['title']); ?>">
                                        <div class="card-body">
                                            <h6 class="card-title mb-2">
                                                <a href="book.php?id=<?php echo $book['id']; ?>" class="text-decoration-none text-dark fw-bold">
                                                    <?php echo safe_output(mb_strlen($book['title']) > 40 ? mb_substr($book['title'], 0, 40) . '...' : $book['title']); ?>
                                                </a>
                                            </h6>
                                            <p class="text-muted small mb-0"><i class="fas fa-user-edit me-1"></i><?php echo safe_output($book['author']); ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?> 