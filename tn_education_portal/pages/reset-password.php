<?php
/**
 * Tamil Nadu Education Portal - Reset Password Page
 */

require_once '../includes/config.php';

$token = sanitize($_GET['token'] ?? '');
$error = '';
$success = '';

if (empty($token)) {
    header('Location: ../index.php');
    exit;
}

try {
    $db = (new Database())->getConnection();
    
    // Verify token
    $stmt = $db->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_expiry > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $error = 'Invalid or expired reset link. Please request a new one.';
    }
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            
            $stmt = $db->prepare("
                UPDATE users 
                SET password = ?, reset_token = NULL, reset_expiry = NULL 
                WHERE id = ?
            ");
            $stmt->execute([$hashedPassword, $user['id']]);
            
            logActivity($db, $user['id'], 'password_reset', 'Password reset successful');
            
            header('Location: ../index.php?reset=1');
            exit;
        }
    }
    
} catch (PDOException $e) {
    $error = 'An error occurred. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo APP_NAME; ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        .reset-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            padding: 40px 20px;
        }
        
        .reset-container {
            width: 100%;
            max-width: 450px;
        }
        
        .reset-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .reset-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        
        .logo-circle i {
            font-size: 36px;
            color: white;
        }
    </style>
</head>
<body>
    <div class="reset-page">
        <div class="reset-container">
            <div class="reset-card">
                <div class="reset-header">
                    <div class="logo-circle">
                        <i class="fas fa-lock-open"></i>
                    </div>
                    <h1>Reset Password</h1>
                    <p>Create a new password for your account</p>
                </div>
                
                <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($user): ?>
                <form method="POST" data-validate>
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <div class="input-group">
                            <i class="fas fa-lock input-group-icon"></i>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Enter new password" required minlength="8">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <div class="input-group">
                            <i class="fas fa-lock input-group-icon"></i>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Confirm new password" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, #27ae60, #2ecc71); width: 100%;">
                        <i class="fas fa-save"></i> Reset Password
                    </button>
                </form>
                <?php else: ?>
                <div style="text-align: center; padding: 20px;">
                    <a href="forgot-password.php" class="btn btn-primary" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
                        <i class="fas fa-redo"></i> Request New Link
                    </a>
                </div>
                <?php endif; ?>
                
                <div class="login-footer">
                    <p>Remember your password? <a href="../index.php">Login</a></p>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
    <?php include '../includes/chatbox.php'; ?>
</body>
</html>
