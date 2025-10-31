<?php
/**
 * Admin Dashboard
 * หน้าแดชบอร์ดหลักสำหรับผู้ดูแลระบบ
 */

// Start session
session_start();

// Include configuration and required files
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if user is admin
if (!isset($_SESSION['admin_role']) || ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'super_admin')) {
    setFlash('error', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    header('Location: login.php');
    exit();
}

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Initialize variables
$error = null;
$userCount = 0;
$orgCount = 0;
$eventCount = 0;
$sessionCount = 0;
$recentEvents = [];
$recentUsers = [];

// Get statistics
try {
    if (!$db) {
        throw new Exception('ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
    }

    // ตรวจสอบว่ามีคอลัมน์ is_active หรือไม่
    $checkColumn = $db->query("SHOW COLUMNS FROM users LIKE 'is_active'");
    $hasIsActive = $checkColumn->rowCount() > 0;

    // Count users
    if ($hasIsActive) {
        $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
    } else {
        $stmt = $db->query("SELECT COUNT(*) as count FROM users");
    }
    $userCount = $stmt->fetch()['count'];

    // Count organizations (ตรวจสอบว่ามีตารางหรือไม่)
    $checkOrgTable = $db->query("SHOW TABLES LIKE 'organizations'");
    if ($checkOrgTable->rowCount() > 0) {
        $checkOrgColumn = $db->query("SHOW COLUMNS FROM organizations LIKE 'is_active'");
        $hasOrgIsActive = $checkOrgColumn->rowCount() > 0;
        
        if ($hasOrgIsActive) {
            $stmt = $db->query("SELECT COUNT(*) as count FROM organizations WHERE is_active = 1");
        } else {
            $stmt = $db->query("SELECT COUNT(*) as count FROM organizations");
        }
        $orgCount = $stmt->fetch()['count'];
    }

    // Count events (ตรวจสอบว่ามีตารางหรือไม่)
    $checkEventTable = $db->query("SHOW TABLES LIKE 'events'");
    if ($checkEventTable->rowCount() > 0) {
        $checkEventColumn = $db->query("SHOW COLUMNS FROM events LIKE 'is_active'");
        $hasEventIsActive = $checkEventColumn->rowCount() > 0;
        
        if ($hasEventIsActive) {
            $stmt = $db->query("SELECT COUNT(*) as count FROM events WHERE is_active = 1");
        } else {
            $stmt = $db->query("SELECT COUNT(*) as count FROM events");
        }
        $eventCount = $stmt->fetch()['count'];
    }

    // Count sessions (ตรวจสอบว่ามีตารางหรือไม่)
    $checkSessionTable = $db->query("SHOW TABLES LIKE 'sessions'");
    if ($checkSessionTable->rowCount() > 0) {
        $stmt = $db->query("SELECT COUNT(*) as count FROM sessions");
        $sessionCount = $stmt->fetch()['count'];
    }

    // Get recent events
    if ($checkEventTable->rowCount() > 0) {
        $stmt = $db->query("SELECT * FROM events ORDER BY created_at DESC LIMIT 5");
        $recentEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get recent users
    $stmt = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
    $recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = 'เกิดข้อผิดพลาดในการดึงข้อมูล: ' . $e->getMessage();
    error_log('Dashboard Error: ' . $e->getMessage());
} catch (Exception $e) {
    $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
    error_log('Dashboard Error: ' . $e->getMessage());
}

// Get flash message
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;
            padding: 48px 0 0;
            box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
            background: white;
        }
        
        .sidebar-sticky {
            position: relative;
            top: 0;
            height: calc(100vh - 48px);
            padding-top: .5rem;
            overflow-x: hidden;
            overflow-y: auto;
        }
        
        .sidebar .nav-link {
            font-weight: 500;
            color: #333;
            padding: 0.75rem 1rem;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover {
            color: #667eea;
            background-color: #f8f9fa;
        }
        
        .sidebar .nav-link.active {
            color: #667eea;
            background-color: #e7f1ff;
            border-right: 3px solid #667eea;
        }
        
        .sidebar .nav-link i {
            margin-right: 0.5rem;
        }
        
        .stat-card {
            border: none;
            border-radius: 1rem;
            transition: all 0.3s;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card.primary {
            background: var(--primary-gradient);
            color: white;
        }
        
        .stat-card.success {
            background: var(--success-gradient);
            color: white;
        }
        
        .stat-card.warning {
            background: var(--warning-gradient);
            color: white;
        }
        
        .stat-card.info {
            background: var(--info-gradient);
            color: white;
        }
        
        .stat-card .card-body {
            padding: 1.5rem;
        }
        
        .stat-card .stat-icon {
            font-size: 3rem;
            opacity: 0.3;
        }
        
        .stat-card .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0.5rem 0;
        }
        
        .stat-card .stat-label {
            font-size: 0.875rem;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .content-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }
        
        .content-card .card-header {
            background: white;
            border-bottom: 2px solid #f1f3f5;
            padding: 1rem 1.5rem;
            font-weight: 600;
            color: #495057;
        }
        
        .list-group-item {
            border: none;
            border-bottom: 1px solid #f1f3f5;
            padding: 1rem 1.5rem;
            transition: background-color 0.2s;
        }
        
        .list-group-item:hover {
            background-color: #f8f9fa;
        }
        
        .list-group-item:last-child {
            border-bottom: none;
        }
        
        .badge-role {
            padding: 0.35rem 0.75rem;
            font-weight: 500;
            border-radius: 0.5rem;
        }
        
        .navbar {
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .welcome-card {
            background: var(--primary-gradient);
            color: white;
            border-radius: 1rem;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
        <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3" href="index.php">
            <i class="bi bi-shield-check"></i> <?php echo APP_NAME; ?>
        </a>
        <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="navbar-nav">
            <div class="nav-item text-nowrap">
                <a class="nav-link px-3" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i> ออกจากระบบ
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="sidebar-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="index.php">
                                <i class="bi bi-house-door"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="users.php">
                                <i class="bi bi-people"></i> จัดการผู้ใช้
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="organizations.php">
                                <i class="bi bi-building"></i> จัดการองค์กร
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="events.php">
                                <i class="bi bi-calendar-event"></i> จัดการกิจกรรม
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="sessions.php">
                                <i class="bi bi-clock-history"></i> Sessions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
                                <i class="bi bi-graph-up"></i> รายงาน
                            </a>
                        </li>
                    </ul>

                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                        <span>การตั้งค่า</span>
                    </h6>
                    <ul class="nav flex-column mb-2">
                        <li class="nav-item">
                            <a class="nav-link" href="settings.php">
                                <i class="bi bi-gear"></i> ตั้งค่าระบบ
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">
                                <i class="bi bi-person-circle"></i> โปรไฟล์
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logs.php">
                                <i class="bi bi-journal-text"></i> Activity Logs
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="pt-3 pb-2 mb-3">
                    <!-- Welcome Card -->
                    <div class="welcome-card">
                        <h2>
                            <i class="bi bi-emoji-smile"></i> 
                            สวัสดี, <?php echo htmlspecialchars($_SESSION['admin_full_name']); ?>!
                        </h2>
                        <p class="mb-0 opacity-75">
                            ยินดีต้อนรับเข้าสู่ระบบจัดการ - 
                            <strong><?php echo formatThaiDate(date('Y-m-d H:i:s'), true); ?></strong>
                        </p>
                    </div>

                    <?php if ($flash): ?>
                        <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                            <i class="bi bi-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                            <?php echo htmlspecialchars($flash['message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <strong>เกิดข้อผิดพลาด!</strong> <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="row g-4 mb-4">
                        <div class="col-xl-3 col-md-6">
                            <div class="card stat-card primary">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="stat-label">ผู้ใช้งานทั้งหมด</div>
                                            <div class="stat-number"><?php echo formatNumber($userCount); ?></div>
                                        </div>
                                        <i class="bi bi-people stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card stat-card success">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="stat-label">องค์กร</div>
                                            <div class="stat-number"><?php echo formatNumber($orgCount); ?></div>
                                        </div>
                                        <i class="bi bi-building stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card stat-card warning">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="stat-label">กิจกรรม</div>
                                            <div class="stat-number"><?php echo formatNumber($eventCount); ?></div>
                                        </div>
                                        <i class="bi bi-calendar-event stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card stat-card info">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="stat-label">Sessions</div>
                                            <div class="stat-number"><?php echo formatNumber($sessionCount); ?></div>
                                        </div>
                                        <i class="bi bi-clock-history stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="row">
                        <!-- Recent Events -->
                        <div class="col-lg-6">
                            <div class="card content-card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <span><i class="bi bi-calendar-event"></i> กิจกรรมล่าสุด</span>
                                    <a href="events.php" class="btn btn-sm btn-outline-primary">
                                        ดูทั้งหมด <i class="bi bi-arrow-right"></i>
                                    </a>
                                </div>
                                <div class="card-body p-0">
                                    <?php if (!empty($recentEvents)): ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($recentEvents as $event): ?>
                                                <div class="list-group-item">
                                                    <div class="d-flex w-100 justify-content-between align-items-start">
                                                        <div class="flex-grow-1">
                                                            <h6 class="mb-1">
                                                                <i class="bi bi-calendar-check text-primary"></i>
                                                                <?php echo htmlspecialchars($event['event_name']); ?>
                                                            </h6>
                                                            <?php if (!empty($event['description'])): ?>
                                                                <p class="mb-1 text-muted small">
                                                                    <?php echo htmlspecialchars(mb_substr($event['description'], 0, 100)); ?>
                                                                    <?php echo mb_strlen($event['description']) > 100 ? '...' : ''; ?>
                                                                </p>
                                                            <?php endif; ?>
                                                        </div>
                                                        <small class="text-muted text-nowrap ms-2">
                                                            <?php echo formatThaiDate($event['created_at'], false); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="empty-state">
                                            <i class="bi bi-calendar-x"></i>
                                            <p class="mb-0">ยังไม่มีกิจกรรม</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Users -->
                        <div class="col-lg-6">
                            <div class="card content-card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <span><i class="bi bi-people"></i> ผู้ใช้งานใหม่</span>
                                    <a href="users.php" class="btn btn-sm btn-outline-primary">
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
                                                                <?php echo htmlspecialchars($user['full_name']); ?>
                                                            </h6>
                                                            <p class="mb-1 text-muted small">
                                                                <i class="bi bi-at"></i> <?php echo htmlspecialchars($user['username']); ?>
                                                                <?php if (!empty($user['email'])): ?>
                                                                    <span class="mx-1">•</span>
                                                                    <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($user['email']); ?>
                                                                <?php endif; ?>
                                                            </p>
                                                            <span class="badge-role bg-<?php echo $user['role'] === 'admin' ? 'danger' : 'primary'; ?>">
                                                                <?php echo getRoleDisplayName($user['role']); ?>
                                                            </span>
                                                        </div>
                                                        <small class="text-muted text-nowrap ms-2">
                                                            <?php echo formatThaiDate($user['created_at'], false); ?>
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
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto dismiss alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
</body>
</html>
