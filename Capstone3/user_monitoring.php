<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireLogin();
requireManager(); // Only managers can access monitoring

// Update last activity
updateLastActivity();

// Get all users with their last activity
$query = "
    SELECT
        u.id,
        u.username,
        u.email,
        u.role,
        u.last_activity,
        s.company_name,
        CASE
            WHEN u.last_activity IS NULL THEN 'offline'
            WHEN u.last_activity = '2000-01-01 00:00:00' THEN 'offline'
            WHEN u.last_activity > DATE_SUB(NOW(), INTERVAL 15 MINUTE) THEN 'online'
            ELSE 'offline'
        END as status
    FROM
        users u
    LEFT JOIN
        suppliers s ON u.id = s.user_id
    ORDER BY
        CASE WHEN u.last_activity IS NULL OR u.last_activity = '2000-01-01 00:00:00' THEN 1 ELSE 0 END,
        u.last_activity DESC,
        u.username ASC
";try {
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    // If last_activity column doesn't exist, fall back to showing all users as offline
    $query = "
        SELECT 
            u.id,
            u.username,
            u.email,
            u.role,
            NULL as last_activity,
            s.company_name,
            'offline' as status
        FROM 
            users u
        LEFT JOIN 
            suppliers s ON u.id = s.user_id
        ORDER BY 
            u.username ASC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll();
}

// Count online users
$online_count = 0;
$offline_count = 0;

foreach ($users as $user) {
    if ($user['status'] === 'online') $online_count++;
    else $offline_count++;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Monitoring - Warehouse Management System</title>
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
        
        .status-online {
            color: #28a745;
        }
        .status-offline {
            color: #6c757d;
        }
        .user-card {
            transition: all 0.3s ease;
            border: 1px solid #2c3e50;
            background: #16213e;
            border-radius: 15px;
        }
        .user-card:hover {
            transform: translateY(-2px);
            border-color: #17a2b8;
            background: #1a1a2e;
        }
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
        }
        .online-badge {
            background: #28a745 !important;
            color: #ffffff !important;
        }
        .offline-badge {
            background: #6c757d !important;
            color: #ffffff !important;
        }
        .stats-card {
            background: #16213e !important;
            color: #e8f4fd !important;
            border: 1px solid #2c3e50 !important;
            border-radius: 15px !important;
        }
        .stats-card .card-body {
            padding: 1.5rem;
        }
        .stats-card .text-xs {
            color: #b8c5d1 !important;
        }
        .stats-card .h5 {
            color: #e8f4fd !important;
        }
        .table th {
            background: #1a1a2e !important;
            border-bottom: 2px solid #2c3e50 !important;
            font-weight: 600;
            color: #e8f4fd !important;
            padding: 1rem 0.75rem;
        }
        .table tbody td {
            padding: 0.75rem;
            vertical-align: middle;
            border-bottom: 1px solid #2c3e50;
            color: #e8f4fd;
        }
        .table tbody tr:hover {
            background: #16213e !important;
        }
        
        /* Custom hover effects */
        .card:hover {
            transform: translateY(-2px);
        }
        
        .btn:hover {
            transform: translateY(-1px);
        }
        
        .table tbody tr:hover {
            background: #16213e !important;
        }
        
        /* Role badges */
        .badge.bg-primary {
            background: #17a2b8 !important;
            color: #ffffff !important;
        }
        
        .badge.bg-success {
            background: #28a745 !important;
            color: #ffffff !important;
        }
        
        .badge.bg-white {
            background: #17a2b8 !important;
            color: #ffffff !important;
        }
        
        /* User info styling */
        .fw-bold {
            color: #e8f4fd !important;
        }
        
        .text-muted {
            color: #b8c5d1 !important;
        }
        
        /* Icon styling */
        .bi-person-circle {
            color: #17a2b8 !important;
        }
        
        .bi-circle-fill.text-success {
            color: #28a745 !important;
        }
        
        .bi-circle-fill.text-muted {
            color: #6c757d !important;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="main-content">
            <?php include 'includes/header.php'; ?>

            <div class="container-fluid px-4">
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="d-flex align-items-center mb-4">
                            <div class="me-3">
                                <div style="width: 60px; height: 60px; background: #2c3e50; border-radius: 15px; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-eye" style="font-size: 2rem; color: #e8f4fd;"></i>
                                </div>
                            </div>
                            <div>
                                <h2 class="mb-1 fw-bold" style="color: #e8f4fd;">User Monitoring</h2>
                                <p class="mb-0" style="color: #b8c5d1;">Monitor user activity and online status</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-6 col-md-6 mb-4">
                        <div class="card stats-card h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-uppercase mb-1">
                                            Online Now
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold"><?php echo $online_count; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <div style="width: 50px; height: 50px; background: #28a745; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            <i class="bi bi-circle-fill" style="color: #ffffff; font-size: 1.5rem;"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6 col-md-6 mb-4">
                        <div class="card stats-card h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-uppercase mb-1">
                                            Offline
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold"><?php echo $offline_count; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <div style="width: 50px; height: 50px; background: #6c757d; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            <i class="bi bi-circle-fill" style="color: #ffffff; font-size: 1.5rem;"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- User Status Table -->
                <div class="card" style="background: #16213e; border: 1px solid #2c3e50; border-radius: 15px;">
                    <div class="card-header py-3" style="background: #16213e; border-bottom: 1px solid #2c3e50; border-radius: 15px 15px 0 0;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                                <i class="bi bi-people me-2"></i>User Activity Status
                            </h6>
                            <span class="badge fw-semibold" style="background: #17a2b8; color: #ffffff;"><?php echo count($users); ?> Total Users</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th>Company</th>
                                        <th>Status</th>
                                        <th>Last Activity</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="me-3">
                                                        <div style="width: 40px; height: 40px; background: #2c3e50; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                            <i class="bi bi-person-circle" style="font-size: 1.5rem; color: #e8f4fd;"></i>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($user['username']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $user['role'] === 'manager' ? 'primary' : 'success'; ?>">
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $user['role'] === 'supplier' ? htmlspecialchars($user['company_name'] ?: 'N/A') : '-'; ?></td>
                                            <td>
                                                <?php if ($user['status'] === 'online'): ?>
                                                    <span class="badge online-badge status-badge">
                                                        <i class="bi bi-circle-fill me-1" style="color: #ffffff;"></i>Online
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge offline-badge status-badge">
                                                        <i class="bi bi-circle-fill me-1" style="color: #ffffff;"></i>Offline
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($user['last_activity'] && $user['last_activity'] !== '2000-01-01 00:00:00'): ?>
                                                    <span title="<?php echo date('M d, Y H:i:s', strtotime($user['last_activity'])); ?>">
                                                        <?php echo date('M d, H:i', strtotime($user['last_activity'])); ?>
                                                    </span>
                                                <?php elseif ($user['last_activity'] === '2000-01-01 00:00:00'): ?>
                                                    <span class="text-muted">Logged out</span>
                                                <?php else: ?>
                                                    <span class="text-muted">Never</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>