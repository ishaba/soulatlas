<?php
/**
 * Image Processing API Endpoint
 * 
 * Converts images to WebP format with resizing capabilities and caching.
 * 
 * Usage:
 * GET /api/images.php?url=IMAGE_URL&w=WIDTH&h=HEIGHT&mode=MODE
 * POST /api/images.php (with file upload)
 * 
 * Parameters:
 * - url: Image URL to process (for GET requests)
 * - w: Target width (optional)
 * - h: Target height (optional)  
 * - mode: Resize mode (fit|fill|stretch|crop) - default: fit
 * - q: Quality 1-100 (default: 85)
 * - bg: Background color for padding (hex without #) - default: ffffff
 * - pos: Position for cropping/fitting (center|top|bottom|left|right|top-left|top-right|bottom-left|bottom-right)
 */

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/image-config.php';

use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;

// Set error reporting for production
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * Send JSON response
 */
function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Send image response
 */
function sendImageResponse($imageData, $filename = 'image.webp') {
    header('Content-Type: image/webp');
    header('Content-Length: ' . strlen($imageData));
    header('Content-Disposition: inline; filename="' . $filename . '"');
    header('Cache-Control: public, max-age=' . IMAGE_CONFIG['cache_duration']);
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + IMAGE_CONFIG['cache_duration']) . ' GMT');
    echo $imageData;
    exit;
}

/**
 * Check rate limiting
 */
function checkRateLimit() {
    if (!IMAGE_CONFIG['rate_limit']) return true;
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $rateLimitFile = getRateLimitDir() . '/' . md5($ip) . '.json';
    
    $now = time();
    $windowStart = $now - IMAGE_CONFIG['rate_limit_window'];
    
    // Load existing requests
    $requests = [];
    if (file_exists($rateLimitFile)) {
        $data = json_decode(file_get_contents($rateLimitFile), true);
        if ($data) {
            $requests = array_filter($data, function($timestamp) use ($windowStart) {
                return $timestamp > $windowStart;
            });
        }
    }
    
    // Check if limit exceeded
    if (count($requests) >= IMAGE_CONFIG['rate_limit']) {
        logImageActivity("Rate limit exceeded for IP: $ip", 'WARNING');
        return false;
    }
    
    // Add current request
    $requests[] = $now;
    file_put_contents($rateLimitFile, json_encode($requests), LOCK_EX);
    
    return true;
}

/**
 * Generate cache key for image
 */
function generateCacheKey($source, $params) {
    $keyData = [
        'source' => is_string($source) ? $source : 'upload_' . md5($source),
        'params' => $params
    ];
    return md5(json_encode($keyData)) . '.webp';
}

/**
 * Get cached image
 */
function getCachedImage($cacheKey) {
    if (!IMAGE_CONFIG['cache_enabled']) return null;
    
    $cachePath = getImageCacheDir() . '/' . $cacheKey;
    
    if (file_exists($cachePath)) {
        $cacheTime = filemtime($cachePath);
        if (time() - $cacheTime < IMAGE_CONFIG['cache_duration']) {
            logImageActivity("Cache hit: $cacheKey");
            return file_get_contents($cachePath);
        } else {
            // Cache expired, delete it
            unlink($cachePath);
        }
    }
    
    return null;
}

/**
 * Save image to cache
 */
function saveCachedImage($cacheKey, $imageData) {
    if (!IMAGE_CONFIG['cache_enabled']) return;
    
    $cachePath = getImageCacheDir() . '/' . $cacheKey;
    file_put_contents($cachePath, $imageData, LOCK_EX);
    logImageActivity("Cached image: $cacheKey");
}

/**
 * Validate and process local image path
 */
