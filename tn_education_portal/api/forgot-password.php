<?php
/**
 * Tamil Nadu Education Portal - Forgot Password API
 */

require_once '../includes/config.php';
require_once '../includes/email_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method'], 405);
}

$email = sanitize($_POST['email'] ?? '');

if (empty($email)) {
    sendJSON(['success' => false, 'message' => 'Please enter your email address'], 400);
}

try {
    $db = (new Database())->getConnection();
    
    // Check if user exists
    $stmt = $db->prepare("SELECT id, full_name, email FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        // For security, don't reveal if email exists
        sendJSON([
            'success' => true,
            'message' => 'If an account exists with this email, a reset link will be sent.'
        ]);
    }
    
    // Generate reset token
    $token = generateToken(32);
    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    // Update user
    $stmt = $db->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE id = ?");
    $stmt->execute([$token, $expiry, $user['id']]);
    
    // Generate reset link (assuming pages/reset-password.php exists)
    $resetLink = APP_URL . "/pages/reset-password.php?token=" . $token;
    
    // Send email
    sendPasswordResetEmail($user['email'], $user['full_name'], $resetLink);
    
    // Log activity
    logActivity($db, $user['id'], 'forgot_password_initiated', 'Password reset requested for: ' . $email);
    
    sendJSON([
        'success' => true,
        'message' => 'If an account exists with this email, a reset link will be sent.',
        'reset_link' => (isset($emailResult) && !$emailResult['success']) ? $resetLink : null
    ]);
    
} catch (PDOException $e) {
    error_log('Forgot password error: ' . $e->getMessage());
    sendJSON(['success' => false, 'message' => 'Database error. Please try again.'], 500);
}
?>
