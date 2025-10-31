<?php
/**
 * Get User Profile API
 */
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
ob_end_clean();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

try {
    $databasePath = __DIR__ . '/../../config/database.php';
    $jwtPath = __DIR__ . '/../../utils/jwt_helper.php';
    $configPath = __DIR__ . '/../../config/config.php';

    if (!file_exists($databasePath) || !file_exists($jwtPath)) {
        throw new Exception('Required files not found');
    }

    if (file_exists($configPath)) {
        require_once $configPath;
    }
    require_once $databasePath;
    require_once $jwtPath;

    // Get token
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

    if (empty($authHeader)) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'No authorization token'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $token = str_replace('Bearer ', '', $authHeader);
    $decoded = JWTHelper::verifyToken($token);

    if (!$decoded) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid or expired token',
            'token_expired' => true
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // Get user
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        throw new Exception('Cannot connect to database');
    }

    // แก้ตรงนี้
    $query = "SELECT u.*, 
              o.name AS organization_name,
              o.code AS organization_code
              FROM users u
              LEFT JOIN organizations o ON u.organization_id = o.id
              WHERE u.id = :user_id 
              AND u.is_active = 1
              LIMIT 1";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $decoded['user_id'], PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User not found'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $userData = [
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'role' => $user['role'],
        'organization_id' => (int)$user['organization_id'],
        'organization_name' => $user['organization_name'] ?? null,
        'organization_code' => $user['organization_code'] ?? null,
        'is_active' => (bool)$user['is_active'],
        'last_login' => $user['last_login'],
        'created_at' => $user['created_at']
    ];

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'user' => $userData
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>