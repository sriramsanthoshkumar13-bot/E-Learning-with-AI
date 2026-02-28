<?php
/**
 * Tamil Nadu Education Portal - Resend OTP API
 */

require_once '../includes/config.php';
require_once '../includes/email_helper.php';

header('Content-Type: application/json');

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    $body = $_POST;
}

$userId = intval($body['user_id'] ?? 0);

if (!$userId) {
    sendJSON(['success' => false, 'message' => 'Missing User ID'], 400);
}

try {
    $db = (new Database())->getConnection();
    
    // Get user details
    $stmt = $db->prepare("SELECT full_name, email FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        sendJSON(['success' => false, 'message' => 'User not found'], 404);
    }
    
    // Generate new OTP
    $otp = generateOTP();
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
    // Update DB
    $stmt = $db->prepare("UPDATE users SET otp_code = ?, otp_expiry = ? WHERE id = ?");
    $stmt->execute([$otp, $expiry, $userId]);
    
    // Send email
    sendOTPEmail($user['email'], $user['full_name'], $otp);
    
    // Log activity
    logActivity($db, $userId, 'otp_resent', 'OTP resent to: ' . $user['email']);
    
    sendJSON([
        'success' => true,
        'message' => 'New OTP has been sent to your email.'
    ]);
    
} catch (PDOException $e) {
    error_log('Resend OTP error: ' . $e->getMessage());
    sendJSON(['success' => false, 'message' => 'Database error. Please try again.'], 500);
}
?>
