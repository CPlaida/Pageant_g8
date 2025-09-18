<?php
require_once __DIR__ . '/../config/config.php';

// Check if user is logged in and is admin
if (!is_logged_in() || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } else {
        if (isset($_POST['add_round'])) {
            // Add new round
            $name = sanitize_input($_POST['name']);
            $description = sanitize_input($_POST['description']);
            $round_order = (int)$_POST['round_order'];
            $status = sanitize_input($_POST['status']);
            
            if (empty($name) || empty($round_order)) {
                $error = 'Round name and order are required.';
            } else {
                $query = "INSERT INTO rounds (name, description, round_order, status) VALUES (:name, :description, :round_order, :status)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':round_order', $round_order);
                $stmt->bindParam(':status', $status);
                
                if ($stmt->execute()) {
                    $message = 'Round added successfully.';
                } else {
                    $error = 'Failed to add round.';
                }
            }
        } elseif (isset($_POST['update_round'])) {
            // Update round
            $round_id = (int)$_POST['round_id'];
            $name = sanitize_input($_POST['name']);
            $description = sanitize_input($_POST['description']);
            $status = sanitize_input($_POST['status']);
            
            if (empty($name)) {
                $error = 'Round name is required.';
            } else {
                $query = "UPDATE rounds SET name = :name, description = :description, status = :status WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':status', $status);
                $stmt->bindParam(':id', $round_id);
                
                if ($stmt->execute()) {
                    $message = 'Round updated successfully.';
                } else {
                    $error = 'Failed to update round.';
                }
            }
        } elseif (isset($_POST['update_round_status'])) {
            // Update round status
            $round_id = (int)$_POST['round_id'];
            $new_status = sanitize_input($_POST['new_status']);
            
            if (!in_array($new_status, ['upcoming', 'active', 'completed'])) {
                $error = 'Invalid status.';
            } else {
                $query = "UPDATE rounds SET status = :status WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':status', $new_status);
                $stmt->bindParam(':id', $round_id);
                
                if ($stmt->execute()) {
                    $message = 'Round status updated successfully.';
                } else {
                    $error = 'Failed to update round status.';
                }
            }
        } elseif (isset($_POST['delete_round'])) {
            // Delete round
            $round_id = (int)$_POST['round_id'];
            
            // Check if round has scores
            $check_query = "SELECT COUNT(*) FROM scores WHERE round_id = :round_id";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(':round_id', $round_id);
            $check_stmt->execute();
            $score_count = $check_stmt->fetchColumn();
            
            if ($score_count > 0) {
                $error = 'Cannot delete round with existing scores.';
            } else {
                // Delete criteria first
                $delete_criteria = "DELETE FROM criteria WHERE round_id = :round_id";
                $criteria_stmt = $db->prepare($delete_criteria);
                $criteria_stmt->bindParam(':round_id', $round_id);
                $criteria_stmt->execute();
                
                // Delete round
                $delete_round = "DELETE FROM rounds WHERE id = :id";
                $round_stmt = $db->prepare($delete_round);
                $round_stmt->bindParam(':id', $round_id);
                
                if ($round_stmt->execute()) {
                    $message = 'Round deleted successfully.';
                } else {
                    $error = 'Failed to delete round.';
                }
            }
        } elseif (isset($_POST['add_criteria'])) {
            // Add criteria to round
            $round_id = (int)$_POST['round_id'];
            $name = sanitize_input($_POST['name']);
            $description = sanitize_input($_POST['description']);
            $weight_percentage = (float)$_POST['weight_percentage'];
            $max_score = (int)$_POST['max_score'];
            $criteria_order = (int)$_POST['criteria_order'];
            
            if (empty($name) || $weight_percentage <= 0 || $max_score <= 0) {
                $error = 'Invalid criteria data. Please check all fields.';
            } else {
                // Check if adding this weight would exceed 100%
                $weight_check_query = "SELECT COALESCE(SUM(weight_percentage), 0) as total_weight FROM criteria WHERE round_id = :round_id";
                $weight_check_stmt = $db->prepare($weight_check_query);
                $weight_check_stmt->bindParam(':round_id', $round_id);
                $weight_check_stmt->execute();
                $current_weight = $weight_check_stmt->fetchColumn();
                
                if (($current_weight + $weight_percentage) > 100) {
                    $remaining_weight = 100 - $current_weight;
                    $error = "Cannot add criteria. Total weight would exceed 100%. Current total: {$current_weight}%. Maximum you can add: {$remaining_weight}%.";
                } else {
                $query = "INSERT INTO criteria (round_id, name, description, weight_percentage, max_score, criteria_order) VALUES (:round_id, :name, :description, :weight_percentage, :max_score, :criteria_order)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':round_id', $round_id);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':weight_percentage', $weight_percentage);
                $stmt->bindParam(':max_score', $max_score);
                $stmt->bindParam(':criteria_order', $criteria_order);
                
                if ($stmt->execute()) {
                    $message = 'Criteria added successfully.';
                } else {
                    $error = 'Failed to add criteria.';
                }
                }
            }
        } elseif (isset($_POST['delete_criteria'])) {
            // Delete criteria
            $criteria_id = (int)$_POST['criteria_id'];
            
            // Check if criteria has scores
            $check_query = "SELECT COUNT(*) FROM scores WHERE criteria_id = :criteria_id";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(':criteria_id', $criteria_id);
            $check_stmt->execute();
            $score_count = $check_stmt->fetchColumn();
            
            if ($score_count > 0) {
                $error = 'Cannot delete criteria with existing scores.';
            } else {
                $query = "DELETE FROM criteria WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $criteria_id);
                
                if ($stmt->execute()) {
                    $message = 'Criteria deleted successfully.';
                } else {
                    $error = 'Failed to delete criteria.';
                }
            }
        }
    }
}

