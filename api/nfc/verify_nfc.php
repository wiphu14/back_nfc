<?php
/**
 * NFC Tag Verification API
 * Verifies NFC tag and returns checkpoint information
 */

// Headers
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Max-Age: 3600');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../includes/functions.php';

// Only allow POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit();
}

// Get Authorization header
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if (empty($authHeader)) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authorization header missing'
    ]);
    exit();
}

// Extract Bearer token
$token = str_replace('Bearer ', '', $authHeader);

if (empty($token)) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Token missing'
    ]);
    exit();
}

// Verify JWT token
$userId = verifyJWT($token);

if (!$userId) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid or expired token'
    ]);
    exit();
}

// Get POST data
$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON data'
    ]);
    exit();
}

// Validate required fields
$tagUid = sanitizeInput($data['tag_uid'] ?? '');

if (empty($tagUid)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Tag UID is required'
    ]);
    exit();
}

// Database connection
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed'
    ]);
    exit();
}

try {
    // Get user info to check organization
    $userQuery = "SELECT organization_id FROM users WHERE id = :user_id LIMIT 1";
    $userStmt = $db->prepare($userQuery);
    $userStmt->bindParam(':user_id', $userId);
    $userStmt->execute();
    
    if ($userStmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User not found'
        ]);
        exit();
    }
    
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);
    $organizationId = $user['organization_id'];
    
    // Verify NFC tag and get checkpoint information
    $query = "SELECT 
              n.id as nfc_tag_id,
              n.tag_uid,
              n.tag_type,
              n.scan_count,
              c.id as checkpoint_id,
              c.checkpoint_code,
              c.checkpoint_name,
              c.description,
              c.location_detail,
              c.sequence_order,
              c.is_required,
              c.require_photo,
              c.status as checkpoint_status
              FROM nfc_tags n
              INNER JOIN checkpoints c ON n.checkpoint_id = c.id
              WHERE n.tag_uid = :tag_uid
              AND n.is_active = 1
              AND c.status = 'active'
              AND c.organization_id = :organization_id
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':tag_uid', $tagUid);
    $stmt->bindParam(':organization_id', $organizationId);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        // Log failed scan attempt
        logActivity($db, $userId, 'NFC_SCAN_FAILED', 'nfc_tags', null, [
            'tag_uid' => $tagUid,
            'reason' => 'Tag not found or inactive'
        ]);
        
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'NFC tag not found or not active',
            'tag_uid' => $tagUid
        ]);
        exit();
    }
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Update scan count and last scanned time
    $updateQuery = "UPDATE nfc_tags 
                    SET scan_count = scan_count + 1,
                        last_scanned = NOW()
                    WHERE id = :nfc_tag_id";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->bindParam(':nfc_tag_id', $result['nfc_tag_id']);
    $updateStmt->execute();
    
    // Log successful scan
    logActivity($db, $userId, 'NFC_SCAN_SUCCESS', 'nfc_tags', $result['nfc_tag_id'], [
        'checkpoint_id' => $result['checkpoint_id'],
        'checkpoint_code' => $result['checkpoint_code']
    ]);
    
    // Return success response with checkpoint information
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'NFC tag verified successfully',
        'data' => [
            'nfc_tag' => [
                'id' => (int)$result['nfc_tag_id'],
                'tag_uid' => $result['tag_uid'],
                'tag_type' => $result['tag_type'],
                'scan_count' => (int)$result['scan_count'] + 1
            ],
            'checkpoint' => [
                'id' => (int)$result['checkpoint_id'],
                'checkpoint_code' => $result['checkpoint_code'],
                'checkpoint_name' => $result['checkpoint_name'],
                'description' => $result['description'],
                'location_detail' => $result['location_detail'],
                'sequence_order' => (int)$result['sequence_order'],
                'is_required' => (bool)$result['is_required'],
                'require_photo' => (bool)$result['require_photo']
            ],
            'scan_time' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
    exit();
}
?>