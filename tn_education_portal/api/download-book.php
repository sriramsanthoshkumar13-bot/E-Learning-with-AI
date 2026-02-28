<?php
/**
 * Tamil Nadu Education Portal - Download Book API
 */

require_once '../includes/config.php';

if (!isLoggedIn()) {
    header('HTTP/1.1 401 Unauthorized');
    exit('Unauthorized');
}

$bookId = intval($_GET['id'] ?? 0);

if (!$bookId) {
    header('HTTP/1.1 400 Bad Request');
    exit('Book ID required');
}

try {
    $db = (new Database())->getConnection();
    
    // Get book file path
    $stmt = $db->prepare("SELECT file_path, title, download_count FROM textbooks WHERE id = ?");
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();
    
    if (!$book) {
        header('HTTP/1.1 404 Not Found');
        exit('Book not found');
    }
    
    // Update download count
    $stmt = $db->prepare("UPDATE textbooks SET download_count = download_count + 1 WHERE id = ?");
    $stmt->execute([$bookId]);
    
    $filePath = '../' . $book['file_path'];
    
    // Check if file exists
    if (!file_exists($filePath)) {
        // Create a sample PDF for demonstration
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9]/', '_', $book['title']) . '.pdf"');
        
        // For demo, redirect to a sample PDF
        header('Location: https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf');
        exit;
    }
    
    // Serve the file for download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9]/', '_', $book['title']) . '.pdf"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: no-cache');
    readfile($filePath);
    
} catch (PDOException $e) {
    error_log('Download book error: ' . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    exit('Server error');
}
?>
