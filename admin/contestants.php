<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Contestant.php';

require_role(['admin']);

$database = new Database();
$db = $database->getConnection();
$contestant = new Contestant($db);

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        if (isset($_POST['add_contestant'])) {
            // Add new contestant
            $user = new User($db);
            
            // Create user account first
            $user->username = sanitize_input($_POST['username']);
            $user->email = sanitize_input($_POST['email']);
            $user->password_hash = $_POST['password']; // Will be hashed in register()
            $user->role = 'contestant';
            $user->first_name = sanitize_input($_POST['first_name']);
            $user->last_name = sanitize_input($_POST['last_name']);
            $user->phone = sanitize_input($_POST['phone']);
            $user->status = 'active';
            
            if ($user->register()) {
                // Create contestant profile
                $contestant->user_id = $user->id;
                $contestant->contestant_number = $contestant->generateContestantNumber();
                $contestant->age = (int)$_POST['age'];
                $contestant->height = sanitize_input($_POST['height']);
                $contestant->weight = sanitize_input($_POST['weight']);
                $contestant->hometown = sanitize_input($_POST['hometown']);
                $contestant->occupation = sanitize_input($_POST['occupation']);
                $contestant->education = sanitize_input($_POST['education']);
                $contestant->hobbies = sanitize_input($_POST['hobbies']);
                $contestant->bio = sanitize_input($_POST['bio']);
                $contestant->status = 'registered';
                
                // Handle photo upload
                if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                    $upload_result = upload_file($_FILES['profile_photo'], 'profiles', ['jpg', 'jpeg', 'png']);
                    if ($upload_result['success']) {
                        $contestant->profile_photo = $upload_result['filename'];
                    }
                }
                
                if ($contestant->create()) {
                    $success_message = 'Contestant added successfully!';
                } else {
                    $error_message = 'Failed to create contestant profile.';
                }
            } else {
                $error_message = 'Failed to create user account.';
            }
        }
        
        if (isset($_POST['update_status'])) {
            // Update contestant status
            $contestant_id = (int)$_POST['contestant_id'];
            $new_status = sanitize_input($_POST['status']);
            
            $update_query = "UPDATE contestants SET status = :status WHERE id = :id";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(':status', $new_status);
            $update_stmt->bindParam(':id', $contestant_id);
            
            if ($update_stmt->execute()) {
                $success_message = 'Contestant status updated successfully!';
            } else {
                $error_message = 'Failed to update contestant status.';
            }
        }
    } else {
        $error_message = 'Invalid security token.';
    }
}

// Get all contestants
$contestants = $contestant->getAll();

