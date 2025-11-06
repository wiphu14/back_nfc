<?php
/**
 * JWT Helper Functions
 * ใช้สำหรับ encode และ decode JWT tokens
 */

class JWTHelper {
    private static $secret_key = "nfc_event_system_secret_key_2024";
    
    /**
     * Encode payload เป็น JWT token
     */
    public static function encode($payload) {
        $header = [
            'typ' => 'JWT',
            'alg' => 'HS256'
        ];
        
        $header_encoded = self::base64url_encode(json_encode($header));
        $payload_encoded = self::base64url_encode(json_encode($payload));
        
        $signature = hash_hmac('sha256', "$header_encoded.$payload_encoded", self::$secret_key, true);
        $signature_encoded = self::base64url_encode($signature);
        
        return "$header_encoded.$payload_encoded.$signature_encoded";
    }
    
    /**
     * Decode JWT token และ verify
     */
    public static function decode($jwt) {
        $parts = explode('.', $jwt);
        
        if (count($parts) !== 3) {
            throw new Exception('Invalid JWT format');
        }
        
        list($header_encoded, $payload_encoded, $signature_encoded) = $parts;
        
        // Verify signature
        $expected_signature = hash_hmac('sha256', "$header_encoded.$payload_encoded", self::$secret_key, true);
        $signature = self::base64url_decode($signature_encoded);
        
        // ✅ ตรวจสอบว่า signature ไม่เป็น false
        if ($signature === false || !is_string($signature)) {
            throw new Exception('Invalid signature encoding');
        }
        
        if ($signature !== $expected_signature) {
            throw new Exception('Invalid token signature');
        }
        
        // Decode payload
        $payload_json = self::base64url_decode($payload_encoded);
        $payload = json_decode($payload_json, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid token payload');
        }
        
        return $payload;
    }
    
    /**
     * Verify token และเช็ค expiry
     */
    public static function verify($jwt) {
        try {
            $payload = self::decode($jwt);
            
            // Check expiration
            if (!isset($payload['exp'])) {
                throw new Exception('Token missing expiration');
            }
            
            $current_time = time();
            
            if ($current_time >= $payload['exp']) {
                throw new Exception('Token expired');
            }
            
            // Check issued at
            if (isset($payload['iat']) && $payload['iat'] > $current_time) {
                throw new Exception('Token used before issued');
            }
            
            return $payload;
            
        } catch (Exception $e) {
            throw new Exception('Token verification failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Base64 URL encode
     */
    private static function base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    /**
     * Base64 URL decode
     */
    private static function base64url_decode($data) {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $padlen = 4 - $remainder;
            $data .= str_repeat('=', $padlen);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
?>