<?php
/**
 * Get Active Inspection Session
 * ✅ ดึงข้อมูลรอบการตรวจที่กำลังดำเนินการ
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use GET.'], JSON_UNESCAPED_UNICODE);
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
    $user_id = $user['user_id'];
    
    // ============================================================================
    // 2. CONNECT DATABASE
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
    // 3. GET ACTIVE SESSION
    // ============================================================================
    
    $query = "SELECT 
                s.id,
                s.session_code,
                s.inspector_id,
                s.started_at,
                s.completed_at,
                s.status,
                s.notes,
                s.created_at,
                u.username,
                u.full_name
              FROM inspection_sessions s
              INNER JOIN users u ON s.inspector_id = u.id
              WHERE s.inspector_id = :inspector_id 
              AND s.status = 'in_progress'
              ORDER BY s.started_at DESC
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':inspector_id' => $user_id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$session) {
        // ไม่มีรอบการตรวจที่กำลังดำเนินการ
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'ไม่มีรอบการตรวจที่กำลังดำเนินการ',
            'session' => null
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }
    
    // Convert data types
    $session['id'] = (int)$session['id'];
    $session['inspector_id'] = (int)$session['inspector_id'];
    
    // ============================================================================
    // 4. GET CHECKPOINT STATISTICS
    // ============================================================================
    
    // Total checkpoints
    $total_query = "SELECT COUNT(*) as total FROM checkpoints WHERE status = 'active'";
    $total_stmt = $db->prepare($total_query);
    $total_stmt->execute();
    $total_result = $total_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Completed checkpoints in this session
    $completed_query = "SELECT COUNT(DISTINCT checkpoint_id) as completed 
                        FROM checkpoint_logs 
                        WHERE session_id = :session_id";
    $completed_stmt = $db->prepare($completed_query);
    $completed_stmt->execute([':session_id' => $session['id']]);
    $completed_result = $completed_stmt->fetch(PDO::FETCH_ASSOC);
    
    $session['total_checkpoints'] = (int)$total_result['total'];
    $session['completed_checkpoints'] = (int)$completed_result['completed'];
    
    // ============================================================================
    // 5. GET CHECKPOINT LOGS
    // ============================================================================
    
    $logs_query = "SELECT 
                    cl.id,
                    cl.checkpoint_id,
                    cl.checked_at,
                    cl.notes,
                    cl.photo_path,
                    c.checkpoint_code,
                    c.checkpoint_name
                   FROM checkpoint_logs cl
                   INNER JOIN checkpoints c ON cl.checkpoint_id = c.id
                   WHERE cl.session_id = :session_id
                   ORDER BY cl.checked_at DESC";
    
    $logs_stmt = $db->prepare($logs_query);
    $logs_stmt->execute([':session_id' => $session['id']]);
    $logs = $logs_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($logs as &$log) {
        $log['id'] = (int)$log['id'];
        $log['checkpoint_id'] = (int)$log['checkpoint_id'];
    }
    
    $session['checkpoint_logs'] = $logs;
    
    // ============================================================================
    // 6. SEND RESPONSE
    // ============================================================================
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'ดึงข้อมูลรอบการตรวจสำเร็จ',
        'session' => $session
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    error_log("Database error in get active session: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการดึงข้อมูล',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error in get active session: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>