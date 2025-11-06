<?php
/**
 * Test Checkpoints API
 * เปิดในเบราว์เซอร์: http://192.168.1.130/back_nfc/api/checkpoints/test_checkpoints.php
 */

header('Content-Type: application/json; charset=UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo json_encode([
    'step' => 'Step 1: Basic test',
    'status' => 'OK',
    'current_dir' => __DIR__,
    'files' => scandir(__DIR__),
    'parent_files' => scandir(__DIR__ . '/..')
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

echo "\n\n---\n\n";

// Test database connection
try {
    $db = new PDO(
        'mysql:host=localhost;dbname=nfc_event_system;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo json_encode([
        'step' => 'Step 2: Database connection',
        'status' => 'OK'
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'step' => 'Step 2: Database connection',
        'status' => 'ERROR',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

echo "\n\n---\n\n";

// Test checkpoints table
try {
    $stmt = $db->query("SELECT COUNT(*) as count FROM checkpoints");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'step' => 'Step 3: Checkpoints table',
        'status' => 'OK',
        'count' => $result['count']
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'step' => 'Step 3: Checkpoints table',
        'status' => 'ERROR',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

echo "\n\n---\n\n";

// Test jwt_helper
try {
    $jwt_path = __DIR__ . '/../jwt_helper.php';
    
    if (file_exists($jwt_path)) {
        require_once $jwt_path;
        
        echo json_encode([
            'step' => 'Step 4: JWT Helper',
            'status' => 'OK',
            'path' => $jwt_path,
            'class_exists' => class_exists('JWTHelper')
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode([
            'step' => 'Step 4: JWT Helper',
            'status' => 'ERROR',
            'error' => 'jwt_helper.php not found',
            'expected_path' => $jwt_path
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'step' => 'Step 4: JWT Helper',
        'status' => 'ERROR',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

echo "\n\n---\n\n";

// Test auth_middleware
try {
    $auth_path = __DIR__ . '/../auth_middleware.php';
    
    if (file_exists($auth_path)) {
        require_once $auth_path;
        
        echo json_encode([
            'step' => 'Step 5: Auth Middleware',
            'status' => 'OK',
            'path' => $auth_path,
            'class_exists' => class_exists('AuthMiddleware')
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode([
            'step' => 'Step 5: Auth Middleware',
            'status' => 'ERROR',
            'error' => 'auth_middleware.php not found',
            'expected_path' => $auth_path
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'step' => 'Step 5: Auth Middleware',
        'status' => 'ERROR',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
?>