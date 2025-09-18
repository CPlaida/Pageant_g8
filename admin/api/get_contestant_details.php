<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../models/Contestant.php';

// Check if user is logged in and is admin
if (!is_logged_in() || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if contestant ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid contestant ID']);
    exit();
}

$contestant_id = (int)$_GET['id'];

try {
    $database = new Database();
    $db = $database->getConnection();
    $contestant = new Contestant($db);
    
    // Get contestant details
    $contestant_data = $contestant->getById($contestant_id);
    
    if (!$contestant_data) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Contestant not found']);
        exit();
    }
    
    // Return contestant data
    echo json_encode([
        'success' => true,
        'contestant' => $contestant_data
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
