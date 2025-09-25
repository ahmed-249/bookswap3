<?php
/**
 * Settings Management Page
 * 
 * Admin interface for managing system settings including site configuration,
 * feature toggles, and system preferences. Provides functionality for viewing,
 * editing, and updating all settings with proper validation and security.
 * 
 * @author BookSwap Team
 * @version 1.1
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

// =============================
// Authentication & Authorization
// =============================
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ' . ROOT_URL . '/index.php');
    exit();
}

// =============================
// Database Connection
// =============================
require_once __DIR__ . '/../config/database.php';

// Include path utilities which defines URL constants
require_once __DIR__ . '/../includes/path_utils.php';

// =============================
// Configuration Constants
// =============================
const SETTINGS_GROUPS = [
    'general' => [
        'title' => 'الإعدادات العامة',
        'icon' => 'fas fa-cog',
        'settings' => ['site_name', 'site_email', 'items_per_page']
    ],
    'features' => [
        'title' => 'ميزات الموقع',
        'icon' => 'fas fa-toggle-on',
        'settings' => ['enable_registration', 'enable_testimonials']
    ],
    'maintenance' => [
        'title' => 'وضع الصيانة',
        'icon' => 'fas fa-tools',
        'settings' => ['maintenance_mode', 'maintenance_message']
    ]
];

// =============================
// Helper Functions
// =============================

/**
 * Sanitize setting value based on setting type
 * 
 * @param string $key The setting key
 * @param mixed $value The setting value
 * @return mixed|false Sanitized value or false if invalid
 */
function sanitizeSettingValue($key, $value) {
    switch ($key) {
        case 'site_name':
            $value = trim($value);
            return (strlen($value) >= 2 && strlen($value) <= 100) ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : false;
            
        case 'site_email':
            $value = trim($value);
            return filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : false;
            
        case 'items_per_page':
            $value = (int)$value;
            return ($value >= 5 && $value <= 100) ? $value : false;
            
        case 'enable_registration':
        case 'enable_testimonials':
        case 'maintenance_mode':
            $value = (int)$value;
            return in_array($value, [0, 1]) ? $value : false;
            
        case 'maintenance_message':
            $value = trim($value);
            return (strlen($value) <= 500) ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : false;
            
        default:
            return false;
    }
}

/**
 * Validate setting key against allowed settings
 * 
 * @param string $key The setting key to validate
 * @return bool True if valid, false otherwise
 */
function isValidSettingKey($key) {
    $allowedSettings = [];
    foreach (SETTINGS_GROUPS as $group) {
        $allowedSettings = array_merge($allowedSettings, $group['settings']);
    }
    return in_array($key, $allowedSettings);
}

