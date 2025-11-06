<?php
// test_db.php
header('Content-Type: application/json');

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=nfc_event_system;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    echo json_encode([
        'success' => true,
        'message' => '✅ เชื่อมต่อฐานข้อมูลสำเร็จ!',
        'server_info' => $pdo->getAttribute(PDO::ATTR_SERVER_INFO)
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => '❌ เชื่อมต่อฐานข้อมูลไม่สำเร็จ',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
?>