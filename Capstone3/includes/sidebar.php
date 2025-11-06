<?php
// Get unread notifications count for supply chain
$supplyChainCount = 0;
$ongoingDeliveriesCount = 0;

if (isLoggedIn()) {
    // Count unread supply chain messages
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM messages m
        JOIN suppliers s ON m.sender_id = s.user_id
        WHERE m.receiver_id = ? AND m.is_read = 0
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $supplyChainCount = $stmt->fetchColumn();

    // Count ongoing deliveries (anything not yet received)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM deliveries
        WHERE status <> 'received'
    ");
    $stmt->execute();
    $ongoingDeliveriesCount = $stmt->fetchColumn();
}
?>

<div class="sidebar" style="background: #0d1b2a; box-shadow: 2px 0 10px rgba(0,0,0,0.1); overflow-x: hidden; overflow-y: auto; width: 100%; max-width: 250px; scrollbar-width: thin; scrollbar-color: #1a3a5c #0d1b2a;">
    <div class="sidebar-header" style="padding: 15px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1);">
        <img src="image/img.jpg" alt="Warehouse System Logo" class="sidebar-logo" style="width:130px;height:130px;object-fit:cover; border-radius: 50%; border: 3px solid rgba(255,255,255,0.2); margin-bottom: 15px; transition: all 0.3s ease;">
        <h2 style="color: white; font-size: 0.9rem; font-weight: 600; margin: 0; line-height: 1.2;">Warehouse Information System</h2>
    </div>
    <div class="sidebar-menu" style="padding: 15px 0; overflow-x: hidden;">
        <a href="dashboard.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" 
           style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-speedometer2 me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #ffffff; text-shadow: 0 0 12px rgba(255,255,255,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; font-weight: bold;">Dashboard</span>
        </a>
        <a href="inventory.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'inventory.php' ? 'active' : ''; ?>" 
           style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-box-seam me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #2ecc71; text-shadow: 0 0 12px rgba(46,204,113,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; font-weight: bold;">Inventory</span>
        </a>
        <a href="suppliers.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'suppliers.php' ? 'active' : ''; ?>" 
           style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-people me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #9b59b6; text-shadow: 0 0 12px rgba(155,89,182,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; font-weight: bold;">Suppliers</span>
        </a>
        <a href="supply_chain.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'supply_chain.php' ? 'active' : ''; ?>" id="supply-chain-link" 
           style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; position: relative; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-chat-dots me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #f39c12; text-shadow: 0 0 12px rgba(243,156,18,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; flex: 1; font-weight: bold;">Messages</span>
            <?php if ($supplyChainCount > 0): ?>
                <span class="notification-count" id="supply-chain-count" 
                      style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); color: white; border-radius: 50%; padding: 2px 6px; font-size: 0.6rem; margin-left: auto; animation: pulse 2s infinite; flex-shrink: 0;"><?php echo $supplyChainCount; ?></span>
            <?php endif; ?>
        </a>
        <a href="deliveries.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'deliveries.php' ? 'active' : ''; ?>" id="deliveries-link" 
           style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; position: relative; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-truck me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #e74c3c; text-shadow: 0 0 12px rgba(231,76,60,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; flex: 1; font-weight: bold;">Deliveries</span>
            <?php if ($ongoingDeliveriesCount > 0): ?>
                <span class="notification-count" id="deliveries-count" 
                      style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); color: white; border-radius: 50%; padding: 2px 6px; font-size: 0.6rem; margin-left: auto; animation: pulse 2s infinite; flex-shrink: 0;"><?php echo $ongoingDeliveriesCount; ?></span>
            <?php endif; ?>
        </a>
        <a href="alliances.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'alliances.php' ? 'active' : ''; ?>" 
           style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-grid me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #95a5a6; text-shadow: 0 0 12px rgba(149,165,166,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; font-weight: bold;">Items</span>
        </a>
        <a href="reports.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>" 
           style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-bar-chart me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #1abc9c; text-shadow: 0 0 12px rgba(26,188,156,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; font-weight: bold;">Reports</span>
        </a>
        <a href="log_report.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'log_report.php' ? 'active' : ''; ?>" 
           style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-person-check me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #e67e22; text-shadow: 0 0 12px rgba(230,126,34,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; font-weight: bold;">Logs Report</span>
        </a>
        <a href="user_monitoring.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'user_monitoring.php' ? 'active' : ''; ?>" 
           style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-eye me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #9b59b6; text-shadow: 0 0 12px rgba(155,89,182,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; font-weight: bold;">User Monitoring</span>
        </a>
        <a href="profile.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>" 
           style="display: flex; align-items: center; padding: 12px 15px; margin-bottom: 8px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s ease; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden;">
            <i class="bi bi-person-gear me-2" style="font-size: 1.2rem; flex-shrink: 0; color: #3498db; text-shadow: 0 0 12px rgba(52,152,219,0.8); font-weight: bold;"></i> 
            <span style="overflow: hidden; text-overflow: ellipsis; flex: 1; font-weight: bold;">User Accounts</span>
        </a>
    </div>
    <div class="sidebar-footer" style="padding: 15px; text-align: center; border-top: 1px solid rgba(255,255,255,0.1); margin-top: auto;">
        <div class="text-center text-white">
            <small style="color: rgba(255,255,255,0.7); font-size: 0.7rem;">Warehouse Information System</small>
            <br>
            <small style="color: rgba(255,255,255,0.5); font-size: 0.6rem;">V2.0.1</small>
        </div>
    </div>
</div>

<style>
.sidebar-link:hover {
    background: #14213d;
    color: #fff !important;
    transform: translateX(5px);
    border-left-color: #fff !important;
}

.sidebar-link.active {
    background: #1a1a2e;
    color: #fff !important;
    border-left-color: #fff !important;
    box-shadow: 0 4px 15px rgba(13, 27, 42, 0.3);
}

.sidebar-logo:hover {
    transform: scale(1.1);
    border-color: #fff;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

.sidebar::-webkit-scrollbar {
    width: 8px;
}

.sidebar::-webkit-scrollbar-track {
    background: #0d1b2a;
}

.sidebar::-webkit-scrollbar-thumb {
    background: #1a3a5c;
    border-radius: 4px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: #2a5a7c;
}
</style>
