<?php
// Get unread notifications count for messages
$messagesCount = 0;
// Get incomplete deliveries count
$incompleteDeliveriesCount = 0;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $messagesCount = $stmt->fetchColumn();

    // Count deliveries for this supplier that are not received
    $supplierStmt = $pdo->prepare("SELECT id, logo, portal_text FROM suppliers WHERE user_id = ?");
    $supplierStmt->execute([$_SESSION['user_id']]);
    $supplierData = $supplierStmt->fetch();
    $supplierId = $supplierData['id'];
    $logo = $supplierData['logo'] ?? 'image/img.jpg';
    $portalText = $supplierData['portal_text'] ?? 'Supplier Portal';
    if ($supplierId) {
        $deliveryStmt = $pdo->prepare("SELECT COUNT(*) FROM deliveries WHERE supplier_id = ? AND status != 'received'");
        $deliveryStmt->execute([$supplierId]);
        $incompleteDeliveriesCount = $deliveryStmt->fetchColumn();
    }
}
?>

<div class="sidebar" style="background: #23253a; box-shadow: 2px 0 10px rgba(0,0,0,0.1); overflow-x: hidden; overflow-y: auto; width: 100%; max-width: 250px;">
    <div class="sidebar-header" style="padding: 15px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1);">
        <img src="<?php echo htmlspecialchars($logo); ?>" alt="Warehouse System Logo" class="sidebar-logo" style="width:130px;height:130px;object-fit:cover; border-radius: 50%; border: 3px solid rgba(255,255,255,0.2); margin-bottom: 15px; transition: all 0.3s ease;">
        <h2 style="color: white; font-size: 0.9rem; font-weight: 600; margin: 0; line-height: 1.2;"><?php echo htmlspecialchars($portalText); ?></h2>
    </div>
    <div class="sidebar-menu" style="padding: 15px 0; overflow-x: hidden;">
          <a href="supplier_dashboard.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'supplier_dashboard.php' ? 'active' : ''; ?>" 
              style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-speedometer2 me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #ffffff; text-shadow: 0 0 12px rgba(255,255,255,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; font-weight: bold;">Dashboard</span>
        </a>
          <a href="supplier_messages.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'supplier_messages.php' ? 'active' : ''; ?>" id="messages-link" 
              style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; position: relative; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-chat-dots me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #ffd700; text-shadow: 0 0 12px rgba(255,215,0,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; flex: 1; font-weight: bold;">Messages</span>
            <?php if ($messagesCount > 0): ?>
                <span class="notification-count" id="messages-count" 
                      style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); color: white; border-radius: 50%; padding: 2px 6px; font-size: 0.6rem; margin-left: auto; animation: pulse 2s infinite; flex-shrink: 0;"><?php echo $messagesCount; ?></span>
            <?php endif; ?>
        </a>
                    <a href="supplier_deliveries.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'supplier_deliveries.php' ? 'active' : ''; ?>" 
                            style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden; position: relative;">
                        <i class="bi bi-truck me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #ff6b6b; text-shadow: 0 0 12px rgba(255,107,107,0.8); font-weight: bold;"></i> 
                        <span style="overflow: hidden; text-overflow: ellipsis; font-weight: bold;">Deliveries</span>
                        <?php if ($incompleteDeliveriesCount > 0): ?>
                                <span class="notification-count" id="deliveries-count" 
                                            style="background: #dc3545; color: white; border-radius: 50%; padding: 2px 6px; font-size: 0.6rem; margin-left: 6px; animation: pulse 2s infinite; flex-shrink: 0; position: absolute; right: 18px; top: 14px;">
                                        <?php echo $incompleteDeliveriesCount; ?>
                                </span>
                        <?php endif; ?>
                </a>
          <a href="supplier_inventory.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'supplier_inventory.php' ? 'active' : ''; ?>" 
              style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-box-seam me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #00ff88; text-shadow: 0 0 12px rgba(0,255,136,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; font-weight: bold;">Inventory</span>
        </a>
          <a href="supplier_settings.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'supplier_settings.php' ? 'active' : ''; ?>" 
              style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-gear me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #ffa500; text-shadow: 0 0 12px rgba(255,165,0,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; font-weight: bold;">Settings</span>
        </a>
    </div>
    <div class="sidebar-footer" style="padding: 15px; text-align: center; border-top: 1px solid rgba(255,255,255,0.1); margin-top: auto;">
        <div class="text-center text-white">
            <small style="color: rgba(255,255,255,0.7); font-size: 0.7rem;">Supplier Portal</small>
            <br>
            <small style="color: rgba(255,255,255,0.5); font-size: 0.6rem;">V2.0.1</small>
        </div>
    </div>
</div>

<style>
.sidebar-link:hover {
    background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
    color: white !important;
    transform: translateX(5px);
    border-left-color: #f39c12 !important;
}

.sidebar-link.active {
    background: #23253a;
    color: white !important;
    border-left-color: #f39c12 !important;
    box-shadow: 0 4px 15px rgba(35, 37, 58, 0.3);
}

.sidebar-logo:hover {
    transform: scale(1.1);
    border-color: rgba(255,255,255,0.4);
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}
</style>
