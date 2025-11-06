<?php
/**
 * Register NFC Tag (Admin Only)
 * ✅ รองรับโครงสร้าง Database เดิม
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
    
    // ✅ รับทั้ง nfc_uid และ tag_uid
    $tag_uid = strtoupper(trim($input['nfc_uid']));
    $checkpoint_id = isset($input['checkpoint_id']) ? (int)$input['checkpoint_id'] : null;
    $description = isset($input['description']) ? trim($input['description']) : null;
    $status = isset($input['status']) ? $input['status'] : 'active';
    
    // แปลง status เป็น is_active
    $is_active = ($status === 'active') ? 1 : 0;
    
    if (empty($tag_uid)) {
        throw new Exception('NFC UID ไม่สามารถเว้นว่างได้');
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
    // 5. CHECK DUPLICATE
    // ============================================================================
    
    $check_query = "SELECT id, tag_uid FROM nfc_tags WHERE tag_uid = :tag_uid LIMIT 1";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([':tag_uid' => $tag_uid]);
    $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        throw new Exception("NFC UID นี้มีในระบบแล้ว (ID: {$existing['id']})");
    }
    
    // ============================================================================
    // 6. VERIFY CHECKPOINT (if provided)
    // ============================================================================
    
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
    }
    
    // ============================================================================
    // 7. INSERT NFC TAG (ใช้ field names จาก Database เดิม)
    // ============================================================================
    
    $insert_query = "INSERT INTO nfc_tags (
                        checkpoint_id,
                        tag_uid,
                        tag_type,
                        is_active,
                        registered_date,
                        scan_count,
                        notes,
                        created_at,
                        updated_at
                     ) VALUES (
                        :checkpoint_id,
                        :tag_uid,
                        'MIFARE Classic',
                        :is_active,
                        NOW(),
                        0,
                        :notes,
                        NOW(),
                        NOW()
                     )";
    
    $insert_stmt = $db->prepare($insert_query);
    $insert_stmt->execute([
        ':checkpoint_id' => $checkpoint_id,
        ':tag_uid' => $tag_uid,
        ':is_active' => $is_active,
        ':notes' => $description
    ]);
    
    $tag_id = $db->lastInsertId();
    
    // ============================================================================
    // 8. GET CREATED TAG
    // ============================================================================
    
    $get_query = "SELECT 
                    n.id,
                    n.tag_uid as nfc_uid,
                    n.checkpoint_id,
                    n.tag_type,
                    n.is_active,
                    n.scan_count,
                    n.notes as description,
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
    
    // แปลงข้อมูล
    $tag['id'] = (int)$tag['id'];
    $tag['checkpoint_id'] = $tag['checkpoint_id'] ? (int)$tag['checkpoint_id'] : null;
    $tag['status'] = $tag['is_active'] == 1 ? 'active' : 'inactive';
    
    // ============================================================================
    // 9. SEND RESPONSE
    // ============================================================================
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'ลงทะเบียน NFC Tag สำเร็จ',
        'data' => $tag
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    error_log("NFC Tag registered: $tag_uid (ID: $tag_id) by user {$user['username']}");
    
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