// Get all rounds with criteria
$rounds_query = "SELECT * FROM rounds ORDER BY round_order";
$rounds_stmt = $db->prepare($rounds_query);
$rounds_stmt->execute();
$rounds = $rounds_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get criteria for each round
$rounds_with_criteria = [];
foreach ($rounds as $round) {
    $criteria_query = "SELECT * FROM criteria WHERE round_id = :round_id ORDER BY criteria_order";
    $criteria_stmt = $db->prepare($criteria_query);
    $criteria_stmt->bindParam(':round_id', $round['id']);
    $criteria_stmt->execute();
    $round['criteria'] = $criteria_stmt->fetchAll(PDO::FETCH_ASSOC);
    $rounds_with_criteria[] = $round;
}

// Get system settings
$settings_query = "SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('system_name', 'primary_color', 'secondary_color')";
$settings_stmt = $db->prepare($settings_query);
$settings_stmt->execute();
$settings = [];
while ($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$system_name = $settings['system_name'] ?? 'Pageant Management System';
$primary_color = $settings['primary_color'] ?? '#667eea';
$secondary_color = $settings['secondary_color'] ?? '#764ba2';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rounds & Criteria - <?php echo htmlspecialchars($system_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <?php include 'includes/admin_styles.php'; ?>
    <style>
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
        }
        
        .status-upcoming {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-completed {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php 
            $current_page = 'rounds';
            include 'includes/sidebar.php'; 
            ?>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-trophy me-2"></i> Rounds & Criteria Management</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRoundModal">
                        <i class="fas fa-plus me-2"></i> Add Round
                    </button>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Rounds List -->
                <?php if (empty($rounds_with_criteria)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-trophy fa-3x text-muted mb-3"></i>
                        <h5>No rounds found</h5>
                        <p class="text-muted">Create your first round to set up the competition structure.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($rounds_with_criteria as $round): ?>
                        <div class="card">
                            <div class="round-header">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h5 class="mb-0">Round <?php echo $round['round_order']; ?>: <?php echo htmlspecialchars($round['name']); ?></h5>
                                        <p class="mb-0 opacity-75"><?php echo htmlspecialchars($round['description']); ?></p>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <?php if ($round['status'] === 'upcoming'): ?>
                                            <span class="badge bg-warning text-dark">Upcoming</span>
                                        <?php elseif ($round['status'] === 'active'): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Completed</span>
                                        <?php endif; ?>
                                        
                                        <div class="btn-group ms-2">
                                            <?php if ($round['status'] === 'upcoming'): ?>
                                                <button class="btn btn-success btn-sm" onclick="updateRoundStatus(<?php echo $round['id']; ?>, 'active', 'Activate')">
                                                    <i class="fas fa-play"></i> Activate
                                                </button>
                                            <?php elseif ($round['status'] === 'active'): ?>
                                                <button class="btn btn-warning btn-sm" onclick="updateRoundStatus(<?php echo $round['id']; ?>, 'completed', 'Close')">
                                                    <i class="fas fa-stop"></i> Close Round
                                                </button>
                                            <?php endif; ?>
                                            
                                            <button class="btn btn-primary btn-sm" onclick="editRound(<?php echo $round['id']; ?>, '<?php echo htmlspecialchars($round['name']); ?>', '<?php echo htmlspecialchars($round['description']); ?>', '<?php echo $round['status']; ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-outline-danger btn-sm" onclick="deleteRound(<?php echo $round['id']; ?>, '<?php echo htmlspecialchars($round['name']); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <?php if (empty($round['criteria'])): ?>
                                    <div class="text-center py-3">
                                        <i class="fas fa-clipboard-list fa-2x text-muted mb-2"></i>
                                        <p class="text-muted mb-0">No criteria defined for this round.</p>
                                        <button class="btn btn-outline-primary btn-sm mt-2" onclick="addCriteria(<?php echo $round['id']; ?>, '<?php echo htmlspecialchars($round['name']); ?>')">
                                            <i class="fas fa-plus me-1"></i> Add Criteria
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <h6><i class="fas fa-clipboard-list me-2"></i>Scoring Criteria</h6>
                                    <div class="row">
                                        <?php foreach ($round['criteria'] as $criteria): ?>
                                            <div class="col-md-6">
                                                <div class="criteria-item">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($criteria['name']); ?></strong>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($criteria['description']); ?></small>
                                                            <br><small><strong>Weight:</strong> <?php echo $criteria['weight_percentage']; ?>% | <strong>Score Range:</strong> <?php echo $criteria['max_score']; ?></small>
                                                        </div>
                                                        <button class="btn btn-outline-danger btn-sm" onclick="deleteCriteria(<?php echo $criteria['id']; ?>, '<?php echo htmlspecialchars($criteria['name']); ?>')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <!-- Add Another Criteria Button -->
                                    <div class="text-center mt-3">
                                        <?php 
                                        // Calculate current total weight for this round
                                        $total_weight = 0;
                                        foreach ($round['criteria'] as $criteria) {
                                            $total_weight += $criteria['weight_percentage'];
                                        }
                                        ?>
                                        <?php if ($total_weight < 100): ?>
                                            <button class="btn btn-outline-primary btn-sm" onclick="addCriteria(<?php echo $round['id']; ?>, '<?php echo htmlspecialchars($round['name']); ?>')">
                                                <i class="fas fa-plus me-1"></i> Add Another Criteria
                                            </button>
                                            <small class="text-muted d-block mt-1">
                                                Current weight: <?php echo $total_weight; ?>% | Remaining: <?php echo 100 - $total_weight; ?>%
                                            </small>
                                        <?php else: ?>
                                            <button class="btn btn-outline-secondary btn-sm" disabled>
                                                <i class="fas fa-check me-1"></i> Weight Complete (100%)
                                            </button>
                                            <small class="text-success d-block mt-1">
                                                All criteria weights total 100%. No more criteria can be added.
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Add Round Modal -->
    <div class="modal fade" id="addRoundModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Round</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Round Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="round_order" class="form-label">Round Order</label>
                                <input type="number" class="form-control" id="round_order" name="round_order" min="1" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-control" id="status" name="status" required>
                                    <option value="upcoming">Upcoming</option>
                                    <option value="active">Active</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_round" class="btn btn-primary">Add Round</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Round Modal -->
    <div class="modal fade" id="editRoundModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Round</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="round_id" id="edit_round_id">
                        
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Round Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-control" id="edit_status" name="status" required>
                                <option value="upcoming">Upcoming</option>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_round" class="btn btn-primary">Update Round</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Add Criteria Modal -->
    <div class="modal fade" id="addCriteriaModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Criteria</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="round_id" id="criteria_round_id">
                        
                        <p>Adding criteria to: <strong id="criteria_round_name"></strong></p>
                        
                        <div class="mb-3">
                            <label for="criteria_name" class="form-label">Criteria Name</label>
                            <input type="text" class="form-control" id="criteria_name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="criteria_description" class="form-label">Description</label>
                            <textarea class="form-control" id="criteria_description" name="description" rows="2"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="weight_percentage" class="form-label">Weight (%)</label>
                                <input type="number" class="form-control" id="weight_percentage" name="weight_percentage" min="1" max="100" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="max_score" class="form-label">Max Score</label>
                                <input type="number" class="form-control" id="max_score" name="max_score" step="0.1" value="10" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="criteria_order" class="form-label">Criteria Order</label>
                                <input type="number" class="form-control" id="criteria_order" name="criteria_order" min="1" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_criteria" class="btn btn-primary">Add Criteria</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Round Modal -->
    <div class="modal fade" id="deleteRoundModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Round</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="round_id" id="delete_round_id">
                        
                        <p>Are you sure you want to delete: <strong id="delete_round_name"></strong>?</p>
                        <p class="text-danger">This will also delete all associated criteria. This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_round" class="btn btn-danger">Delete Round</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Criteria Modal -->
    <div class="modal fade" id="deleteCriteriaModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Criteria</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="criteria_id" id="delete_criteria_id">
                        
                        <p>Are you sure you want to delete: <strong id="delete_criteria_name"></strong>?</p>
                        <p class="text-danger">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_criteria" class="btn btn-danger">Delete Criteria</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Round Status Update Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Round Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="round_id" id="status_round_id">
                        <input type="hidden" name="new_status" id="status_new_status">
                        
                        <p id="status_confirmation_text"></p>
                        
                        <div class="alert alert-info">
                            <strong>Note:</strong>
                            <ul class="mb-0">
                                <li><strong>Activate:</strong> Judges can start scoring this round</li>
                                <li><strong>Close:</strong> Judges can no longer modify scores, results are finalized</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_round_status" class="btn btn-primary" id="status_confirm_btn">Confirm</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editRound(round) {
            document.getElementById('edit_round_id').value = round.id;
            document.getElementById('edit_name').value = round.name;
            document.getElementById('edit_description').value = round.description;
            document.getElementById('edit_status').value = round.status;
            
            new bootstrap.Modal(document.getElementById('editRoundModal')).show();
        }
        
        function addCriteria(roundId, roundName) {
            document.getElementById('criteria_round_id').value = roundId;
            document.getElementById('criteria_round_name').textContent = roundName;
            
            new bootstrap.Modal(document.getElementById('addCriteriaModal')).show();
        }
        
        function deleteRound(roundId, roundName) {
            document.getElementById('delete_round_id').value = roundId;
            document.getElementById('delete_round_name').textContent = roundName;
            
            new bootstrap.Modal(document.getElementById('deleteRoundModal')).show();
        }
        
        function deleteCriteria(criteriaId, criteriaName) {
            document.getElementById('delete_criteria_id').value = criteriaId;
            document.getElementById('delete_criteria_name').textContent = criteriaName;
            
            new bootstrap.Modal(document.getElementById('deleteCriteriaModal')).show();
        }
        
        function updateRoundStatus(roundId, newStatus, actionText) {
            document.getElementById('status_round_id').value = roundId;
            document.getElementById('status_new_status').value = newStatus;
            document.getElementById('status_confirmation_text').textContent = 
                `Are you sure you want to ${actionText.toLowerCase()} this round?`;
            document.getElementById('status_confirm_btn').textContent = actionText;
            
            if (newStatus === 'active') {
                document.getElementById('status_confirm_btn').className = 'btn btn-success';
            } else if (newStatus === 'completed') {
                document.getElementById('status_confirm_btn').className = 'btn btn-warning';
            }
            
            new bootstrap.Modal(document.getElementById('statusModal')).show();
        }
    </script>
</body>
</html>
