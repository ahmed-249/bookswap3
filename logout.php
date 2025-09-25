<?php
/**
 * Logout Script
 * Ends user session, removes remember-me token, and redirects to login
 */

// =============================
// Session Initialization
// =============================
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

ensure_session_started();

// =============================
// Unset All Session Variables
// =============================
$_SESSION = array();

// =============================
// Remove Remember Me Token (if exists)
// =============================
if (isset($_COOKIE['remember_token'])) {
    // Sanitize token (limit length, strip tags)
    $token = substr(strip_tags($_COOKIE['remember_token']), 0, 255);
    if (!empty($token)) {
        $db = get_database_connection();
        // Use correct table name: remember_tokens
        $query = "DELETE FROM remember_tokens WHERE token = :token";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":token", $token);
        $stmt->execute();
    }
    // Delete the cookie
    setcookie('remember_token', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'domain' => '',
        'secure' => defined('FORCE_HTTPS') && FORCE_HTTPS,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

// =============================
// Destroy Session
// =============================
session_destroy();

// =============================
// Redirect to Login Page
// =============================
header("Location: login.php");
exit();
?>
