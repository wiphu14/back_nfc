<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: login.php');
    exit();
}

// Database connection
require_once dirname(__DIR__) . '/../config/database.php';
require_once dirname(__DIR__) . '/../config/config.php';
require_once dirname(__DIR__) . '/../includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// Get admin info
$admin_id = $_SESSION['admin_user_id'];
$admin_name = $_SESSION['admin_full_name'];
$admin_organization_id = $_SESSION['admin_organization_id'];
$admin_organization_name = $_SESSION['admin_organization_name'];

// Function to check if user has permission
function hasPermission($permission) {
    // For now, all admins have full permission
    return true;
}
?>