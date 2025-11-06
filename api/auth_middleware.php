<?php
/**
 * Authentication Middleware
 * ใช้ตรวจสอบ JWT Token ในทุก protected endpoints
 */

// Load JWTHelper if not already loaded
if (!class_exists('JWTHelper')) {
    require_once __DIR__ . '/jwt_helper.php';
}

class AuthMiddleware {
    
    /**
     * Authenticate request และคืนค่า user data
     */
    public static function authenticate() {
        try {
            // Get Authorization header
            $headers = self::getHeaders();
            
            if (!isset($headers['authorization'])) {
                self::unauthorized('Missing authorization header');
            }
            
            $auth_header = $headers['authorization'];
            
            // Extract token from "Bearer TOKEN"
            if (!preg_match('/Bearer\s+(.+)/i', $auth_header, $matches)) {
                self::unauthorized('Invalid authorization format');
            }
            
            $token = trim($matches[1]);
            
            if (empty($token)) {
                self::unauthorized('Empty token');
            }
            
            // Verify token
            $payload = JWTHelper::verify($token);
            
            // Return user data
            if (!isset($payload['data'])) {
                self::unauthorized('Invalid token structure');
            }
            
            return $payload['data'];
            
        } catch (Exception $e) {
            error_log("Authentication error: " . $e->getMessage());
            self::unauthorized($e->getMessage());
        }
    }
    
    /**
     * Get all headers (case-insensitive)
     */
    private static function getHeaders() {
        $headers = [];
        
        foreach ($_SERVER as $key => $value) {
            if (substr($key, 0, 5) === 'HTTP_') {
                $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))));
                $headers[strtolower($header)] = $value;
            }
        }
        
        // Try getallheaders if available
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $key => $value) {
                $headers[strtolower($key)] = $value;
            }
        }
        
        return $headers;
    }
    
    /**
     * Send unauthorized response
     */
    private static function unauthorized($message = 'Unauthorized') {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => false,
            'message' => 'Token ไม่ถูกต้องหรือหมดอายุ',
            'debug' => $message
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    /**
     * Check if user has specific role
     */
    public static function requireRole($user, $required_role) {
        if ($user['role'] !== $required_role) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'message' => 'คุณไม่มีสิทธิ์เข้าถึงข้อมูลนี้'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
    }
}
?>