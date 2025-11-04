<?php
/**
 * Login API Endpoint
 */

// Clear any output
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

// Set headers
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Clear buffer
ob_end_clean();

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// Check method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

try {
    // Include required files
    require_once __DIR__ . '/../../config/database.php';
    require_once __DIR__ . '/../../utils/jwt_helper.php';

    // Get input
    $input = file_get_contents('php://input');
    
    if (empty($input)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'No input data received'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $data = json_decode($input, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid JSON format'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // Validate input
    if (!isset($data['username']) || !isset($data['password'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $username = trim($data['username']);
    $password = $data['password'];

    if (empty($username) || empty($password)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'ชื่อผู้ใช้และรหัสผ่านต้องไม่เว้นว่าง'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // Connect to database
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        throw new Exception('Cannot connect to database');
    }

    // Query user
    $query = "SELECT u.*, 
              o.name AS organization_name,
              o.code AS organization_code
              FROM users u
              LEFT JOIN organizations o ON u.organization_id = o.id
              WHERE u.username = :username
              AND u.is_active = 1
              LIMIT 1";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username, PDO::PARAM_STR);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verify password
    $passwordMatch = false;
    
    if (password_get_info($user['password_hash'])['algo'] !== null) {
        // Hashed password
        $passwordMatch = password_verify($password, $user['password_hash']);
    } else {
        // Plain text password (for testing)
        $passwordMatch = ($password === $user['password_hash']);
    }

    if (!$passwordMatch) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // Generate JWT token
    $token_data = [
        'user_id' => $user['id'],
        'username' => $user['username'],
        'role' => $user['role'],
        'organization_id' => $user['organization_id']
    ];

    $jwt = JWTHelper::generateToken($token_data);

    // Update last login
    try {
        $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->execute([':id' => $user['id']]);
    } catch (PDOException $e) {
        // Silent fail
    }

    // Prepare user data
    $userData = [
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'email' => $user['email'] ?? null,
        'phone' => $user['phone'] ?? null,
        'role' => $user['role'],
        'organization_id' => (int)$user['organization_id'],
        'organization_name' => $user['organization_name'] ?? null,
        'organization_code' => $user['organization_code'] ?? null,
        'is_active' => (bool)$user['is_active'],
        'last_login' => $user['last_login'] ?? null,
        'created_at' => $user['created_at'] ?? null
    ];

    // Success response
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'เข้าสู่ระบบสำเร็จ',
        'token' => $jwt,
        'user' => $userData
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
