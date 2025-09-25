<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
/**
 * Safety Disclaimer Acknowledgment Endpoint
 * Handles user acknowledgment of safety guidelines
 */

require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';
require_once 'models/User.php';

ensure_session_started();

// Set response type to JSON
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// Ensure user is logged in
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'User not authenticated']);
    exit();
}

// Validate acknowledgment
if (!isset($_POST['acknowledged']) || $_POST['acknowledged'] !== '1') {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid acknowledgment']);
    exit();
}

// Store acknowledgment in session (optional: could also store in database)
$_SESSION['safety_disclaimer_acknowledged'] = true;
$_SESSION['safety_disclaimer_acknowledged_at'] = date('Y-m-d H:i:s');

// Update in database
$db = get_database_connection();
$user = new User($db);
$user->id = get_user_id();
error_log('User ID for disclaimer: ' . print_r($user->id, true));
$update_result = $user->updateSafetyDisclaimerAcknowledgedAt(date('Y-m-d H:i:s'));

if (!$user->id) {
    echo json_encode(['success' => false, 'error' => 'User ID not set']);
    exit();
}
if (!$update_result) {
    echo json_encode(['success' => false, 'error' => 'DB update failed', 'user_id' => $user->id]);
    exit();
}

echo json_encode([
    'success' => true,
    'message' => 'Safety disclaimer acknowledged'
]);
?> 