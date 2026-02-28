<?php
require_once 'includes/config.php';
try {
    $db = (new Database())->getConnection();
    echo "DB Connection: SUCCESS\n";
    $stmt = $db->query("SELECT COUNT(*) FROM users");
    echo "User count: " . $stmt->fetchColumn() . "\n";
} catch (Exception $e) {
    echo "DB Error: " . $e->getMessage() . "\n";
}
?>
