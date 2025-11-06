<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireLogin();

// Get dashboard metrics
$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get inventory stats
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_items,
    SUM(CASE WHEN quantity > 10 THEN 1 ELSE 0 END) as in_stock,
    SUM(CASE WHEN quantity <= 10 AND quantity > 0 THEN 1 ELSE 0 END) as low_stock,
    SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END) as out_of_stock
    FROM inventory");
$inventoryStats = $stmt->fetch();

// Get delivery stats
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT 
    SUM(CASE WHEN status <> 'received' AND (warehouse_hidden IS NULL OR warehouse_hidden = 0) THEN 1 ELSE 0 END) as ongoing_deliveries,
    SUM(CASE WHEN status = 'received' AND DATE(received_date) = ? THEN 1 ELSE 0 END) as received_today
    FROM deliveries");
$stmt->execute([$today]);
$deliveryStats = $stmt->fetch();

// Get unread notifications count
$unreadNotifications = getUnreadNotifications($userId);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body style="background: #1a1a2e;">
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="main-content" style="background: #1a1a2e;">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid px-4" style="background: #1a1a2e;">
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="d-flex align-items-center mb-4">
                            <div class="me-3">
                                <i class="bi bi-speedometer2" style="font-size: 2.5rem; color: #e8f4fd;"></i>
                            </div>
                            <div>
                                <h2 class="mb-1 fw-bold" style="color: #e8f4fd;">Dashboard</h2>
                                <p class="mb-0" style="color: #b8c5d1;">Welcome back, <?php echo htmlspecialchars($username); ?>!</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-0" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <div style="width: 60px; height: 60px; border-radius: 12px; background: #2c3e50; display: flex; align-items: center; justify-content: center;">
                                            <i class="bi bi-box-seam" style="font-size: 1.5rem; color: #e8f4fd;"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <h3 class="mb-1 fw-bold" style="color: #e8f4fd; font-size: 2rem;"><?php echo $inventoryStats['total_items']; ?></h3>
                                        <p class="mb-0" style="color: #b8c5d1;">Total Items</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-0" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <div style="width: 60px; height: 60px; border-radius: 12px; background: #28a745; display: flex; align-items: center; justify-content: center;">
                                            <i class="bi bi-check-circle" style="font-size: 1.5rem; color: #ffffff;"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <h3 class="mb-1 fw-bold" style="color: #e8f4fd; font-size: 2rem;"><?php echo $inventoryStats['in_stock']; ?></h3>
                                        <p class="mb-0" style="color: #b8c5d1;">In Stock</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-0" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <div style="width: 60px; height: 60px; border-radius: 12px; background: #ffc107; display: flex; align-items: center; justify-content: center;">
                                            <i class="bi bi-exclamation-triangle" style="font-size: 1.5rem; color: #000000;"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <h3 class="mb-1 fw-bold" style="color: #e8f4fd; font-size: 2rem;"><?php echo $inventoryStats['low_stock']; ?></h3>
                                        <p class="mb-0" style="color: #b8c5d1;">Low Stock</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-0" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <div style="width: 60px; height: 60px; border-radius: 12px; background: #dc3545; display: flex; align-items: center; justify-content: center;">
                                            <i class="bi bi-x-circle" style="font-size: 1.5rem; color: #ffffff;"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <h3 class="mb-1 fw-bold" style="color: #e8f4fd; font-size: 2rem;"><?php echo $inventoryStats['out_of_stock']; ?></h3>
                                        <p class="mb-0" style="color: #b8c5d1;">Out of Stock</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12 mb-4">
                        <div class="card border-0 mb-4" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                            <div class="card-header py-3 d-flex justify-content-between align-items-center" style="background: #16213e; border-bottom: 1px solid #2c3e50;">
                                <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                                    <i class="bi bi-truck me-2"></i>Delivery Status
                                </h6>
                                <a href="deliveries.php" class="btn btn-sm" style="background: #2c3e50; color: #e8f4fd; border: none; border-radius: 8px;">
                                    <i class="bi bi-eye me-1"></i>View All Deliveries
                                </a>
                            </div>
                            <div class="card-body" style="background: #16213e;">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center p-3" style="background: #1a1a2e; border-radius: 12px; border: 1px solid #2c3e50;">
                                            <div class="me-3">
                                                <div style="width: 50px; height: 50px; border-radius: 10px; background: #17a2b8; display: flex; align-items: center; justify-content: center;">
                                                    <i class="bi bi-truck" style="font-size: 1.2rem; color: #ffffff;"></i>
                                                </div>
                                            </div>
                                            <div>
                                                <h4 class="mb-1 fw-bold" style="color: #e8f4fd; font-size: 1.5rem;"><?php echo $deliveryStats['ongoing_deliveries']; ?></h4>
                                                <p class="mb-0" style="color: #b8c5d1;">Ongoing Deliveries</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center p-3" style="background: #1a1a2e; border-radius: 12px; border: 1px solid #2c3e50;">
                                            <div class="me-3">
                                                <div style="width: 50px; height: 50px; border-radius: 10px; background: #28a745; display: flex; align-items: center; justify-content: center;">
                                                    <i class="bi bi-check-circle" style="font-size: 1.2rem; color: #ffffff;"></i>
                                                </div>
                                            </div>
                                            <div>
                                                <h4 class="mb-1 fw-bold" style="color: #e8f4fd; font-size: 1.5rem;"><?php echo $deliveryStats['received_today']; ?></h4>
                                                <p class="mb-0" style="color: #b8c5d1;">Received Today</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12 mb-4">
                        <div class="card border-0 mb-4" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                            <div class="card-header py-3 d-flex justify-content-between align-items-center" style="background: #16213e; border-bottom: 1px solid #2c3e50;">
                                <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                                    <i class="bi bi-exclamation-triangle me-2"></i>Low Stock Items
                                </h6>
                                <a href="inventory.php" class="btn btn-sm" style="background: #2c3e50; color: #e8f4fd; border: none; border-radius: 8px;">
                                    <i class="bi bi-eye me-1"></i>View All Inventory
                                </a>
                            </div>
                            <div class="card-body" style="background: #16213e;">
                                <div class="table-responsive">
                                    <table class="table table-hover" width="100%" cellspacing="0" style="color: #e8f4fd;">
                                        <thead style="background: #1a1a2e;">
                                            <tr>
                                                <th style="color: #e8f4fd; border-color: #2c3e50;"><i class="bi bi-box me-1"></i>Part Name</th>
                                                <th style="color: #e8f4fd; border-color: #2c3e50;"><i class="bi bi-award me-1"></i>Brand</th>
                                                <th style="color: #e8f4fd; border-color: #2c3e50;"><i class="bi bi-tags me-1"></i>Category</th>
                                                <th style="color: #e8f4fd; border-color: #2c3e50;"><i class="bi bi-upc-scan me-1"></i>SKU</th>
                                                <th style="color: #e8f4fd; border-color: #2c3e50;"><i class="bi bi-hash me-1"></i>Quantity</th>
                                                <th style="color: #e8f4fd; border-color: #2c3e50;"><i class="bi bi-geo-alt me-1"></i>Location</th>
                                                <th style="color: #e8f4fd; border-color: #2c3e50;"><i class="bi bi-info-circle me-1"></i>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $stmt = $pdo->query("SELECT * FROM inventory WHERE quantity <= 10 ORDER BY quantity ASC LIMIT 10");
                                            $lowStockItems = $stmt->fetchAll();
                                            if (count($lowStockItems) > 0) {
                                                foreach ($lowStockItems as $item) {
                                                    echo '<tr style="border-color: #2c3e50;">';
                                                    echo '<td class="fw-medium" style="color: #e8f4fd;">' . htmlspecialchars($item['name']) . '</td>';
                                                    echo '<td><span class="badge" style="background: #17a2b8; color: #ffffff;">' . htmlspecialchars($item['brand'] ?? 'N/A') . '</span></td>';
                                                    echo '<td><span class="badge" style="background: #6c757d; color: #ffffff;">' . htmlspecialchars($item['category']) . '</span></td>';
                                                    echo '<td><code style="background: #1a1a2e; color: #e8f4fd; border: 1px solid #2c3e50;">' . htmlspecialchars($item['sku']) . '</code></td>';
                                                    echo '<td><span class="badge" style="background: #ffc107; color: #000000;">' . htmlspecialchars($item['quantity']) . '</span></td>';
                                                    echo '<td style="color: #b8c5d1;">' . htmlspecialchars($item['location']) . '</td>';
                                                    if ($item['quantity'] == 0) {
                                                        echo '<td><span class="badge" style="background: #dc3545; color: #ffffff;"><i class="bi bi-x-circle me-1"></i>Out Of Stock</span></td>';
                                                    } else {
                                                        echo '<td><span class="badge" style="background: #ffc107; color: #000000;"><i class="bi bi-exclamation-triangle me-1"></i>Low Stock</span></td>';
                                                    }
                                                    echo '</tr>';
                                                }
                                            } else {
                                                echo '<tr style="border-color: #2c3e50;"><td colspan="7" class="text-center py-4" style="color: #b8c5d1;"><i class="bi bi-check-circle text-success me-2"></i>No low or out of stock items</td></tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dashboard.js"></script>
    
    <style>
        .table tbody tr:hover {
            background-color: #1a1a2e !important;
        }
        
        .card {
            transition: transform 0.2s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
        }
        
        .btn:hover {
            transform: translateY(-1px);
            transition: all 0.2s ease;
        }
    </style>
    
    <!-- Fallback clock script -->
    <script>
        // Fallback clock if main script fails
        setTimeout(function() {
            const timeEl = document.getElementById('liveTime');
            const dateEl = document.getElementById('liveDate');
            
            if (timeEl && timeEl.textContent === '--:--:--') {
                function updateClock() {
                    const now = new Date();
                    const time = now.toLocaleTimeString('en-US', {
                        hour12: false,
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit'
                    });
                    const date = now.toLocaleDateString('en-US', {
                        weekday: 'short',
                        month: 'short',
                        day: 'numeric',
                        year: 'numeric'
                    });
                    
                    timeEl.textContent = time;
                    dateEl.textContent = date;
                }
                
                updateClock();
                setInterval(updateClock, 1000);
            }
        }, 500);
    </script>
</body>
</html>