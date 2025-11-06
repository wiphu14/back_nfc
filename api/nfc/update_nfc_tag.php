<?php
/**
 * Update NFC Tag (Admin Only)
 * ✅ รองรับโครงสร้าง Database เดิม
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit();
}

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

try {
    require_once __DIR__ . '/../auth_middleware.php';
    
    $user = AuthMiddleware::authenticate();
    
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'คุณไม่มีสิทธิ์ทำรายการนี้'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    $json_input = file_get_contents('php://input');
    $input = json_decode($json_input, true);
    
    if (!isset($input['tag_id'])) {
        throw new Exception('กรุณาระบุ tag_id');
    }
    
    $tag_id = (int)$input['tag_id'];
    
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
    
    // ตรวจสอบว่า tag มีอยู่
    $check_query = "SELECT id FROM nfc_tags WHERE id = :tag_id LIMIT 1";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([':tag_id' => $tag_id]);
    
    if ($check_stmt->rowCount() === 0) {
        throw new Exception('ไม่พบ NFC Tag นี้');
    }
    
    // สร้าง UPDATE query
    $update_fields = [];
    $update_params = [':tag_id' => $tag_id];
    
    if (isset($input['checkpoint_id'])) {
        $update_fields[] = "checkpoint_id = :checkpoint_id";
        $update_params[':checkpoint_id'] = $input['checkpoint_id'];
    }
    
    if (isset($input['nfc_uid'])) {
        $update_fields[] = "tag_uid = :tag_uid";
        $update_params[':tag_uid'] = strtoupper(trim($input['nfc_uid']));
    }
    
    if (isset($input['description'])) {
        $update_fields[] = "notes = :notes";
        $update_params[':notes'] = $input['description'];
    }
    
    if (isset($input['status'])) {
        $is_active = ($input['status'] === 'active') ? 1 : 0;
        $update_fields[] = "is_active = :is_active";
        $update_params[':is_active'] = $is_active;
    }
    
    if (empty($update_fields)) {
        throw new Exception('ไม่มีข้อมูลที่จะอัปเดต');
    }
    
    $update_fields[] = "updated_at = NOW()";
    
    $update_query = "UPDATE nfc_tags SET " . implode(', ', $update_fields) . " WHERE id = :tag_id";
    
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute($update_params);
    
    // ดึงข้อมูลที่อัปเดตแล้ว
    $get_query = "SELECT 
                    n.id,
                    n.tag_uid as nfc_uid,
                    n.checkpoint_id,
                    n.is_active,
                    n.notes as description,
                    n.updated_at,
                    c.checkpoint_code,
                    c.checkpoint_name
                  FROM nfc_tags n
                  LEFT JOIN checkpoints c ON n.checkpoint_id = c.id
                  WHERE n.id = :tag_id";
    
    $get_stmt = $db->prepare($get_query);
    $get_stmt->execute([':tag_id' => $tag_id]);
    $tag = $get_stmt->fetch(PDO::FETCH_ASSOC);
    
    $tag['id'] = (int)$tag['id'];
    $tag['checkpoint_id'] = $tag['checkpoint_id'] ? (int)$tag['checkpoint_id'] : null;
    $tag['status'] = $tag['is_active'] == 1 ? 'active' : 'inactive';
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'อัปเดต NFC Tag สำเร็จ',
        'data' => $tag
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>