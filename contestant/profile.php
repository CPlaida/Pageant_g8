<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Contestant.php';

require_role(['contestant']);

$database = new Database();
$db = $database->getConnection();
$contestant = new Contestant($db);

$success_message = '';
$error_message = '';

// Get contestant profile
$contestant_data = $contestant->getByUserId($_SESSION['user_id']);
if (!$contestant_data) {
    // Create new contestant profile
    $contestant->user_id = $_SESSION['user_id'];
    $contestant->contestant_number = $contestant->generateContestantNumber();
    $contestant->status = 'registered';
    
    if ($contestant->create()) {
        $contestant_data = $contestant->getByUserId($_SESSION['user_id']);
    } else {
        $error_message = 'Failed to create contestant profile.';
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error_message = 'Invalid security token.';
    } else {
        // Handle file uploads
        $profile_photo = $contestant->profile_photo;
        $id_document = $contestant->id_document;
        $waiver_document = $contestant->waiver_document;
        
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $upload_result = upload_file($_FILES['profile_photo'], 'profiles', ['jpg', 'jpeg', 'png']);
            if ($upload_result['success']) {
                $profile_photo = $upload_result['filename'];
            } else {
                $error_message = $upload_result['message'];
            }
        }
        
        if (isset($_FILES['id_document']) && $_FILES['id_document']['error'] === UPLOAD_ERR_OK) {
            $upload_result = upload_file($_FILES['id_document'], 'documents');
            if ($upload_result['success']) {
                $id_document = $upload_result['filename'];
            } else {
                $error_message = $upload_result['message'];
            }
        }
        
        if (isset($_FILES['waiver_document']) && $_FILES['waiver_document']['error'] === UPLOAD_ERR_OK) {
            $upload_result = upload_file($_FILES['waiver_document'], 'documents');
            if ($upload_result['success']) {
                $waiver_document = $upload_result['filename'];
            } else {
                $error_message = $upload_result['message'];
            }
        }
        
        if (empty($error_message)) {
            // Update contestant profile
            $contestant->id = $contestant->id;
            $contestant->age = sanitize_input($_POST['age']);
            $contestant->height = sanitize_input($_POST['height']);
            $contestant->weight = sanitize_input($_POST['weight']);
            $contestant->hometown = sanitize_input($_POST['hometown']);
            $contestant->occupation = sanitize_input($_POST['occupation']);
            $contestant->education = sanitize_input($_POST['education']);
            $contestant->hobbies = sanitize_input($_POST['hobbies']);
            $contestant->bio = sanitize_input($_POST['bio']);
            $contestant->profile_photo = $profile_photo;
            $contestant->id_document = $id_document;
            $contestant->waiver_document = $waiver_document;
            
            if ($contestant->update()) {
                $success_message = 'Profile updated successfully!';
                // Refresh data
                $contestant_data = $contestant->getByUserId($_SESSION['user_id']);
            } else {
                $error_message = 'Failed to update profile.';
            }
        }
    }
}

// Get announcements for contestants
$announcements_query = "SELECT * FROM announcements 
                       WHERE target_audience IN ('all', 'contestants') AND is_published = 1 
                       ORDER BY created_at DESC LIMIT 5";
