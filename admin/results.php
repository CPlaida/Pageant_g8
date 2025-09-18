<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Contestant.php';
require_once __DIR__ . '/../models/Score.php';

// Check if user is logged in and is admin
if (!is_logged_in() || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$contestant = new Contestant($db);
$score = new Score($db);

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        if (isset($_POST['finalize_round'])) {
            // Finalize all scores for a round
            $round_id = (int)$_POST['round_id'];
            
            $finalize_query = "UPDATE scores SET is_finalized = TRUE WHERE round_id = :round_id";
            $finalize_stmt = $db->prepare($finalize_query);
            $finalize_stmt->bindParam(':round_id', $round_id);
            
            if ($finalize_stmt->execute()) {
                $success_message = 'Round scores finalized successfully!';
            } else {
                $error_message = 'Failed to finalize round scores.';
            }
        }
        
        if (isset($_POST['export_results'])) {
            // Export results to CSV
            $round_id = (int)$_POST['round_id'];
            $results = $contestant->getLeaderboard($round_id);
            
            if (!empty($results)) {
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="pageant_results_round_' . $round_id . '.csv"');
                
                $output = fopen('php://output', 'w');
                fputcsv($output, ['Rank', 'Contestant Number', 'Name', 'Total Score', 'Judge Count', 'Status']);
                
                foreach ($results as $index => $result) {
                    fputcsv($output, [
                        $index + 1,
                        $result['contestant_number'],
                        $result['first_name'] . ' ' . $result['last_name'],
                        number_format($result['total_score'], 2),
                        $result['judge_count'],
                        ucfirst($result['status'])
                    ]);
                }
                
                fclose($output);
                exit();
            }
        }
    } else {
        $error_message = 'Invalid security token.';
    }
}

// Get all rounds
$rounds_query = "SELECT * FROM rounds ORDER BY round_order";
$rounds_stmt = $db->prepare($rounds_query);
$rounds_stmt->execute();
$rounds = $rounds_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected round (default to active round or first round)
$selected_round_id = isset($_GET['round_id']) ? (int)$_GET['round_id'] : null;

if (!$selected_round_id && !empty($rounds)) {
    // Try to find active round first
    foreach ($rounds as $round) {
        if ($round['status'] === 'active') {
            $selected_round_id = $round['id'];
            break;
        }
    }
    // If no active round, use first round
    if (!$selected_round_id) {
        $selected_round_id = $rounds[0]['id'];
    }
}

// Get leaderboard for selected round
$leaderboard = [];
$round_details = null;
$scoring_progress = [];

if ($selected_round_id) {
    $leaderboard = $contestant->getLeaderboard($selected_round_id);
    
    // Get round details
    $round_query = "SELECT * FROM rounds WHERE id = :round_id";
    $round_stmt = $db->prepare($round_query);
    $round_stmt->bindParam(':round_id', $selected_round_id);
    $round_stmt->execute();
    $round_details = $round_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get scoring progress
    $scoring_progress = $score->getRoundProgress($selected_round_id);
}

