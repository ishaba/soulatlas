<?php
// Load configuration
require_once __DIR__ . '/config.php';

// CORS headers
$allowedOrigins = ALLOWED_ORIGINS;
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    header('Access-Control-Allow-Origin: *'); // Fallback for development
}

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * Logging functions
 */
function logRequest($data, $requestInfo = []) {
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'type' => 'REQUEST',
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'origin' => $_SERVER['HTTP_ORIGIN'] ?? 'unknown',
        'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
        'data' => $data,
        'info' => $requestInfo
    ];
    
    writeToLogFile($logEntry);
}

function logResponse($status, $message, $telegramResponse = null, $data = null) {
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'type' => 'RESPONSE',
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'status' => $status,
        'message' => $message,
        'telegram_response' => $telegramResponse,
        'original_data' => $data,
        'mode' => isDevelopmentMode() ? 'DEVELOPMENT' : 'PRODUCTION'
    ];
    
    writeToLogFile($logEntry);
}

function writeToLogFile($logEntry) {
    $logFile = __DIR__ . '/logs/api-requests.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    // Use JSON_UNESCAPED_UNICODE to preserve emojis and international characters in logs
    $logLine = json_encode($logEntry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
}

function isDevelopmentMode() {
    $botToken = TELEGRAM_BOT_TOKEN;
    return empty($botToken);
}

/**
 * HTML formatting helpers for Telegram
 */
function htmlBold($text) {
    return '<b>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</b>';
}

function htmlCode($text) {
    return '<code>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</code>';
}

/**
 * Send message to Telegram
 */
function sendTelegramMessage($message, $userName = '') {
    $chatIds = CHAT_IDS;
    $botToken = TELEGRAM_BOT_TOKEN;
    $url = 'https://api.telegram.org/bot' . $botToken . '/sendMessage';
    
    $lastResponse = null;
    $success = false;
    
    // Check if user name contains "test" (case insensitive)
    $isTestUser = !empty($userName) && stripos($userName, 'test') !== false;
    
    // Try sending to each chat ID
    foreach ($chatIds as $chatName => $chatId) {
        if (empty($chatId)) {
            continue; // Skip empty chat IDs
        }
        
        // Skip main chat if user name contains "test"
        if ($chatName === 'main' && $isTestUser) {
            continue; // Skip main chat for test users
        }
        
        $data = [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true
        ];
        
        $options = [
            'http' => [
                'header' => "Content-type: application/json\r\n",
                'method' => 'POST',
                'content' => json_encode($data),
                'timeout' => 10
            ]
        ];
        
        $context = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);
        
        if ($result !== false) {
            $response = json_decode($result, true);
            if (isset($response['ok']) && $response['ok'] === true) {
                $success = true;
                $lastResponse = $response;
                // Don't break here - continue sending to other chats
            }
            $lastResponse = $response;
        }
    }
    
    if (!$success && $lastResponse === null) {
        throw new Exception('Failed to send message to any Telegram chat');
    }
    
    return $lastResponse;
}

/**
 * Format form data for Telegram message
 */
function formatMessage($data) {
    $message = htmlBold('New message from website') . "\r\n\r\n";
    
    // Add form fields
    if (isset($data['name']) && !empty($data['name'])) {
        $message .= htmlBold('👤 Name: ') . htmlCode($data['name']) . "\r\n";
    }
    
    // Handle contact method and details
    if (isset($data['contactMethod']) && isset($data['contactDetails'])) {
        $methodLabels = [
            'telegram' => '📱 Telegram',
            'whatsapp' => '💬 WhatsApp',
            'phone' => '📞 Phone',
            'email' => '📧 Email'
        ];
        
        $methodLabel = $methodLabels[$data['contactMethod']] ?? '📞 Contact';
        $contactDetails = $data['contactDetails'];
        
        // Make contact details clickable links
        switch ($data['contactMethod']) {
            case 'telegram':
                // Remove @ if present and add t.me/ prefix
                $username = ltrim($contactDetails, '@');
                $contactDetails = "t.me/{$username}";
                break;
                
            case 'whatsapp':
                // Add wa.me/ prefix for WhatsApp
                $phone = preg_replace('/[^0-9+]/', '', $contactDetails);
                $contactDetails = "wa.me/{$phone}";
                break;
                
            case 'phone':
                // Add tel: prefix for phone numbers
                $phone = preg_replace('/[^0-9+]/', '', $contactDetails);
                $contactDetails = "tel:{$phone}";
                break;
                
            case 'email':
                // Add mailto: prefix for emails
                $contactDetails = "mailto:{$contactDetails}";
                break;
        }
        
        $message .= "\r\n" . htmlBold($methodLabel . ': ') . $contactDetails . "\r\n";
    }
    
    // Add program/topic if available
    if (isset($data['program']) && !empty($data['program'])) {
        $message .= "\r\n" . htmlBold('🎯 Topic: ') . htmlCode($data['program']) . "\r\n";
    }
    
    if (isset($data['message']) && !empty($data['message'])) {
        $message .= "\r\n" . htmlBold('💬 Message:') . "\r\n" . htmlspecialchars($data['message'], ENT_QUOTES, 'UTF-8') . "\r\n";
    }
    
    if (isset($data['pageUrl']) && !empty($data['pageUrl'])) {
        // Remove "https://www." from pageUrl for cleaner display
        $cleanUrl = preg_replace('/^https?:\/\/(www\.)?/', '', $data['pageUrl']);
        $message .= "\r\n\r\n" . htmlBold('Page: ') . $cleanUrl . "\r\n";
    }
    
    // Add UTM tags if present
    if (isset($data['utmTags']) && is_array($data['utmTags'])) {
        $message .= "\r\n" . htmlBold('🏷️ UTM Tags:') . "\r\n";
        foreach ($data['utmTags'] as $key => $value) {
            if (!empty($value)) {
                $message .= htmlBold($key . ': ') . $value . "\r\n";
            }
        }
    }
    
    // Add timestamp
    $message .= "\r\n" . htmlBold('Time: ') . date('H:i d.m.y');
    
    return $message;
}

