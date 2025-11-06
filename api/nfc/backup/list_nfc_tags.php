<?php
/**
 * List NFC Tags (Admin Only)
 * ✅ ดูรายการ NFC Tags ทั้งหมด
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
    
    // ============================================================================
    // 2. CHECK ADMIN ROLE
    // ============================================================================
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'คุณไม่มีสิทธิ์เข้าถึงข้อมูลนี้ (Admin เท่านั้น)'
        ], JSON_UNESCAPED_UNICODE);
        exit();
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
    // 4. GET QUERY PARAMETERS
    // ============================================================================
    $status = isset($_GET['status']) ? $_GET['status'] : null;
    $checkpoint_id = isset($_GET['checkpoint_id']) ? (int)$_GET['checkpoint_id'] : null;
    $search = isset($_GET['search']) ? trim($_GET['search']) : null;
    
    // ============================================================================
    // 5. BUILD QUERY
    // ============================================================================
    
    $where_conditions = [];
    $params = [];
    
    if ($status) {
        $where_conditions[] = "n.status = :status";
        $params[':status'] = $status;
    }
    
    if ($checkpoint_id) {
        $where_conditions[] = "n.checkpoint_id = :checkpoint_id";
        $params[':checkpoint_id'] = $checkpoint_id;
    }
    
    if ($search) {
        $where_conditions[] = "(n.nfc_uid LIKE :search OR c.checkpoint_name LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    $query = "SELECT 
                n.id,
                n.nfc_uid,
                n.checkpoint_id,
                n.status,
                n.created_at,
                n.updated_at,
                c.checkpoint_code,
                c.checkpoint_name,
                c.location_detail
              FROM nfc_tags n
              LEFT JOIN checkpoints c ON n.checkpoint_id = c.id
              $where_clause
              ORDER BY n.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $tags = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert data types
    foreach ($tags as &$tag) {
        $tag['id'] = (int)$tag['id'];
        $tag['checkpoint_id'] = $tag['checkpoint_id'] ? (int)$tag['checkpoint_id'] : null;
    }
    
    // ============================================================================
    // 6. GET STATISTICS
    // ============================================================================
    
    $stats_query = "SELECT 
                      COUNT(*) as total,
                      SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                      SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive,
                      SUM(CASE WHEN checkpoint_id IS NULL THEN 1 ELSE 0 END) as unassigned
                    FROM nfc_tags";
    
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute();
    $statistics = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    $statistics['total'] = (int)$statistics['total'];
    $statistics['active'] = (int)$statistics['active'];
    $statistics['inactive'] = (int)$statistics['inactive'];
    $statistics['unassigned'] = (int)$statistics['unassigned'];
    
    // ============================================================================
    // 7. SEND RESPONSE
    // ============================================================================
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'ดึงข้อมูล NFC Tags สำเร็จ',
        'data' => [
            'tags' => $tags,
            'statistics' => $statistics
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    error_log("Database error in list NFC tags: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการดึงข้อมูล'
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Error in list NFC tags: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$db = null;
?>