<?php
/**
 * Tamil Nadu Education Portal - Study Videos Page
 * Students can watch YouTube study videos added by admin
 */

require_once '../includes/config.php';
requireLogin();

try {
    $db = (new Database())->getConnection();
    $user = getUserById($db, $_SESSION['user_id']);

    if (!$user) {
        session_destroy();
        header('Location: ../index.php?error=session_invalid');
        exit;
    }
} catch (PDOException $e) {
    error_log("Videos Page DB Error: " . $e->getMessage());
    header('Location: ../index.php?error=database_connection_refused');
    exit;
}

// Check if study_videos table exists, if not show empty state
$videos = [];
$categories = [];
$totalVideos = 0;
try {
    // Filters
    $search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
    $catFilter = isset($_GET['cat']) ? sanitize($_GET['cat']) : '';
    $whereClause = " WHERE status = 'active'";
    $params = [];

    if ($search) {
        $whereClause .= " AND (title LIKE ? OR subject LIKE ? OR description LIKE ?)";
        $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
    }
    if ($catFilter) {
        $whereClause .= " AND category = ?";
        $params[] = $catFilter;
    }

    $stmt = $db->prepare("SELECT COUNT(*) FROM study_videos" . $whereClause);
    $stmt->execute($params);
    $totalVideos = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT * FROM study_videos" . $whereClause . " ORDER BY created_at DESC");
    $stmt->execute($params);
    $videos = $stmt->fetchAll();

    $categories = $db->query("SELECT DISTINCT category FROM study_videos WHERE status = 'active' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    // Table doesn't exist yet
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Study Videos - <?php echo APP_NAME; ?></title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        .videos-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .videos-header h1 {
            font-size: 28px;
            color: var(--tn-dark);
            margin-bottom: 5px;
        }
        .videos-header p {
            color: #7f8c8d;
            font-size: 14px;
        }

        .filter-bar {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }
        .filter-btn {
            padding: 8px 18px;
            border: 2px solid #eee;
            border-radius: 25px;
            background: white;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            color: #555;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .filter-btn:hover { border-color: #e74c3c; color: #e74c3c; }
        .filter-btn.active { background: #e74c3c; color: white; border-color: #e74c3c; }

        .search-row {
            display: flex;
            justify-content: center;
            margin-bottom: 25px;
        }
        .search-row form {
            display: flex;
            max-width: 400px;
            width: 100%;
            gap: 8px;
        }
        .search-row input {
            flex: 1;
            padding: 10px 16px;
            border: 2px solid #eee;
            border-radius: 25px;
            font-size: 14px;
            outline: none;
            transition: border 0.2s;
        }
        .search-row input:focus { border-color: #e74c3c; }
        .search-row button {
            padding: 10px 20px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
        }

        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 22px;
        }
        .video-card {
            background: white;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .video-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
        }
        .video-thumb {
            position: relative;
            width: 100%;
            aspect-ratio: 16/9;
            background: #0f0f1a;
            overflow: hidden;
        }
        .video-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        .video-card:hover .video-thumb img {
            transform: scale(1.05);
        }
        .play-btn {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 60px; height: 60px;
            background: rgba(230, 33, 23, 0.9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 22px;
            opacity: 0;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(230, 33, 23, 0.4);
        }
        .play-btn i { margin-left: 3px; }
        .video-card:hover .play-btn { opacity: 1; }
        .video-thumb .cat-badge {
            position: absolute;
            top: 10px; left: 10px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            backdrop-filter: blur(5px);
        }
        .video-body {
            padding: 16px;
        }
        .video-body h3 {
            font-size: 15px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .video-body .desc {
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .video-tags {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .video-tags span {
            font-size: 11px;
            padding: 3px 10px;
            background: #f0f2f5;
            color: #555;
            border-radius: 15px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #95a5a6;
        }
        .empty-state i {
            font-size: 60px;
            opacity: 0.2;
            margin-bottom: 20px;
            display: block;
        }
        .empty-state h3 {
            font-size: 20px;
            color: #7f8c8d;
            margin-bottom: 8px;
        }

        /* Video Player Modal */
        .player-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.85);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(5px);
        }
        .player-overlay.active { display: flex; }
        .player-container {
            width: 90%;
            max-width: 900px;
            background: #000;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
            animation: scaleIn 0.3s ease;
        }
        @keyframes scaleIn {
            from { transform: scale(0.9); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        .player-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 18px;
            background: #111;
            color: white;
        }
        .player-header h4 {
            font-size: 14px;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 80%;
        }
        .player-close {
            background: none;
            border: none;
            color: #aaa;
            font-size: 22px;
            cursor: pointer;
            padding: 5px;
        }
        .player-close:hover { color: white; }
        .player-iframe {
            width: 100%;
            aspect-ratio: 16/9;
            border: none;
        }

        .video-count {
            text-align: center;
            margin-bottom: 15px;
            font-size: 13px;
            color: #95a5a6;
        }
    </style>
</head>
<body data-user-id="<?php echo $_SESSION['user_id']; ?>">
    <div class="dashboard-page">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <img src="../assets/images/tn_logo.png" alt="Tamil Nadu Government Logo" style="width: 80%; height: 80%; object-fit: contain;">
                </div>
                <h3><?php echo APP_NAME; ?></h3>
                <p>Government of Tamil Nadu</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">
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
                <a href="videos.php" class="nav-item active">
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
            <div class="top-header">
                <div class="header-title">
                    <h2><i class="fab fa-youtube" style="color: #e74c3c;"></i> Study Videos</h2>
                    <p>Watch educational videos to boost your preparation</p>
                </div>
                <div class="header-actions">
                    <div class="notification-btn" style="position: relative;">
                        <a href="#" style="color: var(--tn-dark);">
                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Search -->
            <div class="search-row reveal">
                <form method="GET">
                    <?php if ($catFilter): ?>
                    <input type="hidden" name="cat" value="<?php echo htmlspecialchars($catFilter); ?>">
                    <?php endif; ?>
                    <input type="text" name="search" placeholder="Search videos by title, subject..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
            </div>
            
            <!-- Category Filter -->
            <?php if (!empty($categories)): ?>
            <div class="filter-bar reveal">
                <a href="videos.php" class="filter-btn <?php echo !$catFilter ? 'active' : ''; ?>">All</a>
                <?php foreach ($categories as $cat): ?>
                <a href="?cat=<?php echo urlencode($cat); ?>" class="filter-btn <?php echo $catFilter === $cat ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat); ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="video-count reveal">
                <?php echo $totalVideos; ?> video<?php echo $totalVideos !== 1 ? 's' : ''; ?> available
            </div>

            <!-- Video Grid -->
            <?php if (empty($videos)): ?>
            <div class="empty-state reveal">
                <i class="fab fa-youtube"></i>
                <h3>No videos yet</h3>
                <p>Study videos will appear here once added by the admin.</p>
            </div>
            <?php else: ?>
            <div class="video-grid reveal">
                <?php foreach ($videos as $v): 
                    // Get embed URL
                    $embedUrl = '';
                    if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\s]+)/', $v['youtube_url'], $m)) {
                        $embedUrl = 'https://www.youtube.com/embed/' . $m[1];
                    }
                ?>
                <div class="video-card" onclick="playVideo('<?php echo htmlspecialchars($embedUrl ?: $v['youtube_url']); ?>', '<?php echo htmlspecialchars(addslashes($v['title'])); ?>')">
                    <div class="video-thumb">
                        <?php if ($v['thumbnail']): ?>
                        <img src="<?php echo htmlspecialchars($v['thumbnail']); ?>" alt="<?php echo htmlspecialchars($v['title']); ?>">
                        <?php else: ?>
                        <div style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; color: rgba(255,255,255,0.2); font-size: 50px;">
                            <i class="fab fa-youtube"></i>
                        </div>
                        <?php endif; ?>
                        <div class="play-btn"><i class="fas fa-play"></i></div>
                        <span class="cat-badge"><?php echo htmlspecialchars($v['category']); ?></span>
                    </div>
                    <div class="video-body">
                        <h3><?php echo htmlspecialchars($v['title']); ?></h3>
                        <?php if ($v['description']): ?>
                        <p class="desc"><?php echo htmlspecialchars($v['description']); ?></p>
                        <?php endif; ?>
                        <div class="video-tags">
                            <?php if ($v['subject']): ?>
                            <span><i class="fas fa-book"></i> <?php echo htmlspecialchars($v['subject']); ?></span>
                            <?php endif; ?>
                            <?php if ($v['standard']): ?>
                            <span><i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($v['standard']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Video Player Modal -->
    <div class="player-overlay" id="playerOverlay">
        <div class="player-container">
            <div class="player-header">
                <h4 id="playerTitle">Video</h4>
                <button class="player-close" onclick="closePlayer()">&times;</button>
            </div>
            <iframe id="playerFrame" class="player-iframe" src="" allowfullscreen allow="autoplay; encrypted-media"></iframe>
        </div>
    </div>
    <script src="../assets/js/main.js"></script>
    <script>
    function playVideo(url, title) {
        document.getElementById('playerTitle').textContent = title;
        document.getElementById('playerFrame').src = url + '?autoplay=1';
        document.getElementById('playerOverlay').classList.add('active');
    }

    function closePlayer() {
        document.getElementById('playerFrame').src = '';
        document.getElementById('playerOverlay').classList.remove('active');
    }

    document.getElementById('playerOverlay').addEventListener('click', function(e) {
        if (e.target === this) closePlayer();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closePlayer();
    });
    </script>

    <?php include '../includes/chatbox.php'; ?>
    <script src="../assets/js/main.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
    </script>
</body>
</html>
