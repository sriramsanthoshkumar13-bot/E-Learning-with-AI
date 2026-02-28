<?php
/**
 * Tamil Nadu Education Portal - Admin Content Management
 */

require_once '../includes/config.php';
requireAdmin();

$db = (new Database())->getConnection();
$message = '';
$error = '';

// Create content table if not exists
$db->exec("CREATE TABLE IF NOT EXISTS content_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255),
    category ENUM('article','news','announcement','tutorial','resource') DEFAULT 'article',
    content TEXT NOT NULL,
    excerpt VARCHAR(500),
    cover_image VARCHAR(255),
    author_id INT,
    status ENUM('draft','published','archived') DEFAULT 'draft',
    featured TINYINT(1) DEFAULT 0,
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
)");

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $db->prepare("DELETE FROM content_posts WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = 'Post deleted successfully';
    } else {
        $error = 'Failed to delete post';
    }
}

// Handle Toggle Featured
if (isset($_GET['toggle_featured'])) {
    $id = intval($_GET['toggle_featured']);
    $db->prepare("UPDATE content_posts SET featured = NOT featured WHERE id = ?")->execute([$id]);
    $message = 'Featured status updated';
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $category = sanitize($_POST['category']);
    $content = $_POST['content']; // Don't sanitize - allows HTML
    $excerpt = sanitize($_POST['excerpt']);
    $status = sanitize($_POST['status']);
    $featured = isset($_POST['featured']) ? 1 : 0;
    $id = isset($_POST['id']) ? intval($_POST['id']) : null;
    
    // Generate slug
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    
    // Handle cover image upload
    $uploadDir = '../uploads/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    
    $coverPath = $_POST['existing_cover'] ?? '';
    
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
        $coverName = 'content_' . time() . '_' . basename($_FILES['cover_image']['name']);
        if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $uploadDir . $coverName)) {
            $coverPath = 'uploads/' . $coverName;
        }
    }
    
    if ($id) {
        // Update
        $stmt = $db->prepare("UPDATE content_posts SET title=?, slug=?, category=?, content=?, excerpt=?, cover_image=?, status=?, featured=? WHERE id=?");
        if ($stmt->execute([$title, $slug, $category, $content, $excerpt, $coverPath, $status, $featured, $id])) {
            $message = 'Post updated successfully';
        } else {
            $error = 'Failed to update post';
        }
    } else {
        // Create
        $stmt = $db->prepare("INSERT INTO content_posts (title, slug, category, content, excerpt, cover_image, author_id, status, featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $slug, $category, $content, $excerpt, $coverPath, $_SESSION['user_id'], $status, $featured])) {
            $message = 'Post created successfully';
        } else {
            $error = 'Failed to create post';
        }
    }
}

// Pagination & Search
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$filterCat = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$whereClause = '';
$params = [];

$conditions = [];
if ($search) {
    $conditions[] = "(title LIKE ? OR excerpt LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filterCat) {
    $conditions[] = "category = ?";
    $params[] = $filterCat;
}
if ($conditions) {
    $whereClause = "WHERE " . implode(' AND ', $conditions);
}

$stmt = $db->prepare("SELECT COUNT(*) as count FROM content_posts $whereClause");
$stmt->execute($params);
$total = $stmt->fetch()['count'];
$totalPages = ceil($total / $limit);

$sql = "SELECT p.*, u.full_name as author_name FROM content_posts p LEFT JOIN users u ON p.author_id = u.id $whereClause ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

$pageTitle = 'Content Manager';
$pageIcon = 'newspaper';

require_once 'includes/header.php';
?>

