<?php
// Admin Sidebar Component
// Usage: include this file in admin pages and pass $current_page variable
?>
<div class="col-md-3 col-lg-2 px-0">
    <div class="sidebar p-3">
        <div class="text-center mb-4">
            <i class="fas fa-crown fa-2x mb-2"></i>
            <h4>Admin Panel</h4>
            <small>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></small>
        </div>
        
        <nav class="nav flex-column">
            <a class="nav-link <?php echo ($current_page === 'dashboard') ? 'active' : ''; ?>" href="dashboard.php">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
            <a class="nav-link <?php echo ($current_page === 'contestants') ? 'active' : ''; ?>" href="contestants.php">
                <i class="fas fa-users me-2"></i> Contestants
            </a>
            <a class="nav-link <?php echo ($current_page === 'judges') ? 'active' : ''; ?>" href="judges.php">
                <i class="fas fa-gavel me-2"></i> Judges
            </a>
            <a class="nav-link <?php echo ($current_page === 'rounds') ? 'active' : ''; ?>" href="rounds.php">
                <i class="fas fa-trophy me-2"></i> Rounds & Criteria
            </a>
            <a class="nav-link <?php echo ($current_page === 'results') ? 'active' : ''; ?>" href="results.php">
                <i class="fas fa-chart-line me-2"></i> Results & Rankings
            </a>
            <a class="nav-link" href="../auth/logout.php">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
        </nav>
    </div>
</div>
