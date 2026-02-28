<?php
/**
 * Tamil Nadu Education Portal - AJAX Registration API
 */

require_once '../includes/config.php';
require_once '../includes/email_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method'], 405);
}

// Get and sanitize input
$firstName = sanitize($_POST['first_name'] ?? '');
$lastName = sanitize($_POST['last_name'] ?? '');
$email = sanitize($_POST['email'] ?? '');
$phone = sanitize($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$terms = isset($_POST['terms']);

// Basic validation
if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
    sendJSON(['success' => false, 'message' => 'Please fill all required fields'], 400);
}

if (!$terms) {
    sendJSON(['success' => false, 'message' => 'You must agree to the terms and conditions'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJSON(['success' => false, 'message' => 'Invalid email format'], 400);
}

if (strlen($password) < 8) {
    sendJSON(['success' => false, 'message' => 'Password must be at least 8 characters'], 400);
}

try {
    $db = (new Database())->getConnection();
    
    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        sendJSON(['success' => false, 'message' => 'An account with this email already exists'], 409);
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $fullName = $firstName . ' ' . $lastName;
    
    // Generate OTP
    $otp = generateOTP();
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
    // Insert user
    $stmt = $db->prepare("INSERT INTO users (full_name, email, phone, password, role, status, email_verified, otp_code, otp_expiry) VALUES (?, ?, ?, ?, 'user', 'pending', 0, ?, ?)");
    $stmt->execute([$fullName, $email, $phone, $hashedPassword, $otp, $expiry]);
    
    $userId = $db->lastInsertId();
    
    // Send OTP email
    $emailResult = sendOTPEmail($email, $fullName, $otp);
    
    // Log activity
    logActivity($db, $userId, 'registration_initiated', 'User initiated registration for: ' . $email);
    
    sendJSON([
        'success' => true, 
        'message' => 'Registration successful! Please verify your email with the OTP sent.',
        'user_id' => $userId
    ]);
    
} catch (PDOException $e) {
    error_log('Registration error: ' . $e->getMessage());
    sendJSON(['success' => false, 'message' => 'Database error. Please try again.'], 500);
} catch (Exception $e) {
    error_log('Mail error: ' . $e->getMessage());
    // Still return success if user was created but mail failed (developer can check logs for OTP)
    sendJSON([
        'success' => true, 
        'message' => 'Registration successful, but there was an error sending the verification email. Please contact support.',
        'user_id' => $userId ?? 0,
        'mail_error' => true
    ]);
}
?>
