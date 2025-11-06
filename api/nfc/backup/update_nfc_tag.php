<?php
/**
 * Update NFC Tag (Admin Only)
 * ✅ แก้ไขข้อมูล NFC Tag
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow PUT
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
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
    
    if (!isset($input['tag_id'])) {
        throw new Exception('กรุณาระบุ tag_id');
    }
    
    $tag_id = (int)$input['tag_id'];
    $nfc_uid = isset($input['nfc_uid']) ? strtoupper(trim($input['nfc_uid'])) : null;
    $checkpoint_id = isset($input['checkpoint_id']) ? (int)$input['checkpoint_id'] : null;
    $status = isset($input['status']) ? $input['status'] : null;
    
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
    // 5. CHECK TAG EXISTS
    // ============================================================================
    
    $check_query = "SELECT id, nfc_uid FROM nfc_tags WHERE id = :tag_id LIMIT 1";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([':tag_id' => $tag_id]);
    $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$existing) {
        throw new Exception('ไม่พบ NFC Tag นี้');
    }
    
    // ============================================================================
    // 6. CHECK DUPLICATE UID (if changing)
    // ============================================================================
    
    if ($nfc_uid && $nfc_uid !== $existing['nfc_uid']) {
        $dup_query = "SELECT id FROM nfc_tags WHERE nfc_uid = :nfc_uid AND id != :tag_id LIMIT 1";
        $dup_stmt = $db->prepare($dup_query);
        $dup_stmt->execute([':nfc_uid' => $nfc_uid, ':tag_id' => $tag_id]);
        $duplicate = $dup_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($duplicate) {
            throw new Exception("NFC UID นี้มีในระบบแล้ว (ID: {$duplicate['id']})");
        }
    }
    
    // ============================================================================
    // 7. VERIFY CHECKPOINT (if provided)
    // ============================================================================
    
    if ($checkpoint_id) {
        $checkpoint_query = "SELECT id FROM checkpoints WHERE id = :checkpoint_id LIMIT 1";
        $checkpoint_stmt = $db->prepare($checkpoint_query);
        $checkpoint_stmt->execute([':checkpoint_id' => $checkpoint_id]);
        $checkpoint = $checkpoint_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$checkpoint) {
            throw new Exception('ไม่พบจุดตรวจที่ระบุ');
        }
    }
    
    // ============================================================================
    // 8. BUILD UPDATE QUERY
    // ============================================================================
    
    $update_fields = [];
    $update_params = [':tag_id' => $tag_id];
    
    if ($nfc_uid) {
        $update_fields[] = "nfc_uid = :nfc_uid";
        $update_params[':nfc_uid'] = $nfc_uid;
    }
    
    if ($checkpoint_id !== null) {
        $update_fields[] = "checkpoint_id = :checkpoint_id";
        $update_params[':checkpoint_id'] = $checkpoint_id;
    }
    
    if ($status) {
        $valid_statuses = ['active', 'inactive'];
        if (!in_array($status, $valid_statuses)) {
            throw new Exception('สถานะไม่ถูกต้อง');
        }
        $update_fields[] = "status = :status";
        $update_params[':status'] = $status;
    }
    
    if (empty($update_fields)) {
        throw new Exception('ไม่มีข้อมูลที่จะอัปเดต');
    }
    
    $update_fields[] = "updated_at = NOW()";
    
    $update_query = "UPDATE nfc_tags SET " . implode(', ', $update_fields) . " WHERE id = :tag_id";
    
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute($update_params);
    
    // ============================================================================
    // 9. GET UPDATED TAG
    // ============================================================================
    
    $get_query = "SELECT 
                    n.id,
                    n.nfc_uid,
                    n.checkpoint_id,
                    n.status,
                    n.created_at,
                    n.updated_at,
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
    // 10. SEND RESPONSE
    // ============================================================================
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'อัปเดต NFC Tag สำเร็จ',
        'data' => $tag
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    error_log("NFC Tag updated: ID $tag_id by user {$user['username']}");
    
} catch (PDOException $e) {
    error_log("Database error in update NFC tag: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการอัปเดต',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error in update NFC tag: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>