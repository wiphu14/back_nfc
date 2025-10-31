<?php
$page_title = 'จัดการผู้ใช้';
require_once '../includes/header.php';

// Get users list
try {
    $query = "SELECT u.*, o.name as organization_name 
              FROM users u
              INNER JOIN organizations o ON u.organization_id = o.id
              WHERE u.organization_id = :org_id
              ORDER BY u.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
}

// Handle messages
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

function getRoleBadge($role) {
    return $role === 'admin' 
        ? '<span class="badge bg-danger">ผู้ดูแลระบบ</span>'
        : '<span class="badge bg-primary">ผู้ใช้งาน</span>';
}

function getStatusBadge($status) {
    return $status === 'active'
        ? '<span class="badge bg-success">ใช้งาน</span>'
        : '<span class="badge bg-secondary">ปิดใช้งาน</span>';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-people-fill"></i>
        จัดการผู้ใช้
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="create.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i>
            เพิ่มผู้ใช้ใหม่
        </a>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill"></i>
        <?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ชื่อผู้ใช้</th>
                        <th>ชื่อ-นามสกุล</th>
                        <th>อีเมล</th>
                        <th>เบอร์โทร</th>
                        <th>บทบาท</th>
                        <th>สถานะ</th>
                        <th>วันที่สร้าง</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted">
                                ไม่มีข้อมูล
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= $user['id'] ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($user['username']) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($user['full_name']) ?></td>
                                <td><?= htmlspecialchars($user['email'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($user['phone'] ?? '-') ?></td>
                                <td><?= getRoleBadge($user['role']) ?></td>
                                <td><?= getStatusBadge($user['status']) ?></td>
                                <td><?= formatThaiDate($user['created_at']) ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?= $user['id'] ?>" 
                                           class="btn btn-warning"
                                           data-bs-toggle="tooltip" 
                                           title="แก้ไข">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if ($user['id'] != $admin_id): ?>
                                            <a href="delete.php?id=<?= $user['id'] ?>" 
                                               class="btn btn-danger"
                                               onclick="return confirmDelete(this.href, 'ยืนยันการลบผู้ใช้?', 'ข้อมูลผู้ใช้และข้อมูลที่เกี่ยวข้องจะถูกลบทั้งหมด')"
                                               data-bs-toggle="tooltip" 
                                               title="ลบ">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>