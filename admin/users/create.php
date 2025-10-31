<?php
$page_title = 'เพิ่มผู้ใช้ใหม่';
require_once '../includes/header.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $role = sanitizeInput($_POST['role'] ?? 'user');
    $status = sanitizeInput($_POST['status'] ?? 'active');
    
    // Validation
    if (empty($username)) {
        $errors[] = 'กรุณากรอกชื่อผู้ใช้';
    } elseif (strlen($username) < 3) {
        $errors[] = 'ชื่อผู้ใช้ต้องมีอย่างน้อย 3 ตัวอักษร';
    }
    
    if (empty($password)) {
        $errors[] = 'กรุณากรอกรหัสผ่าน';
    } elseif (strlen($password) < 6) {
        $errors[] = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'รหัสผ่านไม่ตรงกัน';
    }
    
    if (empty($full_name)) {
        $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
    }
    
    // Check duplicate username
    if (empty($errors)) {
        try {
            $checkQuery = "SELECT id FROM users WHERE username = :username LIMIT 1";
            $checkStmt = $db->prepare($checkQuery);
            $checkStmt->bindParam(':username', $username);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() > 0) {
                $errors[] = 'ชื่อผู้ใช้นี้มีอยู่ในระบบแล้ว';
            }
        } catch (PDOException $e) {
            $errors[] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
    
    // Insert user
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users 
                     (organization_id, username, password, full_name, email, phone, role, status) 
                     VALUES 
                     (:organization_id, :username, :password, :full_name, :email, :phone, :role, :status)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':organization_id', $admin_organization_id);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':password', $hashedPassword);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':status', $status);
            $stmt->execute();
            
            $userId = $db->lastInsertId();
            
            // Log activity
            logActivity($db, $admin_id, 'CREATE_USER', 'users', $userId);
            
            $db->commit();
            
            header('Location: index.php?success=' . urlencode('เพิ่มผู้ใช้สำเร็จ'));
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
        <i class="bi bi-person-plus-fill"></i>
        เพิ่มผู้ใช้ใหม่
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
                            ชื่อผู้ใช้ <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" name="username" 
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" 
                               required>
                        <small class="text-muted">ต้องมีอย่างน้อย 3 ตัวอักษร</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">
                            ชื่อ-นามสกุล <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" name="full_name" 
                               value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" 
                               required>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">
                            รหัสผ่าน <span class="text-danger">*</span>
                        </label>
                        <input type="password" class="form-control" name="password" required>
                        <small class="text-muted">ต้องมีอย่างน้อย 6 ตัวอักษร</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">
                            ยืนยันรหัสผ่าน <span class="text-danger">*</span>
                        </label>
                        <input type="password" class="form-control" name="confirm_password" required>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">อีเมล</label>
                        <input type="email" class="form-control" name="email" 
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">เบอร์โทรศัพท์</label>
                        <input type="text" class="form-control" name="phone" 
                               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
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
                            <option value="user" <?= ($_POST['role'] ?? '') === 'user' ? 'selected' : '' ?>>
                                ผู้ใช้งาน
                            </option>
                            <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>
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