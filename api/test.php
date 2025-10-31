<?php
// ไฟล์ทดสอบว่า API folder ทำงานได้
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'success' => true,
    'message' => 'API Test Success!',
    'timestamp' => date('Y-m-d H:i:s'),
    'php_version' => phpversion(),
    'server' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'
]);
?>
```

**ทดสอบ:**
```
http://192.168.1.130/back_nfc/api/test.php