// Get overall statistics
$stats_query = "SELECT 
    COUNT(DISTINCT c.id) as total_contestants,
    COUNT(DISTINCT u.id) as total_judges,
    COUNT(DISTINCT s.id) as total_scores,
    AVG(s.score) as average_score
    FROM contestants c
    LEFT JOIN scores s ON c.id = s.contestant_id
    LEFT JOIN users u ON u.role = 'judge' AND u.status = 'active'";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$overall_stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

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
    <title>Results & Rankings - <?php echo htmlspecialchars($system_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <?php include 'includes/admin_styles.php'; ?>
    <style>
        :root {
            --primary-color: <?php echo $primary_color; ?>;
            --secondary-color: <?php echo $secondary_color; ?>;
        }
        
        .sidebar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            min-height: 100vh;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
        }
        .stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        .bg-primary-gradient {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        }
        .bg-success-gradient {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        .bg-warning-gradient {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        .bg-info-gradient {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
        }
        .leaderboard-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .rank-badge {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
        }
        .rank-1 { background: linear-gradient(135deg, #ffd700, #ffed4e); color: #333; }
        .rank-2 { background: linear-gradient(135deg, #c0c0c0, #e8e8e8); color: #333; }
        .rank-3 { background: linear-gradient(135deg, #cd7f32, #deb887); }
        .rank-other { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); }
        .progress-ring {
            width: 60px;
            height: 60px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
        }
        .progress-bar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        }
    </style>
</head>
<body>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php 
            $current_page = 'results';
            include 'includes/sidebar.php'; 
            ?>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <div class="mb-4">
                        <h2><i class="fas fa-chart-line me-2"></i> Results & Rankings</h2>
                        <p class="text-muted mb-0">Competition scoring and leaderboard</p>
                    </div>
                    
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
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card">
                                <div class="card-body d-flex align-items-center">
                                    <div class="stat-icon bg-primary-gradient me-3">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?php echo $overall_stats['total_contestants'] ?? 0; ?></h3>
                                        <small class="text-muted">Total Contestants</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card">
                                <div class="card-body d-flex align-items-center">
                                    <div class="stat-icon bg-success-gradient me-3">
                                        <i class="fas fa-gavel"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?php echo $overall_stats['total_judges'] ?? 0; ?></h3>
                                        <small class="text-muted">Active Judges</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card">
                                <div class="card-body d-flex align-items-center">
                                    <div class="stat-icon bg-warning-gradient me-3">
                                        <i class="fas fa-star"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?php echo $overall_stats['total_scores'] ?? 0; ?></h3>
                                        <small class="text-muted">Total Scores</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card">
                                <div class="card-body d-flex align-items-center">
                                    <div class="stat-icon bg-info-gradient me-3">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?php echo number_format($overall_stats['average_score'] ?? 0, 1); ?></h3>
                                        <small class="text-muted">Average Score</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Round Selector -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <h5><i class="fas fa-trophy me-2"></i>Select Round</h5>
                                    <select class="form-select" onchange="changeRound(this.value)">
                                        <option value="">All Rounds</option>
                                        <?php foreach ($rounds as $round): ?>
                                            <option value="<?php echo $round['id']; ?>" <?php echo $selected_round_id == $round['id'] ? 'selected' : ''; ?>>
                                                Round <?php echo $round['round_order']; ?>: <?php echo htmlspecialchars($round['name']); ?>
                                                (<?php echo ucfirst($round['status']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <?php if ($round_details): ?>
                                        <h6>Current Round: <?php echo htmlspecialchars($round_details['name']); ?></h6>
                                        <p class="text-muted mb-0"><?php echo htmlspecialchars($round_details['description']); ?></p>
                                        <span class="badge bg-<?php echo $round_details['status'] === 'active' ? 'success' : ($round_details['status'] === 'completed' ? 'secondary' : 'warning'); ?>">
                                            <?php echo ucfirst($round_details['status']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Leaderboard -->
                        <div class="col-md-8">
                            <div class="leaderboard-card">
                                <div class="card-header bg-primary-gradient text-white">
                                    <h5 class="mb-0"><i class="fas fa-trophy me-2"></i>Current Leaderboard</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($leaderboard)): ?>
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th>Rank</th>
                                                        <th>Photo</th>
                                                        <th>Contestant</th>
                                                        <th>Name</th>
                                                        <th>Score</th>
                                                        <th>Judges</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($leaderboard as $index => $contestant): ?>
                                                        <tr>
                                                            <td>
                                                                <div class="rank-badge rank-<?php echo $index < 3 ? $index + 1 : 'other'; ?>">
                                                                    <?php echo $index + 1; ?>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <?php if ($contestant['profile_photo']): ?>
                                                                    <img src="../uploads/profiles/<?php echo htmlspecialchars($contestant['profile_photo']); ?>" 
                                                                         class="contestant-photo" alt="Photo">
                                                                <?php else: ?>
                                                                    <div class="contestant-photo bg-light d-flex align-items-center justify-content-center">
                                                                        <i class="fas fa-user text-muted"></i>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td><strong>#<?php echo htmlspecialchars($contestant['contestant_number']); ?></strong></td>
                                                            <td><?php echo htmlspecialchars($contestant['first_name'] . ' ' . $contestant['last_name']); ?></td>
                                                            <td>
                                                                <strong class="text-primary"><?php echo number_format($contestant['total_score'], 2); ?></strong>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-info"><?php echo $contestant['judge_count']; ?> judges</span>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-<?php echo $contestant['status'] === 'qualified' ? 'success' : 'warning'; ?>">
                                                                    <?php echo ucfirst($contestant['status']); ?>
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-5">
                                            <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                                            <h5>No results available</h5>
                                            <p class="text-muted">Scores will appear here once judges start scoring.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Judge Progress -->
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Judge Progress</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($scoring_progress)): ?>
                                        <?php foreach ($scoring_progress as $judge): ?>
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <small class="fw-bold"><?php echo htmlspecialchars($judge['first_name'] . ' ' . $judge['last_name']); ?></small>
                                                    <small class="text-muted">
                                                        <?php echo $judge['finalized_contestants']; ?>/<?php echo $judge['total_contestants']; ?>
                                                    </small>
                                                </div>
                                                <div class="progress" style="height: 8px;">
                                                    <?php 
                                                    $progress_percent = $judge['total_contestants'] > 0 ? 
                                                        ($judge['finalized_contestants'] / $judge['total_contestants']) * 100 : 0;
                                                    ?>
                                                    <div class="progress-bar" style="width: <?php echo $progress_percent; ?>%"></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-muted text-center">No judge progress available for this round.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Export Form (Hidden) -->
    <form id="exportForm" method="POST" style="display: none;">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
        <input type="hidden" name="round_id" id="exportRoundId">
        <input type="hidden" name="export_results" value="1">
    </form>

    <!-- Finalize Form (Hidden) -->
    <form id="finalizeForm" method="POST" style="display: none;">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
        <input type="hidden" name="round_id" id="finalizeRoundId">
        <input type="hidden" name="finalize_round" value="1">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeRound(roundId) {
            if (roundId) {
                window.location.href = '?round_id=' + roundId;
            } else {
                window.location.href = 'results.php';
            }
        }
        
        function exportResults(roundId) {
            document.getElementById('exportRoundId').value = roundId;
            document.getElementById('exportForm').submit();
        }
        
        function finalizeRound(roundId) {
            if (confirm('Are you sure you want to finalize this round? This will lock all scores and prevent further changes.')) {
                document.getElementById('finalizeRoundId').value = roundId;
                document.getElementById('finalizeForm').submit();
            }
        }
        
        // Removed auto-refresh for better user experience
    </script>
</body>
</html>