function processLocalImage($path) {
    // Remove leading slash and normalize path
    $path = ltrim($path, '/');
    
    // Security: prevent directory traversal
    if (strpos($path, '..') !== false || strpos($path, '\\') !== false) {
        throw new Exception(IMAGE_ERRORS['invalid_path']);
    }
    
    // Only allow images from specific directories
    $allowedDirs = ['images/', 'assets/', 'uploads/'];
    $isAllowed = false;
    foreach ($allowedDirs as $dir) {
        if (strpos($path, $dir) === 0) {
            $isAllowed = true;
            break;
        }
    }
    
    if (!$isAllowed) {
        throw new Exception(IMAGE_ERRORS['path_not_allowed']);
    }
    
    // Build full path (assuming images are in document root)
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__);
    $fullPath = rtrim($documentRoot, '/') . '/' . $path;
    
    // Check if file exists and is readable
    if (!file_exists($fullPath) || !is_readable($fullPath)) {
        throw new Exception(IMAGE_ERRORS['file_not_found']);
    }
    
    // Check file size
    $fileSize = filesize($fullPath);
    if ($fileSize > IMAGE_CONFIG['max_file_size']) {
        throw new Exception(IMAGE_ERRORS['file_too_large']);
    }
    
    // Verify it's actually an image file
    $imageInfo = @getimagesize($fullPath);
    if ($imageInfo === false) {
        throw new Exception(IMAGE_ERRORS['invalid_format']);
    }
    
    logImageActivity("Processing local image: $path ($fileSize bytes)");
    
    return file_get_contents($fullPath);
}

/**
 * Validate URL to ensure it's local only
 */
function validateLocalUrl($url) {
    // Remove protocol-relative URLs
    if (strpos($url, '//') === 0) {
        throw new Exception(IMAGE_ERRORS['external_url_not_allowed']);
    }
    
    // Block external URLs (http, https, ftp, etc.)
    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
        throw new Exception(IMAGE_ERRORS['external_url_not_allowed']);
    }
    
    // Block www. domains
    if (strpos(strtolower($url), 'www.') !== false) {
        throw new Exception(IMAGE_ERRORS['external_url_not_allowed']);
    }
    
    // Must be a relative path starting with /
    if (!preg_match('/^\/[a-zA-Z0-9\/_.-]+\.(jpg|jpeg|png|gif|webp|bmp|tiff)$/i', $url)) {
        throw new Exception(IMAGE_ERRORS['invalid_local_path']);
    }
    
    return true;
}

/**
 * Validate and sanitize parameters
 */
function validateParams($params) {
    $validated = [];
    
    // Width
    if (isset($params['w'])) {
        $width = (int)$params['w'];
        if ($width > 0 && $width <= IMAGE_CONFIG['max_width']) {
            $validated['width'] = $width;
        }
    }
    
    // Height
    if (isset($params['h'])) {
        $height = (int)$params['h'];
        if ($height > 0 && $height <= IMAGE_CONFIG['max_height']) {
            $validated['height'] = $height;
        }
    }
    
    // Quality
    $validated['quality'] = IMAGE_CONFIG['webp_quality'];
    if (isset($params['q'])) {
        $quality = (int)$params['q'];
        if ($quality >= 1 && $quality <= 100) {
            $validated['quality'] = $quality;
        }
    }
    
    // Resize mode
    $validated['mode'] = IMAGE_CONFIG['default_resize_mode'];
    if (isset($params['mode']) && in_array($params['mode'], ['fit', 'fill', 'stretch', 'crop'])) {
        $validated['mode'] = $params['mode'];
    }
    
    // Background color
    $validated['background'] = IMAGE_CONFIG['default_background'];
    if (isset($params['bg'])) {
        if ($params['bg'] === 'transparent') {
            $validated['background'] = 'transparent';
        } elseif (preg_match('/^[0-9a-fA-F]{6}$/', $params['bg'])) {
            $validated['background'] = $params['bg'];
        }
    }
    
    // Position
    $validated['position'] = IMAGE_CONFIG['default_position'];
    $validPositions = ['center', 'top', 'bottom', 'left', 'right', 'top-left', 'top-right', 'bottom-left', 'bottom-right'];
    if (isset($params['pos']) && in_array($params['pos'], $validPositions)) {
        $validated['position'] = $params['pos'];
    }
    
    return $validated;
}

/**
 * Process image with Intervention Image
 */
