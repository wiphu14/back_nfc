<?php
/**
 * Get Active Session
 * ✅ ดึงรอบการตรวจที่กำลังดำเนินการ (สำหรับ App)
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
                id,
                session_code,
                inspector_id,
                started_at,
                completed_at,
                status
              FROM inspection_sessions
              WHERE inspector_id = :inspector_id 
              AND status = 'in_progress'
              ORDER BY started_at DESC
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
            'data' => null
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }
    
    // ============================================================================
    // 4. GET CHECKPOINT STATISTICS
    // ============================================================================
    
    // Total checkpoints
    $total_query = "SELECT COUNT(*) as total FROM checkpoints WHERE status = 'active'";
    $total_stmt = $db->prepare($total_query);
    $total_stmt->execute();
    $total_result = $total_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Completed checkpoints
    $completed_query = "SELECT COUNT(DISTINCT checkpoint_id) as completed 
                        FROM checkpoint_logs 
                        WHERE session_id = :session_id";
    $completed_stmt = $db->prepare($completed_query);
    $completed_stmt->execute([':session_id' => $session['id']]);
    $completed_result = $completed_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Completed checkpoint IDs
    $completed_ids_query = "SELECT DISTINCT checkpoint_id 
                            FROM checkpoint_logs 
                            WHERE session_id = :session_id";
    $completed_ids_stmt = $db->prepare($completed_ids_query);
    $completed_ids_stmt->execute([':session_id' => $session['id']]);
    $completed_ids = $completed_ids_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // ============================================================================
    // 5. SEND RESPONSE
    // ============================================================================
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'ดึงข้อมูลรอบการตรวจสำเร็จ',
        'data' => [
            'id' => (int)$session['id'],
            'user_id' => (int)$session['inspector_id'],
            'organization_id' => $user['organization_id'],
            'status' => $session['status'],
            'total_checkpoints' => (int)$total_result['total'],
            'completed_checkpoints' => (int)$completed_result['completed'],
            'created_at' => $session['started_at'],
            'completed_at' => $session['completed_at'],
            'completed_checkpoint_ids' => array_map('intval', $completed_ids)
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    error_log("Database error in active session: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการดึงข้อมูล'
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error in active session: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>