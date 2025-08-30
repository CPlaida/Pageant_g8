<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Contestant.php';

require_role(['admin']);

$database = new Database();
$db = $database->getConnection();
$user = new User($db);
$contestant = new Contestant($db);

$errors = [];
$success_message = '';
$preview_data = [];
$upload_results = [];

// Handle file upload and processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        if (isset($_POST['action']) && $_POST['action'] === 'preview') {
            // Handle file upload for preview
            if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Please select a valid CSV file to upload.';
            } else {
                $file = $_FILES['csv_file'];
                $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                
                if (!in_array($file_extension, ['csv', 'txt'])) {
                    $errors[] = 'Please upload a CSV file (.csv or .txt extension).';
                } else {
                    // Process CSV file
                    $handle = fopen($file['tmp_name'], 'r');
                    if ($handle !== FALSE) {
                        $header = fgetcsv($handle); // Get header row
                        $row_count = 0;
                        
                        // Expected columns
                        $expected_columns = [
                            'first_name', 'last_name', 'email', 'phone', 'date_of_birth',
                            'address', 'city', 'state', 'zip_code', 'emergency_contact_name',
                            'emergency_contact_phone', 'height', 'weight', 'education',
                            'occupation', 'hobbies', 'special_talents', 'goals'
                        ];
                        
                        // Validate header
                        $header_valid = true;
                        $missing_columns = [];
                        foreach (['first_name', 'last_name', 'email', 'phone', 'date_of_birth', 'address', 'city', 'state', 'zip_code', 'emergency_contact_name', 'emergency_contact_phone'] as $required_col) {
                            if (!in_array($required_col, $header)) {
                                $missing_columns[] = $required_col;
                                $header_valid = false;
                            }
                        }
                        
                        if (!$header_valid) {
                            $errors[] = 'Missing required columns: ' . implode(', ', $missing_columns);
                        } else {
                            // Process data rows
                            while (($data = fgetcsv($handle)) !== FALSE && $row_count < 100) { // Limit preview to 100 rows
                                $row_count++;
                                $row_data = array_combine($header, $data);
                                
                                // Validate row data
                                $row_errors = [];
                                
                                // Required field validation
                                foreach (['first_name', 'last_name', 'email', 'phone', 'date_of_birth', 'address', 'city', 'state', 'zip_code', 'emergency_contact_name', 'emergency_contact_phone'] as $required_field) {
                                    if (empty($row_data[$required_field])) {
                                        $row_errors[] = "Missing $required_field";
                                    }
                                }
                                
                                // Email validation
                                if (!empty($row_data['email']) && !filter_var($row_data['email'], FILTER_VALIDATE_EMAIL)) {
                                    $row_errors[] = 'Invalid email format';
                                }
                                
                                // Date validation
                                if (!empty($row_data['date_of_birth'])) {
                                    $dob = DateTime::createFromFormat('Y-m-d', $row_data['date_of_birth']);
                                    if (!$dob) {
                                        $row_errors[] = 'Invalid date format (use YYYY-MM-DD)';
                                    } else {
                                        $age = $dob->diff(new DateTime())->y;
                                        if ($age < 16 || $age > 35) {
                                            $row_errors[] = 'Age must be between 16-35';
                                        }
                                    }
                                }
                                
                                // Check if email already exists
                                if (!empty($row_data['email'])) {
                                    $existing_user = $user->findByEmail($row_data['email']);
                                    if ($existing_user) {
                                        $row_errors[] = 'Email already exists in system';
                                    }
                                }
                                
                                $row_data['row_number'] = $row_count + 1; // +1 for header
                                $row_data['errors'] = $row_errors;
                                $row_data['valid'] = empty($row_errors);
                                
                                $preview_data[] = $row_data;
                            }
                            
                            if ($row_count === 0) {
                                $errors[] = 'No data rows found in the CSV file.';
                            }
                        }
                        
                        fclose($handle);
                    } else {
                        $errors[] = 'Unable to read the uploaded file.';
                    }
                }
            }
        } elseif (isset($_POST['action']) && $_POST['action'] === 'import') {
            // Handle actual import
            if (empty($_POST['import_data'])) {
                $errors[] = 'No data to import.';
            } else {
                $import_data = json_decode($_POST['import_data'], true);
                if (!$import_data) {
                    $errors[] = 'Invalid import data.';
                } else {
                    $success_count = 0;
                    $error_count = 0;
                    
                    foreach ($import_data as $row) {
                        if (!$row['valid']) {
                            $error_count++;
                            $upload_results[] = [
                                'row' => $row['row_number'],
                                'email' => $row['email'],
                                'status' => 'error',
                                'message' => 'Validation errors: ' . implode(', ', $row['errors'])
                            ];
                            continue;
                        }
                        
                        try {
                            $db->beginTransaction();
                            
                            // Create user account with generated password
                            $generated_password = bin2hex(random_bytes(8)); // Generate 16-character password
                            $user_data = [
                                'first_name' => trim($row['first_name']),
                                'last_name' => trim($row['last_name']),
                                'email' => trim($row['email']),
                                'password' => $generated_password,
                                'role' => 'contestant'
                            ];
                            
                            $user_id = $user->create($user_data);
                            
                            if ($user_id) {
                                // Create contestant profile
                                $contestant_data = [
                                    'user_id' => $user_id,
                                    'phone' => trim($row['phone']),
                                    'date_of_birth' => $row['date_of_birth'],
                                    'address' => trim($row['address']),
                                    'city' => trim($row['city']),
                                    'state' => trim($row['state']),
                                    'zip_code' => trim($row['zip_code']),
                                    'emergency_contact_name' => trim($row['emergency_contact_name']),
                                    'emergency_contact_phone' => trim($row['emergency_contact_phone']),
                                    'height' => !empty($row['height']) ? trim($row['height']) : null,
                                    'weight' => !empty($row['weight']) ? trim($row['weight']) : null,
                                    'education' => !empty($row['education']) ? trim($row['education']) : null,
                                    'occupation' => !empty($row['occupation']) ? trim($row['occupation']) : null,
                                    'hobbies' => !empty($row['hobbies']) ? trim($row['hobbies']) : null,
                                    'special_talents' => !empty($row['special_talents']) ? trim($row['special_talents']) : null,
                                    'goals' => !empty($row['goals']) ? trim($row['goals']) : null,
                                    'status' => 'approved' // Bulk uploaded contestants are auto-approved
                                ];
                                
                                $contestant_id = $contestant->create($contestant_data);
                                
                                if ($contestant_id) {
                                    $db->commit();
                                    $success_count++;
                                    $upload_results[] = [
                                        'row' => $row['row_number'],
                                        'email' => $row['email'],
                                        'status' => 'success',
                                        'message' => "Created successfully (Password: $generated_password)"
                                    ];
                                } else {
                                    $db->rollBack();
                                    $error_count++;
                                    $upload_results[] = [
                                        'row' => $row['row_number'],
                                        'email' => $row['email'],
                                        'status' => 'error',
                                        'message' => 'Failed to create contestant profile'
                                    ];
                                }
                            } else {
                                $db->rollBack();
                                $error_count++;
                                $upload_results[] = [
                                    'row' => $row['row_number'],
                                    'email' => $row['email'],
                                    'status' => 'error',
                                    'message' => 'Failed to create user account'
                                ];
                            }
                            
                        } catch (Exception $e) {
                            $db->rollBack();
                            $error_count++;
                            $upload_results[] = [
                                'row' => $row['row_number'],
                                'email' => $row['email'],
                                'status' => 'error',
                                'message' => 'Database error: ' . $e->getMessage()
                            ];
                        }
                    }
                    
                    $success_message = "Import completed! $success_count contestants created successfully, $error_count errors.";
                }
            }
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Upload Contestants - Pageant Management System</title>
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
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s;
        }
        .upload-area:hover {
            border-color: #667eea;
            background-color: #f8f9fa;
        }
        .upload-area.dragover {
            border-color: #667eea;
            background-color: #e7f3ff;
        }
        .preview-table {
            max-height: 400px;
            overflow-y: auto;
        }
        .row-valid {
            background-color: #f8fff9;
        }
        .row-invalid {
            background-color: #fff5f5;
        }
        .template-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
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
                        <i class="fas fa-cog fa-2x mb-2"></i>
                        <h4>Admin Panel</h4>
                        <small>Bulk Upload</small>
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
                            <i class="fas fa-trophy me-2"></i> Rounds
                        </a>
                        <a class="nav-link active" href="bulk_upload.php">
                            <i class="fas fa-upload me-2"></i> Bulk Upload
                        </a>
                        <a class="nav-link" href="announcements.php">
                            <i class="fas fa-bullhorn me-2"></i> Announcements
                        </a>
                        <a class="nav-link" href="reports.php">
                            <i class="fas fa-chart-bar me-2"></i> Reports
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
                        <h1>Bulk Upload Contestants</h1>
                        <a href="contestants.php" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Contestants
                        </a>
                    </div>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Errors:</strong>
                            <ul class="mb-0 mt-2">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success_message): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (empty($preview_data) && empty($upload_results)): ?>
                        <!-- Template Download Section -->
                        <div class="template-section">
                            <h5><i class="fas fa-download me-2"></i>Download Template</h5>
                            <p>Download the CSV template to ensure your data is formatted correctly:</p>
                            <a href="download_template.php" class="btn btn-success">
                                <i class="fas fa-file-csv me-2"></i>Download CSV Template
                            </a>
                            <div class="mt-3">
                                <small class="text-muted">
                                    <strong>Required columns:</strong> first_name, last_name, email, phone, date_of_birth, address, city, state, zip_code, emergency_contact_name, emergency_contact_phone<br>
                                    <strong>Optional columns:</strong> height, weight, education, occupation, hobbies, special_talents, goals<br>
                                    <strong>Date format:</strong> YYYY-MM-DD (e.g., 1995-06-15)
                                </small>
                            </div>
                        </div>
                        
                        <!-- Upload Section -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Upload CSV File</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <input type="hidden" name="action" value="preview">
                                    
                                    <div class="upload-area" id="uploadArea">
                                        <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                        <h5>Drop your CSV file here or click to browse</h5>
                                        <p class="text-muted">Supports .csv and .txt files (max 5MB)</p>
                                        <input type="file" name="csv_file" id="csvFile" class="d-none" accept=".csv,.txt" required>
                                        <button type="button" class="btn btn-primary" onclick="document.getElementById('csvFile').click()">
                                            <i class="fas fa-folder-open me-2"></i>Choose File
                                        </button>
                                    </div>
                                    
                                    <div class="mt-3" id="fileInfo" style="display: none;">
                                        <div class="alert alert-info">
                                            <i class="fas fa-file me-2"></i>
                                            <span id="fileName"></span>
                                            <button type="button" class="btn-close float-end" onclick="clearFile()"></button>
                                        </div>
                                    </div>
                                    
                                    <div class="text-center mt-4">
                                        <button type="submit" class="btn btn-primary btn-lg" id="previewBtn" disabled>
                                            <i class="fas fa-eye me-2"></i>Preview Data
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($preview_data)): ?>
                        <!-- Preview Section -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Data Preview</h5>
                                <div>
                                    <span class="badge bg-success me-2">
                                        <?php echo count(array_filter($preview_data, function($row) { return $row['valid']; })); ?> Valid
                                    </span>
                                    <span class="badge bg-danger">
                                        <?php echo count(array_filter($preview_data, function($row) { return !$row['valid']; })); ?> Invalid
                                    </span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="preview-table">
                                    <table class="table table-sm">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>Row</th>
                                                <th>Name</th>
                                                <th>Email</th>
                                                <th>Phone</th>
                                                <th>DOB</th>
                                                <th>City, State</th>
                                                <th>Status</th>
                                                <th>Errors</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($preview_data as $row): ?>
                                                <tr class="<?php echo $row['valid'] ? 'row-valid' : 'row-invalid'; ?>">
                                                    <td><?php echo $row['row_number']; ?></td>
                                                    <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['date_of_birth']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['city'] . ', ' . $row['state']); ?></td>
                                                    <td>
                                                        <?php if ($row['valid']): ?>
                                                            <span class="badge bg-success">Valid</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">Invalid</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($row['errors'])): ?>
                                                            <small class="text-danger"><?php echo implode(', ', $row['errors']); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div class="mt-4 d-flex justify-content-between">
                                    <a href="bulk_upload.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Upload Different File
                                    </a>
                                    
                                    <?php if (count(array_filter($preview_data, function($row) { return $row['valid']; })) > 0): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="action" value="import">
                                            <input type="hidden" name="import_data" value="<?php echo htmlspecialchars(json_encode($preview_data)); ?>">
                                            <button type="submit" class="btn btn-success btn-lg" 
                                                    onclick="return confirm('Are you sure you want to import the valid contestants? This will create user accounts with generated passwords.')">
                                                <i class="fas fa-upload me-2"></i>Import Valid Contestants
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($upload_results)): ?>
                        <!-- Results Section -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Import Results</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Row</th>
                                                <th>Email</th>
                                                <th>Status</th>
                                                <th>Message</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($upload_results as $result): ?>
                                                <tr>
                                                    <td><?php echo $result['row']; ?></td>
                                                    <td><?php echo htmlspecialchars($result['email']); ?></td>
                                                    <td>
                                                        <?php if ($result['status'] === 'success'): ?>
                                                            <span class="badge bg-success">Success</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">Error</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <small><?php echo htmlspecialchars($result['message']); ?></small>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div class="mt-4">
                                    <a href="bulk_upload.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Upload More Contestants
                                    </a>
                                    <a href="contestants.php" class="btn btn-outline-primary">
                                        <i class="fas fa-users me-2"></i>View All Contestants
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // File upload handling
        const uploadArea = document.getElementById('uploadArea');
        const csvFile = document.getElementById('csvFile');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const previewBtn = document.getElementById('previewBtn');
        
        // Drag and drop functionality
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                csvFile.files = files;
                showFileInfo(files[0]);
            }
        });
        
        // Click to upload
        uploadArea.addEventListener('click', () => {
            csvFile.click();
        });
        
        // File selection
        csvFile.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                showFileInfo(e.target.files[0]);
            }
        });
        
        function showFileInfo(file) {
            fileName.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
            fileInfo.style.display = 'block';
            previewBtn.disabled = false;
        }
        
        function clearFile() {
            csvFile.value = '';
            fileInfo.style.display = 'none';
            previewBtn.disabled = true;
        }
    </script>
</body>
</html>
