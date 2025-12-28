<?php
/**
 * Image Processing API Configuration
 * 
 * Configuration for the image processing API with WebP conversion,
 * resizing capabilities, and caching system.
 */

require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/config.php';

// Image processing configuration
define('IMAGE_CONFIG', [
    // Supported input formats
    'supported_formats' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff'],
    
    // Output format (always WebP for optimization)
    'output_format' => 'webp',
    
    // Quality settings
    'webp_quality' => 85, // 0-100, higher = better quality but larger file
    
    // Maximum dimensions to prevent abuse
    'max_width' => 2048,
    'max_height' => 2048,
    'max_file_size' => 10 * 1024 * 1024, // 10MB
    
    // Cache settings
    'cache_enabled' => true,
    'cache_duration' => 90 * 24 * 60 * 60, // 90 days in seconds
    'cache_dir' => __DIR__ . '/cache/images',
    
    // Rate limiting (requests per minute per IP)
    'rate_limit' => 60,
    'rate_limit_window' => 60, // seconds
    
    // Security settings
    'allowed_origins' => ALLOWED_ORIGINS,
    'require_referer' => false, // Set to true for stricter security
    
    // Default resize options
    'default_resize_mode' => 'fit', // fit, fill, stretch, crop
    'default_background' => 'ffffff', // Background color for padding
    'default_position' => 'center', // Position for cropping/fitting
    
    // Watermark settings (optional)
    'watermark' => [
        'enabled' => false,
        'path' => __DIR__ . '/watermark.png',
        'position' => 'bottom-right',
        'opacity' => 50, // 0-100
        'margin' => 20 // pixels from edge
    ]
]);

// Image processing driver preference
// Options: 'gd', 'imagick' (imagick preferred if available)
define('IMAGE_DRIVER', extension_loaded('imagick') ? 'imagick' : 'gd');

// Logging configuration
define('IMAGE_LOG_ENABLED', true);
define('IMAGE_LOG_FILE', __DIR__ . '/logs/image-processing.log');

// Error messages
define('IMAGE_ERRORS', [
    'invalid_format' => 'Unsupported image format',
    'file_too_large' => 'File size exceeds maximum limit',
    'dimensions_too_large' => 'Image dimensions exceed maximum allowed size',
    'invalid_dimensions' => 'Invalid width or height specified',
    'processing_failed' => 'Image processing failed',
    'cache_error' => 'Cache operation failed',
    'rate_limit_exceeded' => 'Rate limit exceeded. Please try again later',
    'invalid_url' => 'Invalid image URL provided',
    'download_failed' => 'Failed to download image from URL',
    'no_image_provided' => 'No image file or URL provided',
    'external_url_not_allowed' => 'External URLs are not allowed. Use local paths only',
    'invalid_local_path' => 'Invalid local path. Must be a relative path to an image file',
    'invalid_path' => 'Invalid path. Directory traversal not allowed',
    'path_not_allowed' => 'Path not allowed. Only images/, assets/, and uploads/ directories are permitted',
    'file_not_found' => 'Image file not found or not readable'
]);

/**
 * Get cache directory path and ensure it exists
 */
function getImageCacheDir() {
    $cacheDir = IMAGE_CONFIG['cache_dir'];
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }
    return $cacheDir;
}

/**
 * Get rate limiting cache directory
 */
function getRateLimitDir() {
    $rateLimitDir = __DIR__ . '/cache/rate-limit';
    if (!is_dir($rateLimitDir)) {
        mkdir($rateLimitDir, 0755, true);
    }
    return $rateLimitDir;
}

/**
 * Log image processing activities
 */
function logImageActivity($message, $level = 'INFO') {
    if (!IMAGE_LOG_ENABLED) return;
    
    $logDir = dirname(IMAGE_LOG_FILE);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $logEntry = "[$timestamp] [$level] [$ip] $message" . PHP_EOL;
    
    file_put_contents(IMAGE_LOG_FILE, $logEntry, FILE_APPEND | LOCK_EX);
}
?>

