<?php
/**
 * Delete NFC Tag (Admin Only)
 * ✅ ลบหรือปิดการใช้งาน NFC Tag
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow DELETE
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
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
    $soft_delete = isset($input['soft_delete']) ? (bool)$input['soft_delete'] : true;
    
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
    
    $check_query = "SELECT id, nfc_uid, status FROM nfc_tags WHERE id = :tag_id LIMIT 1";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([':tag_id' => $tag_id]);
    $tag = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$tag) {
        throw new Exception('ไม่พบ NFC Tag นี้');
    }
    
    // ============================================================================
    // 6. CHECK IF TAG IS USED
    // ============================================================================
    
    $usage_query = "SELECT COUNT(*) as count FROM checkpoint_logs WHERE nfc_tag_id = :tag_id";
    $usage_stmt = $db->prepare($usage_query);
    $usage_stmt->execute([':tag_id' => $tag_id]);
    $usage_result = $usage_stmt->fetch(PDO::FETCH_ASSOC);
    
    $is_used = (int)$usage_result['count'] > 0;
    
    // ============================================================================
    // 7. DELETE OR DEACTIVATE
    // ============================================================================
    
    if ($soft_delete || $is_used) {
        // Soft delete - เปลี่ยนสถานะเป็น inactive
        $update_query = "UPDATE nfc_tags SET status = 'inactive', updated_at = NOW() WHERE id = :tag_id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([':tag_id' => $tag_id]);
        
        $message = 'ปิดการใช้งาน NFC Tag สำเร็จ';
        $action = 'deactivated';
        
    } else {
        // Hard delete - ลบออกจากระบบ
        $delete_query = "DELETE FROM nfc_tags WHERE id = :tag_id";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->execute([':tag_id' => $tag_id]);
        
        $message = 'ลบ NFC Tag สำเร็จ';
        $action = 'deleted';
    }
    
    // ============================================================================
    // 8. SEND RESPONSE
    // ============================================================================
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => [
            'tag_id' => $tag_id,
            'nfc_uid' => $tag['nfc_uid'],
            'action' => $action,
            'was_used' => $is_used
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    error_log("NFC Tag $action: {$tag['nfc_uid']} (ID: $tag_id) by user {$user['username']}");
    
} catch (PDOException $e) {
    error_log("Database error in delete NFC tag: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการลบ',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error in delete NFC tag: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>