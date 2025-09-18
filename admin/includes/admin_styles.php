<?php
// Shared Admin Styles Component with Dynamic Theme Colors
// Get system settings for colors
global $db;
if (!isset($db)) {
    require_once __DIR__ . '/../../config/config.php';
    $database = new Database();
    $db = $database->getConnection();
}

$settings_query = "SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('primary_color', 'secondary_color')";
$settings_stmt = $db->prepare($settings_query);
$settings_stmt->execute();
$settings = [];
while ($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$primary_color = $settings['primary_color'] ?? '#667eea';
$secondary_color = $settings['secondary_color'] ?? '#764ba2';
?>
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
        transition: all 0.3s;
    }
    .sidebar .nav-link:hover, .sidebar .nav-link.active {
        color: white;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 8px;
    }
    .btn-primary {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        border: none;
    }
    .card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    .table th {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        color: white;
        border: none;
    }
    .progress-bar {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    }
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }
    .round-header {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        color: white;
        border-radius: 15px 15px 0 0;
        padding: 15px 20px;
    }
    .criteria-item {
        border-left: 4px solid var(--primary-color);
        background: #f8f9fa;
        padding: 10px;
        margin: 5px 0;
        border-radius: 0 10px 10px 0;
    }
</style>
