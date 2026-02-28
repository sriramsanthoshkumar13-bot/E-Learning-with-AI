<?php
/**
 * Tamil Nadu Education Portal - Get Notifications API
 */

require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    sendJSON(['success' => false, 'message' => 'Unauthorized'], 401);
}

try {
    $db = (new Database())->getConnection();
    
    $stmt = $db->prepare("SELECT id, title, message, type, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([$_SESSION['user_id']]);
    $notifications = $stmt->fetchAll();
    
    // Format dates
    foreach ($notifications as &$n) {
        $n['created_at'] = date('M d, H:i', strtotime($n['created_at']));
    }
    
    sendJSON([
        'success' => true,
        'notifications' => $notifications
    ]);
    
} catch (PDOException $e) {
    error_log('Get Notifications error: ' . $e->getMessage());
    sendJSON(['success' => false, 'message' => 'Database error'], 500);
}
?>
