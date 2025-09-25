<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_ajax() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Invalid request.'], 400);
}

$action = $_POST['action'] ?? '';
$book_id = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;

$db = get_database_connection();
$user_id = get_user_id();

if (!$user_id) {
    json_response(['success' => false, 'message' => 'يجب تسجيل الدخول أولاً.'], 401);
}

switch ($action) {
    case 'send_request':
        // Fetch book owner
        $stmt = $db->prepare('SELECT user_id FROM books WHERE id = ?');
        $stmt->execute([$book_id]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$book) {
            json_response(['success' => false, 'message' => 'الكتاب غير موجود.'], 404);
        }
        $owner_id = (int)$book['user_id'];
        if ($owner_id === $user_id) {
            json_response(['success' => false, 'message' => 'لا يمكنك إرسال طلب لنفسك.'], 403);
        }
        // Prevent duplicate pending requests
        $stmt = $db->prepare('SELECT id, status FROM contact_requests WHERE requester_id = ? AND book_id = ? AND status = "pending"');
        $stmt->execute([$user_id, $book_id]);
        if ($stmt->fetch()) {
            json_response(['success' => false, 'message' => 'لديك طلب معلق بالفعل لهذا الكتاب.'], 409);
        }
        // Insert new request
        $stmt = $db->prepare('INSERT INTO contact_requests (requester_id, book_owner_id, book_id, status) VALUES (?, ?, ?, "pending")');
        $stmt->execute([$user_id, $owner_id, $book_id]);
        json_response(['success' => true, 'message' => 'تم إرسال طلب التواصل بنجاح. في انتظار موافقة المالك.']);
        break;
    case 'accept_request':
        $request_id = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
        $stmt = $db->prepare('SELECT * FROM contact_requests WHERE id = ?');
        $stmt->execute([$request_id]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$request) {
            json_response(['success' => false, 'message' => 'الطلب غير موجود.'], 404);
        }
        if ((int)$request['book_owner_id'] !== $user_id) {
            json_response(['success' => false, 'message' => 'غير مصرح لك بتنفيذ هذا الإجراء.'], 403);
        }
        $stmt = $db->prepare('UPDATE contact_requests SET status = ? WHERE id = ?');
        $stmt->execute(['accepted', $request_id]);
        json_response(['success' => true, 'message' => 'تم قبول الطلب.']);
        break;
    case 'reject_request':
        $request_id = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
        $stmt = $db->prepare('SELECT * FROM contact_requests WHERE id = ?');
        $stmt->execute([$request_id]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$request) {
            json_response(['success' => false, 'message' => 'الطلب غير موجود.'], 404);
        }
        if ((int)$request['book_owner_id'] !== $user_id) {
            json_response(['success' => false, 'message' => 'غير مصرح لك بتنفيذ هذا الإجراء.'], 403);
        }
        $stmt = $db->prepare('UPDATE contact_requests SET status = ? WHERE id = ?');
        $stmt->execute(['rejected', $request_id]);
        json_response(['success' => true, 'message' => 'تم رفض الطلب.']);
        break;
    case 'delete_request':
        $request_id = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
        $stmt = $db->prepare('SELECT * FROM contact_requests WHERE id = ?');
        $stmt->execute([$request_id]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$request) {
            json_response(['success' => false, 'message' => 'الطلب غير موجود.'], 404);
        }
        // Only owner or sender can delete
        if ((int)$request['book_owner_id'] !== $user_id && (int)$request['requester_id'] !== $user_id) {
            json_response(['success' => false, 'message' => 'غير مصرح لك بحذف هذا الطلب.'], 403);
        }
        // Note: Removed notification update as 'notified' column doesn't exist in database
        $stmt = $db->prepare('DELETE FROM contact_requests WHERE id = ?');
        $stmt->execute([$request_id]);
        json_response(['success' => true, 'message' => 'تم حذف الطلب.']);
        break;
    case 'check_status':
        // Used to check if the current user has an accepted request for this book
        $stmt = $db->prepare('SELECT status FROM contact_requests WHERE requester_id = ? AND book_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$user_id, $book_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && $row['status'] === 'accepted') {
            json_response(['success' => true, 'status' => 'accepted']);
        } elseif ($row && $row['status'] === 'pending') {
            json_response(['success' => true, 'status' => 'pending']);
        } elseif ($row && $row['status'] === 'rejected') {
            json_response(['success' => true, 'status' => 'rejected']);
        } else {
            json_response(['success' => true, 'status' => 'none']);
        }
        break;
    default:
        json_response(['success' => false, 'message' => 'إجراء غير معروف.'], 400);
} 