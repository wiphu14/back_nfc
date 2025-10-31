<?php
/**
 * Reset Admin Password
 * ใช้สำหรับรีเซ็ตรหัสผ่าน admin
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// รหัสผ่านที่ต้องการตั้ง
$new_password = 'admin123';
$username = 'admin';

echo "<h2>🔐 Reset Admin Password</h2>";
echo "<hr>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        die("❌ Cannot connect to database");
    }
    
    // สร้าง hash ของรหัสผ่านใหม่
    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    echo "Username: <code>{$username}</code><br>";
    echo "New Password: <code>{$new_password}</code><br>";
    echo "Password Hash: <code>" . substr($password_hash, 0, 50) . "...</code><br><br>";
    
    // ตรวจสอบว่ามีคอลัมน์ password_hash หรือ password
    $checkPasswordHash = $db->query("SHOW COLUMNS FROM users LIKE 'password_hash'")->rowCount();
    $checkPassword = $db->query("SHOW COLUMNS FROM users LIKE 'password'")->rowCount();
    
    $passwordColumn = $checkPasswordHash ? 'password_hash' : 'password';
    
    echo "Using column: <strong>{$passwordColumn}</strong><br><br>";
    
    // อัพเดทรหัสผ่าน
    $query = "UPDATE users SET {$passwordColumn} = :password WHERE username = :username";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':password', $password_hash);
    $stmt->bindParam(':username', $username);
    
    if ($stmt->execute()) {
        echo "✅ <strong style='color: green;'>Password reset successfully!</strong><br><br>";
        
        echo "📋 <strong>Login Information:</strong><br>";
        echo "Username: <code>{$username}</code><br>";
        echo "Password: <code>{$new_password}</code><br><br>";
        
        echo "🔗 <a href='../admin/login.php'>Go to Login Page</a>";
    } else {
        echo "❌ Failed to reset password";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>