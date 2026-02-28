<?php
/**
 * Tamil Nadu Education Portal - Admin Videos Management
 * Manage YouTube study videos for students
 */

require_once '../includes/config.php';
requireAdmin();

$db = (new Database())->getConnection();
$message = '';
$error = '';

// Auto-create study_videos table if not exists
try {
    $db->exec("CREATE TABLE IF NOT EXISTS study_videos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        youtube_url VARCHAR(500) NOT NULL,
        category VARCHAR(100) DEFAULT 'General',
        subject VARCHAR(100) DEFAULT '',
        standard VARCHAR(20) DEFAULT '',
        description TEXT,
        thumbnail VARCHAR(500),
        status ENUM('active', 'inactive') DEFAULT 'active',
        views_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_category (category),
        INDEX idx_status (status)
    )");
} catch (PDOException $e) {
    // Table likely already exists
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $db->prepare("DELETE FROM study_videos WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = 'Video deleted successfully';
    } else {
        $error = 'Failed to delete video';
    }
}

// Handle Toggle Status
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $db->prepare("UPDATE study_videos SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$id]);
    $message = 'Video status updated';
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $youtubeUrl = sanitize($_POST['youtube_url']);
    $category = sanitize($_POST['category']);
    $subject = sanitize($_POST['subject']);
    $standard = sanitize($_POST['standard']);
    $description = sanitize($_POST['description']);
    $status = sanitize($_POST['status']);
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

    // Extract YouTube thumbnail
    $thumbnail = '';
    if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\s]+)/', $youtubeUrl, $matches)) {
        $thumbnail = 'https://img.youtube.com/vi/' . $matches[1] . '/mqdefault.jpg';
    }

    if (empty($title) || empty($youtubeUrl)) {
        $error = 'Title and YouTube URL are required';
    } else {
        if ($id) {
            $stmt = $db->prepare("UPDATE study_videos SET title=?, youtube_url=?, category=?, subject=?, standard=?, description=?, thumbnail=?, status=? WHERE id=?");
            if ($stmt->execute([$title, $youtubeUrl, $category, $subject, $standard, $description, $thumbnail, $status, $id])) {
                $message = 'Video updated successfully';
            } else {
                $error = 'Failed to update video';
            }
        } else {
            $stmt = $db->prepare("INSERT INTO study_videos (title, youtube_url, category, subject, standard, description, thumbnail, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$title, $youtubeUrl, $category, $subject, $standard, $description, $thumbnail, $status])) {
                $message = 'Video added successfully';
            } else {
                $error = 'Failed to add video';
            }
        }
    }
}

// Pagination & Search
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$catFilter = isset($_GET['cat']) ? sanitize($_GET['cat']) : '';
$whereClause = '';
$params = [];

