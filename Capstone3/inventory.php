<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireLogin();

// Include error modal functions
require_once 'includes/error_modal.php';

// Process form submissions
$message = '';
$messageType = '';

// Add new item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $message = "Security validation failed. Please try again.";
        $messageType = "danger";
    } else {
        $name = capitalizeWords(sanitizeInput($_POST['name'] ?? '', 'string'));
        $category = sanitizeInput($_POST['category'] ?? '', 'string');
        $sku = sanitizeInput($_POST['sku'] ?? '', 'string');
        
        // Validate quantity
        $quantityValidation = validateInt($_POST['quantity'] ?? 0, 0, 200);
        if (!$quantityValidation['valid']) {
            $message = $quantityValidation['message'];
            $messageType = "danger";
        } else {
            $quantity = $quantityValidation['value'];
            
            // Validate price
            $priceValidation = validateFloat($_POST['price'] ?? 0, 0);
            if (!$priceValidation['valid']) {
                $message = $priceValidation['message'];
                $messageType = "danger";
            } else {
                $price = $priceValidation['value'];
                $location = sanitizeInput($_POST['location'] ?? '', 'string');
                $brand = sanitizeInput($_POST['brand'] ?? '', 'string');
                $photo = null;
                
                // Handle file upload with secure validation
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $fileValidation = validateFileUpload($_FILES['photo'], ['image/jpeg', 'image/png', 'image/gif'], 2 * 1024 * 1024);
                    
                    if (!$fileValidation['valid']) {
                        $message = $fileValidation['message'];
                        $messageType = "danger";
                    } else {
                        // Generate secure file name
                        $newFileName = generateSecureFileName($_FILES['photo']['name']);
                        $uploadFileDir = __DIR__ . '/uploads/';
                        
                        if (!is_dir($uploadFileDir)) {
                            mkdir($uploadFileDir, 0755, true); // More secure permissions
                        }
                        
                        $dest_path = $uploadFileDir . $newFileName;
                        $photo = 'uploads/' . $newFileName;
                        
                        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dest_path)) {
                            $message = "Error moving the uploaded file.";
                            $messageType = "danger";
                        }
                    }
                }
                
                // Validate input
                if (empty($name) || empty($sku) || empty($location)) {
                    $message = "Please fill in all required fields";
                    $messageType = "danger";
                } elseif (strlen($name) > 200) {
                    $message = "Part name cannot exceed 200 characters";
                    $messageType = "danger";
                } else {
                    try {
                        // Check if SKU already exists
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventory WHERE sku = ?");
                        $stmt->execute([$sku]);
                        $count = $stmt->fetchColumn();
                        
                        if ($count > 0) {
                            $message = "SKU already exists";
                            $messageType = "danger";
                        } else {
                            // Insert new item
                            $stmt = $pdo->prepare("INSERT INTO inventory (name, category, sku, quantity, price, location, brand, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$name, $category, $sku, $quantity, $price, $location, $brand, $photo]);
                            
                            // Add to inventory categories if needed
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventory_categories WHERE name = ?");
                            $stmt->execute([$category]);
                            $categoryExists = $stmt->fetchColumn();
                            
                            if ($categoryExists == 0) {
                                $stmt = $pdo->prepare("INSERT INTO inventory_categories (name) VALUES (?)");
                                $stmt->execute([$category]);
                            }
                            
                            // Log the activity
                            $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
                            $stmt->execute([$_SESSION['user_id'], "Added new item: $name (SKU: $sku)"]);
                            
                            $message = "Item added successfully";
                            $messageType = "success";
                        }
                    } catch (PDOException $e) {
                        $message = handleError($e->getMessage());
                        $messageType = "danger";
                        error_log("Inventory database error: " . $e->getMessage());
                    }
                }
            }
        }
    }
}

// Update item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_item'])) {
    $id = (int)$_POST['id'];
    $name = capitalizeWords(sanitizeInput($_POST['name']));
    $category = sanitizeInput($_POST['category']);
    $sku = sanitizeInput($_POST['sku']);
    $quantity = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];
    // enforce max 200 on server side
    if ($quantity > 200) {
        $message = "Quantity cannot exceed 200.";
        $messageType = "danger";
    } else {
        $location = sanitizeInput($_POST['location']);
        $brand = sanitizeInput($_POST['brand']);
        $photo = null;
        
        // Handle file upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['photo']['tmp_name'];
            $fileName = $_FILES['photo']['name'];
            $fileSize = $_FILES['photo']['size'];
            $fileType = $_FILES['photo']['type'];
            
            // Validate file type and size
            $allowedFileTypes = ['image/jpeg', 'image/png', 'image/gif'];
            $maxFileSize = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($fileType, $allowedFileTypes)) {
                $message = "Invalid file type. Only JPG, PNG, and GIF files are allowed.";
                $messageType = "danger";
            } elseif ($fileSize > $maxFileSize) {
                $message = "File size exceeds the maximum limit of 2MB.";
                $messageType = "danger";
            } else {
                // Generate a unique file name and move the uploaded file
                $fileNameParts = pathinfo($fileName);
                $fileExtension = $fileNameParts['extension'];
                $newFileName = uniqid('item_') . '.' . $fileExtension;
                $uploadFileDir = __DIR__ . '/uploads/'; // Absolute path for moving file
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0777, true); // Create uploads folder if not exists
                }
                $dest_path = $uploadFileDir . $newFileName;
                $photo = 'uploads/' . $newFileName; // Relative path for DB and <img src>
                
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    // Success: $photo is the relative path to use in DB and <img src>
                } else {
                    $message = "Error moving the uploaded file.";
                    $messageType = "danger";
                }
            }
        }
        
        // Get existing photo to preserve if no new upload
        try {
            $stmt = $pdo->prepare("SELECT photo FROM inventory WHERE id = ?");
            $stmt->execute([$id]);
            $existingPhoto = $stmt->fetchColumn();
        } catch (PDOException $e) {
            $existingPhoto = null;
        }

        // Handle file upload (existing code) ...
        // after upload handling, ensure $photo is set to existing if no new file
        if (empty($photo)) {
            $photo = $existingPhoto; // preserve current photo when no new upload
        }
        
        // Validate input
        if (empty($name) || empty($sku) || empty($location)) {
            $message = "Please fill in all required fields";
            $messageType = "danger";
        } elseif (strlen($name) > 200) {
            $message = "Part name cannot exceed 200 characters";
            $messageType = "danger";
        } else {
            try {
                // Check if SKU already exists for other items
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventory WHERE sku = ? AND id != ?");
                $stmt->execute([$sku, $id]);
                $count = $stmt->fetchColumn();
                
                if ($count > 0) {
                    $message = "SKU already exists for another item";
                    $messageType = "danger";
                } else {
                    // Update item (photo now holds either new path or existing path)
                    $stmt = $pdo->prepare("UPDATE inventory SET name = ?, category = ?, sku = ?, quantity = ?, price = ?, location = ?, brand = ?, photo = ? WHERE id = ?");
                    $stmt->execute([$name, $category, $sku, $quantity, $price, $location, $brand, $photo, $id]);
                    
                    // Log the activity
                    $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
                    $stmt->execute([$_SESSION['user_id'], "Updated item: $name (SKU: $sku)"]);
                    
                    $message = "Item updated successfully";
                    $messageType = "success";
                }
            } catch (PDOException $e) {
                $message = handleError($e->getMessage());
                $messageType = "danger";
                error_log("Inventory database error: " . $e->getMessage());
            }
        }
    }
}

