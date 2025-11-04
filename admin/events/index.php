<?php
$page_title = 'บันทึกเหตุการณ์';
require_once '../includes/header.php';

// --- Get Data for Filters ---

// Get Users
try {
    $userQuery = "SELECT id, full_name 
                  FROM users 
                  WHERE organization_id = :org_id 
                  ORDER BY full_name ASC";
    $userStmt = $db->prepare($userQuery);
    $userStmt->bindParam(':org_id', $admin_organization_id);
    $userStmt->execute();
    $users = $userStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $users = [];
}

// Get Checkpoints
try {
    $cpQuery = "SELECT id, checkpoint_code, checkpoint_name 
                FROM checkpoints 
                WHERE organization_id = :org_id 
                ORDER BY sequence_order ASC";
    $cpStmt = $db->prepare($cpQuery);
    $cpStmt->bindParam(':org_id', $admin_organization_id);
    $cpStmt->execute();
    $checkpoints = $cpStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $checkpoints = [];
}

// --- Handle Filters ---
$params = [];
$whereClause = "WHERE es.organization_id = :org_id";
$params[':org_id'] = $admin_organization_id;

$filter_session_id = (int)($_GET['session_id'] ?? 0);
$filter_user_id = (int)($_GET['user_id'] ?? 0);
$filter_checkpoint_id = (int)($_GET['checkpoint_id'] ?? 0);
$filter_date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-7 days'));
$filter_date_to = $_GET['date_to'] ?? date('Y-m-d');

if ($filter_session_id > 0) {
    $whereClause .= " AND er.session_id = :session_id";
    $params[':session_id'] = $filter_session_id;
}
if ($filter_user_id > 0) {
    $whereClause .= " AND er.user_id = :user_id";
    $params[':user_id'] = $filter_user_id;
}
if ($filter_checkpoint_id > 0) {
    $whereClause .= " AND er.checkpoint_id = :checkpoint_id";
    $params[':checkpoint_id'] = $filter_checkpoint_id;
}
if (!empty($filter_date_from)) {
    $whereClause .= " AND DATE(er.scan_time) >= :date_from";
    $params[':date_from'] = $filter_date_from;
}
if (!empty($filter_date_to)) {
    $whereClause .= " AND DATE(er.scan_time) <= :date_to";
    $params[':date_to'] = $filter_date_to;
}

// --- Get Events Data ---
try {
    $query = "SELECT er.*, u.full_name as user_name, c.checkpoint_name, c.checkpoint_code, es.session_code
              FROM event_records er
              INNER JOIN event_sessions es ON er.session_id = es.id
              INNER JOIN users u ON er.user_id = u.id
              INNER JOIN checkpoints c ON er.checkpoint_id = c.id
              $whereClause
              ORDER BY er.scan_time DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
    $events = []; // กำหนดให้เป็น array ว่างหากเกิด error
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-journal-text"></i>
        บันทึกเหตุการณ์
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <?php if ($filter_session_id): ?>
             <a href="index.php" class="btn btn-secondary me-2">
                <i class="bi bi-list-ul"></i>
                ดูเหตุการณ์ทั้งหมด
            </a>
            <a href="../sessions/index.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i>
                กลับไปหน้า Session
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body">
        <h5 class="card-title">
            <i class="bi bi-filter"></i>
            กรองข้อมูล
        </h5>
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">วันที่เริ่มต้น</label>
                <input type="date" class="form-control" name="date_from" 
                       value="<?= htmlspecialchars($filter_date_from) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">วันที่สิ้นสุด</label>
                <input type="date" class="form-control" name="date_to" 
                       value="<?= htmlspecialchars($filter_date_to) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">รหัสรอบ (Session ID)</label>
                <input type="number" class="form-control" name="session_id" 
                       value="<?= $filter_session_id > 0 ? $filter_session_id : '' ?>" 
                       placeholder="เช่น 123">
            </div>
            <div class="col-md-3">
                <label class="form-label">ผู้ตรวจ</label>
                <select class="form-select" name="user_id">
                    <option value="">-- ทั้งหมด --</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= $user['id'] ?>" <?= $filter_user_id == $user['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($user['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">จุดตรวจ</label>
                <select class="form-select" name="checkpoint_id">
                    <option value="">-- ทั้งหมด --</option>
                    <?php foreach ($checkpoints as $cp): ?>
                        <option value="<?= $cp['id'] ?>" <?= $filter_checkpoint_id == $cp['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cp['checkpoint_code']) ?> - <?= htmlspecialchars($cp['checkpoint_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-9 d-flex align-items-end justify-content-end">
                <a href="index.php" class="btn btn-secondary me-2">
                    <i class="bi bi-x-circle"></i>
                    ล้างตัวกรอง
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i>
                    ค้นหา
                </button>
            </div>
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
                        <th>รอบ</th>
                        <th>จุดตรวจ</th>
                        <th>ผู้ตรวจ</th>
                        <th>เวลาสแกน</th>
                        <th>บันทึก</th>
                        <th>รูปภาพ</th>
                    </tr>
                </thead>
                <tbody>
                    
                    <?php foreach ($events as $event): ?>
                        <tr>
                            <td><?= $event['id'] ?></td>
                            <td>
                                <a href="?session_id=<?= $event['session_id'] ?>">
                                    <?= htmlspecialchars($event['session_code']) ?>
                                </a>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($event['checkpoint_code']) ?></strong>
                                <br>
                                <small class="text-muted">
                                    <?= htmlspecialchars($event['checkpoint_name']) ?>
                                </small>
                            </td>
                            <td><?= htmlspecialchars($event['user_name']) ?></td>
                            <td><?= formatThaiDate($event['scan_time']) ?></td>
                            <td><?= htmlspecialchars($event['event_note'] ?? '-') ?></td>
                            <td>
                                <?php if (!empty($event['image_path'])): ?>
                                    <?php
                                        $imageUrl = UPLOAD_URL . ltrim($event['image_path'], '/');
                                        $thumbnailUrl = !empty($event['image_thumbnail']) 
                                            ? UPLOAD_URL . ltrim($event['image_thumbnail'], '/') 
                                            : $imageUrl;
                                    ?>
                                    <a href="#" data-bs-toggle="modal" 
                                       data-bs-target="#imageModal" 
                                       data-image-url="<?= $imageUrl ?>">
                                        <img src="<?= $thumbnailUrl ?>" alt="Event Image" 
                                             style="width: 100px; height: 100px; object-fit: cover; border-radius: 5px;">
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="imageModalLabel">รูปภาพประกอบ</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <img id="modalImage" src="" class="img-fluid" alt="Event Image" style="max-height: 80vh;">
      </div>
    </div>
  </div>
</div>

<script>
// Handle Image Modal
document.addEventListener('DOMContentLoaded', function() {
    var imageModal = document.getElementById('imageModal');
    if (imageModal) {
        imageModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var imageUrl = button.getAttribute('data-image-url');
            var modalImage = imageModal.querySelector('#modalImage');
            modalImage.src = imageUrl;
        });
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>