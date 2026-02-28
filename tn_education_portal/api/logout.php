<?php
/**
 * Tamil Nadu Education Portal - Logout API
 */

require_once '../includes/config.php';

// Update user session status
if (isset($_SESSION['user_id'])) {
    try {
        $db = (new Database())->getConnection();
        $stmt = $db->prepare("UPDATE user_sessions SET is_online = 0 WHERE user_id = ? AND session_token = ?");
        $stmt->execute([$_SESSION['user_id'], session_id()]);
        
        logActivity($db, $_SESSION['user_id'], 'logout', 'User logged out');
    } catch (PDOException $e) {
        error_log('Logout error: ' . $e->getMessage());
    }
}

// Clear session
session_unset();
session_destroy();

// Clear remember cookie
setcookie('remember_token', '', time() - 3600, '/');

// Redirect to login
header('Location: ../index.php?logout=1');
exit;
?>