// Delete item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_item'])) {
    $id = (int)$_POST['id'];
    
    try {
        // Get item details for logging
        $stmt = $pdo->prepare("SELECT name, sku FROM inventory WHERE id = ?");
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        
        // Delete item
        $stmt = $pdo->prepare("DELETE FROM inventory WHERE id = ?");
        $stmt->execute([$id]);
        
        // Log the activity
        $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], "Deleted item: {$item['name']} (SKU: {$item['sku']})"]);
        
        $message = "Item deleted successfully";
        $messageType = "success";
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Add new category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $categoryName = sanitizeInput($_POST['category_name']);

    // Validate input
    if (empty($categoryName)) {
        $message = "Category name cannot be empty";
        $messageType = "danger";
    } elseif (strlen($categoryName) > 100) {
        $message = "Category name cannot exceed 100 characters";
        $messageType = "danger";
    } else {
        try {
            // Check if category already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventory_categories WHERE name = ?");
            $stmt->execute([$categoryName]);
            $count = $stmt->fetchColumn();

            if ($count > 0) {
                $message = "Category already exists";
                $messageType = "danger";
            } else {
                // Insert new category
                $stmt = $pdo->prepare("INSERT INTO inventory_categories (name) VALUES (?)");
                $stmt->execute([$categoryName]);

                $message = "Category added successfully";
                $messageType = "success";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Delete category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    $categoryName = sanitizeInput($_POST['delete_category']);

    try {
        // Check if the category exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventory_categories WHERE name = ?");
        $stmt->execute([$categoryName]);
        $count = $stmt->fetchColumn();

        if ($count > 0) {
            // Delete the category
            $stmt = $pdo->prepare("DELETE FROM inventory_categories WHERE name = ?");
            $stmt->execute([$categoryName]);

            $message = "Category deleted successfully";
            $messageType = "success";
        } else {
            $message = "Category not found";
            $messageType = "danger";
        }
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Update quantity only (click quantity to open modal and submit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantity'])) {
    $id = isset($_POST['quantity_item_id']) ? (int)$_POST['quantity_item_id'] : 0;
    $quantity = isset($_POST['quantity_value']) ? max(0, (int)$_POST['quantity_value']) : 0;

    // enforce maximum 200
    if ($quantity > 200) {
        $quantity = 200; // clamp
        $message = "Quantity capped to maximum of 200.";
        $messageType = "warning";
    }

    try {
        $stmt = $pdo->prepare("UPDATE inventory SET quantity = ? WHERE id = ?");
        $stmt->execute([$quantity, $id]);

        // Log the activity
        $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], "Updated quantity for item ID {$id} to {$quantity}"]);

        if (empty($message)) {
            $message = "Quantity updated successfully";
            $messageType = "success";
        }
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Get inventory categories
$stmt = $pdo->query("SELECT name FROM inventory_categories ORDER BY name");
$categories = $stmt->fetchAll();

// Filters
$category_filter = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Build WHERE clause and params for both count and fetch
$where = "WHERE 1=1";
$params = [];

if (!empty($category_filter)) {
    $where .= " AND category = ?";
    $params[] = $category_filter;
}

if (!empty($search)) {
    $where .= " AND (name LIKE ? OR sku LIKE ? OR location LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

// Total items for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM inventory $where");
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();

// Pagination settings
$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$totalPages = max(1, (int)ceil($totalItems / $perPage));
$offset = ($page - 1) * $perPage;

$query = "SELECT * FROM inventory $where ORDER BY (COALESCE(quantity, 0) < 10) DESC, name ASC LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($query);

// bind existing WHERE params (if any)
$bindIndex = 1;
foreach ($params as $p) {
    $stmt->bindValue($bindIndex, $p); // defaults to string where appropriate
    $bindIndex++;
}

// bind LIMIT and OFFSET as integers (important for MariaDB/MySQL)
$stmt->bindValue($bindIndex, (int)$perPage, PDO::PARAM_INT);
$bindIndex++;
$stmt->bindValue($bindIndex, (int)$offset, PDO::PARAM_INT);

$stmt->execute();
$inventory = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/inventory.css">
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
                                <i class="bi bi-box-seam" style="font-size: 2.5rem; color: #e8f4fd;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h2 class="mb-1 fw-bold" style="color: #e8f4fd;">Inventory Management</h2>
                                <p class="mb-0" style="color: #b8c5d1;">Manage your warehouse inventory items</p>
                            </div>
                            <div>
                                <!-- Add Item Button -->
                                <button type="button" class="btn" data-bs-toggle="modal" data-bs-target="#addItemModal" 
                                        style="border-radius: 10px; background: #2c3e50; border: none; color: #e8f4fd;">
                                    <i class="bi bi-plus-lg me-2"></i> Add Item
                                </button>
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
                
                <div class="card border-0 mb-4 mt-3" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                    <div class="card-header py-4 d-flex justify-content-between align-items-center" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                        <h6 class="m-0 fw-bold fs-5" style="color: #e8f4fd;">
                            <i class="bi bi-box-seam me-2"></i>Inventory Items
                        </h6>
                        <div class="d-flex gap-2">
                            <!-- Add Category Button -->
                            <button type="button" class="btn btn-sm" data-bs-toggle="modal" data-bs-target="#addCategoryModal" style="border-radius: 8px; background: #2c3e50; color: #e8f4fd; border: none;">
                                <i class="bi bi-plus-circle me-1"></i> Add Category
                            </button>

                            <!-- Category Filter Dropdown -->
                            <form action="" method="GET" class="d-flex">
                                <select name="category" class="form-select me-2" onchange="this.form.submit()" style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat['name']); ?>" <?php echo $category_filter === $cat['name'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </form>

                            <!-- Search Bar -->
                            <form action="" method="GET" class="d-flex">
                                <div class="input-group">
                                    <input type="text" name="search" class="form-control" placeholder="Search items..." value="<?php echo htmlspecialchars($search); ?>" style="border-radius: 8px 0 0 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                    <button type="submit" class="btn" style="border-radius: 0 8px 8px 0; background: #2c3e50; color: #e8f4fd; border: none;">
                                        <i class="bi bi-search"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="card-body p-2" style="background: #16213e;">
                        <div class="table-responsive" style="max-width: 100%; overflow-x: auto;">
                            <table class="table table-hover" width="100%" cellspacing="0" style="border-radius: 10px; overflow: hidden; min-width: 1200px; color: #e8f4fd;">
                                <thead style="background: #1a1a2e;">
                                    <tr>
                                        <th class="border-0 py-2 px-2 text-center" style="font-weight: 600; color: #e8f4fd; white-space: nowrap; width: 120px; border-color: #2c3e50;">
                                            <i class="bi bi-image me-1"></i>Photo
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center" style="font-weight: 600; color: #e8f4fd; white-space: nowrap; width: 150px; border-color: #2c3e50;">
                                            <i class="bi bi-tag me-1"></i>Part Name
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center" style="font-weight: 600; color: #e8f4fd; white-space: nowrap; width: 100px; border-color: #2c3e50;">
                                            <i class="bi bi-award me-1"></i>Brand
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center" style="font-weight: 600; color: #e8f4fd; white-space: nowrap; width: 100px; border-color: #2c3e50;">
                                            <i class="bi bi-grid me-1"></i>Category
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center" style="font-weight: 600; color: #e8f4fd; white-space: nowrap; width: 100px; border-color: #2c3e50;">
                                            <i class="bi bi-upc me-1"></i>SKU
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center" style="font-weight: 600; color: #e8f4fd; white-space: nowrap; width: 80px; border-color: #2c3e50;">
                                            <i class="bi bi-box me-1"></i>Qty
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center" style="font-weight: 600; color: #e8f4fd; white-space: nowrap; width: 100px; border-color: #2c3e50;">
                                            <i class="bi bi-currency-dollar me-1"></i>Price
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center" style="font-weight: 600; color: #e8f4fd; white-space: nowrap; width: 120px; border-color: #2c3e50;">
                                            <i class="bi bi-geo-alt me-1"></i>Location
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center" style="font-weight: 600; color: #e8f4fd; white-space: nowrap; width: 100px; border-color: #2c3e50;">
                                            <i class="bi bi-circle-fill me-1"></i>Status
                                        </th>
                                        <th class="border-0 py-2 px-2 text-center" style="font-weight: 600; color: #e8f4fd; white-space: nowrap; width: 120px; border-color: #2c3e50;">
                                            <i class="bi bi-gear me-1"></i>Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($inventory) > 0): ?>
                                        <?php foreach ($inventory as $item): ?>
                                            <tr class="align-middle" style="border-bottom: 1px solid #2c3e50;">
                                                <td class="py-2 px-2 text-center" style="width: 120px;">
                                                    <?php if (!empty($item['photo'])): ?>
                                                        <div style="width:80px;height:80px;overflow:hidden;border-radius:8px;border:2px solid #2c3e50;display:flex;align-items:center;justify-content:center;background: #1a1a2e; margin: 0 auto;">
                                                            <img src="<?php echo htmlspecialchars($item['photo']); ?>" alt="Photo"
                                                                 style="width:100%;height:100%;object-fit:cover;object-position:center;">
                                                        </div>
                                                    <?php else: ?>
                                                        <div style="width:80px;height:80px;border-radius:8px;border:2px dashed #2c3e50;display:flex;align-items:center;justify-content:center;background: #1a1a2e; margin: 0 auto;">
                                                            <span class="fw-medium" style="font-size: 0.7rem; color: #b8c5d1;">
                                                                <i class="bi bi-image d-block mb-1" style="font-size: 1rem;"></i>
                                                                No photo
                                                            </span>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 150px;">
                                                    <div class="fw-semibold" style="font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #e8f4fd;">
                                                        <?php echo htmlspecialchars($item['name']); ?>
                                                    </div>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 100px;">
                                                    <span class="badge" style="font-size: 0.7rem; padding: 0.3rem 0.5rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 90px; display: inline-block; background: #2c3e50; color: #e8f4fd;">
                                                        <?php echo htmlspecialchars($item['brand']); ?>
                                                    </span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 100px;">
                                                    <span class="badge" style="font-size: 0.7rem; padding: 0.3rem 0.5rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 90px; display: inline-block; background: #17a2b8; color: #ffffff;">
                                                        <?php echo htmlspecialchars($item['category']); ?>
                                                    </span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 100px;">
                                                    <code style="font-size: 0.75rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 90px; display: inline-block; background: #1a1a2e; color: #e8f4fd; border: 1px solid #2c3e50; padding: 0.25rem 0.5rem; border-radius: 4px;">
                                                        <?php echo htmlspecialchars($item['sku']); ?>
                                                    </code>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 80px;">
                                                    <!-- clickable quantity opens offcanvas to edit quantity only -->
                                                    <button type="button" class="btn btn-sm edit-quantity-btn fw-semibold"
                                                            data-id="<?php echo $item['id']; ?>"
                                                            data-quantity="<?php echo (int)$item['quantity']; ?>"
                                                            style="border-radius: 6px; min-width: 50px; font-size: 0.8rem; padding: 0.25rem 0.5rem; background: #2c3e50; color: #e8f4fd; border: none;">
                                                        <i class="bi bi-box me-1"></i><?php echo (int)$item['quantity']; ?>
                                                    </button>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 100px;">
                                                    <span class="fw-bold" style="font-size: 0.9rem; white-space: nowrap; color: #28a745;">
                                                        ₱<?php echo number_format($item['price'], 2); ?>
                                                    </span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 120px;">
                                                    <div class="d-flex align-items-center justify-content-center">
                                                        <i class="bi bi-geo-alt-fill me-1" style="font-size: 0.8rem; color: #b8c5d1;"></i>
                                                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100px; display: inline-block; font-size: 0.8rem; color: #b8c5d1;"><?php echo htmlspecialchars($item['location']); ?></span>
                                                    </div>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 100px;">
                                                    <?php 
                                                    $status = getStockStatus($item['quantity']);
                                                    $statusClass = $status === 'In Stock' ? 'success' : ($status === 'Low Stock' ? 'warning' : 'danger');
                                                    $statusIcon = $status === 'In Stock' ? 'check-circle' : ($status === 'Low Stock' ? 'exclamation-triangle' : 'x-circle');
                                                    $statusColor = $status === 'In Stock' ? '#28a745' : ($status === 'Low Stock' ? '#ffc107' : '#dc3545');
                                                    $textColor = $status === 'Low Stock' ? '#000000' : '#ffffff';
                                                    ?>
                                                    <span class="badge d-flex align-items-center justify-content-center" style="font-size: 0.7rem; padding: 0.3rem 0.5rem; border-radius: 6px; white-space: nowrap; background: <?php echo $statusColor; ?>; color: <?php echo $textColor; ?>;">
                                                        <i class="bi bi-<?php echo $statusIcon; ?> me-1"></i><?php echo $status; ?>
                                                    </span>
                                                </td>
                                                <td class="py-2 px-2 text-center" style="width: 120px;">
                                                    <div class="btn-group d-flex justify-content-center" role="group">
                                                        <button type="button" class="btn btn-sm edit-btn" 
                                                                data-id="<?php echo $item['id']; ?>"
                                                                data-name="<?php echo htmlspecialchars($item['name']); ?>"
                                                                data-brand="<?php echo htmlspecialchars($item['brand']); ?>"
                                                                data-category="<?php echo htmlspecialchars($item['category']); ?>"
                                                                data-sku="<?php echo htmlspecialchars($item['sku']); ?>"
                                                                data-quantity="<?php echo htmlspecialchars($item['quantity']); ?>"
                                                                data-price="<?php echo htmlspecialchars($item['price']); ?>"
                                                                data-location="<?php echo htmlspecialchars($item['location']); ?>"
                                                                data-photo="<?php echo htmlspecialchars($item['photo']); ?>"
                                                                style="border-radius: 6px 0 0 6px; font-size: 0.8rem; padding: 0.25rem 0.4rem; background: #17a2b8; color: #ffffff; border: none;">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm delete-btn" 
                                                                data-id="<?php echo $item['id']; ?>"
                                                                data-name="<?php echo htmlspecialchars($item['name']); ?>"
                                                                style="border-radius: 0 6px 6px 0; font-size: 0.8rem; padding: 0.25rem 0.4rem; background: #dc3545; color: #ffffff; border: none;">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="10" class="text-center py-5">
                                                <div class="d-flex flex-column align-items-center">
                                                    <i class="bi bi-inbox" style="font-size: 3rem; color: #b8c5d1;"></i>
                                                    <h5 class="mt-3" style="color: #e8f4fd;">No inventory items found</h5>
                                                    <p style="color: #b8c5d1;">Start by adding your first item to the inventory.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Border line separator -->
                        <div style="border-bottom: 2px solid #13508d; margin: 1rem 0;"></div>

                        <!-- Pagination (Previous / Next with centered page number) -->
                        <?php if ($totalPages > 1): ?>
                            <div class="d-flex justify-content-end mt-3 pagination-wrap align-items-center">
                                <?php
                                    $baseParams = [];
                                    if ($category_filter !== '') $baseParams['category'] = $category_filter;
                                    if ($search !== '') $baseParams['search'] = $search;
                                ?>
                                <nav aria-label="Inventory pagination">
                                    <ul class="pagination mb-0">
                                        <!-- Previous Button -->
                                        <?php if ($page > 1): ?>
                                            <?php $prevParams = array_merge($baseParams, ['page' => $page - 1]); ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?<?php echo http_build_query($prevParams); ?>" aria-label="Previous">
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
                                            <span class="page-link"><?php echo $page; ?></span>
                                        </li>

                                        <!-- Next Button -->
                                        <?php if ($page < $totalPages): ?>
                                            <?php $nextParams = array_merge($baseParams, ['page' => $page + 1]); ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?<?php echo http_build_query($nextParams); ?>" aria-label="Next">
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
                        <?php endif; ?>
                     </div>
                 </div>
             </div>
         </div>
     </div>
    
    <!-- Add Item Modal -->
    <div class="modal fade" id="addItemModal" tabindex="-1" aria-labelledby="addItemModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="border-radius: 15px; border: 1px solid #2c3e50; background: #16213e;">
                <div class="modal-header" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                    <h5 class="modal-title fw-bold" id="addItemModalLabel" style="color: #e8f4fd;">
                        <i class="bi bi-plus-circle me-2"></i>Add New Item
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1);"></button>
                </div>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4" style="background: #16213e;">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-tag me-1"></i>Part Name
                                    </label>
                                    <input type="text" class="form-control" id="name" name="name" maxlength="200" required 
                                           style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" placeholder="Enter part name">
                                </div>
                                <div class="mb-3">
                                    <label for="category" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-grid me-1"></i>Category
                                    </label>
                                    <select class="form-select" id="category" name="category" required 
                                            style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo htmlspecialchars($cat['name']); ?>">
                                                <?php echo htmlspecialchars($cat['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="sku" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-upc me-1"></i>SKU
                                    </label>
                                    <input type="text" class="form-control" id="sku" name="sku" required 
                                           style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" placeholder="Enter SKU">
                                </div>
                                <div class="mb-3">
                                    <label for="quantity" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-box me-1"></i>Quantity
                                    </label>
                                    <input type="number" class="form-control" id="quantity" name="quantity" min="0" max="200" value="0" required 
                                           style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                    <div class="form-text" style="color: #b8c5d1;">
                                        <i class="bi bi-info-circle me-1"></i>Maximum quantity allowed: 200
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="price" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-currency-dollar me-1"></i>Price (₱)
                                    </label>
                                    <input type="number" class="form-control" id="price" name="price" min="0" step="0.01" value="0.00" required 
                                           style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                    <div class="form-text" style="color: #b8c5d1;">
                                        <i class="bi bi-info-circle me-1"></i>Enter price in Philippine Peso
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="location" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-geo-alt me-1"></i>Item Location
                                    </label>
                                    <input type="text" class="form-control" id="location" name="location" required 
                                           style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" placeholder="Enter location">
                                </div>
                                <div class="mb-3">
                                    <label for="brand" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-award me-1"></i>Brand Name
                                    </label>
                                    <input type="text" class="form-control" id="brand" name="brand" maxlength="100" required 
                                           style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" placeholder="Enter brand name">
                                </div>
                                <div class="mb-3">
                                    <label for="photo" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-image me-1"></i>Photo
                                    </label>
                                    <input type="file" class="form-control" id="photo" name="photo" accept="image/*" 
                                           style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                    <div class="form-text" style="color: #b8c5d1;">
                                        <i class="bi bi-info-circle me-1"></i>JPG, PNG, or GIF (max 2MB)
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #f1f3f4; background: #f8f9fa;">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 8px;">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </button>
                        <button type="submit" name="add_item" class="btn btn-primary" style="border-radius: 8px; background: #1a1a2e; border: none;">
                            <i class="bi bi-plus-circle me-1"></i>Add Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Item Modal: two-column layout, quantity on the right side -->
    <div class="modal fade" id="editItemModal" tabindex="-1" aria-labelledby="editItemModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="border-radius: 15px; border: 1px solid #2c3e50; background: #16213e;">
                <form id="editItemForm" action="" method="POST" enctype="multipart/form-data">
                    <input type="hidden" id="edit_id" name="id">
                    <div class="modal-header" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                        <h5 class="modal-title fw-bold" id="editItemModalLabel" style="color: #e8f4fd;">
                            <i class="bi bi-pencil-square me-2"></i>Edit Item
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1);"></button>
                    </div>
                    <div class="modal-body p-4" style="background: #16213e;">
                        <div class="container-fluid">
                            <div class="row g-3">
                                <!-- Left column -->
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="edit_name" class="form-label fw-semibold" style="color: #e8f4fd;">
                                            <i class="bi bi-tag me-1"></i>Part Name
                                        </label>
                                        <input type="text" class="form-control" id="edit_name" name="name" required maxlength="200" 
                                               style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" placeholder="Enter part name">
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_brand" class="form-label fw-semibold" style="color: #e8f4fd;">
                                            <i class="bi bi-award me-1"></i>Brand Name
                                        </label>
                                        <input type="text" class="form-control" id="edit_brand" name="brand" maxlength="100" 
                                               style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" placeholder="Enter brand name">
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_category" class="form-label fw-semibold" style="color: #e8f4fd;">
                                            <i class="bi bi-grid me-1"></i>Category
                                        </label>
                                        <input type="text" class="form-control" id="edit_category" name="category" 
                                               style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" placeholder="Enter category">
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_sku" class="form-label fw-semibold" style="color: #e8f4fd;">
                                            <i class="bi bi-upc me-1"></i>SKU
                                        </label>
                                        <input type="text" class="form-control" id="edit_sku" name="sku" 
                                               style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" placeholder="Enter SKU">
                                    </div>
                                </div>

                                <!-- Right column (quantity separated here) -->
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="edit_quantity" class="form-label fw-semibold" style="color: #e8f4fd;">
                                            <i class="bi bi-box me-1"></i>Quantity
                                        </label>
                                        <input type="number" min="0" class="form-control" id="edit_quantity" name="quantity" max="200" required 
                                               style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                        <div class="form-text" style="color: #b8c5d1;">
                                            <i class="bi bi-info-circle me-1"></i>Maximum quantity allowed: 200
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_price" class="form-label fw-semibold" style="color: #e8f4fd;">
                                            <i class="bi bi-currency-dollar me-1"></i>Price (₱)
                                        </label>
                                        <input type="number" min="0" step="0.01" class="form-control" id="edit_price" name="price" required 
                                               style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_location" class="form-label fw-semibold" style="color: #e8f4fd;">
                                            <i class="bi bi-geo-alt me-1"></i>Item Location
                                        </label>
                                        <input type="text" class="form-control" id="edit_location" name="location" 
                                               style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" placeholder="Enter location">
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_photo" class="form-label fw-semibold" style="color: #e8f4fd;">
                                            <i class="bi bi-image me-1"></i>Photo
                                        </label>
                                        <input type="file" class="form-control" id="edit_photo" name="photo" accept="image/*" 
                                               style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                        <div id="currentPhoto" class="mt-2"></div>
                                        <div class="form-text" style="color: #b8c5d1;">
                                            <i class="bi bi-info-circle me-1"></i>JPG, PNG, or GIF (max 2MB)
                                        </div>
                                    </div>
                                </div>
                            </div> <!-- /.row -->
                        </div> <!-- /.container-fluid -->
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #2c3e50; background: #16213e;">
                        <button type="button" class="btn" data-bs-dismiss="modal" style="border-radius: 8px; background: #6c757d; color: #ffffff; border: none;">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </button>
                        <button type="submit" name="update_item" class="btn" style="border-radius: 8px; background: #28a745; color: #ffffff; border: none;">
                            <i class="bi bi-check-circle me-1"></i>Update Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Item Modal -->
    <div class="modal fade" id="deleteItemModal" tabindex="-1" aria-labelledby="deleteItemModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius: 15px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                <div class="modal-header" style="background: #1a1a2e; border-radius: 15px 15px 0 0; border: none;">
                    <h5 class="modal-title text-white fw-bold" id="deleteItemModalLabel">
                        <i class="bi bi-exclamation-triangle me-2"></i>Delete Item
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST">
                    <input type="hidden" id="delete_id" name="id">
                    <div class="modal-body p-4 text-center">
                        <div class="mb-4">
                            <i class="bi bi-exclamation-triangle text-danger" style="font-size: 4rem;"></i>
                        </div>
                        <h6 class="fw-semibold mb-3">Are you sure you want to delete this item?</h6>
                        <p class="text-muted mb-3">
                            <strong id="delete_item_name"></strong>
                        </p>
                        <div class="alert alert-danger border-0" style="background: #f8d7da; border-radius: 8px;">
                            <i class="bi bi-info-circle me-1"></i>
                            <strong>Warning:</strong> This action cannot be undone.
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #f1f3f4; background: #f8f9fa;">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 8px;">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </button>
                        <button type="submit" name="delete_item" class="btn btn-danger" style="border-radius: 8px; background: #1a1a2e; border: none;">
                            <i class="bi bi-trash me-1"></i>Delete Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius: 15px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                <div class="modal-header" style="background: #1a1a2e; border-radius: 15px 15px 0 0; border: none;">
                    <h5 class="modal-title text-white fw-bold" id="addCategoryModalLabel">
                        <i class="bi bi-grid-3x3-gap me-2"></i>Manage Categories
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body p-4">
                        <!-- Add New Category -->
                        <div class="mb-4">
                            <label for="category_name" class="form-label fw-semibold">
                                <i class="bi bi-plus-circle me-1"></i>Add New Category
                            </label>
                            <input type="text" class="form-control" id="category_name" name="category_name" maxlength="100" required 
                                   style="border-radius: 8px; border: 1px solid #e0e6ed;" placeholder="Enter category name">
                        </div>
                        <button type="submit" name="add_category" class="btn btn-primary mb-4" style="border-radius: 8px; background: #1a1a2e; border: none;">
                            <i class="bi bi-plus-circle me-1"></i>Add Category
                        </button>

                        <!-- Toggle button for Existing Categories -->
                        <div class="mb-3">
                            <button type="button"
                                    id="toggleExistingCategoriesBtn"
                                    class="btn btn-outline-secondary btn-sm"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#existingCategoriesList"
                                    aria-expanded="false"
                                    aria-controls="existingCategoriesList"
                                    style="border-radius: 8px;">
                                <i class="bi bi-list-ul me-1"></i>Show Existing Categories
                            </button>
                        </div>

                        <!-- List of Categories (collapsible) -->
                        <div class="collapse" id="existingCategoriesList">
                            <h6 class="mt-3 mb-3 fw-semibold text-dark">
                                <i class="bi bi-grid me-1"></i>Existing Categories
                            </h6>
                            <div class="list-group" style="border-radius: 8px; overflow: hidden;">
                                <?php foreach ($categories as $cat): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center" 
                                         style="border: 1px solid #e0e6ed; background: #f8f9fa;">
                                        <span class="fw-medium"><?php echo htmlspecialchars($cat['name']); ?></span>
                                        <button type="button" class="btn btn-sm btn-outline-danger delete-category-btn" 
                                                data-category-name="<?php echo htmlspecialchars($cat['name']); ?>"
                                                style="border-radius: 6px;">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Category Confirmation Modal -->
    <div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-labelledby="deleteCategoryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius: 15px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                <div class="modal-header" style="background: #1a1a2e; border-radius: 15px 15px 0 0; border: none;">
                    <h5 class="modal-title text-white fw-bold" id="deleteCategoryModalLabel">
                        <i class="bi bi-exclamation-triangle me-2"></i>Delete Category
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST">
                    <input type="hidden" id="delete_category_name" name="delete_category">
                    <div class="modal-body p-4 text-center">
                        <div class="mb-4">
                            <i class="bi bi-exclamation-triangle text-danger" style="font-size: 4rem;"></i>
                        </div>
                        <h6 class="fw-semibold mb-3">Are you sure you want to delete this category?</h6>
                        <p class="text-muted mb-3">
                            <strong id="delete_category_label"></strong>
                        </p>
                        <div class="alert alert-danger border-0" style="background: #f8d7da; border-radius: 8px;">
                            <i class="bi bi-info-circle me-1"></i>
                            <strong>Warning:</strong> This action cannot be undone.
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #f1f3f4; background: #f8f9fa;">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 8px;">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </button>
                        <button type="submit" class="btn btn-danger" style="border-radius: 8px; background: #1a1a2e; border: none;">
                            <i class="bi bi-trash me-1"></i>Delete Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Quantity Modal (centered, small) -->
<div class="modal fade" id="quantityModal" tabindex="-1" aria-labelledby="quantityModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content modal-small" style="border-radius: 15px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <div class="modal-header border-0" style="background: #1a1a2e; border-radius: 15px 15px 0 0;">
                <h5 class="modal-title text-white fw-bold" id="quantityModalLabel">
                    <i class="bi bi-box me-2"></i>Update Quantity
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="quantityForm" method="POST" action="">
                    <input type="hidden" name="quantity_item_id" id="quantity_item_id" value="">
                    <div class="mb-3">
                        <label for="quantity_value" class="form-label fw-semibold text-center d-block">
                            <i class="bi bi-box me-1"></i>Quantity
                        </label>
                        <input type="number" min="0" class="form-control text-center fw-bold" id="quantity_value" name="quantity_value" max="200" required 
                               style="border-radius: 8px; border: 1px solid #e0e6ed; font-size: 1.2rem;">
                        <div class="form-text text-muted text-center">
                            <i class="bi bi-info-circle me-1"></i>Maximum: 200
                        </div>
                    </div>
                    <div class="d-flex justify-content-center gap-3">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 8px;">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </button>
                        <button type="submit" name="update_quantity" class="btn btn-info" style="border-radius: 8px; background: #1a1a2e; border: none; color: #fff;">
                            <i class="bi bi-check-circle me-1"></i>Save
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Small modal width style (place near head or existing CSS) -->
<style>
/* small centered modal */
.modal-small {
    max-width: 360px;
    margin: 0 auto;
}
.modal-small .modal-body {
    padding-top: 0.75rem;
    padding-bottom: 0.75rem;
}
</style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/inventory.js"></script>
    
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
        
        /* Placeholder text styling */
        .form-control::placeholder {
            color: #b8c5d1 !important;
            opacity: 1;
        }
        
        .form-select option {
            background: #1a1a2e;
            color: #e8f4fd;
        }
    </style>
    
    <!-- Live Clock Script -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Live Clock Functionality
            function updateLiveClock() {
                try {
                    const now = new Date();
                    
                    // Format time (HH:MM:SS)
                    const timeString = now.toLocaleTimeString('en-US', {
                        hour12: false,
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit'
                    });
                    
                    // Format date (Day, Month DD, YYYY)
                    const dateString = now.toLocaleDateString('en-US', {
                        weekday: 'short',
                        month: 'short',
                        day: 'numeric',
                        year: 'numeric'
                    });
                    
                    // Update the clock elements
                    const timeElement = document.getElementById('liveTime');
                    const dateElement = document.getElementById('liveDate');
                    
                    if (timeElement) {
                        timeElement.textContent = timeString;
                    }
                    
                    if (dateElement) {
                        dateElement.textContent = dateString;
                    }
                } catch (error) {
                    console.error('Clock update error:', error);
                }
            }
            
            // Wait a bit for DOM to be fully ready, then update clock
            setTimeout(() => {
                updateLiveClock();
                setInterval(updateLiveClock, 1000);
            }, 100);
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const editButtons = document.querySelectorAll('.edit-btn');
            const deleteButtons = document.querySelectorAll('.delete-btn');
            const deleteCategoryButtons = document.querySelectorAll('.delete-category-btn');
            const editIdInput = document.getElementById('edit_id');
            const editNameInput = document.getElementById('edit_name');
            const editBrandInput = document.getElementById('edit_brand');
            const editCategoryInput = document.getElementById('edit_category');
            const editSkuInput = document.getElementById('edit_sku');
            const editQuantityInput = document.getElementById('edit_quantity');
            const editPriceInput = document.getElementById('edit_price');
            const editLocationInput = document.getElementById('edit_location');
            const deleteIdInput = document.getElementById('delete_id');
            const deleteItemNameSpan = document.getElementById('delete_item_name');
            const deleteCategoryNameInput = document.getElementById('delete_category_name');
            const deleteCategoryLabelSpan = document.getElementById('delete_category_label');

            // Handle edit button click
            editButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const itemId = this.getAttribute('data-id');
                    const itemName = this.getAttribute('data-name');
                    const itemBrand = this.getAttribute('data-brand');
                    const itemCategory = this.getAttribute('data-category');
                    const itemSku = this.getAttribute('data-sku');
                    const itemQuantity = this.getAttribute('data-quantity');
                    const itemPrice = this.getAttribute('data-price');
                    const itemLocation = this.getAttribute('data-location');
                    const itemPhoto = this.getAttribute('data-photo');

                    // Set the values in the edit modal
                    editIdInput.value = itemId;
                    editNameInput.value = itemName;
                    editBrandInput.value = itemBrand || '';
                    editCategoryInput.value = itemCategory;
                    editSkuInput.value = itemSku;
                    editQuantityInput.value = Math.max(0, itemQuantity); // Prevent negative numbers
                    editPriceInput.value = itemPrice || '0.00';
                    editLocationInput.value = itemLocation;

                    // Show current photo (if any)
                    const currentPhoto = document.getElementById('currentPhoto');
                    if (itemPhoto) {
                        // ensure safe URL
                        currentPhoto.innerHTML = '<div style="width:80px;height:80px;overflow:hidden;border-radius:6px;border:2px solid #dee2e6;display:flex;align-items:center;justify-content:center;background-color:#f8f9fa;"><img src="'+itemPhoto+'" alt="Current Photo" style="width:100%;height:100%;object-fit:cover;object-position:center;"></div>';
                    } else {
                        currentPhoto.innerHTML = '<div style="width:80px;height:80px;border-radius:6px;border:2px dashed #dee2e6;display:flex;align-items:center;justify-content:center;background-color:#f8f9fa;"><span class="text-muted">No photo</span></div>';
                    }

                    // Show the edit modal
                    const editItemModal = new bootstrap.Modal(document.getElementById('editItemModal'));
                    editItemModal.show();
                });
            });

            // Handle delete button click
            deleteButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const itemId = this.getAttribute('data-id');
                    const itemName = this.getAttribute('data-name');

                    // Set the values in the delete modal
                    deleteIdInput.value = itemId;
                    deleteItemNameSpan.textContent = itemName;

                    // Show the delete modal
                    const deleteItemModal = new bootstrap.Modal(document.getElementById('deleteItemModal'));
                    deleteItemModal.show();
                });
            });

            // Handle delete category button click
            deleteCategoryButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const categoryName = this.getAttribute('data-category-name');

                    // Set the values in the delete category modal
                    deleteCategoryNameInput.value = categoryName;
                    deleteCategoryLabelSpan.textContent = categoryName;

                    // Show the delete category modal
                    const deleteCategoryModal = new bootstrap.Modal(document.getElementById('deleteCategoryModal'));
                    deleteCategoryModal.show();
                });
            });

            // Prevent negative numbers in the quantity field
            editQuantityInput.addEventListener('input', function () {
                if (this.value < 0) {
                    this.value = 0;
                }
            });
        });
    </script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const deleteCategoryButtons = document.querySelectorAll('.delete-category-btn');
        const deleteCategoryModal = new bootstrap.Modal(document.getElementById('deleteCategoryModal'));
        const deleteCategoryNameInput = document.getElementById('delete_category_name');
        const deleteCategoryLabel = document.getElementById('delete_category_label');

        deleteCategoryButtons.forEach(button => {
            button.addEventListener('click', function () {
                const categoryName = this.getAttribute('data-category-name');

                // Set the category name in the modal
                deleteCategoryNameInput.value = categoryName;
                deleteCategoryLabel.textContent = categoryName;

                // Show the confirmation modal
                deleteCategoryModal.show();
            });
        });
    });
