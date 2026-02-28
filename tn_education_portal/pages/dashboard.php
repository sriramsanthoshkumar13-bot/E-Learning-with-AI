<?php
/**
 * Tamil Nadu Education Portal - Dashboard (Page 2)
 * Education Profile with AI Chatbot and Friend Chat
 */

require_once '../includes/config.php';
requireLogin();

try {
    // Get user data
    $db = (new Database())->getConnection();
    $user = getUserById($db, $_SESSION['user_id']);

    if (!$user) {
        // User not found in DB but session exists (shouldn't happen often)
        session_destroy();
        header('Location: ../index.php?error=session_invalid');
        exit;
    }

    // Get education content
    $stmt = $db->query("SELECT * FROM education_content WHERE status = 'active' ORDER BY display_order");
    $educationContent = $stmt->fetchAll();

    // Get statistics
    $stats = [
        'textbooks' => $db->query("SELECT COUNT(*) as count FROM textbooks")->fetch()['count'],
        'exams' => $db->query("SELECT COUNT(*) as count FROM exams WHERE status = 'active'")->fetch()['count'],
        'online_users' => getOnlineUsersCount($db),
        'notifications' => getUnreadNotificationCount($db, $_SESSION['user_id'])
    ];

    // Update user session
    $stmt = $db->prepare("INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE last_activity = NOW(), is_online = 1");
    $stmt->execute([$_SESSION['user_id'], session_id(), $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown']);

} catch (PDOException $e) {
    // Redirect to login with a specific error if DB is down
    error_log("Dashboard DB Error: " . $e->getMessage());
    header('Location: ../index.php?error=database_connection_refused');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        /* Dashboard specific styles */
        .welcome-banner {
            background: var(--tn-gradient-primary);
            border-radius: var(--tn-border-radius);
            padding: 30px;
            color: white;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .welcome-banner h2 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .welcome-banner p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .quick-action-btn {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .quick-action-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-3px);
        }
        
        .quick-action-btn i {
            font-size: 24px;
            margin-bottom: 8px;
            display: block;
        }
        
        .quick-action-btn span {
            font-size: 12px;
        }
        
        /* Timeline specific */
        .exam-timeline {
            padding: 20px 0;
        }
        
        /* Responsive sidebar */
        .mobile-menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--tn-primary);
            color: white;
            border: none;
            cursor: pointer;
            font-size: 18px;
        }
        
        @media (max-width: 768px) {
            .mobile-menu-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding-top: 80px;
            }
        }
    </style>
