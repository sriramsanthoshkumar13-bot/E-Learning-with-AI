<?php
/**
 * Tamil Nadu Education Portal - Google OAuth Callback
 */

require_once '../includes/config.php';
require_once '../includes/email_helper.php';

if (!isset($_GET['code'])) {
    header('Location: ../index.php?error=google_auth_failed');
    exit;
}

$code = $_GET['code'];

try {
    // 1. Exchange code for access token
    $tokenUrl = "https://oauth2.googleapis.com/token";
    $tokenParams = [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code'
    ];

    $ch = curl_init($tokenUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenParams));
    $tokenResponse = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (isset($tokenResponse['error'])) {
        error_log('Google Token Error: ' . $tokenResponse['error_description']);
        header('Location: ../index.php?error=google_auth_failed');
        exit;
    }

    $accessToken = $tokenResponse['access_token'];

    // 2. Get user info
    $userInfoUrl = "https://www.googleapis.com/oauth2/v3/userinfo";
    $ch = curl_init($userInfoUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
    $googleUser = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (!isset($googleUser['email'])) {
        header('Location: ../index.php?error=google_auth_failed');
        exit;
    }

    $email = $googleUser['email'];
    $fullName = $googleUser['name'] ?? explode('@', $email)[0];
    $googleId = $googleUser['sub'];
    $profileImage = $googleUser['picture'] ?? '';

    // 3. Find or Create user in Database
    $db = (new Database())->getConnection();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Update existing user with Google ID and image if not set
        $stmt = $db->prepare("UPDATE users SET google_id = ?, profile_image = ?, last_login = NOW(), status = 'active', email_verified = 1 WHERE id = ?");
        $stmt->execute([$googleId, $profileImage, $user['id']]);
        $userId = $user['id'];
        $role = $user['role'];
    } else {
        // Create new user
        $stmt = $db->prepare("INSERT INTO users (full_name, email, google_id, profile_image, role, status, email_verified) VALUES (?, ?, ?, ?, 'user', 'active', 1)");
        $stmt->execute([$fullName, $email, $googleId, $profileImage]);
        $userId = $db->lastInsertId();
        $role = 'user';
        
        // Send welcome email for new Google users
        sendWelcomeEmail($email, $fullName);
    }

    // 4. Set Session
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_name'] = $fullName;
    $_SESSION['user_role'] = $role;

    // Log Activity
    logActivity($db, $userId, 'google_login', 'User logged in via Google');
    
    // Redirect to dashboard
    header('Location: ../pages/dashboard.php');
    exit;

} catch (Exception $e) {
    error_log('Google Callback Error: ' . $e->getMessage());
    header('Location: ../index.php?error=google_auth_db_error');
    exit;
}
?>
