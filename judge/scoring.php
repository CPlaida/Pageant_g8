<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Score.php';
require_once __DIR__ . '/../models/Contestant.php';

// Check if user is logged in and is judge
if (!is_logged_in() || $_SESSION['user_role'] !== 'judge') {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get judge info
$judge_query = "SELECT j.*, u.first_name, u.last_name FROM judges j 
                JOIN users u ON j.user_id = u.id 
                WHERE j.user_id = :user_id";
$judge_stmt = $db->prepare($judge_query);
$judge_stmt->bindParam(':user_id', $_SESSION['user_id']);
$judge_stmt->execute();
$judge_info = $judge_stmt->fetch(PDO::FETCH_ASSOC);

if (!$judge_info) {
    die('Judge profile not found. Please contact administrator.');
}

// Get selected round or default to first active round
$selected_round_id = $_GET['round_id'] ?? null;

// Get available rounds for scoring
$rounds_query = "SELECT * FROM rounds WHERE status IN ('active', 'upcoming') ORDER BY round_order";
$rounds_stmt = $db->prepare($rounds_query);
$rounds_stmt->execute();
$rounds = $rounds_stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rounds)) {
    $no_rounds = true;
} else {
    $no_rounds = false;
    if (!$selected_round_id) {
        $selected_round_id = $rounds[0]['id'];
    }
}

$selected_round = null;
$criteria = [];
$contestants = [];
$existing_scores = [];

if (!$no_rounds) {
    // Get selected round details
    $round_query = "SELECT * FROM rounds WHERE id = :round_id";
    $round_stmt = $db->prepare($round_query);
    $round_stmt->bindParam(':round_id', $selected_round_id);
    $round_stmt->execute();
    $selected_round = $round_stmt->fetch(PDO::FETCH_ASSOC);

    // Get criteria for selected round
    $criteria_query = "SELECT * FROM criteria WHERE round_id = :round_id ORDER BY criteria_order";
    $criteria_stmt = $db->prepare($criteria_query);
    $criteria_stmt->bindParam(':round_id', $selected_round_id);
    $criteria_stmt->execute();
    $criteria = $criteria_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get qualified contestants
    $contestant = new Contestant($db);
    $contestants = $contestant->getAll('qualified');

    // Get existing scores for this judge and round
    $score = new Score($db);
    $existing_scores = [];
    $judge_scores = $score->getJudgeScores($judge_info['id'], $selected_round_id);
    foreach ($judge_scores as $score_record) {
        $key = $score_record['contestant_id'] . '_' . $score_record['criteria_id'];
        $existing_scores[$key] = $score_record;
    }
}

// Handle finalize action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalize_round'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        if ($score->finalizeScores($judge_info['id'], $selected_round_id)) {
            $message = 'Scores finalized successfully!';
        } else {
            $error = 'Failed to finalize scores.';
        }
    }
}

// Get system settings for pageant name
$settings_query = "SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('pageant_name', 'primary_color', 'secondary_color', 'accent_color')";
$settings_stmt = $db->prepare($settings_query);
$settings_stmt->execute();
$settings_result = $settings_stmt->fetchAll(PDO::FETCH_ASSOC);

$settings = [
    'pageant_name' => 'Pageant Management System',
    'primary_color' => '#6f42c1',
    'secondary_color' => '#6c757d',
    'accent_color' => '#ffc107'
];

