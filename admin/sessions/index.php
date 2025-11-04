<?php
$page_title = 'รอบการตรวจ';
require_once '../includes/header.php';

// --- Get Data for Filters ---

// Get Users for filter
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

// --- Handle Filters ---
$params = [];
$whereClause = "WHERE es.organization_id = :org_id";
$params[':org_id'] = $admin_organization_id;

$filter_date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$filter_date_to = $_GET['date_to'] ?? date('Y-m-d');
$filter_user_id = (int)($_GET['user_id'] ?? 0);
$filter_status = $_GET['status'] ?? '';

if (!empty($filter_date_from)) {
    $whereClause .= " AND DATE(es.session_date) >= :date_from";
    $params[':date_from'] = $filter_date_from;
}
if (!empty($filter_date_to)) {
    $whereClause .= " AND DATE(es.session_date) <= :date_to";
    $params[':date_to'] = $filter_date_to;
}
if ($filter_user_id > 0) {
    $whereClause .= " AND es.user_id = :user_id";
    $params[':user_id'] = $filter_user_id;
}
if (!empty($filter_status)) {
    $whereClause .= " AND es.status = :status";
    $params[':status'] = $filter_status;
}

// --- Get Sessions Data (FIXED QUERY) ---
try {
    $query = "SELECT es.*, u.full_name as user_name, COUNT(er.id) as total_events
              FROM event_sessions es
              INNER JOIN users u ON es.user_id = u.id
              LEFT JOIN event_records er ON er.session_id = es.id
              $whereClause
              GROUP BY es.id
              ORDER BY es.start_time DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
    $sessions = []; // กำหนดให้เป็น array ว่างหากเกิด error
}

// Helper function for *session* status badges
function getSessionStatusBadge($status) {
    $badges = [
        'in_progress' => '<span class="badge bg-primary">กำลังดำเนินการ</span>',
        'completed' => '<span class="badge bg-success">เสร็จสิ้น</span>',
        'cancelled' => '<span class="badge bg-danger">ยกเลิก</span>',
    ];
    // ใช้ฟังก์ชัน getStatusBadge() เดิมจาก global (ที่ถูก include มา) เป็นตัวสำรอง
    return $badges[$status] ?? getStatusBadge($status);
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-clock-history"></i>
        รอบการตรวจ
    </h1>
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
                <label class="form-label">สถานะ</label>
                <select class="form-select" name="status">
                    <option value="">-- ทั้งหมด --</option>
                    <option value="in_progress" <?= $filter_status == 'in_progress' ? 'selected' : '' ?>>กำลังดำเนินการ</option>
                    <option value="completed" <?= $filter_status == 'completed' ? 'selected' : '' ?>>เสร็จสิ้น</option>
                    <option value="cancelled" <?= $filter_status == 'cancelled' ? 'selected' : '' ?>>ยกเลิก</option>
                </select>
            </div>
            <div class="col-md-12 d-flex justify-content-end">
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
                        <th>รหัสรอบ</th>
                        <th>ผู้ตรวจ</th>
                        <th>วันที่</th>
                        <th>เวลาเริ่ม - สิ้นสุด</th>
                        <th>สถานะ</th>
                        <th>ความคืบหน้า</th>
                        <th>บันทึก</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    
                    <?php foreach ($sessions as $session): ?>
                        <?php
                            $progress = 0;
                            if ($session['total_checkpoints'] > 0) {
                                $progress = round(($session['completed_checkpoints'] / $session['total_checkpoints']) * 100);
                            }
                        ?>
                        <tr>
                            <td>#<?= $session['id'] ?></td>
                            <td><?= htmlspecialchars($session['user_name']) ?></td>
                            <td><?= formatThaiDate($session['session_date'], false) ?></td>
                            <td>
                                <?= date('H:i', strtotime($session['start_time'])) ?> - 
                                <?= $session['end_time'] ? date('H:i', strtotime($session['end_time'])) : '-' ?>
                            </td>
                            <td>
                                <?= getSessionStatusBadge($session['status']) ?>
                            </td>
                            <td>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar" role="progressbar" 
                                         style="width: <?= $progress ?>%;" 
                                         aria-valuenow="<?= $progress ?>">
                                        <?= $progress ?>%
                                    </div>
                                </div>
                                <small class="text-muted">
                                    (<?= $session['completed_checkpoints'] ?> / <?= $session['total_checkpoints'] ?> จุด)
                                </small>
                            </td>
                            <td>
                                <span class="badge bg-info">
                                    <?= $session['total_events'] ?>
                                </span>
                            </td>
                            <td>
                                <a href="../events/index.php?session_id=<?= $session['id'] ?>" 
                                   class="btn btn-sm btn-info"
                                   data-bs-toggle="tooltip" 
                                   title="ดูบันทึกเหตุการณ์">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>