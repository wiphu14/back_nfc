<?php
/**
 * Create Event Session API
 * POST /api/sessions/create_session.php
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

// Database connection
$database = new Database();
$db = $database->getConnection();

try {
    $db->beginTransaction();
    
    $userId = $payload['user_id'];
    $organizationId = $payload['organization_id'];
    
    // Get total checkpoints
    $countQuery = "SELECT COUNT(*) as total 
                   FROM checkpoints 
                   WHERE organization_id = :organization_id 
                   AND status = 'active'";
    
    $stmtCount = $db->prepare($countQuery);
    $stmtCount->bindParam(':organization_id', $organizationId);
    $stmtCount->execute();
    $totalCheckpoints = $stmtCount->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Generate session code
    $sessionCode = 'SES' . date('Ymd') . '-' . $userId . '-' . time();
    $sessionDate = date('Y-m-d');
    $startTime = date('Y-m-d H:i:s');
    $notes = isset($data->notes) ? sanitizeInput($data->notes) : null;
    
    // Create session
    $query = "INSERT INTO event_sessions 
              (user_id, organization_id, session_code, session_date, start_time, 
               total_checkpoints, completed_checkpoints, status, notes) 
              VALUES 
              (:user_id, :organization_id, :session_code, :session_date, :start_time, 
               :total_checkpoints, 0, 'in_progress', :notes)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':organization_id', $organizationId);
    $stmt->bindParam(':session_code', $sessionCode);
    $stmt->bindParam(':session_date', $sessionDate);
    $stmt->bindParam(':start_time', $startTime);
    $stmt->bindParam(':total_checkpoints', $totalCheckpoints);
    $stmt->bindParam(':notes', $notes);
    
    $stmt->execute();
    
    $sessionId = $db->lastInsertId();
    
    // Log activity
    logActivity($db, $userId, 'CREATE_SESSION', 'event_sessions', $sessionId);
    
    $db->commit();
    
    $responseData = [
        'session_id' => (int)$sessionId,
        'session_code' => $sessionCode,
        'session_date' => $sessionDate,
        'start_time' => $startTime,
        'total_checkpoints' => (int)$totalCheckpoints,
        'completed_checkpoints' => 0,
        'status' => 'in_progress'
    ];
    
    sendResponse(true, 'สร้างรอบการตรวจสำเร็จ', $responseData, 200);
    
} catch (PDOException $e) {
    $db->rollback();
    sendResponse(false, 'เกิดข้อผิดพลาด: ' . $e->getMessage(), null, 500);
}
?>