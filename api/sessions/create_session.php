<?php
/**
 * Create Inspection Session
 * ✅ สร้างรอบการตรวจใหม่สำหรับ Inspector
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.'], JSON_UNESCAPED_UNICODE);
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
    $username = $user['username'];
    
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
    // 3. CHECK FOR ACTIVE SESSION
    // ============================================================================
    
    $check_query = "SELECT id, session_code, started_at 
                    FROM inspection_sessions 
                    WHERE inspector_id = :inspector_id 
                    AND status = 'in_progress' 
                    LIMIT 1";
    
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([':inspector_id' => $user_id]);
    $active_session = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($active_session) {
        // มีรอบการตรวจที่ยังไม่เสร็จอยู่
        
        // Get checkpoint statistics
        $total_query = "SELECT COUNT(*) as total FROM checkpoints WHERE status = 'active'";
        $total_stmt = $db->prepare($total_query);
        $total_stmt->execute();
        $total_result = $total_stmt->fetch(PDO::FETCH_ASSOC);
        
        $completed_query = "SELECT COUNT(DISTINCT checkpoint_id) as completed 
                            FROM checkpoint_logs 
                            WHERE session_id = :session_id";
        $completed_stmt = $db->prepare($completed_query);
        $completed_stmt->execute([':session_id' => $active_session['id']]);
        $completed_result = $completed_stmt->fetch(PDO::FETCH_ASSOC);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'ดึงข้อมูลรอบการตรวจที่มีอยู่สำเร็จ',
            'data' => [
                'id' => (int)$active_session['id'],
                'user_id' => $user_id,
                'organization_id' => $user['organization_id'],
                'status' => 'in_progress',
                'total_checkpoints' => (int)$total_result['total'],
                'completed_checkpoints' => (int)$completed_result['completed'],
                'created_at' => $active_session['started_at'],
                'completed_at' => null,
                'completed_checkpoint_ids' => []
            ]
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }
    
    // ============================================================================
    // 4. GENERATE SESSION CODE
    // ============================================================================
    
    // Format: INS-YYYYMMDD-XXXXX (e.g., INS-20241105-00001)
    $date_prefix = date('Ymd');
    
    // หาเลขรันล่าสุดของวันนี้
    $count_query = "SELECT COUNT(*) as count 
                    FROM inspection_sessions 
                    WHERE DATE(created_at) = CURDATE()";
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute();
    $count_result = $count_stmt->fetch(PDO::FETCH_ASSOC);
    
    $running_number = $count_result['count'] + 1;
    $session_code = sprintf("INS-%s-%05d", $date_prefix, $running_number);
    
    // ============================================================================
    // 5. CREATE NEW SESSION
    // ============================================================================
    
    $insert_query = "INSERT INTO inspection_sessions (
                        session_code,
                        inspector_id,
                        started_at,
                        status,
                        created_at
                     ) VALUES (
                        :session_code,
                        :inspector_id,
                        NOW(),
                        'in_progress',
                        NOW()
                     )";
    
    $insert_stmt = $db->prepare($insert_query);
    $insert_stmt->execute([
        ':session_code' => $session_code,
        ':inspector_id' => $user_id
    ]);
    
    $session_id = $db->lastInsertId();
    
    // ============================================================================
    // 6. GET CREATED SESSION
    // ============================================================================
    
    $get_query = "SELECT 
                    s.id,
                    s.session_code,
                    s.inspector_id,
                    s.started_at,
                    s.status,
                    s.created_at,
                    u.username,
                    u.full_name
                  FROM inspection_sessions s
                  INNER JOIN users u ON s.inspector_id = u.id
                  WHERE s.id = :session_id
                  LIMIT 1";
    
    $get_stmt = $db->prepare($get_query);
    $get_stmt->execute([':session_id' => $session_id]);
    $session = $get_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$session) {
        throw new Exception('ไม่สามารถดึงข้อมูลรอบการตรวจที่สร้างได้');
    }
    
    // Convert data types
    $session['id'] = (int)$session['id'];
    $session['inspector_id'] = (int)$session['inspector_id'];
    
    // ============================================================================
    // 7. GET CHECKPOINT COUNT
    // ============================================================================
    
    $checkpoint_query = "SELECT COUNT(*) as total_checkpoints
                         FROM checkpoints
                         WHERE status = 'active'";
    $checkpoint_stmt = $db->prepare($checkpoint_query);
    $checkpoint_stmt->execute();
    $checkpoint_result = $checkpoint_stmt->fetch(PDO::FETCH_ASSOC);
    
    $session['total_checkpoints'] = (int)$checkpoint_result['total_checkpoints'];
    $session['completed_checkpoints'] = 0;
    
    // ============================================================================
    // 8. SEND RESPONSE
    // ============================================================================
    
    // Get completed checkpoint IDs
    $completed_ids_query = "SELECT DISTINCT checkpoint_id 
                            FROM checkpoint_logs 
                            WHERE session_id = :session_id";
    $completed_ids_stmt = $db->prepare($completed_ids_query);
    $completed_ids_stmt->execute([':session_id' => $session_id]);
    $completed_ids = $completed_ids_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'สร้างรอบการตรวจสำเร็จ',
        'data' => [
            'id' => $session['id'],
            'user_id' => $session['inspector_id'],
            'organization_id' => $user['organization_id'],
            'status' => $session['status'],
            'total_checkpoints' => $session['total_checkpoints'],
            'completed_checkpoints' => $session['completed_checkpoints'],
            'created_at' => $session['started_at'],
            'completed_at' => $session['completed_at'],
            'completed_checkpoint_ids' => array_map('intval', $completed_ids)
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    error_log("Session created successfully: $session_code by user $username (ID: $user_id)");
    
} catch (PDOException $e) {
    error_log("Database error in create session: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการสร้างรอบการตรวจ',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error in create session: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>