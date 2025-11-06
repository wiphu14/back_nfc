<?php
/**
 * System Configuration
 * * การตั้งค่าทั่วไปของระบบ
 */

// --- ( เพิ่มส่วนนี้เข้าไป ) ---
// URL หลักของระบบ
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/back_nfc');
}

// ชื่อของระบบ (ใช้ในหน้า login.php)
if (!defined('APP_NAME')) {
    define('APP_NAME', 'NFC Event System');
}
// --- ( สิ้นสุดส่วนที่เพิ่ม ) ---


// Timezone
date_default_timezone_set('Asia/Bangkok');

// Error Reporting (สำหรับ Production ควรปิด)
if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
}

// Upload settings
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/jpg', 'image/png']);

// Upload directories
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');
define('IMAGE_DIR', UPLOAD_DIR . 'images/');
define('THUMBNAIL_DIR', UPLOAD_DIR . 'thumbnails/');

// Pagination
define('DEFAULT_PAGE_SIZE', 20);
define('MAX_PAGE_SIZE', 100);

// Session settings
define('SESSION_TIMEOUT', 24); // hours

// JWT settings (ควรเก็บใน .env จริงๆ)
if (!defined('JWT_SECRET_KEY')) {
    define('JWT_SECRET_KEY', 'your-secret-key-change-this-in-production');
}
if (!defined('JWT_EXPIRATION')) {
    define('JWT_EXPIRATION', 86400); // 24 hours
}

// Create upload directories if not exists
if (!file_exists(IMAGE_DIR)) {
    mkdir(IMAGE_DIR, 0755, true);
}
if (!file_exists(THUMBNAIL_DIR)) {
    mkdir(THUMBNAIL_DIR, 0755, true);
}
?>