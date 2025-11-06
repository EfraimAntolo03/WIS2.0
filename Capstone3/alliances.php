<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireLogin();

// Process quantity reduction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reduce_quantity'])) {
    $item_id = (int)$_POST['item_id'];
    $reduce_amount = (int)$_POST['reduce_amount'];
    
    try {
        // Get current quantity
        $stmt = $pdo->prepare("SELECT quantity, name FROM inventory WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch();
        
        if ($item) {
            $new_quantity = max(0, $item['quantity'] - $reduce_amount);
            
            // Update quantity
            $stmt = $pdo->prepare("UPDATE inventory SET quantity = ? WHERE id = ?");
            $stmt->execute([$new_quantity, $item_id]);
            
            // Log the activity
            $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], "Reduced quantity for {$item['name']} by {$reduce_amount} (new quantity: {$new_quantity})"]);
            
            // Redirect to prevent form resubmission
            header("Location: alliances.php?success=quantity_reduced");
            exit();
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Process mark as sold
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_sold'])) {
    $item_id = (int)$_POST['item_id'];
    
    try {
        // Get item details
        $stmt = $pdo->prepare("SELECT name FROM inventory WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch();
        
        if ($item) {
            // Set quantity to 0 (mark as sold)
            $stmt = $pdo->prepare("UPDATE inventory SET quantity = 0 WHERE id = ?");
            $stmt->execute([$item_id]);
            
            // Log the activity
            $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], "Marked item as sold: {$item['name']}"]);
            
            // Redirect to prevent form resubmission
            header("Location: alliances.php?success=item_sold");
            exit();
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';

// Pagination settings
$perPage = 12;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// Build WHERE clause for filtering
$where = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (name LIKE ? OR sku LIKE ? OR brand LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($category_filter)) {
    $where .= " AND category = ?";
    $params[] = $category_filter;
}

// Get total count of items with filters
$countQuery = "SELECT COUNT(*) FROM inventory $where";
$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalItems / $perPage));

// Get items with pagination and filters
$query = "SELECT id, name, brand, category, sku, quantity, price, location, photo, 
                 CASE WHEN quantity = 0 THEN 1 ELSE 0 END as is_sold
          FROM inventory 
          $where
          ORDER BY name ASC
          LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($query);

// Bind filter parameters
$bindIndex = 1;
foreach ($params as $param) {
    $stmt->bindValue($bindIndex, $param);
    $bindIndex++;
}

// Bind pagination parameters
$stmt->bindValue($bindIndex, $perPage, PDO::PARAM_INT);
$bindIndex++;
$stmt->bindValue($bindIndex, $offset, PDO::PARAM_INT);

$stmt->execute();
$items = $stmt->fetchAll();

