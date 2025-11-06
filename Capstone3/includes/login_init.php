<?php
/**
 * Shared Login Initialization
 * Eliminates duplication between login.php and supplier_login.php
 * 
 * NOTE: This file should be included AFTER setting session_name() in the calling file
 * The calling file must set session_name() before including this file
 */

// These should already be included by the calling file, but include them here for safety
if (!function_exists('configureSecureSession')) {
    require_once __DIR__ . '/../security.php';
}
if (!function_exists('isLoggedIn')) {
    require_once __DIR__ . '/../config.php';
}
if (!function_exists('processLogin')) {
    require_once __DIR__ . '/auth_functions.php';
}
if (!function_exists('showErrorModal')) {
    require_once __DIR__ . '/error_modal.php';
}
if (!function_exists('renderLoginForm')) {
    require_once __DIR__ . '/login_form.php';
}

/**
 * Initialize login page
 * @param string $role Role to check ('manager' or 'supplier')
 * @return array ['error' => string, 'username' => string]
 */
function initLoginPage($role) {
    $error = '';
    $username = '';
    
    // Redirect if already logged in
    if (isLoggedIn()) {
        if (isManager()) {
            redirect('dashboard.php');
        } else {
            redirect('supplier_dashboard.php');
        }
    }
    
    // Process login form
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            $error = "Security validation failed. Please try again.";
        } else {
            $username = sanitizeInput($_POST['username'] ?? '', 'string');
            $redirectUrl = $role === 'manager' ? 'dashboard.php' : 'supplier_dashboard.php';
            $logMessage = $role === 'manager' ? 'Manager logged in' : 'Supplier logged in';
            $result = processLogin($role, $redirectUrl, $role, $logMessage);
            if (!$result['success']) {
                $error = $result['error'];
            }
            // If successful, redirect() is called in processLogin, so we won't reach here
        }
    }
    
    return ['error' => $error, 'username' => $username];
}
?>

