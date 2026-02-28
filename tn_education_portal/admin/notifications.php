<?php
/**
 * Tamil Nadu Education Portal - Admin Notifications
 */

require_once '../includes/config.php';
requireAdmin();

$db = (new Database())->getConnection();
$message = '';
$error = '';

// Handle Send Notification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $msgContent = sanitize($_POST['message']);
    $type = sanitize($_POST['type']); // 'all', 'students', 'teachers', 'specific'
    $targetUser = isset($_POST['target_user']) ? intval($_POST['target_user']) : null;
    
    try {
        if ($type == 'specific' && $targetUser) {
            // Send to specific user
            $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'system')");
            $stmt->execute([$targetUser, $title, $msgContent]);
            $message = "Notification sent to user #$targetUser";
        } else {
            // Broadcast
            $query = "INSERT INTO notifications (user_id, title, message, type) SELECT id, ?, ?, 'system' FROM users";
            $params = [$title, $msgContent];
            
            if ($type == 'students') {
                $query .= " WHERE role = 'student'";
            } elseif ($type == 'teachers') {
                $query .= " WHERE role = 'teacher'";
            }
            
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $count = $stmt->rowCount();
            $message = "Notification broadcasted to $count users";
        }
    } catch (PDOException $e) {
        $error = "Failed to send: " . $e->getMessage();
    }
}

// Get Recent Notifications
$stmt = $db->prepare("
    SELECT n.*, u.full_name, u.email 
    FROM notifications n 
    LEFT JOIN users u ON n.user_id = u.id 
    ORDER BY n.created_at DESC 
    LIMIT 20
");
$stmt->execute();
$notifications = $stmt->fetchAll();

$pageTitle = 'Manage Notifications';
$pageIcon = 'bell';

require_once 'includes/header.php';
?>

<div class="content-card reveal">
    <div class="card-header">
        <h3 class="card-title">Send Notification</h3>
    </div>
    
    <?php if ($message): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card-body">
        <form method="POST">
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" class="form-control" required placeholder="Important Announcement">
            </div>
            
            <div class="form-group">
                <label>Message</label>
                <textarea name="message" class="form-control" rows="3" required placeholder="Enter your message here..."></textarea>
            </div>
            
            <div class="form-group">
                <label>Recipient(s)</label>
                <select name="type" id="recipientType" class="form-control" onchange="toggleUserSelect()">
                    <option value="all">All Users</option>
                    <option value="students">All Students</option>
                    <option value="teachers">All Teachers</option>
                    <option value="specific">Specific User (ID)</option>
                </select>
            </div>
            
            <div class="form-group" id="userSelect" style="display: none;">
                <label>User ID</label>
                <input type="number" name="target_user" class="form-control" placeholder="Enter User ID">
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-paper-plane"></i> Send Notification
            </button>
        </form>
    </div>
</div>

<div class="content-card reveal" style="margin-top: 30px;">
    <div class="card-header">
        <h3 class="card-title">Recent History</h3>
    </div>
    <div class="card-body" style="padding: 0;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>To</th>
                    <th>Title</th>
                    <th>Message</th>
                    <th>Sent At</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($notifications as $n): ?>
                <tr>
                    <td>
                        <?php if ($n['full_name']): ?>
                            <?php echo htmlspecialchars($n['full_name']); ?>
                            <small>(#<?php echo $n['user_id']; ?>)</small>
                        <?php else: ?>
                            Unknown User
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($n['title']); ?></td>
                    <td><?php echo htmlspecialchars(substr($n['message'], 0, 50)) . '...'; ?></td>
                    <td><?php echo date('M d, H:i', strtotime($n['created_at'])); ?></td>
                    <td>
                        <?php if ($n['is_read']): ?>
                        <span class="status-badge active">Read</span>
                        <?php else: ?>
                        <span class="status-badge inactive">Unread</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleUserSelect() {
    const type = document.getElementById('recipientType').value;
    const userSelect = document.getElementById('userSelect');
    userSelect.style.display = type === 'specific' ? 'block' : 'none';
}
</script>

<?php require_once 'includes/footer.php'; ?>
