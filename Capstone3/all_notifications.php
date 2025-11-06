<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireLogin();

// Mark notification as read when "View" is clicked
if (isset($_GET['view_notification_id'])) {
    $notification_id = (int)$_GET['view_notification_id'];
    
    try {
        $stmt = $pdo->prepare("UPDATE notification_logs SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $_SESSION['user_id']]);
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Mark notification as read and redirect to the relevant page
if (isset($_POST['mark_read_and_redirect'])) {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $message = "Invalid security token. Please try again.";
        $messageType = "danger";
    } else {
        $notification_id = (int)$_POST['notification_id'];
        $redirect_url = sanitizeInput($_POST['redirect_url'], 'url');
        
        // Validate redirect URL to prevent open redirect attacks
        $allowedUrls = ['inventory.php', 'deliveries.php', 'supplier_deliveries.php', 'supply_chain.php', 'supplier_messages.php'];
        $redirect_url = in_array($redirect_url, $allowedUrls) ? $redirect_url : 'dashboard.php';
        
        try {
            // Mark the notification as read
            $stmt = $pdo->prepare("UPDATE notification_logs SET is_read = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$notification_id, $_SESSION['user_id']]);
            
            // Redirect to the relevant page
            header("Location: " . htmlspecialchars($redirect_url, ENT_QUOTES, 'UTF-8'));
            exit;
        } catch (PDOException $e) {
            error_log("Database error in all_notifications.php: " . $e->getMessage());
            $message = "An error occurred. Please try again.";
            $messageType = "danger";
        }
    }
}

// Mark notification as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $message = "Invalid security token. Please try again.";
        $messageType = "danger";
    } else {
        $notification_id = (int)$_POST['notification_id'];
        
        try {
            $stmt = $pdo->prepare("UPDATE notification_logs SET is_read = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$notification_id, $_SESSION['user_id']]);
            
            $message = "Notification marked as read";
            $messageType = "success";
        } catch (PDOException $e) {
            error_log("Database error in all_notifications.php: " . $e->getMessage());
            $message = "An error occurred. Please try again.";
            $messageType = "danger";
        }
    }
}

// Mark all notifications as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $message = "Invalid security token. Please try again.";
        $messageType = "danger";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE notification_logs SET is_read = 1 WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            $message = "All notifications marked as read";
            $messageType = "success";
        } catch (PDOException $e) {
            error_log("Database error in all_notifications.php: " . $e->getMessage());
            $message = "An error occurred. Please try again.";
            $messageType = "danger";
        }
    }
}

// Clear all notifications
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_all_notifications'])) {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $message = "Invalid security token. Please try again.";
        $messageType = "danger";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM notification_logs WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            $message = "All notifications cleared successfully";
            $messageType = "success";
        } catch (PDOException $e) {
            error_log("Database error in all_notifications.php: " . $e->getMessage());
            $message = "An error occurred. Please try again.";
            $messageType = "danger";
        }
    }
}

// Get notifications with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Validate and sanitize pagination parameters
$limit = max(1, min(100, (int)$limit)); // Ensure limit is between 1 and 100
$offset = max(0, (int)$offset); // Ensure offset is non-negative

$query = "
    SELECT n.*, u.username, u.id as user_id 
    FROM notification_logs n
    LEFT JOIN users u ON n.user_id = u.id
    WHERE n.user_id = ? 
    ORDER BY n.is_read ASC, n.created_at DESC
    LIMIT ? OFFSET ?
