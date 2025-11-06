<?php
// Security: Disable error display in production (uncomment in production)
// error_reporting(0);
// ini_set('display_errors', 0);

// Include security functions (session handling moved to individual files)
require_once 'security.php';

/**
 * Helper function to start session with security configuration
 * Call this after setting session_name() but before including config.php
 */
function startSecureSessionWithName($sessionName = null) {
    if ($sessionName !== null) {
        session_name($sessionName);
    }
    if (session_status() === PHP_SESSION_NONE) {
        configureSecureSession();
        session_start();
    }
}

// Database configuration - Use environment variables in production
// For development, these can be hardcoded but should be moved to .env file
$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'warehouse_system3';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') ?: '';

try {
    // Enhanced PDO connection with security attributes
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, // Use native prepared statements
        PDO::ATTR_PERSISTENT => false, // Don't use persistent connections
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];
    
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // Don't expose database connection details
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please contact the administrator.");
}

// Helper functions
function redirect($url) {
    secureRedirect($url);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isManager() {
    return isLoggedIn() && $_SESSION['role'] === 'manager';
}

function isSupplier() {
    return isLoggedIn() && $_SESSION['role'] === 'supplier';
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function requireManager() {
    requireLogin();
    if (!isManager()) {
        redirect('dashboard.php');
    }
}

function requireSupplier() {
    requireLogin();
    if (!isSupplier()) {
        redirect('supplier_dashboard.php');
    }
}

function getUnreadNotifications($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notification_logs WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

function capitalizeWords($string) {
    return ucwords(strtolower($string));
}

// Use enhanced sanitizeInput from security.php
// The sanitizeInput function in security.php is already available globally
// This wrapper ensures backward compatibility

function getStockStatus($quantity) {
    if ($quantity <= 0) {
        return "Out of Stock"; // Changed from "Sold Out"
    } elseif ($quantity <= 10) {
        return "Low Stock";
    } else {
        return "In Stock";
    }
}

function updateLastActivity() {
    global $pdo;
    if (isLoggedIn()) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
        } catch (PDOException $e) {
            // Silently fail
        }
    }
}
?>