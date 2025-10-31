<?php
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= ($current_page === 'index.php' && $current_dir === 'admin') ? 'active' : '' ?>" 
                   href="<?= BASE_URL ?>/admin/index.php">
                    <i class="bi bi-speedometer2"></i>
                    Dashboard
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= $current_dir === 'users' ? 'active' : '' ?>" 
                   href="<?= BASE_URL ?>/admin/users/index.php">
                    <i class="bi bi-people-fill"></i>
                    จัดการผู้ใช้
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= $current_dir === 'checkpoints' ? 'active' : '' ?>" 
                   href="<?= BASE_URL ?>/admin/checkpoints/index.php">
                    <i class="bi bi-geo-alt-fill"></i>
                    จัดการจุดตรวจ
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= $current_dir === 'nfc_tags' ? 'active' : '' ?>" 
                   href="<?= BASE_URL ?>/admin/nfc_tags/index.php">
                    <i class="bi bi-tag-fill"></i>
                    จัดการ NFC Tags
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= $current_dir === 'sessions' ? 'active' : '' ?>" 
                   href="<?= BASE_URL ?>/admin/sessions/index.php">
                    <i class="bi bi-clock-history"></i>
                    รอบการตรวจ
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= $current_dir === 'events' ? 'active' : '' ?>" 
                   href="<?= BASE_URL ?>/admin/events/index.php">
                    <i class="bi bi-journal-text"></i>
                    บันทึกเหตุการณ์
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= $current_dir === 'reports' ? 'active' : '' ?>" 
                   href="<?= BASE_URL ?>/admin/reports/index.php">
                    <i class="bi bi-graph-up"></i>
                    รายงาน
                </a>
            </li>
        </ul>
        
        <hr>
        
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link text-danger" href="<?= BASE_URL ?>/admin/logout.php">
                    <i class="bi bi-box-arrow-right"></i>
                    ออกจากระบบ
                </a>
            </li>
        </ul>
    </div>
</nav>