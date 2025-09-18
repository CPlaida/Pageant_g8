<?php
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../models/Contestant.php';
require_once '../../models/Score.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!is_logged_in() || $_SESSION['user_role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $contestant = new Contestant($db);
    $score = new Score($db);
    
    // Get total contestants
    $total_contestants = count($contestant->getAll());
    
    // Get judges count
    $judges_query = "SELECT COUNT(*) as count FROM judges WHERE status = 'active'";
    $judges_stmt = $db->prepare($judges_query);
    $judges_stmt->execute();
    $total_judges = $judges_stmt->fetchColumn();
    
    // Get rounds count
    $rounds_query = "SELECT COUNT(*) as count FROM rounds";
    $rounds_stmt = $db->prepare($rounds_query);
    $rounds_stmt->execute();
    $total_rounds = $rounds_stmt->fetchColumn();
    
    // Get scoring statistics
    $score_stats = $score->getScoreStatistics();
    $scores_submitted = $score_stats['finalized_judges'] ?? 0;
    
    echo json_encode([
        'success' => true,
        'total_contestants' => $total_contestants,
        'total_judges' => $total_judges,
        'total_rounds' => $total_rounds,
        'scores_submitted' => $scores_submitted,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch dashboard statistics',
        'message' => $e->getMessage()
    ]);
}
?>