</script>
<script>
// place after Bootstrap JS is loaded (this file has bootstrap.bundle included)
document.addEventListener('DOMContentLoaded', function () {
    // open offcanvas and populate when quantity button clicked
    document.querySelectorAll('.edit-quantity-btn').forEach(function(btn) {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const qty = this.getAttribute('data-quantity');

            document.getElementById('quantity_item_id').value = id;
            document.getElementById('quantity_value').value = qty !== null ? qty : 0;

            const quantityModal = new bootstrap.Modal(document.getElementById('quantityModal'));
            quantityModal.show();
        });
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // clamp quantity inputs client-side and show brief alert
    function clampAndWarn(input) {
        input.addEventListener('input', function () {
            const max = 200;
            if (this.value !== '' && Number(this.value) > max) {
                this.value = max;
                // show small temporary alert when clamped
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-warning py-1 px-2 mt-2';
                alertDiv.style.fontSize = '0.85rem';
                alertDiv.textContent = 'Quantity cannot exceed 200. Value set to 200.';
                this.parentElement.appendChild(alertDiv);
                setTimeout(() => alertDiv.remove(), 2500);
            }
        });
    }

    const qtyInputs = [document.getElementById('quantity'), document.getElementById('edit_quantity'), document.getElementById('quantity_value')];
    qtyInputs.forEach(i => { if (i) clampAndWarn(i); });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Toggle button text for existing categories collapse
    var existingCollapseEl = document.getElementById('existingCategoriesList');
    var toggleBtn = document.getElementById('toggleExistingCategoriesBtn');
    if (existingCollapseEl && toggleBtn) {
        existingCollapseEl.addEventListener('shown.bs.collapse', function () {
            toggleBtn.textContent = 'Hide Existing Categories';
        });
        existingCollapseEl.addEventListener('hidden.bs.collapse', function () {
            toggleBtn.textContent = 'Show Existing Categories';
        });
    }
});
</script>
</body>
</html>