function processImage($imageData, $params) {
    // Create image manager with appropriate driver
    $driver = IMAGE_DRIVER === 'imagick' ? new ImagickDriver() : new GdDriver();
    $manager = new ImageManager($driver);
    
    try {
        // Read image
        $image = $manager->read($imageData);
        
        // Get original dimensions
        $originalWidth = $image->width();
        $originalHeight = $image->height();
        
        logImageActivity("Processing image: {$originalWidth}x{$originalHeight} -> mode: {$params['mode']}");
        
        // Apply transformations based on parameters
        if (isset($params['width']) || isset($params['height'])) {
            $targetWidth = $params['width'] ?? null;
            $targetHeight = $params['height'] ?? null;
            
            switch ($params['mode']) {
                case 'stretch':
                    // Stretch to exact dimensions (may distort aspect ratio)
                    if ($targetWidth && $targetHeight) {
                        $image->resize($targetWidth, $targetHeight);
                    } elseif ($targetWidth) {
                        $image->resize(width: $targetWidth);
                    } elseif ($targetHeight) {
                        $image->resize(height: $targetHeight);
                    }
                    break;
                    
                case 'fit':
                    // Fit within dimensions maintaining aspect ratio
                    if ($targetWidth && $targetHeight) {
                        $image->scale($targetWidth, $targetHeight);
                    } elseif ($targetWidth) {
                        $image->scale(width: $targetWidth);
                    } elseif ($targetHeight) {
                        $image->scale(height: $targetHeight);
                    }
                    break;
                    
                case 'fill':
                    // Fill dimensions with padding
                    if ($targetWidth && $targetHeight) {
                        $bgColor = $params['background'] === 'transparent' ? null : $params['background'];
                        $image->pad($targetWidth, $targetHeight, $bgColor, $params['position']);
                    }
                    break;
                    
                case 'crop':
                    // Crop to exact dimensions
                    if ($targetWidth && $targetHeight) {
                        $image->cover($targetWidth, $targetHeight, $params['position']);
                    }
                    break;
            }
        }
        
        // Add watermark if enabled
        if (IMAGE_CONFIG['watermark']['enabled'] && file_exists(IMAGE_CONFIG['watermark']['path'])) {
            $watermark = $manager->read(IMAGE_CONFIG['watermark']['path']);
            $image->place($watermark, IMAGE_CONFIG['watermark']['position'], IMAGE_CONFIG['watermark']['margin'], IMAGE_CONFIG['watermark']['margin']);
        }
        
        // Encode to WebP
        $encoded = $image->toWebp($params['quality']);
        
        logImageActivity("Image processed successfully: " . strlen($encoded->toString()) . " bytes");
        
        return $encoded->toString();
        
    } catch (Exception $e) {
        logImageActivity("Image processing failed: " . $e->getMessage(), 'ERROR');
        throw new Exception(IMAGE_ERRORS['processing_failed'] . ': ' . $e->getMessage());
    }
}

// Main execution
try {
    // Check rate limiting
    if (!checkRateLimit()) {
        sendResponse(['error' => IMAGE_ERRORS['rate_limit_exceeded']], 429);
    }
    
    $imageData = null;
    $source = null;
    
    // Handle different request methods
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // URL-based processing
        if (!isset($_GET['url']) || empty($_GET['url'])) {
            sendResponse(['error' => IMAGE_ERRORS['no_image_provided']], 400);
        }
        
        $source = $_GET['url'];
        
        // Validate that it's a local URL only
        validateLocalUrl($source);
        
        // Process local image
        $imageData = processLocalImage($source);
        $params = validateParams($_GET);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // File upload processing
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            sendResponse(['error' => IMAGE_ERRORS['no_image_provided']], 400);
        }
        
        $uploadedFile = $_FILES['image'];
        
        // Check file size
        if ($uploadedFile['size'] > IMAGE_CONFIG['max_file_size']) {
            sendResponse(['error' => IMAGE_ERRORS['file_too_large']], 400);
        }
        
        // Check file type
        $fileExtension = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExtension, IMAGE_CONFIG['supported_formats'])) {
            sendResponse(['error' => IMAGE_ERRORS['invalid_format']], 400);
        }
        
        $source = $uploadedFile['tmp_name'];
        $imageData = file_get_contents($uploadedFile['tmp_name']);
        $params = validateParams($_POST);
        
    } else {
        sendResponse(['error' => 'Method not allowed'], 405);
    }
    
    // Generate cache key
    $cacheKey = generateCacheKey($source, $params);
    
    // Check cache first
    $cachedImage = getCachedImage($cacheKey);
    if ($cachedImage !== null) {
        sendImageResponse($cachedImage, $cacheKey);
    }
    
    // Process image
    $processedImage = processImage($imageData, $params);
    
    // Save to cache
    saveCachedImage($cacheKey, $processedImage);
    
    // Send response
    sendImageResponse($processedImage, $cacheKey);
    
} catch (Exception $e) {
    logImageActivity("API Error: " . $e->getMessage(), 'ERROR');
    sendResponse(['error' => $e->getMessage()], 400);
}
?>

