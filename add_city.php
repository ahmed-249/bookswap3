<?php
// =============================
// Add City API
// =============================
// Handles adding new cities to the database
// =============================

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'models/City.php';

// Set response type to JSON
header('Content-Type: application/json');

// Enforce POST method only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// Validate and sanitize input parameters
if (!isset($_POST['state_id']) || !is_numeric($_POST['state_id'])) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'State ID is required']);
    exit();
}

if (!isset($_POST['city_name']) || empty(trim($_POST['city_name']))) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'City name is required']);
    exit();
}

$state_id = (int)$_POST['state_id'];
$city_name = trim($_POST['city_name']);

// Validate city name length
if (strlen($city_name) < 2 || strlen($city_name) > 50) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'City name must be between 2 and 50 characters']);
    exit();
}

// Initialize DB connection
$db = get_database_connection();

try {
    // First, check if the city already exists for this state
    $check_query = "SELECT id FROM cities WHERE state_id = :state_id AND name = :name LIMIT 1";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':state_id', $state_id, PDO::PARAM_INT);
    $check_stmt->bindParam(':name', $city_name);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        // City already exists, return the existing city ID
        $existing_city = $check_stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode([
            'success' => true,
            'message' => 'City already exists',
            'city_id' => (int)$existing_city['id'],
            'city_name' => $city_name,
            'is_new' => false
        ]);
        exit();
    }
    
    // City doesn't exist, create it
    $city = new City($db);
    $city->state_id = $state_id;
    $city->name = $city_name;
    
    if ($city->create()) {
        // Get the newly created city ID
        $new_city_id = $db->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => 'City added successfully',
            'city_id' => (int)$new_city_id,
            'city_name' => $city_name,
            'is_new' => true
        ]);
    } else {
        http_response_code(500); // Internal Server Error
        echo json_encode(['error' => 'Failed to add city']);
    }
    
} catch (PDOException $e) {
    // Log error (optional: error_log($e->getMessage());)
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Database error']);
    exit();
}
?> 