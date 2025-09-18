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

// Get active rounds
$rounds_query = "SELECT * FROM rounds WHERE status = 'active' ORDER BY round_order";
$rounds_stmt = $db->prepare($rounds_query);
$rounds_stmt->execute();
$rounds = $rounds_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected round (default to first active round)
$selected_round_id = isset($_GET['round_id']) ? (int)$_GET['round_id'] : ($rounds[0]['id'] ?? 0);

// Get qualified contestants
$contestants = $contestant->getAll('qualified');

// Get scoring criteria for selected round
$criteria_query = "SELECT * FROM criteria WHERE round_id = :round_id ORDER BY weight_percentage DESC";
$criteria_stmt = $db->prepare($criteria_query);
$criteria_stmt->bindParam(':round_id', $selected_round_id);
$criteria_stmt->execute();
$criteria = $criteria_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get existing scores for this judge and round
$existing_scores = [];
if ($selected_round_id > 0) {
    foreach ($contestants as $cont) {
        foreach ($criteria as $crit) {
            $existing_scores[$cont['id']][$crit['id']] = $score->getScore($judge_id, $cont['id'], $crit['id'], $selected_round_id);
        }
    }
}

// Get round details
$round_details = null;
if ($selected_round_id > 0) {
    $round_query = "SELECT * FROM rounds WHERE id = :round_id";
    $round_stmt = $db->prepare($round_query);
    $round_stmt->bindParam(':round_id', $selected_round_id);
    $round_stmt->execute();
    $round_details = $round_stmt->fetch(PDO::FETCH_ASSOC);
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

// Get judge statistics
$stats_query = "SELECT 
    COUNT(DISTINCT s.contestant_id) as contestants_scored,
    COUNT(s.id) as total_scores,
    AVG(s.score) as average_score
    FROM scores s 
    WHERE s.judge_id = :judge_id";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(':judge_id', $judge_id);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Judge Dashboard - <?php echo htmlspecialchars($system_name); ?></title>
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
        
        .stats-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .contestant-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
            margin-bottom: 20px;
        }
        
        .contestant-card:hover {
            transform: translateY(-2px);
        }
        
        .contestant-photo {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
        }
        
        .score-input {
            width: 80px;
            text-align: center;
            border-radius: 10px;
            border: 2px solid #e9ecef;
            transition: all 0.3s;
        }
        
        .score-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .criteria-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 15px;
        }
        
        .round-selector {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 10px;
        }
        
        .auto-save-indicator {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            display: none;
        }
    </style>
