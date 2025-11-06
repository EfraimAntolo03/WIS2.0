<?php
// Ensure session and DB/helpers are available
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Try to include config.php from project root (adjust path if needed)
$configPath = __DIR__ . '/../config.php';
if (file_exists($configPath)) {
    require_once $configPath;
    // Update last activity for logged in users
    if (function_exists('updateLastActivity')) {
        updateLastActivity();
    }
}

// Default
$unreadNotifications = 0;

try {
    // If helper functions exist and user is logged in, count unread for that user
    if (function_exists('isLoggedIn') && isLoggedIn() && isset($pdo, $_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notification_logs WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$_SESSION['user_id']]);
        $unreadNotifications = (int)$stmt->fetchColumn();
    } else {
        // For guests: count global/guest notifications where user_id IS NULL or 0
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notification_logs WHERE (user_id IS NULL OR user_id = 0) AND is_read = 0");
        $stmt->execute();
        $unreadNotifications = (int)$stmt->fetchColumn();
    }
} catch (Exception $e) {
    // fallback to 0 on any error
    $unreadNotifications = 0;
}
?>
<div class="header" style="background: #1a1a2e; border-bottom: 1px solid rgba(255, 255, 255, 0.1); box-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);">
    <div class="header-left">
        <button class="sidebar-toggle" id="sidebarToggle" style="background: #2c3e50; border: none; border-radius: 8px; padding: 8px 12px; transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);">
            <i class="bi bi-list text-white"></i>
        </button>
    </div>
    <div class="header-right">
        <div class="user-dropdown d-flex align-items-center">
            <!-- Notifications bell icon with badge, left of username -->
            <a href="/Capstone3/all_notifications.php" class="me-2 position-relative" title="All Notifications" id="notificationBtn" style="color: #e8f4fd; transition: all 0.3s ease;">
                <i class="bi bi-bell" style="font-size: 1.5rem;"></i>
                <?php if ($unreadNotifications > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge" aria-label="<?php echo $unreadNotifications; ?> unread notifications">
                        <?php echo $unreadNotifications; ?>
                    </span>
                <?php endif; ?>
            </a>
            
            <!-- User Dropdown -->
            <div class="dropdown">
                <button class="btn btn-link dropdown-toggle user-dropdown-btn" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false" data-bs-auto-close="true" 
                        style="background: #2c3e50; border: none; border-radius: 25px; padding: 8px 16px; color: #e8f4fd; text-decoration: none; transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);">
                    <i class="bi bi-person-circle me-2"></i>
                    <span><?php echo (function_exists('isLoggedIn') && isLoggedIn() && isset($_SESSION['username'])) ? htmlspecialchars($_SESSION['username']) : 'Guest'; ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end user-dropdown-menu" aria-labelledby="userDropdown" 
                    style="border: none; border-radius: 15px; padding: 10px; margin-top: 8px; animation: slideDown 0.3s ease; background: #1a1a2e; box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4);">
                    <li><hr class="dropdown-divider" style="margin: 8px 0; border-color: rgba(255, 255, 255, 0.2);"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php" style="border-radius: 8px; padding: 10px 15px; transition: all 0.3s ease; color: #ff6b6b;"><i class="bi bi-box-arrow-left me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.sidebar-toggle:hover {
    transform: scale(1.05);
    background: #34495e !important;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important;
}

.user-dropdown-btn:hover {
    transform: translateY(-2px);
    background: #34495e !important;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important;
}

.dropdown-item:hover {
    background: #2c3e50 !important;
    color: #e8f4fd !important;
    transform: translateX(5px);
    border-radius: 8px;
}

#notificationBtn:hover {
    color: #ffffff !important;
    transform: scale(1.1);
}

/* Additional midnight express styling */
.header {
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
}

.user-dropdown-menu {
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
}
</style>
