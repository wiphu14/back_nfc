<?php
/**
 * Database Structure Check
 */
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        throw new Exception('Cannot connect to database');
    }

    // Get current database
    $stmt = $db->query("SELECT DATABASE() as db_name");
    $dbInfo = $stmt->fetch();

    // Get all tables
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Check each table structure
    $tableStructures = [];
    foreach ($tables as $table) {
        $stmt = $db->query("DESCRIBE `$table`");
        $columns = $stmt->fetchAll();
        $tableStructures[$table] = $columns;
        
        // Count rows
        $stmt = $db->query("SELECT COUNT(*) as count FROM `$table`");
        $count = $stmt->fetch();
        $tableStructures[$table . '_count'] = $count['count'];
    }

    // Check organizations specifically
    $hasOrganizations = in_array('organizations', $tables);
    
    $organizationsData = null;
    if ($hasOrganizations) {
        $stmt = $db->query("SELECT * FROM organizations LIMIT 5");
        $organizationsData = $stmt->fetchAll();
    }

    echo json_encode([
        'success' => true,
        'database' => $dbInfo['db_name'],
        'tables' => $tables,
        'table_count' => count($tables),
        'has_organizations' => $hasOrganizations,
        'organizations_data' => $organizationsData,
        'structures' => $tableStructures
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
```

---

## 🧪 **ทดสอบ:**

### **1. ตรวจสอบ Database:**
```
http://192.168.1.130/back_nfc/api/check_db.php
```

**ดูว่า:**
- มีตาราง `organizations` หรือไม่
- มีข้อมูลใน `organizations` หรือไม่
- โครงสร้างตารางถูกต้องหรือไม่

---

### **2. ทดสอบ Login:**
```
POST http://192.168.1.130/back_nfc/api/auth/login.php
Content-Type: application/json

Body:
{
  "username": "admin",
  "password": "admin123"
}