// Get current settings for system name
$settings_query = "SELECT setting_value FROM settings WHERE setting_key = 'system_name'";
$settings_stmt = $db->prepare($settings_query);
$settings_stmt->execute();
$system_name = $settings_stmt->fetchColumn() ?: 'Pageant Management System';

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contestant Management - <?php echo htmlspecialchars($system_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        .contestant-photo {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 50%;
        }
        .status-badge {
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar p-3">
                    <div class="text-center mb-4">
                        <i class="fas fa-crown fa-2x mb-2"></i>
                        <h4>Admin Panel</h4>
                        <small>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></small>
                    </div>
                    
                    <nav class="nav flex-column">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link active" href="contestants.php">
                            <i class="fas fa-users me-2"></i> Contestants
                        </a>
                        <a class="nav-link" href="judges.php">
                            <i class="fas fa-gavel me-2"></i> Judges
                        </a>
                        <a class="nav-link" href="rounds.php">
                            <i class="fas fa-trophy me-2"></i> Rounds & Criteria
                        </a>
                        <a class="nav-link" href="../auth/logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1>Contestant Management</h1>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addContestantModal">
                            <i class="fas fa-plus me-2"></i> Add Contestant
                        </button>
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
                    
                    <!-- Contestants Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">All Contestants (<?php echo count($contestants); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($contestants)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No contestants yet</h4>
                                    <p class="text-muted">Add your first contestant to get started.</p>
                                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addContestantModal">
                                        <i class="fas fa-plus me-2"></i> Add First Contestant
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Photo</th>
                                                <th>Number</th>
                                                <th>Name</th>
                                                <th>Age</th>
                                                <th>Hometown</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($contestants as $c): ?>
                                                <tr>
                                                    <td>
                                                        <?php if ($c['profile_photo']): ?>
                                                            <img src="../uploads/profiles/<?php echo htmlspecialchars($c['profile_photo']); ?>" 
                                                                 class="contestant-photo" alt="Photo">
                                                        <?php else: ?>
                                                            <div class="contestant-photo bg-light d-flex align-items-center justify-content-center">
                                                                <i class="fas fa-user text-muted"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><strong><?php echo htmlspecialchars($c['contestant_number']); ?></strong></td>
                                                    <td>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?></strong>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($c['email']); ?></small>
                                                        </div>
                                                    </td>
                                                    <td><?php echo $c['age'] ? $c['age'] . ' years' : '-'; ?></td>
                                                    <td><?php echo htmlspecialchars($c['hometown'] ?: '-'); ?></td>
                                                    <td>
                                                        <span class="badge status-badge bg-<?php 
                                                            echo $c['status'] === 'qualified' ? 'success' : 
                                                                ($c['status'] === 'registered' ? 'warning' : 'danger'); 
                                                        ?>">
                                                            <?php echo ucfirst($c['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <button class="btn btn-outline-primary" 
                                                                    onclick="viewContestant(<?php echo $c['id']; ?>)">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <button class="btn btn-outline-success" 
                                                                    onclick="changeStatus(<?php echo $c['id']; ?>, 'qualified')">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                            <button class="btn btn-outline-danger" 
                                                                    onclick="changeStatus(<?php echo $c['id']; ?>, 'disqualified')">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Contestant Modal -->
    <div class="modal fade" id="addContestantModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Contestant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label">First Name *</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label">Last Name *</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="phone" name="phone">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="age" class="form-label">Age</label>
                                <input type="number" class="form-control" id="age" name="age" min="16" max="50">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="height" class="form-label">Height</label>
                                <input type="text" class="form-control" id="height" name="height" placeholder="e.g., 5'6&quot;">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="weight" class="form-label">Weight</label>
                                <input type="text" class="form-control" id="weight" name="weight" placeholder="e.g., 120 lbs">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="hometown" class="form-label">Hometown</label>
                                <input type="text" class="form-control" id="hometown" name="hometown">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="occupation" class="form-label">Occupation</label>
                                <input type="text" class="form-control" id="occupation" name="occupation">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="education" class="form-label">Education</label>
                            <input type="text" class="form-control" id="education" name="education">
                        </div>
                        
                        <div class="mb-3">
                            <label for="hobbies" class="form-label">Hobbies & Interests</label>
                            <textarea class="form-control" id="hobbies" name="hobbies" rows="2"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="bio" class="form-label">Biography</label>
                            <textarea class="form-control" id="bio" name="bio" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="profile_photo" class="form-label">Profile Photo</label>
                            <input type="file" class="form-control" id="profile_photo" name="profile_photo" 
                                   accept="image/jpeg,image/jpg,image/png">
                            <small class="form-text text-muted">Upload a high-quality photo (JPG, PNG). Max 5MB.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_contestant" class="btn btn-primary">Add Contestant</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Status Change Form (Hidden) -->
    <form id="statusForm" method="POST" style="display: none;">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
        <input type="hidden" name="contestant_id" id="statusContestantId">
        <input type="hidden" name="status" id="statusValue">
        <input type="hidden" name="update_status" value="1">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeStatus(contestantId, status) {
            const statusText = status === 'qualified' ? 'qualify' : 'disqualify';
            if (confirm(`Are you sure you want to ${statusText} this contestant?`)) {
                document.getElementById('statusContestantId').value = contestantId;
                document.getElementById('statusValue').value = status;
                document.getElementById('statusForm').submit();
            }
        }
        
        function viewContestant(contestantId) {
            // Implement view contestant details
            alert('View contestant details feature - to be implemented');
        }
    </script>
</body>
</html>