</head>
<body data-user-id="<?php echo $_SESSION['user_id']; ?>">
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <div class="dashboard-page">
        <!-- Sidebar Navigation -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <img src="../assets/images/tn_logo.png" alt="Tamil Nadu Government Logo" style="width: 80%; height: 80%; object-fit: contain;">
                </div>
                <h3><?php echo APP_NAME; ?></h3>
                <p>Government of Tamil Nadu</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="textbooks.php" class="nav-item">
                    <i class="fas fa-book"></i>
                    <span>Textbooks</span>
                </a>
                <a href="exams.php" class="nav-item">
                    <i class="fas fa-file-alt"></i>
                    <span>Exams</span>
                </a>
                <a href="videos.php" class="nav-item">
                    <i class="fab fa-youtube"></i>
                    <span>Videos</span>
                </a>

                <a href="ai-tutor.php" class="nav-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Calendar</span>
                </a>
                <a href="quiz-pdf.php" class="nav-item">
                    <i class="fas fa-pen-fancy"></i>
                    <span>Quiz & PDF</span>
                </a>

                <?php if (isAdmin()): ?>
                <a href="../admin/index.php" class="nav-item">
                    <i class="fas fa-cog"></i>
                    <span>Admin Panel</span>
                </a>
                <?php endif; ?>
            </nav>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                        <p><?php echo ucfirst($user['role']); ?></p>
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
            <!-- Top Header -->
            <div class="top-header">
                <div class="header-title">
                    <h2><i class="fas fa-home"></i> Dashboard</h2>
                    <p>Welcome back! Here's your learning overview</p>
                </div>
                <div class="header-actions">
                    <button class="notification-btn" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                        <?php if ($stats['notifications'] > 0): ?>
                        <span class="notification-badge"><?php echo $stats['notifications']; ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="user-info" style="background: transparent; padding: 0;">
                        <div class="user-avatar" style="width: 40px; height: 40px; font-size: 16px;">
                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Notification Panel -->
            <div class="notification-panel" id="notificationPanel">
                <div class="notification-header">
                    <h4><i class="fas fa-bell"></i> Notifications</h4>
                    <a href="#" onclick="markAllRead()" style="font-size: 12px; color: var(--tn-primary);">Mark all read</a>
                </div>
                <div class="notification-list">
                    <p style="text-align: center; padding: 30px; color: #7f8c8d;">Loading notifications...</p>
                </div>
            </div>
            
            <!-- Welcome Banner -->
            <div class="welcome-banner reveal">
                <h2><i class="fas fa-hand-sparkles"></i> Vanakkam, <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?>!</h2>
                <p>Explore Tamil Nadu's comprehensive education resources from 1st to 12th standard and prepare for government exams.</p>
                <div class="quick-actions">
                    <a href="textbooks.php" class="quick-action-btn">
                        <i class="fas fa-book"></i>
                        <span>Textbooks</span>
                    </a>
                    <a href="exams.php" class="quick-action-btn">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Take Exam</span>
                    </a>
                    <a href="ai-tutor.php" class="quick-action-btn">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Calendar</span>
                    </a>

                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid reveal">
                <div class="stat-card primary">
                    <div class="stat-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['textbooks']; ?>+</div>
                    <div class="stat-label">Textbooks Available</div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> Free Access
                    </div>
                </div>
                <div class="stat-card success">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['exams']; ?></div>
                    <div class="stat-label">Government Exams</div>
                    <div class="stat-change positive">
                        <i class="fas fa-check"></i> Updated
                    </div>
                </div>
                <div class="stat-card warning">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['online_users']; ?></div>
                    <div class="stat-label">Students Online</div>
                    <div class="stat-change positive">
                        <i class="fas fa-circle" style="font-size: 8px; color: #27ae60;"></i> Live
                    </div>
                </div>
                <div class="stat-card info">
                    <div class="stat-icon">
                        <i class="fas fa-award"></i>
                    </div>
                    <div class="stat-value">100%</div>
                    <div class="stat-label">Free Resources</div>
                    <div class="stat-change positive">
                        <i class="fas fa-heart"></i> Govt Funded
                    </div>
                </div>
            </div>
            
            <!-- Education Levels Grid -->
            <div class="content-card reveal">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-graduation-cap"></i>
                        Tamil Nadu Education System
                    </h3>
                    <div class="search-box" style="margin: 0; max-width: 300px;">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search education levels..." id="eduSearch">
                    </div>
                </div>
                <div class="card-body">
                    <div class="edu-grid" id="eduGrid">
                        <?php foreach ($educationContent as $content): 
                            $subjects = json_decode($content['subjects'], true);
                            $features = json_decode($content['features'], true);
                        ?>
                        <div class="edu-card" data-searchable="<?php echo htmlspecialchars($content['title']); ?>">
                            <div class="edu-card-header <?php echo $content['color_class']; ?>">
                                <div class="edu-icon">
                                    <i class="fas <?php echo $content['icon']; ?>"></i>
                                </div>
                                <h3><?php echo htmlspecialchars($content['title']); ?></h3>
                                <p><?php echo htmlspecialchars($content['description']); ?></p>
                            </div>
                            <div class="edu-card-body">
                                <div class="subject-list">
                                    <?php foreach ($subjects as $subject): ?>
                                    <span class="subject-tag"><?php echo htmlspecialchars($subject); ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <ul class="feature-list">
                                    <?php foreach ($features as $feature): ?>
                                    <li><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($feature); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <div class="edu-card-footer">
                                <span style="font-size: 12px; color: #7f8c8d;">
                                    <i class="fas fa-book-open"></i> <?php echo count($subjects); ?> Subjects
                                </span>
                                <a href="textbooks.php?standard=<?php echo urlencode($content['standard_range']); ?>" class="btn-explore">
                                    Explore <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Tabs Section -->
            <div class="content-card reveal">
                <div class="tab-container">
                    <div class="tab-nav">
                        <button class="tab-btn active" data-tab="upcoming-exams">
                            <i class="fas fa-calendar-alt"></i> Upcoming Exams
                        </button>
                        <button class="tab-btn" data-tab="exam-timeline">
                            <i class="fas fa-stream"></i> Exam Timeline
                        </button>
                        <button class="tab-btn" data-tab="study-plan">
                            <i class="fas fa-tasks"></i> Study Plan
                        </button>
                    </div>
                    
                    <div class="tab-content active" id="upcoming-exams">
                        <?php
                        $stmt = $db->query("SELECT * FROM exams WHERE status = 'active' ORDER BY created_at DESC LIMIT 5");
                        $exams = $stmt->fetchAll();
                        ?>
                        <div class="accordion">
                            <?php foreach ($exams as $index => $exam): ?>
                            <div class="accordion-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                <div class="accordion-header">
                                    <h4>
                                        <i class="fas fa-certificate"></i>
                                        <?php echo htmlspecialchars($exam['exam_name']); ?>
                                        <span class="status-badge <?php echo $exam['exam_type']; ?>" style="margin-left: 10px; font-size: 10px;">
                                            <?php echo strtoupper(str_replace('_', ' ', $exam['exam_type'])); ?>
                                        </span>
                                    </h4>
                                    <i class="fas fa-chevron-down accordion-icon"></i>
                                </div>
                                <div class="accordion-body">
                                    <div class="accordion-content">
                                        <p><strong>Description:</strong> <?php echo htmlspecialchars($exam['description']); ?></p>
                                        <p><strong>Eligibility:</strong> <?php echo htmlspecialchars($exam['eligibility']); ?></p>
                                        <p><strong>Important Dates:</strong> <?php echo htmlspecialchars($exam['important_dates']); ?></p>
                                        <div style="margin-top: 15px;">
                                            <a href="<?php echo htmlspecialchars($exam['application_link']); ?>" target="_blank" class="btn-explore" style="display: inline-flex;">
                                                <i class="fas fa-external-link-alt"></i> Apply Now
                                            </a>
                                            <a href="exams.php?id=<?php echo $exam['id']; ?>" class="btn-explore" style="display: inline-flex; margin-left: 10px; background: var(--tn-gradient-success);">
                                                <i class="fas fa-info-circle"></i> Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="tab-content" id="exam-timeline">
                        <div class="exam-timeline">
                            <div class="timeline">
                                <div class="timeline-item">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <h4>TNPSC Group 4 - 2026</h4>
                                        <p>Notification Release: January 2026</p>
                                        <span class="notification-time">Apply Online</span>
                                    </div>
                                </div>
                                <div class="timeline-item">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <h4>SSLC Examination - 2026</h4>
                                        <p>March 2026 - Tamil Nadu State Board</p>
                                        <span class="notification-time">Hall Ticket Available</span>
                                    </div>
                                </div>
                                <div class="timeline-item">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <h4>HSC Examination - 2026</h4>
                                        <p>March/April 2026 - Higher Secondary</p>
                                        <span class="notification-time">Practical Exams Soon</span>
                                    </div>
                                </div>
                                <div class="timeline-item">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <h4>NEET 2026</h4>
                                        <p>May 2026 - Medical Entrance</p>
                                        <span class="notification-time">Registration Open</span>
                                    </div>
                                </div>
                                <div class="timeline-item">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-content">
                                        <h4>JEE Main 2026</h4>
                                        <p>Session 1: January | Session 2: April</p>
                                        <span class="notification-time">Apply Now</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="tab-content" id="study-plan">
                        <div style="text-align: center; padding: 40px;">
                            <i class="fas fa-clipboard-list" style="font-size: 64px; color: var(--tn-primary); margin-bottom: 20px;"></i>
                            <h3>Create Your Personalized Study Plan</h3>
                            <p style="color: #7f8c8d; margin: 15px 0;">Get AI-powered study recommendations based on your goals and schedule.</p>
                            <a href="ai-tutor.php?action=study-plan" class="btn-explore" style="display: inline-flex;">
                                <i class="fas fa-magic"></i> Generate Study Plan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Image Banner -->
            <div class="banner reveal">
                <img src="https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=1200" alt="Tamil Nadu Education">
                <div class="banner-overlay">
                    <div class="banner-content">
                        <h2>Shape Your Future</h2>
                        <p>Access free textbooks, practice exams, and AI-powered learning tools designed for Tamil Nadu students.</p>
                        <a href="textbooks.php" class="btn-explore" style="margin-top: 20px; display: inline-flex;">
                            <i class="fas fa-rocket"></i> Get Started
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- JavaScript -->
    <script src="../assets/js/main.js"></script>
    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) sidebar.classList.toggle('active');
        }

        // Search education levels
        document.getElementById('eduSearch')?.addEventListener('input', function() {
            const term = this.value.toLowerCase();
            document.querySelectorAll('.edu-card').forEach(card => {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(term) ? '' : 'none';
            });
        });

        function toggleNotifications() {
            document.getElementById('notificationPanel')?.classList.toggle('active');
            if (document.getElementById('notificationPanel')?.classList.contains('active')) {
                loadNotifications();
            }
        }
        
        function loadNotifications() {
            fetch('../api/get-notifications.php')
                .then(r => r.json())
                .then(data => {
                    const list = document.querySelector('.notification-list');
                    if (!list) return;
                    if (data.notifications.length === 0) {
                        list.innerHTML = '<p style="text-align: center; padding: 30px; color: #7f8c8d;">No new notifications</p>';
                        return;
                    }
                    list.innerHTML = data.notifications.map(n => `
                        <div class="notification-item ${n.is_read ? '' : 'unread'}" onclick="markAsRead(${n.id})">
                            <div class="notification-icon ${n.type}">
                                <i class="fas fa-${n.type === 'success' ? 'check' : n.type === 'warning' ? 'exclamation' : 'info'}-circle"></i>
                            </div>
                            <div class="notification-content">
                                <h5>${n.title}</h5>
                                <p>${n.message}</p>
                                <span>${n.created_at}</span>
                            </div>
                        </div>
                    `).join('');
                });
        }
        function markAsRead(id) {
            fetch('../api/mark-read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id })
            }).then(() => {
                loadNotifications();
                updateNotificationCount();
            });
        }

        function markAllRead() {
            fetch('../api/mark-read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ all: true })
            }).then(() => {
                loadNotifications();
                updateNotificationCount();
            });
        }

        function updateNotificationCount() {
            fetch('../api/notification-count.php')
                .then(r => r.json())
                .then(data => {
                    const badge = document.querySelector('.notification-badge');
                    if (badge) {
                        badge.textContent = data.count > 0 ? data.count : '';
                        badge.style.display = data.count > 0 ? 'block' : 'none';
                    }
                });
        }
    </script>

    <?php include '../includes/chatbox.php'; ?>
</body>
</html>
