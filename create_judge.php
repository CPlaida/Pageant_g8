<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/User.php';

echo "<h2>Judge Account Creation</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Create new judge user
    $user = new User($db);
    $user->username = 'judge1';
    $user->email = 'judge1@pageant.com';
    $user->password_hash = 'judge123'; // Will be hashed in register method
    $user->role = 'judge';
    $user->first_name = 'John';
    $user->last_name = 'Judge';
    $user->phone = '';
    $user->status = 'active';
    
    // Check if judge already exists
    if ($user->usernameExists('judge1')) {
        echo "<p style='color: orange;'>⚠️ Judge account already exists. Updating password...</p>";
        
        // Update existing judge password
        $password_hash = password_hash('judge123', PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET password_hash = :password_hash WHERE username = 'judge1'";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':password_hash', $password_hash);
        
        if ($update_stmt->execute()) {
            echo "<p style='color: green;'>✅ Judge password updated successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to update judge password</p>";
        }
    } else {
        if ($user->register()) {
            echo "<p style='color: green;'>✅ Judge account created successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create judge account</p>";
        }
    }
    
    echo "<h3>Judge Login Credentials:</h3>";
    echo "<p><strong>Username:</strong> judge1</p>";
    echo "<p><strong>Email:</strong> judge1@pageant.com</p>";
    echo "<p><strong>Password:</strong> judge123</p>";
    echo "<p><strong>Role:</strong> Judge</p>";
    echo "<p><a href='auth/login.php'>Go to Login Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
    echo "<p>Make sure XAMPP MySQL is running and the database exists.</p>";
}
?>
