<?php
/**
 * Browse Books Page for BookSwap
 *
 * Allows users to browse, filter, and search available books.
 * Filters: search, category, city, condition, sort, pagination.
 */
// Start session at the very top for session variable usage
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';
ensure_session_started();

// ================= PAGE TITLE =================
$page_title = "تصفح الكتب";

// ================= DB CONNECTION =================
$db = get_database_connection();

// ================= FILTER PARAMETERS =================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$city = isset($_GET['city']) ? (int)$_GET['city'] : 0;
$condition = isset($_GET['condition']) ? $_GET['condition'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = (int)get_setting('items_per_page', 12);
$offset = ($page - 1) * $per_page;
$current_user_id = is_logged_in() ? get_user_id() : 0;

// ================= BASE QUERIES =================
$base_query = "SELECT b.*, u.username, u.profile_image, c.name as city_name, s.name as state_name,
    GROUP_CONCAT(DISTINCT cat.name ORDER BY cat.name SEPARATOR ', ') as categories
    FROM books b 
    INNER JOIN users u ON b.user_id = u.id 
    LEFT JOIN cities c ON u.city_id = c.id 
    LEFT JOIN states s ON c.state_id = s.id 
    LEFT JOIN book_categories bc ON b.id = bc.book_id
    LEFT JOIN categories cat ON bc.category_id = cat.id
    WHERE b.status = 'available'
    AND b.user_id != :current_user_id";
$count_query = "SELECT COUNT(*) as total 
                FROM books b 
                INNER JOIN users u ON b.user_id = u.id 
                LEFT JOIN cities c ON u.city_id = c.id 
                WHERE b.status = 'available'
                AND b.user_id != :current_user_id";
$query = $base_query;
$params = [':current_user_id' => $current_user_id];
$where = [];

// ================= FILTERS =================
if (!empty($search)) {
    $searchTerm = "%$search%";
    $where[] = "(b.title LIKE :title_search OR b.author LIKE :author_search)";
    $params[':title_search'] = $searchTerm;
    $params[':author_search'] = $searchTerm;
}
if (!empty($category)) {
    $where[] = "b.id IN (SELECT book_id FROM book_categories WHERE category_id = :category)";
    $params[':category'] = $category;
}
if (!empty($city) && is_numeric($city)) {
    $where[] = "u.city_id = :city";
    $params[':city'] = (int)$city;
}
if (!empty($condition)) {
    $where[] = "b.condition = :condition";
    $params[':condition'] = $condition;
}
if (!empty($where)) {
    $where_clause = " AND " . implode(" AND ", $where);
    $query .= $where_clause;
    $count_query .= $where_clause;
}

// ================= FETCH TOTAL BOOKS COUNT =================
try {
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_books = (int)$count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = max(1, ceil($total_books / $per_page));
} catch (PDOException $e) {
    error_log("Error fetching total books count: " . $e->getMessage());
    $total_books = 0;
    $total_pages = 1;
}

// ================= SORTING =================
// FIX: Add GROUP BY before ORDER BY to ensure one row per book and correct SQL syntax
$query .= " GROUP BY b.id";
switch ($sort) {
    case 'oldest':
        $query .= " ORDER BY b.created_at ASC";
        break;
    case 'title_asc':
        $query .= " ORDER BY b.title ASC";
        break;
    case 'title_desc':
        $query .= " ORDER BY b.title DESC";
        break;
    case 'available_first':
        $query .= " ORDER BY FIELD(b.status, 'available', 'exchanged'), b.created_at DESC";
        break;
    case 'exchanged_first':
        $query .= " ORDER BY FIELD(b.status, 'exchanged', 'available'), b.created_at DESC";
        break;
    default: // newest
        $query .= " ORDER BY b.created_at DESC";
}
$query .= " LIMIT :offset, :per_page";

// ================= FETCH BOOKS =================
try {
    $use_cache = empty($search) && empty($category) && empty($city) && empty($condition) && $sort === 'newest' && $page === 1;
    if ($use_cache) {
        $books = get_cached_data('books_default_page', function() use ($db, $query, $params, $offset, $per_page) {
            $stmt = $db->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->bindValue(':per_page', (int)$per_page, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }, 600);
    } else {
        $stmt = $db->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->bindValue(':per_page', (int)$per_page, PDO::PARAM_INT);
        $stmt->execute();
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $books = [];
    $total_pages = 1;
}

// ================= FETCH CATEGORIES =================
try {
    if ($current_user_id > 0) {
        // For logged-in users, exclude their books
        $categories_query = "SELECT c.id, c.name, 
             (SELECT COUNT(*) 
              FROM book_categories bc 
              INNER JOIN books b ON bc.book_id = b.id 
              WHERE bc.category_id = c.id 
              AND b.status = 'available'
              AND b.user_id != :current_user_id) as book_count
             FROM categories c
             ORDER BY c.name";
        $categories_stmt = $db->prepare($categories_query);
        $categories_stmt->bindParam(':current_user_id', $current_user_id, PDO::PARAM_INT);
    } else {
        // For non-logged-in users, count all available books
        $categories_query = "SELECT c.id, c.name, 
             (SELECT COUNT(*) 
              FROM book_categories bc 
              INNER JOIN books b ON bc.book_id = b.id 
              WHERE bc.category_id = c.id 
              AND b.status = 'available') as book_count
             FROM categories c
             ORDER BY c.name";
        $categories_stmt = $db->prepare($categories_query);
    }
    $categories_stmt->execute();
    $categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
    error_log("Error fetching categories: " . $e->getMessage());
}

// ================= FETCH CITIES =================
try {
    if ($current_user_id > 0) {
        // For logged-in users, exclude their books
        $cities_query = "
            SELECT c.id, c.name, COUNT(b.id) as book_count
            FROM cities c
            LEFT JOIN users u ON c.id = u.city_id
            LEFT JOIN books b ON u.id = b.user_id AND b.status = 'available' AND b.user_id != :current_user_id
            GROUP BY c.id, c.name
            HAVING book_count > 0
            ORDER BY c.name";
        $cities_stmt = $db->prepare($cities_query);
        $cities_stmt->bindParam(':current_user_id', $current_user_id, PDO::PARAM_INT);
    } else {
        // For non-logged-in users, count all available books
        $cities_query = "
            SELECT c.id, c.name, COUNT(b.id) as book_count
            FROM cities c
            LEFT JOIN users u ON c.id = u.city_id
            LEFT JOIN books b ON u.id = b.user_id AND b.status = 'available'
            GROUP BY c.id, c.name
            HAVING book_count > 0
            ORDER BY c.name";
        $cities_stmt = $db->prepare($cities_query);
    }
    $cities_stmt->execute();
    $cities = $cities_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $cities = [];
    error_log("Error fetching cities: " . $e->getMessage());
}

// ================= PAGE HEADER =================
include 'includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <!-- Filters Sidebar -->
        <div class="col-lg-3 order-lg-1 order-2">
           

            <!-- Filter Toggle -->
            <button class="btn btn-primary w-100 d-lg-none mb-3 d-flex align-items-center justify-content-between" 
                    type="button" 
                    data-bs-toggle="collapse" 
                    data-bs-target="#filterCollapse" 
                    aria-expanded="false" 
                    aria-controls="filterCollapse">
                <span><i class="fas fa-filter me-2"></i>تصفية النتائج</span>
                <i class="fas fa-chevron-down"></i>
            </button>

            <!-- Filter Panel -->
            <div class="collapse d-lg-block" id="filterCollapse">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-sliders-h me-2 text-primary"></i>تصفية النتائج
                        </h5>
                    </div>
                    <div class="card-body">
                        <form id="filter-form" method="get" action="">
                            <!-- Hidden fields to maintain other filters when changing sort -->
                            <input type="hidden" name="page" value="1">
                            
                            <!-- Search -->
                            <div class="mb-4">
                                <label for="search" class="form-label">
                                    <i class="fas fa-search me-2 text-muted"></i>بحث
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="search" 
                                       name="search" 
                                       value="<?php echo htmlspecialchars($search); ?>"
                                       placeholder="ابحث عن كتاب بالاسم او الكاتب...">
                            </div>

                            <!-- City Filter - Rebuilt -->
                            <div class="mb-4">
                                <label for="city" class="form-label">
                                    <i class="fas fa-map-marker-alt me-2 text-muted"></i>المدينة
                                </label>
                                <select class="form-select" id="city" name="city">
                                    <option value="">الكل</option>
                                    <?php 
                                    // Get selected city from query string
                                    $selected_city_id = isset($_GET['city']) ? (int)$_GET['city'] : 0;
                                    
                                    // Fetch cities with book counts
                                    try {
                                        if ($current_user_id > 0) {
                                            // For logged-in users, exclude their books
                                            $cities_query = "
                                                SELECT c.id, c.name, COUNT(b.id) as book_count 
                                                FROM cities c
                                                LEFT JOIN users u ON c.id = u.city_id
                                                LEFT JOIN books b ON u.id = b.user_id AND b.status = 'available' AND b.user_id != :current_user_id
                                                GROUP BY c.id, c.name
                                                HAVING book_count > 0
                                                ORDER BY c.name ASC";
                                            $cities_stmt = $db->prepare($cities_query);
                                            $cities_stmt->bindParam(':current_user_id', $current_user_id, PDO::PARAM_INT);
                                        } else {
                                            // For non-logged-in users, count all available books
                                            $cities_query = "
                                                SELECT c.id, c.name, COUNT(b.id) as book_count 
                                                FROM cities c
                                                LEFT JOIN users u ON c.id = u.city_id
                                                LEFT JOIN books b ON u.id = b.user_id AND b.status = 'available'
                                                GROUP BY c.id, c.name
                                                HAVING book_count > 0
                                                ORDER BY c.name ASC";
                                            $cities_stmt = $db->prepare($cities_query);
                                        }
                                        $cities_stmt->execute();
                                        $cities = $cities_stmt->fetchAll(PDO::FETCH_ASSOC);
                                        
                                        foreach ($cities as $city): ?>
                                            <option value="<?= $city['id'] ?>" 
                                                <?= $city['id'] == $selected_city_id ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($city['name']) ?>
                                                <span class="text-muted">(<?= (int)$city['book_count'] ?>)</span>
                                            </option>
                                        <?php endforeach;
                                    } catch (PDOException $e) {
                                        error_log("Error fetching cities: " . $e->getMessage());
                                    }
                                    ?>
                                </select>
                            </div>

                            <!-- Condition -->
                            <div class="mb-4">
                                <label class="form-label d-block">
                                    <i class="fas fa-star me-2 text-muted"></i>حالة الكتاب
                                </label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="condition" id="condition_all" 
                                           value="" <?php echo empty($condition) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="condition_all">
                                        الكل
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="condition" id="condition_new" 
                                           value="new" <?php echo $condition === 'new' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="condition_new">
                                        جديد
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="condition" id="condition_excellent" 
                                           value="excellent" <?php echo $condition === 'excellent' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="condition_excellent">
                                        ممتاز
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="condition" id="condition_good" 
                                           value="good" <?php echo $condition === 'good' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="condition_good">
                                        جيد
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="condition" id="condition_fair" 
                                           value="fair" <?php echo $condition === 'fair' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="condition_fair">
                                        مقبول
                                    </label>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-2"></i>تطبيق الفلتر
                            </button>
                            <a href="books.php" class="btn btn-outline-secondary w-100 mt-2">
                                <i class="fas fa-times me-2"></i>إعادة تعيين
                            </a>
                        </form>
                    </div>
                </div>
            </div>

             <!-- Category Filter -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0">
                    <h5 class="mb-0"><i class="fas fa-tag me-2 text-primary"></i>التصنيف</h5>
                </div>
                <div class="card-body">
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary w-100 text-start d-flex justify-content-between align-items-center" 
                                type="button" 
                                id="categoryDropdown" 
                                data-bs-toggle="dropdown" 
                                aria-expanded="false">
                            <?php 
                                if (!empty($category)) {
                                    foreach ($categories as $cat) {
                                        if ($cat['id'] == $category) {
                                            echo htmlspecialchars($cat['name']);
                                            break;
                                        }
                                    }
                                } else {
                                    echo 'جميع التصنيفات';
                                }
                            ?>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <ul class="dropdown-menu w-100" aria-labelledby="categoryDropdown">
                            <li>
                                <a class="dropdown-item d-flex justify-content-between align-items-center <?php echo empty($category) ? 'active' : ''; ?>" 
                                   href="?<?php echo http_build_query(array_merge($_GET, ['category' => '', 'page' => 1])); ?>">
                                    <span>جميع التصنيفات</span>
                                    <span class="badge bg-primary rounded-pill"><?php echo $total_books; ?></span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <?php foreach ($categories as $cat): ?>
                                <li>
                                    <a class="dropdown-item d-flex justify-content-between align-items-center <?php echo $category == $cat['id'] ? 'active' : ''; ?>" 
                                       href="?<?php echo http_build_query(array_merge($_GET, ['category' => $cat['id'], 'page' => 1])); ?>">
                                        <span><?php echo htmlspecialchars($cat['name']); ?></span>
                                        <span class="badge bg-light text-dark rounded-pill"><?php echo (int)$cat['book_count']; ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Books List -->
        <div class="col-lg-9 order-lg-2 order-1">
            <!-- Header with results count, active filters, and sort -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
                <div>
                    <h1 class="h4 mb-2 mb-md-0">
                        <?php if (!empty($search)): ?>
                            نتائج البحث عن: "<?php echo htmlspecialchars($search); ?>"
                        <?php elseif (!empty($category)): ?>
                            <?php 
                            $cat_name = '';
                            foreach ($categories as $cat) {
                                if ($cat['id'] == $category) {
                                    $cat_name = $cat['name'];
                                    break;
                                }
                            }
                            ?>
                            <?php echo htmlspecialchars($cat_name); ?>
                        <?php else: ?>
                            الكتب المتاحة
                        <?php endif; ?>
                        <span class="text-muted font-size-1rem">(<?php echo $total_books; ?> كتاب)</span>
                    </h1>
                    <!-- Active Filters Summary -->
                    <div class="mb-2">
                        <?php if (!empty($search) || !empty($category) || !empty($city) || !empty($condition)): ?>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <?php if (!empty($search)): ?>
                                    <span class="badge bg-info text-dark">بحث: <?php echo htmlspecialchars($search); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($category)): ?>
                                    <span class="badge bg-secondary">تصنيف: <?php echo htmlspecialchars($cat_name); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($city)): ?>
                                    <span class="badge bg-secondary">مدينة: <?php foreach ($cities as $c) { if ($c['id'] == $city) { echo htmlspecialchars($c['name']); break; } } ?></span>
                                <?php endif; ?>
                                <?php if (!empty($condition)): ?>
                                    <span class="badge bg-secondary">الحالة: <?php 
                                        switch ($condition) {
                                            case 'new': echo 'جديد'; break;
                                            case 'excellent': echo 'ممتاز'; break;
                                            case 'good': echo 'جيد'; break;
                                            case 'fair': echo 'مقبول'; break;
                                            default: echo htmlspecialchars($condition);
                                        }
                                    ?></span>
                                <?php endif; ?>
                                <a href="books.php" class="btn btn-sm btn-outline-danger ms-2">إزالة الفلاتر</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <!-- Sorting Dropdown -->
                                    <form method="get" class="d-flex align-items-center gap-2 form-min-width">
                    <?php foreach ($_GET as $k => $v) { if ($k !== 'sort') echo '<input type="hidden" name="'.htmlspecialchars($k).'" value="'.htmlspecialchars($v).'">'; } ?>
                    <label for="sort" class="form-label mb-0 me-2"><i class="fas fa-sort me-1"></i>ترتيب حسب:</label>
                    <select class="form-select" id="sort" name="sort" onchange="this.form.submit()">
                        <option value="newest" 
                        <?php echo $sort === 'newest' ? 'selected' : ''; ?>>الأحدث</option>
                        <option value="oldest" 
                        <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>الأقدم</option>
                        <option value="title_asc" 
                        <?php echo $sort === 'title_asc' ? 'selected' : ''; ?>>الأصغر إلى الأكبر</option>
                        <option value="title_desc" 
                        <?php echo $sort === 'title_desc' ? 'selected' : ''; ?>>الأكبر إلى الأصغر</option>
                        <option value="available_first" 
                        <?php echo $sort === 'available_first' ? 'selected' : ''; ?>>الأكثر متاحة أولا</option>
                        <option value="exchanged_first" 
                        <?php echo $sort === 'exchanged_first' ? 'selected' : ''; ?>>الأكثر تم التبادل أولا</option>
                    </select>
                </form>
            </div>

            <!-- Books Grid -->
            <?php if (!empty($books)): ?>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
                    <?php foreach ($books as $book): 
                        // Format book data
                        $book_image = !empty($book['image_path']) ? $book['image_path'] : 'assets/default/default.jpg';
                        $profile_image = !empty($book['profile_image']) ? $book['profile_image'] : 'assets/default/default.jpg';
                        
                        // Set condition text and class
                        $condition_text = '';
                        $condition_class = '';
                        
                        switch ($book['condition']) {
                            case 'new':
                                $condition_text = 'جديد';
                                $condition_class = 'bg-success';
                                break;
                            case 'excellent':
                                $condition_text = 'ممتاز';
                                $condition_class = 'bg-info';
                                break;
                            case 'good':
                                $condition_text = 'جيد';
                                $condition_class = 'bg-primary';
                                break;
                            case 'fair':
                                $condition_text = 'مقبول';
                                $condition_class = 'bg-warning';
                                break;
                            default:
                                $condition_text = 'غير محدد';
                                $condition_class = 'bg-secondary';
                        }
                        
                        // Format creation date
                        $created_date = new DateTime($book['created_at']);
                        $now = new DateTime();
                        $interval = $now->diff($created_date);
                        
                        if ($interval->y > 0) {
                            $time_ago = 'منذ ' . $interval->y . ' سنة';
                        } elseif ($interval->m > 0) {
                            $time_ago = 'منذ ' . $interval->m . ' شهر';
                        } elseif ($interval->d > 0) {
                            $time_ago = 'منذ ' . $interval->d . ' يوم';
                        } elseif ($interval->h > 0) {
                            $time_ago = 'منذ ' . $interval->h . ' ساعة';
                        } else {
                            $time_ago = 'الآن';
                        }
                    ?>
                        <div class="col">
                            <div class="card h-100 border-0 shadow-sm book-card position-relative">
                                <!-- Book Image -->
                                <div class="position-relative card-img-container-250">
                                    <img src="<?php echo $book_image; ?>" 
                                         class="card-img-top h-100 w-100 object-fit-cover" 
                                         alt="<?php echo htmlspecialchars($book['title']); ?>"
                                         onerror="this.onerror=null; this.src='assets/default/default.jpg';">
                                    <!-- Condition Badge -->
                                    <div class="position-absolute top-0 start-0 m-2">
                                        <span class="badge <?php echo $condition_class; ?> font-size-075">
                                            <?php echo $condition_text; ?>
                                        </span>
                                    </div>
                                    <!-- Status Badge -->
                                    <div class="position-absolute top-0 end-0 m-2">
                                        <span class="badge status-badge <?php echo $book['status'] === 'available' ? 'status-available' : 'status-exchanged'; ?>">
                                            <?php echo $book['status'] === 'available' ? 'متاح' : 'تم التبادل'; ?>
                                        </span>
                                    </div>
                                </div>
                                <!-- Card Body -->
                                <div class="card-body d-flex flex-column">
                                    <!-- Title -->
                                    <h5 class="card-title mb-2 min-height-3em">
                                        <a href="book.php?id=<?php echo $book['id']; ?>" class="text-decoration-none text-dark fw-bold">
                                            <?php echo htmlspecialchars(mb_strlen($book['title']) > 40 ? mb_substr($book['title'], 0, 40) . '...' : $book['title']); ?>
                                        </a>
                                    </h5>
                                    <!-- Author -->
                                    <p class="text-muted small mb-2">
                                        <i class="fas fa-user-edit me-1"></i>
                                        <?php echo htmlspecialchars($book['author']); ?>
                                    </p>
                                    <!-- Location -->
                                    <?php if (!empty($book['city_name'])): ?>
                                        <p class="text-muted small mb-3">
                                            <i class="fas fa-map-marker-alt me-1"></i>
                                            <?php 
                                            $location = $book['city_name'];
                                            if (!empty($book['state_name'])) {
                                                $location .= '، ' . $book['state_name'];
                                            }
                                            echo htmlspecialchars($location);
                                            ?>
                                        </p>
                                    <?php endif; ?>
                                    <!-- Added Time -->
                                    <p class="text-muted small mb-3">
                                        <i class="far fa-clock me-1"></i>
                                        <?php echo $time_ago; ?>
                                    </p>
                                    <!-- Price and Details Button -->
                                    <div class="d-flex justify-content-between align-items-center mt-auto">
                                        <div class="d-flex flex-column">
                                            <?php if (!empty($book['price']) && $book['price'] > 0): ?>
                                                <span class="h5 mb-0 text-primary fw-bold"><?php echo number_format($book['price'], 0, '.', ',') . ' ج.س'; ?></span>
                                            <?php else: ?>
                                                <span class="h5 mb-0"><?php echo $book['status'] === 'available' ? 'متاح' : 'تم التبادل'; ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <a href="book.php?id=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-primary px-3">
                                            عرض التفاصيل
                                        </a>
                                    </div>
                                    <!-- Categories -->
                                    <?php if (!empty($book['categories'])): ?>
                                        <p class="text-muted small mb-2">
                                            <i class="fas fa-tags me-1"></i>
                                            <?php echo htmlspecialchars($book['categories']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-5">
                        <ul class="pagination justify-content-center">
                            <!-- Previous Page Link -->
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>

                            <!-- Page Numbers -->
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">...</span>
                                    </li>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <!-- Next Page Link -->
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php else: ?>
                <!-- No Results -->
                <div class="text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-book-open fa-4x text-muted"></i>
                    </div>
                    <h3 class="h4 text-muted mb-3">لا توجد كتب متاحة</h3>
                    <p class="text-muted mb-4">
                        <?php 
                        if (!empty($search) || !empty($category) || !empty($city) || !empty($condition)) {
                            echo 'لم يتم العثور على كتب تطابق معايير البحث الخاصة بك.';
                        } else {
                            echo 'لا توجد كتب متاحة حاليًا. قم بزيارة الموقع لاحقًا.';
                        }
                        ?>
                    </p>
                    <?php if (!empty($search) || !empty($category) || !empty($city) || !empty($condition)): ?>
                        <a href="books.php" class="btn btn-primary">
                            <i class="fas fa-times me-2"></i>إزالة الفلاتر
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>



<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl, {
            trigger: 'hover',
            placement: 'top',
            container: 'body'
        });
    });

    // Debounce function to limit how often a function can be called
    function debounce(func, wait) {
        let timeout;
        return function() {
            const context = this;
            const args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                func.apply(context, args);
            }, wait);
        };
    }

    // Handle sort change
    const sortSelect = document.getElementById('sort');
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            const url = new URL(window.location.href);
            url.searchParams.set('sort', this.value);
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        });
    }

    // Handle filter form submission
    const filterForm = document.getElementById('filter-form');
    if (filterForm) {
        const searchInput = filterForm.querySelector('input[type="text"][name="search"]');
        const formElements = filterForm.querySelectorAll('select, input[type="radio"]');
        formElements.forEach(element => {
            element.addEventListener('change', function() {
                if (this.type === 'radio') {
                    const radioGroup = document.getElementsByName(this.name);
                    radioGroup.forEach(radio => {
                        if (radio !== this) {
                            radio.checked = false;
                        }
                    });
                }
                filterForm.submit();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    filterForm.submit();
                }
            });
            searchInput.addEventListener('blur', function() {
                if (this.value.trim() !== '') {
                    filterForm.submit();
                }
            });
            const debouncedSubmit = debounce(function() {
                if (searchInput.value.trim() !== '') {
                    filterForm.submit();
                }
            }, 1000);
            searchInput.addEventListener('input', debouncedSubmit);
        }
    }
});
</script>

<?php
// Include footer
include 'includes/footer.php';
?>
