<?php
/**
 * Helper Functions
 */

/**
 * Format date to Thai format
 */
if (!function_exists('formatThaiDate')) {
    function formatThaiDate($date, $showTime = true) {
        if (empty($date) || $date == '0000-00-00 00:00:00') {
            return '-';
        }

        $thaiMonths = [
            '01' => 'มกราคม',
            '02' => 'กุมภาพันธ์',
            '03' => 'มีนาคม',
            '04' => 'เมษายน',
            '05' => 'พฤษภาคม',
            '06' => 'มิถุนายน',
            '07' => 'กรกฎาคม',
            '08' => 'สิงหาคม',
            '09' => 'กันยายน',
            '10' => 'ตุลาคม',
            '11' => 'พฤศจิกายน',
            '12' => 'ธันวาคม'
        ];

        $timestamp = strtotime($date);
        $day = date('j', $timestamp);
        $month = $thaiMonths[date('m', $timestamp)];
        $year = date('Y', $timestamp) + 543;
        
        $formattedDate = "$day $month $year";
        
        if ($showTime) {
            $time = date('H:i', $timestamp);
            $formattedDate .= " เวลา $time น.";
        }
        
        return $formattedDate;
    }
}

/**
 * Format number with commas
 */
if (!function_exists('formatNumber')) {
    function formatNumber($number) {
        return number_format($number, 0);
    }
}

/**
 * Get status badge HTML
 */
if (!function_exists('getStatusBadge')) {
    function getStatusBadge($status) {
        $badges = [
            'active' => '<span class="badge bg-success">ใช้งาน</span>',
            'inactive' => '<span class="badge bg-secondary">ไม่ใช้งาน</span>',
            'pending' => '<span class="badge bg-warning">รอดำเนินการ</span>',
            'completed' => '<span class="badge bg-primary">เสร็จสิ้น</span>',
            'cancelled' => '<span class="badge bg-danger">ยกเลิก</span>',
        ];
        
        return $badges[$status] ?? '<span class="badge bg-secondary">' . $status . '</span>';
    }
}

/**
 * Sanitize input
 */
