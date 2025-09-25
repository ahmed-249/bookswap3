<?php
/**
 * BookSwap - Index Page
 * Main landing page featuring book slider, statistics, and featured content
 */

// =============================
// Includes & Initializations
// =============================
require_once 'includes/header.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// =============================
// Statistics Queries
// =============================
// Get total number of available books
$total_books = getValue("SELECT COUNT(*) FROM books WHERE status = 'available'");
// Get total number of users
$total_users = getValue("SELECT COUNT(*) FROM users");
// Get total number of exchanges (books with status 'exchanged')
$total_exchanges = getValue("SELECT COUNT(*) FROM books WHERE status = 'exchanged'");
// Get total number of unique cities with users
$total_cities = getValue("SELECT COUNT(DISTINCT city_id) FROM users WHERE city_id > 0");

// =============================
// User State Detection
// =============================
$current_user_id = is_logged_in() ? get_user_id() : 0;
$current_user_state_id = 0;
if (is_logged_in()) {
    $current_user_city_id = get_user_city_id();
    if ($current_user_city_id) {
        $user_city_row = getRow("SELECT state_id FROM cities WHERE id = ?", [$current_user_city_id]);
        if ($user_city_row && !empty($user_city_row['state_id'])) {
            $current_user_state_id = (int)$user_city_row['state_id'];
        }
    }
}

// =============================
// Featured Books (Latest 8, not user's own)
// =============================
$featured_books = getRows(
    "SELECT * FROM books WHERE status = 'available' AND user_id != ? ORDER BY created_at DESC LIMIT 8",
    [$current_user_id]
);

// =============================
// Approved Testimonials
// =============================
$testimonials = getRows(
    "SELECT t.*, u.username, u.profile_image 
     FROM testimonials t 
     LEFT JOIN users u ON t.user_id = u.id 
     WHERE t.status = 'approved' 
     ORDER BY t.created_at DESC 
     LIMIT 5"
);

// =============================
// Hero Slider Books (by state if logged in, else random)
// =============================
if ($current_user_state_id) {
    $hero_books = getRows(
        "SELECT b.*, GROUP_CONCAT(cats.name SEPARATOR ', ') as categories, cities.name as city_name
         FROM books b
         LEFT JOIN book_categories bc ON b.id = bc.book_id
         LEFT JOIN categories cats ON bc.category_id = cats.id
         INNER JOIN users u ON b.user_id = u.id
         LEFT JOIN cities ON u.city_id = cities.id
         WHERE b.status = 'available' AND b.image_path IS NOT NULL
         AND cities.state_id = ? AND b.user_id != ?
         GROUP BY b.id
         ORDER BY b.created_at DESC
         LIMIT 20",
        [$current_user_state_id, $current_user_id]
    );
    $slider_title = 'كتب بالقرب منك';
} else {
    $hero_books = getRows(
        "SELECT b.*, GROUP_CONCAT(c.name SEPARATOR ', ') as categories, cities.name as city_name
         FROM books b
         LEFT JOIN book_categories bc ON b.id = bc.book_id
         LEFT JOIN categories c ON bc.category_id = c.id
         INNER JOIN users u ON b.user_id = u.id
         LEFT JOIN cities ON u.city_id = cities.id
         WHERE b.status = 'available' AND b.image_path IS NOT NULL
         GROUP BY b.id
         ORDER BY RAND()
         LIMIT 20"
    );
    $slider_title = 'كتب مميزة';
}

?>

