<?php
/**
 * Login Endpoint (Updated with JWTHelper)
 * ✅ ใช้ JWTHelper สำหรับสร้าง token
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit();
}

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// ✅ Load JWTHelper
require_once __DIR__ . '/../jwt_helper.php';

// Fallback functions for old PHP
if (!function_exists('password_verify')) {
    function password_verify($password, $hash) {
        if (substr($hash, 0, 4) === '$2y$' || substr($hash, 0, 4) === '$2a$') {
            return crypt($password, $hash) === $hash;
        }
        return md5($password) === $hash;
    }
}

try {
    $db = new PDO(
        'mysql:host=localhost;dbname=nfc_event_system;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    
    $json_input = file_get_contents('php://input');
    $input = json_decode($json_input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON format');
    }
    
    if (!isset($input['username']) || !isset($input['password'])) {
        throw new Exception('กรุณากรอกชื่อผู้ใช้และรหัสผ่าน');
    }
    
    $username = trim($input['username']);
    $password = $input['password'];
    
    if (empty($username) || empty($password)) {
        throw new Exception('ชื่อผู้ใช้และรหัสผ่านไม่สามารถเว้นว่างได้');
    }
    
    // Query user
    $query = "SELECT 
                id,
                username,
                password_hash,
                full_name,
                email,
                phone,
                role,
                organization_id,
                is_active,
                last_login,
                created_at
              FROM users
              WHERE username = :username
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        error_log("Login failed: User not found - $username");
        throw new Exception('ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
    }
    
    if (!$user['is_active'] || $user['is_active'] == 0) {
        error_log("Login failed: User inactive - $username");
        throw new Exception('บัญชีผู้ใช้ถูกระงับการใช้งาน');
    }
    
    if (!password_verify($password, $user['password_hash'])) {
        error_log("Login failed: Wrong password - $username");
        throw new Exception('ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
    }
    
    // Get organization info (if exists)
    $organization_name = null;
    $organization_code = null;
    
    if ($user['organization_id']) {
        try {
            $org_query = "SELECT name, code FROM organizations WHERE id = :org_id LIMIT 1";
            $org_stmt = $db->prepare($org_query);
            $org_stmt->execute([':org_id' => $user['organization_id']]);
            $org = $org_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($org) {
                $organization_name = $org['name'];
                $organization_code = $org['code'];
            }
        } catch (Exception $e) {
            error_log("No organizations table: " . $e->getMessage());
        }
    }
    
    // ✅ Generate JWT using JWTHelper
    $issued_at = time();
    $expiration_time = $issued_at + (24 * 60 * 60);
    
    $token_payload = [
        'iat' => $issued_at,
        'exp' => $expiration_time,
        'data' => [
            'user_id' => (int)$user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'organization_id' => (int)$user['organization_id']
        ]
    ];
    
    $jwt = JWTHelper::encode($token_payload);
    
    // Update last login
    try {
        $update_query = "UPDATE users SET last_login = NOW() WHERE id = :user_id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([':user_id' => $user['id']]);
    } catch (Exception $e) {
        error_log("Failed to update last_login: " . $e->getMessage());
    }
    
    // Prepare response
    unset($user['password_hash']);
    
    $user['id'] = (int)$user['id'];
    $user['organization_id'] = (int)$user['organization_id'];
    $user['is_active'] = (bool)$user['is_active'];
    $user['organization_name'] = $organization_name;
    $user['organization_code'] = $organization_code;
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'เข้าสู่ระบบสำเร็จ',
        'token' => $jwt,
        'user' => $user,
        'token_info' => [
            'issued_at' => date('Y-m-d H:i:s', $issued_at),
            'expires_at' => date('Y-m-d H:i:s', $expiration_time),
            'valid_for_hours' => 24
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    error_log("Login successful: $username (ID: {$user['id']})");
    
} catch (PDOException $e) {
    error_log("Database error in login: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล',
        'debug' => [
            'error' => $e->getMessage(),
            'code' => $e->getCode()
        ]
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Login error: " . $e->getMessage());
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>