if (!function_exists('sanitize')) {
    function sanitize($data) {
        if (is_array($data)) {
            return array_map('sanitize', $data);
        }
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Check if user is logged in
 */
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

/**
 * Check if admin is logged in
 */
if (!function_exists('isAdminLoggedIn')) {
    function isAdminLoggedIn() {
        return isset($_SESSION['admin_user_id']) && !empty($_SESSION['admin_user_id']);
    }
}

/**
 * Check if user has role
 */
if (!function_exists('hasRole')) {
    function hasRole($role) {
        return isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }
}

/**
 * Redirect to URL
 */
if (!function_exists('redirect')) {
    function redirect($url) {
        header("Location: $url");
        exit();
    }
}

/**
 * Flash message
 */
if (!function_exists('setFlash')) {
    function setFlash($type, $message) {
        $_SESSION['flash_type'] = $type;
        $_SESSION['flash_message'] = $message;
    }
}

/**
 * Get and clear flash message
 */
if (!function_exists('getFlash')) {
    function getFlash() {
        if (isset($_SESSION['flash_message'])) {
            $flash = [
                'type' => $_SESSION['flash_type'],
                'message' => $_SESSION['flash_message']
            ];
            unset($_SESSION['flash_type']);
            unset($_SESSION['flash_message']);
            return $flash;
        }
        return null;
    }
}

/**
 * Generate random string
 */
if (!function_exists('generateRandomString')) {
    function generateRandomString($length = 10) {
        return bin2hex(random_bytes($length / 2));
    }
}

/**
 * Get user role display name
 */
if (!function_exists('getRoleDisplayName')) {
    function getRoleDisplayName($role) {
        $roles = [
            'super_admin' => 'ผู้ดูแลระบบสูงสุด',
            'admin' => 'ผู้ดูแลระบบ',
            'user' => 'ผู้ใช้งาน',
            'staff' => 'เจ้าหน้าที่'
        ];
        
        return $roles[$role] ?? $role;
    }
}

/**
 * Log activity (Admin)
 * 
 * @param PDO $db Database connection
 * @param int $userId User ID
 * @param string $action Action type
 * @param string|null $tableName Table name
 * @param int|null $recordId Record ID
 * @param string|null $details Additional details
 * @return bool Success status
 */


if (!function_exists('logActivity')) {
    function logActivity($db, $userId, $action, $tableName = null, $recordId = null, $details = null) {
        try {
            // Check if audit_logs table exists
            $checkTable = $db->query("SHOW TABLES LIKE 'audit_logs'");
            if ($checkTable->rowCount() === 0) {
                // Table doesn't exist, skip logging
                return false;
            }

            // [!code --] $query = "INSERT INTO activity_logs
            // [!code --]           (user_id, action, table_name, record_id, details, ip_address, user_agent, created_at) 
            // [!code --]           VALUES 
            // [!code --]           (:user_id, :action, :table_name, :record_id, :details, :ip_address, :user_agent, NOW())";
            
            // [!code ++] แก้ไข: INSERT ลงตาราง audit_logs และใช้ชื่อคอลัมน์ที่ถูกต้อง (action_type, new_value)
            $query = "INSERT INTO audit_logs 
                      (user_id, action_type, table_name, record_id, new_value, ip_address, user_agent, created_at) 
                      VALUES 
                      (:user_id, :action_type, :table_name, :record_id, :new_value, :ip_address, :user_agent, NOW())";
            
            $stmt = $db->prepare($query);
            
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            // [!code --] $stmt->bindParam(':action', $action, PDO::PARAM_STR);
            // [!code ++] $stmt->bindParam(':action_type', $action, PDO::PARAM_STR);
            $stmt->bindParam(':action_type', $action, PDO::PARAM_STR);
            $stmt->bindParam(':table_name', $tableName, PDO::PARAM_STR);
            $stmt->bindParam(':record_id', $recordId, PDO::PARAM_INT);
            // [!code --] $stmt->bindParam(':details', $details, PDO::PARAM_STR);
            // [!code ++] $stmt->bindParam(':new_value', $details, PDO::PARAM_STR);
            $stmt->bindParam(':new_value', $details, PDO::PARAM_STR);
            $stmt->bindParam(':ip_address', $ipAddress, PDO::PARAM_STR);
            $stmt->bindParam(':user_agent', $userAgent, PDO::PARAM_STR);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            // Silent fail - don't break the application if logging fails
            error_log('Log Activity Error: ' . $e->getMessage());
            return false;
        }
    }
}

// ... (ฟังก์ชันอื่นๆ เหมือนเดิม) ...


/**
 * Get client IP address
 */
if (!function_exists('getClientIP')) {
    function getClientIP() {
        $ipaddress = '';
        if (isset($_SERVER['HTTP_CLIENT_IP']))
            $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
        else if(isset($_SERVER['HTTP_X_FORWARDED_FOR']))
            $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        else if(isset($_SERVER['HTTP_X_FORWARDED']))
            $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
        else if(isset($_SERVER['HTTP_FORWARDED_FOR']))
            $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
        else if(isset($_SERVER['HTTP_FORWARDED']))
            $ipaddress = $_SERVER['HTTP_FORWARDED'];
        else if(isset($_SERVER['REMOTE_ADDR']))
            $ipaddress = $_SERVER['REMOTE_ADDR'];
        else
            $ipaddress = 'UNKNOWN';
        return $ipaddress;
    }
}

/**
 * Check if table exists
 */
if (!function_exists('tableExists')) {
    function tableExists($db, $tableName) {
        try {
            $stmt = $db->query("SHOW TABLES LIKE '$tableName'");
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>