$announcements_stmt = $db->prepare($announcements_query);
$announcements_stmt->execute();
$announcements = $announcements_stmt->fetchAll(PDO::FETCH_ASSOC);

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Pageant Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            background: linear-gradient(135deg, #e83e8c 0%, #fd7e14 100%);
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
        .profile-card {
            background: linear-gradient(135deg, #e83e8c 0%, #fd7e14 100%);
            color: white;
            border-radius: 15px;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .profile-photo {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid white;
        }
        .file-upload-btn {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }
        .file-upload-btn input[type=file] {
            position: absolute;
            left: -9999px;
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
                        <h4>Contestant Portal</h4>
                        <small>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></small>
                    </div>
                    
                    <nav class="nav flex-column">
                        <a class="nav-link active" href="profile.php">
                            <i class="fas fa-user me-2"></i> My Profile
                        </a>
                        <a class="nav-link" href="preview.php">
                            <i class="fas fa-eye me-2"></i> Profile Preview
                        </a>
                        <a class="nav-link" href="announcements.php">
                            <i class="fas fa-bullhorn me-2"></i> Announcements
                        </a>
                        <a class="nav-link" href="messages.php">
                            <i class="fas fa-envelope me-2"></i> Messages
                        </a>
                        <a class="nav-link" href="support.php">
                            <i class="fas fa-question-circle me-2"></i> Support
                        </a>
                        <hr class="my-3">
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
                        <h1>My Profile</h1>
                        <div>
                            <a href="preview.php" class="btn btn-outline-primary me-2">
                                <i class="fas fa-eye me-1"></i> Preview
                            </a>
                            <span class="badge bg-<?php echo $contestant->status === 'qualified' ? 'success' : 'warning'; ?> fs-6">
                                <?php echo ucfirst($contestant->status); ?>
                            </span>
                        </div>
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
                    
                    <div class="row">
                        <div class="col-md-8">
                            <!-- Profile Form -->
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Profile Information</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Contestant Number</label>
                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($contestant->contestant_number); ?>" readonly>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Age</label>
                                                <input type="number" class="form-control" name="age" 
                                                       value="<?php echo htmlspecialchars($contestant->age ?? ''); ?>" min="16" max="35">
                                            </div>
                                        </div>
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Height</label>
                                                <input type="text" class="form-control" name="height" 
                                                       value="<?php echo htmlspecialchars($contestant->height ?? ''); ?>" 
                                                       placeholder="e.g., 5'6&quot; or 168cm">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Weight</label>
                                                <input type="text" class="form-control" name="weight" 
                                                       value="<?php echo htmlspecialchars($contestant->weight ?? ''); ?>" 
                                                       placeholder="e.g., 120 lbs or 55 kg">
                                            </div>
                                        </div>
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Hometown</label>
                                                <input type="text" class="form-control" name="hometown" 
                                                       value="<?php echo htmlspecialchars($contestant->hometown ?? ''); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Occupation</label>
                                                <input type="text" class="form-control" name="occupation" 
                                                       value="<?php echo htmlspecialchars($contestant->occupation ?? ''); ?>">
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Education</label>
                                            <input type="text" class="form-control" name="education" 
                                                   value="<?php echo htmlspecialchars($contestant->education ?? ''); ?>">
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Hobbies & Interests</label>
                                            <textarea class="form-control" name="hobbies" rows="3"><?php echo htmlspecialchars($contestant->hobbies ?? ''); ?></textarea>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Biography</label>
                                            <textarea class="form-control" name="bio" rows="4" 
                                                      placeholder="Tell us about yourself..."><?php echo htmlspecialchars($contestant->bio ?? ''); ?></textarea>
                                        </div>
                                        
                                        <!-- File Uploads -->
                                        <div class="row mb-3">
                                            <div class="col-md-4">
                                                <label class="form-label">Profile Photo</label>
                                                <div class="file-upload-btn">
                                                    <input type="file" name="profile_photo" accept="image/*" id="profile_photo">
                                                    <label for="profile_photo" class="btn btn-outline-primary btn-sm">
                                                        <i class="fas fa-camera me-1"></i> Choose Photo
                                                    </label>
                                                </div>
                                                <?php if ($contestant->profile_photo): ?>
                                                    <small class="text-success d-block mt-1">
                                                        <i class="fas fa-check me-1"></i> Photo uploaded
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">ID Document</label>
                                                <div class="file-upload-btn">
                                                    <input type="file" name="id_document" accept=".pdf,.jpg,.jpeg,.png" id="id_document">
                                                    <label for="id_document" class="btn btn-outline-secondary btn-sm">
                                                        <i class="fas fa-id-card me-1"></i> Upload ID
                                                    </label>
                                                </div>
                                                <?php if ($contestant->id_document): ?>
                                                    <small class="text-success d-block mt-1">
                                                        <i class="fas fa-check me-1"></i> ID uploaded
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Waiver Document</label>
                                                <div class="file-upload-btn">
                                                    <input type="file" name="waiver_document" accept=".pdf,.jpg,.jpeg,.png" id="waiver_document">
                                                    <label for="waiver_document" class="btn btn-outline-secondary btn-sm">
                                                        <i class="fas fa-file-contract me-1"></i> Upload Waiver
                                                    </label>
                                                </div>
                                                <?php if ($contestant->waiver_document): ?>
                                                    <small class="text-success d-block mt-1">
                                                        <i class="fas fa-check me-1"></i> Waiver uploaded
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i> Save Profile
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <!-- Profile Preview Card -->
                            <div class="card profile-card mb-3">
                                <div class="card-body text-center">
                                    <?php if ($contestant->profile_photo): ?>
                                        <img src="../uploads/profiles/<?php echo htmlspecialchars($contestant->profile_photo); ?>" 
                                             class="profile-photo mb-3" alt="Profile Photo">
                                    <?php else: ?>
                                        <div class="profile-photo bg-white bg-opacity-25 d-flex align-items-center justify-content-center mb-3 mx-auto">
                                            <i class="fas fa-user fa-3x text-white"></i>
                                        </div>
                                    <?php endif; ?>
                                    <h5><?php echo htmlspecialchars($contestant->contestant_number); ?></h5>
                                    <p class="mb-0"><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                                </div>
                            </div>
                            
                            <!-- Recent Announcements -->
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">Recent Announcements</h6>
                                    <a href="announcements.php" class="btn btn-sm btn-outline-primary">View All</a>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($announcements)): ?>
                                        <p class="text-muted small">No announcements yet.</p>
                                    <?php else: ?>
                                        <?php foreach ($announcements as $announcement): ?>
                                            <div class="mb-3 pb-2 border-bottom">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                                <p class="small mb-1"><?php echo htmlspecialchars(substr($announcement['content'], 0, 100)) . '...'; ?></p>
                                                <small class="text-muted"><?php echo date('M j, Y', strtotime($announcement['created_at'])); ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // File upload preview
        document.getElementById('profile_photo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const label = document.querySelector('label[for="profile_photo"]');
                label.innerHTML = '<i class="fas fa-camera me-1"></i> ' + file.name;
            }
        });
        
        document.getElementById('id_document').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const label = document.querySelector('label[for="id_document"]');
                label.innerHTML = '<i class="fas fa-id-card me-1"></i> ' + file.name;
            }
        });
        
        document.getElementById('waiver_document').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const label = document.querySelector('label[for="waiver_document"]');
                label.innerHTML = '<i class="fas fa-file-contract me-1"></i> ' + file.name;
            }
        });
    </script>
</body>
</html>
