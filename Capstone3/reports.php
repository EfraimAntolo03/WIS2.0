<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireLogin();
requireManager(); // Only managers can access reports

// Process form submissions
$message = '';
$messageType = '';

// Set default date range (last 30 days)
$default_start_date = date('Y-m-d', strtotime('-30 days'));
$default_end_date = date('Y-m-d');

// Get date range from form or use defaults
$start_date = isset($_GET['start_date']) ? sanitizeInput($_GET['start_date']) : $default_start_date;
$end_date = isset($_GET['end_date']) ? sanitizeInput($_GET['end_date']) : $default_end_date;

// Get report type
$report_type = isset($_GET['report_type']) ? sanitizeInput($_GET['report_type']) : 'inventory_reductions';

// Get supplier filter
$supplier_id = isset($_GET['supplier_id']) ? (int)$_GET['supplier_id'] : null;

// Get month and year for monthly reports
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Pagination settings
$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Get suppliers for filter dropdown
$stmt = $pdo->query("SELECT id, company_name FROM suppliers ORDER BY company_name");
$suppliers = $stmt->fetchAll();

// Function to get month name
function getMonthName($month) {
    return date('F', mktime(0, 0, 0, $month, 10));
}

// Get report data based on type
$report_data = [];
$chart_data = [];

