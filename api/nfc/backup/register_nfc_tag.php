<?php
/**
 * Register NFC Tag (Admin Only)
 * ✅ ลงทะเบียน NFC Tag ใหม่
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
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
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
    // 2. CHECK ADMIN ROLE
    // ============================================================================
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'คุณไม่มีสิทธิ์ทำรายการนี้ (Admin เท่านั้น)'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    // ============================================================================
    // 3. GET INPUT
    // ============================================================================
    $json_input = file_get_contents('php://input');
    $input = json_decode($json_input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON format');
    }
    
    if (!isset($input['nfc_uid'])) {
        throw new Exception('กรุณาระบุ NFC UID');
    }
    
    $nfc_uid = strtoupper(trim($input['nfc_uid']));
    $checkpoint_id = isset($input['checkpoint_id']) ? (int)$input['checkpoint_id'] : null;
    $status = isset($input['status']) ? $input['status'] : 'active';
    
    if (empty($nfc_uid)) {
        throw new Exception('NFC UID ไม่สามารถเว้นว่างได้');
    }
    
    // Validate status
    $valid_statuses = ['active', 'inactive'];
    if (!in_array($status, $valid_statuses)) {
        throw new Exception('สถานะไม่ถูกต้อง (active หรือ inactive เท่านั้น)');
    }
    
    // ============================================================================
    // 4. CONNECT DATABASE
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
    // 5. CHECK DUPLICATE NFC UID
    // ============================================================================
    
    $check_query = "SELECT id, nfc_uid FROM nfc_tags WHERE nfc_uid = :nfc_uid LIMIT 1";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([':nfc_uid' => $nfc_uid]);
    $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        throw new Exception("NFC UID นี้มีในระบบแล้ว (ID: {$existing['id']})");
    }
    
    // ============================================================================
    // 6. VERIFY CHECKPOINT (if provided)
    // ============================================================================
    
    $checkpoint_code = null;
    $checkpoint_name = null;
    
    if ($checkpoint_id) {
        $checkpoint_query = "SELECT id, checkpoint_code, checkpoint_name 
                             FROM checkpoints 
                             WHERE id = :checkpoint_id 
                             LIMIT 1";
        $checkpoint_stmt = $db->prepare($checkpoint_query);
        $checkpoint_stmt->execute([':checkpoint_id' => $checkpoint_id]);
        $checkpoint = $checkpoint_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$checkpoint) {
            throw new Exception('ไม่พบจุดตรวจที่ระบุ');
        }
        
        $checkpoint_code = $checkpoint['checkpoint_code'];
        $checkpoint_name = $checkpoint['checkpoint_name'];
    }
    
    // ============================================================================
    // 7. INSERT NFC TAG
    // ============================================================================
    
    $insert_query = "INSERT INTO nfc_tags (
                        nfc_uid,
                        checkpoint_id,
                        status,
                        created_at,
                        updated_at
                     ) VALUES (
                        :nfc_uid,
                        :checkpoint_id,
                        :status,
                        NOW(),
                        NOW()
                     )";
    
    $insert_stmt = $db->prepare($insert_query);
    $insert_stmt->execute([
        ':nfc_uid' => $nfc_uid,
        ':checkpoint_id' => $checkpoint_id,
        ':status' => $status
    ]);
    
    $tag_id = $db->lastInsertId();
    
    // ============================================================================
    // 8. GET CREATED TAG
    // ============================================================================
    
    $get_query = "SELECT 
                    n.id,
                    n.nfc_uid,
                    n.checkpoint_id,
                    n.status,
                    n.created_at,
                    c.checkpoint_code,
                    c.checkpoint_name
                  FROM nfc_tags n
                  LEFT JOIN checkpoints c ON n.checkpoint_id = c.id
                  WHERE n.id = :tag_id
                  LIMIT 1";
    
    $get_stmt = $db->prepare($get_query);
    $get_stmt->execute([':tag_id' => $tag_id]);
    $tag = $get_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Convert data types
    $tag['id'] = (int)$tag['id'];
    $tag['checkpoint_id'] = $tag['checkpoint_id'] ? (int)$tag['checkpoint_id'] : null;
    
    // ============================================================================
    // 9. SEND RESPONSE
    // ============================================================================
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'ลงทะเบียน NFC Tag สำเร็จ',
        'data' => $tag
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    $checkpoint_info = $checkpoint_id ? " -> {$checkpoint_code}" : " (ยังไม่ได้กำหนดจุดตรวจ)";
    error_log("NFC Tag registered: $nfc_uid (ID: $tag_id)$checkpoint_info by user {$user['username']}");
    
} catch (PDOException $e) {
    error_log("Database error in register NFC tag: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการลงทะเบียน',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error in register NFC tag: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>