<?php
$page_title = 'รายงาน';
require_once '../includes/header.php';

// Get date range
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of month
$endDate = $_GET['end_date'] ?? date('Y-m-d'); // Today

// Get summary statistics
try {
    // Total Sessions
    $sessionsQuery = "SELECT COUNT(*) as total 
                      FROM event_sessions 
                      WHERE organization_id = :org_id 
                      AND DATE(created_at) BETWEEN :start_date AND :end_date";
    $sessionsStmt = $db->prepare($sessionsQuery);
    $sessionsStmt->bindParam(':org_id', $admin_organization_id);
    $sessionsStmt->bindParam(':start_date', $startDate);
    $sessionsStmt->bindParam(':end_date', $endDate);
    $sessionsStmt->execute();
    $totalSessions = $sessionsStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total Events
    $eventsQuery = "SELECT COUNT(*) as total 
                    FROM event_records er
                    INNER JOIN event_sessions es ON er.session_id = es.id
                    WHERE es.organization_id = :org_id 
                    AND DATE(er.created_at) BETWEEN :start_date AND :end_date";
    $eventsStmt = $db->prepare($eventsQuery);
    $eventsStmt->bindParam(':org_id', $admin_organization_id);
    $eventsStmt->bindParam(':start_date', $startDate);
    $eventsStmt->bindParam(':end_date', $endDate);
    $eventsStmt->execute();
    $totalEvents = $eventsStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Completed Sessions
    $completedQuery = "SELECT COUNT(*) as total 
                       FROM event_sessions 
                       WHERE organization_id = :org_id 
                       AND status = 'completed'
                       AND DATE(created_at) BETWEEN :start_date AND :end_date";
    $completedStmt = $db->prepare($completedQuery);
    $completedStmt->bindParam(':org_id', $admin_organization_id);
    $completedStmt->bindParam(':start_date', $startDate);
    $completedStmt->bindParam(':end_date', $endDate);
    $completedStmt->execute();
    $completedSessions = $completedStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Events with Photos
    $photosQuery = "SELECT COUNT(*) as total 
                    FROM event_records er
                    INNER JOIN event_sessions es ON er.session_id = es.id
                    WHERE es.organization_id = :org_id 
                    AND er.image_path IS NOT NULL
                    AND DATE(er.created_at) BETWEEN :start_date AND :end_date";
    $photosStmt = $db->prepare($photosQuery);
    $photosStmt->bindParam(':org_id', $admin_organization_id);
    $photosStmt->bindParam(':start_date', $startDate);
    $photosStmt->bindParam(':end_date', $endDate);
    $photosStmt->execute();
    $eventsWithPhotos = $photosStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Most Active User
    $activeUserQuery = "SELECT u.full_name, COUNT(es.id) as session_count
                        FROM event_sessions es
                        INNER JOIN users u ON es.user_id = u.id
                        WHERE es.organization_id = :org_id
                        AND DATE(es.created_at) BETWEEN :start_date AND :end_date
                        GROUP BY es.user_id
                        ORDER BY session_count DESC
                        LIMIT 1";
    $activeUserStmt = $db->prepare($activeUserQuery);
    $activeUserStmt->bindParam(':org_id', $admin_organization_id);
    $activeUserStmt->bindParam(':start_date', $startDate);
    $activeUserStmt->bindParam(':end_date', $endDate);
    $activeUserStmt->execute();
    $mostActiveUser = $activeUserStmt->fetch(PDO::FETCH_ASSOC);
    
    // Most Scanned Checkpoint
    $checkpointQuery = "SELECT c.checkpoint_name, COUNT(er.id) as scan_count
                        FROM event_records er
                        INNER JOIN event_sessions es ON er.session_id = es.id
                        INNER JOIN checkpoints c ON er.checkpoint_id = c.id
                        WHERE es.organization_id = :org_id
                        AND DATE(er.created_at) BETWEEN :start_date AND :end_date
                        GROUP BY er.checkpoint_id
                        ORDER BY scan_count DESC
                        LIMIT 1";
    $checkpointStmt = $db->prepare($checkpointQuery);
    $checkpointStmt->bindParam(':org_id', $admin_organization_id);
    $checkpointStmt->bindParam(':start_date', $startDate);
    $checkpointStmt->bindParam(':end_date', $endDate);
    $checkpointStmt->execute();
    $mostScannedCheckpoint = $checkpointStmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="bi bi-graph-up"></i>
        รายงาน
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()">
                <i class="bi bi-printer"></i>
                พิมพ์
            </button>
        </div>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">วันที่เริ่มต้น</label>
                <input type="date" class="form-control" name="start_date" 
                       value="<?= htmlspecialchars($startDate) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">วันที่สิ้นสุด</label>
                <input type="date" class="form-control" name="end_date" 
                       value="<?= htmlspecialchars($endDate) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i>
                        ค้นหา
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stats-card border-primary">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="stats-icon bg-primary">
                            <i class="bi bi-clock-history"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <div class="stats-label">รอบการตรวจทั้งหมด</div>
                        <div class="stats-value"><?= number_format($totalSessions) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card stats-card border-success">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="stats-icon bg-success">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <div class="stats-label">รอบที่เสร็จสมบูรณ์</div>
                        <div class="stats-value"><?= number_format($completedSessions) ?></div>
                        <small class="text-muted">
                            <?= $totalSessions > 0 ? number_format(($completedSessions / $totalSessions) * 100, 1) : 0 ?>%
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card stats-card border-info">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="stats-icon bg-info">
                            <i class="bi bi-journal-text"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <div class="stats-label">บันทึกทั้งหมด</div>
                        <div class="stats-value"><?= number_format($totalEvents) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card stats-card border-warning">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="stats-icon bg-warning">
                            <i class="bi bi-camera-fill"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <div class="stats-label">บันทึกพร้อมรูป</div>
                        <div class="stats-value"><?= number_format($eventsWithPhotos) ?></div>
                        <small class="text-muted">
                            <?= $totalEvents > 0 ? number_format(($eventsWithPhotos / $totalEvents) * 100, 1) : 0 ?>%
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Highlights -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-trophy-fill"></i>
                    ผู้ใช้ที่ทำงานมากที่สุด
                </h5>
            </div>
            <div class="card-body">
                <?php if ($mostActiveUser): ?>
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h4><?= htmlspecialchars($mostActiveUser['full_name']) ?></h4>
                            <p class="text-muted mb-0">
                                ทำรอบการตรวจ <?= number_format($mostActiveUser['session_count']) ?> รอบ
                            </p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="bi bi-person-badge-fill text-primary" style="font-size: 48px;"></i>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">ไม่มีข้อมูล</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="bi bi-pin-map-fill"></i>
                    จุดตรวจที่ถูกสแกนมากที่สุด
                </h5>
            </div>
            <div class="card-body">
                <?php if ($mostScannedCheckpoint): ?>
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h4><?= htmlspecialchars($mostScannedCheckpoint['checkpoint_name']) ?></h4>
                            <p class="text-muted mb-0">
                                ถูกสแกน <?= number_format($mostScannedCheckpoint['scan_count']) ?> ครั้ง
                            </p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="bi bi-geo-alt-fill text-success" style="font-size: 48px;"></i>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">ไม่มีข้อมูล</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Report Types -->
<div class="row">
    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="bi bi-calendar-day text-primary" style="font-size: 48px;"></i>
                <h5 class="mt-3">รายงานรายวัน</h5>
                <p class="text-muted">สรุปข้อมูลการทำงานในแต่ละวัน</p>
                <a href="daily.php" class="btn btn-primary">
                    <i class="bi bi-eye"></i>
                    ดูรายงาน
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="bi bi-calendar-month text-success" style="font-size: 48px;"></i>
                <h5 class="mt-3">รายงานรายเดือน</h5>
                <p class="text-muted">สรุปข้อมูลการทำงานรายเดือน</p>
                <a href="monthly.php" class="btn btn-success">
                    <i class="bi bi-eye"></i>
                    ดูรายงาน
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="bi bi-person-check text-info" style="font-size: 48px;"></i>
                <h5 class="mt-3">รายงานผลงานผู้ใช้</h5>
                <p class="text-muted">สรุปผลงานของแต่ละผู้ใช้</p>
                <a href="user_performance.php" class="btn btn-info">
                    <i class="bi bi-eye"></i>
                    ดูรายงาน
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="bi bi-geo-alt text-warning" style="font-size: 48px;"></i>
                <h5 class="mt-3">วิเคราะห์จุดตรวจ</h5>
                <p class="text-muted">วิเคราะห์การใช้งานแต่ละจุดตรวจ</p>
                <a href="checkpoint_analysis.php" class="btn btn-warning">
                    <i class="bi bi-eye"></i>
                    ดูรายงาน
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="bi bi-file-earmark-spreadsheet text-danger" style="font-size: 48px;"></i>
                <h5 class="mt-3">Export ข้อมูล</h5>
                <p class="text-muted">Export ข้อมูลเป็น Excel/CSV/PDF</p>
                <a href="export.php?start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
                   class="btn btn-danger">
                    <i class="bi bi-download"></i>
                    Export
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>