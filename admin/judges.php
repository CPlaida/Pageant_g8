<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/User.php';

require_role(['admin']);

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } else {
        if (isset($_POST['add_judge'])) {
            // Add new judge
            $username = sanitize_input($_POST['username']);
            $email = sanitize_input($_POST['email']);
            $password = $_POST['password'];
            $first_name = sanitize_input($_POST['first_name']);
            $last_name = sanitize_input($_POST['last_name']);
            
            // Validation
            if (empty($username) || empty($email) || empty($password) || empty($first_name) || empty($last_name)) {
                $error = 'All fields are required.';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters long.';
            } elseif ($user->usernameExists($username)) {
                $error = 'Username already exists.';
            } elseif ($user->emailExists($email)) {
                $error = 'Email already exists.';
            } else {
                // Set user properties
                $user->username = $username;
                $user->email = $email;
                $user->password_hash = $password; // Will be hashed in register() method
                $user->first_name = $first_name;
                $user->last_name = $last_name;
                $user->role = 'judge';
                $user->status = 'active';
                $user->phone = ''; // Default empty phone
                
                if ($user->register()) {
                    $message = 'Judge account created successfully.';
                } else {
                    $error = 'Failed to create judge account.';
                }
            }
        } elseif (isset($_POST['update_judge'])) {
            // Update judge
            $judge_id = (int)$_POST['judge_id'];
            $email = sanitize_input($_POST['email']);
            $first_name = sanitize_input($_POST['first_name']);
            $last_name = sanitize_input($_POST['last_name']);
            $status = sanitize_input($_POST['status']);
            
            if (empty($email) || empty($first_name) || empty($last_name)) {
                $error = 'All fields are required.';
            } else {
                $update_data = [
                    'email' => $email,
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'status' => $status
                ];
                
                if ($user->update($judge_id, $update_data)) {
                    $message = 'Judge updated successfully.';
                } else {
                    $error = 'Failed to update judge.';
                }
            }
        } elseif (isset($_POST['reset_password'])) {
            // Reset judge password
            $judge_id = (int)$_POST['judge_id'];
            $new_password = $_POST['new_password'];
            
            if (empty($new_password)) {
                $error = 'Password is required.';
            } elseif (strlen($new_password) < 6) {
                $error = 'Password must be at least 6 characters long.';
            } else {
                if ($user->changePassword($judge_id, $new_password)) {
                    $message = 'Password reset successfully.';
                } else {
                    $error = 'Failed to reset password.';
                }
            }
        } elseif (isset($_POST['delete_judge'])) {
            // Delete judge
            $judge_id = (int)$_POST['judge_id'];
            
            if ($user->delete($judge_id)) {
                $message = 'Judge deleted successfully.';
            } else {
                $error = 'Failed to delete judge.';
            }
        }
    }
}

// Get all judges
$judges_query = "SELECT id, username, email, first_name, last_name, status, created_at FROM users WHERE role = 'judge' ORDER BY created_at DESC";
$judges_stmt = $db->prepare($judges_query);
$judges_stmt->execute();
$judges = $judges_stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Judge Management - <?php echo htmlspecialchars($system_name); ?></title>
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
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 10px;
        }
        
        .table th {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
        }
        
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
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
                    <a class="nav-link active" href="judges.php">
                        <i class="fas fa-gavel me-2"></i> Judges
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
                    <h2><i class="fas fa-gavel me-2"></i> Judge Management</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addJudgeModal">
                        <i class="fas fa-plus me-2"></i> Add Judge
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
                
                <!-- Judges Table -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($judges)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <i class="fas fa-gavel fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">No judges found. Add your first judge to get started.</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($judges as $judge): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($judge['first_name'] . ' ' . $judge['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($judge['username']); ?></td>
                                                <td><?php echo htmlspecialchars($judge['email']); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $judge['status']; ?>">
                                                        <?php echo ucfirst($judge['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M j, Y', strtotime($judge['created_at'])); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary me-1" 
                                                            onclick="editJudge(<?php echo htmlspecialchars(json_encode($judge)); ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-warning me-1" 
                                                            onclick="resetPassword(<?php echo $judge['id']; ?>, '<?php echo htmlspecialchars($judge['first_name'] . ' ' . $judge['last_name']); ?>')">
                                                        <i class="fas fa-key"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger" 
                                                            onclick="deleteJudge(<?php echo $judge['id']; ?>, '<?php echo htmlspecialchars($judge['first_name'] . ' ' . $judge['last_name']); ?>')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Judge Modal -->
    <div class="modal fade" id="addJudgeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Judge</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="form-text">Minimum 6 characters</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_judge" class="btn btn-primary">Add Judge</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Judge Modal -->
    <div class="modal fade" id="editJudgeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Judge</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="judge_id" id="edit_judge_id">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="edit_first_name" name="first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="edit_last_name" name="last_name" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-control" id="edit_status" name="status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_judge" class="btn btn-primary">Update Judge</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Reset Password Modal -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="judge_id" id="reset_judge_id">
                        
                        <p>Reset password for: <strong id="reset_judge_name"></strong></p>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                            <div class="form-text">Minimum 6 characters</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="reset_password" class="btn btn-warning">Reset Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Judge Modal -->
    <div class="modal fade" id="deleteJudgeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Judge</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="judge_id" id="delete_judge_id">
                        
                        <p>Are you sure you want to delete: <strong id="delete_judge_name"></strong>?</p>
                        <p class="text-danger">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_judge" class="btn btn-danger">Delete Judge</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editJudge(judge) {
            document.getElementById('edit_judge_id').value = judge.id;
            document.getElementById('edit_first_name').value = judge.first_name;
            document.getElementById('edit_last_name').value = judge.last_name;
            document.getElementById('edit_email').value = judge.email;
            document.getElementById('edit_status').value = judge.status;
            
            new bootstrap.Modal(document.getElementById('editJudgeModal')).show();
        }
        
        function resetPassword(judgeId, judgeName) {
            document.getElementById('reset_judge_id').value = judgeId;
            document.getElementById('reset_judge_name').textContent = judgeName;
            
            new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
        }
        
        function deleteJudge(judgeId, judgeName) {
            document.getElementById('delete_judge_id').value = judgeId;
            document.getElementById('delete_judge_name').textContent = judgeName;
            
            new bootstrap.Modal(document.getElementById('deleteJudgeModal')).show();
        }
    </script>
</body>
</html>
