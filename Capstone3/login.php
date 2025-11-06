<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
require_once 'includes/login_init.php';

$result = initLoginPage('manager');
$error = $result['error'];
$username = $result['username'];

renderLoginForm(
    'Manager Login',
    'Manager Login',
    $username,
    $error,
    'For suppliers',
    'supplier_login.php'
);
?>
