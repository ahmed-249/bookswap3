<?php
/**
 * Header Template
 * 
 * Main header file with navigation, security checks, and common includes.
 * Handles maintenance mode, user authentication, and responsive navigation.
 * 
 * @package BookSwap
 * @version 1.0
 */

// HTTPS enforcement - only if FORCE_HTTPS is enabled
if (defined('FORCE_HTTPS') && FORCE_HTTPS) {
    if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
        $redirect = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        header('Location: ' . $redirect);
        exit();
    }
}

// ============================================================================
// SECURITY AND ACCESS CONTROL
// ============================================================================

// Check if current page is in admin area
if (!defined('IN_ADMIN_AREA')) {
    define('IN_ADMIN_AREA', strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false);
}

// Prevent direct access to this file
if (!defined('IN_ADMIN') && basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header('HTTP/1.0 403 Forbidden');
    exit('Access Denied');
}

// ============================================================================
// SESSION AND DEPENDENCIES
// ============================================================================

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
if (!function_exists('is_logged_in')) {
    require_once __DIR__ . '/auth.php';
}

// Include functions for settings
if (!function_exists('get_setting')) {
    require_once __DIR__ . '/functions.php';
}

// Include path utilities which defines URL constants
require_once __DIR__ . '/path_utils.php';

// ============================================================================
// MAINTENANCE MODE CHECK
// ============================================================================

