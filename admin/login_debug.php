<?php
/**
 * Debug Login - ตรวจสอบปัญหา
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$username = 'admin';
$password = 'admin123';

echo "<h2>🔍 Debug Login System</h2>";
echo "<hr>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        die("❌ ไม่สามารถเชื่อมต่อฐานข้อมูลได้");
    }
    
    echo "✅ เชื่อมต่อฐานข้อมูลสำเร็จ<br><br>";
    
    // ตรวจสอบคอลัมน์
    echo "<h3>1. ตรวจสอบโครงสร้างตาราง users:</h3>";
    $columns = $db->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // ตรวจสอบว่ามีคอลัมน์สำคัญหรือไม่
    $checkPasswordHash = $db->query("SHOW COLUMNS FROM users LIKE 'password_hash'")->rowCount();
    $checkPassword = $db->query("SHOW COLUMNS FROM users LIKE 'password'")->rowCount();
    $checkIsActive = $db->query("SHOW COLUMNS FROM users LIKE 'is_active'")->rowCount();
    
    echo "<h3>2. ตรวจสอบคอลัมน์สำคัญ:</h3>";
    echo "password_hash: " . ($checkPasswordHash ? "✅ มี" : "❌ ไม่มี") . "<br>";
    echo "password: " . ($checkPassword ? "✅ มี" : "❌ ไม่มี") . "<br>";
    echo "is_active: " . ($checkIsActive ? "✅ มี" : "❌ ไม่มี") . "<br><br>";
    
    // กำหนดชื่อคอลัมน์ password
    $passwordColumn = $checkPasswordHash ? 'password_hash' : ($checkPassword ? 'password' : null);
    
    if (!$passwordColumn) {
        die("❌ ไม่พบคอลัมน์รหัสผ่านในฐานข้อมูล");
    }
    
    echo "📌 ใช้คอลัมน์: <strong>{$passwordColumn}</strong><br><br>";
    
    // Query user
    echo "<h3>3. ค้นหาผู้ใช้ '{$username}':</h3>";
    
    $query = "SELECT * FROM users WHERE username = :username LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        echo "❌ ไม่พบผู้ใช้ '{$username}' ในระบบ<br><br>";
        echo "<strong>💡 แนะนำ:</strong> Run SQL command เพื่อสร้าง admin:<br>";
        echo "<pre>";
        echo "INSERT INTO users (organization_id, username, password_hash, full_name, role, status, is_active)\n";
        echo "VALUES (1, 'admin', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ผู้ดูแลระบบ', 'admin', 'active', 1);";
        echo "</pre>";
        die();
    }
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "✅ พบผู้ใช้ '{$username}'<br><br>";
    
    echo "<table border='1' cellpadding='5'>";
    foreach ($user as $key => $value) {
        if ($key === 'password' || $key === 'password_hash') {
            $displayValue = substr($value, 0, 30) . '...';
        } else {
            $displayValue = htmlspecialchars($value ?? 'NULL');
        }
        echo "<tr><td><strong>{$key}</strong></td><td>{$displayValue}</td></tr>";
    }
    echo "</table><br>";
    
    // ตรวจสอบรหัสผ่าน
    echo "<h3>4. ตรวจสอบรหัสผ่าน:</h3>";
    
    $storedPassword = $user[$passwordColumn] ?? '';
    
    echo "รหัสผ่านที่กรอก: <code>{$password}</code><br>";
    echo "รหัสผ่านใน DB (30 ตัวอักษรแรก): <code>" . substr($storedPassword, 0, 30) . "...</code><br>";
    echo "ความยาว: " . strlen($storedPassword) . " ตัวอักษร<br>";
    echo "Algorithm: ";
    
    $info = password_get_info($storedPassword);
    if ($info['algo'] === null || $info['algo'] === 0) {
        echo "❌ Plain Text (ไม่ใช่ hashed password!)<br>";
        echo "<strong>⚠️ ปัญหา:</strong> รหัสผ่านไม่ได้ถูก hash<br>";
        
        // ลองเปรียบเทียบแบบ plain text
        if ($password === $storedPassword) {
            echo "✅ รหัสผ่าน plain text ตรงกัน (แต่ไม่ปลอดภัย!)<br><br>";
            echo "💡 ควร hash รหัสผ่านด้วยคำสั่ง:<br>";
            echo "<pre>";
            echo "UPDATE users SET {$passwordColumn} = '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE username = 'admin';";
            echo "</pre>";
        } else {
            echo "❌ รหัสผ่าน plain text ไม่ตรงกัน<br>";
        }
    } else {
        echo "✅ Bcrypt<br>";
        
        // ตรวจสอบรหัสผ่าน
        if (password_verify($password, $storedPassword)) {
            echo "<br>✅ <strong style='color: green;'>รหัสผ่านถูกต้อง!</strong><br>";
            echo "<br>🎉 <strong>Login ควรทำงานได้</strong><br>";
        } else {
            echo "<br>❌ <strong style='color: red;'>รหัสผ่านไม่ถูกต้อง!</strong><br>";
            echo "<br>💡 แนะนำ: อัพเดทรหัสผ่าน admin ใหม่:<br>";
            echo "<pre>";
            echo "UPDATE users SET {$passwordColumn} = '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE username = 'admin';";
            echo "</pre>";
            echo "(รหัสผ่านใหม่จะเป็น: admin123)";
        }
    }
    
    // ตรวจสอบ role และ status
    echo "<br><br><h3>5. ตรวจสอบสิทธิ์และสถานะ:</h3>";
    
    $role = $user['role'] ?? '';
    $status = $user['status'] ?? '';
    $isActive = $user['is_active'] ?? 1;
    
    echo "Role: <code>{$role}</code> ";
    if ($role === 'admin' || $role === 'super_admin') {
        echo "✅ ผ่าน<br>";
    } else {
        echo "❌ ไม่ใช่ admin<br>";
    }
    
    echo "Status: <code>{$status}</code> ";
    if ($status === 'active') {
        echo "✅ ผ่าน<br>";
    } else {
        echo "❌ ไม่ active<br>";
    }
    
    if ($checkIsActive) {
        echo "is_active: <code>{$isActive}</code> ";
        if ($isActive == 1) {
            echo "✅ ผ่าน<br>";
        } else {
            echo "❌ ไม่ active<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
```

---

## 🧪 **ทดสอบ Debug:**

เปิดในเบราว์เซอร์:
```
http://localhost/back_nfc/admin/login_debug.php