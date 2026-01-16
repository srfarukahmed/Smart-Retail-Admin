<?php
// logout.php - Logout Script
require_once 'config.php';

// Log the logout activity
if (isLoggedIn()) {
    logActivity('logout', 'Admin logged out successfully', 'admins', $_SESSION['admin_id']);
    
    // Clear admin session record
    try {
        global $pdo;
        $sql = "DELETE FROM admin_sessions WHERE session_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([session_id()]);
    } catch (PDOException $e) {
        error_log("Failed to clear session record: " . $e->getMessage());
    }
}

// Destroy all session data
$_SESSION = array();

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Clear remember me cookie
setcookie('sris_remember', '', time() - 3600, "/");

// Redirect to login page
header('Location: login.php');
exit();
?>