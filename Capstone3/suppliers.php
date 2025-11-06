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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_request'])) {
    $supplier_id = $_POST['supplier_id'];
    $item_id = $_POST['item_id'];
    $sku = $_POST['sku'];
    $quantity = $_POST['quantity'];
    $message = $_POST['message'];

    try {
        // Insert the request into the database
        $stmt = $pdo->prepare("INSERT INTO requests (supplier_id, item_id, sku, quantity, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$supplier_id, $item_id, $sku, $quantity, $message]);

        $message = "Request sent successfully.";
        $messageType = "success";
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Get suppliers
$stmt = $pdo->query("SELECT s.*, u.username, u.email FROM suppliers s 
                     JOIN users u ON s.user_id = u.id 
                     ORDER BY s.company_name");
$suppliers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suppliers - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/suppliers.css">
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
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <div style="width: 60px; height: 60px; border-radius: 12px; background: #2c3e50; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-building" style="font-size: 1.5rem; color: #e8f4fd;"></i>
                                </div>
                            </div>
                            <div>
                                <h2 class="mb-1 fw-bold" style="color: #e8f4fd;">Suppliers</h2>
                                <p class="mb-0" style="color: #b8c5d1;">Manage your supplier relationships and request items</p>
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
                
                <div class="row mt-4">
                    <?php if (count($suppliers) > 0): ?>
                        <?php foreach ($suppliers as $supplier): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card supplier-card h-100 border-0" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50; transition: transform 0.3s ease;">
                                    <div class="card-body p-4" style="background: #16213e;">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="supplier-avatar me-3">
                                                <div style="width: 50px; height: 50px; border-radius: 10px; background: #2c3e50; display: flex; align-items: center; justify-content: center;">
                                                    <i class="bi bi-building" style="font-size: 1.5rem; color: #e8f4fd;"></i>
                                                </div>
                                            </div>
                                            <div>
                                                <h5 class="card-title fw-bold mb-1" style="color: #e8f4fd;"><?php echo htmlspecialchars($supplier['company_name']); ?></h5>
                                                <span class="badge" style="background: #17a2b8; color: #ffffff;">Supplier</span>
                                            </div>
                                        </div>
                                        
                                        <div class="supplier-info">
                                            <div class="mb-3">
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="bi bi-person me-2" style="color: #b8c5d1;"></i>
                                                    <span class="fw-medium" style="color: #e8f4fd;"><?php echo htmlspecialchars($supplier['contact_name']); ?></span>
                                                </div>
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="bi bi-envelope me-2" style="color: #b8c5d1;"></i>
                                                    <span style="color: #b8c5d1;"><?php echo htmlspecialchars($supplier['email']); ?></span>
                                                </div>
                                                <div class="d-flex align-items-center mb-3">
                                                    <i class="bi bi-telephone me-2" style="color: #b8c5d1;"></i>
                                                    <span style="color: #b8c5d1;"><?php echo htmlspecialchars($supplier['phone']); ?></span>
                                                </div>
                                            </div>
                                            
                                            <?php
                                            // Get last order from this supplier
                                            $stmt = $pdo->prepare("SELECT d.*, i.name FROM deliveries d 
                                                                 JOIN inventory i ON d.item_id = i.id 
                                                                 WHERE d.supplier_id = ? 
                                                                 ORDER BY d.created_at DESC LIMIT 1");
                                            $stmt->execute([$supplier['id']]);
                                            $lastOrder = $stmt->fetch();
                                            
                                            if ($lastOrder): ?>
                                                <div class="alert border-0 mb-3" style="background: #1a1a2e; border-radius: 8px; border: 1px solid #2c3e50;">
                                                    <div class="d-flex align-items-center">
                                                        <i class="bi bi-box me-2" style="color: #17a2b8;"></i>
                                                        <div>
                                                            <small class="fw-semibold" style="color: #17a2b8;">Last Order</small>
                                                            <div style="color: #e8f4fd;"><?php echo htmlspecialchars($lastOrder['quantity']); ?> <?php echo htmlspecialchars($lastOrder['name']); ?></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="alert border-0 mb-3" style="background: #1a1a2e; border-radius: 8px; border: 1px solid #2c3e50;">
                                                    <div class="d-flex align-items-center">
                                                        <i class="bi bi-box me-2" style="color: #b8c5d1;"></i>
                                                        <div>
                                                            <small class="fw-semibold" style="color: #b8c5d1;">No previous orders</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="mt-3">
                                            <button type="button" class="btn request-items-btn w-100" 
                                                    data-supplier-id="<?php echo $supplier['id']; ?>"
                                                    data-supplier-name="<?php echo htmlspecialchars($supplier['company_name']); ?>"
                                                    style="border-radius: 8px; background: #2c3e50; color: #e8f4fd; border: none;">
                                                <i class="bi bi-cart-plus me-2"></i>Request Items
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <div class="mb-3">
                                    <i class="bi bi-building" style="font-size: 3rem; color: #b8c5d1;"></i>
                                </div>
                                <h4 style="color: #e8f4fd;">No Suppliers Found</h4>
                                <p style="color: #b8c5d1;">Suppliers will appear here when they register.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Request Items Modal -->
    <div class="modal fade" id="requestItemsModal" tabindex="-1" aria-labelledby="requestItemsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="border-radius: 15px; border: 1px solid #2c3e50; background: #16213e;">
                <div class="modal-header" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                    <h5 class="modal-title fw-bold" id="requestItemsModalLabel" style="color: #e8f4fd;">
                        <i class="bi bi-cart-plus me-2"></i>Request Items
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1);"></button>
                </div>
                <form action="supply_chain.php" method="POST">
                    <input type="hidden" id="supplier_id" name="supplier_id">
                    <div class="modal-body p-4" style="background: #16213e;">
                        <div class="row g-3">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="supplier_name" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-building me-1"></i>Supplier
                                    </label>
                                    <input type="text" class="form-control" id="supplier_name" name="supplier_name" readonly 
                                           style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="item_id" class="form-label fw-semibold" style="color: #e8f4fd;">
                                            <i class="bi bi-box me-1"></i>Search Items
                                        </label>
                                        <input type="text" class="form-control" id="item_search" name="item_search" autocomplete="off" required 
                                               style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" placeholder="Search items by name, SKU, or brand">
                                        <div id="item_search_dropdown" class="list-group position-absolute w-100" style="z-index: 1000; max-height: 200px; overflow-y: auto; display: none;"></div>
                                        <input type="hidden" id="item_id" name="item_id">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="brand" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-award me-1"></i>Brand
                                    </label>
                                    <select class="form-select" id="brand" name="brand" required 
                                            style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                        <option value="">Select a brand</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="sku" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-upc me-1"></i>SKU
                                    </label>
                                    <input type="text" class="form-control" id="sku" name="sku" readonly 
                                           style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="quantity" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-hash me-1"></i>Quantity
                                    </label>
                                    <input type="number" class="form-control" id="quantity" name="quantity" min="1" required 
                                           style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold" style="color: #b8c5d1;">
                                        <i class="bi bi-info-circle me-1"></i>Request Details
                                    </label>
                                    <div class="alert border-0" style="background: #1a1a2e; border-radius: 8px; border: 1px solid #2c3e50;">
                                        <small style="color: #17a2b8;">
                                            <i class="bi bi-lightbulb me-1"></i>
                                            Select an item and quantity to auto-generate your request message.
                                        </small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="message" class="form-label fw-semibold" style="color: #e8f4fd;">
                                        <i class="bi bi-chat-text me-1"></i>Message
                                    </label>
                                    <textarea class="form-control" id="message" name="message" rows="4" maxlength="200" required 
                                              style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;"></textarea>
                                    <div class="form-text" style="color: #b8c5d1;">
                                        <i class="bi bi-info-circle me-1"></i>Specify any additional details if needed.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #2c3e50; background: #16213e;">
                        <button type="button" class="btn" data-bs-dismiss="modal" style="border-radius: 8px; background: #6c757d; color: #ffffff; border: none;">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </button>
                        <button type="submit" name="send_request" class="btn" style="border-radius: 8px; background: #2c3e50; color: #e8f4fd; border: none;">
                            <i class="bi bi-send me-1"></i>Send Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/suppliers.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const requestButtons = document.querySelectorAll('.request-items-btn');
                const supplierIdInput = document.getElementById('supplier_id');
                const supplierNameInput = document.getElementById('supplier_name');
                const itemSearchInput = document.getElementById('item_search');
                const itemSearchDropdown = document.getElementById('item_search_dropdown');
                const itemIdInput = document.getElementById('item_id');
                const skuInput = document.getElementById('sku');
                const quantityInput = document.getElementById('quantity');
                const messageInput = document.getElementById('message');
                const brandSelect = document.getElementById('brand');

                // Items array for search
                let items = [];
                <?php
                // Fetch items from inventory for JS
                $stmt = $pdo->query("SELECT id, name, sku, brand FROM inventory ORDER BY name");
                $items = $stmt->fetchAll();
                ?>
                items = <?php echo json_encode($items); ?>;

                // Search and show dropdown
                itemSearchInput.addEventListener('input', function() {
                    const query = this.value.toLowerCase();
                    itemSearchDropdown.innerHTML = '';
                    if (query.length === 0) {
                        itemSearchDropdown.style.display = 'none';
                        return;
                    }
                    const matches = items.filter(item =>
                        item.name.toLowerCase().includes(query) ||
                        item.sku.toLowerCase().includes(query) ||
                        item.brand.toLowerCase().includes(query)
                    );
                    if (matches.length === 0) {
                        itemSearchDropdown.style.display = 'none';
                        return;
                    }
                    matches.forEach(item => {
                        const div = document.createElement('div');
                        div.className = 'list-group-item list-group-item-action';
                        div.textContent = `${item.name} (${item.sku}, ${item.brand})`;
                        div.style.cursor = 'pointer';
                        div.onclick = function() {
                            itemSearchInput.value = item.name;
                            itemIdInput.value = item.id;
                            skuInput.value = item.sku;
                            brandSelect.innerHTML = `<option value="${item.brand}" selected>${item.brand}</option>`;
                            itemSearchDropdown.style.display = 'none';
                            itemSearchInput.blur();
                            updateMessage();
                        };
                        itemSearchDropdown.appendChild(div);
                    });
                    itemSearchDropdown.style.display = 'block';
                });
                // Hide dropdown on outside click
                document.addEventListener('click', function(e) {
                    if (!itemSearchInput.contains(e.target) && !itemSearchDropdown.contains(e.target)) {
                        itemSearchDropdown.style.display = 'none';
                    }
                });

                requestButtons.forEach(button => {
                    button.addEventListener('click', function () {
                        const supplierId = this.getAttribute('data-supplier-id');
                        const supplierName = this.getAttribute('data-supplier-name');

                        // Set the supplier ID and name in the modal
                        supplierIdInput.value = supplierId;
                        supplierNameInput.value = supplierName;

                        // Clear previous selections
                        itemSearchInput.value = '';
                        itemIdInput.value = '';
                        skuInput.value = '';
                        quantityInput.value = '';
                        brandSelect.innerHTML = '<option value="">Select a brand</option>';
                        messageInput.value = `Hello ${supplierName},\n\nI would like to request the following items:\n\nPlease let me know if you can fulfill this request.\n\nThank you.`;

                        // Show the modal
                        const requestItemsModal = new bootstrap.Modal(document.getElementById('requestItemsModal'));
                        requestItemsModal.show();
                    });
                });

                // Update the message dynamically when the form fields change
                function updateMessage() {
                    const supplierName = supplierNameInput.value;
                    const itemName = itemSearchInput.value;
                    const sku = skuInput.value;
                    const quantity = quantityInput.value;
                    const brand = brandSelect.value;
                    messageInput.value = `Hello ${supplierName},\n\nI would like to request the following items:\n\nItem: ${itemName}\nBrand: ${brand}\nSKU: ${sku}\nQuantity: ${quantity}\n\nPlease let me know if you can fulfill this request.\n\nThank you.`;
                }

                itemSearchInput.addEventListener('input', updateMessage);
                quantityInput.addEventListener('input', updateMessage);
                brandSelect.addEventListener('change', updateMessage);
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
            /* Placeholder text styling */
            .form-control::placeholder {
                color: #b8c5d1 !important;
                opacity: 1;
            }
            .form-select option {
                background: #1a1a2e;
                color: #e8f4fd;
            }
            /* Dropdown styling */
            .list-group-item {
                background: #1a1a2e;
                color: #e8f4fd;
                border: 1px solid #2c3e50;
            }
            .list-group-item:hover {
                background: #16213e;
                color: #e8f4fd;
            }
        </style>
</body>
</html>
