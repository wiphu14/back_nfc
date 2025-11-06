<?php
/**
 * Log Checkpoint Inspection
 * ✅ บันทึกการตรวจจุดพร้อมรูปภาพ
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
    
    // Check if multipart/form-data
    $is_multipart = strpos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data') !== false;
    
    if ($is_multipart) {
        // Form data with file upload
        $session_id = isset($_POST['session_id']) ? (int)$_POST['session_id'] : null;
        $checkpoint_id = isset($_POST['checkpoint_id']) ? (int)$_POST['checkpoint_id'] : null;
        $nfc_uid = isset($_POST['nfc_uid']) ? trim($_POST['nfc_uid']) : null;
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : null;
        $latitude = isset($_POST['latitude']) ? (float)$_POST['latitude'] : null;
        $longitude = isset($_POST['longitude']) ? (float)$_POST['longitude'] : null;
        
        // Handle file upload
        $photo_path = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../../uploads/checkpoints/';
            
            // Create directory if not exists
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Generate unique filename
            $file_extension = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (!in_array($file_extension, $allowed_extensions)) {
                throw new Exception('ไฟล์ภาพต้องเป็น jpg, jpeg, png หรือ gif เท่านั้น');
            }
            
            $filename = 'checkpoint_' . time() . '_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $file_path)) {
                $photo_path = 'uploads/checkpoints/' . $filename;
            } else {
                throw new Exception('ไม่สามารถบันทึกไฟล์ภาพได้');
            }
        }
        
    } else {
        // JSON data
        $json_input = file_get_contents('php://input');
        $input = json_decode($json_input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON format');
        }
        
        $session_id = isset($input['session_id']) ? (int)$input['session_id'] : null;
        $checkpoint_id = isset($input['checkpoint_id']) ? (int)$input['checkpoint_id'] : null;
        $nfc_uid = isset($input['nfc_uid']) ? trim($input['nfc_uid']) : null;
        $notes = isset($input['notes']) ? trim($input['notes']) : null;
        $latitude = isset($input['latitude']) ? (float)$input['latitude'] : null;
        $longitude = isset($input['longitude']) ? (float)$input['longitude'] : null;
        $photo_path = null; // No file upload in JSON mode
    }
    
    // Validate required fields
    if (!$session_id || !$checkpoint_id) {
        throw new Exception('กรุณาระบุ session_id และ checkpoint_id');
    }
    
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
    
    $session_query = "SELECT id, status, inspector_id 
                      FROM inspection_sessions 
                      WHERE id = :session_id 
                      LIMIT 1";
    $session_stmt = $db->prepare($session_query);
    $session_stmt->execute([':session_id' => $session_id]);
    $session = $session_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$session) {
        throw new Exception('ไม่พบรอบการตรวจนี้');
    }
    
    if ($session['inspector_id'] != $user_id) {
        throw new Exception('คุณไม่มีสิทธิ์เข้าถึงรอบการตรวจนี้');
    }
    
    if ($session['status'] !== 'in_progress') {
        throw new Exception('รอบการตรวจนี้ปิดไปแล้ว');
    }
    
    // ============================================================================
    // 5. VERIFY CHECKPOINT
    // ============================================================================
    
    $checkpoint_query = "SELECT id, checkpoint_code, checkpoint_name, require_photo 
                         FROM checkpoints 
                         WHERE id = :checkpoint_id 
                         AND status = 'active' 
                         LIMIT 1";
    $checkpoint_stmt = $db->prepare($checkpoint_query);
    $checkpoint_stmt->execute([':checkpoint_id' => $checkpoint_id]);
    $checkpoint = $checkpoint_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$checkpoint) {
        throw new Exception('ไม่พบจุดตรวจนี้');
    }
    
    // Check if photo is required
    if ($checkpoint['require_photo'] && !$photo_path) {
        throw new Exception('จุดตรวจนี้ต้องถ่ายรูปประกอบ');
    }
    
    // ============================================================================
    // 6. VERIFY NFC TAG (if provided)
    // ============================================================================
    
    $nfc_tag_id = null;
    if ($nfc_uid) {
        $nfc_query = "SELECT id, checkpoint_id 
                      FROM nfc_tags 
                      WHERE nfc_uid = :nfc_uid 
                      AND status = 'active' 
                      LIMIT 1";
        $nfc_stmt = $db->prepare($nfc_query);
        $nfc_stmt->execute([':nfc_uid' => $nfc_uid]);
        $nfc_tag = $nfc_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($nfc_tag) {
            if ($nfc_tag['checkpoint_id'] != $checkpoint_id) {
                throw new Exception('NFC Tag นี้ไม่ตรงกับจุดตรวจ');
            }
            $nfc_tag_id = $nfc_tag['id'];
        }
    }
    
    // ============================================================================
    // 7. CHECK IF ALREADY LOGGED
    // ============================================================================
    
    $check_query = "SELECT id 
                    FROM checkpoint_logs 
                    WHERE session_id = :session_id 
                    AND checkpoint_id = :checkpoint_id 
                    LIMIT 1";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([
        ':session_id' => $session_id,
        ':checkpoint_id' => $checkpoint_id
    ]);
    $existing_log = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_log) {
        throw new Exception('จุดตรวจนี้ถูกบันทึกไปแล้ว');
    }
    
    // ============================================================================
    // 8. INSERT LOG
    // ============================================================================
    
    $insert_query = "INSERT INTO checkpoint_logs (
                        session_id,
                        checkpoint_id,
                        nfc_tag_id,
                        checked_at,
                        notes,
                        photo_path,
                        latitude,
                        longitude,
                        created_at
                     ) VALUES (
                        :session_id,
                        :checkpoint_id,
                        :nfc_tag_id,
                        NOW(),
                        :notes,
                        :photo_path,
                        :latitude,
                        :longitude,
                        NOW()
                     )";
    
    $insert_stmt = $db->prepare($insert_query);
    $insert_stmt->execute([
        ':session_id' => $session_id,
        ':checkpoint_id' => $checkpoint_id,
        ':nfc_tag_id' => $nfc_tag_id,
        ':notes' => $notes,
        ':photo_path' => $photo_path,
        ':latitude' => $latitude,
        ':longitude' => $longitude
    ]);
    
    $log_id = $db->lastInsertId();
    
    // ============================================================================
    // 9. GET PROGRESS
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
    $is_complete = ($completed_checkpoints >= $total_checkpoints);
    
    // ============================================================================
    // 10. SEND RESPONSE
    // ============================================================================
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'บันทึกการตรวจจุดสำเร็จ',
        'data' => [
            'log_id' => (int)$log_id,
            'checkpoint_id' => $checkpoint_id,
            'checkpoint_name' => $checkpoint['checkpoint_name'],
            'checked_at' => date('Y-m-d H:i:s'),
            'photo_path' => $photo_path,
            'progress' => [
                'completed' => $completed_checkpoints,
                'total' => $total_checkpoints,
                'percentage' => $total_checkpoints > 0 ? round(($completed_checkpoints / $total_checkpoints) * 100, 1) : 0,
                'is_complete' => $is_complete
            ]
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    error_log("Checkpoint logged: {$checkpoint['checkpoint_code']} in session $session_id by user $user_id");
    
} catch (PDOException $e) {
    error_log("Database error in log checkpoint: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการบันทึก',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error in log checkpoint: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>