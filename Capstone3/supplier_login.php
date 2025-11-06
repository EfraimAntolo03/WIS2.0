<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('supplier_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
require_once 'includes/login_init.php';

$result = initLoginPage('supplier');
$error = $result['error'];
$username = $result['username'];

renderLoginForm(
    'Supplier Login',
    'Supplier Login',
    $username,
    $error,
    'For managers',
    'login.php'
);
?>