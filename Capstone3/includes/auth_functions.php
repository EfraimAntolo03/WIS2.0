<?php
/**
 * Shared Authentication Functions
 * Eliminates code duplication between manager and supplier login/logout
 */

/**
 * Handle user logout
 * @param string $sessionName The session name to use
 * @param string $logMessage The message to log (e.g., "Manager logged out" or "Supplier logged out")
 * @param string $redirectUrl The URL to redirect to after logout
 */
function handleLogout($sessionName, $logMessage, $redirectUrl) {
    global $pdo;
    
    // Log the logout activity if user is logged in
    if (isLoggedIn()) {
        try {
            $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], $logMessage]);
            
            // Set last_activity to a past date to mark as offline immediately (if column exists)
            try {
                $stmt = $pdo->prepare("UPDATE users SET last_activity = '2000-01-01 00:00:00' WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
            } catch (PDOException $e) {
                // Column might not exist, silently continue
            }
        } catch (PDOException $e) {
            // Silently fail
        }
    }
    
    // Destroy the current session
    session_unset();
    session_destroy();
    
    // Also destroy the other session type
    $otherSessionName = ($sessionName === 'manager_session') ? 'supplier_session' : 'manager_session';
    session_name($otherSessionName);
    session_start();
    session_unset();
    session_destroy();
    
    // Redirect
    redirect($redirectUrl);
}

/**
 * Process login attempt
 * @param string $role The role to check ('manager' or 'supplier')
 * @param string $redirectUrl The URL to redirect to on successful login
 * @param string $rateLimitSuffix Suffix for rate limiting key
 * @param string $logMessage Message to log on successful login
 * @return array ['success' => bool, 'error' => string, 'user' => array|null]
 */
function processLogin($role, $redirectUrl, $rateLimitSuffix, $logMessage) {
    global $pdo;
    
    $error = '';
    $username = sanitizeInput($_POST['username'] ?? '', 'string');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        return ['success' => false, 'error' => "Please enter both username and password", 'user' => null];
    }
    
    // Rate limiting check
    $rateLimitCheck = checkRateLimit($username . '_' . $rateLimitSuffix);
    if (!$rateLimitCheck['allowed']) {
        return ['success' => false, 'error' => $rateLimitCheck['message'], 'user' => null];
    }
    
    try {
        // Check if login is with email or username
        $isEmail = validateEmail($username);
        
        if ($isEmail) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ? LIMIT 1");
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = ? LIMIT 1");
        }
        
        $stmt->execute([$username, $role]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Login successful - reset rate limit
            resetRateLimit($username . '_' . $rateLimitSuffix);
            
            // Regenerate session ID to prevent session fixation
            regenerateSessionId();
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            // Log the login activity
            try {
                $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
                $stmt->execute([$_SESSION['user_id'], $logMessage]);
                logSecurityEvent($logMessage, "User ID: " . $_SESSION['user_id']);
                
                // Set last_activity to current time
                $stmt = $pdo->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
            } catch (PDOException $e) {
                error_log("Failed to log login activity: " . $e->getMessage());
            }
            
            // Redirect
            redirect($redirectUrl);
            return ['success' => true, 'error' => '', 'user' => $user];
        } else {
            $error = "Invalid username/email or password";
            logSecurityEvent("Failed login attempt", "Username/Email: " . $username);
            return ['success' => false, 'error' => $error, 'user' => null];
        }
    } catch (PDOException $e) {
        $error = handleError($e->getMessage());
        error_log("Login database error: " . $e->getMessage());
        return ['success' => false, 'error' => $error, 'user' => null];
    }
}
?>

