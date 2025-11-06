<?php
/**
 * Get Checkpoints List (Simplified)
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

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1); // เปิด display_errors เพื่อ debug
ini_set('log_errors', 1);

try {
    // ============================================================================
    // 1. CHECK JWT HELPER EXISTS
    // ============================================================================
    $jwt_helper_path = __DIR__ . '/../jwt_helper.php';
    if (!file_exists($jwt_helper_path)) {
        throw new Exception("jwt_helper.php not found at: $jwt_helper_path");
    }
    require_once $jwt_helper_path;
    
    // ============================================================================
    // 2. CHECK AUTH MIDDLEWARE EXISTS
    // ============================================================================
    $auth_middleware_path = __DIR__ . '/../auth_middleware.php';
    if (!file_exists($auth_middleware_path)) {
        throw new Exception("auth_middleware.php not found at: $auth_middleware_path");
    }
    require_once $auth_middleware_path;
    
    // ============================================================================
    // 3. AUTHENTICATE USER
    // ============================================================================
    $user = AuthMiddleware::authenticate();
    
    // ============================================================================
    // 4. CONNECT DATABASE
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
    // 5. GET CHECKPOINTS
    // ============================================================================
    
    $query = "SELECT 
                id,
                checkpoint_code,
                checkpoint_name,
                description,
                location_detail,
                sequence_order,
                is_required,
                require_photo,
                status,
                created_at,
                updated_at
              FROM checkpoints
              WHERE status = 'active'
              ORDER BY sequence_order ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $checkpoints = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert data types
    foreach ($checkpoints as &$checkpoint) {
        $checkpoint['id'] = (int)$checkpoint['id'];
        $checkpoint['sequence_order'] = (int)$checkpoint['sequence_order'];
        $checkpoint['is_required'] = (bool)$checkpoint['is_required'];
        $checkpoint['require_photo'] = (bool)$checkpoint['require_photo'];
        
        // Get NFC tags for this checkpoint
        try {
            $nfc_query = "SELECT nfc_uid 
                          FROM nfc_tags 
                          WHERE checkpoint_id = :checkpoint_id 
                          AND status = 'active'";
            $nfc_stmt = $db->prepare($nfc_query);
            $nfc_stmt->execute([':checkpoint_id' => $checkpoint['id']]);
            $nfc_tags = $nfc_stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $checkpoint['nfc_tags'] = $nfc_tags;
            $checkpoint['nfc_tag_count'] = count($nfc_tags);
        } catch (PDOException $e) {
            // If nfc_tags table doesn't exist
            $checkpoint['nfc_tags'] = [];
            $checkpoint['nfc_tag_count'] = 0;
        }
    }
    
    // ============================================================================
    // 6. GET STATISTICS
    // ============================================================================
    
    $stats_query = "SELECT 
                      COUNT(*) as total,
                      SUM(CASE WHEN is_required = 1 THEN 1 ELSE 0 END) as required,
                      SUM(CASE WHEN is_required = 0 THEN 1 ELSE 0 END) as optional
                    FROM checkpoints
                    WHERE status = 'active'";
    
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute();
    $statistics = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    $statistics['total'] = (int)$statistics['total'];
    $statistics['required'] = (int)$statistics['required'];
    $statistics['optional'] = (int)$statistics['optional'];
    
    // ============================================================================
    // 7. SEND RESPONSE
    // ============================================================================
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'ดึงข้อมูลจุดตรวจสำเร็จ',
        'data' => [
            'checkpoints' => $checkpoints,
            'statistics' => $statistics
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    error_log("Checkpoints fetched successfully for user: " . $user['username']);
    
} catch (PDOException $e) {
    error_log("Database error in list checkpoints: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการดึงข้อมูล',
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    error_log("Error in list checkpoints: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

$db = null;
?>