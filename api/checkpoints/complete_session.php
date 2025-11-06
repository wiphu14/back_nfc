<?php
/**
 * Complete Inspection Session
 * ✅ ปิดรอบการตรวจ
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
    
    // ============================================================================
    // 2. GET INPUT
    // ============================================================================
    $json_input = file_get_contents('php://input');
    $input = json_decode($json_input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON format');
    }
    
    if (!isset($input['session_id'])) {
        throw new Exception('กรุณาระบุ session_id');
    }
    
    $session_id = (int)$input['session_id'];
    $notes = isset($input['notes']) ? trim($input['notes']) : null;
    
    // ============================================================================
    // 3. CONNECT DATABASE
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
    // 4. VERIFY SESSION
    // ============================================================================
    
    $verify_query = "SELECT id, session_code, status, inspector_id 
                     FROM inspection_sessions 
                     WHERE id = :session_id 
                     AND inspector_id = :inspector_id 
                     LIMIT 1";
    
    $verify_stmt = $db->prepare($verify_query);
    $verify_stmt->execute([
        ':session_id' => $session_id,
        ':inspector_id' => $user_id
    ]);
    $session = $verify_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$session) {
        throw new Exception('ไม่พบรอบการตรวจ หรือคุณไม่มีสิทธิ์เข้าถึง');
    }
    
    if ($session['status'] !== 'in_progress') {
        throw new Exception('รอบการตรวจนี้ปิดไปแล้ว');
    }
    
    // ============================================================================
    // 4.5 CHECK COMPLETION (OPTIONAL WARNING)
    // ============================================================================
    
    $total_query = "SELECT COUNT(*) as total FROM checkpoints WHERE status = 'active'";
    $total_stmt = $db->prepare($total_query);
    $total_stmt->execute();
    $total_result = $total_stmt->fetch(PDO::FETCH_ASSOC);
    
    $completed_query = "SELECT COUNT(DISTINCT checkpoint_id) as completed 
                        FROM checkpoint_logs 
                        WHERE session_id = :session_id";
    $completed_stmt = $db->prepare($completed_query);
    $completed_stmt->execute([':session_id' => $session_id]);
    $completed_result = $completed_stmt->fetch(PDO::FETCH_ASSOC);
    
    $total_checkpoints = (int)$total_result['total'];
    $completed_checkpoints = (int)$completed_result['completed'];
    
    // Note: We allow closing even if not all checkpoints are done
    // The App can show a warning to the user
    
    // ============================================================================
    // 5. UPDATE SESSION
    // ============================================================================
    
    $update_query = "UPDATE inspection_sessions 
                     SET status = 'completed',
                         completed_at = NOW(),
                         notes = :notes
                     WHERE id = :session_id";
    
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([
        ':notes' => $notes,
        ':session_id' => $session_id
    ]);
    
    // ============================================================================
    // 6. GET UPDATED SESSION
    // ============================================================================
    
    $get_query = "SELECT 
                    s.id,
                    s.session_code,
                    s.inspector_id,
                    s.started_at,
                    s.completed_at,
                    s.status,
                    s.notes,
                    u.username,
                    u.full_name
                  FROM inspection_sessions s
                  INNER JOIN users u ON s.inspector_id = u.id
                  WHERE s.id = :session_id
                  LIMIT 1";
    
    $get_stmt = $db->prepare($get_query);
    $get_stmt->execute([':session_id' => $session_id]);
    $updated_session = $get_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Convert data types
    $updated_session['id'] = (int)$updated_session['id'];
    $updated_session['inspector_id'] = (int)$updated_session['inspector_id'];
    
    // Get checkpoint count
    $updated_session['total_checkpoints'] = $total_checkpoints;
    $updated_session['completed_checkpoints'] = $completed_checkpoints;
    $updated_session['completion_percentage'] = $total_checkpoints > 0 ? 
        round(($completed_checkpoints / $total_checkpoints) * 100, 1) : 0;
    
    // ============================================================================
    // 7. SEND RESPONSE
    // ============================================================================
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'ปิดรอบการตรวจสำเร็จ',
        'session' => $updated_session
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    error_log("Session completed: {$session['session_code']} by user {$user['username']}");
    
} catch (PDOException $e) {
    error_log("Database error in complete session: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการปิดรอบการตรวจ',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error in complete session: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>