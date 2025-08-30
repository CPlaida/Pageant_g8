<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Contestant.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'contestant') {
        header('Location: profile.php');
    } else {
        header('Location: ../auth/login.php');
    }
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user = new User($db);
$contestant = new Contestant($db);

$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        // Validate form data
        $required_fields = [
            'first_name' => 'First Name',
            'last_name' => 'Last Name',
            'email' => 'Email',
            'password' => 'Password',
            'confirm_password' => 'Confirm Password',
            'phone' => 'Phone Number',
            'date_of_birth' => 'Date of Birth',
            'address' => 'Address',
            'city' => 'City',
            'state' => 'State',
            'zip_code' => 'ZIP Code',
            'emergency_contact_name' => 'Emergency Contact Name',
            'emergency_contact_phone' => 'Emergency Contact Phone',
            'terms_accepted' => 'Terms and Conditions'
        ];
        
        foreach ($required_fields as $field => $label) {
            if (empty($_POST[$field])) {
                $errors[] = "$label is required.";
            }
        }
        
        // Validate email format
        if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        // Validate password
        if (!empty($_POST['password'])) {
            if (strlen($_POST['password']) < 8) {
                $errors[] = 'Password must be at least 8 characters long.';
            }
            if ($_POST['password'] !== $_POST['confirm_password']) {
                $errors[] = 'Passwords do not match.';
            }
        }
        
        // Validate phone number
        if (!empty($_POST['phone']) && !preg_match('/^[\d\s\-\+\(\)]+$/', $_POST['phone'])) {
            $errors[] = 'Please enter a valid phone number.';
        }
        
        // Validate date of birth
        if (!empty($_POST['date_of_birth'])) {
            $dob = DateTime::createFromFormat('Y-m-d', $_POST['date_of_birth']);
            if (!$dob) {
                $errors[] = 'Please enter a valid date of birth.';
            } else {
                $age = $dob->diff(new DateTime())->y;
                if ($age < 16) {
                    $errors[] = 'Contestants must be at least 16 years old.';
                } elseif ($age > 35) {
                    $errors[] = 'Contestants must be under 35 years old.';
                }
            }
        }
        
        // Check if email already exists
        if (!empty($_POST['email'])) {
            $existing_user = $user->findByEmail($_POST['email']);
            if ($existing_user) {
                $errors[] = 'An account with this email already exists.';
            }
        }
        
        // If no errors, create the user and contestant profile
        if (empty($errors)) {
            try {
                $db->beginTransaction();
                
                // Create user account
                $user_data = [
                    'first_name' => trim($_POST['first_name']),
                    'last_name' => trim($_POST['last_name']),
                    'email' => trim($_POST['email']),
                    'password' => $_POST['password'],
                    'role' => 'contestant'
                ];
                
                $user_id = $user->create($user_data);
                
                if ($user_id) {
                    // Create contestant profile
                    $contestant_data = [
                        'user_id' => $user_id,
                        'phone' => trim($_POST['phone']),
                        'date_of_birth' => $_POST['date_of_birth'],
                        'address' => trim($_POST['address']),
                        'city' => trim($_POST['city']),
                        'state' => trim($_POST['state']),
                        'zip_code' => trim($_POST['zip_code']),
                        'emergency_contact_name' => trim($_POST['emergency_contact_name']),
                        'emergency_contact_phone' => trim($_POST['emergency_contact_phone']),
                        'height' => !empty($_POST['height']) ? trim($_POST['height']) : null,
                        'weight' => !empty($_POST['weight']) ? trim($_POST['weight']) : null,
                        'education' => !empty($_POST['education']) ? trim($_POST['education']) : null,
                        'occupation' => !empty($_POST['occupation']) ? trim($_POST['occupation']) : null,
                        'hobbies' => !empty($_POST['hobbies']) ? trim($_POST['hobbies']) : null,
                        'special_talents' => !empty($_POST['special_talents']) ? trim($_POST['special_talents']) : null,
                        'goals' => !empty($_POST['goals']) ? trim($_POST['goals']) : null,
                        'status' => 'pending' // Pending admin approval
                    ];
                    
                    $contestant_id = $contestant->create($contestant_data);
                    
                    if ($contestant_id) {
                        $db->commit();
                        $success_message = 'Registration successful! Your application is pending approval. You will receive an email once approved.';
                        
                        // Clear form data
                        $_POST = [];
                    } else {
                        $db->rollBack();
                        $errors[] = 'Failed to create contestant profile. Please try again.';
                    }
                } else {
                    $db->rollBack();
                    $errors[] = 'Failed to create user account. Please try again.';
                }
                
            } catch (Exception $e) {
                $db->rollBack();
                error_log("Registration error: " . $e->getMessage());
                $errors[] = 'An error occurred during registration. Please try again.';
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
    <title>Contestant Registration - Pageant Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .registration-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem 0;
        }
        .registration-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .registration-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .form-section {
            border-left: 4px solid #28a745;
            padding-left: 1rem;
            margin-bottom: 2rem;
        }
        .form-section h5 {
            color: #28a745;
            margin-bottom: 1rem;
        }
        .form-control:focus {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
        .btn-register {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            padding: 12px 2rem;
            border-radius: 25px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        .required {
            color: #dc3545;
        }
        .age-info {
            background: #f8f9fa;
            border-left: 4px solid #17a2b8;
            padding: 1rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="registration-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="registration-card">
                        <div class="registration-header">
                            <i class="fas fa-crown fa-3x mb-3"></i>
                            <h2>Contestant Registration</h2>
                            <p class="mb-0">Join our pageant and showcase your talents!</p>
                        </div>
                        
                        <div class="p-4">
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Please correct the following errors:</strong>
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
                                <div class="text-center">
                                    <a href="../auth/login.php" class="btn btn-primary">
                                        <i class="fas fa-sign-in-alt me-2"></i>Login to Your Account
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="age-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Eligibility:</strong> Contestants must be between 16-35 years old to participate.
                                </div>
                                
                                <form method="POST" action="">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    
                                    <!-- Personal Information -->
                                    <div class="form-section">
                                        <h5><i class="fas fa-user me-2"></i>Personal Information</h5>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">First Name <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="first_name" 
                                                       value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Last Name <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="last_name" 
                                                       value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Email <span class="required">*</span></label>
                                                <input type="email" class="form-control" name="email" 
                                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Phone Number <span class="required">*</span></label>
                                                <input type="tel" class="form-control" name="phone" 
                                                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Date of Birth <span class="required">*</span></label>
                                                <input type="date" class="form-control" name="date_of_birth" 
                                                       value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>" required>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Height (optional)</label>
                                                <input type="text" class="form-control" name="height" 
                                                       placeholder="e.g., 5'6&quot;" value="<?php echo htmlspecialchars($_POST['height'] ?? ''); ?>">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Weight (optional)</label>
                                                <input type="text" class="form-control" name="weight" 
                                                       placeholder="e.g., 120 lbs" value="<?php echo htmlspecialchars($_POST['weight'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Account Security -->
                                    <div class="form-section">
                                        <h5><i class="fas fa-lock me-2"></i>Account Security</h5>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Password <span class="required">*</span></label>
                                                <input type="password" class="form-control" name="password" 
                                                       minlength="8" required>
                                                <small class="text-muted">Minimum 8 characters</small>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Confirm Password <span class="required">*</span></label>
                                                <input type="password" class="form-control" name="confirm_password" 
                                                       minlength="8" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Address Information -->
                                    <div class="form-section">
                                        <h5><i class="fas fa-map-marker-alt me-2"></i>Address Information</h5>
                                        <div class="mb-3">
                                            <label class="form-label">Street Address <span class="required">*</span></label>
                                            <input type="text" class="form-control" name="address" 
                                                   value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>" required>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">City <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="city" 
                                                       value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>" required>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">State <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="state" 
                                                       value="<?php echo htmlspecialchars($_POST['state'] ?? ''); ?>" required>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">ZIP Code <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="zip_code" 
                                                       value="<?php echo htmlspecialchars($_POST['zip_code'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Emergency Contact -->
                                    <div class="form-section">
                                        <h5><i class="fas fa-phone me-2"></i>Emergency Contact</h5>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Emergency Contact Name <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="emergency_contact_name" 
                                                       value="<?php echo htmlspecialchars($_POST['emergency_contact_name'] ?? ''); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Emergency Contact Phone <span class="required">*</span></label>
                                                <input type="tel" class="form-control" name="emergency_contact_phone" 
                                                       value="<?php echo htmlspecialchars($_POST['emergency_contact_phone'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Additional Information -->
                                    <div class="form-section">
                                        <h5><i class="fas fa-star me-2"></i>Additional Information (Optional)</h5>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Education</label>
                                                <input type="text" class="form-control" name="education" 
                                                       placeholder="e.g., Bachelor's Degree in..." value="<?php echo htmlspecialchars($_POST['education'] ?? ''); ?>">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Occupation</label>
                                                <input type="text" class="form-control" name="occupation" 
                                                       value="<?php echo htmlspecialchars($_POST['occupation'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Hobbies & Interests</label>
                                            <textarea class="form-control" name="hobbies" rows="2" 
                                                      placeholder="Tell us about your hobbies and interests..."><?php echo htmlspecialchars($_POST['hobbies'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Special Talents</label>
                                            <textarea class="form-control" name="special_talents" rows="2" 
                                                      placeholder="What special talents do you have?"><?php echo htmlspecialchars($_POST['special_talents'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Goals & Aspirations</label>
                                            <textarea class="form-control" name="goals" rows="3" 
                                                      placeholder="What are your goals and aspirations?"><?php echo htmlspecialchars($_POST['goals'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                    
                                    <!-- Terms and Conditions -->
                                    <div class="form-section">
                                        <h5><i class="fas fa-file-contract me-2"></i>Terms and Conditions</h5>
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" name="terms_accepted" value="1" 
                                                   <?php echo isset($_POST['terms_accepted']) ? 'checked' : ''; ?> required>
                                            <label class="form-check-label">
                                                I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a> 
                                                and understand that my application is subject to approval. <span class="required">*</span>
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="text-center">
                                        <button type="submit" class="btn btn-register btn-primary btn-lg">
                                            <i class="fas fa-user-plus me-2"></i>Register as Contestant
                                        </button>
                                    </div>
                                </form>
                                
                                <div class="text-center mt-4">
                                    <p>Already have an account? <a href="../auth/login.php">Login here</a></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Terms and Conditions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>Pageant Participation Agreement</h6>
                    <p>By registering for this pageant, you agree to the following terms:</p>
                    <ul>
                        <li>You meet the age requirements (16-35 years old)</li>
                        <li>All information provided is accurate and truthful</li>
                        <li>You consent to background checks if required</li>
                        <li>You agree to participate in all required events and activities</li>
                        <li>You understand that registration does not guarantee acceptance</li>
                        <li>You agree to maintain appropriate conduct throughout the competition</li>
                        <li>You consent to the use of your photos and videos for promotional purposes</li>
                        <li>You understand that decisions of judges are final</li>
                    </ul>
                    <p><strong>Privacy:</strong> Your personal information will be kept confidential and used only for pageant-related purposes.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password confirmation validation
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.querySelector('input[name="password"]');
            const confirmPassword = document.querySelector('input[name="confirm_password"]');
            
            function validatePassword() {
                if (password.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Passwords do not match');
                } else {
                    confirmPassword.setCustomValidity('');
                }
            }
            
            password.addEventListener('change', validatePassword);
            confirmPassword.addEventListener('keyup', validatePassword);
        });
    </script>
</body>
</html>
