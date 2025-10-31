<?php
$page_title = 'แก้ไขจุดตรวจ';
require_once '../includes/header.php';

$checkpointId = (int)($_GET['id'] ?? 0);
$errors = [];

// Get checkpoint data
try {
    $query = "SELECT * FROM checkpoints 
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
    
    $checkpoint = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    header('Location: index.php?error=' . urlencode('เกิดข้อผิดพลาด'));
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $checkpoint_name = sanitizeInput($_POST['checkpoint_name'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $location_detail = sanitizeInput($_POST['location_detail'] ?? '');
    $sequence_order = (int)($_POST['sequence_order'] ?? 0);
    $is_required = isset($_POST['is_required']) ? 1 : 0;
    $require_photo = isset($_POST['require_photo']) ? 1 : 0;
    $status = sanitizeInput($_POST['status'] ?? 'active');
    
    // Validation
    if (empty($checkpoint_name)) {
        $errors[] = 'กรุณากรอกชื่อจุดตรวจ';
    }
    
    if ($sequence_order < 1) {
        $errors[] = 'กรุณากรอกลำดับที่ถูกต้อง';
    }
    
    // Update checkpoint
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            $query = "UPDATE checkpoints SET 
                     checkpoint_name = :checkpoint_name,
                     description = :description,
                     location_detail = :location_detail,
                     sequence_order = :sequence_order,
                     is_required = :is_required,
                     require_photo = :require_photo,
                     status = :status,
                     updated_at = NOW()
                     WHERE id = :id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':checkpoint_name', $checkpoint_name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':location_detail', $location_detail);
            $stmt->bindParam(':sequence_order', $sequence_order);
            $stmt->bindParam(':is_required', $is_required);
            $stmt->bindParam(':require_photo', $require_photo);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $checkpointId);
            $stmt->execute();
            
            // Log activity
            logActivity($db, $admin_id, 'UPDATE_CHECKPOINT', 'checkpoints', $checkpointId);
            
            $db->commit();
            
            header('Location: index.php?success=' . urlencode('แก้ไขจุดตรวจสำเร็จ'));
            exit();
            
        } catch (PDOException $e) {
            $db->rollback();
            $errors[] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
    
    // Update checkpoint array with POST data
    $checkpoint['checkpoint_name'] = $checkpoint_name;
    $checkpoint['description'] = $description;
    $checkpoint['location_detail'] = $location_detail;
    $checkpoint['sequence_order'] = $sequence_order;
    $checkpoint['is_required'] = $is_required;
    $checkpoint['require_photo'] = $require_photo;
    $checkpoint['status'] = $status;
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-pencil-square"></i>
        แก้ไขจุดตรวจ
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
                        <label class="form-label">รหัสจุดตรวจ</label>
                        <input type="text" class="form-control" 
                               value="<?= htmlspecialchars($checkpoint['checkpoint_code']) ?>" 
                               disabled>
                        <small class="text-muted">ไม่สามารถแก้ไขรหัสจุดตรวจได้</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">
                            ชื่อจุดตรวจ <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" name="checkpoint_name" 
                               value="<?= htmlspecialchars($checkpoint['checkpoint_name']) ?>" 
                               required>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">รายละเอียด</label>
                <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($checkpoint['description'] ?? '') ?></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label">สถานที่</label>
                <input type="text" class="form-control" name="location_detail" 
                       value="<?= htmlspecialchars($checkpoint['location_detail'] ?? '') ?>">
            </div>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">
                            ลำดับที่ <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="sequence_order" 
                               value="<?= $checkpoint['sequence_order'] ?>" 
                               min="1" required>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">
                            สถานะ <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" name="status" required>
                            <option value="active" <?= $checkpoint['status'] === 'active' ? 'selected' : '' ?>>
                                ใช้งาน
                            </option>
                            <option value="inactive" <?= $checkpoint['status'] === 'inactive' ? 'selected' : '' ?>>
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
                                   <?= $checkpoint['is_required'] ? 'checked' : '' ?>>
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
                                   <?= $checkpoint['require_photo'] ? 'checked' : '' ?>>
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