// =============================
// Request Processing
// =============================

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    try {
        // Start transaction
        $db->beginTransaction();
        
        $updatedCount = 0;
        $errors = [];
        
        // Process each setting
        foreach ($_POST['settings'] as $settingKey => $settingValue) {
            // Validate setting key
            if (!isValidSettingKey($settingKey)) {
                $errors[] = "مفتاح الإعداد غير صالح: $settingKey";
                continue;
            }
            
            // Sanitize and validate setting value based on type
            $sanitizedValue = sanitizeSettingValue($settingKey, $settingValue);
            
            if ($sanitizedValue === false) {
                $errors[] = "قيمة الإعداد غير صالحة: $settingKey";
                continue;
            }
            
            // Update setting in database
            $query = "UPDATE settings SET setting_value = :value, updated_at = NOW() WHERE setting_key = :key";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':value', $sanitizedValue);
            $stmt->bindParam(':key', $settingKey);
            
            if ($stmt->execute()) {
                $updatedCount++;
            } else {
                $errors[] = "فشل تحديث الإعداد: $settingKey";
            }
        }
        
        if (empty($errors)) {
            // Commit transaction
            $db->commit();
            $_SESSION['success'] = "تم تحديث $updatedCount إعداد بنجاح";
        } else {
            // Rollback transaction
            $db->rollBack();
            $_SESSION['error'] = "حدث خطأ أثناء تحديث الإعدادات: " . implode(', ', $errors);
        }
        
        // Redirect to prevent form resubmission
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
        
    } catch (Exception $e) {
        // Rollback transaction on error
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Settings update error: ' . $e->getMessage());
        $_SESSION['error'] = 'حدث خطأ أثناء تحديث الإعدادات';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// =============================
// Data Fetching
// =============================

// Fetch all settings
$settings = [];
try {
    $query = "SELECT setting_key, setting_value FROM settings ORDER BY setting_key";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    error_log('Error fetching settings: ' . $e->getMessage());
    $_SESSION['error'] = 'حدث خطأ أثناء جلب الإعدادات';
    $settings = [];
}

// =============================
// Include Header
// =============================
require_once __DIR__ . '/../includes/header.php';
?>

<!-- =============================
     Main Content
     ============================= -->

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-cogs me-2"></i>إعدادات النظام</h1>
        <div>
            <button type="button" class="btn btn-outline-secondary" onclick="resetToDefaults()">
                <i class="fas fa-undo me-1"></i>إعادة تعيين للافتراضي
            </button>
        </div>
    </div>
    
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
    
    <!-- Settings Form -->
    <form method="POST" action="" id="settingsForm">
        <input type="hidden" name="update_settings" value="1">
        
        <!-- Settings Groups -->
        <?php foreach (SETTINGS_GROUPS as $groupKey => $group): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="<?= htmlspecialchars($group['icon']) ?> me-2"></i><?= htmlspecialchars($group['title']) ?>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($group['settings'] as $settingKey): ?>
                            <?php $settingValue = $settings[$settingKey] ?? ''; ?>
                            <div class="col-md-6 mb-3">
                                <?php if ($settingKey === 'site_name'): ?>
                                    <label for="<?= htmlspecialchars($settingKey) ?>" class="form-label">اسم الموقع</label>
                                    <input type="text" class="form-control" id="<?= htmlspecialchars($settingKey) ?>" 
                                           name="settings[<?= htmlspecialchars($settingKey) ?>]" 
                                           value="<?= htmlspecialchars($settingValue) ?>" 
                                           maxlength="100" required>
                                    <div class="form-text">اسم الموقع الذي سيظهر في العنوان والهيدر</div>
                                    
                                <?php elseif ($settingKey === 'site_email'): ?>
                                    <label for="<?= htmlspecialchars($settingKey) ?>" class="form-label">البريد الإلكتروني للموقع</label>
                                    <input type="email" class="form-control" id="<?= htmlspecialchars($settingKey) ?>" 
                                           name="settings[<?= htmlspecialchars($settingKey) ?>]" 
                                           value="<?= htmlspecialchars($settingValue) ?>" required>
                                    <div class="form-text">البريد الإلكتروني الرئيسي للموقع للتواصل</div>
                                    
                                <?php elseif ($settingKey === 'items_per_page'): ?>
                                    <label for="<?= htmlspecialchars($settingKey) ?>" class="form-label">عدد العناصر في الصفحة</label>
                                    <input type="number" class="form-control" id="<?= htmlspecialchars($settingKey) ?>" 
                                           name="settings[<?= htmlspecialchars($settingKey) ?>]" 
                                           value="<?= htmlspecialchars($settingValue) ?>" 
                                           min="5" max="100" required>
                                    <div class="form-text">عدد الكتب المعروضة في كل صفحة</div>
                                    
                                <?php elseif ($settingKey === 'enable_registration'): ?>
                                    <label for="<?= htmlspecialchars($settingKey) ?>" class="form-label">تفعيل التسجيل</label>
                                    <select class="form-select" id="<?= htmlspecialchars($settingKey) ?>" 
                                            name="settings[<?= htmlspecialchars($settingKey) ?>]">
                                        <option value="1" <?= $settingValue == '1' ? 'selected' : '' ?>>مفعل</option>
                                        <option value="0" <?= $settingValue == '0' ? 'selected' : '' ?>>معطل</option>
                                    </select>
                                    <div class="form-text">السماح للمستخدمين الجدد بالتسجيل في الموقع</div>
                                    
                                <?php elseif ($settingKey === 'enable_testimonials'): ?>
                                    <label for="<?= htmlspecialchars($settingKey) ?>" class="form-label">تفعيل الآراء</label>
                                    <select class="form-select" id="<?= htmlspecialchars($settingKey) ?>" 
                                            name="settings[<?= htmlspecialchars($settingKey) ?>]">
                                        <option value="1" <?= $settingValue == '1' ? 'selected' : '' ?>>مفعل</option>
                                        <option value="0" <?= $settingValue == '0' ? 'selected' : '' ?>>معطل</option>
                                    </select>
                                    <div class="form-text">السماح للمستخدمين بإضافة آراء وتقييمات</div>
                                    
                                <?php elseif ($settingKey === 'maintenance_mode'): ?>
                                    <label for="<?= htmlspecialchars($settingKey) ?>" class="form-label">وضع الصيانة</label>
                                    <select class="form-select" id="<?= htmlspecialchars($settingKey) ?>" 
                                            name="settings[<?= htmlspecialchars($settingKey) ?>]">
                                        <option value="0" <?= $settingValue == '0' ? 'selected' : '' ?>>متوقف</option>
                                        <option value="1" <?= $settingValue == '1' ? 'selected' : '' ?>>مفعل</option>
                                    </select>
                                    <div class="form-text">إيقاف الموقع للصيانة (المديرين فقط يمكنهم الوصول)</div>
                                    
                                <?php elseif ($settingKey === 'maintenance_message'): ?>
                                    <label for="<?= htmlspecialchars($settingKey) ?>" class="form-label">رسالة الصيانة</label>
                                    <textarea class="form-control" id="<?= htmlspecialchars($settingKey) ?>" 
                                              name="settings[<?= htmlspecialchars($settingKey) ?>]" 
                                              rows="3" maxlength="500"><?= htmlspecialchars($settingValue) ?></textarea>
                                    <div class="form-text">الرسالة التي ستظهر للمستخدمين أثناء الصيانة</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <!-- Submit Buttons -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary" onclick="history.back()">
                        <i class="fas fa-arrow-left me-1"></i>رجوع
                    </button>
                    <div>
                        <button type="button" class="btn btn-outline-primary me-2" onclick="previewSettings()">
                            <i class="fas fa-eye me-1"></i>معاينة
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>حفظ الإعدادات
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- =============================
     JavaScript Functions
     ============================= -->
<script>
// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.getElementById('settingsForm');
    form.addEventListener('submit', function(e) {
        const siteName = document.querySelector('[name="settings[site_name]"]').value.trim();
        const siteEmail = document.querySelector('[name="settings[site_email]"]').value.trim();
        const itemsPerPage = parseInt(document.querySelector('[name="settings[items_per_page]"]').value);
        
        if (siteName.length < 2) {
            e.preventDefault();
            showAlert('اسم الموقع يجب أن يكون على الأقل حرفين', 'danger');
            return;
        }
        
        if (!siteEmail || !siteEmail.includes('@')) {
            e.preventDefault();
            showAlert('يرجى إدخال بريد إلكتروني صحيح', 'danger');
            return;
        }
        
        if (itemsPerPage < 5 || itemsPerPage > 100) {
            e.preventDefault();
            showAlert('عدد العناصر في الصفحة يجب أن يكون بين 5 و 100', 'danger');
            return;
        }
    });
});
</script>

<?php 
// Include admin JavaScript
require_once __DIR__ . '/../includes/admin-js.php'; 
?> 