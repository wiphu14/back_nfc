<?php
/**
 * Create Event Record API (Updated)
 * POST /api/events/create_event.php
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

// Get posted data (support both JSON and form-data)
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (strpos($contentType, 'application/json') !== false) {
    $data = json_decode(file_get_contents("php://input"));
} else {
    // Form data
    $data = (object)$_POST;
}

// Validate required fields
$requiredFields = ['session_id', 'checkpoint_id', 'nfc_tag_id'];
$missing = [];

foreach ($requiredFields as $field) {
    if (!isset($data->$field)) {
        $missing[] = $field;
    }
}

if (!empty($missing)) {
    sendResponse(false, 'กรุณากรอกข้อมูลให้ครบถ้วน: ' . implode(', ', $missing), null, 400);
}

// Database connection
$database = new Database();
$db = $database->getConnection();

try {
    $db->beginTransaction();
    
    $userId = $payload['user_id'];
    $sessionId = (int)$data->session_id;
    $checkpointId = (int)$data->checkpoint_id;
    $nfcTagId = (int)$data->nfc_tag_id;
    $scanTime = date('Y-m-d H:i:s');
    $eventNote = isset($data->event_note) ? sanitizeInput($data->event_note) : null;
    $imagePath = isset($data->image_path) ? sanitizeInput($data->image_path) : null;
    $imageThumbnail = isset($data->image_thumbnail) ? sanitizeInput($data->image_thumbnail) : null;
    $latitude = isset($data->latitude) ? $data->latitude : null;
    $longitude = isset($data->longitude) ? $data->longitude : null;
    $deviceTime = isset($data->device_time) ? $data->device_time : $scanTime;
    
    // Verify session ownership and status
    $sessionQuery = "SELECT id, status, total_checkpoints, completed_checkpoints 
                     FROM event_sessions 
                     WHERE id = :session_id 
                     AND user_id = :user_id 
                     AND status = 'in_progress'
                     LIMIT 1";
    
    $stmtSession = $db->prepare($sessionQuery);
    $stmtSession->bindParam(':session_id', $sessionId);
    $stmtSession->bindParam(':user_id', $userId);
    $stmtSession->execute();
    
    if ($stmtSession->rowCount() === 0) {
        $db->rollback();
        sendResponse(false, 'ไม่พบรอบการตรวจหรือรอบการตรวจสิ้นสุดแล้ว', null, 404);
    }
    
    $sessionData = $stmtSession->fetch(PDO::FETCH_ASSOC);
    
    // Check if already recorded
    $checkQuery = "SELECT id FROM event_records 
                   WHERE session_id = :session_id 
                   AND checkpoint_id = :checkpoint_id 
                   LIMIT 1";
    
    $stmtCheck = $db->prepare($checkQuery);
    $stmtCheck->bindParam(':session_id', $sessionId);
    $stmtCheck->bindParam(':checkpoint_id', $checkpointId);
    $stmtCheck->execute();
    
    if ($stmtCheck->rowCount() > 0) {
        $db->rollback();
        sendResponse(false, 'จุดตรวจนี้ได้ถูกบันทึกแล้วในรอบการตรวจนี้', null, 400);
    }
    
    // Create event record
    $insertQuery = "INSERT INTO event_records 
                    (session_id, user_id, checkpoint_id, nfc_tag_id, scan_time, 
                     image_path, image_thumbnail, event_note, status, sync_status, 
                     latitude, longitude, device_time) 
                    VALUES 
                    (:session_id, :user_id, :checkpoint_id, :nfc_tag_id, :scan_time,
                     :image_path, :image_thumbnail, :event_note, 'completed', 'synced',
                     :latitude, :longitude, :device_time)";
    
    $stmtInsert = $db->prepare($insertQuery);
    $stmtInsert->bindParam(':session_id', $sessionId);
    $stmtInsert->bindParam(':user_id', $userId);
    $stmtInsert->bindParam(':checkpoint_id', $checkpointId);
    $stmtInsert->bindParam(':nfc_tag_id', $nfcTagId);
    $stmtInsert->bindParam(':scan_time', $scanTime);
    $stmtInsert->bindParam(':image_path', $imagePath);
    $stmtInsert->bindParam(':image_thumbnail', $imageThumbnail);
    $stmtInsert->bindParam(':event_note', $eventNote);
    $stmtInsert->bindParam(':latitude', $latitude);
    $stmtInsert->bindParam(':longitude', $longitude);
    $stmtInsert->bindParam(':device_time', $deviceTime);
    $stmtInsert->execute();
    
    $eventId = $db->lastInsertId();
    
    // Update session completed count
    $newCompletedCount = (int)$sessionData['completed_checkpoints'] + 1;
    
    $updateQuery = "UPDATE event_sessions 
                    SET completed_checkpoints = :completed_checkpoints,
                        updated_at = NOW()
                    WHERE id = :session_id";
    
    $stmtUpdate = $db->prepare($updateQuery);
    $stmtUpdate->bindParam(':completed_checkpoints', $newCompletedCount);
    $stmtUpdate->bindParam(':session_id', $sessionId);
    $stmtUpdate->execute();
    
    // Check if all checkpoints are completed
    $isAllCompleted = $newCompletedCount >= (int)$sessionData['total_checkpoints'];
    
    // Log activity
    logActivity($db, $userId, 'CREATE_EVENT', 'event_records', $eventId);
    
    $db->commit();
    
    $responseData = [
        'event_id' => (int)$eventId,
        'scan_time' => $scanTime,
        'completed_checkpoints' => $newCompletedCount,
        'total_checkpoints' => (int)$sessionData['total_checkpoints'],
        'is_all_completed' => $isAllCompleted,
        'progress_percentage' => round(($newCompletedCount / (int)$sessionData['total_checkpoints']) * 100, 2)
    ];
    
    sendResponse(true, 'บันทึกเหตุการณ์สำเร็จ', $responseData, 200);
    
} catch (PDOException $e) {
    $db->rollback();
    sendResponse(false, 'เกิดข้อผิดพลาด: ' . $e->getMessage(), null, 500);
}
?>