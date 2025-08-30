<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/User.php';

echo "<h2>Admin Account Setup</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if admin already exists
    $check_query = "SELECT id FROM users WHERE username = 'admin' OR email = 'admin@pageant.com'";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        // Update existing admin password
        $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET password_hash = :password_hash WHERE username = 'admin'";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':password_hash', $password_hash);
        
        if ($update_stmt->execute()) {
            echo "<p style='color: green;'>✅ Admin password updated successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to update admin password</p>";
        }
    } else {
        // Create new admin user
        $user = new User($db);
        $user->username = 'admin';
        $user->email = 'admin@pageant.com';
        $user->password_hash = 'admin123'; // Will be hashed in register method
        $user->role = 'admin';
        $user->first_name = 'System';
        $user->last_name = 'Administrator';
        $user->phone = '';
        $user->status = 'active';
        
        if ($user->register()) {
            echo "<p style='color: green;'>✅ Admin account created successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create admin account</p>";
        }
    }
    
    echo "<h3>Login Credentials:</h3>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Email:</strong> admin@pageant.com</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<p><a href='auth/login.php'>Go to Login Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
    echo "<p>Make sure XAMPP MySQL is running and the database exists.</p>";
}
?>