if ($search) {
    $whereClause = " WHERE (title LIKE ? OR subject LIKE ? OR description LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}
if ($catFilter) {
    $whereClause .= ($whereClause ? ' AND' : ' WHERE') . " category = ?";
    $params[] = $catFilter;
}

$countSql = "SELECT COUNT(*) FROM study_videos" . $whereClause;
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalVideos = $stmt->fetchColumn();
$totalPages = ceil($totalVideos / $limit);

$sql = "SELECT * FROM study_videos" . $whereClause . " ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$videos = $stmt->fetchAll();

// Get categories for filter
$categories = $db->query("SELECT DISTINCT category FROM study_videos ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

// Stats
$totalAll = $db->query("SELECT COUNT(*) FROM study_videos")->fetchColumn();
$totalActiveVids = $db->query("SELECT COUNT(*) FROM study_videos WHERE status = 'active'")->fetchColumn();
$totalViews = $db->query("SELECT COALESCE(SUM(views_count), 0) FROM study_videos")->fetchColumn();

$pageTitle = 'Study Videos';
$pageIcon = 'video';
$pageSubtitle = 'Manage YouTube study videos';

require_once 'includes/header.php';
?>

<style>
    .video-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
        margin-top: 15px;
    }
    .video-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
    }
    .video-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    }
    .video-thumb {
        position: relative;
        width: 100%;
        aspect-ratio: 16/9;
        background: #1a1a2e;
        overflow: hidden;
    }
    .video-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .video-thumb .play-icon {
        position: absolute;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        width: 50px; height: 50px;
        background: rgba(255,0,0,0.85);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 18px;
        opacity: 0;
        transition: opacity 0.3s;
    }
    .video-card:hover .play-icon { opacity: 1; }
    .video-thumb .status-dot {
        position: absolute;
        top: 10px; right: 10px;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        color: white;
    }
    .status-dot.active { background: #27ae60; }
    .status-dot.inactive { background: #e74c3c; }
    .video-info {
        padding: 15px;
    }
    .video-info h4 {
        font-size: 14px;
        margin-bottom: 5px;
        color: #2c3e50;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .video-meta {
        display: flex;
        gap: 10px;
        font-size: 11px;
        color: #95a5a6;
        margin-bottom: 10px;
    }
    .video-meta span {
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .video-actions {
        display: flex;
        gap: 5px;
        border-top: 1px solid #f0f0f0;
        padding-top: 10px;
    }
    .video-actions .action-btn { font-size: 12px; }
    .no-thumb {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        color: rgba(255,255,255,0.3);
        font-size: 40px;
    }
</style>

<!-- Stats -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 25px;" class="reveal">
    <div class="stat-card admin">
        <div class="stat-icon"><i class="fas fa-video"></i></div>
        <div class="stat-value"><?php echo $totalAll; ?></div>
        <div class="stat-label">Total Videos</div>
    </div>
    <div class="stat-card admin">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-value"><?php echo $totalActiveVids; ?></div>
        <div class="stat-label">Active</div>
    </div>
    <div class="stat-card admin">
        <div class="stat-icon"><i class="fas fa-eye"></i></div>
        <div class="stat-value"><?php echo $totalViews; ?></div>
        <div class="stat-label">Total Views</div>
    </div>
</div>

<div class="content-card reveal">
    <div class="card-header">
        <h3 class="card-title"><i class="fab fa-youtube" style="color: #e74c3c;"></i> Study Videos</h3>
        <div style="display: flex; gap: 10px; align-items: center;">
            <div class="search-box" style="margin: 0; max-width: 180px;">
                <form method="GET" style="display: flex;">
                    <input type="text" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>" class="form-control" style="font-size: 13px; padding: 6px 10px;">
                </form>
            </div>
            <?php if (!empty($categories)): ?>
            <select onchange="window.location='?cat='+this.value" class="form-control" style="font-size: 13px; padding: 6px 10px; max-width: 140px;">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $catFilter === $cat ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat); ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <button class="btn btn-primary" onclick="openModal()">
                <i class="fas fa-plus"></i> Add Video
            </button>
        </div>
    </div>
    
    <?php if ($message): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card-body">
        <?php if (empty($videos)): ?>
        <div style="text-align: center; padding: 60px 20px; color: #7f8c8d;">
            <i class="fas fa-video" style="font-size: 50px; opacity: 0.2; margin-bottom: 15px; display: block;"></i>
            <p>No videos yet. Click "Add Video" to get started!</p>
        </div>
        <?php else: ?>
        <div class="video-grid">
            <?php foreach ($videos as $v): ?>
            <div class="video-card">
                <div class="video-thumb">
                    <?php if ($v['thumbnail']): ?>
                    <img src="<?php echo htmlspecialchars($v['thumbnail']); ?>" alt="<?php echo htmlspecialchars($v['title']); ?>">
                    <?php else: ?>
                    <div class="no-thumb"><i class="fab fa-youtube"></i></div>
                    <?php endif; ?>
                    <a href="<?php echo htmlspecialchars($v['youtube_url']); ?>" target="_blank" class="play-icon">
                        <i class="fas fa-play"></i>
                    </a>
                    <span class="status-dot <?php echo $v['status']; ?>"><?php echo ucfirst($v['status']); ?></span>
                </div>
                <div class="video-info">
                    <h4><?php echo htmlspecialchars($v['title']); ?></h4>
                    <div class="video-meta">
                        <span><i class="fas fa-folder"></i> <?php echo htmlspecialchars($v['category']); ?></span>
                        <?php if ($v['subject']): ?>
                        <span><i class="fas fa-book"></i> <?php echo htmlspecialchars($v['subject']); ?></span>
                        <?php endif; ?>
                        <?php if ($v['standard']): ?>
                        <span><i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($v['standard']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="video-actions">
                        <button class="action-btn edit" onclick='editVideo(<?php echo json_encode($v); ?>)' title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <a href="?toggle=<?php echo $v['id']; ?>" class="action-btn" style="background: <?php echo $v['status'] === 'active' ? '#27ae60' : '#e67e22'; ?>;" title="Toggle Status">
                            <i class="fas fa-<?php echo $v['status'] === 'active' ? 'eye' : 'eye-slash'; ?>"></i>
                        </a>
                        <a href="<?php echo htmlspecialchars($v['youtube_url']); ?>" target="_blank" class="action-btn" style="background: #e74c3c;" title="Watch on YouTube">
                            <i class="fab fa-youtube"></i>
                        </a>
                        <a href="?delete=<?php echo $v['id']; ?>" class="action-btn delete" onclick="return confirm('Delete this video?');" title="Delete">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($totalPages > 1): ?>
        <div style="display: flex; justify-content: center; padding: 20px; gap: 10px;">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&cat=<?php echo urlencode($catFilter); ?>" 
               class="btn <?php echo $page == $i ? 'btn-primary' : ''; ?>"
               style="padding: 5px 10px; min-width: 30px; text-align: center;">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="videoModal" class="modal-overlay">
    <div class="modal" style="max-width: 650px !important;">
        <div class="modal-header">
            <h3 id="modalTitle"><i class="fas fa-video"></i> Add Study Video</h3>
            <button onclick="closeModal()" style="background: none; border: none; font-size: 18px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="id" id="vid_id">
            
            <div class="modal-body" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>Video Title *</label>
                    <input type="text" name="title" id="vid_title" class="form-control" required placeholder="e.g. TNPSC Group 1 - Indian History">
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>YouTube URL *</label>
                    <input type="url" name="youtube_url" id="vid_url" class="form-control" required placeholder="https://www.youtube.com/watch?v=...">
                </div>
                
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" id="vid_category" class="form-control">
                        <option value="TNPSC">TNPSC</option>
                        <option value="UPSC">UPSC</option>
                        <option value="NEET">NEET</option>
                        <option value="JEE">JEE</option>
                        <option value="SSC">SSC</option>
                        <option value="Banking">Banking</option>
                        <option value="School">School</option>
                        <option value="General">General</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Subject</label>
                    <input type="text" name="subject" id="vid_subject" class="form-control" placeholder="e.g. Mathematics, Physics">
                </div>
                
                <div class="form-group">
                    <label>Standard / Level</label>
                    <input type="text" name="standard" id="vid_standard" class="form-control" placeholder="e.g. 10th, 12th, Graduate">
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="vid_status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>Description</label>
                    <textarea name="description" id="vid_description" class="form-control" rows="3" placeholder="Brief description of this video..."></textarea>
                </div>
            </div>
            
            <div class="modal-footer" style="display: flex; justify-content: flex-end; gap: 10px; padding: 20px 25px; border-top: 1px solid #eee;">
                <button type="button" class="btn" onclick="closeModal()" style="background: #eee; color: #333;">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Video</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('vid_id').value = '';
    document.getElementById('vid_title').value = '';
    document.getElementById('vid_url').value = '';
    document.getElementById('vid_category').value = 'TNPSC';
    document.getElementById('vid_subject').value = '';
    document.getElementById('vid_standard').value = '';
    document.getElementById('vid_status').value = 'active';
    document.getElementById('vid_description').value = '';
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-video"></i> Add Study Video';
    document.getElementById('videoModal').classList.add('active');
}

function editVideo(v) {
    document.getElementById('vid_id').value = v.id;
    document.getElementById('vid_title').value = v.title;
    document.getElementById('vid_url').value = v.youtube_url;
    document.getElementById('vid_category').value = v.category;
    document.getElementById('vid_subject').value = v.subject || '';
    document.getElementById('vid_standard').value = v.standard || '';
    document.getElementById('vid_status').value = v.status;
    document.getElementById('vid_description').value = v.description || '';
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Video';
    document.getElementById('videoModal').classList.add('active');
}

function closeModal() {
    document.getElementById('videoModal').classList.remove('active');
}

document.getElementById('videoModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});
</script>

<?php require_once 'includes/footer.php'; ?>
