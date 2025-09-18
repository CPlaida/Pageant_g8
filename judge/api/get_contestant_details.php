<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../models/Contestant.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in and is judge
if (!is_logged_in() || $_SESSION['user_role'] !== 'judge') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check if contestant ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid contestant ID']);
    exit();
}

$contestant_id = (int)$_GET['id'];

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get contestant details with user information
    $query = "SELECT c.*, u.first_name, u.last_name, u.email, u.phone 
              FROM contestants c 
              JOIN users u ON c.user_id = u.id 
              WHERE c.id = :id AND c.status = 'qualified'";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $contestant_id);
    $stmt->execute();
    
    $contestant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$contestant) {
        echo json_encode(['success' => false, 'message' => 'Contestant not found']);
        exit();
    }
    
    // Sanitize output
    $contestant['first_name'] = htmlspecialchars($contestant['first_name']);
    $contestant['last_name'] = htmlspecialchars($contestant['last_name']);
    $contestant['email'] = htmlspecialchars($contestant['email']);
    $contestant['phone'] = htmlspecialchars($contestant['phone'] ?? '');
    $contestant['hometown'] = htmlspecialchars($contestant['hometown'] ?? '');
    $contestant['occupation'] = htmlspecialchars($contestant['occupation'] ?? '');
    $contestant['education'] = htmlspecialchars($contestant['education'] ?? '');
    $contestant['hobbies'] = htmlspecialchars($contestant['hobbies'] ?? '');
    $contestant['bio'] = htmlspecialchars($contestant['bio'] ?? '');
    $contestant['height'] = htmlspecialchars($contestant['height'] ?? '');
    $contestant['weight'] = htmlspecialchars($contestant['weight'] ?? '');
    
    echo json_encode([
        'success' => true,
        'contestant' => $contestant
    ]);
    
} catch (Exception $e) {
    error_log("Error in get_contestant_details.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
