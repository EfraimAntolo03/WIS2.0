<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('supplier_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireLogin();

// Check if user is a supplier
$stmt = $pdo->prepare("SELECT id FROM suppliers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$supplier = $stmt->fetch();

if (!$supplier) {
    header('Location: supplier_dashboard.php');
    exit;
}

$supplier_id = $supplier['id'];

// Process form submissions
$message = '';
$messageType = '';

// Add new item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $item_name = capitalizeWords(sanitizeInput($_POST['item_name']));
    $brand = sanitizeInput($_POST['brand']);
    $category = sanitizeInput($_POST['category']);
    $sku = sanitizeInput($_POST['sku']);
    $quantity = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];
    
    // Validate input
    if (empty($item_name) || empty($brand) || empty($category) || empty($sku)) {
        $message = "Please fill in all required fields";
        $messageType = "danger";
    } elseif (strlen($item_name) > 255) {
        $message = "Item name cannot exceed 255 characters";
        $messageType = "danger";
    } elseif ($quantity < 0) {
        $message = "Quantity cannot be negative";
        $messageType = "danger";
    } elseif ($quantity > 300) {
        $message = "Quantity cannot exceed 300";
        $messageType = "danger";
    } elseif ($price < 0) {
        $message = "Price cannot be negative";
        $messageType = "danger";
    } else {
        try {
            // Check if SKU already exists for this supplier
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM supplier_inventory WHERE sku = ? AND supplier_id = ?");
            $stmt->execute([$sku, $supplier_id]);
            $count = $stmt->fetchColumn();
            
            if ($count > 0) {
                $message = "SKU already exists in your inventory";
                $messageType = "danger";
            } else {
                // Insert new item
                $stmt = $pdo->prepare("INSERT INTO supplier_inventory (item_name, brand, category, sku, quantity, price, supplier_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$item_name, $brand, $category, $sku, $quantity, $price, $supplier_id]);
                
                // Log the activity
                $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
                $stmt->execute([$_SESSION['user_id'], "Added new item to supplier inventory: $item_name (SKU: $sku)"]);
                
                $message = "Item added successfully";
                $messageType = "success";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Update item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_item'])) {
    $id = (int)$_POST['id'];
    $item_name = capitalizeWords(sanitizeInput($_POST['item_name']));
    $brand = sanitizeInput($_POST['brand']);
    $category = sanitizeInput($_POST['category']);
    $sku = sanitizeInput($_POST['sku']);
    $quantity = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];
    
    // Validate input
    if (empty($item_name) || empty($brand) || empty($category) || empty($sku)) {
        $message = "Please fill in all required fields";
        $messageType = "danger";
    } elseif (strlen($item_name) > 255) {
        $message = "Item name cannot exceed 255 characters";
        $messageType = "danger";
    } elseif ($quantity < 0) {
        $message = "Quantity cannot be negative";
        $messageType = "danger";
    } elseif ($quantity > 300) {
        $message = "Quantity cannot exceed 300";
        $messageType = "danger";
    } elseif ($price < 0) {
        $message = "Price cannot be negative";
        $messageType = "danger";
    } else {
        try {
            // Check if SKU already exists for other items of this supplier
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM supplier_inventory WHERE sku = ? AND supplier_id = ? AND id != ?");
            $stmt->execute([$sku, $supplier_id, $id]);
            $count = $stmt->fetchColumn();
            
            if ($count > 0) {
                $message = "SKU already exists for another item in your inventory";
                $messageType = "danger";
            } else {
                // Update item
                $stmt = $pdo->prepare("UPDATE supplier_inventory SET item_name = ?, brand = ?, category = ?, sku = ?, quantity = ?, price = ? WHERE id = ? AND supplier_id = ?");
                $stmt->execute([$item_name, $brand, $category, $sku, $quantity, $price, $id, $supplier_id]);
                
                // Log the activity
                $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
                $stmt->execute([$_SESSION['user_id'], "Updated supplier inventory item: $item_name (SKU: $sku)"]);
                
                $message = "Item updated successfully";
                $messageType = "success";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Delete item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_item'])) {
    $id = (int)$_POST['id'];
    
    try {
        // Get item details for logging
        $stmt = $pdo->prepare("SELECT item_name, sku FROM supplier_inventory WHERE id = ? AND supplier_id = ?");
        $stmt->execute([$id, $supplier_id]);
        $item = $stmt->fetch();
        
        if ($item) {
            // Delete item
            $stmt = $pdo->prepare("DELETE FROM supplier_inventory WHERE id = ? AND supplier_id = ?");
            $stmt->execute([$id, $supplier_id]);
            
            // Log the activity
            $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], "Deleted supplier inventory item: {$item['item_name']} (SKU: {$item['sku']})"]);
            
            $message = "Item deleted successfully";
            $messageType = "success";
        } else {
            $message = "Item not found";
            $messageType = "danger";
        }
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Get inventory categories
$stmt = $pdo->prepare("SELECT DISTINCT category FROM supplier_inventory WHERE supplier_id = ? ORDER BY category");
$stmt->execute([$supplier_id]);
$categories = $stmt->fetchAll();

// Filters
$category_filter = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Build WHERE clause and params
$where = "WHERE supplier_id = ?";
$params = [$supplier_id];

if (!empty($category_filter)) {
    $where .= " AND category = ?";
    $params[] = $category_filter;
}

if (!empty($search)) {
    $where .= " AND (item_name LIKE ? OR brand LIKE ? OR sku LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

// Total items for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM supplier_inventory $where");
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();

// Pagination settings
$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$totalPages = max(1, (int)ceil($totalItems / $perPage));
$offset = ($page - 1) * $perPage;

// Fetch items with LIMIT/OFFSET
$query = "SELECT * FROM supplier_inventory $where ORDER BY item_name LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($query);

// bind existing WHERE params
$bindIndex = 1;
foreach ($params as $p) {
    $stmt->bindValue($bindIndex, $p);
    $bindIndex++;
}

// bind LIMIT and OFFSET as integers
$stmt->bindValue($bindIndex, (int)$perPage, PDO::PARAM_INT);
$bindIndex++;
$stmt->bindValue($bindIndex, (int)$offset, PDO::PARAM_INT);

$stmt->execute();
$inventory = $stmt->fetchAll();

// getStockStatus() function is already defined in config.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Inventory - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/supplier_inventory.css">
    <style>
        /* Midnight Express Theme for Supplier Inventory */
        body {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .main-content {
            background: #1a1a2e;
            color: #e8f4fd;
            min-height: 100vh;
        }
        
        /* Page Header */
        .page-header {
            background: #16213e;
            border: 1px solid #2c3e50;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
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
            background: linear-gradient(90deg, #17a2b8, #28a745);
            border-radius: 15px 15px 0 0;
        }
        
        .page-header h2 {
            color: #e8f4fd;
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .page-header p {
            color: #b8c5d1;
            font-size: 1.1rem;
            margin-bottom: 0;
        }
        
        .page-title {
            color: #e8f4fd;
            font-weight: 700;
            font-size: 2rem;
            margin-bottom: 0;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .page-title i {
            color: #17a2b8;
            margin-right: 0.5rem;
        }
        
        /* Card Styling */
        .card {
            background: #16213e !important;
            border: 1px solid #2c3e50 !important;
            border-radius: 15px !important;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3) !important;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.4);
        }
        
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #17a2b8, #28a745);
            border-radius: 15px 15px 0 0;
        }
        
        .card-header {
            background: #2c3e50 !important;
            border-bottom: 1px solid #2c3e50 !important;
            border-radius: 15px 15px 0 0 !important;
            padding: 1.5rem !important;
        }
        
        .card-header h6 {
            color: #e8f4fd !important;
            font-weight: 600;
            font-size: 1.1rem;
            margin: 0;
        }
        
        .card-header i {
            color: #17a2b8;
            margin-right: 0.5rem;
        }
        
        .card-body {
            background: #16213e;
            color: #e8f4fd;
            padding: 1.5rem;
        }
        
        /* Table Styling */
        .table {
            background: #16213e;
            color: #e8f4fd;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .table thead th {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
            border: none !important;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            padding: 1rem 0.75rem;
        }
        
        .table thead th i {
            color: #17a2b8;
            margin-right: 0.25rem;
        }
        
        .table tbody td {
            background: #16213e;
            color: #e8f4fd;
            border-bottom: 1px solid #2c3e50;
            vertical-align: middle;
            padding: 1rem 0.75rem;
        }
        
        .table tbody tr:hover {
            background: #1a1a2e;
            color: #e8f4fd;
        }
        
        .table tbody tr:hover td {
            background: #1a1a2e;
        }
        
        /* Item Styling */
        .item-name strong {
            color: #e8f4fd;
            font-weight: 600;
        }
        
        .sku-code {
            background: #1a1a2e;
            color: #e8f4fd;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            border: 1px solid #2c3e50;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
        }
        
        .quantity-badge {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: #ffffff;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .price-display {
            color: #28a745;
            font-weight: 600;
            font-size: 1rem;
        }
        
        /* Badge Styling */
        .badge.bg-info {
            background: linear-gradient(135deg, #17a2b8, #138496) !important;
            color: #ffffff !important;
        }
        
        .badge.bg-success {
            background: linear-gradient(135deg, #28a745, #1e7e34) !important;
            color: #ffffff !important;
        }
        
        .badge.bg-warning {
            background: linear-gradient(135deg, #ffc107, #e0a800) !important;
            color: #000000 !important;
        }
        
        .badge.bg-danger {
            background: linear-gradient(135deg, #dc3545, #c82333) !important;
            color: #ffffff !important;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        
        .btn-sm {
            padding: 0.5rem 0.75rem;
            font-size: 0.85rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #17a2b8, #138496);
            border: none;
            color: #ffffff;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #138496, #0f6674);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(23, 162, 184, 0.3);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            border: none;
            color: #ffffff;
        }
        
        .btn-success:hover {
            background: linear-gradient(135deg, #1e7e34, #155724);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #c82333);
            border: none;
            color: #ffffff;
        }
        
        .btn-danger:hover {
            background: linear-gradient(135deg, #c82333, #bd2130);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
        }
        
        /* Header Buttons */
        .btn {
            border-radius: 10px;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
            border: none;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        /* Form Controls */
        .form-control, .form-select {
            background: #1a1a2e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            border-radius: 8px;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            background: #1a1a2e;
            color: #e8f4fd;
            border-color: #17a2b8;
            box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
        }
        
        .form-control::placeholder {
            color: #b8c5d1;
        }
        
        /* Filter Section */
        .row.mb-4 {
            background: #1a1a2e;
            border: 1px solid #2c3e50;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            color: #e8f4fd;
            font-weight: 600;
            margin-bottom: 0.5rem;
            white-space: nowrap;
        }
        
        .form-label i {
            color: #17a2b8;
            margin-right: 0.25rem;
        }
        
        .btn-outline-primary {
            background: transparent;
            color: #17a2b8;
            border: 1px solid #17a2b8;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-outline-primary:hover {
            background: #17a2b8;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(23, 162, 184, 0.3);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #b8c5d1;
        }
        
        .empty-icon {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 1rem;
        }
        
        .empty-title {
            color: #e8f4fd;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .empty-message {
            color: #b8c5d1;
            margin-bottom: 0;
        }
        
        /* Pagination */
        .pagination-wrap {
            margin-top: 2rem;
        }
        
        .pagination-prev, .pagination-next {
            background: #16213e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .pagination-prev:hover, .pagination-next:hover {
            background: #17a2b8;
            color: #ffffff;
            transform: translateY(-2px);
        }
        
        .pagination-prev:disabled, .pagination-next:disabled {
            background: #2c3e50;
            color: #6c757d;
            border-color: #2c3e50;
            cursor: not-allowed;
        }
        
        .page-indicator {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: #ffffff;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        /* Modal Styling */
        .modal-content {
            background: #16213e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            border-radius: 15px;
        }
        
        .modal-header {
            background: #2c3e50;
            color: #e8f4fd;
            border-bottom: 1px solid #2c3e50;
            border-radius: 15px 15px 0 0;
        }
        
        .modal-title {
            color: #e8f4fd;
            font-weight: 600;
        }
        
        .modal-title i {
            color: #17a2b8;
        }
        
        .modal-body {
            background: #16213e;
            color: #e8f4fd;
        }
        
        .modal-footer {
            background: #16213e;
            color: #e8f4fd;
            border-top: 1px solid #2c3e50;
            border-radius: 0 0 15px 15px;
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #495057);
            border: none;
            color: #ffffff;
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, #5a6268, #343a40);
            transform: translateY(-2px);
        }
        
        /* Alert Styling */
        .alert {
            border-radius: 10px;
            border: none;
            font-weight: 500;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
        }
        
        /* Animation */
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
        
        .card {
            animation: fadeInUp 0.6s ease-out;
        }
        
        /* Textarea Styling */
        textarea.form-control {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
            border: 1px solid #2c3e50 !important;
            border-radius: 8px !important;
            padding: 1rem 0.75rem !important;
            min-height: 120px !important;
            resize: vertical !important;
            transition: all 0.3s ease !important;
            font-family: inherit !important;
            line-height: 1.5 !important;
        }
        
        textarea.form-control:focus {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
            border-color: #17a2b8 !important;
            box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25) !important;
            outline: none !important;
        }
        
        textarea.form-control::placeholder {
            color: #6c757d !important;
            padding-bottom: 1rem !important;
        }
        
        /* Form-floating textarea specific styling */
        .form-floating > textarea.form-control {
            padding: 1rem 0.75rem 1rem 0.75rem !important;
            min-height: 120px !important;
        }
        
        .form-floating > textarea.form-control:focus {
            padding: 1rem 0.75rem 1rem 0.75rem !important;
        }
        
        .form-floating > textarea.form-control:focus ~ label {
            color: #17a2b8 !important;
            transform: none !important;
        }
        
        .form-floating > textarea.form-control:not(:placeholder-shown) ~ label {
            transform: none !important;
        }
        
        /* Textarea in modals */
        .modal textarea.form-control {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
            border: 1px solid #2c3e50 !important;
            border-radius: 8px !important;
            padding: 1rem 0.75rem !important;
            min-height: 120px !important;
        }
        
        .modal textarea.form-control:focus {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
            border-color: #17a2b8 !important;
            box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25) !important;
        }
        
        .modal textarea.form-control::placeholder {
            color: #6c757d !important;
            padding-bottom: 1rem !important;
        }
        
        /* Character counter styling */
        .char-counter {
            color: #b8c5d1;
            font-size: 0.875rem;
            margin-top: 0.5rem;
            text-align: right;
        }
        
        .char-counter.warning {
            color: #ffc107;
        }
        
        .char-counter.danger {
            color: #dc3545;
        }
        
        /* Textarea container spacing */
        .textarea-container {
            margin-bottom: 1.5rem;
        }
        
        .textarea-container .form-label {
            margin-bottom: 0.75rem;
            color: #e8f4fd;
            font-weight: 600;
        }
        
        .textarea-container .form-label i {
            color: #17a2b8;
            margin-right: 0.25rem;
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
                <!-- Page Header -->
                <div class="page-header text-center mb-4">
                    <h2 class="page-title">
                        <i class="bi bi-box-seam-fill"></i>Inventory Management
                    </h2>
                    <p style="color: #e8f4fd;">Manage your inventory items and track stock levels</p>
                </div>
                
                <!-- Action Buttons -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="d-flex justify-content-end gap-3">
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                                <i class="bi bi-plus-lg me-2"></i>Add New Item
                            </button>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-info-circle me-2"></i><?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <div class="card shadow mb-4 mt-3">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="bi bi-list-ul me-2"></i>Inventory Items
                        </h6>
                    </div>
                    <div class="card-body">
                        <!-- Filters Section -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <!-- Category Filter -->
                                <form action="" method="GET" class="mb-3">
                                    <div class="d-flex align-items-center">
                                        <label class="form-label me-3 mb-0 fw-semibold">
                                            <i class="bi bi-funnel me-1"></i>Filter by Category:
                                        </label>
                                        <select name="category" class="form-select" onchange="this.form.submit()" style="max-width: 200px;">
                                            <option value="">All Categories</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo $category_filter === $cat['category'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($cat['category']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </form>
                            </div>
                            <div class="col-md-6">
                                <!-- Search Bar -->
                                <form action="" method="GET" class="mb-3">
                                    <div class="d-flex align-items-center">
                                        <label class="form-label me-3 mb-0 fw-semibold">
                                            <i class="bi bi-search me-1"></i>Search:
                                        </label>
                                        <input type="text" name="search" class="form-control me-2" placeholder="Search items..." value="<?php echo htmlspecialchars($search); ?>" style="max-width: 250px;">
                                        <button type="submit" class="btn btn-outline-primary">
                                            <i class="bi bi-search"></i>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th><i class="bi bi-tag-fill me-1"></i>Item Name</th>
                                        <th><i class="bi bi-building me-1"></i>Brand</th>
                                        <th><i class="bi bi-grid-3x3-gap-fill me-1"></i>Category</th>
                                        <th><i class="bi bi-upc-scan me-1"></i>SKU</th>
                                        <th><i class="bi bi-123 me-1"></i>Quantity</th>
                                        <th><i class="bi bi-currency-dollar me-1"></i>Price</th>
                                        <th><i class="bi bi-info-circle-fill me-1"></i>Status</th>
                                        <th><i class="bi bi-gear-fill me-1"></i>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($inventory) > 0): ?>
                                        <?php foreach ($inventory as $item): ?>
                                            <tr>
                                                <td>
                                                    <div class="item-name">
                                                        <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($item['brand']); ?></td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo htmlspecialchars($item['category']); ?></span>
                                                </td>
                                                <td>
                                                    <code class="sku-code"><?php echo htmlspecialchars($item['sku']); ?></code>
                                                </td>
                                                <td>
                                                    <span class="quantity-badge"><?php echo (int)$item['quantity']; ?></span>
                                                </td>
                                                <td>
                                                    <span class="price-display">₱<?php echo number_format($item['price'], 2); ?></span>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $status = getStockStatus($item['quantity']);
                                                    $statusClass = $status === 'In Stock' ? 'success' : ($status === 'Low Stock' ? 'warning' : 'danger');
                                                    ?>
                                                    <span class="badge bg-<?php echo $statusClass; ?>">
                                                        <i class="bi bi-circle-fill me-1"></i><?php echo $status; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <button type="button" class="btn btn-sm btn-primary edit-btn" 
                                                                data-id="<?php echo $item['id']; ?>"
                                                                data-item-name="<?php echo htmlspecialchars($item['item_name']); ?>"
                                                                data-brand="<?php echo htmlspecialchars($item['brand']); ?>"
                                                                data-category="<?php echo htmlspecialchars($item['category']); ?>"
                                                                data-sku="<?php echo htmlspecialchars($item['sku']); ?>"
                                                                data-quantity="<?php echo htmlspecialchars($item['quantity']); ?>"
                                                                data-price="<?php echo htmlspecialchars($item['price']); ?>">
                                                            <i class="bi bi-pencil-fill"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger delete-btn" 
                                                                data-id="<?php echo $item['id']; ?>"
                                                                data-item-name="<?php echo htmlspecialchars($item['item_name']); ?>">
                                                            <i class="bi bi-trash-fill"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center empty-state">
                                                <div class="empty-icon">
                                                    <i class="bi bi-box-seam"></i>
                                                </div>
                                                <h5 class="empty-title">No inventory items found</h5>
                                                <p class="empty-message">Start by adding your first inventory item.</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                            <div class="d-flex justify-content-end mt-4 pagination-wrap align-items-center">
                                <?php
                                    $baseParams = [];
                                    if ($category_filter !== '') $baseParams['category'] = $category_filter;
                                    if ($search !== '') $baseParams['search'] = $search;
                                ?>
                                <?php if ($page > 1): ?>
                                    <?php $prevParams = array_merge($baseParams, ['page' => $page - 1]); ?>
                                    <a href="?<?php echo http_build_query($prevParams); ?>" class="btn pagination-prev me-2" role="button" aria-label="Previous page">
                                        &laquo; Previous
                                    </a>
                                <?php else: ?>
                                    <button class="btn pagination-prev me-2" disabled aria-disabled="true">&laquo; Previous</button>
                                <?php endif; ?>

                                <!-- Centered page indicator -->
                                <div class="page-center text-center mx-2">
                                    <span class="page-indicator" aria-live="polite" aria-atomic="true">
                                        <?php echo $page; ?>
                                    </span>
                                </div>

                                <?php if ($page < $totalPages): ?>
                                    <?php $nextParams = array_merge($baseParams, ['page' => $page + 1]); ?>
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
    
    <!-- Add Item Modal -->
    <div class="modal fade" id="addItemModal" tabindex="-1" aria-labelledby="addItemModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addItemModalLabel">
                        <i class="bi bi-plus-circle-fill me-2"></i>Add New Item
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="item_name" class="form-label">
                                <i class="bi bi-tag me-1"></i>Item Name
                            </label>
                            <input type="text" class="form-control" id="item_name" name="item_name" maxlength="255" required>
                        </div>
                        <div class="mb-3">
                            <label for="brand" class="form-label">
                                <i class="bi bi-building me-1"></i>Brand
                            </label>
                            <input type="text" class="form-control" id="brand" name="brand" maxlength="100" required>
                        </div>
                        <div class="mb-3">
                            <label for="category" class="form-label">
                                <i class="bi bi-grid-3x3-gap me-1"></i>Category
                            </label>
                            <input type="text" class="form-control" id="category" name="category" maxlength="100" required>
                        </div>
                        <div class="mb-3">
                            <label for="sku" class="form-label">
                                <i class="bi bi-upc-scan me-1"></i>SKU
                            </label>
                            <input type="text" class="form-control" id="sku" name="sku" maxlength="100" required>
                        </div>
                        <div class="mb-3">
                            <label for="quantity" class="form-label">
                                <i class="bi bi-123 me-1"></i>Quantity
                            </label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="0" max="300" value="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="price" class="form-label">
                                <i class="bi bi-currency-dollar me-1"></i>Price (₱)
                            </label>
                            <input type="number" class="form-control" id="price" name="price" min="0" step="0.01" value="0.00" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_item" class="btn btn-primary">
                            <i class="bi bi-plus-lg me-1"></i>Add Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Item Modal -->
    <div class="modal fade" id="editItemModal" tabindex="-1" aria-labelledby="editItemModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="editItemForm" action="" method="POST">
                    <input type="hidden" id="edit_id" name="id">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editItemModalLabel">
                            <i class="bi bi-pencil-square me-2"></i>Edit Item
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_item_name" class="form-label">
                                <i class="bi bi-tag me-1"></i>Item Name
                            </label>
                            <input type="text" class="form-control" id="edit_item_name" name="item_name" required maxlength="255">
                        </div>
                        <div class="mb-3">
                            <label for="edit_brand" class="form-label">
                                <i class="bi bi-building me-1"></i>Brand
                            </label>
                            <input type="text" class="form-control" id="edit_brand" name="brand" maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label for="edit_category" class="form-label">
                                <i class="bi bi-grid-3x3-gap me-1"></i>Category
                            </label>
                            <input type="text" class="form-control" id="edit_category" name="category" maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label for="edit_sku" class="form-label">
                                <i class="bi bi-upc-scan me-1"></i>SKU
                            </label>
                            <input type="text" class="form-control" id="edit_sku" name="sku" maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label for="edit_quantity" class="form-label">
                                <i class="bi bi-123 me-1"></i>Quantity
                            </label>
                            <input type="number" min="0" max="300" class="form-control" id="edit_quantity" name="quantity" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_price" class="form-label">
                                <i class="bi bi-currency-dollar me-1"></i>Price (₱)
                            </label>
                            <input type="number" min="0" step="0.01" class="form-control" id="edit_price" name="price" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_item" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i>Update Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Item Modal -->
    <div class="modal fade" id="deleteItemModal" tabindex="-1" aria-labelledby="deleteItemModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteItemModalLabel">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>Delete Item
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST">
                    <input type="hidden" id="delete_id" name="id">
                    <div class="modal-body">
                        <p>Are you sure you want to delete <span id="delete_item_name"></span>?</p>
                        <p class="text-danger">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_item" class="btn btn-danger">
                            <i class="bi bi-trash-fill me-1"></i>Delete
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/supplier_inventory.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Edit button functionality
            const editButtons = document.querySelectorAll('.edit-btn');
            const editModal = new bootstrap.Modal(document.getElementById('editItemModal'));
            
            editButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const itemName = this.getAttribute('data-item-name');
                    const brand = this.getAttribute('data-brand');
                    const category = this.getAttribute('data-category');
                    const sku = this.getAttribute('data-sku');
                    const quantity = this.getAttribute('data-quantity');
                    const price = this.getAttribute('data-price');
                    
                    document.getElementById('edit_id').value = id;
                    document.getElementById('edit_item_name').value = itemName;
                    document.getElementById('edit_brand').value = brand;
                    document.getElementById('edit_category').value = category;
                    document.getElementById('edit_sku').value = sku;
                    document.getElementById('edit_quantity').value = quantity;
                    document.getElementById('edit_price').value = price;
                    
                    editModal.show();
                });
            });
            
            // Delete button functionality
            const deleteButtons = document.querySelectorAll('.delete-btn');
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteItemModal'));
            
            deleteButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const itemName = this.getAttribute('data-item-name');
                    
                    document.getElementById('delete_id').value = id;
                    document.getElementById('delete_item_name').textContent = itemName;
                    
                    deleteModal.show();
                });
            });
        });
    </script>
</body>
</html>
