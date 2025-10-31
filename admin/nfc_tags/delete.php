<?php
require_once '../includes/auth_check.php';

$tagId = (int)($_GET['id'] ?? 0);

try {
    // Check if tag exists
    $query = "SELECT n.id 
              FROM nfc_tags n
              INNER JOIN checkpoints c ON n.checkpoint_id = c.id
              WHERE n.id = :id 
              AND c.organization_id = :org_id 
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $tagId);
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        header('Location: index.php?error=' . urlencode('ไม่พบ NFC Tag'));
        exit();
    }
    
    // Delete tag
    $db->beginTransaction();
    
    $deleteQuery = "DELETE FROM nfc_tags WHERE id = :id";
    $deleteStmt = $db->prepare($deleteQuery);
    $deleteStmt->bindParam(':id', $tagId);
    $deleteStmt->execute();
    
    // Log activity
    logActivity($db, $admin_id, 'DELETE_NFC_TAG', 'nfc_tags', $tagId);
    
    $db->commit();
    
    header('Location: index.php?success=' . urlencode('ลบ NFC Tag สำเร็จ'));
    exit();
    
} catch (PDOException $e) {
    $db->rollback();
    header('Location: index.php?error=' . urlencode('เกิดข้อผิดพลาด: ' . $e->getMessage()));
    exit();
}
?>
```

