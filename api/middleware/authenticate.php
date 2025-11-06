<?php
/**
 * JWT Authentication Middleware
 * 
 * ✅ แก้ไข: ตรวจสอบ Token expiry อย่างถูกต้อง
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthMiddleware {
    private static $secret_key = "nfc_event_system_secret_key_2024";
    
    /**
     * ✅ Authenticate JWT Token
     */
    public static function authenticate() {
        // Get headers
        $headers = getallheaders();
        
        // Check Authorization header
        if (!isset($headers['Authorization'])) {
            self::sendUnauthorized('Missing authorization header');
            return false;
        }
        
        // Extract token
        $auth_header = $headers['Authorization'];
        $token = null;
        
        if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
            $token = $matches[1];
        }
        
        if (!$token) {
            self::sendUnauthorized('Invalid authorization format');
            return false;
        }
        
        try {
            // ✅ Decode JWT
            $decoded = JWT::decode($token, new Key(self::$secret_key, 'HS256'));
            
            // ✅ Manual expiry check (for debugging)
            $current_time = time();
            
            if (isset($decoded->exp)) {
                if ($current_time >= $decoded->exp) {
                    error_log("Token expired: current=$current_time, exp={$decoded->exp}");
                    self::sendUnauthorized('Invalid or expired token', true);
                    return false;
                }
            }
            
            // Set user data in globals for access in endpoints
            $GLOBALS['current_user'] = $decoded->data;
            
            return true;
            
        } catch (Firebase\JWT\ExpiredException $e) {
            error_log("JWT ExpiredException: " . $e->getMessage());
            self::sendUnauthorized('Token has expired', true);
            return false;
            
        } catch (Firebase\JWT\SignatureInvalidException $e) {
            error_log("JWT SignatureInvalidException: " . $e->getMessage());
            self::sendUnauthorized('Invalid token signature');
            return false;
            
        } catch (Exception $e) {
            error_log("JWT Exception: " . $e->getMessage());
            self::sendUnauthorized('Invalid token: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send unauthorized response
     */
    private static function sendUnauthorized($message = 'Unauthorized', $token_expired = false) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'token_expired' => $token_expired
        ]);
        exit();
    }
    
    /**
     * Get current user from token
     */
    public static function getCurrentUser() {
        return isset($GLOBALS['current_user']) ? $GLOBALS['current_user'] : null;
    }
    
    /**
     * Get current user ID
     */
    public static function getCurrentUserId() {
        $user = self::getCurrentUser();
        return $user ? $user->user_id : null;
    }
    
    /**
     * Get current user role
     */
    public static function getCurrentUserRole() {
        $user = self::getCurrentUser();
        return $user ? $user->role : null;
    }
    
    /**
     * Get current organization ID
     */
    public static function getCurrentOrganizationId() {
        $user = self::getCurrentUser();
        return $user ? $user->organization_id : null;
    }
    
    /**
     * Check if user has specific role
     */
    public static function hasRole($required_role) {
        $role = self::getCurrentUserRole();
        
        if ($required_role === 'admin') {
            return in_array($role, ['admin', 'super_admin']);
        }
        
        return $role === $required_role;
    }
    
    /**
     * Require specific role
     */
    public static function requireRole($required_role) {
        if (!self::hasRole($required_role)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Insufficient permissions'
            ]);
            exit();
        }
    }
}