<?php
/**
 * Tamil Nadu Education Portal - Admin Exams Management
 */

require_once '../includes/config.php';
requireAdmin();

$db = (new Database())->getConnection();
$message = '';
$error = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $db->prepare("DELETE FROM exams WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = 'Exam deleted successfully';
    } else {
        $error = 'Failed to delete exam';
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $examName = sanitize($_POST['exam_name']);
    $examType = sanitize($_POST['exam_type']);
    $description = sanitize($_POST['description']);
    $eligibility = sanitize($_POST['eligibility']);
    $syllabus = sanitize($_POST['syllabus']);
    $dates = sanitize($_POST['important_dates']);
    $link = filter_var($_POST['application_link'], FILTER_SANITIZE_URL);
    $video = filter_var($_POST['video_url'], FILTER_SANITIZE_URL);
    $status = sanitize($_POST['status']);
    
    $id = isset($_POST['id']) ? intval($_POST['id']) : null;
    
    if ($id) {
        $stmt = $db->prepare("UPDATE exams SET exam_name=?, exam_type=?, description=?, eligibility=?, syllabus=?, important_dates=?, application_link=?, video_url=?, status=? WHERE id=?");
        if ($stmt->execute([$examName, $examType, $description, $eligibility, $syllabus, $dates, $link, $video, $status, $id])) {
            $message = 'Exam updated successfully';
        } else {
            $error = 'Failed to update exam';
        }
    } else {
        $stmt = $db->prepare("INSERT INTO exams (exam_name, exam_type, description, eligibility, syllabus, important_dates, application_link, video_url, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$examName, $examType, $description, $eligibility, $syllabus, $dates, $link, $video, $status])) {
            $message = 'Exam added successfully';
        } else {
            $error = 'Failed to add exam';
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
    $whereClause = "WHERE exam_name LIKE ? OR description LIKE ?";
    $params = ["%$search%", "%$search%"];
}

$stmt = $db->prepare("SELECT COUNT(*) as count FROM exams $whereClause");
$stmt->execute($params);
$total = $stmt->fetch()['count'];
$totalPages = ceil($total / $limit);

$sql = "SELECT * FROM exams $whereClause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$exams = $stmt->fetchAll();

$pageTitle = 'Manage Exams';
$pageIcon = 'file-alt';

require_once 'includes/header.php';
?>

<div class="content-card reveal">
    <div class="card-header">
        <h3 class="card-title">Exam List</h3>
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
                    <th>Exam Name</th>
                    <th>Type</th>
                    <th>Eligibility</th>
                    <th>Dates</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($exams as $e): ?>
                <tr>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($e['exam_name']); ?></div>
                        <?php if ($e['application_link']): ?>
                        <a href="<?php echo htmlspecialchars($e['application_link']); ?>" target="_blank" style="font-size: 11px; color: var(--tn-primary);"><i class="fas fa-external-link-alt"></i> Apply Link</a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="status-badge <?php echo $e['exam_type']; ?>">
                            <?php echo strtoupper(str_replace('_', ' ', $e['exam_type'])); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars(substr($e['eligibility'], 0, 50)) . '...'; ?></td>
                    <td><?php echo htmlspecialchars(substr($e['important_dates'], 0, 30)) . '...'; ?></td>
                    <td><span class="status-badge <?php echo $e['status']; ?>"><?php echo ucfirst($e['status']); ?></span></td>
                    <td>
                        <button class="action-btn edit" onclick='editExam(<?php echo json_encode($e); ?>)'>
                            <i class="fas fa-edit"></i>
                        </button>
                        <a href="?delete=<?php echo $e['id']; ?>" class="action-btn delete" onclick="return confirm('Delete this exam?');">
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
<div id="examModal" class="modal-overlay">
    <div class="modal" style="max-width: 700px !important;">
        <div class="modal-header">
            <h3 id="modalTitle"><i class="fas fa-file-alt"></i> Add Exam</h3>
            <button onclick="closeModal()" style="background: none; border: none; font-size: 18px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="id" id="exam_id">
            
            <div class="modal-body" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div style="grid-column: 1 / -1;">
                    <div class="form-group">
                        <label>Exam Name</label>
                        <input type="text" name="exam_name" id="exam_name" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Exam Type</label>
                    <select name="exam_type" id="exam_type" class="form-control" required>
                        <option value="tn_government">TN Government</option>
                        <option value="state_government">State/National</option>
                        <option value="entrance">Entrance Exam</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                
                <div style="grid-column: 1 / -1;">
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" id="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Eligibility</label>
                    <textarea name="eligibility" id="eligibility" class="form-control" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Syllabus</label>
                    <textarea name="syllabus" id="syllabus" class="form-control" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Important Dates</label>
                    <input type="text" name="important_dates" id="important_dates" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Application Link</label>
                    <input type="url" name="application_link" id="application_link" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Video URL</label>
                    <input type="url" name="video_url" id="video_url" class="form-control">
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
    document.getElementById('modalTitle').textContent = 'Add Exam';
    document.getElementById('exam_id').value = '';
    document.getElementById('exam_name').value = '';
    document.getElementById('description').value = '';
    document.getElementById('eligibility').value = '';
    document.getElementById('syllabus').value = '';
    document.getElementById('important_dates').value = '';
    document.getElementById('application_link').value = '';
    document.getElementById('video_url').value = '';
    
    document.getElementById('examModal').classList.add('active');
}

function editExam(exam) {
    document.getElementById('modalTitle').textContent = 'Edit Exam';
    document.getElementById('exam_id').value = exam.id;
    document.getElementById('exam_name').value = exam.exam_name;
    document.getElementById('exam_type').value = exam.exam_type;
    document.getElementById('description').value = exam.description;
    document.getElementById('eligibility').value = exam.eligibility;
    document.getElementById('syllabus').value = exam.syllabus;
    document.getElementById('important_dates').value = exam.important_dates;
    document.getElementById('application_link').value = exam.application_link;
    document.getElementById('video_url').value = exam.video_url;
    document.getElementById('status').value = exam.status;
    
    document.getElementById('examModal').classList.add('active');
}

function closeModal() {
    document.getElementById('examModal').classList.remove('active');
}
</script>

<?php require_once 'includes/footer.php'; ?>
