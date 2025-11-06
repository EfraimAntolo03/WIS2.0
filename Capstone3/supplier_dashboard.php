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
$username = $_SESSION['username'];

$stmt = $pdo->prepare("SELECT * FROM suppliers WHERE user_id = ?");
$stmt->execute([$userId]);
$supplier = $stmt->fetch();

if (!$supplier) {
    die("Supplier information not found");
}

// Get delivery stats
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_deliveries,
    SUM(CASE WHEN status = 'ongoing' THEN 1 ELSE 0 END) as ongoing_deliveries,
    SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END) as completed_deliveries
    FROM deliveries WHERE supplier_id = ?");
$stmt->execute([$supplier['id']]);
$deliveryStats = $stmt->fetch();

// Get unread messages count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
$stmt->execute([$userId]);
$unreadMessages = $stmt->fetchColumn();

// Get inventory stats
$stmt = $pdo->prepare("SELECT COUNT(*) as total_items FROM supplier_inventory WHERE supplier_id = ?");
$stmt->execute([$supplier['id']]);
$inventoryStats = $stmt->fetchColumn();

// Get recent messages
$stmt = $pdo->prepare("
    SELECT m.*, u.username as sender_name
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.receiver_id = ?
    ORDER BY m.created_at DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$recentMessages = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Dashboard - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/supplier_dashboard.css">
    <style>
        body {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
        }

        .main-content {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
        }

        .dashboard-header {
            background: #16213e;
            color: #e8f4fd;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 15px;
            border: 1px solid #2c3e50;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
        }

        .dashboard-header:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4);
        }
        
        .dashboard-header h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #e8f4fd;
        }
        
        .dashboard-header p {
            font-size: 1.1rem;
            color: #b8c5d1;
            margin: 0;
        }
        
        .stats-card {
            background: #16213e;
            color: #e8f4fd;
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid #2c3e50;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            height: 100%;
            min-height: 180px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4);
            border-color: #17a2b8;
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #17a2b8 0%, #28a745 100%);
            border-radius: 15px 15px 0 0;
        }
        
        .stats-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #e8f4fd;
        }
        
        .stats-label {
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #b8c5d1;
        }
        
        .content-card {
            background: #16213e;
            color: #e8f4fd;
            border-radius: 15px;
            border: 1px solid #2c3e50;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .content-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4);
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

        .message-item {
            background: #1a1a2e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            border-radius: 12px;
            margin-bottom: 1rem;
            padding: 1.25rem;
            transition: all 0.3s ease;
            border-left: 4px solid #17a2b8;
        }

        .message-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(23, 162, 184, 0.2);
            border-color: #17a2b8;
        }

        .message-item.unread {
            background: #1a1a2e;
            color: #e8f4fd;
            border-left-color: #28a745;
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .message-header strong {
            color: #e8f4fd;
            font-size: 1rem;
        }

        .message-header small {
            color: #b8c5d1;
            font-size: 0.85rem;
        }

        .message-content {
            color: #b8c5d1;
            line-height: 1.5;
        }

        .table {
            background: #16213e;
            color: #e8f4fd;
            margin-bottom: 0;
        }

        .table thead th {
            background: #1a1a2e;
            color: #e8f4fd;
            border: none;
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
        
        .badge {
            font-size: 0.8rem;
            padding: 0.5rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .badge.bg-warning {
            background: #ffc107 !important;
            color: #000000 !important;
        }

        .badge.bg-success {
            background: #28a745 !important;
            color: #ffffff !important;
        }

        .badge.bg-info {
            background: #17a2b8 !important;
            color: #ffffff !important;
        }

        .badge.bg-primary {
            background: #007bff !important;
            color: #ffffff !important;
        }

        .badge.bg-danger {
            background: #dc3545 !important;
            color: #ffffff !important;
        }

        .badge.bg-secondary {
            background: #6c757d !important;
            color: #ffffff !important;
        }

        .badge.bg-dark {
            background: #343a40 !important;
            color: #ffffff !important;
        }
        
        .btn {
            border-radius: 8px;
            font-weight: 500;
            padding: 0.5rem 1.25rem;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .btn-primary {
            background: #17a2b8;
            border: none;
            color: #ffffff;
        }
        
        .btn-primary:hover {
            background: #138496;
            color: #ffffff;
        }
        
        .message-list {
            max-height: 400px;
            overflow-y: auto;
            padding-right: 0.5rem;
        }
        
        .message-list::-webkit-scrollbar {
            width: 8px;
        }
        
        .message-list::-webkit-scrollbar-track {
            background: #1a1a2e;
            border-radius: 10px;
            border: 1px solid #2c3e50;
        }
        
        .message-list::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #17a2b8 0%, #28a745 100%);
            border-radius: 10px;
            border: 1px solid #2c3e50;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .message-list::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, #138496 0%, #218838 100%);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.4);
        }

        /* Enhanced table scrollbar */
        .table-responsive::-webkit-scrollbar {
            height: 8px;
        }
        
        .table-responsive::-webkit-scrollbar-track {
            background: #1a1a2e;
            border-radius: 10px;
            border: 1px solid #2c3e50;
        }
        
        .table-responsive::-webkit-scrollbar-thumb {
            background: linear-gradient(90deg, #17a2b8 0%, #28a745 100%);
            border-radius: 10px;
            border: 1px solid #2c3e50;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(90deg, #138496 0%, #218838 100%);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.4);
        }

        .text-muted {
            color: #b8c5d1 !important;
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
        
        .stats-card, .content-card {
            animation: fadeInUp 0.6s ease-out;
        }
        
        .stats-card:nth-child(1) { animation-delay: 0.1s; }
        .stats-card:nth-child(2) { animation-delay: 0.2s; }
        .stats-card:nth-child(3) { animation-delay: 0.3s; }
        .stats-card:nth-child(4) { animation-delay: 0.4s; }
        .stats-card:nth-child(5) { animation-delay: 0.5s; }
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
                <div class="dashboard-header text-center">
                    <h2><i class="bi bi-speedometer2 me-3"></i>Dashboard</h2>
                    <p>Welcome back, <?php echo htmlspecialchars($supplier['company_name']); ?>!</p>
                </div>
                
                <div class="row g-3">
                    <div class="col-xl col-lg-4 col-md-6 col-sm-6 mb-4">
                        <div class="stats-card primary text-center h-100">
                            <i class="bi bi-box-seam stats-icon text-primary"></i>
                            <div class="stats-number text-primary"><?php echo $deliveryStats['total_deliveries']; ?></div>
                            <div class="stats-label text-primary">Total Deliveries</div>
                        </div>
                    </div>
                    
                    <div class="col-xl col-lg-4 col-md-6 col-sm-6 mb-4">
                        <div class="stats-card warning text-center h-100">
                            <i class="bi bi-truck stats-icon text-warning"></i>
                            <div class="stats-number text-warning"><?php echo $deliveryStats['ongoing_deliveries']; ?></div>
                            <div class="stats-label text-warning">Ongoing Deliveries</div>
                        </div>
                    </div>
                    
                    <div class="col-xl col-lg-4 col-md-6 col-sm-6 mb-4">
                        <div class="stats-card success text-center h-100">
                            <i class="bi bi-check-circle stats-icon text-success"></i>
                            <div class="stats-number text-success"><?php echo $deliveryStats['completed_deliveries']; ?></div>
                            <div class="stats-label text-success">Completed Deliveries</div>
                        </div>
                    </div>
                    
                    <div class="col-xl col-lg-4 col-md-6 col-sm-6 mb-4">
                        <div class="stats-card info text-center h-100">
                            <i class="bi bi-envelope stats-icon text-info"></i>
                            <div class="stats-number text-info"><?php echo $unreadMessages; ?></div>
                            <div class="stats-label text-info">Unread Messages</div>
                        </div>
                    </div>
                    
                    <div class="col-xl col-lg-4 col-md-6 col-sm-6 mb-4">
                        <div class="stats-card secondary text-center h-100">
                            <i class="bi bi-boxes stats-icon text-secondary"></i>
                            <div class="stats-number text-secondary"><?php echo $inventoryStats; ?></div>
                            <div class="stats-label text-secondary">Total Inventory Items</div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-lg-4 mb-4">
                        <div class="content-card">
                            <div class="card-header">
                                <h6><i class="bi bi-chat-dots"></i>Recent Messages</h6>
                            </div>
                            <div class="card-body">
                                <div class="message-list">
                                    <?php if (count($recentMessages) > 0): ?>
                                        <?php foreach ($recentMessages as $msg): ?>
                                            <div class="message-item <?php echo $msg['is_read'] ? '' : 'unread'; ?>">
                                                <div class="message-header">
                                                    <strong>From: <?php echo htmlspecialchars($msg['sender_name']); ?></strong>
                                                    <small><?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?></small>
                                                </div>
                                                <div class="message-content">
                                                    <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                                            <p class="text-muted mt-2">No recent messages</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="text-center mt-3">
                                    <a href="supplier_messages.php" class="btn btn-primary">
                                        <i class="bi bi-arrow-right me-1"></i>View All Messages
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-8 mb-4">
                        <div class="content-card">
                            <div class="card-header">
                                <h6><i class="bi bi-truck"></i>Recent Deliveries</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table" width="100%" cellspacing="0">
                                        <thead>
                                            <tr>
                                                <th style="min-width: 200px;">Item</th>
                                                <th style="min-width: 120px;">SKU</th>
                                                <th style="min-width: 120px;">Brand</th>
                                                <th style="min-width: 80px;">Quantity</th>
                                                <th style="min-width: 100px;">Status</th>
                                                <th style="min-width: 120px;">Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $stmt = $pdo->prepare("
                                                SELECT d.*, i.name as item_name, i.brand, i.sku
                                                FROM deliveries d
                                                JOIN inventory i ON d.item_id = i.id
                                                WHERE d.supplier_id = ?
                                                ORDER BY d.created_at DESC
                                                LIMIT 5
                                            ");
                                            $stmt->execute([$supplier['id']]);
                                            $recentDeliveries = $stmt->fetchAll();
                                            
                                            if (count($recentDeliveries) > 0):
                                                foreach ($recentDeliveries as $delivery):
                                            ?>
                                                <tr>
                                                    <td style="word-wrap: break-word; max-width: 200px;"><?php echo htmlspecialchars($delivery['item_name']); ?></td>
                                                    <td><code><?php echo htmlspecialchars($delivery['sku']); ?></code></td>
                                                    <td><?php echo htmlspecialchars($delivery['brand'] ?: 'N/A'); ?></td>
                                                    <td><?php echo $delivery['quantity']; ?></td>
                                                    <td>
                                                        <?php
                                                        // Convert status values like 'in_progress' to 'In Progress'
                                                        $rawStatus = $delivery['status'];
                                                        $statusLabel = ucwords(str_replace('_', ' ', $rawStatus));
                                                        
                                                        // Assign different colors based on status
                                                        switch($rawStatus) {
                                                            case 'pending':
                                                                $badgeClass = 'secondary';
                                                                break;
                                                            case 'ongoing':
                                                            case 'in_progress':
                                                                $badgeClass = 'warning';
                                                                break;
                                                            case 'delivered':
                                                            case 'completed':
                                                                $badgeClass = 'success';
                                                                break;
                                                            case 'received':
                                                                $badgeClass = 'info';
                                                                break;
                                                            case 'cancelled':
                                                            case 'failed':
                                                                $badgeClass = 'danger';
                                                                break;
                                                            case 'processing':
                                                                $badgeClass = 'primary';
                                                                break;
                                                            default:
                                                                $badgeClass = 'dark';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="badge bg-<?php echo $badgeClass; ?>">
                                                            <?php echo htmlspecialchars($statusLabel); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('M d, Y', strtotime($delivery['created_at'])); ?></td>
                                                </tr>
                                            <?php
                                                endforeach;
                                            else:
                                            ?>
                                                <tr>
                                                    <td colspan="6" class="text-center py-4">
                                                        <i class="bi bi-truck text-muted" style="font-size: 2rem;"></i>
                                                        <p class="text-muted mt-2 mb-0">No recent deliveries</p>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-center mt-3">
                                    <a href="supplier_deliveries.php" class="btn btn-primary">
                                        <i class="bi bi-arrow-right me-1"></i>View All Deliveries
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/supplier_dashboard.js"></script>
</body>
</html>