<div class="content-card reveal">
    <div class="card-header">
        <h3 class="card-title">Content Posts</h3>
        <div style="display: flex; gap: 10px; align-items: center;">
            <div class="search-box" style="margin: 0; max-width: 180px;">
                <i class="fas fa-search"></i>
                <form action="" method="GET">
                    <input type="text" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
            </div>
            <select onchange="window.location='?category='+this.value" class="form-control" style="max-width: 140px; padding: 8px;">
                <option value="">All Categories</option>
                <option value="article" <?php echo $filterCat == 'article' ? 'selected' : ''; ?>>Articles</option>
                <option value="news" <?php echo $filterCat == 'news' ? 'selected' : ''; ?>>News</option>
                <option value="announcement" <?php echo $filterCat == 'announcement' ? 'selected' : ''; ?>>Announcements</option>
                <option value="tutorial" <?php echo $filterCat == 'tutorial' ? 'selected' : ''; ?>>Tutorials</option>
                <option value="resource" <?php echo $filterCat == 'resource' ? 'selected' : ''; ?>>Resources</option>
            </select>
            <button class="btn btn-primary" onclick="openModal()">
                <i class="fas fa-plus"></i> New Post
            </button>
        </div>
    </div>
    
    <?php if ($message): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card-body" style="padding: 0;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Author</th>
                    <th>Status</th>
                    <th>Views</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($posts)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px; color: #7f8c8d;">
                        <i class="fas fa-newspaper" style="font-size: 40px; margin-bottom: 10px; display: block; opacity: 0.3;"></i>
                        No posts yet. Click "New Post" to create one.
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($posts as $p): ?>
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <?php if ($p['cover_image']): ?>
                            <img src="../<?php echo htmlspecialchars($p['cover_image']); ?>" style="width: 40px; height: 30px; object-fit: cover; border-radius: 4px;">
                            <?php else: ?>
                            <div style="width: 40px; height: 30px; background: #eee; display: flex; align-items: center; justify-content: center; border-radius: 4px;"><i class="fas fa-image" style="color: #bbb;"></i></div>
                            <?php endif; ?>
                            <div>
                                <div style="font-weight: 600;"><?php echo htmlspecialchars($p['title']); ?></div>
                                <?php if ($p['featured']): ?>
                                <span style="font-size: 10px; color: #f39c12;"><i class="fas fa-star"></i> Featured</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><span style="background: rgba(52,152,219,0.1); color: #3498db; padding: 3px 10px; border-radius: 10px; font-size: 12px;"><?php echo ucfirst($p['category']); ?></span></td>
                    <td><?php echo htmlspecialchars($p['author_name'] ?? 'Unknown'); ?></td>
                    <td>
                        <span class="status-badge <?php echo $p['status'] == 'published' ? 'active' : ($p['status'] == 'draft' ? 'inactive' : 'banned'); ?>">
                            <?php echo ucfirst($p['status']); ?>
                        </span>
                    </td>
                    <td><?php echo number_format($p['views']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($p['created_at'])); ?></td>
                    <td>
                        <button class="action-btn edit" onclick='editPost(<?php echo json_encode($p); ?>)'>
                            <i class="fas fa-edit"></i>
                        </button>
                        <a href="?toggle_featured=<?php echo $p['id']; ?>" class="action-btn" style="background: rgba(243,156,18,0.1); color: #f39c12;" title="Toggle Featured">
                            <i class="fas fa-star"></i>
                        </a>
                        <a href="?delete=<?php echo $p['id']; ?>" class="action-btn delete" onclick="return confirm('Delete this post?');">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <?php if ($totalPages > 1): ?>
        <div style="display: flex; justify-content: center; padding: 20px; gap: 10px;">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($filterCat); ?>" 
               class="btn <?php echo $i == $page ? 'btn-primary' : 'btn-outline'; ?>" 
               style="padding: 5px 10px; min-width: 30px; text-align: center;">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Post Modal -->
<div id="postModal" class="modal-overlay">
    <div class="modal" style="max-width: 700px !important;">
        <div class="modal-header">
            <h3 id="modalTitle"><i class="fas fa-newspaper"></i> New Post</h3>
            <button onclick="closeModal()" style="background: none; border: none; font-size: 18px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" id="post_id">
            <input type="hidden" name="existing_cover" id="existing_cover">
            
            <div class="modal-body" style="max-height: 65vh;">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" id="post_title" class="form-control" required placeholder="Enter post title">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" id="post_category" class="form-control">
                            <option value="article">Article</option>
                            <option value="news">News</option>
                            <option value="announcement">Announcement</option>
                            <option value="tutorial">Tutorial</option>
                            <option value="resource">Resource</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="post_status" class="form-control">
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                    <div class="form-group" style="display: flex; align-items: center; padding-top: 25px;">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                            <input type="checkbox" name="featured" id="post_featured" value="1">
                            <i class="fas fa-star" style="color: #f39c12;"></i> Featured
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Excerpt (Short Description)</label>
                    <input type="text" name="excerpt" id="post_excerpt" class="form-control" placeholder="Brief summary of the post" maxlength="500">
                </div>
                
                <div class="form-group">
                    <label>Content</label>
                    <textarea name="content" id="post_content" class="form-control" rows="8" required placeholder="Write your post content here... HTML is supported."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Cover Image</label>
                    <input type="file" name="cover_image" class="form-control" accept="image/*">
                    <small id="cover_help">JPG, PNG, or GIF. Max 5MB</small>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-google" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Post</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-newspaper"></i> New Post';
    document.getElementById('post_id').value = '';
    document.getElementById('post_title').value = '';
    document.getElementById('post_category').value = 'article';
    document.getElementById('post_status').value = 'draft';
    document.getElementById('post_excerpt').value = '';
    document.getElementById('post_content').value = '';
    document.getElementById('post_featured').checked = false;
    document.getElementById('existing_cover').value = '';
    document.getElementById('cover_help').textContent = 'JPG, PNG, or GIF. Max 5MB';
    document.getElementById('postModal').classList.add('active');
}

function editPost(post) {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Post';
    document.getElementById('post_id').value = post.id;
    document.getElementById('post_title').value = post.title;
    document.getElementById('post_category').value = post.category;
    document.getElementById('post_status').value = post.status;
    document.getElementById('post_excerpt').value = post.excerpt || '';
    document.getElementById('post_content').value = post.content;
    document.getElementById('post_featured').checked = post.featured == 1;
    document.getElementById('existing_cover').value = post.cover_image || '';
    document.getElementById('cover_help').textContent = 'Leave empty to keep current image';
    document.getElementById('postModal').classList.add('active');
}

function closeModal() {
    document.getElementById('postModal').classList.remove('active');
}
</script>

<?php require_once 'includes/footer.php'; ?>
