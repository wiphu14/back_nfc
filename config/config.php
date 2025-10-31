<?php
/**
 * Application Configuration File
 * 
 * ไฟล์การตั้งค่าหลักของระบบ
 */

// =============================================================================
// ENVIRONMENT SETTING
// =============================================================================

/**
 * กำหนด environment ของระบบ
 * - 'development' = สำหรับพัฒนา (แสดง error)
 * - 'production' = สำหรับใช้งานจริง (ซ่อน error)
 */
if (!defined('ENVIRONMENT')) {
    define('ENVIRONMENT', 'development'); // เปลี่ยนเป็น 'production' เมื่อใช้งานจริง
}

// =============================================================================
// ERROR REPORTING
// =============================================================================

if (ENVIRONMENT === 'development') {
    // Development - แสดง error ทั้งหมด
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
} else {
    // Production - ซ่อน error แต่ยัง log ไว้
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// =============================================================================
// APPLICATION SETTINGS
// =============================================================================

define('BASE_URL', 'http://localhost/back_nfc');
define('APP_NAME', 'NFC Event System');
define('APP_VERSION', '1.0.0');
define('ADMIN_PATH', '/admin');

// =============================================================================
// DATABASE CONFIGURATION
// =============================================================================

/**
 * ⚠️ สำคัญ: ตรวจสอบชื่อ database ให้ตรงกับที่สร้างไว้
 * - ถ้าใช้ชื่อ 'nfc_event_db' ให้เปลี่ยนด้านล่างเป็น 'nfc_event_db'
 * - ถ้าใช้ชื่อ 'nfc_event_system' ให้คงไว้
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'nfc_event_system'); // ⚠️ เปลี่ยนเป็น 'nfc_event_db' ถ้าใช้ชื่อนี้
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// =============================================================================
// JWT CONFIGURATION
// =============================================================================

define('JWT_SECRET_KEY', 'nfc-event-system-secret-key-2024-change-in-production');
define('JWT_ALGORITHM', 'HS256');
define('JWT_EXPIRATION', 86400); // 24 hours
define('JWT_REFRESH_EXPIRATION', 604800); // 7 days

// =============================================================================
// FILE UPLOAD CONFIGURATION
// =============================================================================

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp']);
define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('IMAGE_QUALITY', 85);
define('THUMBNAIL_WIDTH', 300);
define('THUMBNAIL_HEIGHT', 300);

// =============================================================================
// PAGINATION
// =============================================================================

define('ITEMS_PER_PAGE', 20);
define('MAX_ITEMS_PER_PAGE', 100);

// =============================================================================
// DATE & TIME
// =============================================================================

date_default_timezone_set('Asia/Bangkok');
define('DATE_FORMAT', 'Y-m-d H:i:s');
define('DATE_FORMAT_DISPLAY', 'd/m/Y H:i');
define('DATE_FORMAT_SHORT', 'd/m/Y');

// =============================================================================
// SESSION CONFIGURATION
// =============================================================================

define('SESSION_NAME', 'NFC_EVENT_SESSION');
define('SESSION_LIFETIME', 3600); // 1 hour

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.name', SESSION_NAME);
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_secure', '0');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
}

// =============================================================================
// SECURITY
// =============================================================================

define('PASSWORD_MIN_LENGTH', 6);
define('PASSWORD_HASH_ALGO', PASSWORD_DEFAULT);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900); // 15 minutes

// =============================================================================
// API CONFIGURATION
// =============================================================================

define('API_BASE_URL', BASE_URL . '/api');
define('API_VERSION', 'v1');

// =============================================================================
// LOGGING
// =============================================================================

define('LOG_DIR', __DIR__ . '/../logs/');
define('ENABLE_LOGGING', true);
define('LOG_LEVEL', 'DEBUG');

// =============================================================================
// HELPER FUNCTIONS
// =============================================================================

/**
 * Generate full URL from path
 * 
 * @param string $path Path to append to base URL
 * @return string Full URL
 */
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Generate upload URL
 * 
 * @param string $filename Filename to append to upload URL
 * @return string Full upload URL
 */
function upload_url($filename = '') {
    return UPLOAD_URL . ltrim($filename, '/');
}

/**
 * Check if request is AJAX
 * 
 * @return bool
 */
function is_ajax_request() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Check if request method is POST
 * 
 * @return bool
 */
function is_post_request() {
    return isset($_SERVER['REQUEST_METHOD']) && 
           $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Check if request method is GET
 * 
 * @return bool
 */
function is_get_request() {
    return isset($_SERVER['REQUEST_METHOD']) && 
           $_SERVER['REQUEST_METHOD'] === 'GET';
}

/**
 * Clean and sanitize input data
 * 
 * @param mixed $data Data to clean
 * @return mixed Cleaned data
 */
function clean_input($data) {
    if (is_array($data)) {
        return array_map('clean_input', $data);
    }
    return htmlspecialchars(strip_tags(trim((string)$data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Log message to file
 * 
 * @param string $message Message to log
 * @param string $level Log level (INFO, ERROR, DEBUG, WARNING)
 * @return void
 */
function log_message($message, $level = 'INFO') {
    if (!ENABLE_LOGGING) {
        return;
    }
    
    $date = date('Y-m-d H:i:s');
    $log_file = LOG_DIR . 'app_' . date('Y-m-d') . '.log';
    $log_message = "[$date] [$level] $message" . PHP_EOL;
    
    @file_put_contents($log_file, $log_message, FILE_APPEND);
}

/**
 * Get current environment
 * 
 * @return string Current environment (development/production)
 */
function get_environment() {
    return ENVIRONMENT;
}

/**
 * Check if in development mode
 * 
 * @return bool
 */
function is_development() {
    return ENVIRONMENT === 'development';
}

/**
 * Check if in production mode
 * 
 * @return bool
 */
function is_production() {
    return ENVIRONMENT === 'production';
}

// =============================================================================
// AUTO-CREATE DIRECTORIES
// =============================================================================

$required_dirs = [
    UPLOAD_DIR,
    UPLOAD_DIR . 'events',
    UPLOAD_DIR . 'profiles',
    UPLOAD_DIR . 'temp',
    LOG_DIR,
];

foreach ($required_dirs as $dir) {
    if (!file_exists($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Create .htaccess in upload directory for security
$htaccess_file = UPLOAD_DIR . '.htaccess';
if (!file_exists($htaccess_file)) {
    $htaccess_content = "Options -Indexes\n";
    $htaccess_content .= "Order Allow,Deny\n";
    $htaccess_content .= "Allow from all\n";
    @file_put_contents($htaccess_file, $htaccess_content);
}

// =============================================================================
// INITIALIZATION COMPLETE
// =============================================================================

// Log initialization in development mode
if (is_development() && ENABLE_LOGGING) {
    log_message('Configuration loaded successfully', 'INFO');
}