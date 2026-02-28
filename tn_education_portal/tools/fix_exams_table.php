<?php
require_once __DIR__ . '/../includes/config.php';

try {
    $db = (new Database())->getConnection();
    echo "Database connection OK.\n";

    // Add syllabus column to exams
    $stmt = $db->query("SHOW COLUMNS FROM exams LIKE 'syllabus'");
    if ($stmt->fetch()) {
        echo "Column 'syllabus' already exists in 'exams' table.\n";
    } else {
        $db->exec("ALTER TABLE exams ADD COLUMN syllabus TEXT AFTER eligibility");
        echo "Column 'syllabus' added to 'exams' table.\n";
    }

    // Add video_url column to exams
    $stmt = $db->query("SHOW COLUMNS FROM exams LIKE 'video_url'");
    if ($stmt->fetch()) {
        echo "Column 'video_url' already exists in 'exams' table.\n";
    } else {
        $db->exec("ALTER TABLE exams ADD COLUMN video_url VARCHAR(255) AFTER application_link");
        echo "Column 'video_url' added to 'exams' table.\n";
    }

    echo "\nDatabase fix completed successfully!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