switch ($report_type) {
    case 'inventory_reductions':
        // Get total count for pagination
        $count_query = "
            SELECT COUNT(*) 
            FROM inventory_reports ir
            JOIN inventory i ON ir.item_id = i.id
            JOIN users u ON ir.user_id = u.id
            WHERE ir.change_type = 'reduction'
            AND DATE(ir.report_date) BETWEEN ? AND ?
        ";
        $count_stmt = $pdo->prepare($count_query);
        $count_stmt->execute([$start_date, $end_date]);
        $totalItems = (int)$count_stmt->fetchColumn();
        $totalPages = max(1, (int)ceil($totalItems / $perPage));
        $offset = ($page - 1) * $perPage;
        
        // Get inventory reduction report with pagination
        $query = "
            SELECT 
                ir.id,
                i.name AS item_name,
                i.sku,
                i.category,
                i.brand,
                i.price,
                ir.previous_quantity,
                ir.new_quantity,
                ir.change_quantity,
                ir.change_type,
                u.username AS user,
                ir.report_date
            FROM 
                inventory_reports ir
            JOIN 
                inventory i ON ir.item_id = i.id
            JOIN 
                users u ON ir.user_id = u.id
            WHERE 
                ir.change_type = 'reduction'
                AND DATE(ir.report_date) BETWEEN ? AND ?
            ORDER BY 
                ir.report_date DESC
            LIMIT ? OFFSET ?
        ";
        $stmt = $pdo->prepare($query);
        
        // Validate and sanitize pagination parameters
        $perPage = max(1, min(100, (int)$perPage)); // Ensure perPage is between 1 and 100
        $offset = max(0, (int)$offset); // Ensure offset is non-negative
        
        // Bind parameters - first the date parameters
        $stmt->bindValue(1, $start_date, PDO::PARAM_STR);
        $stmt->bindValue(2, $end_date, PDO::PARAM_STR);
        // Then bind LIMIT and OFFSET as integers
        $stmt->bindValue(3, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        $report_data = $stmt->fetchAll();
        
        // Calculate total price value of all reduced items
        $total_price_value = 0;
        foreach ($report_data as $row) {
            $total_price_value += ($row['price'] * $row['change_quantity']);
        }
        
        // Get chart data - top 5 reduced items
        $chart_query = "
            SELECT 
                i.name AS item_name,
                SUM(ir.change_quantity) AS total_reduction
            FROM 
                inventory_reports ir
            JOIN 
                inventory i ON ir.item_id = i.id
            WHERE 
                ir.change_type = 'reduction'
                AND DATE(ir.report_date) BETWEEN ? AND ?
            GROUP BY 
                i.id, i.name
            ORDER BY 
                total_reduction DESC
            LIMIT 5
        ";
        $stmt = $pdo->prepare($chart_query);
        $stmt->execute([$start_date, $end_date]);
        $chart_data = $stmt->fetchAll();
        break;
        
    case 'supplier_orders':
        // Get supplier order report
        $query = "
            SELECT 
                or1.id,
                s.company_name AS supplier,
                i.name AS item_name,
                i.sku,
                i.category,
                i.brand,
                i.price,
                or1.quantity,
                or1.status,
                or1.order_date,
                or1.received_date
            FROM 
                order_reports or1
            JOIN 
                suppliers s ON or1.supplier_id = s.id
            JOIN 
                inventory i ON or1.item_id = i.id
            WHERE 
                DATE(or1.order_date) BETWEEN ? AND ?
        ";
        $params = [$start_date, $end_date];
        
        if ($supplier_id) {
            $query .= " AND or1.supplier_id = ?";
            $params[] = $supplier_id;
        }
        
        $query .= " ORDER BY or1.order_date DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $report_data = $stmt->fetchAll();
        
        // Get chart data - orders by supplier
        $chart_query = "
            SELECT 
                s.company_name AS supplier,
                COUNT(*) AS order_count
            FROM 
                order_reports or1
            JOIN 
                suppliers s ON or1.supplier_id = s.id
            WHERE 
                DATE(or1.order_date) BETWEEN ? AND ?
            GROUP BY 
                or1.supplier_id, s.company_name
            ORDER BY 
                order_count DESC
        ";
        $stmt = $pdo->prepare($chart_query);
        $stmt->execute([$start_date, $end_date]);
        $chart_data = $stmt->fetchAll();
        break;
        
    case 'monthly_most_ordered':
        // Get monthly most ordered items
        $query = "
            SELECT 
                i.name AS item_name,
                i.sku,
                i.category,
                i.brand,
                i.price,
                s.company_name AS supplier,
                mos.total_quantity,
                mos.order_count
            FROM 
                monthly_order_summary mos
            JOIN 
                inventory i ON mos.item_id = i.id
            JOIN 
                suppliers s ON mos.supplier_id = s.id
            WHERE 
                mos.month = ? AND mos.year = ?
            ORDER BY 
                mos.total_quantity DESC
        ";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$month, $year]);
        $report_data = $stmt->fetchAll();
        
        // Get chart data - top items for the month
        $chart_data = array_slice($report_data, 0, 5);
        break;
        
    case 'total_sales':
        // Get total sales report by month and year
        $query = "
            SELECT 
                i.name AS item_name,
                i.sku,
                i.category,
                i.brand,
                i.price,
                ir.change_quantity AS quantity_sold,
                (i.price * ir.change_quantity) AS total_sales,
                u.username AS user,
                ir.report_date
            FROM 
                inventory_reports ir
            JOIN 
                inventory i ON ir.item_id = i.id
            JOIN 
                users u ON ir.user_id = u.id
            WHERE 
                ir.change_type = 'reduction'
                AND MONTH(ir.report_date) = ?
                AND YEAR(ir.report_date) = ?
            ORDER BY 
                ir.report_date DESC
        ";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$month, $year]);
        $report_data = $stmt->fetchAll();
        
        // Calculate total sales for the month
        $total_monthly_sales = 0;
        foreach ($report_data as $row) {
            $total_monthly_sales += $row['total_sales'];
        }
        
        // Get chart data - sales by day for the month
        $chart_query = "
            SELECT 
                DATE(ir.report_date) AS sale_date,
                SUM(i.price * ir.change_quantity) AS daily_sales
            FROM 
                inventory_reports ir
            JOIN 
                inventory i ON ir.item_id = i.id
            WHERE 
                ir.change_type = 'reduction'
                AND MONTH(ir.report_date) = ?
                AND YEAR(ir.report_date) = ?
            GROUP BY 
                DATE(ir.report_date)
            ORDER BY 
                sale_date ASC
        ";
        $stmt = $pdo->prepare($chart_query);
        $stmt->execute([$month, $year]);
        $chart_data = $stmt->fetchAll();
        break;
        
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
        }
        
        .main-content {
            background: #1a1a2e !important;
        }
        
        .report-card {
            transition: all 0.3s ease;
            cursor: pointer;
            border: 1px solid #2c3e50;
            background: #16213e;
            min-height: 200px;
            display: flex;
            align-items: center;
            border-radius: 15px;
        }
        
        .report-card:hover {
            transform: translateY(-5px);
            border-color: #17a2b8;
            background: #1a1a2e;
        }
        
        .report-card.active {
            border-color: #17a2b8;
            border-width: 2px;
            background: #1a1a2e;
        }
        
        .report-card .card-body {
            width: 100%;
        }
        
        .report-card .card-title {
            color: #e8f4fd !important;
        }
        
        .report-card .text-muted {
            color: #b8c5d1 !important;
        }
        
        .chart-container {
            height: 250px;
            margin-bottom: 20px;
        }
        
        .insights-card {
            background: #16213e !important;
            color: #e8f4fd !important;
            border: 1px solid #2c3e50 !important;
            border-radius: 15px !important;
        }
        
        .insights-card .card-body {
            padding: 1.5rem;
        }
        
        .insight-item {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .insight-item:last-child {
            margin-bottom: 0;
        }
        
        .insight-icon {
            font-size: 1.5rem;
            margin-right: 1rem;
            opacity: 0.9;
            color: #17a2b8;
        }
        
        .insight-text {
            flex: 1;
            color: #b8c5d1;
        }
        
        .insight-value {
            font-weight: bold;
            font-size: 1.1rem;
            color: #e8f4fd;
        }
        
        .table thead th {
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
        
        .badge {
            font-size: 0.75rem;
            padding: 0.375rem 0.75rem;
        }
        
        .btn {
            border-radius: 8px;
            font-weight: 500;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #2c3e50;
            background: #1a1a2e;
            color: #e8f4fd;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #17a2b8;
            box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
            background: #1a1a2e;
            color: #e8f4fd;
        }
        
        .form-label {
            color: #e8f4fd !important;
        }
        
        .date-filter {
            background: #16213e;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #2c3e50;
        }
        
        .table-responsive {
            max-height: 600px;
            overflow-y: auto;
        }
        
        .report-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        /* Price Display Styling */
        .price-display {
            font-weight: 600;
            color: #28a745;
            font-size: 0.9rem;
            background: #1a1a2e;
            padding: 4px 8px;
            border-radius: 6px;
            border: 1px solid #28a745;
            display: inline-block;
            min-width: 80px;
            text-align: center;
        }
        
        /* Pagination Styles */
        .pagination-wrap {
            margin-top: 30px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
        }

        .pagination-prev,
        .pagination-next {
            border-radius: 10px;
            padding: 12px 24px;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .pagination-prev {
            background: #2c3e50;
            color: #e8f4fd;
        }

        .pagination-prev:hover:not(:disabled) {
            background: #34495e;
            transform: translateY(-2px);
            color: #e8f4fd;
        }

        .pagination-next {
            background: #17a2b8;
            color: #ffffff;
        }

        .pagination-next:hover:not(:disabled) {
            background: #138496;
            transform: translateY(-2px);
            color: #ffffff;
        }

        .pagination-prev:disabled,
        .pagination-next:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .page-center {
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 80px;
        }

        .page-indicator {
            background: #16213e;
            color: #e8f4fd;
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 1.1rem;
            border: 2px solid #2c3e50;
            position: relative;
            min-width: 50px;
            text-align: center;
        }
        
        /* Total Value Styling */
        .price-display.text-danger {
            background: #1a1a2e;
            color: #dc3545;
            border: 1px solid #dc3545;
        }
        
        .price-display.text-success {
            background: #1a1a2e;
            color: #28a745;
            border: 1px solid #28a745;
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
        
        /* Form select options */
        .form-select option {
            background: #1a1a2e;
            color: #e8f4fd;
        }
        
        /* Alert styling */
        .alert {
            border-radius: 10px;
            border: 1px solid #2c3e50;
        }
        
        .alert-success {
            background: #16213e;
            color: #28a745;
            border-color: #28a745;
        }
        
        .alert-danger {
            background: #16213e;
            color: #dc3545;
            border-color: #dc3545;
        }
        
        .alert-warning {
            background: #16213e;
            color: #ffc107;
            border-color: #ffc107;
        }
        
        .alert-info {
            background: #16213e;
            color: #17a2b8;
            border-color: #17a2b8;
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
                                    <i class="bi bi-graph-up" style="font-size: 2rem; color: #e8f4fd;"></i>
                                </div>
                            </div>
                            <div>
                                <h2 class="mb-1 fw-bold" style="color: #e8f4fd;">Reports & Analytics</h2>
                                <p class="mb-0" style="color: #b8c5d1;">View detailed reports and analytics for your warehouse operations</p>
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
                
                <!-- Report Type Selection -->
                <div class="row mt-3 justify-content-center">
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card report-card text-center py-4 <?php echo $report_type === 'inventory_reductions' ? 'active' : ''; ?>" onclick="window.location.href='?report_type=inventory_reductions'">
                            <div class="card-body">
                                <div class="report-icon mb-3" style="font-size: 2.5rem; color: #dc3545;">
                                    <i class="bi bi-graph-down"></i>
                                </div>
                                <h5 class="card-title mb-2 fw-bold">Inventory Reductions</h5>
                                <p class="text-muted small mb-0">Track item quantity reductions</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card report-card text-center py-4 <?php echo $report_type === 'supplier_orders' ? 'active' : ''; ?>" onclick="window.location.href='?report_type=supplier_orders'">
                            <div class="card-body">
                                <div class="report-icon mb-3" style="font-size: 2.5rem; color: #17a2b8;">
                                    <i class="bi bi-truck"></i>
                                </div>
                                <h5 class="card-title mb-2 fw-bold">Supplier Orders</h5>
                                <p class="text-muted small mb-0">Monitor supplier order history</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card report-card text-center py-4 <?php echo $report_type === 'monthly_most_ordered' ? 'active' : ''; ?>" onclick="window.location.href='?report_type=monthly_most_ordered'">
                            <div class="card-body">
                                <div class="report-icon mb-3" style="font-size: 2.5rem; color: #28a745;">
                                    <i class="bi bi-calendar-check"></i>
                                </div>
                                <h5 class="card-title mb-2 fw-bold">Monthly Most Ordered</h5>
                                <p class="text-muted small mb-0">Top items by month</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card report-card text-center py-4 <?php echo $report_type === 'total_sales' ? 'active' : ''; ?>" onclick="window.location.href='?report_type=total_sales'">
                            <div class="card-body">
                                <div class="report-icon mb-3" style="font-size: 2.5rem; color: #ffc107;">
                                    <i class="bi bi-currency-dollar"></i>
                                </div>
                                <h5 class="card-title mb-2 fw-bold">Total Sales</h5>
                                <p class="text-muted small mb-0">Revenue and sales analytics</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card mb-4" style="background: #16213e; border: 1px solid #2c3e50; border-radius: 15px;">
                    <div class="card-header py-3" style="background: #16213e; border-bottom: 1px solid #2c3e50; border-radius: 15px 15px 0 0;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                                <i class="bi bi-funnel me-2"></i>Report Filters
                            </h6>
                            <span class="badge fw-semibold" style="background: #17a2b8; color: #ffffff;"><?php echo ucwords(str_replace('_', ' ', $report_type)); ?></span>
                        </div>
                    </div>
                    <div class="card-body py-4">
                        <form action="" method="GET" class="row g-3">
                            <input type="hidden" name="report_type" value="<?php echo $report_type; ?>">
                            
                            <?php if ($report_type === 'inventory_reductions' || $report_type === 'supplier_orders'): ?>
                                <div class="col-lg-4 col-md-6">
                                    <label for="start_date" class="form-label fw-semibold">
                                        <i class="bi bi-calendar-event me-1"></i>Start Date
                                    </label>
                                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                                </div>
                                <div class="col-lg-4 col-md-6">
                                    <label for="end_date" class="form-label fw-semibold">
                                        <i class="bi bi-calendar-check me-1"></i>End Date
                                    </label>
                                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($report_type === 'supplier_orders'): ?>
                                <div class="col-lg-4 col-md-6">
                                    <label for="supplier_id" class="form-label fw-semibold">
                                        <i class="bi bi-people me-1"></i>Supplier
                                    </label>
                                    <select class="form-select" id="supplier_id" name="supplier_id">
                                        <option value="">All Suppliers</option>
                                        <?php foreach ($suppliers as $supplier): ?>
                                            <option value="<?php echo $supplier['id']; ?>" <?php echo $supplier_id == $supplier['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($supplier['company_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($report_type === 'monthly_most_ordered' || $report_type === 'total_sales'): ?>
                                <div class="col-lg-4 col-md-6">
                                    <label for="month" class="form-label fw-semibold">
                                        <i class="bi bi-calendar-month me-1"></i>Month
                                    </label>
                                    <select class="form-select" id="month" name="month">
                                        <?php for ($i = 1; $i <= 12; $i++): ?>
                                            <option value="<?php echo $i; ?>" <?php echo $month == $i ? 'selected' : ''; ?>>
                                                <?php echo getMonthName($i); ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-lg-4 col-md-6">
                                    <label for="year" class="form-label fw-semibold">
                                        <i class="bi bi-calendar-year me-1"></i>Year
                                    </label>
                                    <select class="form-select" id="year" name="year">
                                        <?php for ($i = 2023; $i <= date('Y'); $i++): ?>
                                            <option value="<?php echo $i; ?>" <?php echo $year == $i ? 'selected' : ''; ?>>
                                                <?php echo $i; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            <?php endif; ?>
                            
                            <div class="col-12 mt-4">
                                <div class="d-flex flex-wrap gap-3">
                                    <button type="submit" class="btn" 
                                            style="background: #17a2b8; color: #ffffff; border: none; border-radius: 8px; padding: 0.5rem 1.5rem;">
                                        <i class="bi bi-search me-1"></i>Apply Filters
                                    </button>
                                    <a href="?report_type=<?php echo $report_type; ?>" class="btn" 
                                       style="background: #2c3e50; color: #e8f4fd; border: none; border-radius: 8px; padding: 0.5rem 1.5rem;">
                                        <i class="bi bi-arrow-clockwise me-1"></i>Reset Filters
                                    </a>
                                    <?php if (count($report_data) > 0): ?>
                                        <button type="button" class="btn" onclick="exportTableToCSV()" 
                                                style="background: #28a745; color: #ffffff; border: none; border-radius: 8px; padding: 0.5rem 1.5rem;">
                                            <i class="bi bi-file-earmark-excel me-1"></i>Export to CSV
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Chart and Insights -->
                <?php if (count($chart_data) > 0): ?>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card mb-4" style="background: #16213e; border: 1px solid #2c3e50; border-radius: 15px;">
                                <div class="card-header py-3" style="background: #16213e; border-bottom: 1px solid #2c3e50; border-radius: 15px 15px 0 0;">
                                    <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                                        <i class="bi bi-bar-chart me-2"></i>
                                        <?php
                                        switch ($report_type) {
                                            case 'inventory_reductions':
                                                echo 'Top 5 Reduced Items';
                                                break;
                                            case 'supplier_orders':
                                                echo 'Orders by Supplier';
                                                break;
                                            case 'monthly_most_ordered':
                                                echo 'Top Items for ' . getMonthName($month) . ' ' . $year;
                                                break;
                                            case 'total_sales':
                                                echo 'Daily Sales for ' . getMonthName($month) . ' ' . $year;
                                                break;
                                        }
                                        ?>
                                    </h6>
                                </div>
                                <div class="card-body p-4">
                                    <div class="chart-container">
                                        <canvas id="reportChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card insights-card mb-4" style="border-radius: 15px;">
                                <div class="card-header py-3" style="background: #16213e; border-bottom: 1px solid #2c3e50; border-radius: 15px 15px 0 0;">
                                    <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                                        <i class="bi bi-lightbulb me-2"></i>Key Insights
                                    </h6>
                                </div>
                                <div class="card-body p-4">
                                    <?php
                                    switch ($report_type) {
                                        case 'inventory_reductions':
                                            $total_reductions = array_sum(array_column($chart_data, 'total_reduction'));
                                            $top_item = $chart_data[0]['item_name'] ?? 'N/A';
                                            $top_reduction = $chart_data[0]['total_reduction'] ?? 0;
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-graph-down insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Total Items Reduced</div>';
                                            echo '<div class="insight-value">' . count($report_data) . '</div>';
                                            echo '</div></div>';
                                            
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-box-seam insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Total Quantity Reduced</div>';
                                            echo '<div class="insight-value">' . $total_reductions . '</div>';
                                            echo '</div></div>';
                                            
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-trophy insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Most Reduced Item</div>';
                                            echo '<div class="insight-value">' . htmlspecialchars($top_item) . '</div>';
                                            echo '</div></div>';
                                            
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-currency-dollar insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Total Value Reduced</div>';
                                            echo '<div class="insight-value">₱' . number_format($total_price_value, 2) . '</div>';
                                            echo '</div></div>';
                                            break;
                                            
                                        case 'supplier_orders':
                                            $total_orders = array_sum(array_column($chart_data, 'order_count'));
                                            $top_supplier = $chart_data[0]['supplier'] ?? 'N/A';
                                            $top_orders = $chart_data[0]['order_count'] ?? 0;
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-truck insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Total Orders</div>';
                                            echo '<div class="insight-value">' . count($report_data) . '</div>';
                                            echo '</div></div>';
                                            
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-people insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Active Suppliers</div>';
                                            echo '<div class="insight-value">' . count($chart_data) . '</div>';
                                            echo '</div></div>';
                                            
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-star insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Top Supplier</div>';
                                            echo '<div class="insight-value">' . htmlspecialchars($top_supplier) . '</div>';
                                            echo '</div></div>';
                                            break;
                                            
                                        case 'monthly_most_ordered':
                                            $total_quantity = array_sum(array_column($chart_data, 'total_quantity'));
                                            $top_item = $chart_data[0]['item_name'] ?? 'N/A';
                                            $top_quantity = $chart_data[0]['total_quantity'] ?? 0;
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-calendar-check insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Month</div>';
                                            echo '<div class="insight-value">' . getMonthName($month) . ' ' . $year . '</div>';
                                            echo '</div></div>';
                                            
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-box-seam insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Total Items Ordered</div>';
                                            echo '<div class="insight-value">' . $total_quantity . '</div>';
                                            echo '</div></div>';
                                            
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-trophy insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Most Ordered Item</div>';
                                            echo '<div class="insight-value">' . htmlspecialchars($top_item) . '</div>';
                                            echo '</div></div>';
                                            break;
                                            
                                        case 'total_sales':
                                            $total_items_sold = array_sum(array_column($report_data, 'quantity_sold'));
                                            $top_selling_item = $report_data[0]['item_name'] ?? 'N/A';
                                            $top_sales_amount = $report_data[0]['total_sales'] ?? 0;
                                            
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-calendar-check insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Month</div>';
                                            echo '<div class="insight-value">' . getMonthName($month) . ' ' . $year . '</div>';
                                            echo '</div></div>';
                                            
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-currency-dollar insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Total Sales</div>';
                                            echo '<div class="insight-value">₱' . number_format($total_monthly_sales, 2) . '</div>';
                                            echo '</div></div>';
                                            
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-box-seam insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Items Sold</div>';
                                            echo '<div class="insight-value">' . $total_items_sold . '</div>';
                                            echo '</div></div>';
                                            
                                            echo '<div class="insight-item">';
                                            echo '<i class="bi bi-trophy insight-icon"></i>';
                                            echo '<div class="insight-text">';
                                            echo '<div>Top Selling Item</div>';
                                            echo '<div class="insight-value">' . htmlspecialchars($top_selling_item) . '</div>';
                                            echo '</div></div>';
                                            break;
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Report Data -->
                <div class="card mb-4" style="background: #16213e; border: 1px solid #2c3e50; border-radius: 15px;">
                    <div class="card-header py-3" style="background: #16213e; border-bottom: 1px solid #2c3e50; border-radius: 15px 15px 0 0;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                                <i class="bi bi-table me-2"></i>
                                <?php
                                switch ($report_type) {
                                    case 'inventory_reductions':
                                        echo 'Inventory Reduction Report';
                                        break;
                                    case 'supplier_orders':
                                        echo 'Supplier Order Report';
                                        break;
                                    case 'monthly_most_ordered':
                                        echo 'Monthly Most Ordered Items - ' . getMonthName($month) . ' ' . $year;
                                        break;
                                    case 'total_sales':
                                        echo 'Total Sales Report - ' . getMonthName($month) . ' ' . $year;
                                        break;
                                }
                                ?>
                            </h6>
                            <div class="d-flex align-items-center gap-3">
                                <?php if ($report_type === 'inventory_reductions'): ?>
                                    <span class="badge fw-semibold" style="background: #17a2b8; color: #ffffff;">
                                        <?php echo count($report_data); ?> of <?php echo $totalItems; ?> Records
                                        <?php if ($totalPages > 1): ?>
                                            (Page <?php echo $page; ?> of <?php echo $totalPages; ?>)
                                        <?php endif; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge fw-semibold" style="background: #17a2b8; color: #ffffff;"><?php echo count($report_data); ?> Records</span>
                                <?php endif; ?>
                                <?php if (count($report_data) > 0): ?>
                                    <button type="button" class="btn btn-sm" onclick="exportTableToCSV()" 
                                            style="background: #28a745; color: #ffffff; border: none; border-radius: 8px;">
                                        <i class="bi bi-download me-1"></i>Export
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="reportTable" width="100%" cellspacing="0">
                                <thead>
                                    <?php if ($report_type === 'inventory_reductions'): ?>
                                        <tr>
                                            <th>Item</th>
                                            <th>SKU</th>
                                            <th>Category</th>
                                            <th>Brand</th>
                                            <th>Price</th>
                                            <th>Previous Qty</th>
                                            <th>New Qty</th>
                                            <th>Change</th>
                                            <th>Total Value</th>
                                            <th>User</th>
                                            <th>Date</th>
                                        </tr>
                                    <?php elseif ($report_type === 'supplier_orders'): ?>
                                        <tr>
                                            <th>Supplier</th>
                                            <th>Item</th>
                                            <th>SKU</th>
                                            <th>Category</th>
                                            <th>Brand</th>
                                            <th>Price</th>
                                            <th>Quantity</th>
                                            <th>Status</th>
                                            <th>Order Date</th>
                                            <th>Received Date</th>
                                        </tr>
                                    <?php elseif ($report_type === 'monthly_most_ordered'): ?>
                                        <tr>
                                            <th>Item</th>
                                            <th>SKU</th>
                                            <th>Category</th>
                                            <th>Brand</th>
                                            <th>Price</th>
                                            <th>Supplier</th>
                                            <th>Total Quantity</th>
                                            <th>Order Count</th>
                                        </tr>
                                    <?php elseif ($report_type === 'total_sales'): ?>
                                        <tr>
                                            <th>Item</th>
                                            <th>SKU</th>
                                            <th>Category</th>
                                            <th>Brand</th>
                                            <th>Price</th>
                                            <th>Quantity Sold</th>
                                            <th>Total Sales</th>
                                            <th>User</th>
                                            <th>Date</th>
                                        </tr>
                                    <?php endif; ?>
                                </thead>
                                <tbody>
                                    <?php if (count($report_data) > 0): ?>
                                        <?php foreach ($report_data as $row): ?>
                                            <?php if ($report_type === 'inventory_reductions'): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['sku']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['brand'] ?: 'N/A'); ?></td>
                                                    <td><span class="price-display">₱<?php echo number_format($row['price'], 2); ?></span></td>
                                                    <td><?php echo $row['previous_quantity']; ?></td>
                                                    <td><?php echo $row['new_quantity']; ?></td>
                                                    <td class="text-danger">-<?php echo $row['change_quantity']; ?></td>
                                                    <td><span class="price-display text-danger">₱<?php echo number_format($row['price'] * $row['change_quantity'], 2); ?></span></td>
                                                    <td><?php echo htmlspecialchars($row['user']); ?></td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($row['report_date'])); ?></td>
                                                </tr>
                                            <?php elseif ($report_type === 'supplier_orders'): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['supplier']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['sku']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['brand'] ?: 'N/A'); ?></td>
                                                    <td><span class="price-display">₱<?php echo number_format($row['price'], 2); ?></span></td>
                                                    <td><?php echo $row['quantity']; ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $row['status'] === 'received' ? 'success' : 'warning'; ?>">
                                                            <?php echo ucfirst($row['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('M d, Y', strtotime($row['order_date'])); ?></td>
                                                    <td>
                                                        <?php 
                                                            $isReceived = ($row['status'] === 'received');
                                                            $dateValid = !empty($row['received_date']) && $row['received_date'] !== '0000-00-00 00:00:00';
                                                            echo ($isReceived && $dateValid) ? date('M d, Y', strtotime($row['received_date'])) : '-';
                                                        ?>
                                                    </td>
                                                </tr>
                                            <?php elseif ($report_type === 'monthly_most_ordered'): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['sku']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['brand'] ?: 'N/A'); ?></td>
                                                    <td><span class="price-display">₱<?php echo number_format($row['price'], 2); ?></span></td>
                                                    <td><?php echo htmlspecialchars($row['supplier']); ?></td>
                                                    <td><?php echo $row['total_quantity']; ?></td>
                                                    <td><?php echo $row['order_count']; ?></td>
                                                </tr>
                                            <?php elseif ($report_type === 'total_sales'): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['sku']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['brand'] ?: 'N/A'); ?></td>
                                                    <td><span class="price-display">₱<?php echo number_format($row['price'], 2); ?></span></td>
                                                    <td><?php echo $row['quantity_sold']; ?></td>
                                                    <td><span class="price-display text-success">₱<?php echo number_format($row['total_sales'], 2); ?></span></td>
                                                    <td><?php echo htmlspecialchars($row['user']); ?></td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($row['report_date'])); ?></td>
                                                </tr>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="11" class="text-center" style="color: #b8c5d1; padding: 2rem;">
                                                <i class="bi bi-inbox" style="font-size: 3rem; color: #2c3e50; margin-bottom: 1rem;"></i><br>
                                                No data found for the selected filters
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination for Inventory Reductions -->
                        <?php if ($report_type === 'inventory_reductions' && $totalPages > 1): ?>
                            <div class="d-flex justify-content-center mt-4 pagination-wrap align-items-center">
                                <?php
                                    $baseParams = [];
                                    if ($start_date !== $default_start_date) $baseParams['start_date'] = $start_date;
                                    if ($end_date !== $default_end_date) $baseParams['end_date'] = $end_date;
                                    $baseParams['report_type'] = $report_type;
                                ?>
                                <?php if ($page > 1): ?>
                                    <?php 
                                    $prevParams = array_merge($baseParams, ['page' => $page - 1]);
                                    // Sanitize all parameters
                                    $prevParams = array_map(function($value) {
                                        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                                    }, $prevParams);
                                    ?>
                                    <a href="?<?php echo http_build_query($prevParams); ?>" class="btn pagination-prev me-2" role="button" aria-label="Previous page">
                                        &laquo; Previous
                                    </a>
                                <?php else: ?>
                                    <button class="btn pagination-prev me-2" disabled aria-disabled="true">&laquo; Previous</button>
                                <?php endif; ?>

                                <!-- Centered page indicator -->
                                <div class="page-center text-center mx-2">
                                    <span class="page-indicator" aria-live="polite" aria-atomic="true">
                                        <?php echo htmlspecialchars($page, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>

                                <?php if ($page < $totalPages): ?>
                                    <?php 
                                    $nextParams = array_merge($baseParams, ['page' => $page + 1]);
                                    // Sanitize all parameters
                                    $nextParams = array_map(function($value) {
                                        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                                    }, $nextParams);
                                    ?>
                                    <a href="?<?php echo http_build_query($nextParams); ?>" class="btn pagination-next ms-2" role="button" aria-label="Next page">
                                        Next &raquo;
                                    </a>
                                <?php else: ?>
                                    <button class="btn pagination-next ms-2" disabled aria-disabled="true">Next &raquo;</button>
                                <?php endif; ?>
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
        // Chart initialization
        <?php if (count($chart_data) > 0): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('reportChart').getContext('2d');
            
            <?php if ($report_type === 'inventory_reductions'): ?>
                const labels = <?php echo json_encode(array_column($chart_data, 'item_name')); ?>;
                const data = <?php echo json_encode(array_column($chart_data, 'total_reduction')); ?>;
                const chartTitle = 'Top Reduced Items';
                const chartColors = [
                    'rgba(255, 99, 132, 0.8)',   // Red
                    'rgba(54, 162, 235, 0.8)',   // Blue
                    'rgba(255, 205, 86, 0.8)',   // Yellow
                    'rgba(75, 192, 192, 0.8)',   // Teal
                    'rgba(153, 102, 255, 0.8)'   // Purple
                ];
            <?php elseif ($report_type === 'supplier_orders'): ?>
                const labels = <?php echo json_encode(array_column($chart_data, 'supplier')); ?>;
                const data = <?php echo json_encode(array_column($chart_data, 'order_count')); ?>;
                const chartTitle = 'Orders by Supplier';
                const chartColors = [
                    'rgba(255, 159, 64, 0.8)',   // Orange
                    'rgba(199, 199, 199, 0.8)',  // Gray
                    'rgba(83, 102, 255, 0.8)',   // Indigo
                    'rgba(255, 99, 255, 0.8)',   // Pink
                    'rgba(255, 159, 243, 0.8)'   // Light Pink
                ];
            <?php elseif ($report_type === 'monthly_most_ordered'): ?>
                const labels = <?php echo json_encode(array_column($chart_data, 'item_name')); ?>;
                const data = <?php echo json_encode(array_column($chart_data, 'total_quantity')); ?>;
                const chartTitle = 'Top Items for <?php echo getMonthName($month) . ' ' . $year; ?>';
                const chartColors = [
                    'rgba(75, 192, 192, 0.8)',   // Teal
                    'rgba(255, 99, 132, 0.8)',   // Red
                    'rgba(54, 162, 235, 0.8)',   // Blue
                    'rgba(255, 205, 86, 0.8)',   // Yellow
                    'rgba(153, 102, 255, 0.8)'   // Purple
                ];
            <?php elseif ($report_type === 'total_sales'): ?>
                const labels = <?php echo json_encode(array_map(function($item) { return date('M d', strtotime($item['sale_date'])); }, $chart_data)); ?>;
                const data = <?php echo json_encode(array_column($chart_data, 'daily_sales')); ?>;
                const chartTitle = 'Daily Sales for <?php echo getMonthName($month) . ' ' . $year; ?>';
                const chartColors = [
                    'rgba(255, 193, 7, 0.8)',    // Gold
                    'rgba(40, 167, 69, 0.8)',    // Green
                    'rgba(220, 53, 69, 0.8)',    // Red
                    'rgba(0, 123, 255, 0.8)',    // Blue
                    'rgba(108, 117, 125, 0.8)'   // Gray
                ];
            <?php endif; ?>
            
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: chartTitle,
                        data: data,
                        backgroundColor: chartColors.slice(0, data.length),
                        borderColor: chartColors.slice(0, data.length).map(color => color.replace('0.8', '1')),
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.1)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        });
        <?php endif; ?>
        
        // Export table to CSV
        function exportTableToCSV() {
            const table = document.getElementById('reportTable');
            let csv = [];
            const rows = table.querySelectorAll('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const row = [], cols = rows[i].querySelectorAll('td, th');
                
                for (let j = 0; j < cols.length; j++) {
                    // Replace HTML entities and commas
                    let data = cols[j].innerText.replace(/"/g, '""');
                    row.push('"' + data + '"');
                }
                
                csv.push(row.join(','));
            }
            
            // Download CSV file
            downloadCSV(csv.join('\n'), 'report_<?php echo htmlspecialchars($report_type, ENT_QUOTES, 'UTF-8'); ?>_<?php echo htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>.csv');
        }
        
        function downloadCSV(csv, filename) {
            const csvFile = new Blob([csv], {type: 'text/csv'});
            const downloadLink = document.createElement('a');
            
            // Create a download link
            downloadLink.download = filename;
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = 'none';
            
            // Add link to DOM and trigger download
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }
    </script>
</body>
</html>