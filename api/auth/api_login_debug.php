<?php
/**
 * Login API Endpoint - With Debug Logging
 */

ob_start();

// Enable error logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../logs/api_error.log');

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

ob_end_clean();

// Debug function
function debugLog($message, $data = null) {
    $logFile = __DIR__ . '/../../logs/login_debug.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message";
    
    if ($data !== null) {
        $logMessage .= ": " . json_encode($data, JSON_UNESCAPED_UNICODE);
    }
    
    file_put_contents($logFile, $logMessage . "\n", FILE_APPEND);
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

try {
    debugLog('Login attempt started');
    
    $databasePath = __DIR__ . '/../../config/database.php';
    $jwtPath = __DIR__ . '/../../utils/jwt_helper.php';
    $configPath = __DIR__ . '/../../config/config.php';

    if (!file_exists($databasePath)) {
        throw new Exception('Database file not found');
    }

    if (!file_exists($jwtPath)) {
        throw new Exception('JWT helper file not found');
    }

    if (file_exists($configPath)) {
        require_once $configPath;
    }
    require_once $databasePath;
    require_once $jwtPath;

    $input = file_get_contents('php://input');
    debugLog('Raw input', substr($input, 0, 200));
    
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
        debugLog('JSON decode error', json_last_error_msg());
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid JSON format'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if (!isset($data['username']) || !isset($data['password'])) {
        debugLog('Missing credentials');
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $username = trim($data['username']);
    $password = $data['password'];

    debugLog('Login attempt', ['username' => $username]);

    if (empty($username) || empty($password)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'ชื่อผู้ใช้และรหัสผ่านต้องไม่เว้นว่าง'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        throw new Exception('Cannot connect to database');
    }

    debugLog('Database connected');

    // ตรวจสอบคอลัมน์
    $checkPasswordHash = $db->query("SHOW COLUMNS FROM users LIKE 'password_hash'")->rowCount() > 0;
    $checkPassword = $db->query("SHOW COLUMNS FROM users LIKE 'password'")->rowCount() > 0;
    $checkIsActive = $db->query("SHOW COLUMNS FROM users LIKE 'is_active'")->rowCount() > 0;
    $checkOrgTable = $db->query("SHOW TABLES LIKE 'organizations'")->rowCount() > 0;

    debugLog('Column checks', [
        'password_hash' => $checkPasswordHash,
        'password' => $checkPassword,
        'is_active' => $checkIsActive,
        'org_table' => $checkOrgTable
    ]);

    $passwordColumn = $checkPasswordHash ? 'password_hash' : ($checkPassword ? 'password' : null);

    if (!$passwordColumn) {
        throw new Exception('Invalid database structure');
    }

    // สร้าง query
    $selectColumns = "u.id, u.username, u.{$passwordColumn} as user_password, u.full_name, u.email, u.phone, u.role, u.status, u.organization_id, u.last_login, u.created_at";
    
    if ($checkIsActive) {
        $selectColumns .= ", u.is_active";
    }
    
    if ($checkOrgTable) {
        $checkOrgName = $db->query("SHOW COLUMNS FROM organizations LIKE 'name'")->rowCount() > 0;
        $checkOrgCode = $db->query("SHOW COLUMNS FROM organizations LIKE 'code'")->rowCount() > 0;
        
        $orgNameCol = $checkOrgName ? 'o.name' : 'o.org_name';
        $orgCodeCol = $checkOrgCode ? 'o.code' : 'o.org_code';
        
        $query = "SELECT {$selectColumns},
                  {$orgNameCol} AS organization_name,
                  {$orgCodeCol} AS organization_code
                  FROM users u
                  LEFT JOIN organizations o ON u.organization_id = o.id
                  WHERE u.username = :username";
    } else {
        $query = "SELECT {$selectColumns},
                  NULL AS organization_name,
                  NULL AS organization_code
                  FROM users u
                  WHERE u.username = :username";
    }

    if ($checkIsActive) {
        $query .= " AND u.is_active = 1";
    }

    $query .= " LIMIT 1";

    debugLog('SQL Query', $query);

    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username, PDO::PARAM_STR);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        debugLog('User not found', ['username' => $username]);
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    debugLog('User found', [
        'id' => $user['id'],
        'username' => $user['username'],
        'role' => $user['role'],
        'status' => $user['status'],
        'password_length' => strlen($user['user_password'] ?? ''),
        'password_starts_with' => substr($user['user_password'] ?? '', 0, 10)
    ]);

    // ตรวจสอบรหัสผ่าน
    $storedPassword = $user['user_password'] ?? '';
    $passwordMatch = false;

    if (empty($storedPassword)) {
        debugLog('Empty password in database');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'ข้อมูลรหัสผ่านไม่ถูกต้อง'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $info = password_get_info($storedPassword);
    debugLog('Password info', ['algo' => $info['algo'], 'algoName' => $info['algoName']]);
    
    if ($info['algo'] !== null && $info['algo'] !== 0) {
        // Hashed password
        $passwordMatch = password_verify($password, $storedPassword);
        debugLog('Password verify (hashed)', ['match' => $passwordMatch]);
    } else {
        // Plain text password
        $passwordMatch = ($password === $storedPassword);
        debugLog('Password compare (plain)', ['match' => $passwordMatch]);
        
        if ($passwordMatch) {
            try {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $updateQuery = "UPDATE users SET {$passwordColumn} = :password WHERE id = :id";
                $updateStmt = $db->prepare($updateQuery);
                $updateStmt->execute([
                    ':password' => $newHash,
                    ':id' => $user['id']
                ]);
                debugLog('Password re-hashed successfully');
            } catch (PDOException $e) {
                debugLog('Password rehash failed', $e->getMessage());
            }
        }
    }

    if (!$passwordMatch) {
        debugLog('Password mismatch', ['username' => $username]);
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
        'organization_id' => $user['organization_id'] ?? null
    ];

    $jwt = JWTHelper::generateToken($token_data);
    debugLog('JWT generated successfully');

    // Update last login
    try {
        $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->execute([':id' => $user['id']]);
    } catch (PDOException $e) {
        debugLog('Last login update failed', $e->getMessage());
    }

    // Prepare user data
    $userData = [
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'email' => $user['email'] ?? null,
        'phone' => $user['phone'] ?? null,
        'role' => $user['role'],
        'organization_id' => isset($user['organization_id']) ? (int)$user['organization_id'] : null,
        'organization_name' => $user['organization_name'] ?? null,
        'organization_code' => $user['organization_code'] ?? null,
        'is_active' => $checkIsActive ? (bool)($user['is_active'] ?? true) : true,
        'last_login' => $user['last_login'] ?? null,
        'created_at' => $user['created_at'] ?? null
    ];

    debugLog('Login successful', ['user_id' => $user['id']]);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'เข้าสู่ระบบสำเร็จ',
        'token' => $jwt,
        'user' => $userData
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    debugLog('PDO Exception', $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    debugLog('Exception', $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
