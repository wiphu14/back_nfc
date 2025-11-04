<?php
/**
 * JWT Helper Class
 * 
 * Class สำหรับจัดการ JWT Token
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTHelper {
    // JWT Secret Key
    private static $secret_key = 'your-secret-key-change-this-in-production-2024';
    private static $algorithm = 'HS256';
    private static $expiration_time = 86400; // 24 hours

    /**
     * Generate JWT Token
     * 
     * @param array $data Data to encode in token
     * @return string JWT token
     */
    public static function generateToken($data) {
        $issuedAt = time();
        $expirationTime = $issuedAt + self::$expiration_time;
        
        $payload = [
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'data' => $data
        ];
        
        return JWT::encode($payload, self::$secret_key, self::$algorithm);
    }

    /**
     * Validate and Decode JWT Token
     * 
     * @param string $token JWT token
     * @return object|null Decoded data or null if invalid
     */
    public static function validateToken($token) {
        try {
            $decoded = JWT::decode($token, new Key(self::$secret_key, self::$algorithm));
            return $decoded;
        } catch (Exception $e) {
            error_log('JWT Validation Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get Bearer Token from Authorization Header
     * 
     * @return string|null JWT token or null if not found
     */
    public static function getBearerToken() {
        $headers = null;
        
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
        } else {
            // Fallback for nginx
            $headers = [];
            foreach ($_SERVER as $name => $value) {
                if (substr($name, 0, 5) == 'HTTP_') {
                    $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
                }
            }
        }
        
        // Check Authorization header
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
            
            // Check "Bearer <token>" format
            if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                return $matches[1];
            }
        }
        
        return null;
    }

    /**
     * Verify JWT Token and Return User Data
     * 
     * @return array User data if success, error array if failed
     */
    public static function verifyToken() {
        $token = self::getBearerToken();
        
        if (!$token) {
            return [
                'success' => false,
                'message' => 'ไม่พบ Token',
                'code' => 401
            ];
        }
        
        $decoded = self::validateToken($token);
        
        if (!$decoded) {
            return [
                'success' => false,
                'message' => 'Token ไม่ถูกต้องหรือหมดอายุ',
                'code' => 401
            ];
        }
        
        // Check if token is expired
        if (isset($decoded->exp) && $decoded->exp < time()) {
            return [
                'success' => false,
                'message' => 'Token หมดอายุ',
                'code' => 401
            ];
        }
        
        return [
            'success' => true,
            'data' => $decoded->data
        ];
    }

    /**
     * Require Authentication Middleware
     * Exit with error if token is invalid
     * 
     * @return object User data
     */
    public static function requireAuth() {
        $verification = self::verifyToken();
        
        if (!$verification['success']) {
            http_response_code($verification['code']);
            echo json_encode([
                'success' => false,
                'message' => $verification['message']
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        return $verification['data'];
    }

    /**
     * Check if user has specific role
     * 
     * @param object $user User data
     * @param array $allowedRoles Allowed roles
     * @return bool
     */
    public static function hasRole($user, $allowedRoles) {
        if (!isset($user->role)) {
            return false;
        }
        
        return in_array($user->role, $allowedRoles);
    }

    /**
     * Require specific role
     * Exit with error if user doesn't have permission
     * 
     * @param array $allowedRoles Allowed roles
     * @return object User data
     */
    public static function requireRole($allowedRoles) {
        $user = self::requireAuth();
        
        if (!self::hasRole($user, $allowedRoles)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'คุณไม่มีสิทธิ์เข้าถึงข้อมูลนี้'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        return $user;
    }
}