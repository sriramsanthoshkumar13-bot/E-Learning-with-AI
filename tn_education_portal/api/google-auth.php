<?php
/**
 * Tamil Nadu Education Portal - Google OAuth Redirect
 */

require_once '../includes/config.php';

// Google OAuth URL
$authUrl = "https://accounts.google.com/o/oauth2/v2/auth";

$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'access_type' => 'offline',
    'prompt' => 'select_account'
];

if (empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_REDIRECT_URI)) {
    die("Google OAuth is not configured. Please check your .env file.");
}

$loginUrl = $authUrl . '?' . http_build_query($params);

header('Location: ' . $loginUrl);
exit;
?>
