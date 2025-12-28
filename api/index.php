<?php
/**
 * Image Processing API - Main Index
 * 
 * This file provides information about the API when accessed directly.
 * Shows HTML interface for browsers, JSON for API clients.
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/image-config.php';

// Check if this is an API endpoint request
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Handle static file requests (for development server)
if (php_sapi_name() === 'cli-server') {
    $filePath = parse_url($requestUri, PHP_URL_PATH);
    $realFile = __DIR__ . $filePath;
    
    // Handle /api/ prefix in development (strip it)
    if (strpos($filePath, '/api/') === 0) {
        $strippedPath = substr($filePath, 4); // Remove '/api'
        $realFile = __DIR__ . $strippedPath;
    }
    
    // If it's a real file that exists, serve it
    if ($filePath !== '/' && file_exists($realFile) && is_file($realFile)) {
        return false; // Let PHP's built-in server handle it
    }
}

// Detect if request wants JSON (API client) or HTML (browser)
$acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$wantsJson = (
    strpos($acceptHeader, 'application/json') !== false ||
    strpos($userAgent, 'curl') !== false ||
    strpos($userAgent, 'Postman') !== false ||
    isset($_GET['format']) && $_GET['format'] === 'json'
);

// Basic API information
$apiInfo = [
    'name' => 'Image Processing API',
    'version' => '1.0.0',
    'status' => 'active',
    'driver' => IMAGE_DRIVER,
    'endpoints' => [
        'images' => [
            'url' => '/api/images.php',
            'methods' => ['GET', 'POST'],
            'description' => 'Image processing and WebP conversion',
            'parameters' => [
                'url' => 'Image URL to process (GET only)',
                'w' => 'Target width in pixels',
                'h' => 'Target height in pixels',
                'mode' => 'Resize mode (fit|fill|stretch|crop)',
                'q' => 'WebP quality (1-100)',
                'bg' => 'Background color (hex without #)',
                'pos' => 'Position for cropping/fitting (center|top|bottom|left|right|top-left|top-right|bottom-left|bottom-right)'
            ]
        ],
        'submit-form' => [
            'url' => '/api/submit-form.php',
            'methods' => ['POST'],
            'description' => 'Contact form submission'
        ]
    ],
    'limits' => [
        'max_file_size' => formatBytes(IMAGE_CONFIG['max_file_size']),
        'max_dimensions' => IMAGE_CONFIG['max_width'] . 'x' . IMAGE_CONFIG['max_height'],
        'rate_limit' => IMAGE_CONFIG['rate_limit'] . ' requests/minute',
        'supported_formats' => IMAGE_CONFIG['supported_formats']
    ],
    'cache' => [
        'enabled' => IMAGE_CONFIG['cache_enabled'],
        'duration' => IMAGE_CONFIG['cache_duration'] . ' seconds (' . round(IMAGE_CONFIG['cache_duration'] / 86400) . ' days)'
    ]
];

// Add system information if in development
if (strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false) {
    $apiInfo['system'] = [
        'php_version' => PHP_VERSION,
        'gd_available' => extension_loaded('gd'),
        'imagick_available' => extension_loaded('imagick'),
        'memory_limit' => ini_get('memory_limit'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size')
    ];
    
    // Add test interface link for development
    $apiInfo['development'] = [
        'test_interface' => '/tests/test-images.html',
        'test_suite' => '/tests/',
        'note' => 'Remove test files in production'
    ];
}

/**
 * Format bytes for human reading
 */
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

