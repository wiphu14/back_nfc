<?php
/**
 * Get Checkpoints List API
 */

// Error reporting สำหรับ debug
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Clear output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Set headers
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Check method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Include files
    require_once __DIR__ . '/../../config/database.php';
    require_once __DIR__ . '/../../utils/jwt_helper.php';
    
    // Debug: Log all headers
    $allHeaders = getallheaders();
    error_log('=== CHECKPOINT LIST DEBUG ===');
    error_log('All Headers: ' . print_r($allHeaders, true));
    error_log('Authorization Header: ' . ($allHeaders['Authorization'] ?? 'NOT FOUND'));
    
    // ตรวจสอบ Authorization header หลายรูปแบบ
    $token = null;
    
    // วิธีที่ 1: จาก getallheaders()
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
            if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                $token = $matches[1];
            }
        }
    }
    
    // วิธีที่ 2: จาก $_SERVER (สำหรับบาง web server)
    if (!$token && isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = $matches[1];
        }
    }
    
    // วิธีที่ 3: จาก apache_request_headers()
    if (!$token && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
            if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                $token = $matches[1];
            }
        }
    }
    
    error_log('Token found: ' . ($token ? 'YES' : 'NO'));
    if ($token) {
        error_log('Token preview: ' . substr($token, 0, 50) . '...');
    }
    
    // ตรวจสอบว่าพบ Token หรือไม่
    if (!$token) {
        error_log('ERROR: No token found in any method');
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'ไม่พบ Token',
            'debug' => [
                'has_getallheaders' => function_exists('getallheaders'),
                'has_apache_request_headers' => function_exists('apache_request_headers'),
                'http_authorization' => isset($_SERVER['HTTP_AUTHORIZATION']),
            ]
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Verify token
    $decoded = JWTHelper::validateToken($token);
    
    if (!$decoded) {
        error_log('ERROR: Token validation failed');
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Token ไม่ถูกต้องหรือหมดอายุ'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Check expiry
    if (isset($decoded->exp) && $decoded->exp < time()) {
        error_log('ERROR: Token expired');
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Token หมดอายุ'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $user = $decoded->data;
    error_log('User authenticated: ' . $user->username);
    
    // Connect database
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception('ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
    }
    
    // Get organization_id from user
    $organizationId = $user->organization_id ?? null;
    
    if (!$organizationId) {
        throw new Exception('ไม่พบข้อมูล Organization');
    }
    
    error_log('Loading checkpoints for organization: ' . $organizationId);
    
    // Query checkpoints
    $query = "
        SELECT 
            c.id,
            c.checkpoint_code,
            c.checkpoint_name,
            c.description,
            c.location_detail,
            c.sequence_order,
            c.is_required,
            c.require_photo,
            c.status,
            COUNT(DISTINCT n.id) as nfc_tag_count
        FROM checkpoints c
        LEFT JOIN nfc_tags n ON c.id = n.checkpoint_id AND n.status = 'active'
        WHERE c.organization_id = :organization_id
            AND c.status = 'active'
        GROUP BY c.id
        ORDER BY c.sequence_order ASC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':organization_id', $organizationId, PDO::PARAM_INT);
    $stmt->execute();
    
    $checkpoints = [];
    $requiredCount = 0;
    $optionalCount = 0;
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Get NFC tags for this checkpoint
        $tagQuery = "SELECT tag_uid FROM nfc_tags WHERE checkpoint_id = :checkpoint_id AND status = 'active' ORDER BY id";
        $tagStmt = $db->prepare($tagQuery);
        $tagStmt->execute([':checkpoint_id' => $row['id']]);
        $tags = $tagStmt->fetchAll(PDO::FETCH_COLUMN);
        
        $checkpoint = [
            'id' => (int)$row['id'],
            'checkpoint_code' => $row['checkpoint_code'],
            'checkpoint_name' => $row['checkpoint_name'],
            'description' => $row['description'],
            'location_detail' => $row['location_detail'],
            'sequence_order' => (int)$row['sequence_order'],
            'is_required' => (bool)$row['is_required'],
            'require_photo' => (bool)$row['require_photo'],
            'status' => $row['status'],
            'nfc_tag_count' => (int)$row['nfc_tag_count'],
            'nfc_tags' => $tags
        ];
        
        $checkpoints[] = $checkpoint;
        
        if ($checkpoint['is_required']) {
            $requiredCount++;
        } else {
            $optionalCount++;
        }
    }
    
    error_log('Checkpoints loaded: ' . count($checkpoints));
    
    // Response
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'ดึงข้อมูลจุดตรวจสำเร็จ',
        'data' => [
            'checkpoints' => $checkpoints,
            'statistics' => [
                'total' => count($checkpoints),
                'required' => $requiredCount,
                'optional' => $optionalCount
            ]
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    error_log('ERROR in list.php: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}