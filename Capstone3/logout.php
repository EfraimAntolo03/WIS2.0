<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
require_once 'includes/auth_functions.php';

// Handle logout using shared function
handleLogout('manager_session', 'Manager logged out', 'login.php');
?>
