<?php
/**
 * Authentication and Authorization Functions
 * 
 * This file contains functions for user authentication, authorization, and session management.
 * It provides secure session handling, CSRF protection, and user access control.
 * 
 * @package BookSwap
 * @version 1.0
 */

// ============================================================================
// SESSION SECURITY CONFIGURATION
// ============================================================================

/**
 * Initialize secure session with proper configuration
 * This function sets up session security parameters and starts the session
 */
function init_secure_session() {
    // Only initialize if session hasn't started
    if (session_status() === PHP_SESSION_NONE) {
        // Configure session cookie parameters for security
        $cookie_params = [
            'lifetime' => 86400 * 30, // 30 days
            'path' => '/',
            'domain' => '', // Let PHP handle the domain automatically
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax'
        ];
        
        // Set cookie parameters
        session_set_cookie_params($cookie_params);
        
        // Start the session
        session_start();
        
        // Regenerate session ID for security
        if (!isset($_SESSION['created'])) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        } elseif (time() - $_SESSION['created'] > 1800) {
            // Regenerate session ID every 30 minutes
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
        
        // Set session security headers
        if (!headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: DENY');
            header('X-XSS-Protection: 1; mode=block');
        }
    }
}

// Initialize secure session
init_secure_session();

// ============================================================================
// AUTHENTICATION FUNCTIONS
// ============================================================================

/**
 * Check if a user is currently logged in
 * 
 * @return bool True if user is logged in, false otherwise
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if the logged-in user is an administrator
 * 
 * @return bool True if user is admin, false otherwise
 */
function is_admin() {
    if (!is_logged_in()) {
        return false;
    }
    
    // Check both boolean true and integer 1 for compatibility
    return isset($_SESSION['is_admin']) && 
           ($_SESSION['is_admin'] === true || $_SESSION['is_admin'] == 1);
}

/**
 * Get the current user's ID
 * 
 * @return int|null User ID or null if not logged in
 */
function get_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get the current user's city ID
 * 
 * @return int|null City ID or null if not set
 */
function get_user_city_id() {
    return $_SESSION['city_id'] ?? null;
}

// ============================================================================
// AUTHORIZATION AND ACCESS CONTROL
// ============================================================================

/**
 * Require user to be logged in, redirect to login page if not
 * 
 * @param string|null $redirect_url URL to redirect to after login (default: current page)
 * @return void
 */
function require_login($redirect_url = null) {
    if (!is_logged_in()) {
        // Store the intended destination
        $_SESSION['redirect_url'] = $redirect_url ?: $_SERVER['REQUEST_URI'];
        $_SESSION['error'] = 'يجب تسجيل الدخول للوصول إلى هذه الصفحة';
        
        // Redirect to login page
        $login_url = rtrim(BASE_URL, '/') . '/login.php';
        header('Location: ' . $login_url);
        exit();
    }
}

/**
 * Require administrator access, redirect if not admin
 * 
 * @return void
 */
function require_admin() {
    if (!is_admin()) {
        if (!is_logged_in()) {
            $_SESSION['error'] = 'يجب تسجيل الدخول كمسؤول للوصول إلى هذه الصفحة';
            $login_url = rtrim(BASE_URL, '/') . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']);
            header('Location: ' . $login_url);
        } else {
            $_SESSION['error'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
            header('Location: ' . rtrim(BASE_URL, '/'));
        }
        exit();
    }
}

/**
 * Redirect to home page if user is already logged in
 * Useful for login/register pages to prevent logged-in users from accessing them
 * 
 * @param string|null $redirect_url URL to redirect to (default: home page)
 * @return void
 */
function redirect_if_logged_in($redirect_url = null) {
    if (is_logged_in()) {
        $url = $redirect_url ?: (is_admin() ? ADMIN_URL : rtrim(BASE_URL, '/'));
        header('Location: ' . $url);
        exit();
    }
}

// ============================================================================
// FLASH MESSAGE SYSTEM
// ============================================================================

/**
 * Set a flash message that will be displayed once
 * 
 * @param string $type Message type ('success', 'error', 'info', 'warning', 'danger')
 * @param string $message The message to display
 * @return void
 */
function set_flash_message($type, $message) {
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message,
        'timestamp' => time()
    ];
}

/**
 * Get and optionally clear all flash messages
 * 
 * @param bool $clear Whether to clear messages after retrieval (default: true)
 * @return array Array of flash messages
 */
function get_flash_messages($clear = true) {
    $messages = $_SESSION['flash_messages'] ?? [];
    
    if ($clear) {
        unset($_SESSION['flash_messages']);
    }
    
    return $messages;
}

/**
 * Display all flash messages with Bootstrap alerts
 * 
 * @param bool $clear Whether to clear messages after display (default: true)
 * @return void
 */
