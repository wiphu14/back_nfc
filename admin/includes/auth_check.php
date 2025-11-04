<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: ' . dirname($_SERVER['PHP_SELF']) . '/../login.php');
    exit();
}

// Database connection
require_once dirname(__DIR__) . '/../config/database.php';
require_once dirname(__DIR__) . '/../config/config.php';
require_once dirname(__DIR__) . '/../includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// Get admin info from session
$admin_id = $_SESSION['admin_user_id'];
$admin_name = $_SESSION['admin_full_name'] ?? 'ผู้ดูแลระบบ';
$admin_role = $_SESSION['admin_role'] ?? 'admin';
$admin_organization_id = $_SESSION['admin_organization_id'] ?? null;
$admin_organization_name = $_SESSION['admin_organization_name'] ?? null;

// ถ้ายังไม่มี organization_id หรือ organization_name ใน session
if ($admin_organization_id === null || $admin_organization_name === null) {
    try {
        // ดึงข้อมูลจาก users table
        $userQuery = "SELECT u.organization_id, o.name as org_name, o.org_name as org_name_alt
                      FROM users u
                      LEFT JOIN organizations o ON u.organization_id = o.id
                      WHERE u.id = :user_id 
                      LIMIT 1";
        
        $userStmt = $db->prepare($userQuery);
        $userStmt->bindParam(':user_id', $admin_id);
        $userStmt->execute();
        
        if ($userStmt->rowCount() > 0) {
            $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            // Set organization_id
            $admin_organization_id = $userData['organization_id'] ?? 1;
            $_SESSION['admin_organization_id'] = $admin_organization_id;
            
            // Set organization_name (ลองทั้ง 2 คอลัมน์)
            $admin_organization_name = $userData['org_name'] ?? $userData['org_name_alt'] ?? 'องค์กร';
            $_SESSION['admin_organization_name'] = $admin_organization_name;
        } else {
            // ถ้าหาไม่เจอ ใช้ค่า default
            $admin_organization_id = 1;
            $admin_organization_name = 'องค์กร';
            $_SESSION['admin_organization_id'] = $admin_organization_id;
            $_SESSION['admin_organization_name'] = $admin_organization_name;
        }
    } catch (PDOException $e) {
        // กรณี error ใช้ค่า default
        $admin_organization_id = 1;
        $admin_organization_name = 'องค์กร';
        $_SESSION['admin_organization_id'] = $admin_organization_id;
        $_SESSION['admin_organization_name'] = $admin_organization_name;
        error_log('Error in auth_check.php: ' . $e->getMessage());
    }
}

// ตรวจสอบอีกครั้งว่าเป็น null หรือไม่ (เพื่อความแน่ใจ)
$admin_organization_id = $admin_organization_id ?? 1;
$admin_organization_name = $admin_organization_name ?? 'องค์กร';

// Function to check if user has permission
function hasPermission($permission) {
    // For now, all admins have full permission
    return true;
}

// Helper function: sanitize input
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}
?>