foreach ($settings_result as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Judge Scoring - <?php echo htmlspecialchars($settings['pageant_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: <?php echo $settings['primary_color']; ?>;
            --secondary-color: <?php echo $settings['secondary_color']; ?>;
            --accent-color: <?php echo $settings['accent_color']; ?>;
        }
        
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1rem;
            margin: 0.25rem 0;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }
        
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 1.5rem;
        }
        
        .contestant-card {
            transition: transform 0.3s ease;
            border: 2px solid transparent;
        }
        
        .contestant-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary-color);
        }
        
        .score-input {
            width: 80px;
            text-align: center;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .score-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(111, 66, 193, 0.25);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            border-radius: 25px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .auto-save-indicator {
            display: none;
            color: #28a745;
            font-size: 0.8em;
        }
        
        .round-selector {
            background: white;
            border-radius: 15px;
            padding: 1rem;
            margin-bottom: 2rem;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar">
                    <div class="p-4">
                        <h4 class="text-white mb-4">
                            <i class="fas fa-gavel me-2"></i>
                            Judge Panel
                        </h4>
                        <div class="text-white-50 mb-4">
                            <small>Welcome, <?php echo htmlspecialchars($judge_info['first_name'] . ' ' . $judge_info['last_name']); ?></small>
                        </div>
                        <nav class="nav flex-column">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                            </a>
                            <a class="nav-link active" href="scoring.php">
                                <i class="fas fa-star me-2"></i> Scoring
                            </a>
                            <a class="nav-link" href="../auth/logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i> Logout
                            </a>
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="main-content p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="h3 mb-0">Contestant Scoring</h1>
                        <span class="badge bg-primary fs-6">Judge Panel</span>
                    </div>

                    <?php if (isset($message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($no_rounds): ?>
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-info-circle fa-3x text-muted mb-3"></i>
                                <h4>No Active Rounds</h4>
                                <p class="text-muted">There are currently no active rounds available for scoring. Please wait for the administrator to activate a round.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Round Selector -->
                        <div class="round-selector">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <label for="round_select" class="form-label mb-0">
                                        <i class="fas fa-trophy me-2"></i>
                                        <strong>Select Round:</strong>
                                    </label>
                                </div>
                                <div class="col-md-6">
                                    <select class="form-select" id="round_select" onchange="changeRound()">
                                        <?php foreach ($rounds as $round): ?>
                                            <option value="<?php echo $round['id']; ?>" <?php echo $selected_round_id == $round['id'] ? 'selected' : ''; ?>>
                                                Round <?php echo $round['round_order']; ?>: <?php echo htmlspecialchars($round['name']); ?>
                                                (<?php echo ucfirst($round['status']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <?php if ($selected_round): ?>
                            <!-- Round Information -->
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="mb-0">
                                        <i class="fas fa-trophy me-2"></i>
                                        Round <?php echo $selected_round['round_order']; ?>: <?php echo htmlspecialchars($selected_round['name']); ?>
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <p class="mb-3"><?php echo htmlspecialchars($selected_round['description']); ?></p>
                                    
                                    <?php if ($selected_round['status'] === 'completed'): ?>
                                        <div class="alert alert-info">
                                            <i class="fas fa-lock me-2"></i>
                                            This round has been completed and scores are finalized.
                                        </div>
                                    <?php elseif ($selected_round['status'] === 'upcoming'): ?>
                                        <div class="alert alert-warning">
                                            <i class="fas fa-clock me-2"></i>
                                            This round is upcoming. Scoring will be available when activated by the administrator.
                                        </div>
                                    <?php endif; ?>

                                    <!-- Scoring Criteria -->
                                    <h5 class="mb-3">Scoring Criteria:</h5>
                                    <div class="row">
                                        <?php foreach ($criteria as $criterion): ?>
                                            <div class="col-md-4 mb-3">
                                                <div class="p-3 border rounded">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($criterion['name']); ?></h6>
                                                    <p class="text-muted mb-1 small"><?php echo htmlspecialchars($criterion['description']); ?></p>
                                                    <small class="text-primary">
                                                        <strong>Max Score:</strong> <?php echo $criterion['max_score']; ?> | 
                                                        <strong>Weight:</strong> <?php echo $criterion['weight_percentage']; ?>%
                                                    </small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Contestants Scoring -->
                            <?php if ($selected_round['status'] === 'active' && !empty($contestants)): ?>
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h4 class="mb-0">
                                            <i class="fas fa-users me-2"></i>
                                            Contestant Scoring
                                        </h4>
                                        <div class="auto-save-indicator">
                                            <i class="fas fa-check-circle me-1"></i>
                                            Auto-saved
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <?php foreach ($contestants as $contestant): ?>
                                            <div class="contestant-card card mb-4">
                                                <div class="card-header bg-light">
                                                    <div class="row align-items-center">
                                                        <div class="col-md-8">
                                                            <h5 class="mb-0">
                                                                #<?php echo $contestant['contestant_number']; ?> - 
                                                                <?php echo htmlspecialchars($contestant['first_name'] . ' ' . $contestant['last_name']); ?>
                                                            </h5>
                                                        </div>
                                                        <div class="col-md-4 text-end">
                                                            <?php if (!empty($contestant['photo'])): ?>
                                                                <img src="../uploads/profiles/<?php echo htmlspecialchars($contestant['photo']); ?>" 
                                                                     alt="Contestant Photo" class="rounded-circle" width="50" height="50">
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row">
                                                        <?php foreach ($criteria as $criterion): ?>
                                                            <?php 
                                                            $score_key = $contestant['id'] . '_' . $criterion['id'];
                                                            $current_score = isset($existing_scores[$score_key]) ? $existing_scores[$score_key]['score'] : '';
                                                            $is_finalized = isset($existing_scores[$score_key]) ? $existing_scores[$score_key]['is_finalized'] : false;
                                                            ?>
                                                            <div class="col-md-4 mb-3">
                                                                <label class="form-label small">
                                                                    <strong><?php echo htmlspecialchars($criterion['name']); ?></strong>
                                                                    <br><span class="text-muted">Max: <?php echo $criterion['max_score']; ?></span>
                                                                </label>
                                                                <input type="number" 
                                                                       class="form-control score-input" 
                                                                       min="0" 
                                                                       max="<?php echo $criterion['max_score']; ?>" 
                                                                       step="0.1"
                                                                       value="<?php echo $current_score; ?>"
                                                                       data-contestant-id="<?php echo $contestant['id']; ?>"
                                                                       data-criteria-id="<?php echo $criterion['id']; ?>"
                                                                       data-round-id="<?php echo $selected_round_id; ?>"
                                                                       onchange="autoSaveScore(this)"
                                                                       <?php echo $is_finalized ? 'disabled' : ''; ?>>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>

                                        <!-- Finalize Button -->
                                        <div class="text-center mt-4">
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                <button type="submit" name="finalize_round" class="btn btn-success btn-lg" 
                                                        onclick="return confirm('Are you sure you want to finalize your scores for this round? You will not be able to change them after this.')">
                                                    <i class="fas fa-lock me-2"></i>
                                                    Finalize Round Scores
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php elseif (empty($contestants)): ?>
                                <div class="card">
                                    <div class="card-body text-center py-5">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <h4>No Qualified Contestants</h4>
                                        <p class="text-muted">There are no qualified contestants for this round.</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeRound() {
            const roundSelect = document.getElementById('round_select');
            const selectedRoundId = roundSelect.value;
            window.location.href = `scoring.php?round_id=${selectedRoundId}`;
        }

        function autoSaveScore(input) {
            const contestantId = input.dataset.contestantId;
            const criteriaId = input.dataset.criteriaId;
            const roundId = input.dataset.roundId;
            const score = input.value;

            // Show saving indicator
            const indicator = document.querySelector('.auto-save-indicator');
            indicator.style.display = 'block';
            indicator.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';

            fetch('api/auto_save.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    contestant_id: contestantId,
                    criteria_id: criteriaId,
                    round_id: roundId,
                    score: score,
                    type: 'score'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    indicator.innerHTML = '<i class="fas fa-check-circle me-1"></i>Auto-saved';
                    indicator.style.color = '#28a745';
                    input.style.borderColor = '#28a745';
                    
                    setTimeout(() => {
                        indicator.style.display = 'none';
                        input.style.borderColor = '#e9ecef';
                    }, 2000);
                } else {
                    indicator.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i>Save failed';
                    indicator.style.color = '#dc3545';
                    input.style.borderColor = '#dc3545';
                    
                    setTimeout(() => {
                        indicator.style.display = 'none';
                        input.style.borderColor = '#e9ecef';
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                indicator.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i>Network error';
                indicator.style.color = '#dc3545';
                
                setTimeout(() => {
                    indicator.style.display = 'none';
                }, 3000);
            });
        }
    </script>
</body>
</html>