<!-- ============================= -->
<!-- Hero Section -->
<!-- ============================= -->
<section class="hero-section py-5 bg-light position-relative overflow-hidden">
    <div class="hero-bg-gradient position-absolute top-0 start-0 w-100 h-100"></div>
            <div class="container position-relative container-z2">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <h1 class="display-4 fw-bold mb-3 hero-title-gradient fade-in">مرحباً بكم في BookSwap</h1>
                <p class="lead mb-3 fade-in">منصة تبادل الكتب الأولى في السودان، حيث يمكنك مشاركة كتبك مع الآخرين واكتشاف كتب جديدة بكل سهولة.</p>
                <p class="mb-4 text-secondary fade-in">انضم إلى مجتمع القراء وابدأ رحلتك في تبادل الكتب وتوسيع معرفتك اليوم!</p>
                <div class="d-flex flex-wrap flex-md-nowrap gap-3 mb-3 hero-cta-group">
                    <a href="books.php" class="btn btn-primary btn-lg px-4 d-flex align-items-center justify-content-center fade-in">
                        <i class="fas fa-book-open me-2 "></i> تصفح الكتب
                    </a>
                    <?php if (is_logged_in()): ?>
                        <a href="add_book.php" class="btn btn-outline-primary btn-lg px-4 d-flex align-items-center justify-content-center fade-in">
                            <i class="fas fa-plus-circle me-2"></i> أضف كتابك
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-outline-primary btn-lg px-4 d-flex align-items-center justify-content-center fade-in">
                            <i class="fas fa-user-plus me-2"></i> انضم إلينا
                        </a>
                    <?php endif; ?>
                </div>
                <div class="d-flex flex-wrap gap-3 mb-2 hero-badges">
                    <span class="badge bg-white text-primary shadow-sm px-3 py-2 fs-6"><i class="fas fa-book me-1"></i> +<?= number_format($total_books) ?> كتاب</span>
                    <span class="badge bg-white text-success shadow-sm px-3 py-2 fs-6"><i class="fas fa-users me-1"></i> مجتمع نشط</span>
                    <span class="badge bg-white text-info shadow-sm px-3 py-2 fs-6"><i class="fas fa-bolt me-1"></i> سهل الاستخدام</span>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-slider-wrapper p-2 p-md-4 bg-white rounded-4 shadow-lg">
                    <h3 class="mb-3 text-center fw-bold hero-slider-title"> <?= sanitize_output($slider_title) ?> </h3>
                    <?php if (!empty($hero_books)): ?>
                    <div class="hero-book-slider">
                        <div class="swiper">
                            <div class="swiper-wrapper">
                                <?php foreach ($hero_books as $book): ?>
                                    <div class="swiper-slide">
                                        <div class="book-card">
                                            <div class="book-card-inner">
                                                <div class="book-cover">
                                                    <img src="<?= sanitize_output($book['image_path']) ?>" alt="<?= sanitize_output($book['title']) ?>" class="img-fluid rounded shadow">
                                                </div>
                                                <div class="book-details hero-slider-details">
                                                    <div class="d-flex justify-content-end mb-2">
                                                        <?php if (!empty($book['city_name'])): ?>
                                                            <span class="badge bg-light text-dark city-badge"><i class="fas fa-map-marker-alt me-1"></i> <?= sanitize_output($book['city_name']) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <h5 class="book-title"> <?= sanitize_output($book['title']) ?> </h5>
                                                    <p class="book-author text-muted mb-2">
                                                        <i class="fas fa-user-edit me-1"></i> <?= sanitize_output($book['author']) ?>
                                                    </p>
                                                    <div class="book-actions mt-3">
                                                        <a href="book.php?id=<?= $book['id'] ?>" class="btn-view-details">
                                                            <span class="btn-text">عرض التفاصيل</span>
                                                            <span class="btn-icon">
                                                                <i class="fas fa-arrow-left"></i>
                                                            </span>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="swiper-pagination"></div>
                        </div>
                    </div>
                    <?php else: ?>
                        <img src="assets/hero_image.jfif" alt="BookSwap Hero" class="img-fluid rounded shadow-lg">
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <!-- Decorative SVG Divider -->
            <div class="hero-divider position-absolute w-100">
        <svg viewBox="0 0 1440 80" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill="#f8f9fa" d="M0,0 C480,80 960,0 1440,80 L1440,80 L0,80 Z"></path></svg>
    </div>
</section>

