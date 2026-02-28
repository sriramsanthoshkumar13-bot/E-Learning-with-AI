<?php
/**
 * Tamil Nadu Education Portal - Admin Users Management
 */

require_once '../includes/config.php';
requireAdmin();

$db = (new Database())->getConnection();
$message = '';
$error = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $userId = intval($_GET['delete']);
    if ($userId != $_SESSION['user_id']) {
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        if ($stmt->execute([$userId])) {
            $message = 'User deleted successfully';
        } else {
            $error = 'Failed to delete user';
        }
    } else {
        $error = 'You cannot delete your own account';
    }
}

// Handle Add New User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $fullName = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = $_POST['password'];
    $role = sanitize($_POST['role']);
    $status = sanitize($_POST['status']);

    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $error = 'A user with this email already exists';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (full_name, email, phone, password, role, status, email_verified) VALUES (?, ?, ?, ?, ?, ?, 1)");
        if ($stmt->execute([$fullName, $email, $phone, $hashedPassword, $role, $status])) {
            $message = "User '$fullName' created successfully";
        } else {
            $error = 'Failed to create user';
        }
    }
}

// Handle Update Status/Role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id']) && !isset($_POST['action'])) {
    $userId = intval($_POST['user_id']);
    $role = sanitize($_POST['role']);
    $status = sanitize($_POST['status']);
    
    $stmt = $db->prepare("UPDATE users SET role = ?, status = ? WHERE id = ?");
    if ($stmt->execute([$role, $status, $userId])) {
        $message = 'User updated successfully';
    } else {
        $error = 'Failed to update user';
    }
}

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$whereClause = '';
$params = [];

if ($search) {
    $whereClause = "WHERE full_name LIKE ? OR email LIKE ?";
    $params = ["%$search%", "%$search%"];
}

// Get total users
$stmt = $db->prepare("SELECT COUNT(*) as count FROM users $whereClause");
$stmt->execute($params);
$totalUsers = $stmt->fetch()['count'];
$totalPages = ceil($totalUsers / $limit);

// Get users
$sql = "SELECT * FROM users $whereClause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
$pageIcon = 'users';

require_once 'includes/header.php';
?>

<div class="content-card reveal">
    <div class="card-header">
        <h3 class="card-title">User List</h3>
        <div style="display: flex; gap: 10px;">
            <div class="search-box" style="margin: 0; max-width: 200px;">
                <i class="fas fa-search"></i>
                <form action="" method="GET">
                    <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
            </div>
            <button class="btn btn-primary" onclick="openAddUserModal()">
                <i class="fas fa-user-plus"></i> Add User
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
                    <th>ID</th>
                    <th>User</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td>#<?php echo $u['id']; ?></td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div class="user-avatar" style="width: 30px; height: 30px; font-size: 12px;">
                                <?php echo strtoupper(substr($u['full_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div style="font-weight: 600;"><?php echo htmlspecialchars($u['full_name']); ?></div>
                                <div style="font-size: 11px; color: #7f8c8d;"><?php echo htmlspecialchars($u['email']); ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?php echo ucfirst($u['role']); ?></td>
                    <td>
                        <span class="status-badge <?php echo $u['status']; ?>"><?php echo ucfirst($u['status']); ?></span>
                    </td>
                    <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                    <td>
                        <button class="action-btn edit" onclick="editUser(<?php echo htmlspecialchars(json_encode($u)); ?>)">
                            <i class="fas fa-edit"></i>
                        </button>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <a href="?delete=<?php echo $u['id']; ?>" class="action-btn delete" onclick="return confirm('Are you sure you want to delete this user?');">
                            <i class="fas fa-trash"></i>
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- Pagination -->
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

<!-- Add User Modal -->
<div id="addUserModal" class="modal-overlay">
    <div class="modal" style="max-width: 550px !important;">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i> Add New User</h3>
            <button onclick="closeAllModals()" style="background: none; border: none; font-size: 18px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_user">
            <div class="modal-body">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" required placeholder="Enter full name">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required placeholder="user@example.com">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control" placeholder="9876543210">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="Min 6 characters" minlength="6">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" class="form-control">
                            <option value="user">User</option>
                            <option value="teacher">Teacher</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-google" onclick="closeAllModals()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus"></i> Create User</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-user-edit"></i> Edit User</h3>
            <button onclick="closeAllModals()" style="background: none; border: none; font-size: 18px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="modal-body">
                <p><strong>User:</strong> <span id="edit_user_name"></span></p>
                
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" id="edit_user_role" class="form-control">
                        <option value="user">User</option>
                        <option value="teacher">Teacher</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_user_status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="banned">Banned</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-google" onclick="closeAllModals()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddUserModal() {
    document.getElementById('addUserModal').classList.add('active');
}

function editUser(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_user_name').textContent = user.full_name;
    document.getElementById('edit_user_role').value = user.role;
    document.getElementById('edit_user_status').value = user.status;
    document.getElementById('editUserModal').classList.add('active');
}

function closeAllModals() {
    document.getElementById('editUserModal').classList.remove('active');
    document.getElementById('addUserModal').classList.remove('active');
}
</script>

<?php require_once 'includes/footer.php'; ?>
