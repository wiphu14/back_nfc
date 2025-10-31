<?php
/**
 * Get Active Session API
 * GET /api/sessions/get_active_session.php
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../includes/functions.php';
require_once '../../config/cors.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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

// Database connection
$database = new Database();
$db = $database->getConnection();

try {
    $userId = $payload['user_id'];
    
    // Get active session
    $query = "SELECT 
                s.id,
                s.session_code,
                s.session_date,
                s.start_time,
                s.end_time,
                s.total_checkpoints,
                s.completed_checkpoints,
                s.status,
                s.notes,
                u.full_name as user_name,
                o.org_name as organization_name
              FROM event_sessions s
              LEFT JOIN users u ON s.user_id = u.id
              LEFT JOIN organizations o ON s.organization_id = o.id
              WHERE s.user_id = :user_id 
              AND s.status = 'in_progress'
              AND DATE(s.session_date) = CURDATE()
              ORDER BY s.start_time DESC
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        sendResponse(true, 'ไม่มีรอบการตรวจที่กำลังดำเนินการ', ['session' => null], 200);
    }
    
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get completed checkpoints
    $completedQuery = "SELECT 
                        er.checkpoint_id,
                        c.checkpoint_code,
                        c.checkpoint_name,
                        er.scan_time
                       FROM event_records er
                       LEFT JOIN checkpoints c ON er.checkpoint_id = c.id
                       WHERE er.session_id = :session_id
                       ORDER BY er.scan_time ASC";
    
    $stmtCompleted = $db->prepare($completedQuery);
    $stmtCompleted->bindParam(':session_id', $session['id']);
    $stmtCompleted->execute();
    
    $completedCheckpoints = [];
    while ($row = $stmtCompleted->fetch(PDO::FETCH_ASSOC)) {
        $completedCheckpoints[] = [
            'checkpoint_id' => (int)$row['checkpoint_id'],
            'checkpoint_code' => $row['checkpoint_code'],
            'checkpoint_name' => $row['checkpoint_name'],
            'scan_time' => $row['scan_time']
        ];
    }
    
    $responseData = [
        'session' => [
            'id' => (int)$session['id'],
            'session_code' => $session['session_code'],
            'session_date' => $session['session_date'],
            'start_time' => $session['start_time'],
            'end_time' => $session['end_time'],
            'total_checkpoints' => (int)$session['total_checkpoints'],
            'completed_checkpoints' => (int)$session['completed_checkpoints'],
            'status' => $session['status'],
            'notes' => $session['notes'],
            'user_name' => $session['user_name'],
            'organization_name' => $session['organization_name'],
            'progress_percentage' => $session['total_checkpoints'] > 0 
                ? round(($session['completed_checkpoints'] / $session['total_checkpoints']) * 100, 2)
                : 0,
            'completed_checkpoint_list' => $completedCheckpoints
        ]
    ];
    
    sendResponse(true, 'ดึงข้อมูลรอบการตรวจสำเร็จ', $responseData, 200);
    
} catch (PDOException $e) {
    sendResponse(false, 'เกิดข้อผิดพลาด: ' . $e->getMessage(), null, 500);
}
?>