";
$stmt = $pdo->prepare($query);
$stmt->bindValue(1, $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$notifications = $stmt->fetchAll();

// Group notifications into 'today' and 'earlier' while maintaining unread-first order
$todayNotifications = [];
$earlierNotifications = [];
$todayDate = (new DateTime())->format('Y-m-d');
foreach ($notifications as $n) {
    $nDate = date('Y-m-d', strtotime($n['created_at']));
    if ($nDate === $todayDate) {
        $todayNotifications[] = $n;
    } else {
        $earlierNotifications[] = $n;
    }
}

// Combine notifications maintaining the unread-first order from the database
$allNotifications = array_merge($todayNotifications, $earlierNotifications);

// Get total notifications count for pagination
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notification_logs WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$totalNotifications = $stmt->fetchColumn();
$totalPages = ceil($totalNotifications / $limit);

// Get unread notifications count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notification_logs WHERE user_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user_id']]);
$unreadNotifications = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Notifications - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        body {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
        }
        
        .main-content {
            background: #1a1a2e !important;
        }
        
        /* Use midnight express colors */
        :root {
            --midnight: #1a1a2e;
            --midnight-light: #16213e;
            --midnight-border: #2c3e50;
        }

        .notification-list-page {
            max-height: none;
        }

        .notification-item {
            border: 1px solid #2c3e50;
            border-radius: 12px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            background: #16213e;
        }

        .notification-item:hover {
            transform: translateY(-2px);
            border-color: #17a2b8;
            background: #1a1a2e;
        }

        .notification-item.unread {
            border-left: 4px solid #17a2b8 !important;
            background: #16213e !important;
        }

        .notification-actions {
            display: flex;
            justify-content: flex-end;
            padding: 8px 12px;
            background: #1a1a2e;
            border-top: 1px solid #2c3e50;
            border-radius: 0 0 12px 12px;
        }

        .pagination-container {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }

        .page-link {
            transition: all 0.3s ease;
            background: #16213e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
        }

        .page-link:hover {
            transform: translateY(-1px);
            background: #1a1a2e;
            color: #e8f4fd;
            border-color: #17a2b8;
        }

        .page-item.active .page-link {
            background: #17a2b8;
            color: #ffffff;
            border-color: #17a2b8;
        }

        .page-item.disabled .page-link {
            background: #2c3e50;
            color: #6c757d;
            border-color: #2c3e50;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .card {
            transition: all 0.3s ease;
            background: #16213e;
            border: 1px solid #2c3e50;
            border-radius: 15px;
        }

        .card:hover {
            transform: translateY(-1px);
        }

        .card-header {
            background: #16213e !important;
            border-bottom: 1px solid #2c3e50 !important;
            color: #e8f4fd !important;
        }

        .card-header .bi, .card-header h6 {
            color: #e8f4fd !important;
        }

        .card-body {
            background: #16213e;
            color: #e8f4fd;
        }

        /* Notification icon styling */
        .notification-icon > div {
            background: #2c3e50 !important;
            width: 100%;
            height: 100%;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notification-icon .bi {
            color: #e8f4fd !important;
        }

        /* Button styling */
        .btn-view-details {
            padding: 6px 12px !important;
            font-size: 0.85rem !important;
            margin: 0;
            border-radius: 8px;
        }

        .notification-item { 
            position: relative; 
        }
        
        .notification-item .btn-view-details { 
            min-width: 110px; 
        }
        
        .notification-actions {
            position: absolute;
            right: 16px;
            top: 30px;
            left: auto;
            padding: 0;
            background: transparent;
            border-top: none;
        }
        
        .notification-actions .btn { 
            margin: 0; 
        }
        
        @media (max-width: 576px) {
            .notification-item .btn-view-details { 
                min-width: 90px; 
            }
            .notification-actions { 
                position: static; 
                padding: 12px; 
                border-top: 1px solid #2c3e50; 
                background: #1a1a2e; 
            }
        }

        /* Text styling */
        .text-dark {
            color: #e8f4fd !important;
        }

        .text-muted {
            color: #b8c5d1 !important;
        }

        /* Badge styling */
        .badge {
            border-radius: 6px;
        }

        .badge.bg-warning {
            background: #ffc107 !important;
            color: #000000 !important;
        }

        .badge.bg-primary {
            background: #17a2b8 !important;
            color: #ffffff !important;
        }

        .badge.bg-secondary {
            background: #6c757d !important;
            color: #ffffff !important;
        }

        /* Alert styling */
        .alert {
            border-radius: 10px;
            border: 1px solid #2c3e50;
        }

        .alert-danger {
            background: #16213e;
            color: #dc3545;
            border-color: #dc3545;
        }

        .alert-success {
            background: #16213e;
            color: #28a745;
            border-color: #28a745;
        }

        /* Button styling */
        .btn-light {
            background: #2c3e50 !important;
            color: #e8f4fd !important;
            border: none !important;
        }

        .btn-light:hover {
            background: #34495e !important;
            color: #e8f4fd !important;
        }

        .btn-danger {
            background: #dc3545 !important;
            color: #ffffff !important;
            border: none !important;
        }

        .btn-danger:hover {
            background: #c82333 !important;
            color: #ffffff !important;
        }

        .btn-primary {
            background: #17a2b8 !important;
            color: #ffffff !important;
            border: none !important;
        }

        .btn-primary:hover {
            background: #138496 !important;
            color: #ffffff !important;
        }

        .btn-outline-secondary {
            background: #2c3e50 !important;
            color: #e8f4fd !important;
            border: 1px solid #2c3e50 !important;
        }

        .btn-outline-secondary:hover {
            background: #34495e !important;
            color: #e8f4fd !important;
            border-color: #34495e !important;
        }

        /* Pagination card styling */
        .pagination-container .card {
            background: #16213e;
            border: 1px solid #2c3e50;
        }

        .pagination-container .card-body {
            background: #16213e;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php if (isManager()): ?>
            <?php include 'includes/sidebar.php'; ?>
        <?php else: ?>
            <?php include 'includes/supplier_sidebar.php'; ?>
        <?php endif; ?>
        
        <!-- Main Content -->
        <div class="main-content">
            <?php if (isManager()): ?>
                <?php include 'includes/header.php'; ?>
            <?php else: ?>
                <?php include 'includes/supplier_header.php'; ?>
            <?php endif; ?>
            
            <div class="container-fluid px-4">
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="d-flex align-items-center mb-3">
                            <div class="me-3">
                                <div style="width: 60px; height: 60px; background: #2c3e50; border-radius: 15px; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-bell-fill" style="font-size: 2rem; color: #e8f4fd;"></i>
                                </div>
                            </div>
                            <div>
                                <h2 class="mb-0 fw-bold" style="color: #e8f4fd;">All Notifications</h2>
                                <p class="mb-0" style="color: #b8c5d1;">Manage and view all your system notifications</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (isset($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show mt-3" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <div class="card mt-3" style="border-radius: 15px;">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center" style="border-radius: 15px 15px 0 0;">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-bell me-2" style="font-size: 1.2rem;"></i>
                            <h6 class="m-0 font-weight-bold">Notifications</h6>
                            <?php if ($unreadNotifications > 0): ?>
                                <span class="badge bg-warning text-dark ms-2"><?php echo $unreadNotifications; ?> unread</span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex gap-2">
                            <form action="" method="POST">
                                <?php echo getCSRFTokenInput(); ?>
                                <button type="submit" name="mark_all_read" class="btn btn-sm btn-light">
                                    <i class="bi bi-check-circle me-1"></i> Mark All as Read
                                </button>
                            </form>
                            <form action="" method="POST" onsubmit="return confirmClearAllNotifications();">
                                <?php echo getCSRFTokenInput(); ?>
                                <button type="submit" name="clear_all_notifications" class="btn btn-sm btn-danger">
                                    <i class="bi bi-trash me-1"></i> Clear All
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="notification-list notification-list-page">
                            <?php if (count($allNotifications) > 0): ?>
                                <?php foreach ($allNotifications as $notification): ?>

                                    <?php
                                    $notificationLink = '#';
                                    if ($notification['notification_type'] == 'message') {
                                        $notificationLink = isManager() ? 'supply_chain.php' : 'supplier_messages.php';
                                    } elseif ($notification['notification_type'] == 'delivery') {
                                        $notificationLink = isManager() ? 'deliveries.php' : 'supplier_deliveries.php';
                                    } elseif ($notification['notification_type'] == 'stock') {
                                        $notificationLink = 'inventory.php';
                                    }
                                    ?>
                                    <div class="notification-item <?php echo $notification['is_read'] ? '' : 'unread'; ?>" style="border-radius: 12px; margin-bottom: 15px; transition: all 0.3s ease;">
                                        <div class="d-flex p-4 align-items-center">
                                            <div class="notification-icon me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 12px; flex-shrink: 0;">
                                                <?php if ($notification['notification_type'] == 'message'): ?>
                                                    <div style="background: #2c3e50; width: 100%; height: 100%; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                                        <i class="bi bi-envelope" style="font-size: 1.2rem;"></i>
                                                    </div>
                                                <?php elseif ($notification['notification_type'] == 'delivery'): ?>
                                                    <div style="background: #2c3e50; width: 100%; height: 100%; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                                        <i class="bi bi-truck" style="font-size: 1.2rem;"></i>
                                                    </div>
                                                <?php elseif ($notification['notification_type'] == 'stock'): ?>
                                                    <div style="background: #2c3e50; width: 100%; height: 100%; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                                        <i class="bi bi-box-seam" style="font-size: 1.2rem;"></i>
                                                    </div>
                                                <?php else: ?>
                                                    <div style="background: #2c3e50; width: 100%; height: 100%; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                                        <i class="bi bi-info-circle" style="font-size: 1.2rem;"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="notification-content flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <p class="mb-1 fw-semibold" style="font-size: 1rem; line-height: 1.4;">
                                                        <?php echo htmlspecialchars($notification['message']); ?>
                                                    </p>
                                                    <?php if (!$notification['is_read']): ?>
                                                        <span class="badge bg-primary" style="font-size: 0.7rem; margin-left: 10px;">New</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted d-flex align-items-center">
                                                        <i class="bi bi-clock me-1"></i>
                                                        <?php echo date('M d, Y H:i', strtotime($notification['created_at'])); ?>
                                                    </small>
                                                    <span class="badge bg-secondary" style="font-size: 0.7rem;">
                                                        <?php echo ucfirst($notification['notification_type']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="notification-actions">
                                            <div class="justify-content-end" style="width:100%; padding:12px 12px 12px 12px;">
                                                <div style="margin-left:auto;">
                                                    <?php if ($notification['notification_type'] === 'stock'): ?>
                                                        <form action="" method="POST">
                                                            <?php echo getCSRFTokenInput(); ?>
                                                            <input type="hidden" name="notification_id" value="<?php echo htmlspecialchars($notification['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                                            <input type="hidden" name="redirect_url" value="<?php echo htmlspecialchars($notificationLink, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <button type="submit" name="mark_read_and_redirect" class="btn btn-primary btn-sm btn-view-details">
                                                                <i class="bi bi-eye me-1"></i> View Details
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <?php if (!$notification['is_read']): ?>
                                                            <form action="" method="POST">
                                                                <?php echo getCSRFTokenInput(); ?>
                                                                <input type="hidden" name="notification_id" value="<?php echo htmlspecialchars($notification['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                                                <button type="submit" name="mark_read" class="btn btn-outline-secondary btn-sm btn-view-details">
                                                                    <i class="bi bi-check2 me-1"></i> Mark as Read
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>

                            <?php else: ?>
                                <div class="text-center py-5">
                                    <div class="mb-4">
                                        <i class="bi bi-bell-slash" style="font-size: 4rem; color: #2c3e50; opacity: 0.3;"></i>
                                    </div>
                                    <h5 class="mb-2" style="color: #b8c5d1;">No notifications found</h5>
                                    <p class="mb-0" style="color: #b8c5d1;">You're all caught up! No new notifications at the moment.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($totalPages > 1): ?>
                            <div class="pagination-container mt-4">
                                <div class="card shadow-sm border-0" style="border-radius: 12px;">
                                    <div class="card-body py-3">
                                        <nav aria-label="Notifications pagination">
                                            <ul class="pagination justify-content-center mb-0">
                                                <!-- Previous Button -->
                                                <?php if ($page > 1): ?>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?page=<?php echo htmlspecialchars($page - 1, ENT_QUOTES, 'UTF-8'); ?>" aria-label="Previous">
                                                            &laquo; Previous
                                                        </a>
                                                    </li>
                                                <?php else: ?>
                                                    <li class="page-item disabled">
                                                        <span class="page-link">&laquo; Previous</span>
                                                    </li>
                                                <?php endif; ?>

                                                <!-- Centered page indicator -->
                                                <li class="page-item active">
                                                    <span class="page-link"><?php echo htmlspecialchars($page, ENT_QUOTES, 'UTF-8'); ?></span>
                                                </li>

                                                <!-- Next Button -->
                                                <?php if ($page < $totalPages): ?>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?page=<?php echo htmlspecialchars($page + 1, ENT_QUOTES, 'UTF-8'); ?>" aria-label="Next">
                                                            Next &raquo;
                                                        </a>
                                                    </li>
                                                <?php else: ?>
                                                    <li class="page-item disabled">
                                                        <span class="page-link">Next &raquo;</span>
                                                    </li>
                                                <?php endif; ?>
                                            </ul>
                                        </nav>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dashboard.js"></script>
    <script>
        function confirmClearAllNotifications() {
            return confirm("Are you sure you want to clear all notifications? This action cannot be undone.");
        }
    </script>
</body>
</html>

