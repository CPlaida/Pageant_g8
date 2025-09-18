<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Contestant.php';
require_once __DIR__ . '/../models/Score.php';

// Check if user is logged in and is judge
if (!is_logged_in() || $_SESSION['user_role'] !== 'judge') {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$contestant = new Contestant($db);
$score = new Score($db);

// Get judge ID
$judge_id = $_SESSION['user_id'];

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        if (isset($_POST['finalize_scores'])) {
            // Finalize all scores for this judge in the selected round
            $round_id = (int)$_POST['round_id'];
            
            // Check if all contestants have been scored
            $contestants = $contestant->getAll('qualified');
            $criteria_query = "SELECT * FROM criteria WHERE round_id = :round_id";
            $criteria_stmt = $db->prepare($criteria_query);
            $criteria_stmt->bindParam(':round_id', $round_id);
            $criteria_stmt->execute();
            $criteria = $criteria_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $incomplete_scores = [];
            foreach ($contestants as $cont) {
                foreach ($criteria as $crit) {
                    $existing_score = $score->getScore($judge_id, $cont['id'], $crit['id'], $round_id);
                    if (!$existing_score || $existing_score['score'] === null) {
                        $incomplete_scores[] = $cont['first_name'] . ' ' . $cont['last_name'] . ' - ' . $crit['name'];
                    }
                }
            }
            
            if (!empty($incomplete_scores)) {
                $error_message = 'Please complete all scores before finalizing. Missing scores: ' . implode(', ', array_slice($incomplete_scores, 0, 3)) . (count($incomplete_scores) > 3 ? ' and ' . (count($incomplete_scores) - 3) . ' more...' : '');
            } else {
                // Finalize all scores
                $finalize_query = "UPDATE scores SET is_finalized = TRUE WHERE judge_id = :judge_id AND round_id = :round_id";
                $finalize_stmt = $db->prepare($finalize_query);
                $finalize_stmt->bindParam(':judge_id', $judge_id);
                $finalize_stmt->bindParam(':round_id', $round_id);
                
                if ($finalize_stmt->execute()) {
                    $success_message = 'All scores have been finalized successfully! You can no longer modify your scores for this round.';
                } else {
                    $error_message = 'Failed to finalize scores. Please try again.';
                }
            }
        }
        
        if (isset($_POST['update_score'])) {
            // Update individual score
            $score_id = (int)$_POST['score_id'];
            $new_score = (float)$_POST['new_score'];
            $comments = sanitize_input($_POST['comments'] ?? '');
            
            $update_query = "UPDATE scores SET score = :score, comments = :comments WHERE id = :id AND judge_id = :judge_id AND is_finalized = FALSE";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(':score', $new_score);
            $update_stmt->bindParam(':comments', $comments);
            $update_stmt->bindParam(':id', $score_id);
            $update_stmt->bindParam(':judge_id', $judge_id);
            
            if ($update_stmt->execute()) {
                $success_message = 'Score updated successfully!';
            } else {
                $error_message = 'Failed to update score.';
            }
        }
    } else {
        $error_message = 'Invalid security token.';
    }
}

// Get active rounds
$rounds_query = "SELECT * FROM rounds WHERE status IN ('active', 'completed') ORDER BY round_order";
$rounds_stmt = $db->prepare($rounds_query);
$rounds_stmt->execute();
$rounds = $rounds_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected round (default to first active round)
$selected_round_id = isset($_GET['round_id']) ? (int)$_GET['round_id'] : ($rounds[0]['id'] ?? 0);

