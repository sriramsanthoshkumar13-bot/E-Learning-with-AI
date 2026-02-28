<?php
/**
 * Tamil Nadu Education Portal - Admin Textbooks Management
 */

require_once '../includes/config.php';
requireAdmin();

$db = (new Database())->getConnection();
$message = '';
$error = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $db->prepare("DELETE FROM textbooks WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = 'Textbook deleted successfully';
    } else {
        $error = 'Failed to delete textbook';
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if POST data is empty (happens when post_max_size is exceeded)
    if (empty($_POST) && $_SERVER['CONTENT_LENGTH'] > 0) {
        $maxSafeSize = ini_get('post_max_size');
        $error = "The uploaded file is too large. The server limit is $maxSafeSize. Please increase 'post_max_size' and 'upload_max_filesize' in your php.ini.";
    } else {
        $title = sanitize($_POST['title'] ?? '');
        $standard = sanitize($_POST['standard'] ?? '');
        $subject = sanitize($_POST['subject'] ?? '');
        $language = sanitize($_POST['language'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $id = isset($_POST['id']) ? intval($_POST['id']) : null;
        
        // File Upload Handling
        $uploadDir = '../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $filePath = $_POST['existing_file'] ?? '';
        $coverPath = $_POST['existing_cover'] ?? '';
        
        if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
            $fileName = time() . '_' . basename($_FILES['file']['name']);
            if (move_uploaded_file($_FILES['file']['tmp_name'], $uploadDir . $fileName)) {
                $filePath = 'uploads/' . $fileName;
            }
        }
        
        if (isset($_FILES['cover']) && $_FILES['cover']['error'] == 0) {
            $coverName = 'cover_' . time() . '_' . basename($_FILES['cover']['name']);
            if (move_uploaded_file($_FILES['cover']['tmp_name'], $uploadDir . $coverName)) {
                $coverPath = 'uploads/' . $coverName;
            }
        }
        
        if ($id) {
            // Update
            $stmt = $db->prepare("UPDATE textbooks SET title=?, standard=?, subject=?, language=?, description=?, file_path=?, cover_image=? WHERE id=?");
            if ($stmt->execute([$title, $standard, $subject, $language, $description, $filePath, $coverPath, $id])) {
                $message = 'Textbook updated successfully';
            } else {
                $error = 'Failed to update textbook';
            }
        } else {
            // Create
            if ($filePath) {
                $stmt = $db->prepare("INSERT INTO textbooks (title, standard, subject, language, description, file_path, cover_image) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$title, $standard, $subject, $language, $description, $filePath, $coverPath])) {
                    $message = 'Textbook added successfully';
                } else {
                    $error = 'Failed to add textbook';
                }
            } else {
                if (!$error) $error = 'Please upload a PDF file';
            }
        }
    }
}

// Pagination & Search
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$whereClause = '';
$params = [];

if ($search) {
    $whereClause = "WHERE title LIKE ? OR subject LIKE ?";
    $params = ["%$search%", "%$search%"];
}

$stmt = $db->prepare("SELECT COUNT(*) as count FROM textbooks $whereClause");
$stmt->execute($params);
$total = $stmt->fetch()['count'];
$totalPages = ceil($total / $limit);

$sql = "SELECT * FROM textbooks $whereClause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$textbooks = $stmt->fetchAll();

$pageTitle = 'Manage Textbooks';
$pageIcon = 'book';

require_once 'includes/header.php';
?>

<div class="content-card reveal">
    <div class="card-header">
        <h3 class="card-title">Textbook List</h3>
        <div style="display: flex; gap: 10px;">
            <div class="search-box" style="margin: 0; max-width: 200px;">
                <i class="fas fa-search"></i>
                <form action="" method="GET">
                    <input type="text" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
            </div>
            <button class="btn btn-primary" onclick="openModal()">
                <i class="fas fa-plus"></i> Add New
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
                    <th>Standard</th>
                    <th>Subject</th>
                    <th>Lang</th>
                    <th>Downloads</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($textbooks as $t): ?>
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <?php if ($t['cover_image']): ?>
                            <img src="../<?php echo htmlspecialchars($t['cover_image']); ?>" style="width: 30px; height: 40px; object-fit: cover;">
                            <?php else: ?>
                            <div style="width: 30px; height: 40px; background: #eee; display: flex; align-items: center; justify-content: center;"><i class="fas fa-book"></i></div>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($t['title']); ?>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($t['standard']); ?></td>
                    <td><?php echo htmlspecialchars($t['subject']); ?></td>
                    <td><?php echo ucfirst($t['language']); ?></td>
                    <td><?php echo $t['download_count']; ?></td>
                    <td>
                        <button class="action-btn edit" onclick='editBook(<?php echo json_encode($t); ?>)'>
                            <i class="fas fa-edit"></i>
                        </button>
                        <a href="?delete=<?php echo $t['id']; ?>" class="action-btn delete" onclick="return confirm('Delete this textbook?');">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if ($totalPages > 1): ?>
        <div style="display: flex; justify-content: center; padding: 20px; gap: 10px;">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" 
               class="btn <?php echo $i == $page ? 'btn-primary' : 'btn-outline'; ?>" 
               style="padding: 5px 10px; min-width: 30px; text-align: center;">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="bookModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalTitle"><i class="fas fa-book"></i> Add Textbook</h3>
            <button onclick="closeModal()" style="background: none; border: none; font-size: 18px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
            <input type="hidden" name="id" id="book_id">
            <input type="hidden" name="existing_file" id="existing_file">
            <input type="hidden" name="existing_cover" id="existing_cover">
            
            <div class="modal-body">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" id="title" class="form-control" required>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Standard</label>
                        <select name="standard" id="standard" class="form-control" required>
                            <option value="1st">1st Standard</option>
                            <option value="2nd">2nd Standard</option>
                            <option value="3rd">3rd Standard</option>
                            <option value="4th">4th Standard</option>
                            <option value="5th">5th Standard</option>
                            <option value="6th">6th Standard</option>
                            <option value="7th">7th Standard</option>
                            <option value="8th">8th Standard</option>
                            <option value="9th">9th Standard</option>
                            <option value="10th">10th Standard</option>
                            <option value="11th">11th Standard</option>
                            <option value="12th">12th Standard</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Language</label>
                        <select name="language" id="language" class="form-control">
                            <option value="tamil">Tamil</option>
                            <option value="english">English</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Subject</label>
                    <input type="text" name="subject" id="subject" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label>PDF File</label>
                    <input type="file" name="file" class="form-control" accept=".pdf">
                    <small id="file_help">Max <?php echo ini_get('post_max_size'); ?></small>
                </div>
                
                <div class="form-group">
                    <label>Cover Image</label>
                    <input type="file" name="cover" class="form-control" accept="image/*">
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-google" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('modalTitle').textContent = 'Add Textbook';
    document.getElementById('book_id').value = '';
    document.getElementById('title').value = '';
    document.getElementById('subject').value = '';
    document.getElementById('description').value = '';
    document.getElementById('bookModal').classList.add('active');
}

