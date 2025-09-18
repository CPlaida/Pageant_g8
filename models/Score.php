<?php
require_once __DIR__ . '/../config/database.php';

class Score {
    private $conn;
    private $table_name = "scores";
    
    public $id;
    public $judge_id;
    public $contestant_id;
    public $round_id;
    public $criteria_id;
    public $score;
    public $comments;
    public $is_finalized;
    public $created_at;
    public $updated_at;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (judge_id, contestant_id, round_id, criteria_id, score, comments, is_finalized) 
                  VALUES (:judge_id, :contestant_id, :round_id, :criteria_id, :score, :comments, :is_finalized)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":judge_id", $this->judge_id);
        $stmt->bindParam(":contestant_id", $this->contestant_id);
        $stmt->bindParam(":round_id", $this->round_id);
        $stmt->bindParam(":criteria_id", $this->criteria_id);
        $stmt->bindParam(":score", $this->score);
        $stmt->bindParam(":comments", $this->comments);
        $stmt->bindParam(":is_finalized", $this->is_finalized);
        
        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        
        return false;
    }
    
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET score = :score, comments = :comments, is_finalized = :is_finalized
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":score", $this->score);
        $stmt->bindParam(":comments", $this->comments);
        $stmt->bindParam(":is_finalized", $this->is_finalized);
        $stmt->bindParam(":id", $this->id);
        
        return $stmt->execute();
    }
    
    public function getScore($judge_id, $contestant_id, $criteria_id, $round_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE judge_id = :judge_id AND contestant_id = :contestant_id 
                  AND criteria_id = :criteria_id AND round_id = :round_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":judge_id", $judge_id);
        $stmt->bindParam(":contestant_id", $contestant_id);
        $stmt->bindParam(":criteria_id", $criteria_id);
        $stmt->bindParam(":round_id", $round_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        return null;
    }
    
    public function saveScore($judge_id, $contestant_id, $round_id, $criteria_id, $score, $comments = null) {
        // Check if score already exists
        $check_query = "SELECT id FROM " . $this->table_name . " 
                        WHERE judge_id = :judge_id AND contestant_id = :contestant_id 
                        AND round_id = :round_id AND criteria_id = :criteria_id";
        
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(":judge_id", $judge_id);
        $check_stmt->bindParam(":contestant_id", $contestant_id);
        $check_stmt->bindParam(":round_id", $round_id);
        $check_stmt->bindParam(":criteria_id", $criteria_id);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            // Update existing score
            $existing_id = $check_stmt->fetchColumn();
            $update_query = "UPDATE " . $this->table_name . " 
                            SET score = :score, comments = :comments
                            WHERE id = :id AND is_finalized = 0";
            
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->bindParam(":score", $score);
            $update_stmt->bindParam(":comments", $comments);
            $update_stmt->bindParam(":id", $existing_id);
            
            return $update_stmt->execute();
        } else {
            // Create new score
            $this->judge_id = $judge_id;
            $this->contestant_id = $contestant_id;
            $this->round_id = $round_id;
            $this->criteria_id = $criteria_id;
            $this->score = $score;
            $this->comments = $comments;
            $this->is_finalized = 0;
            
            return $this->create();
        }
    }
    
    public function getJudgeScores($judge_id, $round_id = null) {
        $query = "SELECT s.*, c.name as criteria_name, cont.contestant_number,
                         u.first_name, u.last_name
                  FROM " . $this->table_name . " s
                  JOIN criteria c ON s.criteria_id = c.id
                  JOIN contestants cont ON s.contestant_id = cont.id
                  JOIN users u ON cont.user_id = u.id
                  WHERE s.judge_id = :judge_id";
        
        if ($round_id) {
            $query .= " AND s.round_id = :round_id";
        }
        
        $query .= " ORDER BY cont.contestant_number, c.criteria_order";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":judge_id", $judge_id);
        
        if ($round_id) {
            $stmt->bindParam(":round_id", $round_id);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getContestantScores($contestant_id, $round_id = null) {
        $query = "SELECT s.*, c.name as criteria_name, j.id as judge_id,
                         u.first_name as judge_first_name, u.last_name as judge_last_name
                  FROM " . $this->table_name . " s
                  JOIN criteria c ON s.criteria_id = c.id
                  JOIN judges j ON s.judge_id = j.id
                  JOIN users u ON j.user_id = u.id
                  WHERE s.contestant_id = :contestant_id AND s.is_finalized = 1";
        
        if ($round_id) {
            $query .= " AND s.round_id = :round_id";
        }
        
        $query .= " ORDER BY c.criteria_order, u.last_name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":contestant_id", $contestant_id);
        
        if ($round_id) {
            $stmt->bindParam(":round_id", $round_id);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function finalizeScores($judge_id, $round_id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET is_finalized = 1 
                  WHERE judge_id = :judge_id AND round_id = :round_id AND is_finalized = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":judge_id", $judge_id);
        $stmt->bindParam(":round_id", $round_id);
        
        return $stmt->execute();
    }
    
    public function getScoreStatistics($round_id = null) {
        $query = "SELECT 
                    COUNT(DISTINCT s.judge_id) as total_judges,
                    COUNT(DISTINCT s.contestant_id) as scored_contestants,
                    COUNT(DISTINCT CASE WHEN s.is_finalized = 1 THEN s.judge_id END) as finalized_judges,
                    AVG(s.score) as average_score,
                    MIN(s.score) as min_score,
                    MAX(s.score) as max_score
                  FROM " . $this->table_name . " s";
        
        if ($round_id) {
            $query .= " WHERE s.round_id = :round_id";
        }
        
        $stmt = $this->conn->prepare($query);
        
        if ($round_id) {
            $stmt->bindParam(":round_id", $round_id);
        }
        
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getRoundProgress($round_id) {
        $query = "SELECT 
                    j.id as judge_id,
                    u.first_name,
                    u.last_name,
                    COUNT(DISTINCT s.contestant_id) as scored_contestants,
                    COUNT(DISTINCT CASE WHEN s.is_finalized = 1 THEN s.contestant_id END) as finalized_contestants,
                    (SELECT COUNT(*) FROM contestants WHERE status = 'qualified') as total_contestants
                  FROM judges j
                  JOIN users u ON j.user_id = u.id
                  LEFT JOIN scores s ON j.id = s.judge_id AND s.round_id = :round_id
                  WHERE j.status = 'active'
                  GROUP BY j.id, u.first_name, u.last_name
                  ORDER BY u.last_name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":round_id", $round_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute();
    }
}
?>
