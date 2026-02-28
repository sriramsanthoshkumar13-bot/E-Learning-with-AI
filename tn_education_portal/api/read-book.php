<?php
/**
 * Tamil Nadu Education Portal - Read Book API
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
    $stmt = $db->prepare("SELECT file_path, title FROM textbooks WHERE id = ?");
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();
    
    if (!$book) {
        header('HTTP/1.1 404 Not Found');
        exit('Book not found');
    }
    
    $filePath = '../' . $book['file_path'];
    
    // Check if file exists
    if (!file_exists($filePath)) {
        // Return a placeholder PDF viewer
        echo '<!DOCTYPE html>
        <html>
        <head>
            <title>' . htmlspecialchars($book['title']) . '</title>
            <style>
                body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f5f5f5; }
                .container { max-width: 600px; margin: 0 auto; background: white; padding: 40px; border-radius: 10px; }
                h1 { color: #1a5276; }
                p { color: #666; margin: 20px 0; }
                .btn { display: inline-block; padding: 15px 30px; background: #1a5276; color: white; text-decoration: none; border-radius: 5px; }
            </style>
        </head>
        <body>
            <div class="container">
                <h1>📚 ' . htmlspecialchars($book['title']) . '</h1>
                <p>This is a preview of the textbook. The full PDF will be available soon.</p>
                <p>In a production environment, this would display the actual PDF file.</p>
                <a href="javascript:history.back()" class="btn">Go Back</a>
            </div>
        </body>
        </html>';
        exit;
    }
    
    // Serve the PDF file
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    
} catch (PDOException $e) {
    error_log('Read book error: ' . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    exit('Server error');
}
?>
