<?php
/**
 * Common Utility Functions
 * 
 * This file contains helper functions for common operations like
 * redirects, string manipulation, date formatting, security, and settings management.
 * All functions are designed to work with the BookSwap application database structure.
 * 
 * @package BookSwap
 * @version 1.0
 */

// ============================================================================
// REDIRECTION AND URL FUNCTIONS
// ============================================================================

/**
 * Redirect to a specific URL with proper security headers
 * 
 * @param string $url URL to redirect to
 * @return void
 */
function redirect($url) {
    // Validate URL to prevent open redirect attacks
    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL) && !preg_match('/^[a-zA-Z0-9\/\-_\.]+$/', $url)) {
        $url = '/';
    }
    
    if (!headers_sent()) {
        header("Location: $url");
        exit();
    } else {
        // Fallback for when headers are already sent
        echo "<script>window.location.href='" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "';</script>";
        echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "'></noscript>";
        exit();
    }
}

// ============================================================================
// STRING MANIPULATION AND FORMATTING FUNCTIONS
// ============================================================================

// ============================================================================
// SECURITY AND VALIDATION FUNCTIONS
// ============================================================================
    
/**
 * Sanitize output to prevent XSS attacks
 * 
 * @param string $data The data to sanitize
 * @param bool $allow_html Whether to allow HTML tags (default: false)
 * @return string Sanitized data
 */
