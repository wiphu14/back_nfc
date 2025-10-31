<?php
$page_title = 'แก้ไข NFC Tag';
require_once '../includes/header.php';

$tagId = (int)($_GET['id'] ?? 0);
$errors = [];

// Get tag data
try {
    $query = "SELECT n.*, c.organization_id 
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
    
    $tag = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    header('Location: index.php?error=' . urlencode('เกิดข้อผิดพลาด'));
    exit();
}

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
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $checkpoint_id = (int)($_POST['checkpoint_id'] ?? 0);
    $tag_type = sanitizeInput($_POST['tag_type'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if ($checkpoint_id === 0) {
        $errors[] = 'กรุณาเลือกจุดตรวจ';
    }
    
    // Update NFC tag
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            $query = "UPDATE nfc_tags SET 
                     checkpoint_id = :checkpoint_id,
                     tag_type = :tag_type,
                     is_active = :is_active,
                     updated_at = NOW()
                     WHERE id = :id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':checkpoint_id', $checkpoint_id);
            $stmt->bindParam(':tag_type', $tag_type);
            $stmt->bindParam(':is_active', $is_active);
            $stmt->bindParam(':id', $tagId);
            $stmt->execute();
            
            // Log activity
            logActivity($db, $admin_id, 'UPDATE_NFC_TAG', 'nfc_tags', $tagId);
            
            $db->commit();
            
            header('Location: index.php?success=' . urlencode('แก้ไข NFC Tag สำเร็จ'));
            exit();
            
        } catch (PDOException $e) {
            $db->rollback();
            $errors[] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
    
    // Update tag array with POST data
    $tag['checkpoint_id'] = $checkpoint_id;
    $tag['tag_type'] = $tag_type;
    $tag['is_active'] = $is_active;
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-pencil-square"></i>
        แก้ไข NFC Tag
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="index.php" class="btn btn-secondary">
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
                <label class="form-label">Tag UID</label>
                <input type="text" class="form-control" 
                       value="<?= htmlspecialchars($tag['tag_uid']) ?>" 
                       disabled>
                <small class="text-muted">ไม่สามารถแก้ไข Tag UID ได้</small>
            </div>
            
            <div class="mb-3">
                <label class="form-label">
                    จุดตรวจ <span class="text-danger">*</span>
                </label>
                <select class="form-select" name="checkpoint_id" required>
                    <option value="">-- เลือกจุดตรวจ --</option>
                    <?php foreach ($checkpoints as $cp): ?>
                        <option value="<?= $cp['id'] ?>" 
                                <?= $tag['checkpoint_id'] == $cp['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cp['checkpoint_code']) ?> - 
                            <?= htmlspecialchars($cp['checkpoint_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label">ประเภท Tag</label>
                <input type="text" class="form-control" 
                       name="tag_type" 
                       value="<?= htmlspecialchars($tag['tag_type'] ?? '') ?>">
            </div>
            
            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" 
                           name="is_active" id="is_active"
                           <?= $tag['is_active'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_active">
                        <strong>เปิดใช้งาน</strong>
                    </label>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">สถิติการใช้งาน</label>
                <div class="row">
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <span>จำนวนครั้งที่สแกน:</span>
                                    <strong><?= number_format($tag['scan_count']) ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <span>สแกนล่าสุด:</span>
                                    <strong>
                                        <?= $tag['last_scanned'] ? formatThaiDate($tag['last_scanned']) : '-' ?>
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <hr>
            
            <div class="d-flex justify-content-between">
                <a href="index.php" class="btn btn-secondary">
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

<?php require_once '../includes/footer.php'; ?>