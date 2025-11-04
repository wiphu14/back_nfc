<?php
/**
 * Admin Dashboard
 * หน้าแดชบอร์ดหลักสำหรับผู้ดูแลระบบ
 */

$page_title = 'Dashboard';
require_once 'includes/header.php';

// Get statistics
$error = null;
$userCount = 0;
$checkpointCount = 0;
$nfcTagCount = 0;
$sessionCount = 0;
$todaySessionCount = 0;
$activeUserCount = 0;

try {
    // Count users
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE organization_id = :org_id");
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    $userCount = $stmt->fetch()['count'];

    // Count active users
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE organization_id = :org_id AND status = 'active'");
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    $activeUserCount = $stmt->fetch()['count'];

    // Count checkpoints
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM checkpoints WHERE organization_id = :org_id");
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    $checkpointCount = $stmt->fetch()['count'];

    // Count NFC tags
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM nfc_tags n 
                          INNER JOIN checkpoints c ON n.checkpoint_id = c.id 
                          WHERE c.organization_id = :org_id");
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    $nfcTagCount = $stmt->fetch()['count'];

    // Count sessions
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM event_sessions WHERE organization_id = :org_id");
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    $sessionCount = $stmt->fetch()['count'];

    // Count today's sessions
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM event_sessions 
                          WHERE organization_id = :org_id 
                          AND DATE(created_at) = CURDATE()");
    $stmt->bindParam(':org_id', $admin_organization_id);
    $stmt->execute();
    $todaySessionCount = $stmt->fetch()['count'];

    // Get recent sessions
    $recentSessionsQuery = "SELECT 
                            es.*,
                            u.full_name as user_name,
                            COUNT(er.id) as event_count
                            FROM event_sessions es
                            INNER JOIN users u ON es.user_id = u.id
                            LEFT JOIN event_records er ON es.id = er.session_id
                            WHERE es.organization_id = :org_id
                            GROUP BY es.id
                            ORDER BY es.created_at DESC
                            LIMIT 5";
    $recentSessionsStmt = $db->prepare($recentSessionsQuery);
    $recentSessionsStmt->bindParam(':org_id', $admin_organization_id);
    $recentSessionsStmt->execute();
    $recentSessions = $recentSessionsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Get recent users
    $recentUsersQuery = "SELECT * FROM users 
                         WHERE organization_id = :org_id 
                         ORDER BY created_at DESC 
                         LIMIT 5";
    $recentUsersStmt = $db->prepare($recentUsersQuery);
    $recentUsersStmt->bindParam(':org_id', $admin_organization_id);
    $recentUsersStmt->execute();
    $recentUsers = $recentUsersStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = 'เกิดข้อผิดพลาดในการดึงข้อมูล: ' . $e->getMessage();
    error_log('Dashboard Error: ' . $e->getMessage());
}

