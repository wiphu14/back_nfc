<?php
/**
 * Test Password Hash
 */

require_once __DIR__ . '/config/database.php';

$username = 'admin';
$password = 'admin123';

echo "<h2>🔍 Password Verification Test</h2>";
echo "<hr>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        die("❌ Cannot connect to database");
    }
    
    echo "✅ Database connected<br><br>";
    
    // Query user
    $query = "SELECT * FROM users WHERE username = :username LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        die("❌ User '$username' not found");
    }
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<h3>User Information:</h3>";
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>Field</th><th>Value</th></tr>";
    
    foreach ($user as $key => $value) {
        if ($key === 'password' || $key === 'password_hash') {
            $displayValue = substr($value ?? '', 0, 50) . '...';
            $length = strlen($value ?? '');
            echo "<tr><td><strong>$key</strong></td><td>$displayValue<br><small>Length: $length</small></td></tr>";
        } else {
            echo "<tr><td><strong>$key</strong></td><td>" . htmlspecialchars($value ?? 'NULL') . "</td></tr>";
        }
    }
    echo "</table><br>";
    
    // Test password_hash
    echo "<h3>Password Hash Test:</h3>";
    
    if (!empty($user['password_hash'])) {
        $storedHash = $user['password_hash'];
        echo "Stored password_hash: <code>" . substr($storedHash, 0, 50) . "...</code><br>";
        
        $info = password_get_info($storedHash);
        echo "Algorithm: {$info['algoName']}<br>";
        
        $result = password_verify($password, $storedHash);
        
        if ($result) {
            echo "<br><strong style='color: green; font-size: 20px;'>✅ PASSWORD CORRECT!</strong><br>";
            echo "Password 'admin123' matches the hash in database.<br>";
        } else {
            echo "<br><strong style='color: red; font-size: 20px;'>❌ PASSWORD WRONG!</strong><br>";
            echo "Password 'admin123' does NOT match the hash.<br><br>";
            
            // Generate correct hash
            $correctHash = password_hash($password, PASSWORD_DEFAULT);
            echo "<strong>💡 Solution:</strong><br>";
            echo "Run this SQL command:<br>";
            echo "<pre style='background: #f0f0f0; padding: 10px;'>";
            echo "UPDATE users\n";
            echo "SET password_hash = '$correctHash',\n";
            echo "    password = '$correctHash'\n";
            echo "WHERE username = 'admin';";
            echo "</pre>";
        }
    } elseif (!empty($user['password'])) {
        $storedHash = $user['password'];
        echo "Using 'password' column: <code>" . substr($storedHash, 0, 50) . "...</code><br>";
        
        $info = password_get_info($storedHash);
        echo "Algorithm: {$info['algoName']}<br>";
        
        $result = password_verify($password, $storedHash);
        
        if ($result) {
            echo "<br><strong style='color: green; font-size: 20px;'>✅ PASSWORD CORRECT!</strong><br>";
        } else {
            echo "<br><strong style='color: red; font-size: 20px;'>❌ PASSWORD WRONG!</strong><br>";
        }
    } else {
        echo "<strong style='color: red;'>❌ No password found in database!</strong>";
    }
    
    // Test with the hash from SQL file
    echo "<br><br><h3>Test with SQL file hash:</h3>";
    $sqlHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    echo "Hash from SQL: <code>" . substr($sqlHash, 0, 50) . "...</code><br>";
    
    $testResult = password_verify($password, $sqlHash);
    echo "Verify result: " . ($testResult ? "✅ MATCH" : "❌ NO MATCH") . "<br>";
    
    if ($testResult) {
        echo "<br><strong style='color: orange;'>⚠️ The hash in SQL file is correct, but database has different hash!</strong><br>";
        echo "You need to update the database with correct hash.<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>