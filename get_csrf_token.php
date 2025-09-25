<?php
/**
 * Get CSRF Token API
 * Returns a fresh CSRF token for AJAX requests
 */

require_once 'includes/auth.php';
require_once 'includes/functions.php';

ensure_session_started();

// Set response type to JSON
header('Content-Type: application/json');

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// Generate a fresh CSRF token
$token = generate_csrf_token();

echo json_encode([
    'success' => true,
    'csrf_token' => $token
]);
?> 