<?php
/**
 * Admin Logout
 */

// Start session
session_start();

// Include required files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Log activity before logout (if table exists)
if (isset($_SESSION['admin_user_id'])) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        if ($db) {
            // Try to log activity (won't break if table doesn't exist)
            logActivity(
                $db, 
                $_SESSION['admin_user_id'], 
                'ADMIN_LOGOUT', 
                null, 
                null, 
                'Admin logged out from system'
            );
        }
    } catch (Exception $e) {
        // Silent fail - continue with logout
        error_log('Logout logging error: ' . $e->getMessage());
    }
}

// Clear all session variables
$_SESSION = [];

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Set flash message for next login
session_start();
setFlash('success', 'ออกจากระบบเรียบร้อยแล้ว');
session_write_close();

// Redirect to login page
header('Location: login.php');
exit();
?>