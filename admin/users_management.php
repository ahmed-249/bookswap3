<?php
// Start session if not already started
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
ensure_session_started();

define('IN_ADMIN', true);

// Initialize database connection
$db = get_database_connection();

// Check if database connection was successful
if (!$db) {
    $_SESSION['error'] = 'حدث خطأ في الاتصال بقاعدة البيانات';
    error_log('Database connection failed');
    redirect(ROOT_URL . '/admin/login.php');
}

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    redirect(ROOT_URL . '/index.php');
}

// DEBUG: Log POST data for troubleshooting delete issues
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log('DEBUG POST DATA (users_management.php): ' . print_r($_POST, true));
}

// Handle form submissions before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle user deletion
    if (isset($_POST['delete_user']) && !empty($_POST['user_id'])) {
        try {
            $user_id = (int)$_POST['user_id'];
            
            // Prevent deleting own admin account
            if ($user_id == $_SESSION['user_id']) {
                $_SESSION['error'] = 'لا يمكنك حذف حسابك الشخصي';
            } else {
                $query = "DELETE FROM users WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = 'تم حذف المستخدم بنجاح';
                } else {
                    $_SESSION['error'] = 'حدث خطأ أثناء حذف المستخدم';
                }
            }
            
            // Redirect to prevent form resubmission
            redirect('users_management.php');
            
        } catch (PDOException $e) {
            error_log('Error deleting user: ' . $e->getMessage());
            $_SESSION['error'] = 'حدث خطأ أثناء حذف المستخدم';
        }
    }
    
    // Handle role toggle
    if (isset($_POST['toggle_role']) && !empty($_POST['user_id'])) {
        try {
            $user_id = (int)$_POST['user_id'];
            
            // Prevent changing own admin status
            if ($user_id == $_SESSION['user_id']) {
                $_SESSION['error'] = 'لا يمكنك تغيير صلاحيات حسابك الشخصي';
            } else {
                // Get current role
                $query = "SELECT is_admin FROM users WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
                $stmt->execute();
                $current_role = $stmt->fetch(PDO::FETCH_ASSOC)['is_admin'];
                
                // Toggle role
                $new_role = $current_role ? 0 : 1;
                
                $query = "UPDATE users SET is_admin = :role WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':role', $new_role, PDO::PARAM_INT);
                $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
                
                if ($stmt->execute()) {
                    $role_text = $new_role ? 'مدير' : 'مستخدم عادي';
                    $_SESSION['success'] = 'تم تغيير صلاحية المستخدم إلى: ' . $role_text;
                } else {
                    $_SESSION['error'] = 'حدث خطأ أثناء تحديث صلاحية المستخدم';
                }
            }
            
            // Redirect to prevent form resubmission
            redirect($_SERVER['PHP_SELF'] . (isset($_GET['search']) ? '?search=' . urlencode($_GET['search']) : ''));
            
        } catch (PDOException $e) {
            error_log('Error toggling user role: ' . $e->getMessage());
            $_SESSION['error'] = 'حدث خطأ أثناء تحديث صلاحية المستخدم';
        }
    }
}

// Include header after all headers are set
require_once __DIR__ . '/../includes/header.php';

// Handle user deletion
if (isset($_POST['delete_user']) && !empty($_POST['user_id'])) {
    try {
        $user_id = (int)$_POST['user_id'];
        
        // Prevent deleting own admin account
        if ($user_id == $_SESSION['user_id']) {
            $_SESSION['error'] = 'لا يمكنك حذف حسابك الشخصي';
        } else {
            $query = "DELETE FROM users WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = 'تم حذف المستخدم بنجاح';
            } else {
                $_SESSION['error'] = 'حدث خطأ أثناء حذف المستخدم';
            }
        }
        
        // Redirect to prevent form resubmission
        header('Location: users_management.php');
        exit();
        
    } catch (PDOException $e) {
        error_log('Error deleting user: ' . $e->getMessage());
        $_SESSION['error'] = 'حدث خطأ أثناء حذف المستخدم';
    }
}

// Handle role toggle
if (isset($_POST['toggle_role']) && !empty($_POST['user_id'])) {
    try {
        $user_id = (int)$_POST['user_id'];
        
        // Prevent changing own admin status
        if ($user_id == $_SESSION['user_id']) {
            $_SESSION['error'] = 'لا يمكنك تغيير صلاحيات حسابك الشخصي';
        } else {
            // Get current role
            $query = "SELECT is_admin FROM users WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $current_role = $stmt->fetch(PDO::FETCH_ASSOC)['is_admin'];
            
            // Toggle role
            $new_role = $current_role ? 0 : 1;
            
            $query = "UPDATE users SET is_admin = :role WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':role', $new_role, PDO::PARAM_INT);
            $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $role_text = $new_role ? 'مدير' : 'مستخدم عادي';
                $_SESSION['success'] = 'تم تغيير صلاحية المستخدم إلى: ' . $role_text;
            } else {
                $_SESSION['error'] = 'حدث خطأ أثناء تحديث صلاحية المستخدم';
            }
        }
        
        // Redirect to prevent form resubmission
        header('Location: ' . $_SERVER['PHP_SELF'] . (isset($_GET['search']) ? '?search=' . urlencode($_GET['search']) : ''));
        exit();
        
    } catch (PDOException $e) {
        error_log('Error toggling user role: ' . $e->getMessage());
        $_SESSION['error'] = 'حدث خطأ أثناء تحديث صلاحية المستخدم';
    }
}

// Handle search and filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : ''; // 'admin', 'user', or empty for all
$start_date = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';
$users = [];