function sanitize_output($data, $allow_html = false) {
    if (empty($data)) {
        return '';
    }
    
    if ($allow_html) {
        // Allow specific HTML tags for rich content
        $allowed_tags = '<p><br><strong><em><u><ol><ul><li><h1><h2><h3><h4><h5><h6>';
        return strip_tags($data, $allowed_tags);
    }
    
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email address
 * 
 * @param string $email Email to validate
 * @return bool True if valid, false otherwise
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Clean and validate input data
 * 
 * @param mixed $data Input data
 * @param string $type Type of validation ('string', 'email', 'int', 'float')
 * @return mixed Cleaned data or false if invalid
 */
function clean_input($data, $type = 'string') {
    if (empty($data)) {
        return false;
    }
    
    switch ($type) {
        case 'string':
            $data = trim($data);
            return !empty($data) ? $data : false;
            
        case 'email':
            return validate_email($data) ? $data : false;
            
        case 'int':
            return is_numeric($data) ? (int)$data : false;
            
        case 'float':
            return is_numeric($data) ? (float)$data : false;
            
        default:
            return $data;
    }
}

// ============================================================================
// FILE HANDLING FUNCTIONS
// ============================================================================

/**
 * Get file extension from filename
 * 
 * @param string $filename Filename
 * @return string File extension (without dot)
 */
function get_file_extension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Check if file is an image
 * 
 * @param string $filename Filename or path
 * @return bool True if image, false otherwise
 */
function is_image_file($filename) {
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $extension = get_file_extension($filename);
    
    return in_array($extension, $allowed_extensions);
}

/**
 * Format file size in human readable format
 * 
 * @param int $bytes Size in bytes
 * @param int $precision Number of decimal places
 * @return string Formatted file size
 */
function format_file_size($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

// ============================================================================
// AJAX AND JSON FUNCTIONS
// ============================================================================

/**
 * Check if the current request is AJAX
 * 
 * @return bool True if AJAX request, false otherwise
 */
function is_ajax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

/**
 * Send a JSON response with proper headers
 * 
 * @param mixed $data The data to encode as JSON
 * @param int $statusCode HTTP status code
 * @return void
 */
function json_response($data, $statusCode = 200) {
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
    }
    
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

// ============================================================================
// SETTINGS MANAGEMENT FUNCTIONS
// ============================================================================

/**
 * Get a setting value from the database
 * 
 * @param string $key The setting key
 * @param mixed $default Default value if setting not found
 * @return mixed The setting value or default
 */
function get_setting($key, $default = null) {
    static $settings = null;
    
    // Load settings once and cache them
    if ($settings === null) {
        $settings = [];
        try {
            // Include database configuration if not already included
            if (!class_exists('Database')) {
                require_once __DIR__ . '/../config/database.php';
            }
            $database = new Database();
            $db = $database->getConnection();
            $query = "SELECT setting_key, setting_value FROM settings";
            $stmt = $db->prepare($query);
            $stmt->execute();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            error_log('Error loading settings: ' . $e->getMessage());
            return $default;
        }
    }
    
    return $settings[$key] ?? $default;
}

/**
 * Check if a feature is enabled
 * 
 * @param string $feature The feature name (e.g., 'enable_registration', 'enable_testimonials')
 * @return bool True if enabled, false otherwise
 */
function is_feature_enabled($feature) {
    return get_setting($feature, '1') == '1';
}

/**
 * Check if maintenance mode is enabled
 * 
 * @return bool True if maintenance mode is enabled
 */
function is_maintenance_mode() {
    return get_setting('maintenance_mode', '0') == '1';
}

/**
 * Get maintenance message
 * 
 * @return string The maintenance message
 */
function get_maintenance_message() {
    return get_setting('maintenance_message', 'الموقع في وضع الصيانة. يرجى المحاولة لاحقاً.');
}

// ============================================================================
// CENTRALIZED DATABASE CONNECTION FUNCTIONS
// ============================================================================

// Note: get_database_connection() and get_db() functions are defined in db.php
// This section is kept for documentation purposes

// ============================================================================
// CENTRALIZED SESSION MANAGEMENT
// ============================================================================

// Note: ensure_session_started() function is defined in auth.php
// This section is kept for documentation purposes

// ============================================================================
// CENTRALIZED OUTPUT SANITIZATION
// ============================================================================

/**
 * Safe output function - centralized sanitization
 * 
 * @param string $data The data to sanitize
 * @param bool $allow_html Whether to allow HTML tags (default: false)
 * @return string Sanitized data
 */
function safe_output($data, $allow_html = false) {
    return sanitize_output($data, $allow_html);
}

/**
 * Safe echo function - centralized output with sanitization
 * 
 * @param string $data The data to echo
 * @param bool $allow_html Whether to allow HTML tags (default: false)
 * @return void
 */
function safe_echo($data, $allow_html = false) {
    echo safe_output($data, $allow_html);
}

/**
 * Safe form value function - for form inputs
 * 
 * @param string $data The form data
 * @return string Sanitized form value
 */
function safe_form_value($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Safe URL function - for URLs and links
 * 
 * @param string $url The URL to sanitize
 * @return string Sanitized URL
 */
function safe_url($url) {
    return htmlspecialchars($url ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Optimize and resize an image (JPEG/PNG)
 * @param string $source_path
 * @param string $destination_path
 * @param int $quality (1-100)
 * @param int $max_width
 * @return bool
 */
function optimize_image($source_path, $destination_path, $quality = 80, $max_width = 800) {
    $image_info = getimagesize($source_path);
    if (!$image_info) return false;
    $width = $image_info[0];
    $height = $image_info[1];
    $type = $image_info[2];
    // Calculate new dimensions
    if ($width > $max_width) {
        $ratio = $max_width / $width;
        $new_width = $max_width;
        $new_height = (int)($height * $ratio);
    } else {
        $new_width = $width;
        $new_height = $height;
    }
    $new_image = imagecreatetruecolor($new_width, $new_height);
    switch ($type) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($source_path);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($source_path);
            // Preserve transparency
            imagealphablending($new_image, false);
            imagesavealpha($new_image, true);
            break;
        default:
            return false;
    }
    imagecopyresampled($new_image, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
    $result = false;
    if ($type === IMAGETYPE_JPEG) {
        $result = imagejpeg($new_image, $destination_path, $quality);
    } elseif ($type === IMAGETYPE_PNG) {
        $result = imagepng($new_image, $destination_path, (int)($quality/10)); // 0-9 scale
    }
    imagedestroy($new_image);
    imagedestroy($source);
    return $result;
}

/**
 * Simple file-based cache for expensive queries
 * @param string $key
 * @param callable $callback
 * @param int $ttl (seconds)
 * @return mixed
 */
function get_cached_data($key, $callback, $ttl = 1800) {
    $cache_dir = __DIR__ . '/../cache/';
    if (!is_dir($cache_dir)) {
        mkdir($cache_dir, 0755, true);
    }
    $cache_file = $cache_dir . md5($key) . '.cache';
    if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $ttl) {
        $data = file_get_contents($cache_file);
        return unserialize($data);
    }
    $data = $callback();
    file_put_contents($cache_file, serialize($data));
    return $data;
}

/**
 * Validate testimonial form input
 * @param array $data
 * @return array $errors
 */
function validate_testimonial_input($data) {
    $errors = [];
    if (empty($data['name'])) {
        $errors[] = 'الرجاء إدخال الاسم';
    }
    if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'الرجاء إدخال بريد إلكتروني صحيح';
    }
    if ((int)($data['rating'] ?? 0) < 1 || (int)($data['rating'] ?? 0) > 5) {
        $errors[] = 'الرجاء اختيار تقييم صحيح';
    }
    if (empty($data['testimonial'])) {
        $errors[] = 'الرجاء إدخال رأيك';
    }
    return $errors;
}
?>
