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
        if (isset($_POST['update_settings'])) {
            $pageant_name = sanitize_input($_POST['pageant_name']);
            $primary_color = sanitize_input($_POST['primary_color']);
            $secondary_color = sanitize_input($_POST['secondary_color']);
            $accent_color = sanitize_input($_POST['accent_color']);
            $logo_text = sanitize_input($_POST['logo_text']);
            $footer_text = sanitize_input($_POST['footer_text']);
            
            if (empty($pageant_name)) {
                $error = 'Pageant name is required.';
            } else {
                try {
                    // Update settings
                    $settings = [
                        'pageant_name' => $pageant_name,
                        'primary_color' => $primary_color,
                        'secondary_color' => $secondary_color,
                        'accent_color' => $accent_color,
                        'logo_text' => $logo_text,
                        'footer_text' => $footer_text
                    ];
                    
                    foreach ($settings as $key => $value) {
                        $query = "INSERT INTO settings (setting_key, setting_value) VALUES (:key, :value) 
                                 ON DUPLICATE KEY UPDATE setting_value = :value";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':key', $key);
                        $stmt->bindParam(':value', $value);
                        $stmt->execute();
                    }
                    
                    $message = 'Settings updated successfully.';
                } catch (Exception $e) {
                    $error = 'Failed to update settings: ' . $e->getMessage();
                }
            }
        }
    }
}

// Get current settings
$current_settings = [];
$settings_query = "SELECT setting_key, setting_value FROM settings";
$settings_stmt = $db->prepare($settings_query);
$settings_stmt->execute();
$settings_result = $settings_stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($settings_result as $setting) {
    $current_settings[$setting['setting_key']] = $setting['setting_value'];
}

// Default values
$defaults = [
    'pageant_name' => 'Pageant Management System',
    'primary_color' => '#6f42c1',
    'secondary_color' => '#6c757d',
    'accent_color' => '#ffc107',
    'logo_text' => 'PMS',
    'footer_text' => 'Pageant Management System'
];

foreach ($defaults as $key => $default_value) {
    if (!isset($current_settings[$key])) {
        $current_settings[$key] = $default_value;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - <?php echo htmlspecialchars($current_settings['pageant_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: <?php echo $current_settings['primary_color']; ?>;
            --secondary-color: <?php echo $current_settings['secondary_color']; ?>;
            --accent-color: <?php echo $current_settings['accent_color']; ?>;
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
        
        .color-preview {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 3px solid #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            display: inline-block;
            margin-left: 10px;
            vertical-align: middle;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(111, 66, 193, 0.25);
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
                            <i class="fas fa-crown me-2"></i>
                            <?php echo htmlspecialchars($current_settings['logo_text']); ?>
                        </h4>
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
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-chart-bar me-2"></i> Reports
                            </a>
                            <a class="nav-link active" href="settings.php">
                                <i class="fas fa-cog me-2"></i> Settings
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
                        <h1 class="h3 mb-0">System Settings</h1>
                        <span class="badge bg-primary fs-6">Admin Panel</span>
                    </div>

                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-header">
                            <h4 class="mb-0">
                                <i class="fas fa-palette me-2"></i>
                                Pageant Configuration
                            </h4>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="pageant_name" class="form-label">
                                            <i class="fas fa-crown me-1"></i> Pageant Name
                                        </label>
                                        <input type="text" class="form-control" id="pageant_name" name="pageant_name" 
                                               value="<?php echo htmlspecialchars($current_settings['pageant_name']); ?>" required>
                                        <div class="form-text">This will appear throughout the system</div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="logo_text" class="form-label">
                                            <i class="fas fa-text-height me-1"></i> Logo Text
                                        </label>
                                        <input type="text" class="form-control" id="logo_text" name="logo_text" 
                                               value="<?php echo htmlspecialchars($current_settings['logo_text']); ?>" required>
                                        <div class="form-text">Short text for sidebar logo</div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="primary_color" class="form-label">
                                            <i class="fas fa-palette me-1"></i> Primary Color
                                        </label>
                                        <div class="input-group">
                                            <input type="color" class="form-control form-control-color" id="primary_color" 
                                                   name="primary_color" value="<?php echo $current_settings['primary_color']; ?>">
                                            <input type="text" class="form-control" value="<?php echo $current_settings['primary_color']; ?>" readonly>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4 mb-3">
                                        <label for="secondary_color" class="form-label">
                                            <i class="fas fa-palette me-1"></i> Secondary Color
                                        </label>
                                        <div class="input-group">
                                            <input type="color" class="form-control form-control-color" id="secondary_color" 
                                                   name="secondary_color" value="<?php echo $current_settings['secondary_color']; ?>">
                                            <input type="text" class="form-control" value="<?php echo $current_settings['secondary_color']; ?>" readonly>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4 mb-3">
                                        <label for="accent_color" class="form-label">
                                            <i class="fas fa-palette me-1"></i> Accent Color
                                        </label>
                                        <div class="input-group">
                                            <input type="color" class="form-control form-control-color" id="accent_color" 
                                                   name="accent_color" value="<?php echo $current_settings['accent_color']; ?>">
                                            <input type="text" class="form-control" value="<?php echo $current_settings['accent_color']; ?>" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="footer_text" class="form-label">
                                        <i class="fas fa-align-center me-1"></i> Footer Text
                                    </label>
                                    <input type="text" class="form-control" id="footer_text" name="footer_text" 
                                           value="<?php echo htmlspecialchars($current_settings['footer_text']); ?>">
                                    <div class="form-text">Text displayed in page footers</div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center">
                                    <button type="submit" name="update_settings" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i> Save Settings
                                    </button>
                                    
                                    <div class="text-muted">
                                        <small>
                                            <i class="fas fa-info-circle me-1"></i>
                                            Changes will apply immediately after saving
                                        </small>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Preview Section -->
                    <div class="card">
                        <div class="card-header">
                            <h4 class="mb-0">
                                <i class="fas fa-eye me-2"></i>
                                Color Preview
                            </h4>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-4">
                                    <div class="p-3 rounded" style="background-color: var(--primary-color); color: white;">
                                        <h5>Primary Color</h5>
                                        <p>Used for main elements</p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-3 rounded" style="background-color: var(--secondary-color); color: white;">
                                        <h5>Secondary Color</h5>
                                        <p>Used for gradients</p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-3 rounded" style="background-color: var(--accent-color); color: black;">
                                        <h5>Accent Color</h5>
                                        <p>Used for highlights</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update color preview in real-time
        document.addEventListener('DOMContentLoaded', function() {
            const colorInputs = ['primary_color', 'secondary_color', 'accent_color'];
            
            colorInputs.forEach(function(inputId) {
                const colorInput = document.getElementById(inputId);
                const textInput = colorInput.nextElementSibling;
                
                colorInput.addEventListener('input', function() {
                    textInput.value = this.value;
                    document.documentElement.style.setProperty('--' + inputId.replace('_', '-'), this.value);
                });
                
                textInput.addEventListener('input', function() {
                    if (/^#[0-9A-F]{6}$/i.test(this.value)) {
                        colorInput.value = this.value;
                        document.documentElement.style.setProperty('--' + inputId.replace('_', '-'), this.value);
                    }
                });
            });
        });
    </script>
</body>
</html>
