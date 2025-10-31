<?php
/**
 * API Test Endpoint
 */
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

// Test database connection
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

$dbStatus = $db ? 'Connected' : 'Failed';

// Get database info
$dbInfo = [];
if ($db) {
    try {
        $stmt = $db->query("SELECT DATABASE() as db_name");
        $result = $stmt->fetch();
        $dbInfo['database'] = $result['db_name'];
        
        // Check tables
        $stmt = $db->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $dbInfo['tables'] = $tables;
        $dbInfo['table_count'] = count($tables);
    } catch (Exception $e) {
        $dbInfo['error'] = $e->getMessage();
    }
}

echo json_encode([
    'success' => true,
    'message' => 'API is working!',
    'timestamp' => date('Y-m-d H:i:s'),
    'php_version' => phpversion(),
    'server' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'database_status' => $dbStatus,
    'database_info' => $dbInfo
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>
```

---

## 🧪 **ขั้นตอนการทดสอบ:**

### **1. Import Database:**

ใน phpMyAdmin:
1. สร้าง database ใหม่: `nfc_event_system`
2. เลือก database
3. ไปที่แท็บ **Import**
4. เลือกไฟล์ `nfc_event_system.sql`
5. กด **Go**

---

### **2. ทดสอบ API พื้นฐาน:**
```
http://192.168.1.130/back_nfc/api/test.php