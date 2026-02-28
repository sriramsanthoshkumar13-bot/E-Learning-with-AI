<?php
/**
 * Tamil Nadu Education Portal - Update Online Status API
 */

require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    sendJSON(['success' => false], 401);
}

try {
    $db = (new Database())->getConnection();
    
    $stmt = $db->prepare("
        INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, last_activity, is_online) 
        VALUES (?, ?, ?, ?, NOW(), 1)
        ON DUPLICATE KEY UPDATE last_activity = NOW(), is_online = 1
    ");
    $stmt->execute([
        $_SESSION['user_id'],
        session_id(),
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);
    
    sendJSON(['success' => true]);
    
} catch (PDOException $e) {
    sendJSON(['success' => false], 500);
}
?>
