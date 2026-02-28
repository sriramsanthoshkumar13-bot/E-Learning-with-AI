<?php
/**
 * Tamil Nadu Education Portal - Mark Notifications as Read API
 */

require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    sendJSON(['success' => false, 'message' => 'Unauthorized'], 401);
}

$body = json_decode(file_get_contents('php://input'), true);
$id = intval($body['id'] ?? 0);
$all = isset($body['all']) && $body['all'] === true;

try {
    $db = (new Database())->getConnection();
    
    if ($all) {
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } elseif ($id) {
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $_SESSION['user_id']]);
    } else {
        sendJSON(['success' => false, 'message' => 'Missing ID'], 400);
    }
    
    sendJSON([
        'success' => true,
        'message' => 'Notifications updated'
    ]);
    
} catch (PDOException $e) {
    error_log('Mark Read error: ' . $e->getMessage());
    sendJSON(['success' => false, 'message' => 'Database error'], 500);
}
?>
