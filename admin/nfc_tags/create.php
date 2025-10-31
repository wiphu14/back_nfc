<?php
$page_title = 'เพิ่ม NFC Tag ใหม่';
require_once '../includes/header.php';

$checkpointFilter = (int)($_GET['checkpoint_id'] ?? 0);
$errors = [];

// Get checkpoints
try {
    $query = "SELECT id, checkpoint_code, checkpoint_name 
              FROM checkpoints 
              WHERE organization_id = :org_id 
              AND status = 'active'
              ORDER BY sequence_order ASC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    $checkpoints = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $checkpoints = [];
    $errors[] = 'ไม่สามารถโหลดรายการจุดตรวจได้';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $checkpoint_id = (int)($_POST['checkpoint_id'] ?? 0);
    $tag_uid = strtoupper(sanitizeInput($_POST['tag_uid'] ?? ''));
    $tag_type = sanitizeInput($_POST['tag_type'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if ($checkpoint_id === 0) {
        $errors[] = 'กรุณาเลือกจุดตรวจ';
    }
    
    if (empty($tag_uid)) {
        $errors[] = 'กรุณากรอก Tag UID';
    }
    
    // Check duplicate tag
    if (empty($errors)) {
        try {
            $checkQuery = "SELECT id FROM nfc_tags WHERE tag_uid = :tag_uid LIMIT 1";
            $checkStmt = $db->prepare($checkQuery);
            $checkStmt->bindParam(':tag_uid', $tag_uid);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() > 0) {
                $errors[] = 'Tag UID นี้มีอยู่ในระบบแล้ว';
            }
        } catch (PDOException $e) {
            $errors[] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
    
    // Insert NFC tag
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            $query = "INSERT INTO nfc_tags 
                     (checkpoint_id, tag_uid, tag_type, is_active) 
                     VALUES 
                     (:checkpoint_id, :tag_uid, :tag_type, :is_active)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':checkpoint_id', $checkpoint_id);
            $stmt->bindParam(':tag_uid', $tag_uid);
            $stmt->bindParam(':tag_type', $tag_type);
            $stmt->bindParam(':is_active', $is_active);
            $stmt->execute();
            
            $tagId = $db->lastInsertId();
            
            // Log activity
            logActivity($db, $admin_id, 'CREATE_NFC_TAG', 'nfc_tags', $tagId);
            
            $db->commit();
            
            header('Location: index.php?success=' . urlencode('เพิ่ม NFC Tag สำเร็จ'));
            exit();
            
        } catch (PDOException $e) {
            $db->rollback();
            $errors[] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-plus-circle-fill"></i>
        เพิ่ม NFC Tag ใหม่
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="index.php<?= $checkpointFilter ? '?checkpoint_id=' . $checkpointFilter : '' ?>" 
           class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i>
            กลับ
        </a>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <h6 class="alert-heading">
            <i class="bi bi-exclamation-triangle-fill"></i>
            พบข้อผิดพลาด:
        </h6>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">
                    จุดตรวจ <span class="text-danger">*</span>
                </label>
                <select class="form-select" name="checkpoint_id" required>
                    <option value="">-- เลือกจุดตรวจ --</option>
                    <?php foreach ($checkpoints as $cp): ?>
                        <option value="<?= $cp['id'] ?>" 
                                <?= ($checkpointFilter == $cp['id'] || ($_POST['checkpoint_id'] ?? 0) == $cp['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cp['checkpoint_code']) ?> - 
                            <?= htmlspecialchars($cp['checkpoint_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label">
                    Tag UID <span class="text-danger">*</span>
                </label>
                <input type="text" class="form-control text-uppercase" 
                       name="tag_uid" 
                       value="<?= htmlspecialchars($_POST['tag_uid'] ?? '') ?>" 
                       placeholder="04:AB:CD:EF:12:34:56"
                       required>
                <small class="text-muted">
                    รูปแบบ: XX:XX:XX:XX... (ตัวอักษรพิมพ์ใหญ่)
                </small>
            </div>
            
            <div class="mb-3">
                <label class="form-label">ประเภท Tag</label>
                <input type="text" class="form-control" 
                       name="tag_type" 
                       value="<?= htmlspecialchars($_POST['tag_type'] ?? '') ?>" 
                       placeholder="เช่น MIFARE Classic, NFC Type A">
            </div>
            
            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" 
                           name="is_active" id="is_active"
                           <?= isset($_POST['is_active']) || !isset($_POST['tag_uid']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_active">
                        <strong>เปิดใช้งาน</strong>
                    </label>
                </div>
            </div>
            
            <hr>
            
            <div class="d-flex justify-content-between">
                <a href="index.php<?= $checkpointFilter ? '?checkpoint_id=' . $checkpointFilter : '' ?>" 
                   class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i>
                    ยกเลิก
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i>
                    บันทึก
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Auto uppercase tag_uid input
document.querySelector('input[name="tag_uid"]').addEventListener('input', function(e) {
    e.target.value = e.target.value.toUpperCase();
});
</script>

<?php require_once '../includes/footer.php'; ?>