<?php
/**
 * Process Contact Form Submission
 * Handles AJAX contact form submission and stores the message in the database.
 */

// =============================
// Session & Includes
// =============================
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

ensure_session_started();

// =============================
// Initialize Response
// =============================
$response = [
    'success' => false,
    'message' => '',
    'errors' => []
];

// =============================
// Handle POST Request
// =============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $name = trim($_POST['name'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $errors = [];

    // Validate name
    if (empty($name)) {
        $errors['name'] = 'الاسم مطلوب';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'يجب ألا يتجاوز الاسم 100 حرف';
    }
    // Validate email
    if (empty($email)) {
        $errors['email'] = 'البريد الإلكتروني مطلوب';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'البريد الإلكتروني غير صالح';
    } elseif (mb_strlen($email) > 100) {
        $errors['email'] = 'يجب ألا يتجاوز البريد الإلكتروني 100 حرف';
    }
    // Validate subject
    if (empty($subject)) {
        $errors['subject'] = 'الموضوع مطلوب';
    } elseif (mb_strlen($subject) > 255) {
        $errors['subject'] = 'يجب ألا يتجاوز الموضوع 255 حرف';
    }
    // Validate message
    if (empty($message)) {
        $errors['message'] = 'الرسالة مطلوبة';
    }

    // If validation errors, return them
    if (!empty($errors)) {
        $response['errors'] = $errors;
        $response['message'] = 'الرجاء تصحيح الأخطاء في النموذج';
    } else {
        try {
            // Get database connection
            $pdo = DB::getInstance();
            // Prepare SQL statement
            $sql = "INSERT INTO contact_messages (name, email, subject, message, ip_address, user_agent, status) 
                    VALUES (:name, :email, :subject, :message, :ip_address, :user_agent, 'unread')";
            $stmt = $pdo->prepare($sql);
            // Get client IP and user agent
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            // Bind parameters
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':subject', $subject);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->bindParam(':user_agent', $user_agent);
            // Execute the query
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'تم إرسال رسالتك بنجاح. سنتواصل معك قريباً!';
            } else {
                $response['message'] = 'حدث خطأ أثناء إرسال الرسالة. يرجى المحاولة مرة أخرى لاحقاً.';
            }
        } catch (PDOException $e) {
            error_log('Database error in process_contact.php: ' . $e->getMessage());
            $response['message'] = 'حدث خطأ في الخادم. يرجى المحاولة مرة أخرى لاحقاً.';
        }
    }
} else {
    $response['message'] = 'طريقة الطلب غير صالحة';
}

// =============================
// Return JSON Response
// =============================
header('Content-Type: application/json');
echo json_encode($response);
?>
