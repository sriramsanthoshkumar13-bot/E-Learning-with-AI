<?php
/**
 * Tamil Nadu Education Portal - AJAX Login API
 */

require_once '../includes/config.php';
require_once '../includes/email_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method'], 405);
}

$email = sanitize($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

if (empty($email) || empty($password)) {
    sendJSON(['success' => false, 'message' => 'Please enter email and password'], 400);
}

try {
    $db = (new Database())->getConnection();
    
    // Check user credentials
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password'])) {
        // Log failed attempt
        logActivity($db, $user['id'] ?? null, 'login_failed', 'Failed login attempt for email: ' . $email);
        sendJSON(['success' => false, 'message' => 'Invalid email or password'], 401);
    }
    
    // Check if email is verified
    if (!$user['email_verified']) {
        // Generate OTP for verification
        $otp = generateOTP();
        $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        $stmt = $db->prepare("UPDATE users SET otp_code = ?, otp_expiry = ? WHERE id = ?");
        $stmt->execute([$otp, $expiry, $user['id']]);
        
        // Send OTP email
        sendOTPEmail($user['email'], $user['full_name'], $otp);
        
        sendJSON([
            'success' => true,
            'otp_required' => true,
            'user_id' => $user['id'],
            'message' => 'Please verify your email. OTP sent to your email.'
        ]);
    }
    
    // Admin OTP check removed as per user request
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];
    
    // Update last login
    $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    // Log activity
    logActivity($db, $user['id'], 'login', 'User logged in successfully');
    
    // Add notification
    addNotification($db, $user['id'], 'Welcome Back!', 'You have successfully logged in.', 'success');
    
    // Set remember me cookie
    if ($remember) {
        $token = generateToken(32);
        setcookie('remember_token', $token, time() + 30 * 24 * 60 * 60, '/', '', false, true);
        
        $stmt = $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->execute([$token, $user['id']]);
    }
    
    // Determine redirect based on role
    $redirect = $user['role'] === 'admin' ? 'admin/index.php' : 'pages/dashboard.php';
    
    sendJSON([
        'success' => true,
        'message' => 'Login successful',
        'redirect' => $redirect,
        'user' => [
            'id' => $user['id'],
            'name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role']
        ]
    ]);
    
} catch (PDOException $e) {
    error_log('Login error: ' . $e->getMessage());
    sendJSON(['success' => false, 'message' => 'Database error. Please try again.'], 500);
}
?>
