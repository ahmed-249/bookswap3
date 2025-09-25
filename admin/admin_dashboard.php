<?php
// Define admin constant and include required files
define('IN_ADMIN', true);
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Initialize database connection
$db = get_database_connection();

/**
 * Convert timestamp to "time ago" format in Arabic
 * @param string $datetime - The datetime string
 * @return string - Formatted time ago string
 */
function time_elapsed_string($datetime) {
    try {
        $now = new DateTime('now', new DateTimeZone('Asia/Riyadh'));
        $event = new DateTime($datetime, new DateTimeZone('Asia/Riyadh'));
        $diff = $now->diff($event);
        
        // Calculate weeks
        $diff->w = floor($diff->d / 7);
        $diff->d -= $diff->w * 7;
        
        // Arabic time units
        $periods = [
            'y' => ['سنة', 'سنتين', 'سنوات'],
            'm' => ['شهر', 'شهرين', 'أشهر'],
            'w' => ['أسبوع', 'أسبوعين', 'أسابيع'],
            'd' => ['يوم', 'يومين', 'أيام'],
            'h' => ['ساعة', 'ساعتين', 'ساعات'],
            'i' => ['دقيقة', 'دقيقتين', 'دقائق'],
            's' => ['ثانية', 'ثانيتين', 'ثوان']
        ];
        
        $parts = [];
        foreach ($periods as $unit => $labels) {
            if ($diff->$unit > 0) {
                $value = $diff->$unit;
                $label = $value == 1 ? $labels[0] : ($value == 2 ? $labels[1] : $labels[2]);
                $parts[] = $value . ' ' . $label;
            }
        }
        
        return !empty($parts) ? 'منذ ' . $parts[0] : 'الآن';
        
    } catch (Exception $e) {
        error_log('Error in time_elapsed_string: ' . $e->getMessage());
        return 'منذ لحظات';
    }
}

// Verify admin access
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ' . ROOT_URL . '/index.php');
    exit();
}

// Initialize dashboard statistics
$stats = [
    'total_users' => 0,
    'new_users_today' => 0,
    'total_books' => 0,
    'available_books' => 0,
    'exchanged_books' => 0,
    'total_contacts' => 0,
    'unread_contacts' => 0,
    'pending_testimonials' => 0,
    'approved_testimonials' => 0,
    'total_categories' => 0
];

// Fetch dashboard data
try {
    // 1. Get users statistics
    $query = "SELECT 
                COUNT(*) as total_users,
                SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as new_users_today
              FROM users";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $users_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_users'] = $users_stats['total_users'];
    $stats['new_users_today'] = $users_stats['new_users_today'];

    // 2. Get books statistics
    $query = "SELECT 
                COUNT(*) as total_books,
                SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available_books,
                SUM(CASE WHEN status = 'exchanged' THEN 1 ELSE 0 END) as exchanged_books
              FROM books";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $books_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats = array_merge($stats, $books_stats);
    
    // 3. Get contact messages statistics
    $query = "SELECT 
                COUNT(*) as total_contacts,
                SUM(CASE WHEN status = 'unread' THEN 1 ELSE 0 END) as unread_contacts
              FROM contact_messages";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $contacts_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats = array_merge($stats, $contacts_stats);
    
    // 4. Get testimonials statistics
    $query = "SELECT 
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_testimonials,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_testimonials
              FROM testimonials";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $testimonials_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats = array_merge($stats, $testimonials_stats);
    
    // 5. Get total categories
    $query = "SELECT COUNT(*) as total_categories FROM categories";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_categories'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_categories'];
    
    // 6. Get recent activities (last 20 items)
    $query = "(SELECT 'book' as type, id, title as name, user_id, 
              CONVERT_TZ(created_at, @@session.time_zone, '+03:00') as created_at, 
              'primary' as color
              FROM books 
              ORDER BY created_at DESC 
              LIMIT 10)
              UNION ALL
              (SELECT 'testimonial' as type, id, name, user_id, 
              CONVERT_TZ(created_at, @@session.time_zone, '+03:00') as created_at, 
              'success' as color
              FROM testimonials 
              WHERE status = 'pending'
              ORDER BY created_at DESC 
              LIMIT 5)
              UNION ALL
              (SELECT 'user' as type, id, username as name, id as user_id, 
              CONVERT_TZ(created_at, @@session.time_zone, '+03:00') as created_at, 
              'info' as color
              FROM users
              ORDER BY created_at DESC
              LIMIT 5)
              ORDER BY created_at DESC 
              LIMIT 20";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 7. Get recent books (latest 9)
    $query = "SELECT b.*, u.username, u.email,
                CONVERT_TZ(b.created_at, @@session.time_zone, '+03:00') as created_at,
                (SELECT GROUP_CONCAT(c.name SEPARATOR ', ') 
                 FROM categories c 
                 JOIN book_categories bc ON c.id = bc.category_id 
                 WHERE bc.book_id = b.id) as categories
              FROM books b
              LEFT JOIN users u ON b.user_id = u.id
              ORDER BY b.created_at DESC
              LIMIT 9";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $recent_books = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 8. Get recent users
    $query = "SELECT id, username, email, created_at, is_admin 
              FROM users 
              ORDER BY created_at DESC 
              LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 9. Get books by status for chart
    $query = "SELECT status, COUNT(*) as count FROM books GROUP BY status";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $books_by_status = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 10. Get user registration stats for the last 7 days
    $query = "SELECT 
                DATE(created_at) as date,
                COUNT(*) as count
              FROM users 
              WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
              GROUP BY DATE(created_at)
              ORDER BY date ASC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $user_registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Error fetching dashboard statistics: ' . $e->getMessage());
    $_SESSION['error'] = 'حدث خطأ أثناء جلب إحصائيات لوحة التحكم';
}
?>

