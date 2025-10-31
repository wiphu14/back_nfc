<?php
$page_title = 'เพิ่มจุดตรวจใหม่';
require_once '../includes/header.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    $checkpoint_code = sanitizeInput($_POST['checkpoint_code'] ?? '');
    $checkpoint_name = sanitizeInput($_POST['checkpoint_name'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $location_detail = sanitizeInput($_POST['location_detail'] ?? '');
    $sequence_order = (int)($_POST['sequence_order'] ?? 0);
    $is_required = isset($_POST['is_required']) ? 1 : 0;
    $require_photo = isset($_POST['require_photo']) ? 1 : 0;
    $status = sanitizeInput($_POST['status'] ?? 'active');
    
    // Validation
    if (empty($checkpoint_code)) {
        $errors[] = 'กรุณากรอกรหัสจุดตรวจ';
    }
    
    if (empty($checkpoint_name)) {
        $errors[] = 'กรุณากรอกชื่อจุดตรวจ';
    }
    
    if ($sequence_order < 1) {
        $errors[] = 'กรุณากรอกลำดับที่ถูกต้อง';
    }
    
    // Check duplicate code
    if (empty($errors)) {
        try {
            $checkQuery = "SELECT id FROM checkpoints 
                          WHERE checkpoint_code = :code 
                          AND organization_id = :org_id 
                          LIMIT 1";
            $checkStmt = $db->prepare($checkQuery);
            $checkStmt->bindParam(':code', $checkpoint_code);
            $checkStmt->bindParam(':org_id', $admin_organization_id);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() > 0) {
                $errors[] = 'รหัสจุดตรวจนี้มีอยู่ในระบบแล้ว';
            }
        } catch (PDOException $e) {
            $errors[] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
    
    // Insert checkpoint
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            $query = "INSERT INTO checkpoints 
                     (organization_id, checkpoint_code, checkpoint_name, description, 
                      location_detail, sequence_order, is_required, require_photo, status) 
                     VALUES 
                     (:organization_id, :checkpoint_code, :checkpoint_name, :description,
                      :location_detail, :sequence_order, :is_required, :require_photo, :status)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':organization_id', $admin_organization_id);
            $stmt->bindParam(':checkpoint_code', $checkpoint_code);
            $stmt->bindParam(':checkpoint_name', $checkpoint_name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':location_detail', $location_detail);
            $stmt->bindParam(':sequence_order', $sequence_order);
            $stmt->bindParam(':is_required', $is_required);
            $stmt->bindParam(':require_photo', $require_photo);
            $stmt->bindParam(':status', $status);
            $stmt->execute();
            
            $checkpointId = $db->lastInsertId();
            
            // Log activity
            logActivity($db, $admin_id, 'CREATE_CHECKPOINT', 'checkpoints', $checkpointId);
            
            $db->commit();
            
            header('Location: index.php?success=' . urlencode('เพิ่มจุดตรวจสำเร็จ'));
            exit();
            
        } catch (PDOException $e) {
            $db->rollback();
            $errors[] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
}

// Get next sequence order
try {
    $seqQuery = "SELECT COALESCE(MAX(sequence_order), 0) + 1 as next_seq 
                 FROM checkpoints 
                 WHERE organization_id = :org_id";
    $seqStmt = $db->prepare($seqQuery);
    $seqStmt->bindParam(':org_id', $admin_organization_id);
    $seqStmt->execute();
    $nextSequence = $seqStmt->fetch(PDO::FETCH_ASSOC)['next_seq'];
} catch (PDOException $e) {
    $nextSequence = 1;
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-plus-circle-fill"></i>
        เพิ่มจุดตรวจใหม่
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
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">
                            รหัสจุดตรวจ <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" name="checkpoint_code" 
                               value="<?= htmlspecialchars($_POST['checkpoint_code'] ?? '') ?>" 
                               required>
                        <small class="text-muted">เช่น CP001, GATE-A เป็นต้น</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">
                            ชื่อจุดตรวจ <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" name="checkpoint_name" 
                               value="<?= htmlspecialchars($_POST['checkpoint_name'] ?? '') ?>" 
                               required>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">รายละเอียด</label>
                <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label">สถานที่</label>
                <input type="text" class="form-control" name="location_detail" 
                       value="<?= htmlspecialchars($_POST['location_detail'] ?? '') ?>"
                       placeholder="เช่น อาคาร A ชั้น 2">
            </div>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">
                            ลำดับที่ <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="sequence_order" 
                               value="<?= htmlspecialchars($_POST['sequence_order'] ?? $nextSequence) ?>" 
                               min="1" required>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">
                            สถานะ <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" name="status" required>
                            <option value="active" <?= ($_POST['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>
                                ใช้งาน
                            </option>
                            <option value="inactive" <?= ($_POST['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>
                                ปิดใช้งาน
                            </option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" 
                                   name="is_required" id="is_required"
                                   <?= isset($_POST['is_required']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_required">
                                <strong>จุดตรวจบังคับ</strong>
                                <br>
                                <small class="text-muted">
                                    ผู้ใช้ต้องตรวจจุดนี้ก่อนจึงจะสิ้นสุดรอบได้
                                </small>
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" 
                                   name="require_photo" id="require_photo"
                                   <?= isset($_POST['require_photo']) || !isset($_POST['checkpoint_code']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="require_photo">
                                <strong>บังคับถ่ายรูป</strong>
                                <br>
                                <small class="text-muted">
                                    ผู้ใช้ต้องถ่ายรูปประกอบการบันทึก
                                </small>
                            </label>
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