<?php
// Configure secure session settings before starting (no specific session name needed for index)
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';

// Redirect to dashboard if logged in
if (isLoggedIn()) {
    if (isManager()) {
        redirect('dashboard.php');
    } else {
        redirect('supplier_dashboard.php');
    }
}

// Redirect to login page
redirect('login.php');
?>
