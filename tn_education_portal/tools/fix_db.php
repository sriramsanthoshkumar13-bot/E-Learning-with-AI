<?php
require_once 'includes/config.php';

try {
    $db = (new Database())->getConnection();
    echo "Database connection OK.\n";

    // Add reset_token column
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'reset_token'");
    if ($stmt->fetch()) {
        echo "Column 'reset_token' already exists.\n";
    } else {
        $db->exec("ALTER TABLE users ADD COLUMN reset_token VARCHAR(100) AFTER remember_token");
        echo "Column 'reset_token' added.\n";
    }

    // Add reset_expiry column
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'reset_expiry'");
    if ($stmt->fetch()) {
        echo "Column 'reset_expiry' already exists.\n";
    } else {
        $db->exec("ALTER TABLE users ADD COLUMN reset_expiry DATETIME AFTER reset_token");
        echo "Column 'reset_expiry' added.\n";
    }

    echo "\nDone! Forgot password should now work.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
