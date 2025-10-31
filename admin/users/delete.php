<?php
require_once '../includes/auth_check.php';

$userId = (int)($_GET['id'] ?? 0);

// Cannot delete yourself
if ($userId === $admin_id) {
    header('Location: index.php?error=' . urlencode('ไม่สามารถลบตัวเองได้'));
    exit();
}

try {
    // Check if user exists
    $query = "SELECT id FROM users 
              WHERE id = :id 
              AND organization_id = :org_id 
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $userId);
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        header('Location: index.php?error=' . urlencode('ไม่พบผู้ใช้'));
        exit();
    }
    
    // Delete user (sessions and events will be kept for audit)
    $db->beginTransaction();
    
    $deleteQuery = "DELETE FROM users WHERE id = :id";
    $deleteStmt = $db->prepare($deleteQuery);
    $deleteStmt->bindParam(':id', $userId);
    $deleteStmt->execute();
    
    // Log activity
    logActivity($db, $admin_id, 'DELETE_USER', 'users', $userId);
    
    $db->commit();
    
    header('Location: index.php?success=' . urlencode('ลบผู้ใช้สำเร็จ'));
    exit();
    
} catch (PDOException $e) {
    $db->rollback();
    header('Location: index.php?error=' . urlencode('เกิดข้อผิดพลาด: ' . $e->getMessage()));
    exit();
}
?>