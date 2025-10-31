<?php
$page_title = 'แก้ไขผู้ใช้';
require_once '../includes/header.php';

$userId = (int)($_GET['id'] ?? 0);
$errors = [];

// Get user data
try {
    $query = "SELECT * FROM users 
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
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    header('Location: index.php?error=' . urlencode('เกิดข้อผิดพลาด'));
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $role = sanitizeInput($_POST['role'] ?? 'user');
    $status = sanitizeInput($_POST['status'] ?? 'active');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($full_name)) {
        $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
    }
    
    // Validate password if provided
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
        }
        
        if ($password !== $confirm_password) {
            $errors[] = 'รหัสผ่านไม่ตรงกัน';
        }
    }
    
    // Update user
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            if (!empty($password)) {
                // Update with new password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                $query = "UPDATE users SET 
                         full_name = :full_name,
                         email = :email,
                         phone = :phone,
                         role = :role,
                         status = :status,
                         password = :password,
                         updated_at = NOW()
                         WHERE id = :id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':password', $hashedPassword);
            } else {
                // Update without changing password
                $query = "UPDATE users SET 
                         full_name = :full_name,
                         email = :email,
                         phone = :phone,
                         role = :role,
                         status = :status,
                         updated_at = NOW()
                         WHERE id = :id";
                
                $stmt = $db->prepare($query);
            }
            
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $userId);
            $stmt->execute();
            
            // Log activity
            logActivity($db, $admin_id, 'UPDATE_USER', 'users', $userId);
            
            $db->commit();
            
            header('Location: index.php?success=' . urlencode('แก้ไขผู้ใช้สำเร็จ'));
            exit();
            
        } catch (PDOException $e) {
            $db->rollback();
            $errors[] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
    
    // Update user array with POST data
    $user['full_name'] = $full_name;
    $user['email'] = $email;
    $user['phone'] = $phone;
    $user['role'] = $role;
    $user['status'] = $status;
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-pencil-square"></i>
        แก้ไขผู้ใช้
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
                        <label class="form-label">ชื่อผู้ใช้</label>
                        <input type="text" class="form-control" 
                               value="<?= htmlspecialchars($user['username']) ?>" 
                               disabled>
                        <small class="text-muted">ไม่สามารถแก้ไขชื่อผู้ใช้ได้</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">
                            ชื่อ-นามสกุล <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" name="full_name" 
                               value="<?= htmlspecialchars($user['full_name']) ?>" 
                               required>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">รหัสผ่านใหม่</label>
                        <input type="password" class="form-control" name="password">
                        <small class="text-muted">เว้นว่างหากไม่ต้องการเปลี่ยน</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">ยืนยันรหัสผ่านใหม่</label>
                        <input type="password" class="form-control" name="confirm_password">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">อีเมล</label>
                        <input type="email" class="form-control" name="email" 
                               value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">เบอร์โทรศัพท์</label>
                        <input type="text" class="form-control" name="phone" 
                               value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">
                            บทบาท <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" name="role" required>
                            <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>
                                ผู้ใช้งาน
                            </option>
                            <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>
                                ผู้ดูแลระบบ
                            </option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">
                            สถานะ <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" name="status" required>
                            <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>
                                ใช้งาน
                            </option>
                            <option value="inactive" <?= $user['status'] === 'inactive' ? 'selected' : '' ?>>
                                ปิดใช้งาน
                            </option>
                        </select>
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