<?php
require_once __DIR__ . '/../config/database.php';

class Contestant {
    private $conn;
    private $table_name = "contestants";
    
    public $id;
    public $user_id;
    public $contestant_number;
    public $age;
    public $height;
    public $weight;
    public $hometown;
    public $occupation;
    public $education;
    public $hobbies;
    public $bio;
    public $profile_photo;
    public $id_document;
    public $waiver_document;
    public $other_documents;
    public $status;
    public $created_at;
    public $updated_at;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (user_id, contestant_number, age, height, weight, hometown, occupation, 
                   education, hobbies, bio, profile_photo, id_document, waiver_document, 
                   other_documents, status) 
                  VALUES (:user_id, :contestant_number, :age, :height, :weight, :hometown, 
                          :occupation, :education, :hobbies, :bio, :profile_photo, 
                          :id_document, :waiver_document, :other_documents, :status)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":contestant_number", $this->contestant_number);
        $stmt->bindParam(":age", $this->age);
        $stmt->bindParam(":height", $this->height);
        $stmt->bindParam(":weight", $this->weight);
        $stmt->bindParam(":hometown", $this->hometown);
        $stmt->bindParam(":occupation", $this->occupation);
        $stmt->bindParam(":education", $this->education);
        $stmt->bindParam(":hobbies", $this->hobbies);
        $stmt->bindParam(":bio", $this->bio);
        $stmt->bindParam(":profile_photo", $this->profile_photo);
        $stmt->bindParam(":id_document", $this->id_document);
        $stmt->bindParam(":waiver_document", $this->waiver_document);
        $stmt->bindParam(":other_documents", $this->other_documents);
        $stmt->bindParam(":status", $this->status);
        
        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        
        return false;
    }
    
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET age = :age, height = :height, weight = :weight, hometown = :hometown,
                      occupation = :occupation, education = :education, hobbies = :hobbies,
                      bio = :bio, profile_photo = :profile_photo, id_document = :id_document,
                      waiver_document = :waiver_document, other_documents = :other_documents,
                      status = :status
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":age", $this->age);
        $stmt->bindParam(":height", $this->height);
        $stmt->bindParam(":weight", $this->weight);
        $stmt->bindParam(":hometown", $this->hometown);
        $stmt->bindParam(":occupation", $this->occupation);
        $stmt->bindParam(":education", $this->education);
        $stmt->bindParam(":hobbies", $this->hobbies);
        $stmt->bindParam(":bio", $this->bio);
        $stmt->bindParam(":profile_photo", $this->profile_photo);
        $stmt->bindParam(":id_document", $this->id_document);
        $stmt->bindParam(":waiver_document", $this->waiver_document);
        $stmt->bindParam(":other_documents", $this->other_documents);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":id", $this->id);
        
        return $stmt->execute();
    }
    
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute();
    }
    
    public function getById($id) {
        $query = "SELECT c.*, u.first_name, u.last_name, u.email, u.phone 
                  FROM " . $this->table_name . " c
                  JOIN users u ON c.user_id = u.id 
                  WHERE c.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->populateFromRow($row);
            return $row;
        }
        
        return false;
    }
    
    public function getByUserId($user_id) {
        $query = "SELECT c.*, u.first_name, u.last_name, u.email, u.phone 
                  FROM " . $this->table_name . " c
                  JOIN users u ON c.user_id = u.id 
                  WHERE c.user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->populateFromRow($row);
            return $row;
        }
        
        return false;
    }
    
    public function getAll($status = null) {
        $query = "SELECT c.*, u.first_name, u.last_name, u.email, u.phone 
                  FROM " . $this->table_name . " c
                  JOIN users u ON c.user_id = u.id";
        
        if ($status) {
            $query .= " WHERE c.status = :status";
        }
        
        $query .= " ORDER BY c.contestant_number";
        
        $stmt = $this->conn->prepare($query);
        
        if ($status) {
            $stmt->bindParam(":status", $status);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getLeaderboard() {
        $query = "SELECT c.*, u.first_name, u.last_name,
                         AVG(s.score) as avg_score,
                         SUM(s.score * cr.weight_percentage / 100) as total_score,
                         COUNT(DISTINCT s.judge_id) as judge_count
                  FROM " . $this->table_name . " c
                  JOIN users u ON c.user_id = u.id
                  LEFT JOIN scores s ON c.id = s.contestant_id AND s.is_finalized = 1
                  LEFT JOIN criteria cr ON s.criteria_id = cr.id
                  WHERE c.status = 'qualified'
                  GROUP BY c.id
                  HAVING total_score > 0
                  ORDER BY total_score DESC, avg_score DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getPublicVotes($contestant_id) {
        $query = "SELECT COUNT(*) as vote_count FROM public_votes WHERE contestant_id = :contestant_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":contestant_id", $contestant_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['vote_count'] ?? 0;
    }
    
    public function generateContestantNumber() {
        $query = "SELECT MAX(CAST(SUBSTRING(contestant_number, 2) AS UNSIGNED)) as max_num 
                  FROM " . $this->table_name . " 
                  WHERE contestant_number REGEXP '^[0-9]+$'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $next_num = ($result['max_num'] ?? 0) + 1;
        return str_pad($next_num, 2, '0', STR_PAD_LEFT);
    }
    
    public function contestantNumberExists($number, $exclude_id = null) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE contestant_number = :number";
        if ($exclude_id) {
            $query .= " AND id != :exclude_id";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":number", $number);
        if ($exclude_id) {
            $stmt->bindParam(":exclude_id", $exclude_id);
        }
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    private function populateFromRow($row) {
        $this->id = $row['id'];
        $this->user_id = $row['user_id'];
        $this->contestant_number = $row['contestant_number'];
        $this->age = $row['age'];
        $this->height = $row['height'];
        $this->weight = $row['weight'];
        $this->hometown = $row['hometown'];
        $this->occupation = $row['occupation'];
        $this->education = $row['education'];
        $this->hobbies = $row['hobbies'];
        $this->bio = $row['bio'];
        $this->profile_photo = $row['profile_photo'];
        $this->id_document = $row['id_document'];
        $this->waiver_document = $row['waiver_document'];
        $this->other_documents = $row['other_documents'];
        $this->status = $row['status'];
        $this->created_at = $row['created_at'];
        $this->updated_at = $row['updated_at'];
    }
}
?>
