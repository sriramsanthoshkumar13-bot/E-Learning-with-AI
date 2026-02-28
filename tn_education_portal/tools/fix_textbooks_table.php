<?php
require_once __DIR__ . '/../includes/config.php';

try {
    $db = (new Database())->getConnection();
    echo "Database connection OK.\n";

    // Add description column to textbooks
    $stmt = $db->query("SHOW COLUMNS FROM textbooks LIKE 'description'");
    if ($stmt->fetch()) {
        echo "Column 'description' already exists in 'textbooks' table.\n";
    } else {
        $db->exec("ALTER TABLE textbooks ADD COLUMN description TEXT AFTER subject");
        echo "Column 'description' added to 'textbooks' table.\n";
    }

    // Add language column to textbooks (or rename medium)
    $stmt = $db->query("SHOW COLUMNS FROM textbooks LIKE 'language'");
    if ($stmt->fetch()) {
        echo "Column 'language' already exists in 'textbooks' table.\n";
    } else {
        // We'll add 'language' as a new column for compatibility with the admin code
        $db->exec("ALTER TABLE textbooks ADD COLUMN language VARCHAR(50) AFTER standard");
        echo "Column 'language' added to 'textbooks' table.\n";
        
        // Sync from medium if columns exist and language is empty
        $db->exec("UPDATE textbooks SET language = LOWER(medium) WHERE language IS NULL OR language = ''");
        echo "Synced data from 'medium' to 'language'.\n";
    }

    // Add download_count column to textbooks
    $stmt = $db->query("SHOW COLUMNS FROM textbooks LIKE 'download_count'");
    if ($stmt->fetch()) {
        echo "Column 'download_count' already exists in 'textbooks' table.\n";
    } else {
        $db->exec("ALTER TABLE textbooks ADD COLUMN download_count INT DEFAULT 0 AFTER file_path");
        echo "Column 'download_count' added to 'textbooks' table.\n";
    }

    echo "\nTextbooks database fix completed successfully!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