/**
 * Validate required fields
 */
function validateData($data) {
    $errors = [];
    
    // Required fields
    if (empty($data['name'])) {
        $errors[] = 'Please provide your name';
    }
    
    if (empty($data['message'])) {
        $errors[] = 'Please write a message';
    }
    
    if (empty($data['contactMethod'])) {
        $errors[] = 'Please select a contact method';
    }
    
    if (empty($data['contactDetails'])) {
        $errors[] = 'Please provide contact details';
    }
    
    // Validate contact details based on method
    if (!empty($data['contactMethod']) && !empty($data['contactDetails'])) {
        $contactDetails = $data['contactDetails'];
        
        switch ($data['contactMethod']) {
            case 'email':
                if (!filter_var($contactDetails, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Invalid email address';
                }
                break;
                
            case 'phone':
            case 'whatsapp':
                if (!preg_match('/^[\+]?[0-9\s\-\(\)]{10,}$/', $contactDetails)) {
                    $errors[] = 'Invalid phone number';
                }
                break;
                
            case 'telegram':
                // Remove @ symbol for validation, then check if it's a valid Telegram username
                $username = ltrim($contactDetails, '@');
                if (!preg_match('/^[a-zA-Z0-9_]{3,32}$/', $username)) {
                    $errors[] = 'Invalid Telegram username';
                }
                break;
        }
    }
    
    // Validate message length
    if (!empty($data['message']) && strlen($data['message']) > MESSAGE_MAX_LENGTH) {
        $errors[] = 'Message is too long (maximum ' . MESSAGE_MAX_LENGTH . ' characters)';
    }
    
    // Validate name length
    if (!empty($data['name']) && strlen($data['name']) > 100) {
        $errors[] = 'Name is too long (maximum 100 characters)';
    }
    
    return $errors;
}

// Main execution
try {
    // Handle GET requests as health checks
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        http_response_code(200);
        echo json_encode([
            'status' => 'ok', 
            'message' => 'API endpoint is working',
            'timestamp' => date('Y-m-d H:i:s'),
            'development_mode' => isDevelopmentMode()
        ]);
        exit;
    }
    
    // Only allow POST requests for form submission
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        // Log method not allowed
        logRequest(null, ['error' => 'Method not allowed', 'method' => $_SERVER['REQUEST_METHOD']]);
        logResponse('error', 'Method not allowed', null, null);
        
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        exit;
    }
    
    // Get and decode JSON input
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON data');
    }
    
    // Add page URL from referrer if not provided
    if (!isset($data['pageUrl']) || empty($data['pageUrl'])) {
        $data['pageUrl'] = $_SERVER['HTTP_REFERER'] ?? $_SERVER['REQUEST_URI'] ?? 'Unknown';
    }
    
    // Log incoming request
    logRequest($data, [
        'content_length' => strlen($input),
        'development_mode' => isDevelopmentMode()
    ]);
    
    // Validate data
    $validationErrors = validateData($data);
    if (!empty($validationErrors)) {
        // Log validation error
        logResponse('error', 'Validation failed', null, $data);
        
        http_response_code(400);
        echo json_encode([
            'status' => 'error', 
            'message' => 'Validation failed',
            'errors' => $validationErrors
        ]);
        exit;
    }
    
    // Format message for Telegram
    $message = formatMessage($data);
    
    // Handle development vs production mode
    if (isDevelopmentMode()) {
        // Development mode: Log before (disabled) Telegram request
        logResponse('success', 'Message processed (development mode)', [
            'ok' => true,
            'result' => ['message_id' => 'dev_' . time()],
            'development_mode' => true,
            'telegram_disabled' => true
        ], $data);
        
        // Return success response (Telegram sending disabled)
        echo json_encode([
            'status' => 'success',
            'message' => 'Message processed (development mode)',
            'messageId' => 'dev_' . time(),
            'development_mode' => true
        ]);
    } else {
        // Production mode: Send to Telegram first, then log
        $userName = $data['name'] ?? '';
        $telegramResponse = sendTelegramMessage($message, $userName);
        
        if (isset($telegramResponse['ok']) && $telegramResponse['ok'] === true) {
            // Log successful response after Telegram
            logResponse('success', 'Message sent successfully', $telegramResponse, $data);
            
            // Success
            echo json_encode([
                'status' => 'success',
                'message' => 'Message sent successfully',
                'messageId' => $telegramResponse['result']['message_id'] ?? null
            ]);
        } else {
            // Log failed response after Telegram
            logResponse('error', 'Telegram API error', $telegramResponse, $data);
            
            // Telegram API error
            throw new Exception('Telegram API error: ' . json_encode($telegramResponse));
        }
    }
    
} catch (Exception $e) {
    // Log error
    logResponse('error', $e->getMessage(), null, $data ?? null);
    
    // Return error response
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'An error occurred while sending the message'
    ]);
}
?>

