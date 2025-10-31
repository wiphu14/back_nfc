<?php
$page_title = 'จัดการ NFC Tags';
require_once '../includes/header.php';

$checkpointFilter = (int)($_GET['checkpoint_id'] ?? 0);

// Get checkpoints for filter
try {
    $checkpointsQuery = "SELECT id, checkpoint_code, checkpoint_name 
                         FROM checkpoints 
                         WHERE organization_id = :org_id 
                         AND status = 'active'
                         ORDER BY sequence_order ASC";
    $checkpointsStmt = $db->prepare($checkpointsQuery);
    $checkpointsStmt->bindParam(':org_id', $admin_organization_id);
    $checkpointsStmt->execute();
    $checkpoints = $checkpointsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $checkpoints = [];
}

// Get NFC tags list
try {
    $query = "SELECT n.*, c.checkpoint_code, c.checkpoint_name 
              FROM nfc_tags n
              INNER JOIN checkpoints c ON n.checkpoint_id = c.id
              WHERE c.organization_id = :org_id";
    
    if ($checkpointFilter > 0) {
        $query .= " AND n.checkpoint_id = :checkpoint_id";
    }
    
    $query .= " ORDER BY n.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':org_id', $admin_organization_id);
    
    if ($checkpointFilter > 0) {
        $stmt->bindParam(':checkpoint_id', $checkpointFilter);
    }
    
    $stmt->execute();
    $nfcTags = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
}

// Handle messages
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

function getStatusBadge($status) {
    return $status 
        ? '<span class="badge bg-success">ใช้งาน</span>'
        : '<span class="badge bg-secondary">ปิดใช้งาน</span>';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-tag-fill"></i>
        จัดการ NFC Tags
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="create.php<?= $checkpointFilter ? '?checkpoint_id=' . $checkpointFilter : '' ?>" 
           class="btn btn-primary">
            <i class="bi bi-plus-circle"></i>
            เพิ่ม NFC Tag ใหม่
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

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">กรองตามจุดตรวจ</label>
                <select class="form-select" name="checkpoint_id" onchange="this.form.submit()">
                    <option value="">-- ทั้งหมด --</option>
                    <?php foreach ($checkpoints as $cp): ?>
                        <option value="<?= $cp['id'] ?>" <?= $checkpointFilter == $cp['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cp['checkpoint_code']) ?> - 
                            <?= htmlspecialchars($cp['checkpoint_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($checkpointFilter): ?>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <a href="index.php" class="btn btn-secondary d-block">
                        <i class="bi bi-x-circle"></i>
                        ล้างตัวกรอง
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tag UID</th>
                        <th>จุดตรวจ</th>
                        <th>ประเภท</th>
                        <th>จำนวนครั้งที่สแกน</th>
                        <th>สแกนล่าสุด</th>
                        <th>สถานะ</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($nfcTags)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted">
                                ไม่มีข้อมูล
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($nfcTags as $tag): ?>
                            <tr>
                                <td><?= $tag['id'] ?></td>
                                <td>
                                    <code><?= htmlspecialchars($tag['tag_uid']) ?></code>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($tag['checkpoint_code']) ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($tag['checkpoint_name']) ?>
                                    </small>
                                </td>
                                <td><?= htmlspecialchars($tag['tag_type'] ?? '-') ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?= number_format($tag['scan_count']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= $tag['last_scanned'] ? formatThaiDate($tag['last_scanned']) : '-' ?>
                                </td>
                                <td><?= getStatusBadge($tag['is_active']) ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?= $tag['id'] ?>" 
                                           class="btn btn-warning"
                                           data-bs-toggle="tooltip" 
                                           title="แก้ไข">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="delete.php?id=<?= $tag['id'] ?>" 
                                           class="btn btn-danger"
                                           onclick="return confirmDelete(this.href, 'ยืนยันการลบ NFC Tag?')"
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