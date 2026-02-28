<?php
/**
 * Tamil Nadu Education Portal - Configuration File
 */

// .env Loader
class EnvLoader {
    public static function load($path) {
        if (!file_exists($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv(sprintf('%s=%s', $name, $value));
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

// Load .env
EnvLoader::load(__DIR__ . '/../.env');

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USERNAME', getenv('DB_USERNAME') ?: 'root');
define('DB_PASSWORD', getenv('DB_PASSWORD') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'tn_education_portal');

// Application Configuration
define('APP_NAME', 'Tamil Nadu Education Portal');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost/tn_education_portal');
define('APP_VERSION', '1.0.0');

// Session Configuration
session_start();

// Time Zone
date_default_timezone_set('Asia/Kolkata');

// Google OAuth Configuration
define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID'));
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET'));
define('GOOGLE_REDIRECT_URI', getenv('GOOGLE_REDIRECT_URI'));

// Gemini AI API Configuration (Deprecated/Backup)
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY'));
define('GEMINI_API_URL', getenv('GEMINI_API_URL'));

// OpenRouter AI Configuration
define('OPENROUTER_API_KEY', getenv('OPENROUTER_API_KEY'));
define('OPENROUTER_SITE_URL', getenv('OPENROUTER_SITE_URL'));
define('OPENROUTER_SITE_NAME', getenv('OPENROUTER_SITE_NAME'));
define('OPENROUTER_MODEL', getenv('OPENROUTER_MODEL') ?: 'google/gemini-2.0-flash-lite-preview-02-05:free');

// SMTP Configuration for Email
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USERNAME', getenv('SMTP_USERNAME'));
define('SMTP_PASSWORD', getenv('SMTP_PASSWORD'));
define('SMTP_FROM_EMAIL', getenv('SMTP_FROM_EMAIL') ?: 'noreply@tneducation.gov.in');
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: 'Tamil Nadu Education Portal');

// Error Reporting (Set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Connection Class
class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USERNAME;
    private $password = DB_PASSWORD;
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            // Log error and throw exception to be caught by the caller
            error_log("Connection Error: " . $e->getMessage());
            throw new PDOException("Database connection failed. Please ensure MySQL is running.");
        }
        return $this->conn;
    }
}

// Helper Functions
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function generateOTP($length = 6) {
    return str_pad(random_int(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

function sendJSON($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . APP_URL . '/pages/dashboard.php');
        exit;
    }
}

function getUserById($db, $userId) {
    if (!$db) return null;
    try {
        $stmt = $db->prepare("SELECT id, full_name, email, phone, profile_image, role, status, last_login FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}

function logActivity($db, $userId, $action, $description = '') {
    if (!$db) return;
    try {
        $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $description, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
    } catch (PDOException $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

function addNotification($db, $userId, $title, $message, $type = 'info') {
    $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $title, $message, $type]);
}

// Get unread notification count
function getUnreadNotificationCount($db, $userId) {
    if (!$db) return 0;
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        return $stmt->fetch()['count'];
    } catch (PDOException $e) {
        return 0;
    }
}

// Get online users count
function getOnlineUsersCount($db) {
    if (!$db) return 0;
    try {
        $stmt = $db->prepare("SELECT COUNT(DISTINCT user_id) as count FROM user_sessions WHERE is_online = 1 AND last_activity > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
        $stmt->execute();
        return $stmt->fetch()['count'];
    } catch (PDOException $e) {
        return 0;
    }
}
?>
