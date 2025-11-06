<?php
/**
 * Get User Profile Endpoint
 * ✅ แก้ไขให้ใช้งานได้จริงกับโครงสร้าง Backend
 * ✅ ไม่ต้องใช้ middleware แยก - รวมการ authenticate ไว้ในไฟล์เดียว
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use GET.'
    ]);
    exit();
}

// Error logging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

try {
    // ============================================================================
    // 1. ✅ JWT DECODE FUNCTION (ไม่ต้องใช้ Composer)
    // ============================================================================
    
    function simple_jwt_decode($jwt, $secret) {
        // Split JWT
        $parts = explode('.', $jwt);
        
        if (count($parts) !== 3) {
            throw new Exception('Invalid JWT format');
        }
        
        list($header_encoded, $payload_encoded, $signature_encoded) = $parts;
        
        // Verify signature
        $signature = base64_decode(strtr($signature_encoded, '-_', '+/'));
        $expected_signature = hash_hmac('sha256', "$header_encoded.$payload_encoded", $secret, true);
        
        if (!hash_equals($signature, $expected_signature)) {
            throw new Exception('Invalid token signature');
        }
        
        // Decode payload
        $payload_json = base64_decode(strtr($payload_encoded, '-_', '+/'));
        $payload = json_decode($payload_json, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid token payload');
        }
        
        return $payload;
    }
    
    // ============================================================================
    // 2. ✅ AUTHENTICATE - GET TOKEN FROM HEADER
    // ============================================================================
    
    // Get all headers (case-insensitive)
    $headers = [];
    foreach (getallheaders() as $key => $value) {
        $headers[strtolower($key)] = $value;
    }
    
    // Check Authorization header
    if (!isset($headers['authorization'])) {
        throw new Exception('Missing authorization header');
    }
    
    $auth_header = $headers['authorization'];
    
    // Extract token from "Bearer TOKEN"
    if (!preg_match('/Bearer\s+(.+)/i', $auth_header, $matches)) {
        throw new Exception('Invalid authorization format. Use: Bearer TOKEN');
    }
    
    $token = trim($matches[1]);
    
    if (empty($token)) {
        throw new Exception('Empty token');
    }
    
    // ============================================================================
    // 3. ✅ DECODE AND VALIDATE JWT TOKEN
    // ============================================================================
    
    $secret_key = "nfc_event_system_secret_key_2024";
    
    try {
        $decoded = simple_jwt_decode($token, $secret_key);
    } catch (Exception $e) {
        error_log("JWT decode error: " . $e->getMessage());
        throw new Exception('Invalid token: ' . $e->getMessage());
    }
    
    // Check expiration
    $current_time = time();
    
    if (!isset($decoded['exp'])) {
        throw new Exception('Token missing expiration time');
    }
    
    if ($current_time >= $decoded['exp']) {
        error_log("Token expired: current=$current_time, exp={$decoded['exp']}");
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid or expired token',
            'token_expired' => true
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    // Check issued at
    if (!isset($decoded['iat'])) {
        throw new Exception('Token missing issued time');
    }
    
    if ($decoded['iat'] > $current_time) {
        throw new Exception('Token used before issued');
    }
    
    // Get user data from token
    if (!isset($decoded['data']) || !isset($decoded['data']['user_id'])) {
        throw new Exception('Invalid token data structure');
    }
    
    $token_user = $decoded['data'];
    $user_id = (int)$token_user['user_id'];
    
    if ($user_id <= 0) {
        throw new Exception('Invalid user ID in token');
    }
    
    // ============================================================================
    // 4. ✅ CONNECT DATABASE
    // ============================================================================
    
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
    
    // ============================================================================
    // 5. ✅ QUERY USER PROFILE
    // ============================================================================
    
    $query = "SELECT 
                u.id,
                u.username,
                u.full_name,
                u.email,
                u.phone,
                u.role,
                u.organization_id,
                u.is_active,
                u.last_login,
                u.created_at,
                o.organization_name,
                o.organization_code
              FROM users u
              LEFT JOIN organizations o ON u.organization_id = o.id
              WHERE u.id = :user_id
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':user_id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if user exists
    if (!$user) {
        throw new Exception('User not found');
    }
    
    // Check if user is active
    if (!$user['is_active'] || $user['is_active'] == 0) {
        throw new Exception('User account is inactive');
    }
    
    // ============================================================================
    // 6. ✅ PREPARE RESPONSE
    // ============================================================================
    
    // Convert to proper types
    $user['id'] = (int)$user['id'];
    $user['organization_id'] = (int)$user['organization_id'];
    $user['is_active'] = (bool)$user['is_active'];
    
    // ============================================================================
    // 7. ✅ SEND SUCCESS RESPONSE
    // ============================================================================
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Profile retrieved successfully',
        'user' => $user,
        // ✅ Debug info - ลบออกใน production
        'token_info' => [
            'issued_at' => date('Y-m-d H:i:s', $decoded['iat']),
            'expires_at' => date('Y-m-d H:i:s', $decoded['exp']),
            'time_remaining_seconds' => $decoded['exp'] - $current_time,
            'time_remaining_hours' => round(($decoded['exp'] - $current_time) / 3600, 2),
            'current_time' => date('Y-m-d H:i:s', $current_time)
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    // Log successful profile fetch
    error_log("Profile fetched: User ID $user_id ({$user['username']})");
    
} catch (PDOException $e) {
    // Database error
    error_log("Database error in profile: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล'
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    // Authentication or general error
    error_log("Profile error: " . $e->getMessage());
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'token_expired' => strpos($e->getMessage(), 'expired') !== false
    ], JSON_UNESCAPED_UNICODE);
}

// Close database connection
$db = null;
?>