<!-- ============================= -->
<!-- Statistics Section -->
<!-- ============================= -->
<section class="statistics-section py-5">
    <div class="container">
        <h2 class="text-center mb-5">إحصائيات المنصة</h2>
        <div class="row text-center g-4">
            <div class="col-md-3  fade-in">
                <div class="card stat-card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="stat-icon mb-3">
                            <i class="fas fa-book-open fa-3x text-primary"></i>
                        </div>
                        <h3 class="display-4 fw-bold text-primary counter" data-target="<?= $total_books ?>"><?= number_format($total_books) ?></h3>
                        <p class="h5 text-muted">كتاب متاح للتبادل</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3  fade-in">
                <div class="card stat-card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="stat-icon mb-3">
                            <i class="fas fa-users fa-3x text-success"></i>
                        </div>
                        <h3 class="display-4 fw-bold text-success counter" data-target="<?= $total_users ?>"><?= number_format($total_users) ?></h3>
                        <p class="h5 text-muted">عضو في مجتمعنا</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3  fade-in">
                <div class="card stat-card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="stat-icon mb-3">
                            <i class="fas fa-exchange-alt fa-3x text-info"></i>
                        </div>
                        <h3 class="display-4 fw-bold text-info counter" data-target="<?= $total_exchanges ?>"><?= number_format($total_exchanges) ?></h3>
                        <p class="h5 text-muted">عملية تبادل ناجحة</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3  fade-in">
                <div class="card stat-card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="stat-icon mb-3">
                            <i class="fas fa-city fa-3x text-warning"></i>
                        </div>
                        <h3 class="display-4 fw-bold text-warning counter" data-target="<?= $total_cities ?>"><?= number_format($total_cities) ?></h3>
                        <p class="h5 text-muted">مدينة مغطاة</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================= -->
<!-- Featured Books Section -->
<!-- ============================= -->
<section class="featured-books py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">أحدث الكتب المضافة</h2>
            <a href="books.php" class="btn btn-outline-primary">عرض الكل <i class="fas fa-arrow-left me-2"></i></a>
        </div>
        <?php if (!empty($featured_books)): ?>
            <div class="row g-2 g-md-4"> <!-- Use tighter gap on mobile -->
                <?php foreach ($featured_books as $book): ?>
                    <div class="col-6 col-md-6 col-lg-3"> <!-- 2 per row on xs, 2 on md, 4 on lg -->
                        <div class="card book-card-modern h-100 border-0 shadow-sm position-relative p-2 p-md-3 small-book-card">
                            <div class="book-cover-container position-relative mb-2 mb-md-3">
                                <img src="<?= !empty($book['image_path']) ? sanitize_output($book['image_path']) : 'assets/default/default.jpg' ?>" 
                                     class="card-img-top book-img-mobile" alt="<?= sanitize_output($book['title']) ?>">
                                <!-- Status Badge -->
                                <div class="position-absolute top-0 start-0 m-1 m-md-2">
                                    <span class="badge bg-success font-size-08">
                                        <?= $book['status'] === 'available' ? 'متاح' : 'تم التبادل' ?>
                                    </span>
                                </div>
                                <div class="book-overlay d-flex align-items-center justify-content-center">
                                    <a href="book.php?id=<?= $book['id'] ?>" class="btn btn-primary btn-sm px-2 px-md-3">
                                        <i class="fas fa-eye me-1"></i> <span class="d-none d-md-inline">عرض التفاصيل</span>
                                    </a>
                                </div>
                            </div>
                            <div class="card-body d-flex flex-column p-1 p-md-2">
                                <h6 class="card-title text-truncate fw-bold mb-1 mb-md-2" title="<?= sanitize_output($book['title']) ?>" style="font-size: 1rem;">
                                    <?= sanitize_output($book['title']) ?>
                                </h6>
                                <p class="card-text text-muted mb-1 mb-md-2" style="font-size: 0.9rem;">
                                    <i class="fas fa-user-edit me-1"></i> <?= sanitize_output($book['author']) ?>
                                </p>
                                <div class="d-flex justify-content-between align-items-center mt-auto">
                                    <span class="badge bg-secondary" style="font-size: 0.8rem;">
                                        <i class="fas fa-language me-1"></i> <?= sanitize_output($book['language']) ?>
                                    </span>
                                    <span class="badge bg-info" style="font-size: 0.8rem;">
                                        <i class="fas fa-book-open me-1"></i> <?= $book['pages'] ?> صفحة
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle me-2"></i> لا توجد كتب متاحة حاليًا. كن أول من يضيف كتابًا!
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============================= -->
<!-- Testimonials Section -->
<!-- ============================= -->
<?php if (!empty($testimonials) && is_feature_enabled('enable_testimonials')): ?>
<section class="testimonials-section py-5">
    <div class="container">
        <div class="section-header mb-5 text-center">
            <h2 class="fw-bold">آراء الأعضاء</h2>
            <p class="text-muted">ما يقوله أعضاؤنا عنا</p>
            <div class="header-line mx-auto"></div>
        </div>
        <div id="testimonialsCarousel" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-inner">
                <?php foreach (array_chunk($testimonials, 2) as $index => $chunk): ?>
                    <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                        <div class="row g-4">
                            <?php foreach ($chunk as $testimonial): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="testimonial-card-modern p-4 h-100 bg-white rounded shadow-sm">
                                        <div class="testimonial-content">
                                            <div class="testimonial-rating mb-3">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?= $i <= $testimonial['rating'] ? 'text-warning' : 'text-muted' ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                            <p class="testimonial-text fs-5 mb-4">"<?= nl2br(sanitize_output($testimonial['testimonial'])) ?>"</p>
                                            <div class="testimonial-author mt-4 d-flex align-items-center">
                                                <?php if (!empty($testimonial['profile_image'])): ?>
                                                    <img src="<?= sanitize_output($testimonial['profile_image']) ?>" 
                                                         alt="<?= sanitize_output($testimonial['name']) ?>" 
                                                         class="rounded-circle me-3 border border-2" width="50" height="50">
                                                <?php else: ?>
                                                    <div class="user-avatar bg-secondary text-white d-flex align-items-center justify-content-center rounded-circle me-3" 
                                                         class="img-50x50">
                                                        <i class="fas fa-user"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <h6 class="mb-0 fw-bold">
                                                        <?php if (!empty($testimonial['user_id']) && !empty($testimonial['username'])): ?>
                                                            <a href="view_user_profile.php?id=<?= (int)$testimonial['user_id'] ?>" class="text-decoration-none fw-bold">
                                                                <?= sanitize_output($testimonial['username']) ?>
                                                            </a>
                                                        <?php else: ?>
                                                            <?= sanitize_output($testimonial['username'] ?? $testimonial['name']) ?>
                                                        <?php endif; ?>
                                                    </h6>
                                                    <small class="text-muted">عضو في BookSwap</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#testimonialsCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#testimonialsCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============================= -->