// Get round details
$round_details = null;
$round_finalized = false;
if ($selected_round_id > 0) {
    $round_query = "SELECT * FROM rounds WHERE id = :round_id";
    $round_stmt = $db->prepare($round_query);
    $round_stmt->bindParam(':round_id', $selected_round_id);
    $round_stmt->execute();
    $round_details = $round_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if this judge has finalized scores for this round
    $finalized_query = "SELECT COUNT(*) FROM scores WHERE judge_id = :judge_id AND round_id = :round_id AND is_finalized = TRUE";
    $finalized_stmt = $db->prepare($finalized_query);
    $finalized_stmt->bindParam(':judge_id', $judge_id);
    $finalized_stmt->bindParam(':round_id', $selected_round_id);
    $finalized_stmt->execute();
    $round_finalized = $finalized_stmt->fetchColumn() > 0;
}

// Get all scores for this judge and round
$judge_scores = [];
$completion_stats = ['total' => 0, 'completed' => 0, 'percentage' => 0];

if ($selected_round_id > 0) {
    // Get contestants and criteria
    $contestants = $contestant->getAll('qualified');
    $criteria_query = "SELECT * FROM criteria WHERE round_id = :round_id ORDER BY criteria_order";
    $criteria_stmt = $db->prepare($criteria_query);
    $criteria_stmt->bindParam(':round_id', $selected_round_id);
    $criteria_stmt->execute();
    $criteria = $criteria_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all scores for this judge and round
    foreach ($contestants as $cont) {
        $contestant_scores = [];
        $contestant_total = 0;
        $contestant_completed = 0;
        
        foreach ($criteria as $crit) {
            $existing_score = $score->getScore($judge_id, $cont['id'], $crit['id'], $selected_round_id);
            $contestant_scores[] = [
                'criteria' => $crit,
                'score_data' => $existing_score,
                'contestant_id' => $cont['id']
            ];
            
            $completion_stats['total']++;
            if ($existing_score && $existing_score['score'] !== null) {
                $completion_stats['completed']++;
                $contestant_completed++;
                $contestant_total += $existing_score['score'] * ($crit['weight_percentage'] / 100);
            }
        }
        
        $judge_scores[] = [
            'contestant' => $cont,
            'scores' => $contestant_scores,
            'total_score' => $contestant_total,
            'completed_count' => $contestant_completed,
            'total_count' => count($criteria)
        ];
    }
    
    $completion_stats['percentage'] = $completion_stats['total'] > 0 ? 
        ($completion_stats['completed'] / $completion_stats['total']) * 100 : 0;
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

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Score Submission - <?php echo htmlspecialchars($system_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: <?php echo $primary_color; ?>;
            --secondary-color: <?php echo $secondary_color; ?>;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 20px 0;
        }
        
        .score-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            transition: transform 0.3s;
        }
        
        .score-card:hover {
            transform: translateY(-2px);
        }
        
        .contestant-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 15px 20px;
        }
        
        .contestant-photo {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid white;
        }
        
        .score-input {
            width: 80px;
            text-align: center;
            border-radius: 8px;
            border: 2px solid #e9ecef;
        }
        
        .score-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .score-input:disabled {
            background-color: #f8f9fa;
            border-color: #dee2e6;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 10px;
        }
        
        .progress-card {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .completion-badge {
            font-size: 0.8em;
            padding: 4px 8px;
            border-radius: 12px;
        }
        
        .finalized-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(40, 167, 69, 0.1);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .finalized-badge {
            background: #28a745;
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-clipboard-check me-2"></i>Score Review & Submission</h2>
                    <p class="mb-0">Review and finalize your scores</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="dashboard.php" class="btn btn-outline-light me-2">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                    <a href="../auth/logout.php" class="btn btn-outline-light">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container mt-4">
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Round Selector and Progress -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5><i class="fas fa-trophy me-2"></i>Select Round</h5>
                        <select class="form-select" onchange="changeRound(this.value)">
                            <option value="">Select a round...</option>
                            <?php foreach ($rounds as $round): ?>
                                <option value="<?php echo $round['id']; ?>" <?php echo $selected_round_id == $round['id'] ? 'selected' : ''; ?>>
                                    Round <?php echo $round['round_order']; ?>: <?php echo htmlspecialchars($round['name']); ?>
                                    (<?php echo ucfirst($round['status']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <?php if ($round_details): ?>
                            <div class="mt-3">
                                <h6><?php echo htmlspecialchars($round_details['name']); ?></h6>
                                <p class="text-muted mb-0"><?php echo htmlspecialchars($round_details['description']); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="progress-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Completion Progress</h5>
                        <span class="badge bg-light text-dark">
                            <?php echo $completion_stats['completed']; ?>/<?php echo $completion_stats['total']; ?>
                        </span>
                    </div>
                    <div class="progress bg-light mb-2" style="height: 10px;">
                        <div class="progress-bar bg-white" style="width: <?php echo $completion_stats['percentage']; ?>%"></div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <small><?php echo number_format($completion_stats['percentage'], 1); ?>% Complete</small>
                        <?php if ($round_finalized): ?>
                            <small><i class="fas fa-lock me-1"></i>Finalized</small>
                        <?php elseif ($completion_stats['percentage'] == 100): ?>
                            <small><i class="fas fa-check me-1"></i>Ready to Submit</small>
                        <?php else: ?>
                            <small><i class="fas fa-clock me-1"></i>In Progress</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if ($selected_round_id > 0 && !empty($judge_scores)): ?>
            <!-- Finalize Button -->
            <?php if (!$round_finalized && $completion_stats['percentage'] == 100): ?>
                <div class="text-center mb-4">
                    <button class="btn btn-success btn-lg" onclick="finalizeScores(<?php echo $selected_round_id; ?>)">
                        <i class="fas fa-lock me-2"></i>Finalize All Scores
                    </button>
                    <p class="text-muted mt-2">
                        <small><i class="fas fa-info-circle me-1"></i>Once finalized, you cannot modify your scores</small>
                    </p>
                </div>
            <?php endif; ?>
            
            <!-- Score Cards -->
            <?php foreach ($judge_scores as $contestant_data): ?>
                <div class="score-card position-relative">
                    <?php if ($round_finalized): ?>
                        <div class="finalized-overlay">
                            <div class="finalized-badge">
                                <i class="fas fa-lock me-2"></i>Scores Finalized
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="contestant-header">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                <?php if ($contestant_data['contestant']['profile_photo']): ?>
                                    <img src="../uploads/profiles/<?php echo htmlspecialchars($contestant_data['contestant']['profile_photo']); ?>" 
                                         alt="Contestant Photo" class="contestant-photo">
                                <?php else: ?>
                                    <div class="contestant-photo bg-light d-flex align-items-center justify-content-center">
                                        <i class="fas fa-user text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="mt-2">
                                    <strong>#<?php echo $contestant_data['contestant']['contestant_number']; ?></strong>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h5 class="mb-0">
                                    <?php echo htmlspecialchars($contestant_data['contestant']['first_name'] . ' ' . $contestant_data['contestant']['last_name']); ?>
                                </h5>
                                <p class="mb-0 opacity-75">
                                    <?php echo htmlspecialchars($contestant_data['contestant']['hometown'] ?? 'N/A'); ?>
                                </p>
                            </div>
                            
                            <div class="col-md-4 text-end">
                                <div class="mb-2">
                                    <span class="completion-badge bg-<?php echo $contestant_data['completed_count'] == $contestant_data['total_count'] ? 'success' : 'warning'; ?>">
                                        <?php echo $contestant_data['completed_count']; ?>/<?php echo $contestant_data['total_count']; ?> Complete
                                    </span>
                                </div>
                                <?php if ($contestant_data['completed_count'] == $contestant_data['total_count']): ?>
                                    <div class="h5 mb-0">
                                        Total: <strong><?php echo number_format($contestant_data['total_score'], 2); ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($contestant_data['scores'] as $score_data): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="border rounded p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong><?php echo htmlspecialchars($score_data['criteria']['name']); ?></strong>
                                            <small class="text-muted">Weight: <?php echo $score_data['criteria']['weight_percentage']; ?>%</small>
                                        </div>
                                        
                                        <div class="row align-items-center">
                                            <div class="col-4">
                                                <input type="number" 
                                                       class="form-control score-input" 
                                                       min="0" 
                                                       max="<?php echo $score_data['criteria']['max_score']; ?>" 
                                                       step="0.1"
                                                       value="<?php echo $score_data['score_data']['score'] ?? ''; ?>"
                                                       data-score-id="<?php echo $score_data['score_data']['id'] ?? ''; ?>"
                                                       data-contestant-id="<?php echo $score_data['contestant_id']; ?>"
                                                       data-criteria-id="<?php echo $score_data['criteria']['id']; ?>"
                                                       placeholder="0-<?php echo $score_data['criteria']['max_score']; ?>"
                                                       <?php echo $round_finalized ? 'disabled' : ''; ?>
                                                       onchange="updateScore(this)">
                                            </div>
                                            <div class="col-8">
                                                <textarea class="form-control" 
                                                          rows="2" 
                                                          placeholder="Comments (optional)"
                                                          data-score-id="<?php echo $score_data['score_data']['id'] ?? ''; ?>"
                                                          <?php echo $round_finalized ? 'disabled' : ''; ?>
                                                          onchange="updateScore(this.previousElementSibling)"><?php echo htmlspecialchars($score_data['score_data']['comments'] ?? ''); ?></textarea>
                                            </div>
                                        </div>
                                        
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($score_data['criteria']['description'] ?? ''); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                <h5>No scores to review</h5>
                <p class="text-muted">Select a round to review your scores, or start scoring from the dashboard.</p>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-gavel me-2"></i>Go to Scoring
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Finalize Confirmation Modal -->
    <div class="modal fade" id="finalizeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Finalize Scores</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Important:</strong> Once you finalize your scores, you will not be able to modify them anymore.
                    </div>
                    <p>Are you sure you want to finalize all your scores for this round?</p>
                    <ul class="text-muted">
                        <li>All scores have been completed</li>
                        <li>Scores will be locked and cannot be changed</li>
                        <li>Your scores will be included in the final results</li>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="round_id" id="finalizeRoundId">
                        <button type="submit" name="finalize_scores" class="btn btn-success">
                            <i class="fas fa-lock me-2"></i>Finalize Scores
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeRound(roundId) {
            if (roundId) {
                window.location.href = '?round_id=' + roundId;
            }
        }
        
        function updateScore(input) {
            if (input.disabled) return;
            
            const scoreId = input.dataset.scoreId;
            const contestantId = input.dataset.contestantId;
            const criteriaId = input.dataset.criteriaId;
            const score = parseFloat(input.value);
            const comments = input.nextElementSibling.value;
            
            if (!scoreId && (!score || score === 0)) return;
            
            // Create or update score via AJAX
            const formData = new FormData();
            formData.append('csrf_token', '<?php echo $csrf_token; ?>');
            formData.append('contestant_id', contestantId);
            formData.append('criteria_id', criteriaId);
            formData.append('round_id', <?php echo $selected_round_id; ?>);
            formData.append('score', score);
            formData.append('comments', comments);
            formData.append('type', 'score');
            
            fetch('api/auto_save.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    input.style.borderColor = '#28a745';
                    setTimeout(() => {
                        input.style.borderColor = '#e9ecef';
                    }, 2000);
                    
                    // Update score ID for future updates
                    if (data.score_id) {
                        input.dataset.scoreId = data.score_id;
                        input.nextElementSibling.dataset.scoreId = data.score_id;
                    }
                } else {
                    alert('Error saving score: ' + data.message);
                    input.style.borderColor = '#dc3545';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error saving score. Please try again.');
            });
        }
        
        function finalizeScores(roundId) {
            document.getElementById('finalizeRoundId').value = roundId;
            new bootstrap.Modal(document.getElementById('finalizeModal')).show();
        }
    </script>
</body>
</html>
