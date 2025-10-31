<?php
/**
 * JWT Helper Class
 * 
 * จัดการ JSON Web Token สำหรับ authentication
 * - สร้าง token
 * - ตรวจสอบ token
 * - Encode/Decode Base64 URL
 */
class JWTHelper {
    
    /**
     * Generate JWT token
     * 
     * @param array $data - ข้อมูลที่ต้องการเก็บใน token
     * @param int $expiration - เวลาหมดอายุเป็นวินาที (default 24 ชั่วโมง)
     * @return string - JWT token
     */
    public static function generateToken($data, $expiration = 86400) {
        // Get secret key from config
        $secret = defined('JWT_SECRET_KEY') 
            ? JWT_SECRET_KEY 
            : 'your-secret-key-change-in-production';
        
        // Create header
        $header = json_encode([
            'typ' => 'JWT',
            'alg' => 'HS256'
        ]);
        
        // Create payload
        $payload = json_encode([
            'data' => $data,
            'iat' => time(),
            'exp' => time() + $expiration
        ]);

        // Encode header and payload
        $base64UrlHeader = self::base64UrlEncode($header);
        $base64UrlPayload = self::base64UrlEncode($payload);

        // Create signature
        $signature = hash_hmac(
            'sha256',
            $base64UrlHeader . '.' . $base64UrlPayload,
            $secret,
            true
        );
        
        $base64UrlSignature = self::base64UrlEncode($signature);

        // Return complete token
        return $base64UrlHeader . '.' . $base64UrlPayload . '.' . $base64UrlSignature;
    }

    /**
     * Verify and decode JWT token
     * 
     * @param string $token - JWT token ที่ต้องการตรวจสอบ
     * @return array|null - ข้อมูลที่ decode ได้ หรือ null ถ้าไม่ถูกต้อง
     */
    public static function verifyToken($token) {
        // Get secret key from config
        $secret = defined('JWT_SECRET_KEY') 
            ? JWT_SECRET_KEY 
            : 'your-secret-key-change-in-production';

        // Split token into parts
        $tokenParts = explode('.', $token);
        
        if (count($tokenParts) !== 3) {
            return null;
        }

        list($header, $payload, $signatureProvided) = $tokenParts;

        // Verify signature
        $signature = hash_hmac(
            'sha256',
            $header . '.' . $payload,
            $secret,
            true
        );
        
        $base64UrlSignature = self::base64UrlEncode($signature);

        // Check if signature matches
        if ($base64UrlSignature !== $signatureProvided) {
            return null;
        }

        // Decode payload
        $decodedPayload = json_decode(self::base64UrlDecode($payload), true);

        // Check if token is expired
        if (!isset($decodedPayload['exp']) || $decodedPayload['exp'] < time()) {
            return null;
        }

        // Return decoded data
        return isset($decodedPayload['data']) ? $decodedPayload['data'] : null;
    }

    /**
     * Base64 URL encode
     * 
     * @param string $data - ข้อมูลที่ต้องการ encode
     * @return string - ข้อมูลที่ encode แล้ว
     */
    private static function base64UrlEncode($data) {
        $base64 = base64_encode($data);
        $base64Url = strtr($base64, '+/', '-_');
        return rtrim($base64Url, '=');
    }

    /**
     * Base64 URL decode
     * 
     * @param string $data - ข้อมูลที่ต้องการ decode
     * @return string - ข้อมูลที่ decode แล้ว
     */
    private static function base64UrlDecode($data) {
        $base64 = strtr($data, '-_', '+/');
        return base64_decode($base64);
    }

    /**
     * Get token expiration time
     * 
     * @param string $token - JWT token
     * @return int|null - Unix timestamp หรือ null ถ้า token ไม่ถูกต้อง
     */
    public static function getTokenExpiration($token) {
        $tokenParts = explode('.', $token);
        
        if (count($tokenParts) !== 3) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($tokenParts[1]), true);
        
        return isset($payload['exp']) ? $payload['exp'] : null;
    }

    /**
     * Check if token is expired
     * 
     * @param string $token - JWT token
     * @return bool - true ถ้าหมดอายุ, false ถ้ายังใช้ได้
     */
    public static function isTokenExpired($token) {
        $exp = self::getTokenExpiration($token);
        
        if ($exp === null) {
            return true;
        }
        
        return $exp < time();
    }

    /**
     * Get token data without verification
     * 
     * @param string $token - JWT token
     * @return array|null - ข้อมูลจาก token หรือ null
     */
    public static function getTokenData($token) {
        $tokenParts = explode('.', $token);
        
        if (count($tokenParts) !== 3) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($tokenParts[1]), true);
        
        return isset($payload['data']) ? $payload['data'] : null;
    }

    /**
     * Refresh token (generate new token with same data)
     * 
     * @param string $token - JWT token เดิม
     * @param int $expiration - เวลาหมดอายุใหม่
     * @return string|null - Token ใหม่ หรือ null ถ้า token เดิมไม่ถูกต้อง
     */
    public static function refreshToken($token, $expiration = 86400) {
        $data = self::verifyToken($token);
        
        if ($data === null) {
            return null;
        }
        
        return self::generateToken($data, $expiration);
    }
}
?>