</head>
<body>
    <!-- Auto-save indicator -->
    <div id="autoSaveIndicator" class="auto-save-indicator">
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>Score saved automatically
        </div>
    </div>
    
    <!-- Header -->
    <div class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-gavel me-2"></i><?php echo htmlspecialchars($system_name); ?></h2>
                    <p class="mb-0">Judge Dashboard - Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="../auth/logout.php" class="btn btn-outline-light">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container mt-4">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <i class="fas fa-users fa-2x mb-2"></i>
                    <h4><?php echo count($contestants); ?></h4>
                    <p class="mb-0">Number of Contestants</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <i class="fas fa-trophy fa-2x mb-2"></i>
                    <h4><?php echo count($criteria); ?></h4>
                    <p class="mb-0">Categories Assigned</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <i class="fas fa-star fa-2x mb-2"></i>
                    <h4><?php echo $stats['total_scores'] ?? 0; ?></h4>
                    <p class="mb-0">Scores Submitted</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <i class="fas fa-clock fa-2x mb-2"></i>
                    <?php 
                    $total_possible = count($contestants) * count($criteria);
                    $pending_scores = $total_possible - ($stats['total_scores'] ?? 0);
                    ?>
                    <h4><?php echo $pending_scores; ?></h4>
                    <p class="mb-0">Scores Pending</p>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center">
                        <h5 class="card-title"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                        <div class="btn-group" role="group">
                            <a href="#scoring-section" class="btn btn-primary btn-lg" onclick="scrollToScoring()">
                                <i class="fas fa-gavel me-2"></i>Start Scoring
                            </a>
                            <a href="contestants.php" class="btn btn-info btn-lg">
                                <i class="fas fa-users me-2"></i>View Contestants
                            </a>
                            <a href="submission.php" class="btn btn-success btn-lg">
                                <i class="fas fa-clipboard-check me-2"></i>Submit Final Score
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Round Selector -->
        <div class="round-selector">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5><i class="fas fa-trophy me-2"></i>Select Round</h5>
                    <select class="form-select" onchange="changeRound(this.value)">
                        <option value="">Select a round...</option>
                        <?php foreach ($rounds as $round): ?>
                            <option value="<?php echo $round['id']; ?>" <?php echo $selected_round_id == $round['id'] ? 'selected' : ''; ?>>
                                Round <?php echo $round['round_order']; ?>: <?php echo htmlspecialchars($round['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <?php if ($round_details): ?>
                        <h6>Current Round: <?php echo htmlspecialchars($round_details['name']); ?></h6>
                        <p class="text-muted mb-0"><?php echo htmlspecialchars($round_details['description']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <?php if ($selected_round_id > 0 && !empty($criteria)): ?>
            <!-- Scoring Interface -->
            <div class="row">
                <div class="col-12">
                    <div class="criteria-header text-center">
                        <h5><i class="fas fa-clipboard-list me-2"></i>Scoring Criteria</h5>
                        <div class="row">
                            <?php foreach ($criteria as $crit): ?>
                                <div class="col">
                                    <strong><?php echo htmlspecialchars($crit['name']); ?></strong>
                                    <br><small>(Weight: <?php echo $crit['weight_percentage']; ?>%)</small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Contestants Scoring -->
            <div id="scoring-section">
            <?php if (!empty($contestants)): ?>
                <?php foreach ($contestants as $cont): ?>
                    <div class="contestant-card">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-2 text-center">
                                    <?php if ($cont['profile_photo']): ?>
                                        <img src="../uploads/profiles/<?php echo htmlspecialchars($cont['profile_photo']); ?>" 
                                             alt="Contestant Photo" class="contestant-photo">
                                    <?php else: ?>
                                        <div class="contestant-photo bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-user fa-2x text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    <h6 class="mt-2 mb-0">#<?php echo $cont['contestant_number']; ?></h6>
                                </div>
                                
                                <div class="col-md-3">
                                    <h5><?php echo htmlspecialchars($cont['first_name'] . ' ' . $cont['last_name']); ?></h5>
                                    <p class="text-muted mb-0">Age: <?php echo $cont['age']; ?></p>
                                    <p class="text-muted mb-0"><?php echo htmlspecialchars($cont['hometown'] ?? ''); ?></p>
                                </div>
                                
                                <div class="col-md-7">
                                    <div class="row">
                                        <?php foreach ($criteria as $crit): ?>
                                            <div class="col text-center">
                                                <label class="form-label"><strong><?php echo htmlspecialchars($crit['name']); ?></strong></label>
                                                <input type="number" 
                                                       class="form-control score-input mx-auto" 
                                                       min="<?php echo $crit['min_score'] ?? 0; ?>" 
                                                       max="<?php echo $crit['max_score'] ?? 10; ?>" 
                                                       step="0.1"
                                                       value="<?php echo $existing_scores[$cont['id']][$crit['id']]['score'] ?? ''; ?>"
                                                       data-contestant-id="<?php echo $cont['id']; ?>"
                                                       data-criteria-id="<?php echo $crit['id']; ?>"
                                                       data-round-id="<?php echo $selected_round_id; ?>"
                                                       onchange="autoSaveScore(this)"
                                                       placeholder="0-<?php echo $crit['max_score'] ?? 10; ?>">
                                                <small class="text-muted"><?php echo $crit['min_score'] ?? 0; ?>-<?php echo $crit['max_score'] ?? 10; ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <!-- Comments section -->
                                    <div class="mt-3">
                                        <textarea class="form-control" 
                                                  rows="2" 
                                                  placeholder="Optional comments for this contestant..."
                                                  data-contestant-id="<?php echo $cont['id']; ?>"
                                                  data-round-id="<?php echo $selected_round_id; ?>"
                                                  onchange="autoSaveComment(this)"><?php 
                                            // Get existing comment
                                            $comment_query = "SELECT comments FROM scores WHERE judge_id = :judge_id AND contestant_id = :contestant_id AND round_id = :round_id LIMIT 1";
                                            $comment_stmt = $db->prepare($comment_query);
                                            $comment_stmt->bindParam(':judge_id', $judge_id);
                                            $comment_stmt->bindParam(':contestant_id', $cont['id']);
                                            $comment_stmt->bindParam(':round_id', $selected_round_id);
                                            $comment_stmt->execute();
                                            $comment_result = $comment_stmt->fetch(PDO::FETCH_ASSOC);
                                            echo htmlspecialchars($comment_result['comments'] ?? '');
                                        ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5>No qualified contestants found</h5>
                    <p class="text-muted">Please contact the administrator to add contestants.</p>
                </div>
            <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-trophy fa-3x text-muted mb-3"></i>
                <h5>No active rounds available</h5>
                <p class="text-muted">Please select a round to start scoring, or contact the administrator.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeRound(roundId) {
            if (roundId) {
                window.location.href = '?round_id=' + roundId;
            }
        }
        
        function autoSaveScore(input) {
            const score = parseFloat(input.value);
            const minScore = parseFloat(input.min);
            const maxScore = parseFloat(input.max);
            
            // Validate score range
            if (score < minScore || score > maxScore) {
                alert(`Score must be between ${minScore} and ${maxScore}`);
                input.focus();
                return;
            }
            
            // Save score via AJAX
            fetch('api/auto_save.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    contestant_id: input.dataset.contestantId,
                    criteria_id: input.dataset.criteriaId,
                    round_id: input.dataset.roundId,
                    score: input.value,
                    type: 'score'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAutoSaveIndicator();
                    input.style.borderColor = '#28a745';
                    setTimeout(() => {
                        input.style.borderColor = '#e9ecef';
                    }, 2000);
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
        
        function autoSaveComment(textarea) {
            // Save comment via AJAX
            fetch('api/auto_save.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    contestant_id: textarea.dataset.contestantId,
                    round_id: textarea.dataset.roundId,
                    comments: textarea.value,
                    type: 'comment'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAutoSaveIndicator();
                    textarea.style.borderColor = '#28a745';
                    setTimeout(() => {
                        textarea.style.borderColor = '#e9ecef';
                    }, 2000);
                } else {
                    alert('Error saving comment: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error saving comment. Please try again.');
            });
        }
        
        function showAutoSaveIndicator() {
            const indicator = document.getElementById('autoSaveIndicator');
            indicator.style.display = 'block';
            setTimeout(() => {
                indicator.style.display = 'none';
            }, 3000);
        }
        
        function scrollToScoring() {
            document.getElementById('scoring-section').scrollIntoView({ 
                behavior: 'smooth' 
            });
        }
    </script>
</body>
</html>