function editBook(book) {
    document.getElementById('modalTitle').textContent = 'Edit Textbook';
    document.getElementById('book_id').value = book.id;
    document.getElementById('title').value = book.title;
    document.getElementById('standard').value = book.standard;
    document.getElementById('language').value = book.language;
    document.getElementById('subject').value = book.subject;
    document.getElementById('description').value = book.description;
    
    document.getElementById('existing_file').value = book.file_path;
    document.getElementById('existing_cover').value = book.cover_image;
    
    document.getElementById('file_help').textContent = 'Leave empty to keep current file';
    
    document.getElementById('bookModal').classList.add('active');
}

function closeModal() {
    document.getElementById('bookModal').classList.remove('active');
}

function validateForm() {
    const fileInput = document.querySelector('input[name="file"]');
    const maxPostSizeStr = "<?php echo ini_get('post_max_size'); ?>";
    let maxPostSize = 40 * 1024 * 1024; // Default fallback
    
    // Parse PHP size (e.g., 100M, 40M)
    const match = maxPostSizeStr.match(/^(\d+)([KMG]?)$/i);
    if (match) {
        const value = parseInt(match[1]);
        const unit = match[2].toUpperCase();
        if (unit === 'K') maxPostSize = value * 1024;
        else if (unit === 'M') maxPostSize = value * 1024 * 1024;
        else if (unit === 'G') maxPostSize = value * 1024 * 1024 * 1024;
        else maxPostSize = value;
    }
    
    if (fileInput.files.length > 0) {
        const fileSize = fileInput.files[0].size;
        if (fileSize > maxPostSize) {
            alert("File is too large! Max allowed is " + maxPostSizeStr + ". Please increase server limits or use a smaller file.");
            return false;
        }
    }
    return true;
}
</script>

<?php require_once 'includes/footer.php'; ?>
