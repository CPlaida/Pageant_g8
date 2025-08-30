<?php
// Simple script to create admin user
$host = "localhost";
$dbname = "pageant_system";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if admin exists
    $check = $pdo->prepare("SELECT id FROM users WHERE username = 'admin'");
    $check->execute();
    
    if ($check->rowCount() == 0) {
        // Create admin user
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, email, password_hash, role, first_name, last_name, status) 
                VALUES ('admin', 'admin@pageant.com', ?, 'admin', 'System', 'Administrator', 'active')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$admin_password]);
        echo "Admin created successfully!<br>";
    } else {
        // Update admin password
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $sql = "UPDATE users SET password_hash = ? WHERE username = 'admin'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$admin_password]);
        echo "Admin password updated!<br>";
    }
    
    echo "<strong>Login Credentials:</strong><br>";
    echo "Username: admin<br>";
    echo "Password: admin123<br>";
    echo "<a href='auth/login.php'>Go to Login</a>";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
