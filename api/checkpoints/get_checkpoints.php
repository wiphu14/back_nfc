<?php
/**
 * Get Checkpoints API
 * GET /api/checkpoints/get_checkpoints.php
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
    // Get organization_id from token
    $organizationId = $payload['organization_id'];
    
    // Query checkpoints with NFC tags
    $query = "SELECT 
                c.id,
                c.checkpoint_code,
                c.checkpoint_name,
                c.description,
                c.location_detail,
                c.sequence_order,
                c.is_required,
                c.require_photo,
                c.status,
                COUNT(n.id) as nfc_tag_count,
                GROUP_CONCAT(n.tag_uid) as nfc_tags
              FROM checkpoints c
              LEFT JOIN nfc_tags n ON c.id = n.checkpoint_id AND n.is_active = 1
              WHERE c.organization_id = :organization_id 
              AND c.status = 'active'
              GROUP BY c.id
              ORDER BY c.sequence_order ASC, c.checkpoint_name ASC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':organization_id', $organizationId);
    $stmt->execute();
    
    $checkpoints = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $checkpoints[] = [
            'id' => (int)$row['id'],
            'checkpoint_code' => $row['checkpoint_code'],
            'checkpoint_name' => $row['checkpoint_name'],
            'description' => $row['description'],
            'location_detail' => $row['location_detail'],
            'sequence_order' => (int)$row['sequence_order'],
            'is_required' => (bool)$row['is_required'],
            'require_photo' => (bool)$row['require_photo'],
            'status' => $row['status'],
            'nfc_tag_count' => (int)$row['nfc_tag_count'],
            'nfc_tags' => $row['nfc_tags'] ? explode(',', $row['nfc_tags']) : []
        ];
    }
    
    // Get statistics
    $statsQuery = "SELECT 
                    COUNT(*) as total_checkpoints,
                    SUM(CASE WHEN is_required = 1 THEN 1 ELSE 0 END) as required_checkpoints
                   FROM checkpoints 
                   WHERE organization_id = :organization_id 
                   AND status = 'active'";
    
    $stmtStats = $db->prepare($statsQuery);
    $stmtStats->bindParam(':organization_id', $organizationId);
    $stmtStats->execute();
    $stats = $stmtStats->fetch(PDO::FETCH_ASSOC);
    
    $responseData = [
        'checkpoints' => $checkpoints,
        'statistics' => [
            'total' => (int)$stats['total_checkpoints'],
            'required' => (int)$stats['required_checkpoints'],
            'optional' => (int)$stats['total_checkpoints'] - (int)$stats['required_checkpoints']
        ]
    ];
    
    sendResponse(true, 'ดึงข้อมูลจุดตรวจสำเร็จ', $responseData, 200);
    
} catch (PDOException $e) {
    sendResponse(false, 'เกิดข้อผิดพลาด: ' . $e->getMessage(), null, 500);
}
?>