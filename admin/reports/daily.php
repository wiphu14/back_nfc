<?php
$page_title = 'รายงานรายวัน';
require_once '../includes/header.php';

$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Get daily statistics
try {
    // Sessions by Hour
    $hourlyQuery = "SELECT 
                    HOUR(created_at) as hour,
                    COUNT(*) as count
                    FROM event_sessions
                    WHERE organization_id = :org_id
                    AND DATE(created_at) = :date
                    GROUP BY HOUR(created_at)
                    ORDER BY hour ASC";
    $hourlyStmt = $db->prepare($hourlyQuery);
    $hourlyStmt->bindParam(':org_id', $admin_organization_id);
    $hourlyStmt->bindParam(':date', $selectedDate);
    $hourlyStmt->execute();
    $hourlySessions = $hourlyStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Sessions Detail
    $sessionsQuery = "SELECT 
                      es.*,
                      u.full_name as user_name,
                      COUNT(er.id) as event_count,
                      TIME(es.created_at) as start_time,
                      TIME(es.completed_at) as end_time
                      FROM event_sessions es
                      INNER JOIN users u ON es.user_id = u.id
                      LEFT JOIN event_records er ON es.id = er.session_id
                      WHERE es.organization_id = :org_id
                      AND DATE(es.created_at) = :date
                      GROUP BY es.id
                      ORDER BY es.created_at DESC";
    $sessionsStmt = $db->prepare($sessionsQuery);
    $sessionsStmt->bindParam(':org_id', $admin_organization_id);
    $sessionsStmt->bindParam(':date', $selectedDate);
    $sessionsStmt->execute();
    $sessions = $sessionsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Summary
    $totalSessions = count($sessions);
    $completedSessions = count(array_filter($sessions, fn($s) => $s['status'] === 'completed'));
    $totalEvents = array_sum(array_column($sessions, 'event_count'));
    
} catch (PDOException $e) {
    $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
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
        <i class="bi bi-calendar-day"></i>
        รายงานรายวัน
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="index.php" class="btn btn-secondary me-2">
            <i class="bi bi-arrow-left"></i>
            กลับ
        </a>
        <button type="button" class="btn btn-primary" onclick="window.print()">
            <i class="bi bi-printer"></i>
            พิมพ์
        </button>
    </div>
</div>

<!-- Date Selector -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">เลือกวันที่</label>
                <input type="date" class="form-control" name="date" 
                       value="<?= htmlspecialchars($selectedDate) ?>"
                       onchange="this.form.submit()">
            </div>
            <div class="col-md-8">
                <label class="form-label">Quick Select</label>
                <div class="btn-group" role="group">
                    <a href="?date=<?= date('Y-m-d') ?>" class="btn btn-outline-primary">
                        วันนี้
                    </a>
                    <a href="?date=<?= date('Y-m-d', strtotime('-1 day')) ?>" class="btn btn-outline-primary">
                        เมื่อวาน
                    </a>
                    <a href="?date=<?= date('Y-m-d', strtotime('-7 days')) ?>" class="btn btn-outline-primary">
                        7 วันที่แล้ว
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Summary -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card stats-card border-primary">
            <div class="card-body">
                <h6 class="text-muted">รอบการตรวจทั้งหมด</h6>
                <h2 class="mb-0"><?= number_format($totalSessions) ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stats-card border-success">
            <div class="card-body">
                <h6 class="text-muted">รอบที่เสร็จสมบูรณ์</h6>
                <h2 class="mb-0"><?= number_format($completedSessions) ?></h2>
                <small class="text-muted">
                    <?= $totalSessions > 0 ? number_format(($completedSessions / $totalSessions) * 100, 1) : 0 ?>%
                </small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stats-card border-info">
            <div class="card-body">
                <h6 class="text-muted">บันทึกทั้งหมด</h6>
                <h2 class="mb-0"><?= number_format($totalEvents) ?></h2>
            </div>
        </div>
    </div>
</div>

<!-- Hourly Chart -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            <i class="bi bi-graph-up"></i>
            กราฟการทำงานรายชั่วโมง
        </h5>
    </div>
    <div class="card-body">
        <canvas id="hourlyChart" height="80"></canvas>
    </div>
</div>

<!-- Sessions Table -->
<div class="card">
    <div class="card-header bg-light">
        <h5 class="mb-0">
            <i class="bi bi-list-ul"></i>
            รายละเอียดรอบการตรวจ
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($sessions)): ?>
            <div class="text-center text-muted py-5">
                <i class="bi bi-inbox" style="font-size: 48px;"></i>
                <p class="mt-3">ไม่มีข้อมูลในวันที่เลือก</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>รหัสรอบ</th>
                            <th>ผู้ตรวจ</th>
                            <th>เวลาเริ่ม</th>
                            <th>เวลาสิ้นสุด</th>
                            <th>จำนวนจุด</th>
                            <th>ตรวจแล้ว</th>
                            <th>บันทึก</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sessions as $session): ?>
                            <tr>
                                <td>#<?= $session['id'] ?></td>
                                <td><?= htmlspecialchars($session['user_name']) ?></td>
                                <td><?= $session['start_time'] ?></td>
                                <td><?= $session['end_time'] ?? '-' ?></td>
                                <td><?= $session['total_checkpoints'] ?></td>
                                <td><?= $session['completed_checkpoints'] ?></td>
                                <td><?= $session['event_count'] ?></td>
                                <td><?= getStatusBadge($session['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Hourly Chart
const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');

// Prepare data (fill all 24 hours)
const hourlyData = Array(24).fill(0);
<?php foreach ($hourlySessions as $item): ?>
    hourlyData[<?= $item['hour'] ?>] = <?= $item['count'] ?>;
<?php endforeach; ?>

const hourlyChart = new Chart(hourlyCtx, {
    type: 'bar',
    data: {
        labels: Array.from({length: 24}, (_, i) => i + ':00'),
        datasets: [{
            label: 'รอบการตรวจ',
            data: hourlyData,
            backgroundColor: 'rgba(54, 162, 235, 0.5)',
            borderColor: 'rgb(54, 162, 235)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        },
        plugins: {
            legend: {
                display: true
            }
        }
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>