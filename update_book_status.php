<?php
// Start session and include database connection
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

ensure_session_started();

// Always return JSON
header('Content-Type: application/json');

// 1. Ensure request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// 2. Ensure user is logged in
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit();
}

// 3. CSRF token validation
if (!isset($_POST['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'رمز التحقق مفقود']);
    exit();
}

if (!validate_csrf_token($_POST['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'رمز التحقق غير صالح']);
    exit();
}

// 4. Validate and sanitize input
$book_id = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);
$status = filter_input(INPUT_POST, 'status', FILTER_UNSAFE_RAW); // We'll validate strictly below

// Only allow valid status values as per DB enum
$allowed_statuses = ['available', 'exchanged'];
if (!$book_id || !in_array($status, $allowed_statuses, true)) {
    echo json_encode(['success' => false, 'message' => 'بيانات غير صالحة']);
    exit();
}

// 5. Connect to database
$pdo = get_database_connection();

try {
    // 6. Ensure the book belongs to the user
    $stmt = $pdo->prepare("SELECT id FROM books WHERE id = ? AND user_id = ?");
    $stmt->execute([$book_id, get_user_id()]);
    $book = $stmt->fetch();

    if (!$book) {
        echo json_encode(['success' => false, 'message' => 'الكتاب غير موجود أو ليس لديك صلاحية للتعديل']);
        exit();
    }

    // 7. Update the book status
    $stmt = $pdo->prepare("UPDATE books SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $result = $stmt->execute([$status, $book_id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'تم تحديث حالة الكتاب بنجاح']);
    } else {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء تحديث حالة الكتاب']);
    }
} catch (PDOException $e) {
    // Log error for admin/debugging, but don't expose details to user
    error_log('Error updating book status: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في الخادم']);
}
?>
