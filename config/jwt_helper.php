<?php
/**
 * JWT Helper Functions (Wrapper)
 * 
 * เรียกใช้ JWTHelper class จาก utils
 */

require_once __DIR__ . '/../utils/jwt_helper.php';

// Wrapper functions for backward compatibility
function generateJWT($data) {
    return JWTHelper::generateToken($data);
}

function validateJWT($token) {
    return JWTHelper::validateToken($token);
}

function getBearerToken() {
    return JWTHelper::getBearerToken();
}

function verifyJWTToken() {
    return JWTHelper::verifyToken();
}

function requireAuth() {
    return JWTHelper::requireAuth();
}

function hasRole($user, $allowedRoles) {
    return JWTHelper::hasRole($user, $allowedRoles);
}

function requireRole($allowedRoles) {
    return JWTHelper::requireRole($allowedRoles);
}