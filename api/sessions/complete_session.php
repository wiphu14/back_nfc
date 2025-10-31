<?php
/**
 * Complete Event Session API
 * POST /api/sessions/complete_session.php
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
    $endTime = date('Y-m-d H:i:s');
    $notes = isset($data->notes) ? sanitizeInput($data->notes) : null;
    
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
              SET status = 'completed',
                  end_time = :end_time,
                  notes = CONCAT(COALESCE(notes, ''), :notes),
                  updated_at = NOW()
              WHERE id = :session_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':end_time', $endTime);
    $stmt->bindParam(':notes', $notes);
    $stmt->bindParam(':session_id', $sessionId);
    $stmt->execute();
    
    // Log activity
    logActivity($db, $userId, 'COMPLETE_SESSION', 'event_sessions', $sessionId);
    
    $db->commit();
    
    sendResponse(true, 'สิ้นสุดรอบการตรวจสำเร็จ', null, 200);
    
} catch (PDOException $e) {
    $db->rollback();
    sendResponse(false, 'เกิดข้อผิดพลาด: ' . $e->getMessage(), null, 500);
}
?>