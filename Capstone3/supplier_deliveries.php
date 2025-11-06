<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('supplier_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireSupplier();

// Get supplier info
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM suppliers WHERE user_id = ?");
$stmt->execute([$userId]);
$supplier = $stmt->fetch();

if (!$supplier) {
    die("Supplier information not found");
}

// Messages
$message = '';
$messageType = '';

// Status labels for display
$status_labels = [
    'order_placed' => 'Order Placed',
    'preparing' => 'Preparing',
    'out_for_delivery' => 'Out for Delivery',
    'delivered' => 'Delivered',
    'received' => 'Received'
];

// Supplier-editable statuses (exclude 'received')
$supplier_editable_statuses = [
    'order_placed' => 'Order Placed',
    'preparing' => 'Preparing',
    'out_for_delivery' => 'Out for Delivery',
    'delivered' => 'Delivered'
];

// Handle status update from supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $deliveryId = (int)($_POST['delivery_id'] ?? 0);
    $newStatus = sanitizeInput($_POST['new_status'] ?? '');

    try {
        // Disallow suppliers from setting 'received'; only warehouse can set it
        if ($newStatus === 'received') {
            throw new Exception('Only warehouse can confirm Received status');
        }

        if (!isset($supplier_editable_statuses[$newStatus])) {
            throw new Exception('Invalid status value');
        }

        // Ensure the delivery belongs to this supplier
        $stmt = $pdo->prepare("SELECT id, status FROM deliveries WHERE id = ? AND supplier_id = ?");
        $stmt->execute([$deliveryId, $supplier['id']]);
        $delivery = $stmt->fetch();

        if (!$delivery) {
            throw new Exception('Delivery not found');
        }

        // If already received by warehouse, show friendly success and skip updates
        if ($delivery['status'] === 'received') {
            $message = 'Your delivery has been Recieved';
            $messageType = 'success';
        } else {
            // Update status; never set received_date from supplier actions
            $stmt = $pdo->prepare("UPDATE deliveries SET status = ?, received_date = NULL WHERE id = ?");
            $stmt->execute([$newStatus, $deliveryId]);

            // Log activity
            $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
            $stmt->execute([
                $_SESSION['user_id'],
                "Supplier updated a delivery status to {$supplier_editable_statuses[$newStatus]}"
            ]);

            // Notify managers/admins via notification_logs
            try {
                $managerStmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('manager', 'admin')");
                $managerStmt->execute();
                $managerIds = $managerStmt->fetchAll(PDO::FETCH_COLUMN);

                if ($managerIds) {
                    $notifyStmt = $pdo->prepare("INSERT INTO notification_logs (user_id, notification_type, message, is_read) VALUES (?, 'delivery', ?, 0)");
                    $statusText = $supplier_editable_statuses[$newStatus] ?? ucfirst($newStatus);
                    $supplierName = $supplier['company_name'] ?? 'Supplier';
                    $notifMessage = $supplierName . " updated a delivery status to " . $statusText;

                    foreach ($managerIds as $managerId) {
                        $notifyStmt->execute([$managerId, $notifMessage]);
                    }
                }
            } catch (PDOException $e) {
                // Silently ignore notification errors to not block the main flow
            }

            $message = 'Delivery status updated successfully';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get deliveries with filter
$status_filter = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$active_tab = isset($_GET['tab']) ? sanitizeInput($_GET['tab']) : 'processing';

// Normalize some legacy values for filtering convenience
if ($status_filter === 'ongoing') {
    // Map legacy filter to non-received statuses
    $status_filter = ''; // we will filter client-side by grouping below
}

$query = "SELECT d.*, i.name as item_name, i.sku, i.brand
          FROM deliveries d 
          JOIN inventory i ON d.item_id = i.id 
          WHERE d.supplier_id = ?";
$params = [$supplier['id']];

if (!empty($status_filter)) {
    $query .= " AND d.status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY d.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$all_deliveries = $stmt->fetchAll();

// Separate deliveries into completed and processing
$completed_deliveries = array_filter($all_deliveries, function($delivery) {
    return $delivery['status'] === 'received';
});

$processing_deliveries = array_filter($all_deliveries, function($delivery) {
    return $delivery['status'] !== 'received';
});

// Use the appropriate array based on active tab
$deliveries = ($active_tab === 'completed') ? $completed_deliveries : $processing_deliveries;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deliveries - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/supplier_deliveries.css">
    <style>
        body {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
        }

        .main-content {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
        }

        .page-header {
            background: #16213e;
            color: #e8f4fd;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 15px;
            border: 1px solid #2c3e50;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #17a2b8 0%, #28a745 100%);
            border-radius: 15px 15px 0 0;
        }

        .page-header:hover {
            transform: translateY(-2px);
            border-color: #17a2b8;
        }
        
        .page-header h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #e8f4fd;
        }

        .page-header p {
            color: #b8c5d1;
            font-size: 1.1rem;
        }
        
        .content-card {
            background: #16213e;
            border: 1px solid #2c3e50;
            border-radius: 15px;
            transition: all 0.3s ease;
            overflow: hidden;
            position: relative;
        }

        .content-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #17a2b8 0%, #28a745 100%);
            border-radius: 15px 15px 0 0;
        }

        .content-card:hover {
            transform: translateY(-2px);
            border-color: #17a2b8;
        }
        
        .content-card .card-header {
            background: #2c3e50;
            color: #e8f4fd;
            border-bottom: 1px solid #34495e;
            padding: 1.5rem;
            border-radius: 15px 15px 0 0;
        }
        
        .content-card .card-header h6 {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            color: #e8f4fd;
        }
        
        .content-card .card-header i {
            margin-right: 0.5rem;
            font-size: 1.3rem;
            color: #17a2b8;
        }
        
        .content-card .card-body {
            background: #16213e;
            color: #e8f4fd;
            padding: 1.5rem;
        }
        
        .filter-form {
            background: #1a1a2e;
            border: 1px solid #2c3e50;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .filter-form .form-label {
            color: #e8f4fd;
            font-weight: 600;
        }
        
        .form-select {
            background: #16213e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .form-select:focus {
            background: #16213e;
            color: #e8f4fd;
            border-color: #17a2b8;
            box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
        }

        .form-select option {
            background: #16213e;
            color: #e8f4fd;
        }
        
        .table {
            background: #16213e;
            color: #e8f4fd;
            margin-bottom: 0;
        }
        
        .table thead th {
            background: #1a1a2e;
            border: none;
            color: #e8f4fd;
            font-weight: 600;
            padding: 1rem;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        
        .table tbody td {
            padding: 1rem;
            border: none;
            border-bottom: 1px solid #2c3e50;
            vertical-align: middle;
            color: #e8f4fd;
        }
        
        .table tbody tr:hover {
            background: #1a1a2e;
            color: #e8f4fd;
        }
        
        .table tbody tr.ongoing {
            background: #1a1a2e;
            border-left: 4px solid #ffc107;
        }
        
        .table tbody tr.received {
            background: #1a1a2e;
            border-left: 4px solid #28a745;
        }
        
        .badge {
            font-size: 0.8rem;
            padding: 0.5rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .badge.bg-info {
            background: linear-gradient(135deg, #17a2b8, #138496) !important;
            color: #ffffff !important;
        }

        .badge.bg-warning {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%) !important;
            color: #000000 !important;
        }
        
        .badge.bg-primary {
            background: linear-gradient(135deg, #007bff, #0056b3) !important;
            color: #ffffff !important;
        }
        
        .badge.bg-success {
            background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%) !important;
            color: #ffffff !important;
        }

        .badge.bg-secondary {
            background: linear-gradient(135deg, #6c757d, #495057) !important;
            color: #ffffff !important;
        }
        
        .sku-code {
            background: #1a1a2e;
            color: #e8f4fd;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            font-weight: 600;
            border: 1px solid #2c3e50;
        }
        
        .item-name {
            font-weight: 600;
            color: #e8f4fd;
        }
        
        .brand-name {
            color: #b8c5d1;
            font-size: 0.9rem;
            font-style: italic;
        }
        
        .quantity-display {
            font-weight: 600;
            color: #e8f4fd;
            font-size: 1.1rem;
        }
        
        .date-display {
            color: #b8c5d1;
            font-size: 0.9rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #b8c5d1;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 1rem;
            opacity: 0.7;
        }
        
        .empty-state h5 {
            color: #e8f4fd;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .empty-state p {
            color: #b8c5d1;
            margin: 0;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .content-card {
            animation: fadeInUp 0.6s ease-out;
        }
        
        /* Modal Styling */
        .modal-content {
            background: #16213e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            border-radius: 15px;
            overflow: hidden;
        }
        
        .modal-header {
            background: #2c3e50;
            color: #e8f4fd;
            border-bottom: 1px solid #34495e;
            border-radius: 15px 15px 0 0;
        }
        
        .modal-body {
            background: #16213e;
            color: #e8f4fd;
            padding: 2rem;
        }
        
        .modal-footer {
            background: #16213e;
            color: #e8f4fd;
            border-top: 1px solid #2c3e50;
            border-radius: 0 0 15px 15px;
        }
        
        /* Timeline Styling */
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
            width: 2px;
            background: linear-gradient(180deg, #17a2b8 0%, #28a745 100%);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 1.5rem;
            padding-left: 2rem;
        }
        
        .timeline-marker {
            position: absolute;
            left: -1.5rem;
            top: 0.5rem;
            width: 1rem;
            height: 1rem;
            border-radius: 50%;
            border: 3px solid #16213e;
            box-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .timeline-content {
            background: #1a1a2e;
            color: #e8f4fd;
            padding: 1rem;
            border-radius: 10px;
            border: 1px solid #2c3e50;
        }
        
        .timeline-title {
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: #e8f4fd;
        }
        
        .timeline-desc {
            font-size: 0.8rem;
            color: #b8c5d1;
            margin: 0;
        }
        
        .timeline-item.active .timeline-marker {
            transform: scale(1.2);
            box-shadow: 0 4px 8px rgba(23, 162, 184, 0.4);
        }
        
        .timeline-item.active .timeline-content {
            background: #16213e;
            border-color: #17a2b8;
        }

        /* Modal Item Details Card Styling */
        .modal-body .card {
            background: #1a1a2e !important;
            border: 1px solid #2c3e50 !important;
            border-radius: 10px !important;
        }

        .modal-body .card-body {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
            padding: 1rem !important;
        }

        .modal-body .card-body h6 {
            color: #e8f4fd !important;
            font-weight: 600;
        }

        .modal-body .card-body .text-primary {
            color: #17a2b8 !important;
        }

        .modal-body .card-body .text-success {
            color: #28a745 !important;
        }

        .modal-body .card-body .text-muted {
            color: #b8c5d1 !important;
        }

        .modal-body .card-body .fw-semibold {
            color: #e8f4fd !important;
            font-weight: 600;
        }

        .modal-body .card-body .sku-code {
            background: #16213e !important;
            color: #e8f4fd !important;
            border: 1px solid #2c3e50 !important;
        }

        .modal-body .card-body .badge {
            color: #ffffff !important;
        }

        .modal-body .card-body .badge.bg-secondary {
            background: linear-gradient(135deg, #6c757d, #495057) !important;
        }
        
        /* Form Styling */
        .form-select {
            background: #16213e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .form-select:focus {
            background: #16213e;
            color: #e8f4fd;
            border-color: #17a2b8;
            box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
        }

        .form-select option {
            background: #16213e;
            color: #e8f4fd;
        }
        
        .form-label {
            color: #e8f4fd;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .form-text {
            color: #b8c5d1;
            font-size: 0.85rem;
        }
        
        /* Button Styling */
        .btn {
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-outline-primary {
            background: transparent;
            color: #17a2b8;
            border: 1px solid #17a2b8;
        }
        
        .btn-outline-primary:hover {
            background: #17a2b8;
            color: #ffffff;
            border-color: #17a2b8;
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: #ffffff;
        }
        
        .btn-success:hover {
            background: linear-gradient(135deg, #218838 0%, #1a7e5a 100%);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            border: none;
            color: #ffffff;
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, #5a6268 0%, #343a40 100%);
            transform: translateY(-2px);
        }
        
        /* Modal Animation */
        .modal.fade .modal-dialog {
            transform: translate(0, -50px);
            transition: transform 0.3s ease-out;
        }
        
        .modal.show .modal-dialog {
            transform: translate(0, 0);
        }
        
        /* Tab Navigation Styling */
        .delivery-tabs {
            border-bottom: 2px solid #2c3e50;
            margin-bottom: 1.5rem;
        }
        
        .delivery-tabs .nav-link {
            background: transparent;
            border: none;
            color: #b8c5d1;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 8px 8px 0 0;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .delivery-tabs .nav-link:hover {
            background: #1a1a2e;
            color: #e8f4fd;
            transform: translateY(-2px);
        }
        
        .delivery-tabs .nav-link.active {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: #ffffff;
            border-bottom: 3px solid #17a2b8;
            box-shadow: 0 4px 8px rgba(23, 162, 184, 0.3);
        }
        
        .delivery-tabs .nav-link.active::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #17a2b8, #28a745);
            border-radius: 2px 2px 0 0;
        }
        
        .delivery-tabs .nav-link i {
            font-size: 1.1rem;
        }
        
        .delivery-tabs .badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-weight: 600;
        }
        
        .delivery-tabs .nav-link.active .badge {
            background: rgba(255, 255, 255, 0.2) !important;
            color: #ffffff !important;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include 'includes/supplier_sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="main-content">
            <?php include 'includes/supplier_header.php'; ?>
            
            <div class="container-fluid px-4">
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show mt-3" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <div class="page-header text-center">
                    <h2><i class="bi bi-truck me-3"></i>My Deliveries</h2>
                    <p>Track and manage your delivery status</p>
                </div>
                
                <div class="content-card">
                    <div class="card-header">
                        <h6 style="color: white;"><i class="bi bi-list-ul" style="color: white;"></i>Delivery List</h6>
                    </div>
                    <div class="card-body">
                        <!-- Tab Navigation -->
                        <ul class="nav nav-tabs delivery-tabs mb-4" id="deliveryTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <a class="nav-link <?php echo $active_tab === 'processing' ? 'active' : ''; ?>" 
                                   href="?tab=processing" 
                                   role="tab">
                                    <i class="bi bi-clock-history me-2"></i>
                                    Still Processing
                                    <span class="badge bg-warning ms-2"><?php echo count($processing_deliveries); ?></span>
                                </a>
                            </li>
                            <li class="nav-item" role="presentation">
                                <a class="nav-link <?php echo $active_tab === 'completed' ? 'active' : ''; ?>" 
                                   href="?tab=completed" 
                                   role="tab">
                                    <i class="bi bi-check-circle me-2"></i>
                                    Completed
                                    <span class="badge bg-success ms-2"><?php echo count($completed_deliveries); ?></span>
                                </a>
                            </li>
                        </ul>
                        
                        <div class="table-responsive" style="overflow-x: unset;">
                            <table class="table table-sm align-middle mb-0" style="width:100%; table-layout:auto;">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>SKU</th>
                                        <th>Brand</th>
                                        <th>Qty</th>
                                        <th>Status</th>
                                        <th>ETA</th>
                                        <th>Created</th>
                                        <th>Received</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($deliveries) > 0): ?>
                                        <?php foreach ($deliveries as $delivery): ?>
                                            <tr class="<?php echo ($delivery['status'] === 'received') ? 'received' : 'ongoing'; ?>" style="white-space:nowrap;">
                                                <td>
                                                    <div class="item-name"><?php echo htmlspecialchars($delivery['item_name']); ?></div>
                                                </td>
                                                <td>
                                                    <span class="sku-code"><?php echo htmlspecialchars($delivery['sku']); ?></span>
                                                </td>
                                                <td>
                                                    <div class="brand-name"><?php echo htmlspecialchars($delivery['brand'] ?: 'N/A'); ?></div>
                                                </td>
                                                <td>
                                                    <span class="quantity-display"><?php echo $delivery['quantity']; ?></span>
                                                </td>
                                                <td>
                                                    <?php
                                                        $effectiveStatus = ($delivery['status'] === 'ongoing') ? 'order_placed' : $delivery['status'];
                                                        $statusLabel = $status_labels[$effectiveStatus] ?? ucfirst($effectiveStatus);
                                                        $badgeClass = 'secondary';
                                                        if ($effectiveStatus === 'order_placed') $badgeClass = 'info';
                                                        elseif ($effectiveStatus === 'preparing') $badgeClass = 'warning';
                                                        elseif ($effectiveStatus === 'out_for_delivery') $badgeClass = 'primary';
                                                        elseif ($effectiveStatus === 'delivered') $badgeClass = 'primary';
                                                        elseif ($effectiveStatus === 'received') $badgeClass = 'success';
                                                    ?>
                                                    <span class="badge bg-<?php echo $badgeClass; ?>">
                                                        <?php echo htmlspecialchars($statusLabel); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="date-display"><?php echo date('M d, Y', strtotime($delivery['eta'])); ?></div>
                                                </td>
                                                <td>
                                                    <div class="date-display"><?php echo date('M d, Y H:i', strtotime($delivery['created_at'])); ?></div>
                                                </td>
                                                <td>
                                                    <div class="date-display">
                                                        <?php echo $delivery['received_date'] ? date('M d, Y H:i', strtotime($delivery['received_date'])) : '-'; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($delivery['status'] === 'received'): ?>
                                                        <span class="badge bg-success">
                                                            <i class="bi bi-check-circle me-1"></i>Completed
                                                        </span>
                                                    <?php else: ?>
                                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#statusModal" 
                                                                data-delivery-id="<?php echo (int)$delivery['id']; ?>" 
                                                                data-current-status="<?php echo ($delivery['status'] === 'ongoing') ? 'order_placed' : $delivery['status']; ?>"
                                                                data-item-name="<?php echo htmlspecialchars($delivery['item_name']); ?>"
                                                                data-sku="<?php echo htmlspecialchars($delivery['sku']); ?>">
                                                            <i class="bi bi-pencil-square me-1"></i>Update Status
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="empty-state">
                                                <i class="bi bi-truck"></i>
                                                <h5>No Deliveries Found</h5>
                                                <p>No deliveries match your current filter criteria.</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="statusModalLabel">
                        <i class="bi bi-truck me-2"></i>Update Delivery Status
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="statusUpdateForm" method="POST">
                        <input type="hidden" name="update_status" value="1">
                        <input type="hidden" name="delivery_id" id="modalDeliveryId">
                        
                        <!-- Delivery Info Card -->
                        <div class="card mb-4" style="border: none; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
                            <div class="card-body p-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="mb-1 text-primary">
                                            <i class="bi bi-box me-1"></i>Item Details
                                        </h6>
                                        <p class="mb-1 fw-semibold" id="modalItemName">-</p>
                                        <small class="text-muted">SKU: <span id="modalItemSku" class="sku-code">-</span></small>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="mb-1 text-success">
                                            <i class="bi bi-info-circle me-1"></i>Current Status
                                        </h6>
                                        <span id="modalCurrentStatus" class="badge bg-secondary">-</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Status Selection -->
                        <div class="mb-4">
                            <label for="newStatus" class="form-label fw-semibold">
                                <i class="bi bi-arrow-right-circle me-1"></i>Select New Status
                            </label>
                            <select name="new_status" id="newStatus" class="form-select" required>
                                <option value="">Choose a status...</option>
                                <?php foreach ($supplier_editable_statuses as $value => $label): ?>
                                    <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i>Select the current status of this delivery
                            </div>
                        </div>
                        
                        <!-- Status Timeline -->
                        <div class="mb-3">
                            <h6 class="mb-3">
                                <i class="bi bi-clock-history me-1"></i>Status Timeline
                            </h6>
                            <div class="timeline">
                                <div class="timeline-item" data-status="order_placed">
                                    <div class="timeline-marker bg-info"></div>
                                    <div class="timeline-content">
                                        <h6 class="timeline-title">Order Placed</h6>
                                        <p class="timeline-desc">Order has been placed and is awaiting preparation</p>
                                    </div>
                                </div>
                                <div class="timeline-item" data-status="preparing">
                                    <div class="timeline-marker bg-warning"></div>
                                    <div class="timeline-content">
                                        <h6 class="timeline-title">Preparing</h6>
                                        <p class="timeline-desc">Items are being prepared for shipment</p>
                                    </div>
                                </div>
                                <div class="timeline-item" data-status="out_for_delivery">
                                    <div class="timeline-marker bg-primary"></div>
                                    <div class="timeline-content">
                                        <h6 class="timeline-title">Out for Delivery</h6>
                                        <p class="timeline-desc">Package is on its way to the destination</p>
                                    </div>
                                </div>
                                <div class="timeline-item" data-status="delivered">
                                    <div class="timeline-marker bg-success"></div>
                                    <div class="timeline-content">
                                        <h6 class="timeline-title">Delivered</h6>
                                        <p class="timeline-desc">Package has been delivered to the destination</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="submit" form="statusUpdateForm" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>Update Status
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/supplier_deliveries.js"></script>
</body>
</html>
