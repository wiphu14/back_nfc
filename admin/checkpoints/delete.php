<?php
require_once '../includes/auth_check.php';

$checkpointId = (int)($_GET['id'] ?? 0);

try {
    // Check if checkpoint exists
    $query = "SELECT id FROM checkpoints 
              WHERE id = :id 
              AND organization_id = :org_id 
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $checkpointId);
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        header('Location: index.php?error=' . urlencode('ไม่พบจุดตรวจ'));
        exit();
    }
    
    // Delete checkpoint and related NFC tags
    $db->beginTransaction();
    
    // Delete NFC tags
    $deleteTagsQuery = "DELETE FROM nfc_tags WHERE checkpoint_id = :checkpoint_id";
    $deleteTagsStmt = $db->prepare($deleteTagsQuery);
    $deleteTagsStmt->bindParam(':checkpoint_id', $checkpointId);
    $deleteTagsStmt->execute();
    
    // Delete checkpoint
    $deleteQuery = "DELETE FROM checkpoints WHERE id = :id";
    $deleteStmt = $db->prepare($deleteQuery);
    $deleteStmt->bindParam(':id', $checkpointId);
    $deleteStmt->execute();
    
    // Log activity
    logActivity($db, $admin_id, 'DELETE_CHECKPOINT', 'checkpoints', $checkpointId);
    
    $db->commit();
    
    header('Location: index.php?success=' . urlencode('ลบจุดตรวจสำเร็จ'));
    exit();
    
} catch (PDOException $e) {
    $db->rollback();
    header('Location: index.php?error=' . urlencode('เกิดข้อผิดพลาด: ' . $e->getMessage()));
    exit();
}
?>