<?php
// =============================
// Get Cities by State API
// =============================
// Returns a JSON list of cities for a given state_id
// =============================

require_once 'includes/db.php';
require_once 'includes/functions.php';

// Set response type to JSON
header('Content-Type: application/json');

// Enforce GET method only
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// Validate and sanitize state_id parameter
if (!isset($_GET['state_id']) || !is_numeric($_GET['state_id'])) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'State ID is required']);
    exit();
}
$state_id = (int)$_GET['state_id'];

// Initialize DB connection
$db = get_database_connection();

try {
    // Prepare and execute query
    $query = "SELECT id, name FROM cities WHERE state_id = :state_id ORDER BY name";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':state_id', $state_id, PDO::PARAM_INT);
    $stmt->execute();
    $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Optionally sanitize output (ensure name is string)
    foreach ($cities as &$city) {
        $city['id'] = (int)$city['id'];
        $city['name'] = (string)$city['name'];
    }
    unset($city);

    // Return cities array (the "custom" option will be added by JavaScript)
    echo json_encode($cities);
} catch (PDOException $e) {
    // Log error (optional: error_log($e->getMessage());)
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Database error']);
    exit();
}
