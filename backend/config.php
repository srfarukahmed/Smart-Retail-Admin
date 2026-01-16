<?php
// config.php - Database Configuration

// Start session for user authentication
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'sris_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Change this to your MySQL password

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create database connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Check if user is logged in (for protected pages)
function isLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// Redirect to login if not authenticated
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// Get admin info from session
function getAdminInfo() {
    if (isLoggedIn()) {
        return [
            'admin_id' => $_SESSION['admin_id'],
            'username' => $_SESSION['username'],
            'full_name' => $_SESSION['full_name'],
            'email' => $_SESSION['email']
        ];
    }
    return null;
}

// Log activity
function logActivity($action, $description, $table = null, $record_id = null) {
    global $pdo;
    
    if (isLoggedIn()) {
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        
        $sql = "INSERT INTO activity_logs (admin_id, action_type, action_description, table_affected, record_id, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_SESSION['admin_id'],
                $action,
                $description,
                $table,
                $record_id,
                $ip_address,
                $user_agent
            ]);
            return true;
        } catch (PDOException $e) {
            error_log("Failed to log activity: " . $e->getMessage());
            return false;
        }
    }
    return false;
}
?>