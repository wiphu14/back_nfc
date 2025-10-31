<?php
/**
 * Generate Password Hash
 */

// รหัสผ่านที่ต้องการ hash
$password = 'admin123';

// สร้าง hash
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password: " . $password . "\n";
echo "Hash: " . $hash . "\n";
echo "\nSQL Command:\n";
echo "UPDATE users SET password_hash = '$hash' WHERE username = 'admin';\n";
?>