function getStatusBadge($status) {
    $badges = [
        'in_progress' => '<span class="badge bg-primary">กำลังดำเนินการ</span>',
        'completed' => '<span class="badge bg-success">เสร็จสิ้น</span>',
        'cancelled' => '<span class="badge bg-danger">ยกเลิก</span>',
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">ไม่ทราบ</span>';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-speedometer2"></i>
        Dashboard
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <button type="button" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-calendar-day"></i>
                <?= date('d/m/Y') ?>
            </button>
        </div>
    </div>
</div>

<!-- Welcome Card -->
<div class="card mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
    <div class="card-body">
        <h4>
            <i class="bi bi-emoji-smile"></i> 
            สวัสดี, <?= htmlspecialchars($admin_name) ?>!
        </h4>
        <p class="mb-0 opacity-75">
            ยินดีต้อนรับเข้าสู่ระบบจัดการ - 
            <strong><?= formatThaiDate(date('Y-m-d H:i:s'), true) ?></strong>
        </p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <strong>เกิดข้อผิดพลาด!</strong> <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card stats-card border-0" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="card-body text-white">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stats-label opacity-75">ผู้ใช้งานทั้งหมด</div>
                        <div class="stats-value"><?= number_format($userCount) ?></div>
                        <small class="opacity-75">ใช้งานอยู่: <?= number_format($activeUserCount) ?></small>
                    </div>
                    <div class="stats-icon">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card stats-card border-0" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
            <div class="card-body text-white">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stats-label opacity-75">จุดตรวจ</div>
                        <div class="stats-value"><?= number_format($checkpointCount) ?></div>
                        <small class="opacity-75">NFC Tags: <?= number_format($nfcTagCount) ?></small>
                    </div>
                    <div class="stats-icon">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card stats-card border-0" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
            <div class="card-body text-white">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stats-label opacity-75">รอบการตรวจทั้งหมด</div>
                        <div class="stats-value"><?= number_format($sessionCount) ?></div>
                        <small class="opacity-75">วันนี้: <?= number_format($todaySessionCount) ?></small>
                    </div>
                    <div class="stats-icon">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card stats-card border-0" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
            <div class="card-body text-white">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stats-label opacity-75">องค์กร</div>
                        <div class="stats-value">1</div>
                        <small class="opacity-75"><?= htmlspecialchars($admin_organization_name) ?></small>
                    </div>
                    <div class="stats-icon">
                        <i class="bi bi-building"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="row">
    <!-- Recent Sessions -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history"></i>
                    รอบการตรวจล่าสุด
                </h5>
                <a href="<?= BASE_URL ?>/admin/sessions/index.php" class="btn btn-sm btn-light">
                    ดูทั้งหมด <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($recentSessions)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>รหัสรอบ</th>
                                    <th>ผู้ตรวจ</th>
                                    <th>เวลา</th>
                                    <th>ความคืบหน้า</th>
                                    <th>สถานะ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentSessions as $session): ?>
                                    <tr>
                                        <td><strong>#<?= $session['id'] ?></strong></td>
                                        <td><?= htmlspecialchars($session['user_name']) ?></td>
                                        <td>
                                            <small><?= formatThaiDate($session['created_at'], true) ?></small>
                                        </td>
                                        <td>
                                            <?= $session['completed_checkpoints'] ?>/<?= $session['total_checkpoints'] ?>
                                            <div class="progress" style="height: 5px;">
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: <?= ($session['total_checkpoints'] > 0 ? ($session['completed_checkpoints'] / $session['total_checkpoints'] * 100) : 0) ?>%">
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= getStatusBadge($session['status']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <p class="mb-0">ยังไม่มีรอบการตรวจ</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Users -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-people"></i>
                    ผู้ใช้งานใหม่
                </h5>
                <a href="<?= BASE_URL ?>/admin/users/index.php" class="btn btn-sm btn-light">
                    ดูทั้งหมด <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($recentUsers)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentUsers as $user): ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1">
                                            <i class="bi bi-person-circle text-success"></i>
                                            <?= htmlspecialchars($user['full_name']) ?>
                                        </h6>
                                        <p class="mb-1 text-muted small">
                                            <i class="bi bi-at"></i> <?= htmlspecialchars($user['username']) ?>
                                        </p>
                                        <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : 'primary' ?>">
                                            <?= $user['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'ผู้ใช้งาน' ?>
                                        </span>
                                    </div>
                                    <small class="text-muted text-nowrap ms-2">
                                        <?= formatThaiDate($user['created_at'], false) ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="bi bi-person-x"></i>
                        <p class="mb-0">ยังไม่มีผู้ใช้งานใหม่</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-md-3 mb-3">
        <a href="<?= BASE_URL ?>/admin/users/create.php" class="text-decoration-none">
            <div class="card h-100 text-center hover-shadow">
                <div class="card-body">
                    <i class="bi bi-person-plus-fill text-primary" style="font-size: 48px;"></i>
                    <h5 class="mt-3">เพิ่มผู้ใช้ใหม่</h5>
                    <p class="text-muted small">สร้างบัญชีผู้ใช้งานใหม่</p>
                </div>
            </div>
        </a>
    </div>
    
    <div class="col-md-3 mb-3">
        <a href="<?= BASE_URL ?>/admin/checkpoints/create.php" class="text-decoration-none">
            <div class="card h-100 text-center hover-shadow">
                <div class="card-body">
                    <i class="bi bi-geo-alt-fill text-success" style="font-size: 48px;"></i>
                    <h5 class="mt-3">เพิ่มจุดตรวจ</h5>
                    <p class="text-muted small">สร้างจุดตรวจใหม่</p>
                </div>
            </div>
        </a>
    </div>
    
    <div class="col-md-3 mb-3">
        <a href="<?= BASE_URL ?>/admin/nfc_tags/create.php" class="text-decoration-none">
            <div class="card h-100 text-center hover-shadow">
                <div class="card-body">
                    <i class="bi bi-tag-fill text-warning" style="font-size: 48px;"></i>
                    <h5 class="mt-3">เพิ่ม NFC Tag</h5>
                    <p class="text-muted small">ลงทะเบียน NFC Tag ใหม่</p>
                </div>
            </div>
        </a>
    </div>
    
    <div class="col-md-3 mb-3">
        <a href="<?= BASE_URL ?>/admin/reports/index.php" class="text-decoration-none">
            <div class="card h-100 text-center hover-shadow">
                <div class="card-body">
                    <i class="bi bi-graph-up text-info" style="font-size: 48px;"></i>
                    <h5 class="mt-3">รายงาน</h5>
                    <p class="text-muted small">ดูรายงานและสถิติ</p>
                </div>
            </div>
        </a>
    </div>
</div>

<style>
.hover-shadow {
    transition: all 0.3s;
}
.hover-shadow:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}
</style>

<?php require_once 'includes/footer.php'; ?>