function display_flash_messages($clear = true) {
    $messages = get_flash_messages($clear);
    
    // Filter out old messages (older than 1 day)
    $current_time = time();
    $messages = array_filter($messages, function($msg) use ($current_time) {
        return ($current_time - $msg['timestamp']) < 86400; // 24 hours
    });
    
    if (empty($messages)) {
        return;
    }
    
    echo '<div class="flash-messages">';
    foreach ($messages as $message) {
        $type = htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8');
        $text = htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8');
        
        // Map message types to Bootstrap alert classes
        $alert_types = [
            'success' => 'success',
            'error' => 'danger',
            'warning' => 'warning',
            'info' => 'info',
            'danger' => 'danger'
        ];
        
        $alert_class = $alert_types[$type] ?? 'info';
        
        echo <<<HTML
        <div class="alert alert-{$alert_class} alert-dismissible fade show" role="alert">
            {$text}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        HTML;
    }
    echo '</div>';
}

// ============================================================================
// CSRF PROTECTION SYSTEM
// ============================================================================

/**
 * Generate a CSRF token and store it in the session
 * 
 * @param string $form_name Optional form identifier for multiple forms
 * @return string The generated CSRF token
 */
function generate_csrf_token($form_name = 'default') {
    if (!isset($_SESSION['csrf_tokens'])) {
        $_SESSION['csrf_tokens'] = [];
    }
    
    if (empty($_SESSION['csrf_tokens'][$form_name])) {
        $_SESSION['csrf_tokens'][$form_name] = [
            'token' => bin2hex(random_bytes(32)),
            'expires' => time() + 3600 // 1 hour expiration
        ];
    }
    
    return $_SESSION['csrf_tokens'][$form_name]['token'];
}

/**
 * Validate a CSRF token
 * 
 * @param string $token The token to validate
 * @param string $form_name The form identifier (must match the one used in generate_csrf_token)
 * @return bool True if the token is valid, false otherwise
 */
function validate_csrf_token($token, $form_name = 'default') {
    if (empty($token) || empty($_SESSION['csrf_tokens'][$form_name])) {
        return false;
    }
    
    $stored_token = $_SESSION['csrf_tokens'][$form_name];
    
    // Remove expired tokens
    if (time() > $stored_token['expires']) {
        unset($_SESSION['csrf_tokens'][$form_name]);
        return false;
    }
    
    // Validate token using hash_equals for timing attack protection
    return hash_equals($stored_token['token'], $token);
}

/**
 * Get the CSRF token input field HTML
 * 
 * @param string $form_name Optional form identifier
 * @return string HTML input field with CSRF token
 */
function csrf_field($form_name = 'default') {
    $token = generate_csrf_token($form_name);
    return '<input type="hidden" name="_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify CSRF token from POST data
 * 
 * @param string $form_name Optional form identifier
 * @return bool True if token is valid, false otherwise
 */
function verify_csrf($form_name = 'default') {
    $token = $_POST['_token'] ?? '';
    $is_valid = validate_csrf_token($token, $form_name);
    
    // If the token is valid, remove it since the form was successfully submitted
    if ($is_valid && isset($_SESSION['csrf_tokens'][$form_name])) {
        unset($_SESSION['csrf_tokens'][$form_name]);
    }
    
    return $is_valid;
}

/**
 * Require CSRF token verification for POST requests
 * 
 * @param string $form_name Optional form identifier
 * @return void
 * @throws Exception If CSRF token is invalid
 */
function require_csrf($form_name = 'default') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf($form_name)) {
            http_response_code(419); // CSRF token mismatch
            die('CSRF token validation failed');
        }
    }
}

// ============================================================================
// SESSION CLEANUP AND SECURITY
// ============================================================================

/**
 * Clean up expired CSRF tokens
 * This function should be called periodically to prevent session bloat
 * 
 * @return void
 */
function cleanup_expired_csrf_tokens() {
    if (!isset($_SESSION['csrf_tokens'])) {
        return;
    }
    
    $current_time = time();
    foreach ($_SESSION['csrf_tokens'] as $form_name => $token_data) {
        if ($current_time > $token_data['expires']) {
            unset($_SESSION['csrf_tokens'][$form_name]);
        }
    }
}

/**
 * Destroy user session and clear all session data
 * 
 * @return void
 */
function destroy_user_session() {
    // Clear all session data
    $_SESSION = [];
    
    // Destroy the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], '', // domain is blank
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'), // secure
            true // httponly
        );
    }
    
    // Destroy the session
    session_destroy();
}

// Clean up expired tokens on each request
cleanup_expired_csrf_tokens();

// ============================================================================
// CENTRALIZED SESSION MANAGEMENT
// ============================================================================

/**
 * Initialize session if not already started - centralized function
 * This replaces direct session_start() calls throughout the application
 * 
 * @return void
 */
function ensure_session_started() {
    if (session_status() === PHP_SESSION_NONE) {
        init_secure_session();
    }
}

/**
 * Get current user data from session
 * 
 * @return array|null User data or null if not logged in
 */
function get_logged_in_user() {
    if (!is_logged_in()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'is_admin' => $_SESSION['is_admin'] ?? false,
        'city_id' => $_SESSION['city_id'] ?? null,
        'profile_image' => $_SESSION['profile_image'] ?? null
    ];
}

// Secure session cookie settings
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '', // Let PHP handle the domain automatically
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

/**
 * Call this function after successful login to prevent session fixation
 */
function secure_session_regenerate() {
    session_regenerate_id(true);
}
?>
