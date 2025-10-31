<?php
$page_title = 'จัดการจุดตรวจ';
require_once '../includes/header.php';

// Get checkpoints list
try {
    $query = "SELECT c.*,
              (SELECT COUNT(*) FROM nfc_tags WHERE checkpoint_id = c.id AND is_active = 1) as nfc_count
              FROM checkpoints c
              WHERE c.organization_id = :org_id
              ORDER BY c.sequence_order ASC, c.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    $checkpoints = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
}

// Handle messages
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

function getRequiredBadge($isRequired) {
    return $isRequired 
        ? '<span class="badge bg-danger">บังคับ</span>'
        : '<span class="badge bg-success">ไม่บังคับ</span>';
}

function getStatusBadge($status) {
    return $status === 'active'
        ? '<span class="badge bg-success">ใช้งาน</span>'
        : '<span class="badge bg-secondary">ปิดใช้งาน</span>';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-geo-alt-fill"></i>
        จัดการจุดตรวจ
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="create.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i>
            เพิ่มจุดตรวจใหม่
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
                        <th>ลำดับ</th>
                        <th>รหัสจุดตรวจ</th>
                        <th>ชื่อจุดตรวจ</th>
                        <th>สถานที่</th>
                        <th>บังคับตรวจ</th>
                        <th>ถ่ายรูป</th>
                        <th>NFC Tags</th>
                        <th>สถานะ</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($checkpoints)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted">
                                ไม่มีข้อมูล
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($checkpoints as $checkpoint): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-primary">
                                        <?= $checkpoint['sequence_order'] ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($checkpoint['checkpoint_code']) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($checkpoint['checkpoint_name']) ?></td>
                                <td>
                                    <?= htmlspecialchars($checkpoint['location_detail'] ?? '-') ?>
                                </td>
                                <td><?= getRequiredBadge($checkpoint['is_required']) ?></td>
                                <td>
                                    <?php if ($checkpoint['require_photo']): ?>
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                    <?php else: ?>
                                        <i class="bi bi-x-circle-fill text-secondary"></i>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?= $checkpoint['nfc_count'] ?> tags
                                    </span>
                                </td>
                                <td><?= getStatusBadge($checkpoint['status']) ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?= $checkpoint['id'] ?>" 
                                           class="btn btn-warning"
                                           data-bs-toggle="tooltip" 
                                           title="แก้ไข">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="../nfc_tags/index.php?checkpoint_id=<?= $checkpoint['id'] ?>" 
                                           class="btn btn-info"
                                           data-bs-toggle="tooltip" 
                                           title="จัดการ NFC Tags">
                                            <i class="bi bi-tag-fill"></i>
                                        </a>
                                        <a href="delete.php?id=<?= $checkpoint['id'] ?>" 
                                           class="btn btn-danger"
                                           onclick="return confirmDelete(this.href, 'ยืนยันการลบจุดตรวจ?', 'NFC Tags และข้อมูลที่เกี่ยวข้องจะถูกลบด้วย')"
                                           data-bs-toggle="tooltip" 
                                           title="ลบ">
                                            <i class="bi bi-trash"></i>
                                        </a>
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