<!-- Dashboard Content -->
<div class="container mt-4">
    <h1 class="mb-4"><i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم</h1>
    
    <!-- Display session messages -->
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo safe_output($_SESSION['error']); unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo safe_output($_SESSION['success']); unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card bg-primary text-white h-100">
                <div class="card-body py-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1">إجمالي المستخدمين</h6>
                            <h2 class="mb-0"><?= number_format($stats['total_users'] ?? 0) ?></h2>
                            <?php if (isset($stats['new_users_today']) && $stats['new_users_today'] > 0): ?>
                                <small>+<?= $stats['new_users_today'] ?> جديد اليوم</small>
                            <?php endif; ?>
                        </div>
                        <i class="fas fa-users fa-3x opacity-50"></i>
                    </div>
                    <div class="mt-3">
                        <a href="<?= ADMIN_URL ?>/users_management.php" class="text-white text-decoration-underline d-flex align-items-center">
                            عرض الكل <i class="fas fa-angle-left me-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 mb-4">
            <div class="card bg-success text-white h-100">
                <div class="card-body py-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1">إجمالي الكتب</h6>
                            <h2 class="mb-0"><?= number_format($stats['total_books'] ?? 0) ?></h2>
                            <div class="mt-2">
                                <span class="badge bg-white text-success me-2"><?= $stats['available_books'] ?? 0 ?> متاح</span>
                                <span class="badge bg-white text-success"><?= $stats['exchanged_books'] ?? 0 ?> تم التبادل</span>
                            </div>
                        </div>
                        <i class="fas fa-book fa-3x opacity-50"></i>
                    </div>
                    <div class="mt-3">
                        <a href="<?= ADMIN_URL ?>/books_management.php" class="text-white text-decoration-underline d-flex align-items-center">
                            عرض الكل <i class="fas fa-angle-left me-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- System Information -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>معلومات النظام</h6>
                </div>
                <div class="card-body">
                    <div class="system-info">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="d-flex justify-content-between py-2 border-bottom">
                                    <span>إصدار PHP:</span>
                                    <span class="fw-medium"><?= htmlspecialchars(phpversion()) ?></span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex justify-content-between py-2 border-bottom">
                                    <span>إصدار MySQL:</span>
                                    <span class="fw-medium"><?= htmlspecialchars($db->getAttribute(PDO::ATTR_SERVER_VERSION)) ?></span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex justify-content-between py-2 border-bottom">
                                    <span>الذاكرة المستخدمة:</span>
                                    <span class="fw-medium"><?= round(memory_get_usage() / 1024 / 1024, 2) ?> ميجابايت</span>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between py-2 mt-3">
                            <span>الوقت الحالي:</span>
                            <span class="fw-medium" id="current-time"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activities and Books -->
    <div class="row">
        <!-- Recent Activities -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="fas fa-history me-2"></i>أحدث النشاطات</h6>
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($recent_activities)): ?>
                        <div class="list-group list-group-flush max-height-500">
                            <?php 
                            $activity_types = [
                                'book' => [
                                    'icon' => 'book',
                                    'color' => 'primary',
                                    'action' => 'تمت إضافة كتاب جديد',
                                    'link' => 'books_management.php?action=edit&id='
                                ],
                                'testimonial' => [
                                    'icon' => 'comment',
                                    'color' => 'success',
                                    'action' => 'تمت إضافة رأي جديد',
                                    'link' => 'testimonials_management.php?action=view&id='
                                ],
                                'user' => [
                                    'icon' => 'user-plus',
                                    'color' => 'info',
                                    'action' => 'انضم مستخدم جديد',
                                    'link' => 'users_management.php?action=edit&id='
                                ]
                            ];
                            
                            foreach ($recent_activities as $activity): 
                                $type = $activity_types[$activity['type']] ?? [
                                    'icon' => 'info-circle',
                                    'color' => 'secondary',
                                    'action' => 'نشاط جديد',
                                    'link' => '#'
                                ];
                                $link = ADMIN_URL . '/' . $type['link'] . $activity['id'];
                            ?>
                            <a href="<?= htmlspecialchars($link) ?>" class="list-group-item list-group-item-action border-0">
                                <div class="d-flex align-items-center">
                                    <div class="icon-circle bg-<?= $type['color'] ?>-light me-3">
                                        <i class="fas fa-<?= $type['icon'] ?> text-<?= $type['color'] ?> fa-fw"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0"><?= htmlspecialchars($activity['name']) ?></h6>
                                            <small class="text-muted"><?= time_elapsed_string($activity['created_at']) ?></small>
                                        </div>
                                        <p class="mb-0 small text-muted"><?= htmlspecialchars($type['action']) ?></p>
                                    </div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">لا توجد نشاطات حديثة</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Recent Books -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="fas fa-book me-2"></i>أحدث الكتب المضافة</h6>
                    <a href="<?= ADMIN_URL ?>/books_management.php" class="btn btn-sm btn-outline-primary">عرض الكل</a>
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($recent_books)): ?>
                        <div class="table-responsive max-height-500">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light sticky-top sticky-top-bg">
                                    <tr>
                                        <th>العنوان والمؤلف</th>
                                        <th>المستخدم</th>
                                        <th>التاريخ</th>
                                        <th>الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_books as $book): 
                                        $status_class = $book['status'] === 'available' ? 'bg-success' : 'bg-secondary';
                                        $status_text = $book['status'] === 'available' ? 'متاح' : 'تم التبادل';
                                    ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <h6 class="mb-0 font-size-09">
                                                    <a href="<?= ADMIN_URL ?>/books_management.php?action=edit&id=<?= $book['id'] ?>" class="text-dark text-decoration-none">
                                                        <?= htmlspecialchars(mb_substr($book['title'], 0, 30)) . (mb_strlen($book['title']) > 30 ? '...' : '') ?>
                                                    </a>
                                                </h6>
                                                <small class="text-muted d-block"><?= htmlspecialchars($book['author']) ?></small>
                                                <?php if (!empty($book['categories'])): ?>
                                                    <small class="text-primary d-block mt-1">
                                                        <i class="fas fa-tag me-1"></i>
                                                        <?= htmlspecialchars(mb_substr($book['categories'], 0, 30)) . (mb_strlen($book['categories']) > 30 ? '...' : '') ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="<?= ADMIN_URL ?>/users_management.php?action=edit&id=<?= $book['user_id'] ?>" class="text-decoration-none">
                                                <?= htmlspecialchars($book['username']) ?>
                                            </a>
                                        </td>
                                        <td><?= time_elapsed_string($book['created_at']) ?></td>
                                        <td>
                                            <span class="badge <?= $status_class ?>"><?= $status_text ?></span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-book fa-3x text-muted mb-3"></i>
                            <p class="text-muted">لا توجد كتب مضافة بعد</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-js.php'; ?>

<script>
// Update current time display
function updateCurrentTime() {
    const now = new Date();
    const options = { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
    };
    document.getElementById('current-time').textContent = now.toLocaleDateString('ar-EG', options);
}

// Initialize time display
updateCurrentTime();
setInterval(updateCurrentTime, 1000);

// Add hover effects to stat cards
document.addEventListener('DOMContentLoaded', function() {
    const statCards = document.querySelectorAll('.card[class*="bg-"]');
    
    statCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.transition = 'transform 0.3s ease';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});
</script>


