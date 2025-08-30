<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../models/Score.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

// Check if user is logged in and is judge
if (!is_logged_in() || $_SESSION['user_role'] !== 'judge') {
    json_response(['success' => false, 'message' => 'Access denied'], 403);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    json_response(['success' => false, 'message' => 'Invalid JSON input'], 400);
}

// Validate required fields
$required_fields = ['contestant_id', 'criteria_id', 'round_id', 'type'];
foreach ($required_fields as $field) {
    if (!isset($input[$field])) {
        json_response(['success' => false, 'message' => "Missing required field: $field"], 400);
    }
}

$database = new Database();
$db = $database->getConnection();

// Get judge info
$judge_query = "SELECT id FROM judges WHERE user_id = :user_id AND status = 'active'";
$judge_stmt = $db->prepare($judge_query);
$judge_stmt->bindParam(':user_id', $_SESSION['user_id']);
$judge_stmt->execute();
$judge_info = $judge_stmt->fetch(PDO::FETCH_ASSOC);

if (!$judge_info) {
    json_response(['success' => false, 'message' => 'Judge profile not found'], 403);
}

$judge_id = $judge_info['id'];
$contestant_id = (int)$input['contestant_id'];
$criteria_id = (int)$input['criteria_id'];
$round_id = (int)$input['round_id'];
$type = $input['type'];

// Validate that the round is active or upcoming
$round_query = "SELECT status FROM rounds WHERE id = :round_id";
$round_stmt = $db->prepare($round_query);
$round_stmt->bindParam(':round_id', $round_id);
$round_stmt->execute();
$round = $round_stmt->fetch(PDO::FETCH_ASSOC);

if (!$round || !in_array($round['status'], ['active', 'upcoming'])) {
    json_response(['success' => false, 'message' => 'Round is not available for scoring'], 403);
}

// Validate that the contestant is qualified
$contestant_query = "SELECT status FROM contestants WHERE id = :contestant_id";
$contestant_stmt = $db->prepare($contestant_query);
$contestant_stmt->bindParam(':contestant_id', $contestant_id);
$contestant_stmt->execute();
$contestant = $contestant_stmt->fetch(PDO::FETCH_ASSOC);

if (!$contestant || $contestant['status'] !== 'qualified') {
    json_response(['success' => false, 'message' => 'Contestant is not qualified for scoring'], 403);
}

// Validate criteria belongs to the round
$criteria_query = "SELECT max_score FROM criteria WHERE id = :criteria_id AND round_id = :round_id";
$criteria_stmt = $db->prepare($criteria_query);
$criteria_stmt->bindParam(':criteria_id', $criteria_id);
$criteria_stmt->bindParam(':round_id', $round_id);
$criteria_stmt->execute();
$criteria = $criteria_stmt->fetch(PDO::FETCH_ASSOC);

if (!$criteria) {
    json_response(['success' => false, 'message' => 'Invalid criteria for this round'], 400);
}

$score = new Score($db);

try {
    if ($type === 'score') {
        // Handle score saving
        if (!isset($input['score'])) {
            json_response(['success' => false, 'message' => 'Score value is required'], 400);
        }
        
        $score_value = (float)$input['score'];
        $max_score = (float)$criteria['max_score'];
        
        // Validate score range
        if ($score_value < 0 || $score_value > $max_score) {
            json_response(['success' => false, 'message' => "Score must be between 0 and $max_score"], 400);
        }
        
        $comments = isset($input['comment']) ? sanitize_input($input['comment']) : null;
        
        // Check if score is already finalized
        $check_finalized = "SELECT is_finalized FROM scores 
                           WHERE judge_id = :judge_id AND contestant_id = :contestant_id 
                           AND round_id = :round_id AND criteria_id = :criteria_id";
        $check_stmt = $db->prepare($check_finalized);
        $check_stmt->bindParam(':judge_id', $judge_id);
        $check_stmt->bindParam(':contestant_id', $contestant_id);
        $check_stmt->bindParam(':round_id', $round_id);
        $check_stmt->bindParam(':criteria_id', $criteria_id);
        $check_stmt->execute();
        $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing && $existing['is_finalized']) {
            json_response(['success' => false, 'message' => 'Score is already finalized and cannot be changed'], 403);
        }
        
        // Save the score
        if ($score->saveScore($judge_id, $contestant_id, $round_id, $criteria_id, $score_value, $comments)) {
            json_response(['success' => true, 'message' => 'Score saved successfully']);
        } else {
            json_response(['success' => false, 'message' => 'Failed to save score'], 500);
        }
        
    } elseif ($type === 'comment') {
        // Handle comment saving
        if (!isset($input['comment'])) {
            json_response(['success' => false, 'message' => 'Comment is required'], 400);
        }
        
        $comment = sanitize_input($input['comment']);
        
        // Check if there's an existing score to update
        $update_query = "UPDATE scores SET comments = :comment 
                        WHERE judge_id = :judge_id AND contestant_id = :contestant_id 
                        AND round_id = :round_id AND criteria_id = :criteria_id 
                        AND is_finalized = 0";
        
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':comment', $comment);
        $update_stmt->bindParam(':judge_id', $judge_id);
        $update_stmt->bindParam(':contestant_id', $contestant_id);
        $update_stmt->bindParam(':round_id', $round_id);
        $update_stmt->bindParam(':criteria_id', $criteria_id);
        
        if ($update_stmt->execute()) {
            if ($update_stmt->rowCount() > 0) {
                json_response(['success' => true, 'message' => 'Comment saved successfully']);
            } else {
                // No existing score found, create a placeholder with score 0
                if ($score->saveScore($judge_id, $contestant_id, $round_id, $criteria_id, 0, $comment)) {
                    json_response(['success' => true, 'message' => 'Comment saved successfully']);
                } else {
                    json_response(['success' => false, 'message' => 'Failed to save comment'], 500);
                }
            }
        } else {
            json_response(['success' => false, 'message' => 'Failed to save comment'], 500);
        }
        
    } else {
        json_response(['success' => false, 'message' => 'Invalid type. Must be "score" or "comment"'], 400);
    }
    
} catch (Exception $e) {
    error_log("Auto-save error: " . $e->getMessage());
    json_response(['success' => false, 'message' => 'An error occurred while saving'], 500);
}
?>