// Get categories for dropdown from inventory_categories so newly added categories appear here
$stmt = $pdo->query("SELECT name FROM inventory_categories ORDER BY name ASC");
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Items - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/alliances.css">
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
                                <i class="bi bi-boxes" style="font-size: 2.5rem; color: #e8f4fd;"></i>
                            </div>
                            <div>
                                <h2 class="mb-1 fw-bold" style="color: #e8f4fd;">Items</h2>
                                <p class="mb-0" style="color: #b8c5d1;">View and search items by category</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                        <?php if ($_GET['success'] === 'quantity_reduced'): ?>
                            Quantity reduced successfully!
                        <?php elseif ($_GET['success'] === 'item_sold'): ?>
                            Item marked as sold successfully!
                        <?php endif; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Search and Filter Section -->
                <div class="card border-0 mb-4" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                    <div class="card-header py-3" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                        <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                            <i class="bi bi-funnel me-2"></i>Search & Filter Items
                        </h6>
                    </div>
                    <div class="card-body py-4" style="background: #16213e;">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="searchInput" class="form-label fw-semibold" style="color: #e8f4fd;">
                                    <i class="bi bi-search me-1"></i>Search Items
                                </label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="searchInput" placeholder="Search by name, SKU, or brand..." value="<?php echo htmlspecialchars($search); ?>" 
                                           style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                    <button class="btn" type="button" id="searchBtn" 
                                            style="border-radius: 0 8px 8px 0; border: none; background: #2c3e50; color: #e8f4fd;">
                                        <i class="bi bi-search me-1"></i>Search
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="categoryFilter" class="form-label fw-semibold" style="color: #e8f4fd;">
                                    <i class="bi bi-tags me-1"></i>Category
                                </label>
                                <select class="form-select" id="categoryFilter" 
                                        style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo htmlspecialchars($category['name']); ?>" <?php echo $category_filter === $category['name'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <!-- Actions column removed: Clear Filters button intentionally removed to simplify UI -->
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-3">
                    <!-- Items List -->
                    <div class="col-12">
                        <div class="card border-0" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                            <div class="card-header py-3" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="card-title mb-0 fw-bold" style="color: #e8f4fd;">
                                        <i class="bi bi-boxes me-2"></i>Items
                                    </h5>
                                    <span class="badge fw-semibold" style="background: #2c3e50; color: #e8f4fd;">Showing <?php echo count($items); ?> of <?php echo $totalItems; ?> items</span>
                                </div>
                            </div>
                            <div class="card-body p-4" style="background: #16213e;">
                                <div class="row" id="itemsContainer">
                                    <?php if (count($items) > 0): ?>
                                        <?php foreach ($items as $item): ?>
                                            <div class="col-md-4 col-lg-3 mb-4">
                                                <div class="card h-100 item-card <?php echo $item['quantity'] == 0 ? 'sold-item' : ''; ?>" data-item-id="<?php echo $item['id']; ?>" 
                                                     style="border-radius: 12px; border: 1px solid #2c3e50; background: #1a1a2e; transition: transform 0.2s ease;">
                                                    <div class="card-img-top-container" style="height: 200px; overflow: hidden; background: #f8f9fa; position: relative; border-radius: 12px 12px 0 0;">
                                                        <?php if ($item['photo']): ?>
                                                            <img src="<?php echo htmlspecialchars($item['photo']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                                        <?php else: ?>
                                                            <div class="d-flex align-items-center justify-content-center h-100">
                                                                <i class="bi bi-image" style="font-size: 3rem; color: #dee2e6;"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($item['quantity'] == 0): ?>
                                                            <div class="sold-overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: #ff0000; display: flex; align-items: center; justify-content: center;">
                                                                <span class="sold-badge fw-bold" style="font-size: 1.2rem; letter-spacing: 2px; color: #000000;">SOLD</span>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="card-body d-flex flex-column p-3" style="background: #1a1a2e;">
                                                        <h6 class="card-title fw-bold mb-2" style="font-size: 1rem; color: #e8f4fd;">
                                                            <?php echo htmlspecialchars($item['name']); ?> 
                                                            <?php echo $item['quantity'] == 0 ? '<i class="bi bi-x-circle text-danger ms-1"></i>' : ''; ?>
                                                        </h6>
                                                        <p class="card-text small mb-2" style="color: #b8c5d1;">
                                                            <i class="bi bi-tag me-1"></i><?php echo htmlspecialchars($item['category']); ?> 
                                                            <span style="color: #b8c5d1;">•</span> 
                                                            <i class="bi bi-hash me-1"></i><?php echo htmlspecialchars($item['sku']); ?>
                                                        </p>
                                                        <div class="mb-3">
                                                            <div class="d-flex align-items-center mb-1">
                                                                <i class="bi bi-award me-2" style="font-size: 0.9rem; color: #e8f4fd;"></i>
                                                                <span class="small fw-semibold" style="color: #b8c5d1;"><?php echo htmlspecialchars($item['brand'] ?: 'N/A'); ?></span>
                                                            </div>
                                                            <div class="d-flex align-items-center">
                                                                <i class="bi bi-geo-alt me-2" style="font-size: 0.9rem; color: #e8f4fd;"></i>
                                                                <span class="small fw-semibold" style="color: #b8c5d1;"><?php echo htmlspecialchars($item['location']); ?></span>
                                                            </div>
                                                        </div>
                                                        <div class="mt-auto">
                                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                                <span class="badge <?php echo $item['quantity'] > 10 ? 'bg-success' : ($item['quantity'] > 0 ? 'bg-warning' : 'bg-danger'); ?> fw-semibold" style="font-size: 0.8rem; <?php echo $item['quantity'] == 0 ? 'background-color: #ff0000 !important; color: #000000 !important;' : ''; ?>">
                                                                    <i class="bi bi-box me-1"></i>Qty: <?php echo $item['quantity']; ?>
                                                                </span>
                                                                <span class="badge fw-semibold" style="font-size: 0.8rem; background: #2c3e50; color: #e8f4fd;">
                                                                    <i class="bi bi-currency-dollar me-1"></i>₱<?php echo number_format($item['price'], 2); ?>
                                                                </span>
                                                            </div>
                                                            <button class="btn btn-sm w-100" onclick="showItemDetails(<?php echo $item['id']; ?>)" 
                                                                    style="border-radius: 8px; border: none; background: #2c3e50; color: #e8f4fd;">
                                                                <i class="bi bi-eye me-1"></i>View Details
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="col-12 text-center py-5">
                                            <i class="bi bi-search" style="font-size: 4rem; opacity: 0.3; color: #b8c5d1;"></i>
                                            <h5 class="mt-3 mb-2" style="color: #e8f4fd;">No items found</h5>
                                            <p class="mb-0" style="color: #b8c5d1;">Try adjusting your search criteria or filters</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Pagination -->
                                <?php if ($totalPages > 1): ?>
                                    <div class="d-flex justify-content-end mt-4">
                                        <nav aria-label="Items pagination">
                                            <ul class="pagination">
                                                <?php
                                                // Build base parameters for pagination links
                                                $baseParams = [];
                                                if (!empty($search)) $baseParams['search'] = $search;
                                                if (!empty($category_filter)) $baseParams['category'] = $category_filter;
                                                ?>
                                                
                                                <?php if ($page > 1): ?>
                                                    <?php $prevParams = array_merge($baseParams, ['page' => $page - 1]); ?>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?<?php echo http_build_query($prevParams); ?>" aria-label="Previous">
                                                            <span aria-hidden="true">&laquo; Previous</span>
                                                        </a>
                                                    </li>
                                                <?php else: ?>
                                                    <li class="page-item disabled">
                                                        <span class="page-link">&laquo; Previous</span>
                                                    </li>
                                                <?php endif; ?>
                                                
                                                <li class="page-item active">
                                                    <span class="page-link"><?php echo $page; ?></span>
                                                </li>
                                                
                                                <?php if ($page < $totalPages): ?>
                                                    <?php $nextParams = array_merge($baseParams, ['page' => $page + 1]); ?>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?<?php echo http_build_query($nextParams); ?>" aria-label="Next">
                                                            <span aria-hidden="true">Next &raquo;</span>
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
                
                <!-- Item Details Modal -->
                <div class="modal fade" id="itemDetailsModal" tabindex="-1" aria-labelledby="itemDetailsModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content" style="border-radius: 15px; border: 1px solid #2c3e50; background: #16213e;">
                            <div class="modal-header" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                                <h5 class="modal-title fw-bold" id="itemDetailsModalLabel" style="color: #e8f4fd;">
                                    <i class="bi bi-info-circle me-2"></i>Item Details
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1);"></button>
                            </div>
                            <div class="modal-body p-4" id="itemDetailsContent" style="background: #16213e; color: #e8f4fd;">
                                <!-- Item details will be loaded here -->
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quantity Reduction Modal -->
                <div class="modal fade" id="reduceQuantityModal" tabindex="-1" aria-labelledby="reduceQuantityModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content" style="border-radius: 15px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                            <div class="modal-header" style="background: #1a1a2e; border-radius: 15px 15px 0 0; border: none;">
                                <h5 class="modal-title text-white fw-bold" id="reduceQuantityModalLabel">
                                    <i class="bi bi-dash-circle me-2"></i>Reduce Quantity
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form method="POST" action="">
                                <div class="modal-body py-4">
                                    <input type="hidden" id="reduce_item_id" name="item_id">
                                    <div class="text-center mb-4">
                                        <i class="bi bi-exclamation-triangle text-warning" style="font-size: 3rem;"></i>
                                    </div>
                                    <div class="mb-4">
                                        <label for="reduce_amount" class="form-label fw-semibold">
                                            <i class="bi bi-hash me-1"></i>Amount to reduce:
                                        </label>
                                        <input type="number" class="form-control" id="reduce_amount" name="reduce_amount" min="1" required 
                                               style="border-radius: 8px; border: 1px solid #e0e6ed; padding: 0.75rem;">
                                        <div class="form-text mt-2">
                                            <i class="bi bi-info-circle me-1"></i>Current quantity: <span id="current_quantity_display" class="fw-semibold text-primary"></span>
                                        </div>
                                    </div>
                                    <div class="alert alert-info border-0" style="border-radius: 10px;" id="total_price_display">
                                        <!-- Total price will be calculated and displayed here -->
                                    </div>
                                </div>
                                <div class="modal-footer border-0 py-3">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" 
                                            style="border-radius: 8px; border: none; padding: 0.5rem 1.5rem;">
                                        <i class="bi bi-x-circle me-1"></i>Cancel
                                    </button>
                                    <button type="submit" name="reduce_quantity" class="btn btn-warning" 
                                            style="border-radius: 8px; border: none; padding: 0.5rem 1.5rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                        <i class="bi bi-dash-circle me-1"></i>Reduce Quantity
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Mark as Sold Modal -->
                <div class="modal fade" id="markSoldModal" tabindex="-1" aria-labelledby="markSoldModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content" style="border-radius: 15px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                            <div class="modal-header" style="background: #1a1a2e; border-radius: 15px 15px 0 0; border: none;">
                                <h5 class="modal-title text-white fw-bold" id="markSoldModalLabel">
                                    <i class="bi bi-check-circle me-2"></i>Mark as Sold
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form method="POST" action="">
                                <div class="modal-body py-4">
                                    <input type="hidden" id="sold_item_id" name="item_id">
                                    <div class="text-center mb-4">
                                        <i class="bi bi-check-circle text-success" style="font-size: 4rem;"></i>
                                    </div>
                                    <div class="alert alert-success border-0" style="border-radius: 10px;">
                                        <h6 class="alert-heading fw-bold mb-2">
                                            <i class="bi bi-info-circle me-1"></i>Confirm Sale
                                        </h6>
                                        <p class="mb-2">Are you sure you want to mark this item as sold?</p>
                                        <p class="mb-0 text-muted small">This will set the quantity to 0 and mark the item as sold.</p>
                                    </div>
                                </div>
                                <div class="modal-footer border-0 py-3">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" 
                                            style="border-radius: 8px; border: none; padding: 0.5rem 1.5rem;">
                                        <i class="bi bi-x-circle me-1"></i>Cancel
                                    </button>
                                    <button type="submit" name="mark_sold" class="btn btn-success" 
                                            style="border-radius: 8px; border: none; padding: 0.5rem 1.5rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                        <i class="bi bi-check-circle me-1"></i>Mark as Sold
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden data for JavaScript -->
    <div id="itemsData" style="display: none;">
        <?php echo json_encode($items); ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/alliances.js?v=<?php echo time(); ?>"></script>
    
    <style>
        #searchInput::placeholder {
            color: #ffffff !important;
            opacity: 1;
        }
    </style>
</body>
</html>
