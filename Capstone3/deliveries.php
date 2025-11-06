<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireLogin();

// Process form submissions
$message = '';
$messageType = '';

// Delete all received deliveries (hide from warehouse system only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_all_received'])) {
    try {
        // Get count of received deliveries before deletion
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM deliveries WHERE status = 'received'");
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        
        if ($count > 0) {
            // Mark received deliveries as hidden from warehouse system
            $stmt = $pdo->prepare("UPDATE deliveries SET warehouse_hidden = 1 WHERE status = 'received'");
            $stmt->execute();
            
            // Log the activity
            $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
            $stmt->execute([
                $_SESSION['user_id'], 
                "Hidden all received deliveries from warehouse system ($count items) - supplier records preserved"
            ]);
            
            $message = "All received deliveries have been removed from warehouse system. Supplier delivery records remain intact.";
            $messageType = "success";
        } else {
            $message = "No received deliveries to remove";
            $messageType = "warning";
        }
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Mark delivery as received
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_received'])) {
    $delivery_id = (int)$_POST['delivery_id'];
    
    try {
        // Get delivery details
        $stmt = $pdo->prepare("SELECT d.*, i.sku, i.name as item_name, i.brand, s.company_name, s.user_id as supplier_user_id 
                              FROM deliveries d 
                              JOIN inventory i ON d.item_id = i.id 
                              JOIN suppliers s ON d.supplier_id = s.id 
                              WHERE d.id = ?");
        $stmt->execute([$delivery_id]);
        $delivery = $stmt->fetch();
        
        if (!$delivery) {
            $message = "Delivery not found";
            $messageType = "danger";
        } else {
            // Update delivery status
            $stmt = $pdo->prepare("UPDATE deliveries SET status = 'received', received_date = NOW() WHERE id = ?");
            $stmt->execute([$delivery_id]);
            
            // Update inventory quantity
            $stmt = $pdo->prepare("UPDATE inventory SET quantity = quantity + ? WHERE id = ?");
            $stmt->execute([$delivery['quantity'], $delivery['item_id']]);
            
            // Sync Supplier Orders report: set received_date and status to 'received' on matching order
            try {
                $orderLookup = $pdo->prepare("SELECT id FROM order_reports WHERE supplier_id = ? AND item_id = ? AND (received_date IS NULL OR received_date = '0000-00-00 00:00:00') ORDER BY order_date DESC LIMIT 1");
                $orderLookup->execute([$delivery['supplier_id'], $delivery['item_id']]);
                $orderRow = $orderLookup->fetch();
                if ($orderRow && !empty($orderRow['id'])) {
                    $orderUpdate = $pdo->prepare("UPDATE order_reports SET received_date = NOW(), status = 'received' WHERE id = ?");
                    $orderUpdate->execute([$orderRow['id']]);
                }
            } catch (PDOException $e) {
                // Do not block receiving if report sync fails
            }

            // Send notification to supplier
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read) 
                                  VALUES (?, ?, ?, 0)");
            $stmt->execute([
                $_SESSION['user_id'], 
                $delivery['supplier_user_id'], 
                "Delivery received. {$delivery['quantity']} {$delivery['item_name']} (SKU: {$delivery['sku']}) added to inventory."
            ]);
            
            // Create notification for supplier
            $stmt = $pdo->prepare("INSERT INTO notification_logs (user_id, notification_type, message, is_read) 
                                  VALUES (?, 'delivery', ?, 0)");
            $stmt->execute([
                $delivery['supplier_user_id'], 
                "A delivery has been received"
            ]);
            
            // Log the activity
            $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
            $stmt->execute([
                $_SESSION['user_id'], 
                "Marked a delivery as received. {$delivery['quantity']} {$delivery['item_name']} added to inventory."
            ]);
            
            $message = "Delivery marked as received successfully";
            $messageType = "success";
        }
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Pagination settings
$items_per_page = 15;
$current_page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Ensure warehouse_hidden column exists
try {
    $stmt = $pdo->prepare("ALTER TABLE deliveries ADD COLUMN warehouse_hidden TINYINT(1) DEFAULT 0");
    $stmt->execute();
} catch (PDOException $e) {
    // Column might already exist, ignore error
}

// Get deliveries with filter and pagination
$status_filter = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';

// Map legacy 'ongoing' filter to non-received statuses
// New statuses supported: order_placed, preparing, out_for_delivery, received
// For the warehouse view, "Ongoing" means anything not received
$is_ongoing_filter = ($status_filter === 'ongoing');

// Get total count for pagination (exclude hidden deliveries from warehouse system)
$count_query = "SELECT COUNT(*) as total 
                FROM deliveries d 
                JOIN inventory i ON d.item_id = i.id 
                JOIN suppliers s ON d.supplier_id = s.id 
                WHERE (d.warehouse_hidden IS NULL OR d.warehouse_hidden = 0)";
$count_params = [];

if ($is_ongoing_filter) {
    $count_query .= " AND d.status != 'received'";
} elseif (!empty($status_filter)) {
    $count_query .= " AND d.status = ?";
    $count_params[] = $status_filter;
}

$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($count_params);
$total_items = $count_stmt->fetch()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Get deliveries with pagination (exclude hidden deliveries from warehouse system)
$query = "SELECT d.*, i.name as item_name, i.sku, i.brand, s.company_name 
          FROM deliveries d 
          JOIN inventory i ON d.item_id = i.id 
          JOIN suppliers s ON d.supplier_id = s.id 
          WHERE (d.warehouse_hidden IS NULL OR d.warehouse_hidden = 0)";
$params = [];

if ($is_ongoing_filter) {
    $query .= " AND d.status != 'received'";
} elseif (!empty($status_filter)) {
    $query .= " AND d.status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY d.created_at DESC LIMIT " . (int)$items_per_page . " OFFSET " . (int)$offset;

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$deliveries = $stmt->fetchAll();

// Function to get item price from supplier inventory or use default
function getItemPrice($pdo, $item_name, $brand, $supplier_id) {
    try {
        // Try to get price from supplier_inventory first
        $stmt = $pdo->prepare("SELECT price FROM supplier_inventory WHERE item_name = ? AND brand = ? AND supplier_id = ? LIMIT 1");
        $stmt->execute([$item_name, $brand, $supplier_id]);
        $result = $stmt->fetch();
        
        if ($result && $result['price'] > 0) {
            return (float)$result['price'];
        }
        
        // If not found in supplier_inventory, try to get from any supplier_inventory with same item_name and brand
        $stmt = $pdo->prepare("SELECT price FROM supplier_inventory WHERE item_name = ? AND brand = ? LIMIT 1");
        $stmt->execute([$item_name, $brand]);
        $result = $stmt->fetch();
        
        if ($result && $result['price'] > 0) {
            return (float)$result['price'];
        }
        
        // Try to get price from main inventory table as fallback
        $stmt = $pdo->prepare("SELECT price FROM inventory WHERE name = ? AND brand = ? LIMIT 1");
        $stmt->execute([$item_name, $brand]);
        $result = $stmt->fetch();
        
        if ($result && $result['price'] > 0) {
            return (float)$result['price'];
        }
        
        // Try to get any price for the item name from inventory
        $stmt = $pdo->prepare("SELECT price FROM inventory WHERE name = ? LIMIT 1");
        $stmt->execute([$item_name]);
        $result = $stmt->fetch();
        
        if ($result && $result['price'] > 0) {
            return (float)$result['price'];
        }
        
        // Try to get price from deliveries table if it exists
        $stmt = $pdo->prepare("SELECT unit_price FROM deliveries WHERE item_id = (SELECT id FROM inventory WHERE name = ? LIMIT 1) ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$item_name]);
        $result = $stmt->fetch();
        
        if ($result && $result['unit_price'] > 0) {
            return (float)$result['unit_price'];
        }
        
        // Use a default reasonable price if no price is found
        return 100.00; // Default price instead of 0.00
    } catch (PDOException $e) {
        return 100.00; // Default price instead of 0.00
    }
}

// Add price and total price to each delivery
foreach ($deliveries as &$delivery) {
    $delivery['unit_price'] = getItemPrice($pdo, $delivery['item_name'], $delivery['brand'], $delivery['supplier_id']);
    $delivery['total_price'] = $delivery['quantity'] * $delivery['unit_price'];
}

// Separate ongoing and received deliveries
$ongoing_deliveries = array_filter($deliveries, function($delivery) {
    return $delivery['status'] !== 'received';
});

$received_deliveries = array_filter($deliveries, function($delivery) {
    return $delivery['status'] === 'received';
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deliveries - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/deliveries.css">
    <style>
        /* Timeline Styling - Midnight Express Theme */
        .timeline {
            position: relative;
            padding-left: 2rem;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 1rem;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 50%, #2c3e50 100%);
            border-radius: 2px;
            box-shadow: 0 0 10px rgba(44, 62, 80, 0.3);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 1.5rem;
            padding-left: 2rem;
            transition: all 0.3s ease;
        }
        
        .timeline-item:hover {
            transform: translateX(5px);
        }
        
        .timeline-marker {
            position: absolute;
            left: -1.5rem;
            top: 0.5rem;
            width: 1.2rem;
            height: 1.2rem;
            border-radius: 50%;
            border: 3px solid #1a1a2e;
            box-shadow: 0 3px 8px rgba(0,0,0,0.4);
            transition: all 0.3s ease;
            z-index: 2;
        }
        
        .timeline-content {
            background: #1a1a2e;
            padding: 1.2rem;
            border-radius: 12px;
            border: 1px solid #2c3e50;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .timeline-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #17a2b8 0%, #28a745 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .timeline-content:hover {
            background: #16213e;
            border-color: #17a2b8;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(23, 162, 184, 0.2);
        }
        
        .timeline-content:hover::before {
            opacity: 1;
        }
        
        .timeline-title {
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #e8f4fd;
            transition: color 0.3s ease;
        }
        
        .timeline-desc {
            font-size: 0.85rem;
            color: #b8c5d1;
            margin: 0;
            line-height: 1.4;
            transition: color 0.3s ease;
        }
        
        .timeline-content:hover .timeline-title {
            color: #17a2b8;
        }
        
        .timeline-content:hover .timeline-desc {
            color: #e8f4fd;
        }
        
        .timeline-item.active .timeline-marker {
            transform: scale(1.3);
            box-shadow: 0 5px 15px rgba(23, 162, 184, 0.4);
            border-color: #17a2b8;
        }
        
        .timeline-item.active .timeline-content {
            background: #16213e;
            border-color: #17a2b8;
            box-shadow: 0 5px 20px rgba(23, 162, 184, 0.3);
        }
        
        .timeline-item.active .timeline-content::before {
            opacity: 1;
        }
        
        .timeline-item.active .timeline-title {
            color: #17a2b8;
        }
        
        .timeline-item.completed .timeline-marker {
            background: #28a745 !important;
            border-color: #28a745;
            box-shadow: 0 3px 10px rgba(40, 167, 69, 0.4);
        }
        
        .timeline-item.completed .timeline-content {
            background: #1a1a2e;
            border-color: #28a745;
        }
        
        .timeline-item.completed .timeline-content::before {
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
            opacity: 0.7;
        }
        
        .timeline-item.completed .timeline-title {
            color: #28a745;
        }
        
        .timeline-item.completed .timeline-desc {
            color: #b8c5d1;
        }
    </style>
</head>
<body style="background: #1a1a2e;">
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="main-content" style="background: #1a1a2e;">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid px-4">
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="d-flex align-items-center mb-4">
                            <div class="me-3">
                                <div style="width: 60px; height: 60px; border-radius: 12px; background: #2c3e50; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-truck" style="font-size: 1.5rem; color: #e8f4fd;"></i>
                                </div>
                            </div>
                            <div>
                                <h2 class="mb-1 fw-bold" style="color: #e8f4fd;">Deliveries</h2>
                                <p class="mb-0" style="color: #b8c5d1;">Track and manage incoming deliveries from suppliers</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show mt-3" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Filter Section -->
                <div class="card border-0 mb-4" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                    <div class="card-header py-3" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                                <i class="bi bi-funnel me-2"></i>Delivery Filter
                            </h6>
                        <form action="" method="GET" class="d-flex">
                            <input type="hidden" name="page" value="1">
                                <select name="status" class="form-select" onchange="this.form.submit()" 
                                        style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd; min-width: 150px;">
                                <option value="">All Statuses</option>
                                <option value="ongoing" <?php echo $status_filter === 'ongoing' ? 'selected' : ''; ?>>Ongoing</option>
                                <option value="received" <?php echo $status_filter === 'received' ? 'selected' : ''; ?>>Received</option>
                            </select>
                        </form>
                        </div>
                    </div>
                </div>

                <!-- Ongoing Deliveries Section -->
                <?php if (empty($status_filter) || $status_filter === 'ongoing'): ?>
                <div class="card border-0 mb-4" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                    <div class="card-header py-3" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                        <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                            <i class="bi bi-clock-history me-2"></i>Ongoing Deliveries 
                            <span class="badge ms-2" style="background: #ffc107; color: #000000;"><?php echo count($ongoing_deliveries); ?></span>
                        </h6>
                    </div>
                    <div class="card-body p-0" style="background: #16213e;">
                        <div class="table-responsive" style="overflow-x: hidden;">
                            <table class="table table-hover mb-0" width="100%" cellspacing="0" style="min-width: 100%;">
                                <thead style="background: #1a1a2e;">
                                    <tr>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 15%; border-color: #2c3e50;">
                                            <i class="bi bi-building me-1"></i>Supplier
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 20%; border-color: #2c3e50;">
                                            <i class="bi bi-box me-1"></i>Item
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 10%; border-color: #2c3e50;">
                                            <i class="bi bi-award me-1"></i>Brand
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 8%; border-color: #2c3e50;">
                                            <i class="bi bi-hash me-1"></i>Qty
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 10%; border-color: #2c3e50;">
                                            <i class="bi bi-currency-dollar me-1"></i>Unit Price
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 10%; border-color: #2c3e50;">
                                            <i class="bi bi-calculator me-1"></i>Total
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 10%; border-color: #2c3e50;">
                                            <i class="bi bi-calendar-event me-1"></i>ETA
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 10%; border-color: #2c3e50;">
                                            <i class="bi bi-calendar-plus me-1"></i>Created
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 7%; border-color: #2c3e50;">
                                            <i class="bi bi-gear me-1"></i>Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($ongoing_deliveries) > 0): ?>
                                        <?php foreach ($ongoing_deliveries as $delivery): ?>
                                            <tr class="align-middle" style="border-bottom: 1px solid #2c3e50;">
                                                <td class="py-2 px-2 text-center" style="width: 15%;">
                                                    <div class="fw-semibold" style="font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #e8f4fd;">
                                                        <?php echo htmlspecialchars($delivery['company_name']); ?>
                                                    </div>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 20%;">
                                                    <div class="fw-semibold" style="font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #e8f4fd;">
                                                        <?php echo htmlspecialchars($delivery['item_name']); ?>
                                                    </div>
                                                    <small style="font-size: 0.7rem; color: #b8c5d1;"><?php echo htmlspecialchars($delivery['sku']); ?></small>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 10%;">
                                                    <span class="badge" style="font-size: 0.7rem; background: #17a2b8; color: #ffffff;">
                                                        <?php echo htmlspecialchars($delivery['brand'] ?: 'N/A'); ?>
                                                    </span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 8%;">
                                                    <span class="badge fw-semibold" style="font-size: 0.7rem; background: #ffc107; color: #000000;">
                                                        <?php echo $delivery['quantity']; ?>
                                                    </span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 10%;">
                                                    <span class="fw-semibold" style="font-size: 0.8rem; color: #28a745;">₱<?php echo number_format($delivery['unit_price'], 2); ?></span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 10%;">
                                                    <span class="fw-bold" style="font-size: 0.8rem; color: #17a2b8;">₱<?php echo number_format($delivery['total_price'], 2); ?></span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 10%;">
                                                    <div style="font-size: 0.8rem; color: #e8f4fd;"><?php echo date('M d', strtotime($delivery['eta'])); ?></div>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 10%;">
                                                    <div style="font-size: 0.8rem; color: #b8c5d1;"><?php echo date('M d', strtotime($delivery['created_at'])); ?></div>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 7%; white-space: nowrap;">
                                                    <?php 
                                                        $status = (string)$delivery['status'];
                                                        // Map legacy 'ongoing' to 'order_placed' for display in Actions
                                                        if ($status === 'ongoing') { $status = 'order_placed'; }
                                                        $statusMap = [
                                                            'order_placed' => ['label' => 'Order Placed', 'class' => 'bg-secondary', 'icon' => 'bi-basket'],
                                                            'preparing' => ['label' => 'Preparing', 'class' => 'bg-info', 'icon' => 'bi-tools'],
                                                            'out_for_delivery' => ['label' => 'Out for Delivery', 'class' => 'bg-primary', 'icon' => 'bi-truck'],
                                                            'delivered' => ['label' => 'Delivered', 'class' => 'bg-success', 'icon' => 'bi-check-circle']
                                                        ];
                                                        $statusData = $statusMap[$status] ?? ['label' => ucwords(str_replace('_', ' ', $status)), 'class' => 'bg-light text-dark border', 'icon' => 'bi-info-circle'];
                                                    ?>
                                                    <?php if ($status === 'delivered'): ?>
                                                        <span class="badge <?php echo $statusData['class']; ?> me-1" style="font-size: 0.7rem;">
                                                            <i class="bi <?php echo $statusData['icon']; ?> me-1"></i><?php echo htmlspecialchars($statusData['label']); ?>
                                                        </span>
                                                        <span style="color: #b8c5d1; margin: 0 4px;">|</span>
                                                        <form action="" method="POST" class="d-inline">
                                                            <input type="hidden" name="delivery_id" value="<?php echo $delivery['id']; ?>">
                                                            <button type="submit" name="mark_received" class="btn btn-sm" 
                                                                    style="border-radius: 6px; border: none; font-size: 0.7rem; padding: 0.25rem 0.5rem; background: #28a745; color: #ffffff;">
                                                                Received
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <!-- Clickable status badge opens the timeline modal -->
                                                        <span class="badge <?php echo $statusData['class']; ?> me-1" 
                                                              role="button" 
                                                              style="font-size: 0.7rem; cursor: pointer;"
                                                              data-bs-toggle="modal" data-bs-target="#timelineModal"
                                                              data-delivery-id="<?php echo $delivery['id']; ?>"
                                                              data-current-status="<?php echo $status; ?>"
                                                              data-item-name="<?php echo htmlspecialchars($delivery['item_name']); ?>"
                                                              data-sku="<?php echo htmlspecialchars($delivery['sku']); ?>"
                                                              data-supplier="<?php echo htmlspecialchars($delivery['company_name']); ?>"
                                                              data-quantity="<?php echo $delivery['quantity']; ?>"
                                                              data-eta="<?php echo date('M d, Y', strtotime($delivery['eta'])); ?>">
                                                            <i class="bi <?php echo $statusData['icon']; ?> me-1"></i><?php echo htmlspecialchars($statusData['label']); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-5">
                                                <div style="color: #b8c5d1;">
                                                    <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
                                                    <div class="mt-2" style="color: #e8f4fd;">No ongoing deliveries found</div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Received Deliveries Section -->
                <?php if (empty($status_filter) || $status_filter === 'received'): ?>
                <div class="card border-0 mb-4" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                    <div class="card-header py-3" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                                <i class="bi bi-check-circle me-2"></i>Received Deliveries 
                            <span class="badge ms-2" style="background: #28a745; color: #ffffff;"><?php echo count($received_deliveries); ?></span>
                        </h6>
                            <div class="d-flex align-items-center gap-3">
                                <div class="badge" style="font-size: 0.9rem; padding: 0.5rem 1rem; background: #2c3e50; color: #e8f4fd;">
                                    <i class="bi bi-currency-dollar me-1"></i>Total: ₱<?php 
                                    $total_received = array_sum(array_map(function($delivery) { 
                                        return $delivery['total_price']; 
                                    }, $received_deliveries));
                                    echo number_format($total_received, 2); 
                                    ?>
                                </div>
                                <?php if (count($received_deliveries) > 0): ?>
                                <button type="button" class="btn btn-sm" data-bs-toggle="modal" data-bs-target="#deleteAllReceivedModal" 
                                        style="border-radius: 8px; border: none; background: #dc3545; color: #ffffff;">
                                    <i class="bi bi-trash me-1"></i>Delete All
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0" style="background: #16213e;">
                        <div class="table-responsive" style="overflow-x: hidden;">
                            <table class="table table-hover mb-0" width="100%" cellspacing="0" style="min-width: 100%;">
                                <thead style="background: #1a1a2e;">
                                    <tr>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 15%; border-color: #2c3e50;">
                                            <i class="bi bi-building me-1"></i>Supplier
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 20%; border-color: #2c3e50;">
                                            <i class="bi bi-box me-1"></i>Item
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 10%; border-color: #2c3e50;">
                                            <i class="bi bi-award me-1"></i>Brand
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 8%; border-color: #2c3e50;">
                                            <i class="bi bi-hash me-1"></i>Qty
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 10%; border-color: #2c3e50;">
                                            <i class="bi bi-currency-dollar me-1"></i>Unit Price
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 10%; border-color: #2c3e50;">
                                            <i class="bi bi-calculator me-1"></i>Total
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 10%; border-color: #2c3e50;">
                                            <i class="bi bi-calendar-event me-1"></i>ETA
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 10%; border-color: #2c3e50;">
                                            <i class="bi bi-calendar-plus me-1"></i>Created
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center fw-semibold" style="color: #e8f4fd; width: 7%; border-color: #2c3e50;">
                                            <i class="bi bi-calendar-check me-1"></i>Received
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($received_deliveries) > 0): ?>
                                        <?php foreach ($received_deliveries as $delivery): ?>
                                            <tr class="align-middle" style="border-bottom: 1px solid #2c3e50;">
                                                <td class="py-2 px-2 text-center" style="width: 15%;">
                                                    <div class="fw-semibold" style="font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #e8f4fd;">
                                                        <?php echo htmlspecialchars($delivery['company_name']); ?>
                                                    </div>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 20%;">
                                                    <div class="fw-semibold" style="font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #e8f4fd;">
                                                        <?php echo htmlspecialchars($delivery['item_name']); ?>
                                                    </div>
                                                    <small style="font-size: 0.7rem; color: #b8c5d1;"><?php echo htmlspecialchars($delivery['sku']); ?></small>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 10%;">
                                                    <span class="badge" style="font-size: 0.7rem; background: #17a2b8; color: #ffffff;">
                                                        <?php echo htmlspecialchars($delivery['brand'] ?: 'N/A'); ?>
                                                    </span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 8%;">
                                                    <span class="badge fw-semibold" style="font-size: 0.7rem; background: #28a745; color: #ffffff;">
                                                        <?php echo $delivery['quantity']; ?>
                                                    </span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 10%;">
                                                    <span class="fw-semibold" style="font-size: 0.8rem; color: #28a745;">₱<?php echo number_format($delivery['unit_price'], 2); ?></span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 10%;">
                                                    <span class="fw-bold" style="font-size: 0.8rem; color: #17a2b8;">₱<?php echo number_format($delivery['total_price'], 2); ?></span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 10%;">
                                                    <div style="font-size: 0.8rem; color: #e8f4fd;"><?php echo date('M d', strtotime($delivery['eta'])); ?></div>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 10%;">
                                                    <div style="font-size: 0.8rem; color: #b8c5d1;"><?php echo date('M d', strtotime($delivery['created_at'])); ?></div>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 7%;">
                                                    <div class="fw-semibold" style="font-size: 0.8rem; color: #28a745;">
                                                        <i class="bi bi-check-circle me-1"></i>
                                                        <?php echo date('M d', strtotime($delivery['received_date'])); ?>
                                                    </div>
                                                </td>
                                                
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-5">
                                                <div style="color: #b8c5d1;">
                                                    <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
                                                    <div class="mt-2" style="color: #e8f4fd;">No received deliveries found</div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <?php endif; ?>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="card border-0 mt-4" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                    <div class="card-body py-3" style="background: #16213e;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="pagination-info">
                                <small style="color: #b8c5d1;">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $items_per_page, $total_items); ?> 
                                    of <?php echo $total_items; ?> deliveries
                                </small>
                            </div>
                    <nav aria-label="Deliveries pagination">
                                <ul class="pagination mb-0">
                            <!-- Previous Button -->
                            <li class="page-item <?php echo $current_page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $current_page - 1; ?>&status=<?php echo urlencode($status_filter); ?>" 
                                           <?php echo $current_page <= 1 ? 'tabindex="-1" aria-disabled="true"' : ''; ?>
                                           style="border-radius: 8px; margin: 0 2px; background: #1a1a2e; color: #e8f4fd; border: 1px solid #2c3e50;">
                                    <span aria-hidden="true">&laquo;</span> Previous
                                </a>
                            </li>
                            
                            <!-- Current Page Number -->
                            <li class="page-item active">
                                        <span class="page-link" style="border-radius: 8px; margin: 0 2px; background: #2c3e50; border: 1px solid #2c3e50; color: #e8f4fd;">
                                    <?php echo $current_page; ?>
                                </span>
                            </li>
                            
                            <!-- Next Button -->
                            <li class="page-item <?php echo $current_page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $current_page + 1; ?>&status=<?php echo urlencode($status_filter); ?>" 
                                           <?php echo $current_page >= $total_pages ? 'tabindex="-1" aria-disabled="true"' : ''; ?>
                                           style="border-radius: 8px; margin: 0 2px; background: #1a1a2e; color: #e8f4fd; border: 1px solid #2c3e50;">
                                    Next <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Delete All Received Deliveries Modal -->
    <div class="modal fade" id="deleteAllReceivedModal" tabindex="-1" aria-labelledby="deleteAllReceivedModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 15px; border: 1px solid #2c3e50; background: #16213e;">
                <div class="modal-header" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                    <h5 class="modal-title fw-bold" id="deleteAllReceivedModalLabel" style="color: #e8f4fd;">
                        <i class="bi bi-exclamation-triangle me-2"></i>Delete All Received Deliveries
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1);"></button>
                </div>
                <div class="modal-body py-4" style="background: #16213e;">
                    <div class="text-center mb-4">
                        <i class="bi bi-exclamation-triangle" style="font-size: 4rem; color: #dc3545;"></i>
                    </div>
                    <div class="alert border-0" style="border-radius: 10px; background: #1a1a2e; border: 1px solid #2c3e50;">
                        <h6 class="alert-heading fw-bold mb-2" style="color: #dc3545;">
                            <i class="bi bi-warning me-1"></i>Delete All Received Deliveries
                        </h6>
                        <p class="mb-0" style="color: #e8f4fd;">You are about to delete <strong>ALL</strong> received deliveries from the warehouse system. This action cannot be undone!</p>
                    </div>
                    <div class="alert border-0" style="border-radius: 10px; background: #1a1a2e; border: 1px solid #2c3e50;">
                        <h6 class="alert-heading fw-bold mb-2" style="color: #17a2b8;">
                            <i class="bi bi-info-circle me-1"></i>Important Note
                        </h6>
                        <p class="mb-0" style="color: #e8f4fd;">This will only remove deliveries from the warehouse system.</p>
                    </div>
                    <div class="text-center">
                        <p style="color: #b8c5d1; margin-bottom: 1rem;">This will permanently remove from warehouse system:</p>
                        <ul class="list-unstyled">
                            <li><i class="bi bi-check-circle me-2" style="color: #dc3545;"></i><strong style="color: #e8f4fd;"><?php echo count($received_deliveries); ?> received deliveries</strong></li>
                            <li><i class="bi bi-currency-dollar me-2" style="color: #dc3545;"></i><strong style="color: #e8f4fd;">Total value: ₱<?php echo number_format($total_received, 2); ?></strong></li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer border-0 py-3" style="background: #16213e; border-top: 1px solid #2c3e50;">
                    <button type="button" class="btn" data-bs-dismiss="modal" 
                            style="border-radius: 8px; border: none; padding: 0.5rem 1.5rem; background: #6c757d; color: #ffffff;">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                    </button>
                    <form action="" method="POST" class="d-inline">
                        <input type="hidden" name="delete_all_received" value="1">
                        <button type="submit" class="btn" 
                                style="border-radius: 8px; border: none; padding: 0.5rem 1.5rem; background: #dc3545; color: #ffffff;">
                            <i class="bi bi-trash me-1"></i>Delete All
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Timeline Modal -->
    <div class="modal fade" id="timelineModal" tabindex="-1" aria-labelledby="timelineModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border-radius: 15px; border: 1px solid #2c3e50; background: #16213e;">
                <div class="modal-header" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                    <h5 class="modal-title fw-bold" id="timelineModalLabel" style="color: #e8f4fd;">
                        <i class="bi bi-clock-history me-2"></i>Delivery Status Timeline
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1);"></button>
                </div>
                <div class="modal-body py-4" style="background: #16213e;">
                    <!-- Delivery Info Card -->
                    <div class="card mb-4" style="border: 1px solid #2c3e50; background: #1a1a2e; border-radius: 10px;">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="mb-2" style="color: #17a2b8;">
                                        <i class="bi bi-box me-1"></i>Item Details
                                    </h6>
                                    <p class="mb-1 fw-semibold" id="timelineItemName" style="color: #e8f4fd;">-</p>
                                    <small style="color: #b8c5d1;">SKU: <span id="timelineItemSku" class="badge" style="background: #2c3e50; color: #e8f4fd;">-</span></small>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="mb-2" style="color: #28a745;">
                                        <i class="bi bi-building me-1"></i>Supplier & Quantity
                                    </h6>
                                    <p class="mb-1 fw-semibold" id="timelineSupplier" style="color: #e8f4fd;">-</p>
                                    <small style="color: #b8c5d1;">Qty: <span id="timelineQuantity" class="badge" style="background: #ffc107; color: #000000;">-</span> | ETA: <span id="timelineEta" class="badge" style="background: #17a2b8; color: #ffffff;">-</span></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Status Timeline -->
                    <div class="mb-3">
                        <h6 class="mb-3 fw-bold" style="color: #e8f4fd;">
                            <i class="bi bi-clock-history me-1"></i>Status Timeline
                        </h6>
                        <div class="timeline">
                            <div class="timeline-item" data-status="order_placed">
                                <div class="timeline-marker" style="background: #17a2b8;"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Order Placed</h6>
                                    <p class="timeline-desc">Order has been placed and is awaiting preparation</p>
                                </div>
                            </div>
                            <div class="timeline-item" data-status="preparing">
                                <div class="timeline-marker" style="background: #ffc107;"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Preparing</h6>
                                    <p class="timeline-desc">Items are being prepared for shipment</p>
                                </div>
                            </div>
                            <div class="timeline-item" data-status="out_for_delivery">
                                <div class="timeline-marker" style="background: #6c757d;"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Out for Delivery</h6>
                                    <p class="timeline-desc">Package is on its way to the destination</p>
                                </div>
                            </div>
                            <div class="timeline-item" data-status="delivered">
                                <div class="timeline-marker" style="background: #28a745;"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Delivered</h6>
                                    <p class="timeline-desc">Package has been delivered to the destination</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 py-3" style="background: #16213e; border-top: 1px solid #2c3e50;">
                    <button type="button" class="btn" data-bs-dismiss="modal" 
                            style="border-radius: 8px; border: none; padding: 0.5rem 1.5rem; background: #6c757d; color: #ffffff;">
                        <i class="bi bi-x-circle me-1"></i>Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/deliveries.js"></script>
    <script>
        // Timeline Modal functionality
        document.addEventListener('DOMContentLoaded', function() {
            const timelineModal = document.getElementById('timelineModal');
            if (timelineModal) {
                timelineModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    const deliveryId = button.getAttribute('data-delivery-id');
                    const currentStatus = button.getAttribute('data-current-status');
                    const itemName = button.getAttribute('data-item-name');
                    const sku = button.getAttribute('data-sku');
                    const supplier = button.getAttribute('data-supplier');
                    const quantity = button.getAttribute('data-quantity');
                    const eta = button.getAttribute('data-eta');
                    
                    // Update modal content
                    document.getElementById('timelineItemName').textContent = itemName;
                    document.getElementById('timelineItemSku').textContent = sku;
                    document.getElementById('timelineSupplier').textContent = supplier;
                    document.getElementById('timelineQuantity').textContent = quantity;
                    document.getElementById('timelineEta').textContent = eta;
                    
                    // Reset all timeline items
                    const timelineItems = document.querySelectorAll('.timeline-item');
                    timelineItems.forEach(item => {
                        item.classList.remove('active', 'completed');
                    });
                    
                    // Set active and completed states based on current status
                    const statusOrder = ['order_placed', 'preparing', 'out_for_delivery', 'delivered'];
                    const currentIndex = statusOrder.indexOf(currentStatus);
                    
                    timelineItems.forEach((item, index) => {
                        const itemStatus = item.getAttribute('data-status');
                        const itemIndex = statusOrder.indexOf(itemStatus);
                        
                        if (itemIndex < currentIndex) {
                            // Completed statuses
                            item.classList.add('completed');
                        } else if (itemIndex === currentIndex) {
                            // Current status
                            item.classList.add('active');
                        }
                    });
                });
            }
        });
    </script>
    
    <style>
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
        /* Table row hover effects */
        .table tbody tr:hover {
            background-color: #1a1a2e !important;
        }
        /* Timeline styling updates for midnight express - Enhanced */
        .timeline::before {
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 50%, #2c3e50 100%);
            box-shadow: 0 0 10px rgba(44, 62, 80, 0.3);
        }
        /* Form select option styling */
        .form-select option {
            background: #1a1a2e;
            color: #e8f4fd;
        }
        /* Badge hover effects */
        .badge:hover {
            transform: scale(1.05);
            transition: all 0.2s ease;
        }
        /* Status badge cursor */
        .badge[role="button"]:hover {
            transform: scale(1.1);
            transition: all 0.2s ease;
        }
        /* Pagination link hover */
        .page-link:hover {
            background-color: #2c3e50 !important;
            color: #e8f4fd !important;
            border-color: #2c3e50 !important;
        }
        .page-link:focus {
            background-color: #2c3e50 !important;
            color: #e8f4fd !important;
            border-color: #2c3e50 !important;
            box-shadow: 0 0 0 0.2rem rgba(44, 62, 80, 0.25);
        }
        /* Modal backdrop */
        .modal-backdrop {
            background-color: rgba(0, 0, 0, 0.7);
        }
        /* Alert styling */
        .alert {
            border: none;
        }
        /* Timeline marker styling - Enhanced */
        .timeline-marker {
            border: 3px solid #1a1a2e;
            box-shadow: 0 3px 8px rgba(0,0,0,0.4);
            transition: all 0.3s ease;
        }
        .timeline-item.active .timeline-marker {
            transform: scale(1.3);
            box-shadow: 0 5px 15px rgba(23, 162, 184, 0.4);
            border-color: #17a2b8;
        }
    </style>
</body>
</html>
