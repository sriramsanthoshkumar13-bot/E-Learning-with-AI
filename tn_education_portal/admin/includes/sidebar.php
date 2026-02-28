<?php
// Admin Sidebar
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar admin-sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-shield-alt"></i>
        </div>
        <h3>Admin Panel</h3>
        <p><?php echo APP_NAME; ?></p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="index.php" class="nav-item <?php echo $currentPage == 'index.php' ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        <a href="users.php" class="nav-item <?php echo $currentPage == 'users.php' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Users</span>
        </a>
        <a href="textbooks.php" class="nav-item <?php echo $currentPage == 'textbooks.php' ? 'active' : ''; ?>">
            <i class="fas fa-book"></i>
            <span>Textbooks</span>
        </a>
        <a href="exams.php" class="nav-item <?php echo $currentPage == 'exams.php' ? 'active' : ''; ?>">
            <i class="fas fa-file-alt"></i>
            <span>Exams</span>
        </a>
        <a href="notifications.php" class="nav-item <?php echo $currentPage == 'notifications.php' ? 'active' : ''; ?>">
            <i class="fas fa-bell"></i>
            <span>Notifications</span>
        </a>
        <a href="content.php" class="nav-item <?php echo $currentPage == 'content.php' ? 'active' : ''; ?>">
            <i class="fas fa-newspaper"></i>
            <span>Content</span>
        </a>

        <a href="videos.php" class="nav-item <?php echo $currentPage == 'videos.php' ? 'active' : ''; ?>">
            <i class="fab fa-youtube"></i>
            <span>Videos</span>
        </a>
        <a href="game.php" class="nav-item <?php echo $currentPage == 'game.php' ? 'active' : ''; ?>">
            <i class="fas fa-gamepad"></i>
            <span>Brain Break</span>
        </a>
    </nav>
    
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)); ?>
            </div>
            <div class="user-details">
                <h4><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></h4>
                <span class="admin-badge"><i class="fas fa-crown"></i> Admin</span>
            </div>
        </div>
        <a href="../api/logout.php" class="nav-item" style="margin-top: 15px; color: #e74c3c;">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>
