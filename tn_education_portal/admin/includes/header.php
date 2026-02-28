<?php
// Admin Header
if (!isset($pageTitle)) $pageTitle = 'Admin Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    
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
        
        /* Table Actions */
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: none;
            color: white;
            cursor: pointer;
            transition: all 0.2s ease;
            margin: 0 2px;
        }
        
        .action-btn.edit { background: #3498db; }
        .action-btn.delete { background: #e74c3c; }
        .action-btn:hover { transform: scale(1.1); }
        
        /* Modal Styles consistent with main.js */
        .modal {
            max-width: 500px !important;
        }
    </style>
</head>
<body>
    <div class="dashboard-page">
        <?php include 'sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="top-header">
                <div class="header-title">
                    <h2><i class="fas fa-<?php echo $pageIcon ?? 'tachometer-alt'; ?>"></i> <?php echo $pageTitle; ?></h2>
                    <p><?php echo $pageSubtitle ?? 'Manage your portal'; ?></p>
                </div>
                <div class="header-actions">
                    <span style="color: #27ae60;"><i class="fas fa-circle" style="font-size: 10px;"></i> System Online</span>
                </div>
            </div>
