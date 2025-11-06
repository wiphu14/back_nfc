<?php
/**
 * Verify NFC Tag
 * ✅ ตรวจสอบว่า NFC UID นี้อยู่ในระบบหรือไม่
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.'], JSON_UNESCAPED_UNICODE);
    exit();
}

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

try {
    // ============================================================================
    // 1. AUTHENTICATE USER
    // ============================================================================
    require_once __DIR__ . '/../auth_middleware.php';
    
    $user = AuthMiddleware::authenticate();
    
    // ============================================================================
    // 2. GET INPUT
    // ============================================================================
    $json_input = file_get_contents('php://input');
    $input = json_decode($json_input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON format');
    }
    
    if (!isset($input['nfc_uid'])) {
        throw new Exception('กรุณาระบุ nfc_uid');
    }
    
    $nfc_uid = trim($input['nfc_uid']);
    
    if (empty($nfc_uid)) {
        throw new Exception('nfc_uid ไม่สามารถเว้นว่างได้');
    }
    
    // ============================================================================
    // 3. CONNECT DATABASE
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
    // 4. FIND NFC TAG
    // ============================================================================
    
    $query = "SELECT 
                n.id,
                n.nfc_uid,
                n.checkpoint_id,
                n.status,
                c.checkpoint_code,
                c.checkpoint_name,
                c.description,
                c.location_detail,
                c.require_photo,
                c.is_required
              FROM nfc_tags n
              INNER JOIN checkpoints c ON n.checkpoint_id = c.id
              WHERE n.nfc_uid = :nfc_uid
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':nfc_uid' => $nfc_uid]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) {
        // NFC Tag not found
        http_response_code(200);
        echo json_encode([
            'success' => false,
            'message' => 'ไม่พบ NFC Tag นี้ในระบบ',
            'data' => null
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }
    
    if ($result['status'] !== 'active') {
        // NFC Tag inactive
        http_response_code(200);
        echo json_encode([
            'success' => false,
            'message' => 'NFC Tag นี้ถูกปิดการใช้งาน',
            'data' => null
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }
    
    // Convert data types
    $result['id'] = (int)$result['id'];
    $result['checkpoint_id'] = (int)$result['checkpoint_id'];
    $result['require_photo'] = (bool)$result['require_photo'];
    $result['is_required'] = (bool)$result['is_required'];
    
    // ============================================================================
    // 5. SEND RESPONSE
    // ============================================================================
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'พบ NFC Tag ในระบบ',
        'data' => [
            'nfc_tag_id' => $result['id'],
            'nfc_uid' => $result['nfc_uid'],
            'checkpoint' => [
                'id' => $result['checkpoint_id'],
                'code' => $result['checkpoint_code'],
                'name' => $result['checkpoint_name'],
                'description' => $result['description'],
                'location_detail' => $result['location_detail'],
                'require_photo' => $result['require_photo'],
                'is_required' => $result['is_required']
            ]
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    error_log("NFC verified: $nfc_uid for checkpoint {$result['checkpoint_code']}");
    
} catch (PDOException $e) {
    error_log("Database error in verify NFC: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการตรวจสอบ NFC'
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error in verify NFC: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>