<!-- Call to Action Section -->
<!-- ============================= -->
<section class="cta-section py-5 bg-primary text-white position-relative overflow-hidden">
    <div class="cta-bg-pattern position-absolute top-0 start-0 w-100 h-100"></div>
            <div class="container text-center position-relative container-center-z2">
        <h2 class="fw-bold mb-4">هل لديك كتب تريد مشاركتها؟</h2>
        <p class="lead mb-4">انضم إلى مجتمعنا وابدأ في مشاركة كتبك مع الآخرين الآن</p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <?php if (is_logged_in()): ?>
                <a href="add_book.php" class="btn btn-light btn-lg px-4 shadow">
                    <i class="fas fa-plus-circle me-2"></i> أضف كتابك الآن
                </a>
            <?php else: ?>
                <a href="register.php" class="btn btn-light btn-lg px-4 shadow">
                    <i class="fas fa-user-plus me-2"></i> سجل حسابًا جديدًا
                </a>
                <a href="login.php" class="btn btn-outline-light btn-lg px-4 shadow">
                    <i class="fas fa-sign-in-alt me-2"></i> تسجيل الدخول
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ============================= -->
<!-- Categories Section -->
<!-- ============================= -->
<section class="categories-section py-5 bg-light">
    <div class="container">
        <div class="section-header mb-5 text-center">
            <h2 class="fw-bold">تصفح حسب التصنيف</h2>
            <p class="text-muted">اكتشف الكتب حسب اهتماماتك</p>
            <div class="header-line mx-auto"></div>
        </div>
        <div class="row g-4">
            <?php
            // Get top 4 categories with most books, excluding current user's books
            if ($current_user_id > 0) {
                // For logged-in users, exclude their books
                $categories = getRows("
                    SELECT c.*, 
                           (SELECT COUNT(*) 
                            FROM book_categories bc 
                            INNER JOIN books b ON bc.book_id = b.id 
                            WHERE bc.category_id = c.id 
                            AND b.status = 'available'
                            AND b.user_id != ?) as book_count
                    FROM categories c 
                    ORDER BY book_count DESC, c.name
                    LIMIT 4
                ", [$current_user_id]);
            } else {
                // For non-logged-in users, count all available books
                $categories = getRows("
                    SELECT c.*, 
                           (SELECT COUNT(*) 
                            FROM book_categories bc 
                            INNER JOIN books b ON bc.book_id = b.id 
                            WHERE bc.category_id = c.id 
                            AND b.status = 'available') as book_count
                    FROM categories c 
                    ORDER BY book_count DESC, c.name
                    LIMIT 4
                ");
            }
            // If no categories found or less than 4, get some default categories
            if (empty($categories) || count($categories) < 4) {
                $default_categories = [
                    ['id' => 1, 'name' => 'أدب', 'slug' => 'literature', 'book_count' => 0],
                    ['id' => 2, 'name' => 'علوم', 'slug' => 'science', 'book_count' => 0],
                    ['id' => 3, 'name' => 'تكنولوجيا', 'slug' => 'technology', 'book_count' => 0],
                    ['id' => 4, 'name' => 'تطوير ذاتي', 'slug' => 'self-development', 'book_count' => 0]
                ];
                if (!empty($categories)) {
                    $default_ids = array_column($default_categories, 'id');
                    foreach ($default_categories as $default) {
                        $exists = false;
                        foreach ($categories as $cat) {
                            if ($cat['id'] == $default['id']) {
                                $exists = true;
                                break;
                            }
                        }
                        if (!$exists) {
                            $categories[] = $default;
                            if (count($categories) >= 4) break;
                        }
                    }
                    $categories = array_slice($categories, 0, 4);
                } else {
                    $categories = array_slice($default_categories, 0, 4);
                }
            }
            foreach ($categories as $category):
                $category_icon = 'book';
                switch ($category['name']) {
                    case 'أدب': $category_icon = 'book-reader'; break;
                    case 'علوم': $category_icon = 'flask'; break;
                    case 'تكنولوجيا': $category_icon = 'laptop-code'; break;
                    case 'تطوير ذاتي': $category_icon = 'user-graduate'; break;
                    case 'تاريخ': $category_icon = 'landmark'; break;
                    case 'فلسفة': $category_icon = 'brain'; break;
                    case 'دين': $category_icon = 'mosque'; break;
                    case 'أطفال': $category_icon = 'child'; break;
                }
            ?>
                <div class="col-6 col-md-3">
                    <a href="books.php?category=<?= $category['id'] ?>" class="text-decoration-none">
                        <div class="category-card-modern text-center p-4 bg-white rounded shadow-sm h-100 position-relative">
                            <div class="category-icon mb-3 mx-auto d-flex align-items-center justify-content-center rounded-circle bg-light img-70x70">
                                <i class="fas fa-<?= $category_icon ?> fa-2x text-primary"></i>
                            </div>
                            <h5 class="mb-1 fw-bold"><?= sanitize_output($category['name']) ?></h5>
                            <small class="text-muted"><?= $category['book_count'] ?> كتب</small>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5">
            <a href="categories.php" class="btn btn-outline-primary">
                <i class="fas fa-list-ul me-2"></i> عرض جميع التصنيفات
            </a>
        </div>
    </div>
</section>

<!-- ============================= -->
<!-- Page-specific JavaScript & Styles -->
<!-- ============================= -->
<script src="<?= ROOT_URL ?>/assets/js/index.js"></script>

<!-- ============================= -->
<!-- Safety Disclaimer Modal -->
<!-- ============================= -->
<?php include_once 'includes/safety_disclaimer_modal.php'; ?>

<?php include_once 'includes/footer.php'; ?>
