<?php
/**
 * Tamil Nadu Education Portal - Textbooks Page (Page 3)
 * Similar to tntextbooks.in - 1st to 12th Standard Books
 */

require_once '../includes/config.php';
requireLogin();

try {
    $db = (new Database())->getConnection();

    // Get filter parameters
    $standardFilter = isset($_GET['standard']) ? sanitize($_GET['standard']) : '';
    $subjectFilter = isset($_GET['subject']) ? sanitize($_GET['subject']) : '';
    $languageFilter = isset($_GET['language']) ? sanitize($_GET['language']) : '';

    // Build query
    $query = "SELECT * FROM textbooks WHERE 1=1";
    $params = [];

    if ($standardFilter) {
        $query .= " AND standard = ?";
        $params[] = $standardFilter;
    }
    if ($subjectFilter) {
        $query .= " AND subject = ?";
        $params[] = $subjectFilter;
    }
    if ($languageFilter) {
        $query .= " AND language = ?";
        $params[] = $languageFilter;
    }

    $query .= " ORDER BY standard, subject";

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $textbooks = $stmt->fetchAll();

    // Get unique standards and subjects for filters
    $standards = $db->query("SELECT DISTINCT standard FROM textbooks ORDER BY standard");
    $subjects = $db->query("SELECT DISTINCT subject FROM textbooks ORDER BY subject");

    // Get user data
    $user = getUserById($db, $_SESSION['user_id']);

    if (!$user) {
        session_destroy();
        header('Location: ../index.php?error=session_invalid');
        exit;
    }

} catch (PDOException $e) {
    error_log("Textbooks Page DB Error: " . $e->getMessage());
    header('Location: ../index.php?error=database_connection_refused');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Textbooks - <?php echo APP_NAME; ?></title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        /* Textbooks page specific styles */
        .standards-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: var(--tn-border-radius);
            box-shadow: var(--tn-shadow);
        }
        
        .standard-btn {
            padding: 12px 24px;
            border: 2px solid #e0e0e0;
            background: white;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            font-weight: 500;
            color: var(--tn-dark);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .standard-btn:hover,
        .standard-btn.active {
            border-color: var(--tn-primary);
            background: var(--tn-primary);
            color: white;
        }
        
        .standard-btn i {
            font-size: 16px;
        }
        
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
            padding: 20px;
            background: white;
            border-radius: var(--tn-border-radius);
            box-shadow: var(--tn-shadow);
            align-items: center;
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-group label {
            font-size: 13px;
            color: #7f8c8d;
            font-weight: 500;
        }
        
        .filter-select {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 13px;
            background: white;
            cursor: pointer;
            min-width: 150px;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: var(--tn-primary);
        }
        
        .textbook-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 25px;
        }
        
        .textbook-card {
            background: white;
            border-radius: var(--tn-border-radius);
            overflow: hidden;
            box-shadow: var(--tn-shadow);
            transition: all 0.3s ease;
        }
        
        .textbook-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--tn-shadow-hover);
        }
        
        .textbook-cover {
            height: 280px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .textbook-cover::before {
            content: attr(data-standard);
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--tn-gradient-primary);
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            z-index: 2;
        }
        
        .textbook-cover::after {
            content: attr(data-language);
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--tn-gradient-accent);
            color: white;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            z-index: 2;
        }
        
        .textbook-cover img {
            width: 75%;
            height: 80%;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s ease;
        }
        
        .textbook-card:hover .textbook-cover img {
            transform: scale(1.05);
        }
        
        .textbook-info {
            padding: 20px;
        }
        
        .textbook-subject {
            font-size: 11px;
            color: var(--tn-primary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }
        
        .textbook-title {
            font-size: 15px;
            color: var(--tn-dark);
            font-weight: 600;
            margin-bottom: 10px;
            line-height: 1.4;
            height: 42px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        
        .textbook-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .textbook-downloads {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .textbook-downloads i {
            color: var(--tn-success);
        }
        
        .textbook-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        
        .textbook-actions .btn {
            padding: 10px;
            font-size: 12px;
            border-radius: 8px;
        }
        
        .btn-read {
            background: var(--tn-gradient-primary);
            color: white;
        }
        
        .btn-download {
            background: #f8f9fa;
            color: var(--tn-dark);
            border: 2px solid #e0e0e0;
        }
        
        .btn-download:hover {
            background: var(--tn-gradient-success);
            color: white;
            border-color: transparent;
        }
        
        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: var(--tn-border-radius);
            box-shadow: var(--tn-shadow);
        }
        
        .no-results i {
            font-size: 64px;
            color: #e0e0e0;
            margin-bottom: 20px;
        }
        
        .no-results h3 {
            color: var(--tn-dark);
            margin-bottom: 10px;
        }
        
        .no-results p {
            color: #7f8c8d;
        }
        
        /* Standard colors */
        .std-1 .textbook-cover::before { background: linear-gradient(135deg, #e74c3c, #c0392b); }
        .std-2 .textbook-cover::before { background: linear-gradient(135deg, #e67e22, #d35400); }
        .std-3 .textbook-cover::before { background: linear-gradient(135deg, #f1c40f, #f39c12); }
        .std-4 .textbook-cover::before { background: linear-gradient(135deg, #27ae60, #2ecc71); }
        .std-5 .textbook-cover::before { background: linear-gradient(135deg, #1abc9c, #16a085); }
        .std-6 .textbook-cover::before { background: linear-gradient(135deg, #3498db, #2980b9); }
        .std-7 .textbook-cover::before { background: linear-gradient(135deg, #9b59b6, #8e44ad); }
        .std-8 .textbook-cover::before { background: linear-gradient(135deg, #34495e, #2c3e50); }
        .std-9 .textbook-cover::before { background: linear-gradient(135deg, #e91e63, #c2185b); }
        .std-10 .textbook-cover::before { background: linear-gradient(135deg, #673ab7, #512da8); }
        .std-11 .textbook-cover::before { background: linear-gradient(135deg, #3f51b5, #303f9f); }
        .std-12 .textbook-cover::before { background: linear-gradient(135deg, #009688, #00796b); }
    </style>
</head>
<body data-user-id="<?php echo $_SESSION['user_id']; ?>">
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
                <a href="dashboard.php" class="nav-item">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="textbooks.php" class="nav-item active">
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
                    <h2><i class="fas fa-book"></i> Tamil Nadu School Textbooks</h2>
                    <p>Samacheer Kalvi Books - Free Download & Read Online</p>
                </div>
                <div class="header-actions">
                    <button class="notification-btn" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                    </button>
                    <div class="user-info" style="background: transparent; padding: 0;">
                        <div class="user-avatar" style="width: 40px; height: 40px; font-size: 16px;">
                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Banner -->
            <div class="banner reveal" style="height: 200px; margin-bottom: 25px;">
                <img src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b?w=1200" alt="Textbooks">
                <div class="banner-overlay">
                    <div class="banner-content">
                        <h2>1st to 12th Standard Textbooks</h2>
                        <p>Access all Samacheer Kalvi books for free. Read online or download PDF.</p>
                    </div>
                </div>
            </div>
            
            <!-- Standards Navigation -->
            <div class="standards-nav reveal">
                <a href="textbooks.php" class="standard-btn <?php echo !$standardFilter ? 'active' : ''; ?>">
                    <i class="fas fa-th-large"></i> All Standards
                </a>
                <?php 
                $standards_list = ['1st','2nd','3rd','4th','5th','6th','7th','8th','9th','10th','11th','12th'];
                foreach ($standards_list as $std): ?>
                <a href="?standard=<?php echo $std; ?>" class="standard-btn <?php echo $standardFilter === $std ? 'active' : ''; ?>">
                    <i class="fas fa-book-open"></i> <?php echo $std; ?> Std
                </a>
                <?php endforeach; ?>
            </div>
            
            <!-- Filter Bar -->
            <div class="filter-bar reveal">
                <div class="filter-group">
                    <label><i class="fas fa-filter"></i> Filter by:</label>
                </div>
                <div class="filter-group">
                    <select class="filter-select" onchange="window.location.href='?<?php echo $standardFilter ? 'standard='.$standardFilter.'&' : ''; ?>subject='+this.value">
                        <option value="">All Subjects</option>
                        <?php while ($subject = $subjects->fetch()): ?>
                        <option value="<?php echo $subject['subject']; ?>" <?php echo $subjectFilter === $subject['subject'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($subject['subject']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <select class="filter-select" onchange="window.location.href='?<?php echo $standardFilter ? 'standard='.$standardFilter.'&' : ''; ?>language='+this.value">
                        <option value="">All Languages</option>
                        <option value="tamil" <?php echo $languageFilter === 'tamil' ? 'selected' : ''; ?>>Tamil</option>
                        <option value="english" <?php echo $languageFilter === 'english' ? 'selected' : ''; ?>>English</option>
                    </select>
                </div>
                <div class="filter-group" style="margin-left: auto;">
                    <div class="search-box" style="margin: 0;">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search books..." id="bookSearch" style="width: 250px;">
                    </div>
                </div>
            </div>
            
            <!-- Results Count -->
            <div style="margin-bottom: 20px; color: #7f8c8d;">
                <i class="fas fa-books"></i> Showing <strong><?php echo count($textbooks); ?></strong> textbooks
                <?php if ($standardFilter): ?> for <strong><?php echo $standardFilter; ?> Standard</strong><?php endif; ?>
            </div>
            
            <!-- Textbooks Grid -->
            <?php if (count($textbooks) > 0): ?>
            <div class="textbook-grid reveal" id="textbookGrid">
                <?php foreach ($textbooks as $book): 
                    $stdClass = 'std-' . preg_replace('/[^0-9]/', '', $book['standard']);
                ?>
                <div class="textbook-card <?php echo $stdClass; ?>" data-searchable="<?php echo htmlspecialchars($book['title'] . ' ' . $book['subject']); ?>">
                    <div class="textbook-cover" data-standard="<?php echo $book['standard']; ?>" data-language="<?php echo $book['language']; ?>">
                        <?php if ($book['cover_image'] && file_exists('../' . $book['cover_image'])): ?>
                        <img src="../<?php echo $book['cover_image']; ?>" alt="<?php echo htmlspecialchars($book['title']); ?>">
                        <?php else: ?>
                        <img src="https://via.placeholder.com/150x200/1a5276/ffffff?text=<?php echo urlencode($book['subject']); ?>" alt="<?php echo htmlspecialchars($book['title']); ?>">
                        <?php endif; ?>
                    </div>
                    <div class="textbook-info">
                        <div class="textbook-subject"><?php echo htmlspecialchars($book['subject']); ?></div>
                        <h4 class="textbook-title"><?php echo htmlspecialchars($book['title']); ?></h4>
                        <div class="textbook-meta">
                            <span class="textbook-downloads">
                                <i class="fas fa-download"></i> <?php echo number_format($book['download_count']); ?>
                            </span>
                        </div>
                        <div class="textbook-actions">
                            <button class="btn btn-read" onclick="readBook(<?php echo $book['id']; ?>)">
                                <i class="fas fa-eye"></i> Read
                            </button>
                            <button class="btn btn-download" onclick="downloadBook(<?php echo $book['id']; ?>)">
                                <i class="fas fa-download"></i> PDF
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-results reveal">
                <i class="fas fa-search"></i>
                <h3>No textbooks found</h3>
                <p>Try adjusting your filters or search for different keywords.</p>
                <a href="textbooks.php" class="btn-explore" style="margin-top: 20px; display: inline-flex;">
                    <i class="fas fa-undo"></i> Clear Filters
                </a>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Read Book Modal -->
    <div class="modal-overlay" id="readModal">
        <div class="modal" style="max-width: 90%; height: 90vh;">
            <div class="modal-header">
                <h3><i class="fas fa-book-open"></i> Read Book</h3>
                <button class="modal-close" onclick="closeReadModal()">&times;</button>
            </div>
            <div class="modal-body" style="padding: 0; height: calc(90vh - 130px);">
                <iframe id="bookReader" src="" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
            <div class="modal-footer">
                <button class="btn btn-download" onclick="downloadCurrentBook()">
                    <i class="fas fa-download"></i> Download PDF
                </button>
                <button class="modal-close btn" onclick="closeReadModal()" style="background: #f8f9fa;">Close</button>
            </div>
        </div>
    </div>
    
    <!-- Read Book Modal -->
    <div class="modal-overlay" id="readModal">
        <div class="modal" style="max-width: 90%; height: 90vh;">
            <div class="modal-header">
                <h3><i class="fas fa-book-open"></i> Read Book</h3>
                <button class="modal-close" onclick="closeReadModal()">&times;</button>
            </div>
            <div class="modal-body" style="padding: 0; height: calc(90vh - 130px);">
                <iframe id="bookReader" src="" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
            <div class="modal-footer">
                <button class="btn btn-download" onclick="downloadCurrentBook()">
                    <i class="fas fa-download"></i> Download PDF
                </button>
                <button class="modal-close btn" onclick="closeReadModal()" style="background: #f8f9fa;">Close</button>
            </div>
        </div>
    </div>
    
    <?php include '../includes/chatbox.php'; ?>
    <script src="../assets/js/main.js"></script>
    <script>
        let currentBookId = null;
        
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
        
        function readBook(bookId) {
            currentBookId = bookId;
            document.getElementById('bookReader').src = '../api/read-book.php?id=' + bookId;
            document.getElementById('readModal').classList.add('active');
        }
        
        function closeReadModal() {
            document.getElementById('readModal').classList.remove('active');
            document.getElementById('bookReader').src = '';
        }
        
        function downloadBook(bookId) {
            window.location.href = '../api/download-book.php?id=' + bookId;
        }
        
        function downloadCurrentBook() {
            if (currentBookId) {
                window.location.href = '../api/download-book.php?id=' + currentBookId;
            }
        }
        
        document.getElementById('bookSearch')?.addEventListener('input', function() {
            const term = this.value.toLowerCase();
            document.querySelectorAll('.textbook-card').forEach(card => {
                const text = card.dataset.searchable.toLowerCase();
                card.style.display = text.includes(term) ? '' : 'none';
            });
        });
    </script>
</body>
</html>
