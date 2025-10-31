<?php
/**
 * Upload Image API
 * POST /api/events/upload_image.php
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../includes/functions.php';
require_once '../../config/cors.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method not allowed', null, 405);
}

// Get token
$token = getBearerToken();

if (!$token) {
    sendResponse(false, 'ไม่พบ Token', null, 401);
}

// Verify token
$payload = verifyJWT($token);

if (!$payload) {
    sendResponse(false, 'Token ไม่ถูกต้อง', null, 401);
}

// Check if image file is uploaded
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    sendResponse(false, 'ไม่พบไฟล์รูปภาพหรืออัพโหลดไม่สำเร็จ', null, 400);
}

$file = $_FILES['image'];

// Validate file type
$allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    sendResponse(false, 'ประเภทไฟล์ไม่ถูกต้อง (อนุญาตเฉพาะ JPG, JPEG, PNG)', null, 400);
}

// Validate file size (5MB)
if ($file['size'] > MAX_FILE_SIZE) {
    sendResponse(false, 'ขนาดไฟล์ใหญ่เกินไป (สูงสุด 5MB)', null, 400);
}

try {
    // Create directory structure
    $userId = $payload['user_id'];
    $date = date('Y-m-d');
    $uploadDir = UPLOAD_PATH . 'events/' . $date . '/';
    $thumbnailDir = UPLOAD_PATH . 'thumbnails/' . $date . '/';
    
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    if (!file_exists($thumbnailDir)) {
        mkdir($thumbnailDir, 0755, true);
    }
    
    // Generate unique filename
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'img_' . $userId . '_' . time() . '_' . uniqid() . '.' . $extension;
    
    $fullPath = $uploadDir . $filename;
    $thumbnailPath = $thumbnailDir . 'thumb_' . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
        sendResponse(false, 'ไม่สามารถบันทึกไฟล์ได้', null, 500);
    }
    
    // Create thumbnail
    createThumbnail($fullPath, $thumbnailPath, THUMBNAIL_WIDTH, THUMBNAIL_HEIGHT);
    
    // Get relative paths for database
    $relativePath = 'events/' . $date . '/' . $filename;
    $relativeThumbnailPath = 'thumbnails/' . $date . '/' . 'thumb_' . $filename;
    
    // Get image dimensions
    list($width, $height) = getimagesize($fullPath);
    $fileSize = filesize($fullPath);
    
    $responseData = [
        'image_path' => $relativePath,
        'image_thumbnail' => $relativeThumbnailPath,
        'image_url' => UPLOAD_URL . $relativePath,
        'thumbnail_url' => UPLOAD_URL . $relativeThumbnailPath,
        'file_size' => $fileSize,
        'width' => $width,
        'height' => $height,
        'mime_type' => $mimeType
    ];
    
    // Log activity
    $database = new Database();
    $db = $database->getConnection();
    logActivity($db, $userId, 'UPLOAD_IMAGE', null, null, null, $filename);
    
    sendResponse(true, 'อัพโหลดรูปภาพสำเร็จ', $responseData, 200);
    
} catch (Exception $e) {
    sendResponse(false, 'เกิดข้อผิดพลาด: ' . $e->getMessage(), null, 500);
}

/**
 * Create thumbnail image
 */
function createThumbnail($sourcePath, $destPath, $thumbWidth, $thumbHeight) {
    // Get image info
    list($width, $height, $type) = getimagesize($sourcePath);
    
    // Create image resource based on type
    switch ($type) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($sourcePath);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($sourcePath);
            break;
        default:
            return false;
    }
    
    // Calculate thumbnail dimensions maintaining aspect ratio
    $ratio = min($thumbWidth / $width, $thumbHeight / $height);
    $newWidth = (int)($width * $ratio);
    $newHeight = (int)($height * $ratio);
    
    // Create thumbnail
    $thumb = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preserve transparency for PNG
    if ($type == IMAGETYPE_PNG) {
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
        imagefilledrectangle($thumb, 0, 0, $newWidth, $newHeight, $transparent);
    }
    
    // Resize
    imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    
    // Save thumbnail
    switch ($type) {
        case IMAGETYPE_JPEG:
            imagejpeg($thumb, $destPath, IMAGE_QUALITY);
            break;
        case IMAGETYPE_PNG:
            imagepng($thumb, $destPath, 9);
            break;
    }
    
    // Free memory
    imagedestroy($source);
    imagedestroy($thumb);
    
    return true;
}
?>