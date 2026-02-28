<?php
/**
 * Tamil Nadu Education Portal - PDF Text Extractor
 * Extracts text from uploaded PDF/TXT files
 */

require_once '../includes/config.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method'], 405);
}

if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
    sendJSON(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['pdf'];
$maxSize = 10 * 1024 * 1024; // 10MB

if ($file['size'] > $maxSize) {
    sendJSON(['success' => false, 'message' => 'File too large. Max 10MB.']);
    exit;
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

try {
    $text = '';
    
    if ($ext === 'txt') {
        // Plain text file
        $text = file_get_contents($file['tmp_name']);
    } elseif ($ext === 'pdf') {
        // Extract text from PDF using basic PHP
        $content = file_get_contents($file['tmp_name']);
        
        // Method 1: Try to extract text between stream/endstream
        $text = extractPdfText($content);
        
        if (empty(trim($text))) {
            // Method 2: Simple regex extraction
            $text = extractPdfTextSimple($content);
        }
        
        if (empty(trim($text))) {
            sendJSON(['success' => false, 'message' => 'Could not extract text from this PDF. It may be image-based or encrypted. Try uploading a text-based PDF.']);
            exit;
        }
    } else {
        sendJSON(['success' => false, 'message' => 'Only PDF and TXT files are supported.']);
        exit;
    }
    
    // Clean up the text
    $text = preg_replace('/\s+/', ' ', $text);
    $text = trim($text);
    
    // Limit text length
    if (strlen($text) > 5000) {
        $text = substr($text, 0, 5000) . '... [truncated]';
    }
    
    sendJSON([
        'success' => true,
        'text' => $text,
        'filename' => $file['name'],
        'size' => $file['size']
    ]);
    
} catch (Exception $e) {
    error_log('PDF extraction error: ' . $e->getMessage());
    sendJSON(['success' => false, 'message' => 'Error processing file.']);
}

/**
 * Extract text from PDF content using stream parsing
 */
function extractPdfText($content) {
    $text = '';
    
    // Find all text objects
    preg_match_all('/BT\s*(.*?)\s*ET/s', $content, $matches);
    
    if (!empty($matches[1])) {
        foreach ($matches[1] as $block) {
            // Extract text from Tj and TJ operators
            preg_match_all('/\((.*?)\)\s*Tj/s', $block, $tjMatches);
            foreach ($tjMatches[1] as $t) {
                $text .= decodeText($t) . ' ';
            }
            
            // Extract from TJ arrays
            preg_match_all('/\[(.*?)\]\s*TJ/s', $block, $tjArrayMatches);
            foreach ($tjArrayMatches[1] as $arr) {
                preg_match_all('/\((.*?)\)/', $arr, $items);
                foreach ($items[1] as $t) {
                    $text .= decodeText($t);
                }
                $text .= ' ';
            }
        }
    }
    
    return $text;
}

/**
 * Simple regex-based PDF text extraction
 */
function extractPdfTextSimple($content) {
    $text = '';
    
    // Decode FlateDecode streams
    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $content, $streams);
    
    foreach ($streams[1] as $stream) {
        $decoded = @gzuncompress($stream);
        if ($decoded === false) {
            $decoded = @gzinflate($stream);
        }
        if ($decoded !== false) {
            // Extract text operators
            preg_match_all('/\((.*?)\)\s*Tj/s', $decoded, $matches);
            foreach ($matches[1] as $t) {
                $text .= decodeText($t) . ' ';
            }
            
            preg_match_all('/\[(.*?)\]\s*TJ/s', $decoded, $tjArrayMatches);
            foreach ($tjArrayMatches[1] as $arr) {
                preg_match_all('/\((.*?)\)/', $arr, $items);
                foreach ($items[1] as $t) {
                    $text .= decodeText($t);
                }
                $text .= ' ';
            }
        }
    }
    
    return $text;
}

/**
 * Decode PDF text escape sequences
 */
function decodeText($text) {
    $text = str_replace('\\n', "\n", $text);
    $text = str_replace('\\r', "\r", $text);
    $text = str_replace('\\t', "\t", $text);
    $text = str_replace('\\(', '(', $text);
    $text = str_replace('\\)', ')', $text);
    $text = str_replace('\\\\', '\\', $text);
    return $text;
}
?>