// Log API access
logImageActivity("API info requested from " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

if ($wantsJson) {
    // Return JSON for API clients
    header('Content-Type: application/json');
    echo json_encode($apiInfo, JSON_PRETTY_PRINT);
} else {
    // Return HTML for browsers
    showHtmlInterface($apiInfo);
}

/**
 * Show HTML interface for browsers
 */
function showHtmlInterface($apiInfo) {
    $isLocalhost = strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false;
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($apiInfo['name']) ?></title>
        <style>
            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                max-width: 1200px;
                margin: 0 auto;
                padding: 20px;
                line-height: 1.6;
                background: #f8f9fa;
            }
            .header {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 30px;
                border-radius: 12px;
                text-align: center;
                margin-bottom: 30px;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            }
            .header h1 {
                margin: 0 0 10px 0;
                font-size: 2.5em;
            }
            .header p {
                margin: 0;
                opacity: 0.9;
                font-size: 1.1em;
            }
            .status {
                display: inline-block;
                background: #28a745;
                color: white;
                padding: 4px 12px;
                border-radius: 20px;
                font-size: 0.9em;
                font-weight: 600;
                margin-left: 10px;
            }
            .grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }
            .card {
                background: white;
                border-radius: 8px;
                padding: 25px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                border: 1px solid #e9ecef;
            }
            .card h3 {
                margin-top: 0;
                color: #495057;
                border-bottom: 2px solid #e9ecef;
                padding-bottom: 10px;
            }
            .endpoint {
                background: #f8f9fa;
                border: 1px solid #dee2e6;
                border-radius: 6px;
                padding: 15px;
                margin: 10px 0;
            }
            .endpoint-url {
                font-family: 'Monaco', 'Consolas', monospace;
                background: #e9ecef;
                padding: 8px 12px;
                border-radius: 4px;
                font-size: 14px;
                margin: 8px 0;
                word-break: break-all;
            }
            .methods {
                display: flex;
                gap: 5px;
                margin: 8px 0;
            }
            .method {
                background: #007bff;
                color: white;
                padding: 2px 8px;
                border-radius: 12px;
                font-size: 12px;
                font-weight: 600;
            }
            .method.post { background: #28a745; }
            .limits {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 15px;
            }
            .limit-item {
                text-align: center;
                padding: 15px;
                background: #f8f9fa;
                border-radius: 6px;
                border: 1px solid #dee2e6;
            }
            .limit-value {
                font-size: 1.5em;
                font-weight: 600;
                color: #495057;
                display: block;
            }
            .limit-label {
                font-size: 0.9em;
                color: #6c757d;
                margin-top: 5px;
            }
            .actions {
                text-align: center;
                margin: 30px 0;
            }
            .btn {
                display: inline-block;
                background: #007bff;
                color: white;
                padding: 12px 24px;
                text-decoration: none;
                border-radius: 6px;
                font-weight: 600;
                margin: 0 10px;
                transition: background 0.2s;
            }
            .btn:hover {
                background: #0056b3;
            }
            .btn.secondary {
                background: #6c757d;
            }
            .btn.secondary:hover {
                background: #545b62;
            }
            .example {
                background: #e7f3ff;
                border: 1px solid #b8daff;
                border-radius: 6px;
                padding: 15px;
                margin: 15px 0;
            }
            .example h4 {
                margin-top: 0;
                color: #004085;
            }
            .code {
                background: #f1f3f4;
                border: 1px solid #dadce0;
                border-radius: 4px;
                padding: 12px;
                font-family: 'Monaco', 'Consolas', monospace;
                font-size: 13px;
                overflow-x: auto;
                margin: 10px 0;
            }
            .system-info {
                background: #fff3cd;
                border: 1px solid #ffeaa7;
                border-radius: 6px;
                padding: 15px;
                margin: 20px 0;
            }
            .system-info h4 {
                margin-top: 0;
                color: #856404;
            }
            .formats {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                margin: 10px 0;
            }
            .format {
                background: #e9ecef;
                padding: 4px 8px;
                border-radius: 4px;
                font-size: 12px;
                font-weight: 600;
                text-transform: uppercase;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>🖼️ <?= htmlspecialchars($apiInfo['name']) ?></h1>
            <p>High-performance image processing with WebP conversion and intelligent caching</p>
            <span class="status">v<?= htmlspecialchars($apiInfo['version']) ?> • <?= ucfirst($apiInfo['status']) ?> • <?= ucfirst($apiInfo['driver']) ?></span>
        </div>

        <div class="grid">
            <div class="card">
                <h3>📡 API Endpoints</h3>
                <?php foreach ($apiInfo['endpoints'] as $name => $endpoint): ?>
                    <div class="endpoint">
                        <strong><?= ucfirst(str_replace('-', ' ', $name)) ?></strong>
                        <div class="endpoint-url"><?= htmlspecialchars($endpoint['url']) ?></div>
                        <div class="methods">
                            <?php foreach ($endpoint['methods'] as $method): ?>
                                <span class="method <?= strtolower($method) ?>"><?= $method ?></span>
                            <?php endforeach; ?>
                        </div>
                        <p><?= htmlspecialchars($endpoint['description']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card">
                <h3>⚙️ Configuration & Limits</h3>
                <div class="limits">
                    <div class="limit-item">
                        <span class="limit-value"><?= htmlspecialchars($apiInfo['limits']['max_file_size']) ?></span>
                        <div class="limit-label">Max File Size</div>
                    </div>
                    <div class="limit-item">
                        <span class="limit-value"><?= htmlspecialchars($apiInfo['limits']['max_dimensions']) ?></span>
                        <div class="limit-label">Max Dimensions</div>
                    </div>
                    <div class="limit-item">
                        <span class="limit-value"><?= htmlspecialchars($apiInfo['limits']['rate_limit']) ?></span>
                        <div class="limit-label">Rate Limit</div>
                    </div>
                </div>
                
                <h4>📁 Supported Formats</h4>
                <div class="formats">
                    <?php foreach ($apiInfo['limits']['supported_formats'] as $format): ?>
                        <span class="format"><?= htmlspecialchars($format) ?></span>
                    <?php endforeach; ?>
                </div>

                <h4>💾 Cache Settings</h4>
                <p><strong>Status:</strong> <?= $apiInfo['cache']['enabled'] ? '✅ Enabled' : '❌ Disabled' ?></p>
                <p><strong>Duration:</strong> <?= htmlspecialchars($apiInfo['cache']['duration']) ?></p>
            </div>
        </div>

        <?php if ($isLocalhost): ?>
        <div class="system-info">
            <h4>🛠️ Development Environment</h4>
            <div class="grid">
                <div>
                    <p><strong>PHP Version:</strong> <?= htmlspecialchars($apiInfo['system']['php_version']) ?></p>
                    <p><strong>Memory Limit:</strong> <?= htmlspecialchars($apiInfo['system']['memory_limit']) ?></p>
                    <p><strong>Upload Max:</strong> <?= htmlspecialchars($apiInfo['system']['upload_max_filesize']) ?></p>
                </div>
                <div>
                    <p><strong>GD Available:</strong> <?= $apiInfo['system']['gd_available'] ? '✅ Yes' : '❌ No' ?></p>
                    <p><strong>Imagick Available:</strong> <?= $apiInfo['system']['imagick_available'] ? '✅ Yes' : '❌ No' ?></p>
                    <p><strong>Post Max Size:</strong> <?= htmlspecialchars($apiInfo['system']['post_max_size']) ?></p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3>🚀 Quick Start Examples</h3>
            
            <div class="example">
                <h4>Basic WebP Conversion</h4>
                <div class="code">GET <?= htmlspecialchars($apiInfo['endpoints']['images']['url']) ?>?url=/images/photo.jpg</div>
            </div>

            <div class="example">
                <h4>Resize & Crop</h4>
                <div class="code">GET <?= htmlspecialchars($apiInfo['endpoints']['images']['url']) ?>?url=IMAGE_URL&w=400&h=300&mode=crop</div>
            </div>

            <div class="example">
                <h4>High Quality with Background</h4>
                <div class="code">GET <?= htmlspecialchars($apiInfo['endpoints']['images']['url']) ?>?url=IMAGE_URL&w=600&h=400&mode=fill&bg=ffffff&q=95</div>
            </div>

            <h4>📋 Available Parameters</h4>
            <ul>
                <?php if (isset($apiInfo['endpoints']['images']['parameters'])): ?>
                    <?php foreach ($apiInfo['endpoints']['images']['parameters'] as $param => $desc): ?>
                        <li><strong><?= htmlspecialchars($param) ?>:</strong> <?= htmlspecialchars($desc) ?></li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>

        <div class="actions">
            <?php if ($isLocalhost && isset($apiInfo['development'])): ?>
                <a href="<?= htmlspecialchars($apiInfo['development']['test_interface']) ?>" class="btn">🧪 Interactive Tests</a>
                <a href="<?= htmlspecialchars($apiInfo['development']['test_suite']) ?>" class="btn">🔬 Test Suite</a>
            <?php endif; ?>
            <a href="?format=json" class="btn secondary">📄 View JSON</a>
        </div>

        <div style="text-align: center; margin-top: 40px; padding: 20px; color: #6c757d; border-top: 1px solid #dee2e6;">
            <p>🏠 Image Processing API • Built with <a href="https://github.com/Intervention/image" target="_blank">Intervention Image</a></p>
        </div>
    </body>
    </html>
    <?php
}
?>

