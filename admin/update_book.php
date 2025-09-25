<?php
/**
 * Book Update Handler
 * 
 * Admin API endpoint for updating book information including title, author,
 * status, condition, and image upload. Handles form validation, file uploads,
 * and database transactions with proper error handling.
 * 
 * @author BookSwap Team
 * @version 1.0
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
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit();
}

// =============================
// Database Connection
// =============================
require_once __DIR__ . '/../config/database.php';

// =============================
// Configuration Constants
// =============================
const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
const MAX_IMAGE_SIZE = 2 * 1024 * 1024; // 2MB
const UPLOAD_DIR = __DIR__ . '/../assets/books/';
const IMAGE_PATH_PREFIX = 'assets/books/';

// =============================
// Request Processing
// =============================

// Initialize response array
$response = ['success' => false, 'message' => ''];

try {
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('طريقة الطلب غير صالحة');
    }

    // Validate and sanitize book ID
    $book_id = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);
    if (!$book_id || $book_id <= 0) {
        throw new Exception('معرف الكتاب غير صالح');
    }

    // Validate and sanitize form data
    $title = trim(filter_input(INPUT_POST, 'title', FILTER_SANITIZE_STRING) ?? '');
    $author = trim(filter_input(INPUT_POST, 'author', FILTER_SANITIZE_STRING) ?? '');
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING) ?? 'available';
    $condition = filter_input(INPUT_POST, 'condition', FILTER_SANITIZE_STRING) ?? 'good';

    // Validate required fields
    if (empty($title) || strlen($title) > 100) {
        throw new Exception('عنوان الكتاب مطلوب ولا يجب أن يتجاوز 100 حرف');
    }

    if (empty($author) || strlen($author) > 100) {
        throw new Exception('اسم المؤلف مطلوب ولا يجب أن يتجاوز 100 حرف');
    }

    // Validate status and condition values
    $validStatuses = ['available', 'exchanged'];
    $validConditions = ['new', 'excellent', 'good', 'fair'];

    if (!in_array($status, $validStatuses)) {
        throw new Exception('حالة الكتاب غير صالحة');
    }

    if (!in_array($condition, $validConditions)) {
        throw new Exception('حالة الكتاب غير صالحة');
    }

    // =============================
    // Database Operations
    // =============================
    
    // Initialize database connection
    $database = new Database();
    $db = $database->getConnection();

    // Verify book exists and belongs to a valid user
    $checkQuery = "SELECT b.id, b.user_id, b.image_path, u.id as user_exists 
                   FROM books b 
                   JOIN users u ON b.user_id = u.id 
                   WHERE b.id = :book_id";
    
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':book_id', $book_id, PDO::PARAM_INT);
    $checkStmt->execute();
    
    $bookData = $checkStmt->fetch(PDO::FETCH_ASSOC);
    if (!$bookData) {
        throw new Exception('الكتاب غير موجود');
    }

    // Start transaction
    $db->beginTransaction();

    try {
        // Update book information
        $updateQuery = "UPDATE books SET 
                       title = :title, 
                       author = :author, 
                       status = :status, 
                       `condition` = :condition, 
                       updated_at = NOW() 
                       WHERE id = :id";
        
        $updateStmt = $db->prepare($updateQuery);
        
        // Bind parameters
        $updateStmt->bindParam(':title', $title);
        $updateStmt->bindParam(':author', $author);
        $updateStmt->bindParam(':status', $status);
        $updateStmt->bindParam(':condition', $condition);
        $updateStmt->bindParam(':id', $book_id, PDO::PARAM_INT);
        
        // Execute the update
        if (!$updateStmt->execute()) {
            throw new Exception('فشل تحديث بيانات الكتاب');
        }

        // =============================
        // Image Upload Handling
        // =============================
        
        if (!empty($_FILES['image']['name'])) {
            $image = $_FILES['image'];
            
            // Validate image upload
            if ($image['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('خطأ في رفع الصورة: ' . getUploadErrorMessage($image['error']));
            }

            // Validate image type
            if (!in_array($image['type'], ALLOWED_IMAGE_TYPES)) {
                throw new Exception('نوع الملف غير مسموح به. يرجى تحميل صورة بصيغة JPG أو PNG أو GIF أو WebP');
            }

            // Validate image size
            if ($image['size'] > MAX_IMAGE_SIZE) {
                throw new Exception('حجم الصورة كبير جدًا. الحد الأقصى المسموح به هو 2 ميجابايت');
            }

            // Validate image content
            if (!getimagesize($image['tmp_name'])) {
                throw new Exception('الملف المرفوع ليس صورة صالحة');
            }

            // Generate unique filename
            $extension = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));
            $filename = 'book_' . time() . '_' . uniqid() . '.' . $extension;
            
            // Ensure upload directory exists
            if (!is_dir(UPLOAD_DIR)) {
                if (!mkdir(UPLOAD_DIR, 0755, true)) {
                    throw new Exception('فشل في إنشاء مجلد الصور');
                }
            }
            
            $filepath = UPLOAD_DIR . $filename;
            
            // Move uploaded file
            if (!move_uploaded_file($image['tmp_name'], $filepath)) {
                throw new Exception('فشل رفع الصورة');
            }

            // Update book with new image path
            $relativePath = IMAGE_PATH_PREFIX . $filename;
            $updateImageStmt = $db->prepare("UPDATE books SET image_path = :image_path WHERE id = :id");
            $updateImageStmt->bindParam(':image_path', $relativePath);
            $updateImageStmt->bindParam(':id', $book_id, PDO::PARAM_INT);
            
            if (!$updateImageStmt->execute()) {
                // Remove uploaded file if database update fails
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
                throw new Exception('فشل تحديث صورة الكتاب');
            }

            // Remove old image if it exists and is different
            if (!empty($bookData['image_path']) && 
                $bookData['image_path'] !== $relativePath && 
                file_exists(__DIR__ . '/../' . $bookData['image_path'])) {
                unlink(__DIR__ . '/../' . $bookData['image_path']);
            }
        }

        // Commit transaction
        $db->commit();
        
        $response = [
            'success' => true,
            'message' => 'تم تحديث بيانات الكتاب بنجاح'
        ];

    } catch (Exception $e) {
        // Rollback transaction on error
        $db->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

// =============================
// Response Output
// =============================

// Clear any output buffers
while (ob_get_level()) {
    ob_end_clean();
}

// Set response headers
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);

/**
 * Get human-readable upload error message
 * 
 * @param int $errorCode The upload error code
 * @return string The error message
 */
function getUploadErrorMessage($errorCode) {
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
            return 'حجم الملف يتجاوز الحد المسموح به في إعدادات PHP';
        case UPLOAD_ERR_FORM_SIZE:
            return 'حجم الملف يتجاوز الحد المسموح به في النموذج';
        case UPLOAD_ERR_PARTIAL:
            return 'تم رفع جزء من الملف فقط';
        case UPLOAD_ERR_NO_FILE:
            return 'لم يتم رفع أي ملف';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'مجلد التخزين المؤقت غير موجود';
        case UPLOAD_ERR_CANT_WRITE:
            return 'فشل في كتابة الملف على القرص';
        case UPLOAD_ERR_EXTENSION:
            return 'تم إيقاف رفع الملف بواسطة إضافة PHP';
        default:
            return 'خطأ غير معروف في رفع الملف';
    }
}