// Check maintenance mode (skip for admin pages and login pages)
if (!IN_ADMIN_AREA && !in_array(basename($_SERVER['PHP_SELF']), ['login.php', 'register.php', 'forgot_password.php', 'reset_password.php']) && is_maintenance_mode()) {
    // Allow admin users to bypass maintenance mode
    if (!is_logged_in() || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
        http_response_code(503);
        ?>
        <!DOCTYPE html>
        <html lang="ar" dir="rtl">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>الموقع في وضع الصيانة - BookSwap</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            <link rel="stylesheet" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/assets/css/style.css">
            <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">

        </head>
        <body>
            <div class="maintenance-container">
                <div class="maintenance-card">
                    <div class="maintenance-icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <h1 class="mb-4">الموقع في وضع الصيانة</h1>
                    <p class="lead mb-4"><?= htmlspecialchars(get_maintenance_message(), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-muted">نعتذر عن الإزعاج. سنعود قريباً!</p>
                    <div class="mt-4">
                        <?php if (!is_logged_in()): ?>
                            <a href="login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول للمشرفين
                            </a>
                        <?php else: ?>
                            <div class="d-flex gap-2 justify-content-center">
                                <span class="text-muted">مرحباً، <?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                <a href="logout.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-sign-out-alt me-1"></i>تسجيل الخروج
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
}

// Define BASE_URL for backward compatibility
if (!defined('BASE_URL')) {
    define('BASE_URL', ROOT_URL);
}

// ============================================================================
// HTML HEADER AND META TAGS
// ============================================================================
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="BookSwap - منصة تبادل الكتب بين محبي القراءة">
    <meta name="keywords" content="كتب, تبادل, قراءة, مكتبة, BookSwap">
    <meta name="author" content="BookSwap Team">
    <title>BookSwap - تبادل الكتب</title>
    
    <!-- External CSS Libraries -->
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/assets/css/style.css">
</head>
<body>
    <!-- Page Loader -->
    <div id="page-loader" class="page-loader">
        <div class="loader-spinner"></div>
    </div>
    
    <!-- ============================================================================
         NAVIGATION BAR
         ============================================================================ -->
    <nav class="navbar navbar-expand-lg navbar-light sticky-top">
        <div class="container">
            <!-- Brand -->
            <a class="navbar-brand" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/index.php">
                <i class="fas fa-book-open me-2"></i>BookSwap
            </a>
            
            <!-- Mobile Toggle -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <!-- Navigation Items -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>" 
                           href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/index.php">
                            <i class="fas fa-home me-1"></i>الرئيسية
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'books.php' ? 'active' : '' ?>" 
                           href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/books.php">
                            <i class="fas fa-book me-1"></i>الكتب
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'categories.php' ? 'active' : '' ?>" 
                           href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/categories.php">
                            <i class="fas fa-tags me-1"></i>التصنيفات
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'about.php' ? 'active' : '' ?>" 
                           href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/about.php">
                            <i class="fas fa-info-circle me-1"></i>من نحن
                        </a>
                    </li>
                    <?php if (is_feature_enabled('enable_testimonials')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'contact.php' ? 'active' : '' ?>" 
                           href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/contact.php">
                            <i class="fas fa-envelope me-1"></i>اتصل بنا
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                
                <!-- Search Form -->
                <form class="search-form d-none d-md-block me-3" action="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/books.php" method="GET">
                    <div class="position-relative">
                        <input type="text" class="form-control search-input" name="search" 
                               placeholder="ابحث عن كتاب..." 
                               value="<?= htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               aria-label="Search books">
                        <button type="submit" class="search-btn" aria-label="Submit search">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
                
                <!-- User Menu -->
                <ul class="navbar-nav">
                    <?php if (is_logged_in()): ?>
                        <!-- Notification Icon -->
                        <li class="nav-item me-2">
                            <a class="nav-link position-relative" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/dashboard.php" title="الإشعارات">
                                <i class="fas fa-bell"></i>
                                <?php
                                // Notification count for pending contact requests (for owner)
                                $notification_count = 0;
                                $sender_notification = false;
                                if (is_logged_in()) {
                                    require_once __DIR__ . '/../includes/db.php';
                                    $db = get_database_connection();
                                    $stmt = $db->prepare('SELECT COUNT(*) FROM contact_requests WHERE book_owner_id = ? AND status = "pending"');
                                    $stmt->execute([$_SESSION['user_id']]);
                                    $notification_count = (int)$stmt->fetchColumn();
                                    // Sender notification: any pending requests for this user
                                    $stmt2 = $db->prepare('SELECT COUNT(*) FROM contact_requests WHERE requester_id = ? AND status = "pending"');
                                    $stmt2->execute([$_SESSION['user_id']]);
                                    $sender_notification = $stmt2->fetchColumn() > 0;
                                }
                                if ($notification_count > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        <?= $notification_count ?>
                                        <span class="visually-hidden">إشعارات جديدة</span>
                                    </span>
                                <?php endif; ?>
                                <?php if ($sender_notification): ?>
                                    <span class="position-absolute top-0 start-0 translate-middle p-2 bg-danger border border-light rounded-circle">
                                        <span class="visually-hidden">تنبيه جديد</span>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <?php if (!empty($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
                        <!-- Admin Menu -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" 
                               id="adminDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-shield-alt me-2"></i>
                                <span>الإدارة</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="adminDropdown">
                                <li>
                                    <a class="dropdown-item" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/admin/admin_dashboard.php">
                                        <i class="fas fa-tachometer-alt me-2"></i>لوحة تحكم المشرف
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/admin/users_management.php">
                                        <i class="fas fa-users me-2"></i>إدارة المستخدمين
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/admin/books_management.php">
                                        <i class="fas fa-book me-2"></i>إدارة الكتب
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/admin/testimonials_management.php">
                                        <i class="fas fa-comment me-2"></i>إدارة الآراء
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/admin/settings.php">
                                        <i class="fas fa-cogs me-2"></i>إعدادات النظام
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <?php endif; ?>
                        
                        <!-- User Menu -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" 
                               id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <?php if (!empty($_SESSION['profile_image'])): ?>
                                    <?php
                                    $profile_image = $_SESSION['profile_image'];
                                    // If not absolute, prepend ROOT_URL
                                    if (strpos($profile_image, 'http') !== 0 && strpos($profile_image, '/') !== 0) {
                                        $profile_image = rtrim(ROOT_URL, '/') . '/' . ltrim($profile_image, '/');
                                    }
                                    ?>
                                    <img src="<?= htmlspecialchars($profile_image, ENT_QUOTES, 'UTF-8') ?>" 
                                         alt="Profile" class="user-avatar me-2">
                                <?php else: ?>
                                    <div class="user-avatar bg-secondary text-white d-flex align-items-center justify-content-center me-2">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php endif; ?>
                                <span><?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li>
                                    <a class="dropdown-item" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/dashboard.php">
                                        <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/profile.php">
                                        <i class="fas fa-user me-2"></i>الملف الشخصي
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/my_books.php">
                                        <i class="fas fa-book me-2"></i>كتبي
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/logout.php">
                                        <i class="fas fa-sign-out-alt me-2"></i>تسجيل الخروج
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <!-- Guest Menu -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>تسجيل الدخول
                            </a>
                        </li>
                        <?php if (is_feature_enabled('enable_registration')): ?>
                        <li class="nav-item">
                            <a class="nav-link btn btn-primary text-white px-3" href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/register.php">
                                <i class="fas fa-user-plus me-1"></i>إنشاء حساب
                            </a>
                        </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- ============================================================================
         MAIN CONTENT CONTAINER
         ============================================================================ -->
    <main class="main-content">
        <?php if (!defined('IN_ADMIN_AREA')): ?>
        <div class="container">
            <?php display_flash_messages(); ?>
        <?php else: ?>
            <!-- Admin content will be included here -->
            <?php 
            // Only display flash messages if they haven't been displayed yet
            if (!isset($flash_displayed)) {
                display_flash_messages();
                $flash_displayed = true;
            }
            ?>
        <?php endif; ?>
    </main>

    <!-- Page Loader Script -->
    <script>
        window.addEventListener('load', function() {
            const pageLoader = document.getElementById('page-loader');
            if (pageLoader) {
                pageLoader.classList.add('hidden');
            }
        });
    </script>
