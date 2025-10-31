<?php
/**
 * Cancel Event Session API
 * POST /api/sessions/cancel_session.php
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../includes/functions.php';
require_once '../../config/cors.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method not allowed', null, 405);
}

// Get token
$token = getBearerToken();

if (!$token) {
    sendResponse(false, 'ไม่พบ Token', null, 401);
}

// Verify token
$payload = verifyJWT($token);

if (!$payload) {
    sendResponse(false, 'Token ไม่ถูกต้อง', null, 401);
}

// Get posted data
$data = json_decode(file_get_contents("php://input"));

// Validate required fields
if (!isset($data->session_id)) {
    sendResponse(false, 'กรุณาระบุ session_id', null, 400);
}

// Database connection
$database = new Database();
$db = $database->getConnection();

try {
    $db->beginTransaction();
    
    $sessionId = (int)$data->session_id;
    $userId = $payload['user_id'];
    $cancelReason = isset($data->cancel_reason) ? sanitizeInput($data->cancel_reason) : 'ยกเลิกโดยผู้ใช้';
    
    // Verify session ownership
    $verifyQuery = "SELECT id FROM event_sessions 
                    WHERE id = :session_id 
                    AND user_id = :user_id 
                    AND status = 'in_progress'";
    
    $stmtVerify = $db->prepare($verifyQuery);
    $stmtVerify->bindParam(':session_id', $sessionId);
    $stmtVerify->bindParam(':user_id', $userId);
    $stmtVerify->execute();
    
    if ($stmtVerify->rowCount() === 0) {
        $db->rollback();
        sendResponse(false, 'ไม่พบรอบการตรวจหรือไม่มีสิทธิ์', null, 404);
    }
    
    // Update session
    $query = "UPDATE event_sessions 
              SET status = 'cancelled',
                  end_time = NOW(),
                  notes = CONCAT(COALESCE(notes, ''), '\nยกเลิก: ', :cancel_reason),
                  updated_at = NOW()
              WHERE id = :session_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':cancel_reason', $cancelReason);
    $stmt->bindParam(':session_id', $sessionId);
    $stmt->execute();
    
    // Log activity
    logActivity($db, $userId, 'CANCEL_SESSION', 'event_sessions', $sessionId, null, $cancelReason);
    
    $db->commit();
    
    sendResponse(true, 'ยกเลิกรอบการตรวจสำเร็จ', null, 200);
    
} catch (PDOException $e) {
    $db->rollback();
    sendResponse(false, 'เกิดข้อผิดพลาด: ' . $e->getMessage(), null, 500);
}
?>