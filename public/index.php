<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Contestant.php';

$database = new Database();
$db = $database->getConnection();
$contestant = new Contestant($db);

// Get public leaderboard
$leaderboard = $contestant->getLeaderboard();

// Get voting settings
$voting_query = "SELECT setting_value FROM settings WHERE setting_key = 'allow_public_voting'";
$voting_stmt = $db->prepare($voting_query);
$voting_stmt->execute();
$voting_enabled = $voting_stmt->fetchColumn() == '1';

// Get all qualified contestants for voting
$voting_contestants = $contestant->getAll('qualified');

// Handle voting submission
$vote_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote_contestant'])) {
    if (!$voting_enabled) {
        $vote_message = 'Voting is currently disabled.';
    } else {
        $contestant_id = (int)$_POST['contestant_id'];
        $voter_ip = $_SERVER['REMOTE_ADDR'];
        
        // Check if already voted
        $check_vote_query = "SELECT id FROM public_votes WHERE contestant_id = :contestant_id AND voter_ip = :voter_ip";
        $check_vote_stmt = $db->prepare($check_vote_query);
        $check_vote_stmt->bindParam(':contestant_id', $contestant_id);
        $check_vote_stmt->bindParam(':voter_ip', $voter_ip);
        $check_vote_stmt->execute();
        
        if ($check_vote_stmt->rowCount() > 0) {
            $vote_message = 'You have already voted for this contestant.';
        } else {
            // Insert vote
            $vote_query = "INSERT INTO public_votes (contestant_id, voter_ip) VALUES (:contestant_id, :voter_ip)";
            $vote_stmt = $db->prepare($vote_query);
            $vote_stmt->bindParam(':contestant_id', $contestant_id);
            $vote_stmt->bindParam(':voter_ip', $voter_ip);
            
            if ($vote_stmt->execute()) {
                $vote_message = 'Thank you for your vote!';
            } else {
                $vote_message = 'Error recording your vote. Please try again.';
            }
        }
    }
}

// Get vote counts for each contestant
$vote_counts = [];
if ($voting_enabled) {
    foreach ($voting_contestants as $cont) {
        $vote_counts[$cont['id']] = $contestant->getPublicVotes($cont['id']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pageant Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 100px 0;
        }
        .contestant-card {
            transition: transform 0.3s;
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .contestant-card:hover {
            transform: translateY(-5px);
        }
        .contestant-photo {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }
        .rank-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .vote-btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            border-radius: 25px;
            padding: 8px 20px;
            color: white;
            transition: transform 0.3s;
        }
        .vote-btn:hover {
            transform: scale(1.05);
            color: white;
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
        .section-title {
            position: relative;
            text-align: center;
            margin-bottom: 3rem;
        }
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-crown me-2"></i>
                Pageant System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#leaderboard">Leaderboard</a>
                    </li>
                    <?php if ($voting_enabled): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="#voting">Vote</a>
                    </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="../auth/login.php">
                            <i class="fas fa-sign-in-alt me-1"></i> Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 mb-4">Welcome to Our Pageant</h1>
            <p class="lead mb-5">Celebrating beauty, talent, and excellence</p>
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="row text-center">
                        <div class="col-md-4 mb-3">
                            <div class="bg-white bg-opacity-10 p-3 rounded">
                                <h3><?php echo count($voting_contestants); ?></h3>
                                <small>Contestants</small>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="bg-white bg-opacity-10 p-3 rounded">
                                <h3><?php echo count($leaderboard); ?></h3>
                                <small>Ranked</small>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="bg-white bg-opacity-10 p-3 rounded">
                                <h3><?php echo array_sum($vote_counts); ?></h3>
                                <small>Total Votes</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Leaderboard Section -->
    <section id="leaderboard" class="py-5">
        <div class="container">
            <h2 class="section-title">Current Leaderboard</h2>
            
            <?php if (empty($leaderboard)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-trophy fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No rankings available yet</h4>
                    <p class="text-muted">Scoring is in progress. Check back soon!</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach (array_slice($leaderboard, 0, 6) as $index => $contestant): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card contestant-card position-relative">
                                <div class="rank-badge">
                                    <?php echo $index + 1; ?>
                                </div>
                                <?php if ($contestant['profile_photo']): ?>
                                    <img src="../uploads/profiles/<?php echo htmlspecialchars($contestant['profile_photo']); ?>" 
                                         class="contestant-photo" alt="Contestant Photo">
                                <?php else: ?>
                                    <div class="contestant-photo bg-light d-flex align-items-center justify-content-center">
                                        <i class="fas fa-user fa-3x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="card-body text-center">
                                    <h5 class="card-title"><?php echo htmlspecialchars($contestant['contestant_number']); ?></h5>
                                    <h6 class="card-subtitle mb-2 text-muted">
                                        <?php echo htmlspecialchars($contestant['first_name'] . ' ' . $contestant['last_name']); ?>
                                    </h6>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">Score: <?php echo number_format($contestant['total_score'], 2); ?></small>
                                        <small class="text-muted"><?php echo $contestant['judge_count']; ?> judges</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (count($leaderboard) > 6): ?>
                    <div class="text-center mt-4">
                        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#fullLeaderboardModal">
                            View Full Leaderboard
                        </button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Voting Section -->
    <?php if ($voting_enabled): ?>
    <section id="voting" class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title">People's Choice Award</h2>
            
            <?php if ($vote_message): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($vote_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <?php foreach ($voting_contestants as $contestant): ?>
                    <div class="col-md-6 col-lg-3 mb-4">
                        <div class="card contestant-card">
                            <?php if ($contestant['profile_photo']): ?>
                                <img src="../uploads/profiles/<?php echo htmlspecialchars($contestant['profile_photo']); ?>" 
                                     class="contestant-photo" alt="Contestant Photo">
                            <?php else: ?>
                                <div class="contestant-photo bg-light d-flex align-items-center justify-content-center">
                                    <i class="fas fa-user fa-3x text-muted"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body text-center">
                                <h6 class="card-title"><?php echo htmlspecialchars($contestant['contestant_number']); ?></h6>
                                <p class="card-text small">
                                    <?php echo htmlspecialchars($contestant['first_name'] . ' ' . $contestant['last_name']); ?>
                                </p>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-heart text-danger me-1"></i>
                                        <?php echo $vote_counts[$contestant['id']] ?? 0; ?> votes
                                    </small>
                                </div>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="contestant_id" value="<?php echo $contestant['id']; ?>">
                                    <button type="submit" name="vote_contestant" class="btn vote-btn btn-sm">
                                        <i class="fas fa-heart me-1"></i> Vote
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <p class="mb-0">&copy; 2024 Pageant Management System. All rights reserved.</p>
        </div>
    </footer>

    <!-- Full Leaderboard Modal -->
    <?php if (count($leaderboard) > 6): ?>
    <div class="modal fade" id="fullLeaderboardModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Complete Leaderboard</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Contestant</th>
                                    <th>Name</th>
                                    <th>Score</th>
                                    <th>Judges</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leaderboard as $index => $contestant): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $index + 1; ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($contestant['contestant_number']); ?></td>
                                        <td><?php echo htmlspecialchars($contestant['first_name'] . ' ' . $contestant['last_name']); ?></td>
                                        <td><?php echo number_format($contestant['total_score'], 2); ?></td>
                                        <td><?php echo $contestant['judge_count']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Auto-refresh page every 2 minutes to update scores and votes
        setInterval(function() {
            location.reload();
        }, 120000);
    </script>
</body>
</html>
