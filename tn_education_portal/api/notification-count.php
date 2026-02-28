<?php
/**
 * Tamil Nadu Education Portal - Notification Count API
 */

require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    sendJSON(['success' => false, 'message' => 'Unauthorized'], 401);
}

try {
    $db = (new Database())->getConnection();
    $count = getUnreadNotificationCount($db, $_SESSION['user_id']);
    
    sendJSON([
        'success' => true,
        'count' => (int)$count
    ]);
    
} catch (PDOException $e) {
    error_log('Notification Count error: ' . $e->getMessage());
    sendJSON(['success' => false, 'message' => 'Database error'], 500);
}
?>
