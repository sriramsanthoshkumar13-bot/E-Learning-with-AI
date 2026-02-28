<?php
/**
 * Tamil Nadu Education Portal - Admin Panel
 */

require_once '../includes/config.php';
requireAdmin();

$db = (new Database())->getConnection();

// Get statistics
$stats = [
    'total_users' => $db->query("SELECT COUNT(*) as count FROM users")->fetch()['count'],
    'active_users' => $db->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch()['count'],
    'today_logins' => $db->query("SELECT COUNT(*) as count FROM users WHERE DATE(last_login) = CURDATE()")->fetch()['count'],
    'total_textbooks' => $db->query("SELECT COUNT(*) as count FROM textbooks")->fetch()['count'],
    'total_exams' => $db->query("SELECT COUNT(*) as count FROM exams")->fetch()['count'],
    'online_users' => getOnlineUsersCount($db)
];

// Get recent users
$recentUsers = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10")->fetchAll();

// Get recent activity
$recentActivity = $db->query("SELECT a.*, u.full_name FROM activity_logs a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 10")->fetchAll();

$user = getUserById($db, $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?php echo APP_NAME; ?></title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        .admin-badge {
            background: linear-gradient(135deg, #f39c12, #e74c3c);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .admin-sidebar {
            background: linear-gradient(180deg, #2c3e50 0%, #1a252f 100%);
        }
        
        .stat-card.admin {
            border-left: 4px solid #e74c3c;
        }
        
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .quick-action-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
        }
        
        .quick-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .quick-action-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 24px;
        }
        
        .quick-action-card.users .quick-action-icon { background: rgba(52, 152, 219, 0.1); color: #3498db; }
        .quick-action-card.books .quick-action-icon { background: rgba(39, 174, 96, 0.1); color: #27ae60; }
        .quick-action-card.exams .quick-action-icon { background: rgba(243, 156, 18, 0.1); color: #f39c12; }
        .quick-action-card.content .quick-action-icon { background: rgba(155, 89, 182, 0.1); color: #9b59b6; }
        
        .quick-action-card h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .quick-action-card p {
            font-size: 12px;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class="dashboard-page">
        <!-- Admin Sidebar -->
        <aside class="sidebar admin-sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3>Admin Panel</h3>
                <p><?php echo APP_NAME; ?></p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="users.php" class="nav-item">
                    <i class="fas fa-users"></i>
                    <span>Users</span>
                </a>
                <a href="textbooks.php" class="nav-item">
                    <i class="fas fa-book"></i>
                    <span>Textbooks</span>
                </a>
                <a href="exams.php" class="nav-item">
                    <i class="fas fa-file-alt"></i>
                    <span>Exams</span>
                </a>
                <a href="notifications.php" class="nav-item">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </a>
                <a href="game.php" class="nav-item">
                    <i class="fas fa-gamepad"></i>
                    <span>Brain Break</span>
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                        <span class="admin-badge"><i class="fas fa-crown"></i> Admin</span>
                    </div>
                </div>
                <a href="../api/logout.php" class="nav-item" style="margin-top: 15px; color: #e74c3c;">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="top-header">
                <div class="header-title">
                    <h2><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h2>
                    <p>Manage your education portal</p>
                </div>
                <div class="header-actions">
                    <span style="color: #27ae60;"><i class="fas fa-circle" style="font-size: 10px;"></i> System Online</span>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="quick-actions-grid reveal">
                <a href="users.php" class="quick-action-card users">
                    <div class="quick-action-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h4>Manage Users</h4>
                    <p>Add, edit, or remove users</p>
                </a>
                <a href="textbooks.php" class="quick-action-card books">
                    <div class="quick-action-icon">
                        <i class="fas fa-book-medical"></i>
                    </div>
                    <h4>Add Textbook</h4>
                    <p>Upload new textbooks</p>
                </a>
                <a href="exams.php" class="quick-action-card exams">
                    <div class="quick-action-icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <h4>Add Exam</h4>
                    <p>Create new exam entries</p>
                </a>
                <a href="notifications.php" class="quick-action-card content">
                    <div class="quick-action-icon">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <h4>Send Notification</h4>
                    <p>Broadcast to all users</p>
                </a>

            </div>
            
            <!-- Statistics -->
            <div class="stats-grid reveal">
                <div class="stat-card admin">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card admin">
                    <div class="stat-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['active_users']; ?></div>
                    <div class="stat-label">Active Users</div>
                </div>
                <div class="stat-card admin">
                    <div class="stat-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['total_textbooks']; ?></div>
                    <div class="stat-label">Textbooks</div>
                </div>
                <div class="stat-card admin">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['total_exams']; ?></div>
                    <div class="stat-label">Exams</div>
                </div>
                <div class="stat-card admin">
                    <div class="stat-icon">
                        <i class="fas fa-signal"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['online_users']; ?></div>
                    <div class="stat-label">Online Now</div>
                </div>
                <div class="stat-card admin">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['today_logins']; ?></div>
                    <div class="stat-label">Logins Today</div>
                </div>

            </div>
            
            <!-- Recent Users & Activity -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 25px;">
                <div class="content-card reveal">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-users"></i> Recent Users</h3>
                        <a href="users.php" style="font-size: 13px; color: var(--tn-primary);">View All</a>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentUsers as $u): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                                    <td><?php echo ucfirst($u['role']); ?></td>
                                    <td><span class="status-badge <?php echo $u['status']; ?>"><?php echo ucfirst($u['status']); ?></span></td>
                                    <td><?php echo date('M d', strtotime($u['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="content-card reveal">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-history"></i> Recent Activity</h3>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentActivity as $activity): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($activity['full_name'] ?? 'System'); ?></td>
                                    <td><?php echo str_replace('_', ' ', $activity['action']); ?></td>
                                    <td><?php echo date('H:i', strtotime($activity['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
