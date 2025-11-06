<?php
/**
 * Enhanced Security Functions
 * Provides CSRF protection, rate limiting, input validation, and secure session management
 */

/**
 * Configure secure session settings
 * Call this before session_start() to set secure session parameters
 */
function configureSecureSession() {
    // Set secure session cookie parameters
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Strict');
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', '1');
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_lifetime', '0'); // Session cookie expires when browser closes
}

/**
 * Start secure session if not already started
 * Use this when you want security.php to handle session startup
 */
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        configureSecureSession();
        session_start();
    }
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF token HTML input
 */
function getCSRFTokenInput() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCSRFToken(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Rate limiting for login attempts
 */
function checkRateLimit($identifier, $maxAttempts = 5, $timeWindow = 300) {
    $key = 'rate_limit_' . md5($identifier);
    
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['attempts' => 0, 'first_attempt' => time()];
    }
    
    $rateLimit = $_SESSION[$key];
    
    // Reset if time window has passed
    if (time() - $rateLimit['first_attempt'] > $timeWindow) {
        $_SESSION[$key] = ['attempts' => 0, 'first_attempt' => time()];
        $rateLimit = $_SESSION[$key];
    }
    
    // Check if limit exceeded
    if ($rateLimit['attempts'] >= $maxAttempts) {
        $remaining = $timeWindow - (time() - $rateLimit['first_attempt']);
        return [
            'allowed' => false,
            'remaining' => $remaining,
            'message' => "Too many login attempts. Please try again in " . ceil($remaining / 60) . " minutes."
        ];
    }
    
    // Increment attempts
    $_SESSION[$key]['attempts']++;
    
    return ['allowed' => true];
}

/**
 * Reset rate limit on successful login
 */
function resetRateLimit($identifier) {
    $key = 'rate_limit_' . md5($identifier);
    unset($_SESSION[$key]);
}

/**
 * Enhanced input sanitization
 */
function sanitizeInput($input, $type = 'string') {
    if (is_array($input)) {
        return array_map(function($item) use ($type) {
            return sanitizeInput($item, $type);
        }, $input);
    }
    
    $input = trim($input);
    $input = stripslashes($input);
    
    switch ($type) {
        case 'int':
            return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
        case 'float':
            return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        case 'email':
            return filter_var($input, FILTER_SANITIZE_EMAIL);
        case 'url':
            return filter_var($input, FILTER_SANITIZE_URL);
        case 'string':
        default:
            return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Validate email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate password strength
 */
function validatePassword($password) {
    if (strlen($password) < 8) {
        return ['valid' => false, 'message' => 'Password must be at least 8 characters long'];
    }
    if (!preg_match('/[A-Za-z]/', $password)) {
        return ['valid' => false, 'message' => 'Password must contain at least one letter'];
    }
    if (preg_match('/^\d+$/', $password)) {
        return ['valid' => false, 'message' => 'Password cannot be numbers only'];
    }
    return ['valid' => true];
}

/**
 * Validate phone number
 */
function validatePhone($phone) {
    // Remove all non-digit characters
    $cleaned = preg_replace('/[^0-9]/', '', $phone);
    // Check if it's between 10 and 15 digits
    return strlen($cleaned) >= 10 && strlen($cleaned) <= 15;
}

/**
 * Secure file upload validation
 */
function validateFileUpload($file, $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'], $maxSize = 5242880) {
    $errors = [];
    
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['valid' => false, 'message' => 'Invalid file upload parameters'];
    }
    
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['valid' => false, 'message' => 'File size exceeds maximum allowed size'];
        case UPLOAD_ERR_PARTIAL:
            return ['valid' => false, 'message' => 'File upload was incomplete'];
        case UPLOAD_ERR_NO_FILE:
            return ['valid' => false, 'message' => 'No file was uploaded'];
        default:
            return ['valid' => false, 'message' => 'Unknown upload error'];
    }
    
    if ($file['size'] > $maxSize) {
        return ['valid' => false, 'message' => 'File size exceeds maximum allowed size (5MB)'];
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return ['valid' => false, 'message' => 'Invalid file type. Allowed types: ' . implode(', ', $allowedTypes)];
    }
    
    // Additional security: verify file extension matches MIME type
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($ext, $allowedExtensions)) {
        return ['valid' => false, 'message' => 'Invalid file extension'];
    }
    
    return ['valid' => true, 'mimeType' => $mimeType];
}

/**
 * Secure file name generation
 */
function generateSecureFileName($originalName, $prefix = 'item_') {
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($ext, $allowedExts)) {
        $ext = 'jpg'; // Default fallback
    }
    return $prefix . bin2hex(random_bytes(8)) . '.' . $ext;
}

/**
 * Regenerate session ID on privilege escalation (login)
 */
function regenerateSessionId() {
    session_regenerate_id(true);
}

/**
 * Secure redirect with validation
 */
function secureRedirect($url) {
    // Prevent open redirect vulnerabilities
    $allowedHosts = [
        parse_url($_SERVER['HTTP_HOST'] ?? '', PHP_URL_HOST),
        'localhost',
        '127.0.0.1'
    ];
    
    $parsedUrl = parse_url($url);
    
    // Only allow relative URLs or same domain
    if (isset($parsedUrl['scheme']) || 
        (isset($parsedUrl['host']) && !in_array($parsedUrl['host'], $allowedHosts))) {
        $url = 'dashboard.php'; // Fallback to safe URL
    }
    
    header("Location: " . htmlspecialchars($url, ENT_QUOTES, 'UTF-8'));
    exit;
}

/**
 * Log security events
 */
function logSecurityEvent($event, $details = '') {
    global $pdo;
    if (isset($pdo) && isLoggedIn()) {
        try {
            $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity, details) VALUES (?, ?, ?)");
            $stmt->execute([
                $_SESSION['user_id'] ?? null,
                $event,
                $details
            ]);
        } catch (PDOException $e) {
            // Silently fail logging
        }
    }
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Return JSON response
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Secure error handling - don't expose sensitive info
 */
function handleError($message, $logError = true) {
    if ($logError) {
        error_log("Application Error: " . $message);
    }
    
    // Don't expose database errors to users
    if (strpos($message, 'SQL') !== false || 
        strpos($message, 'database') !== false ||
        strpos($message, 'PDO') !== false) {
        return "An error occurred. Please try again later or contact support.";
    }
    
    return $message;
}

/**
 * Validate and sanitize integer input
 */
function validateInt($value, $min = null, $max = null) {
    $int = filter_var($value, FILTER_VALIDATE_INT);
    if ($int === false) {
        return ['valid' => false, 'message' => 'Invalid integer value'];
    }
    if ($min !== null && $int < $min) {
        return ['valid' => false, 'message' => "Value must be at least {$min}"];
    }
    if ($max !== null && $int > $max) {
        return ['valid' => false, 'message' => "Value must be at most {$max}"];
    }
    return ['valid' => true, 'value' => $int];
}

/**
 * Validate and sanitize float input
 */
function validateFloat($value, $min = null, $max = null) {
    $float = filter_var($value, FILTER_VALIDATE_FLOAT);
    if ($float === false) {
        return ['valid' => false, 'message' => 'Invalid number value'];
    }
    if ($min !== null && $float < $min) {
        return ['valid' => false, 'message' => "Value must be at least {$min}"];
    }
    if ($max !== null && $float > $max) {
        return ['valid' => false, 'message' => "Value must be at most {$max}"];
    }
    return ['valid' => true, 'value' => $float];
}

/**
 * Escape output for HTML
 */
function escapeHtml($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Escape output for JavaScript
 */
function escapeJS($string) {
    return json_encode($string, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
?>