try {
    // Build the base query
    $query = "SELECT id, username, email, is_admin, created_at FROM users";
    $conditions = [];
    $params = [];
    
    // Add search condition if search term exists
    if (!empty($search)) {
        $conditions[] = "username LIKE :search";
        $params[':search'] = "%$search%";
    }
    
    // Add status filter
    if ($status === 'admin') {
        $conditions[] = "is_admin = 1";
    } elseif ($status === 'user') {
        $conditions[] = "is_admin = 0";
    }
    
    // Add date range filter
    if (!empty($start_date)) {
        $conditions[] = "DATE(created_at) >= :start_date";
        $params[':start_date'] = $start_date;
    }
    
    if (!empty($end_date)) {
        $conditions[] = "DATE(created_at) <= :end_date";
        $params[':end_date'] = $end_date;
    }
    
    // Combine conditions
    if (!empty($conditions)) {
        $query .= " WHERE " . implode(' AND ', $conditions);
    }
    
    // Add order by
    $query .= " ORDER BY created_at DESC";
    
    error_log("Executing query: " . $query);  // Log the query
    
    // Prepare the query
    $stmt = $db->prepare($query);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    // Log the search parameters
    error_log("Search params: " . print_r($params, true));
    
    // Execute the query
    if (!$stmt->execute()) {
        $errorInfo = $stmt->errorInfo();
        throw new PDOException("Query execution failed: " . ($errorInfo[2] ?? 'Unknown error'));
    }
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    error_log("Found " . count($users) . " users matching search");  // Log result count
    
} catch (PDOException $e) {
    $errorMsg = 'Error fetching users: ' . $e->getMessage();
    error_log($errorMsg);
    $_SESSION['error'] = 'حدث خطأ أثناء جلب بيانات المستخدمين: ' . $e->getMessage();
    $users = [];
}
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-users-cog me-2"></i>إدارة المستخدمين</h1>
    </div>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $_SESSION['error'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $_SESSION['success'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <!-- Search and Filter Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" action="" class="row g-3">
                <!-- Search Input -->
                <div class="col-md-4">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="ابحث عن مستخدم بالاسم..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                
                <!-- Status Filter -->
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">كل الصلاحيات</option>
                        <option value="admin" <?= $status === 'admin' ? 'selected' : '' ?>>مدير</option>
                        <option value="user" <?= $status === 'user' ? 'selected' : '' ?>>مستخدم عادي</option>
                    </select>
                </div>
                
                <!-- Date Range -->
                <div class="col-md-2">
                    <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($start_date) ?>" placeholder="من تاريخ">
                </div>
                <div class="col-md-2">
                    <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($end_date) ?>" placeholder="إلى تاريخ">
                </div>
                
                <!-- Buttons -->
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-1"></i> بحث
                    </button>
                </div>
                
                <?php if (!empty($search) || !empty($status) || !empty($start_date) || !empty($end_date)): ?>
                <div class="col-md-2">
                    <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-1"></i> إعادة تعيين
                    </a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <!-- Users Table -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($users)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-users-slash fa-3x text-muted mb-3"></i>
                    <p class="text-muted mb-0">لا توجد مستخدمين متطابقين مع معايير البحث</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>اسم المستخدم</th>
                                <th>البريد الإلكتروني</th>
                                <th>تاريخ التسجيل</th>
                                <th>الصلاحية</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $index => $user): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <a href="../view_user_profile.php?id=<?= (int)$user['id'] ?>" class="fw-bold text-decoration-underline">
                                            <?= htmlspecialchars($user['username']) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <form method="post" class="d-inline" name="toggleRoleForm">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <button type="submit" name="toggle_role" class="btn btn-sm <?= $user['is_admin'] ? 'btn-success' : 'btn-outline-secondary' ?>">
                                                <?= $user['is_admin'] ? '<i class="fas fa-user-shield me-1"></i> مدير' : '<i class="fas fa-user me-1"></i> مستخدم عادي' ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <button type="button" 
                                                    class="btn btn-sm btn-danger" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#deleteModal"
                                                    data-delete-url="users_management.php"
                                                    data-item-name="<?= htmlspecialchars($user['username'], ENT_QUOTES) ?>"
                                                    data-item-id="<?= $user['id'] ?>"
                                                    data-form-user-id="<?= $user['id'] ?>"
                                                    data-form-item-type="user"
                                                    data-form-delete-user="1">
                                                <i class="fas fa-trash-alt me-1"></i> حذف
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">حسابك</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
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
    // Handle role toggle confirmation
    document.querySelectorAll('form[name="toggleRoleForm"]').forEach(form => {
        form.addEventListener('submit', function(e) {
            const button = this.querySelector('button[name="toggle_role"]');
            const isAdmin = button.classList.contains('btn-success');
            const action = isAdmin ? 'إلغاء صلاحيات المدير' : 'منح صلاحيات المدير';
            
            if (!confirm(`هل أنت متأكد من ${action} لهذا المستخدم؟`)) {
                e.preventDefault();
            }
        });
    });
});
</script>

<?php 
// Set variables for the centralized delete modal
$item_id = 0; // Will be set dynamically via JavaScript
$item_name = ''; // Will be set dynamically via JavaScript
$delete_url = 'users_management.php';
$item_type = 'المستخدم';

// Include the centralized delete modal
include '../includes/delete_modal.php'; 
?>

<!-- Include admin-js.php directly instead of footer.php to maintain functionality -->
<?php require_once __DIR__ . '/../includes/admin-js.php'; ?>
