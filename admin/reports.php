<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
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

// Get all rounds
$rounds_query = "SELECT * FROM rounds ORDER BY round_number";
$rounds_stmt = $db->prepare($rounds_query);
$rounds_stmt->execute();
$rounds = $rounds_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected round (default to first round)
$selected_round_id = isset($_GET['round_id']) ? (int)$_GET['round_id'] : ($rounds[0]['id'] ?? 0);

// Get leaderboard for selected round
$leaderboard = [];
if ($selected_round_id > 0) {
    $leaderboard = $contestant->getLeaderboard($selected_round_id);
}

// Get detailed scores for selected round
$detailed_scores = [];
if ($selected_round_id > 0) {
    $detailed_query = "SELECT 
        c.id as contestant_id,
        c.first_name,
        c.last_name,
        c.contestant_number,
        cr.name as criteria_name,
        cr.weight,
        s.score,
        s.comments,
        u.first_name as judge_first_name,
        u.last_name as judge_last_name
        FROM contestants c
        LEFT JOIN scores s ON c.id = s.contestant_id AND s.round_id = :round_id
        LEFT JOIN criteria cr ON s.criteria_id = cr.id
        LEFT JOIN users u ON s.judge_id = u.id
        WHERE c.status = 'qualified'
        ORDER BY c.contestant_number, cr.weight DESC";
    
    $detailed_stmt = $db->prepare($detailed_query);
    $detailed_stmt->bindParam(':round_id', $selected_round_id);
    $detailed_stmt->execute();
    $detailed_results = $detailed_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group by contestant
    foreach ($detailed_results as $row) {
        $contestant_id = $row['contestant_id'];
        if (!isset($detailed_scores[$contestant_id])) {
            $detailed_scores[$contestant_id] = [
                'info' => [
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'contestant_number' => $row['contestant_number']
                ],
                'scores' => []
            ];
        }
        
        if ($row['criteria_name']) {
            $detailed_scores[$contestant_id]['scores'][] = $row;
        }
    }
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
    <title>Reports - <?php echo htmlspecialchars($system_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
            border-radius: 10px;
            margin: 5px 0;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }
        
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 10px;
        }
        
        .leaderboard-item {
            border-left: 4px solid var(--primary-color);
            background: white;
            padding: 15px;
            margin: 10px 0;
            border-radius: 0 10px 10px 0;
            transition: transform 0.3s;
        }
        
        .leaderboard-item:hover {
            transform: translateX(5px);
        }
        
        .rank-badge {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .score-breakdown {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 10px;
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-3">
                <div class="text-center mb-4">
                    <h4><?php echo htmlspecialchars($system_name); ?></h4>
                    <p class="mb-0">Admin Panel</p>
                </div>
                
                <nav class="nav flex-column">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                    </a>
                    <a class="nav-link" href="contestants.php">
                        <i class="fas fa-users me-2"></i> Contestants
                    </a>
                    <a class="nav-link" href="judges.php">
                        <i class="fas fa-gavel me-2"></i> Judges
                    </a>
                    <a class="nav-link" href="rounds.php">
                        <i class="fas fa-trophy me-2"></i> Rounds & Criteria
                    </a>
                    <a class="nav-link active" href="reports.php">
                        <i class="fas fa-chart-line me-2"></i> Reports
                    </a>
                    <a class="nav-link" href="../auth/logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                    </a>
                </nav>
                
                <div class="mt-auto pt-4">
                    <small class="text-light">
                        Logged in as: <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                    </small>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-chart-line me-2"></i> Competition Reports</h2>
                    <div>
                        <button class="btn btn-outline-success me-2" onclick="exportToCSV()">
                            <i class="fas fa-download me-1"></i> Export CSV
                        </button>
                        <button class="btn btn-outline-primary" onclick="window.print()">
                            <i class="fas fa-print me-1"></i> Print Report
                        </button>
                    </div>
                </div>
                
                <!-- Round Selector -->
                <div class="card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h5><i class="fas fa-trophy me-2"></i>Select Round</h5>
                                <select class="form-select" onchange="changeRound(this.value)">
                                    <option value="">All Rounds</option>
                                    <?php foreach ($rounds as $round): ?>
                                        <option value="<?php echo $round['id']; ?>" <?php echo $selected_round_id == $round['id'] ? 'selected' : ''; ?>>
                                            Round <?php echo $round['round_number']; ?>: <?php echo htmlspecialchars($round['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <?php if ($selected_round_id > 0): ?>
                                    <?php 
                                    $selected_round = array_filter($rounds, function($r) use ($selected_round_id) {
                                        return $r['id'] == $selected_round_id;
                                    });
                                    $selected_round = reset($selected_round);
                                    ?>
                                    <h6>Viewing: <?php echo htmlspecialchars($selected_round['name']); ?></h6>
                                    <p class="text-muted mb-0"><?php echo htmlspecialchars($selected_round['description']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if ($selected_round_id > 0): ?>
                    <!-- Leaderboard -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-trophy me-2"></i>Leaderboard</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($leaderboard)): ?>
                                        <?php foreach ($leaderboard as $index => $contestant): ?>
                                            <div class="leaderboard-item">
                                                <div class="row align-items-center">
                                                    <div class="col-auto">
                                                        <div class="rank-badge"><?php echo $index + 1; ?></div>
                                                    </div>
                                                    <div class="col">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($contestant['first_name'] . ' ' . $contestant['last_name']); ?></h6>
                                                        <small class="text-muted">Contestant #<?php echo $contestant['contestant_number']; ?></small>
                                                    </div>
                                                    <div class="col-auto">
                                                        <h5 class="mb-0 text-primary"><?php echo number_format($contestant['total_score'], 2); ?></h5>
                                                        <small class="text-muted">Total Score</small>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No scores available for this round yet.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Detailed Scores -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-clipboard-list me-2"></i>Detailed Scores</h5>
                                </div>
                                <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                                    <?php if (!empty($detailed_scores)): ?>
                                        <?php foreach ($detailed_scores as $contestant_id => $data): ?>
                                            <div class="mb-4">
                                                <h6><?php echo htmlspecialchars($data['info']['first_name'] . ' ' . $data['info']['last_name']); ?></h6>
                                                <small class="text-muted">Contestant #<?php echo $data['info']['contestant_number']; ?></small>
                                                
                                                <?php if (!empty($data['scores'])): ?>
                                                    <?php 
                                                    $grouped_scores = [];
                                                    foreach ($data['scores'] as $score) {
                                                        $grouped_scores[$score['criteria_name']][] = $score;
                                                    }
                                                    ?>
                                                    
                                                    <?php foreach ($grouped_scores as $criteria_name => $scores): ?>
                                                        <div class="score-breakdown">
                                                            <strong><?php echo htmlspecialchars($criteria_name); ?></strong>
                                                            <?php foreach ($scores as $score): ?>
                                                                <div class="d-flex justify-content-between">
                                                                    <small><?php echo htmlspecialchars($score['judge_first_name'] . ' ' . $score['judge_last_name']); ?></small>
                                                                    <small><strong><?php echo $score['score']; ?></strong></small>
                                                                </div>
                                                                <?php if ($score['comments']): ?>
                                                                    <small class="text-muted d-block"><?php echo htmlspecialchars($score['comments']); ?></small>
                                                                <?php endif; ?>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <small class="text-muted">No scores yet</small>
                                                <?php endif; ?>
                                            </div>
                                            <hr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No detailed scores available.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                        <h5>Select a round to view reports</h5>
                        <p class="text-muted">Choose a round from the dropdown above to see detailed scoring reports.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeRound(roundId) {
            if (roundId) {
                window.location.href = '?round_id=' + roundId;
            } else {
                window.location.href = 'reports.php';
            }
        }
        
        function exportToCSV() {
            <?php if ($selected_round_id > 0 && !empty($leaderboard)): ?>
                let csvContent = "Rank,Contestant Number,Name,Total Score\n";
                <?php foreach ($leaderboard as $index => $contestant): ?>
                    csvContent += "<?php echo $index + 1; ?>,<?php echo $contestant['contestant_number']; ?>," +
                                 "<?php echo htmlspecialchars($contestant['first_name'] . ' ' . $contestant['last_name']); ?>," +
                                 "<?php echo $contestant['total_score']; ?>\n";
                <?php endforeach; ?>
                
                const blob = new Blob([csvContent], { type: 'text/csv' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'pageant_results_round_<?php echo $selected_round_id; ?>.csv';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);
            <?php else: ?>
                alert('Please select a round with scores to export.');
            <?php endif; ?>
        }
    </script>
</body>
</html>
