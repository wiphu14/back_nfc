<?php
/**
 * Test Token Endpoint
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/jwt_helper.php';

// Get token from header
$token = JWTHelper::getBearerToken();

echo json_encode([
    'token_found' => $token !== null,
    'token' => $token ? substr($token, 0, 50) . '...' : null,
    'headers' => getallheaders(),
    'verification' => $token ? JWTHelper::verifyToken() : null
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);