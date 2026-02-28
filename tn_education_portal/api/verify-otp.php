<?php
/**
 * Tamil Nadu Education Portal - OTP Verification API
 */

require_once '../includes/config.php';
require_once '../includes/email_helper.php';

header('Content-Type: application/json');

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    $body = $_POST;
}

$userId = intval($body['user_id'] ?? 0);
$otp = sanitize($body['otp'] ?? '');

if (!$userId || !$otp) {
    sendJSON(['success' => false, 'message' => 'Missing ID or OTP'], 400);
}

try {
    $db = (new Database())->getConnection();
    
    // Check OTP
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        sendJSON(['success' => false, 'message' => 'User not found'], 404);
    }
    
    if ($user['otp_code'] !== $otp) {
        sendJSON(['success' => false, 'message' => 'Invalid OTP code'], 401);
    }
    
    if (strtotime($user['otp_expiry']) < time()) {
        sendJSON(['success' => false, 'message' => 'OTP has expired. Please request a new one.'], 401);
    }
    
    // Update user status
    $stmt = $db->prepare("UPDATE users SET status = 'active', email_verified = 1, otp_code = NULL, otp_expiry = NULL WHERE id = ?");
    $stmt->execute([$userId]);
    
    // Set Session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];
    
    // Log activity
    logActivity($db, $userId, 'otp_verified', 'User verified email successfully');
    
    // Send welcome email
    sendWelcomeEmail($user['email'], $user['full_name']);
    
    sendJSON([
        'success' => true,
        'message' => 'Email verified successfully!',
        'redirect' => 'pages/dashboard.php'
    ]);
    
} catch (PDOException $e) {
    error_log('OTP Verification error: ' . $e->getMessage());
    sendJSON(['success' => false, 'message' => 'Database error. Please try again.'], 500);
}
?>
