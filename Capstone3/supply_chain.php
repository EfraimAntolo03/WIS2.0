<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireLogin();

// Ensure deletion tracking columns exist
try {
    $pdo->exec("ALTER TABLE messages ADD COLUMN sender_deleted TINYINT(1) DEFAULT 0");
} catch (PDOException $e) {
    // Column might already exist, ignore error
}

try {
    $pdo->exec("ALTER TABLE messages ADD COLUMN receiver_deleted TINYINT(1) DEFAULT 0");
} catch (PDOException $e) {
    // Column might already exist, ignore error
}

// Process form submissions
$message = '';
$messageType = '';

// Send request to supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_request'])) {
    $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : 0;
    $messageText = !empty($_POST['message']) ? trim(sanitizeInput($_POST['message'])) : '';
    
    if ($supplier_id <= 0) {
        $message = "Please select a supplier";
        $messageType = "danger";
    } elseif (empty($messageText)) {
        $message = "Please enter a message";
        $messageType = "danger";
    } elseif (strlen($messageText) > 200) {
        $message = "Message cannot exceed 200 characters";
        $messageType = "danger";
    } else {
        try {
            // Get supplier user_id
            $stmt = $pdo->prepare("SELECT user_id FROM suppliers WHERE id = ?");
            $stmt->execute([$supplier_id]);
            $supplier = $stmt->fetch();
            
            if (!$supplier || empty($supplier['user_id'])) {
                $message = "Supplier not found";
                $messageType = "danger";
            } else {
                // Insert message
                $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES (?, ?, ?, 0)");
                $stmt->execute([$_SESSION['user_id'], $supplier['user_id'], $messageText]);
                
                // Create notification for supplier
                $stmt = $pdo->prepare("INSERT INTO notification_logs (user_id, notification_type, message, is_read) VALUES (?, 'message', ?, 0)");
                $stmt->execute([$supplier['user_id'], "New message from " . $_SESSION['username']]);
                
                // Log the activity
                $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
                $stmt->execute([$_SESSION['user_id'], "Sent message to supplier ID: $supplier_id"]);
                
                // Redirect to prevent form resubmission and show new message
                header("Location: supply_chain.php?msg=success");
                exit;
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Check for success message in URL
if (isset($_GET['msg']) && $_GET['msg'] === 'success') {
    $message = "Message sent successfully";
    $messageType = "success";
}

// Accept delivery
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_delivery'])) {
    $message_id = (int)$_POST['message_id'];
    $item_id = (int)$_POST['item_id'];
    $quantity = (int)$_POST['quantity'];
    $supplier_id = (int)$_POST['supplier_id'];
    
    try {
        // Mark message as read
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
        $stmt->execute([$message_id]);
        
        // Create delivery record
        $stmt = $pdo->prepare("INSERT INTO deliveries (supplier_id, item_id, quantity, status, eta) VALUES (?, ?, ?, 'ongoing', DATE_ADD(NOW(), INTERVAL 3 DAY))");
        $stmt->execute([$supplier_id, $item_id, $quantity]);
        $delivery_id = $pdo->lastInsertId();
        
        // Get supplier user_id
        $stmt = $pdo->prepare("SELECT user_id FROM suppliers WHERE id = ?");
        $stmt->execute([$supplier_id]);
        $supplier = $stmt->fetch();
        
    // Send confirmation message to supplier
    $confirmationMessage = "Delivery Accepted.";
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES (?, ?, ?, 0)");
    $stmt->execute([$_SESSION['user_id'], $supplier['user_id'], $confirmationMessage]);
        
    // Create notification for supplier
    $stmt = $pdo->prepare("INSERT INTO notification_logs (user_id, notification_type, message, is_read) VALUES (?, 'delivery', ?, 0)");
    $stmt->execute([$supplier['user_id'], "Delivery Accepted."]);
        
        // Log the activity
        $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], "Accepted delivery #$delivery_id from supplier ID: $supplier_id"]);
        
        // Redirect to prevent form resubmission
        header("Location: supply_chain.php?msg=accepted");
        exit;
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Check for accept delivery success message
if (isset($_GET['msg']) && $_GET['msg'] === 'accepted') {
    $message = "Delivery accepted successfully";
    $messageType = "success";
}

// Reject delivery
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_delivery'])) {
    $message_id = (int)$_POST['message_id'];
    $supplier_id = (int)$_POST['supplier_id'];
    $reason = sanitizeInput($_POST['reason']);
    
    try {
        // Mark message as read
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
        $stmt->execute([$message_id]);
        
        // Get supplier user_id
        $stmt = $pdo->prepare("SELECT user_id FROM suppliers WHERE id = ?");
        $stmt->execute([$supplier_id]);
        $supplier = $stmt->fetch();
        
        // Send rejection message to supplier
        $rejectionMessage = "Delivery rejected. Reason: $reason";
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES (?, ?, ?, 0)");
        $stmt->execute([$_SESSION['user_id'], $supplier['user_id'], $rejectionMessage]);
        
        // Create notification for supplier
        $stmt = $pdo->prepare("INSERT INTO notification_logs (user_id, notification_type, message, is_read) VALUES (?, 'delivery', ?, 0)");
        $stmt->execute([$supplier['user_id'], "Delivery rejected: $reason"]);
        
        // Log the activity
        $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], "Rejected delivery from supplier ID: $supplier_id. Reason: $reason"]);
        
        // Redirect to prevent form resubmission
        header("Location: supply_chain.php?msg=rejected");
        exit;
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Check for reject delivery success message
if (isset($_GET['msg']) && $_GET['msg'] === 'rejected') {
    $message = "Delivery rejected successfully";
    $messageType = "success";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_as_read'])) {
    $message_id = (int)$_POST['message_id'];
    
    try {
        // Mark the message as read
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
        $stmt->execute([$message_id]);
        
        // Redirect to prevent form resubmission
        header("Location: supply_chain.php?msg=read");
        exit;
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Check for mark as read success message
if (isset($_GET['msg']) && $_GET['msg'] === 'read') {
    $message = "Message marked as read successfully";
    $messageType = "success";
}

// Delete selected messages (soft delete - hide from current user only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected_messages'])) {
    if (isset($_POST['selected_messages']) && !empty($_POST['selected_messages'])) {
        try {
            $message_ids = array_map('intval', $_POST['selected_messages']);
            
            
            // Mark messages as deleted for current user only
            foreach ($message_ids as $msg_id) {
                // Check if message exists and user has access to it
                $stmt = $pdo->prepare("SELECT id, sender_id, receiver_id FROM messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
                $stmt->execute([$msg_id, $_SESSION['user_id'], $_SESSION['user_id']]);
                $message_data = $stmt->fetch();
                
                if ($message_data) {
                    if ($message_data['sender_id'] == $_SESSION['user_id']) {
                        // User is sender, mark as sender_deleted
                        $stmt = $pdo->prepare("UPDATE messages SET sender_deleted = 1 WHERE id = ?");
                        $stmt->execute([$msg_id]);
                    } elseif ($message_data['receiver_id'] == $_SESSION['user_id']) {
                        // User is receiver, mark as receiver_deleted
                        $stmt = $pdo->prepare("UPDATE messages SET receiver_deleted = 1 WHERE id = ?");
                        $stmt->execute([$msg_id]);
                    }
                }
            }
            
            $message = "Selected messages have been removed from your view";
            $messageType = "success";
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $messageType = "danger";
        }
    } else {
        $message = "Please select at least one message to delete";
        $messageType = "warning";
    }
}

// Delete all messages (soft delete - hide from current user only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_all_messages'])) {
    try {
        
        // Mark all messages as deleted for current user
        $stmt = $pdo->prepare("UPDATE messages SET sender_deleted = 1 WHERE sender_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        
        $stmt = $pdo->prepare("UPDATE messages SET receiver_deleted = 1 WHERE receiver_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        
        $message = "All messages have been removed from your view";
        $messageType = "success";
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Get messages (filter out soft-deleted messages)
$stmt = $pdo->prepare("
    SELECT m.*, 
           u_sender.username as sender_name, 
           u_receiver.username as receiver_name,
           s.id as supplier_id,
           s.company_name
    FROM messages m
    JOIN users u_sender ON m.sender_id = u_sender.id
    JOIN users u_receiver ON m.receiver_id = u_receiver.id
    LEFT JOIN suppliers s ON (m.sender_id = s.user_id OR m.receiver_id = s.user_id)
    WHERE (m.sender_id = ? OR m.receiver_id = ?)
    AND NOT (
        (m.sender_id = ? AND COALESCE(m.sender_deleted, 0) = 1) OR
        (m.receiver_id = ? AND COALESCE(m.receiver_deleted, 0) = 1)
    )
    ORDER BY m.created_at DESC
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
$messages = $stmt->fetchAll();

// Get inventory items for delivery acceptance
$stmt = $pdo->query("SELECT id, name, sku FROM inventory ORDER BY name");
$inventoryItems = $stmt->fetchAll();

// Get suppliers
$stmt = $pdo->query("SELECT id, company_name FROM suppliers ORDER BY company_name");
$suppliers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supply Chain - Warehouse Information System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/supply_chain.css">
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
                                    <i class="bi bi-chat-dots" style="font-size: 1.5rem; color: #e8f4fd;"></i>
                                </div>
                            </div>
                            <div>
                                <h2 class="mb-1 fw-bold" style="color: #e8f4fd;">Supply Chain</h2>
                                <p class="mb-0" style="color: #b8c5d1;">Communicate with suppliers and manage deliveries</p>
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
                    <div class="col-lg-4 mb-4">
                        <div class="card compose-card border-0" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                            <div class="card-header" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-chat-dots me-2" style="color: #e8f4fd;"></i>
                                    <h5 class="card-title mb-0 fw-bold" style="color: #e8f4fd;">Send Request</h5>
                                </div>
                            </div>
                            <div class="card-body p-4" style="background: #16213e;">
                                <form action="" method="POST" class="compose-form" id="sendRequestForm">
                                    <div class="form-floating mb-3">
                                        <select class="form-select" id="supplier_id" name="supplier_id" required style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;">
                                            <option value="">Select Supplier</option>
                                            <?php foreach ($suppliers as $supplier): ?>
                                                <option value="<?php echo $supplier['id']; ?>">
                                                    <?php echo htmlspecialchars($supplier['company_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label for="supplier_id" class="fw-semibold" style="color: #e8f4fd;">
                                            <i class="bi bi-building me-1"></i>To Supplier:
                                        </label>
                                    </div>
                                    <div class="form-floating mb-3">
                                        <textarea class="form-control" id="message" name="message" style="height: 120px; border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" maxlength="200" required placeholder=""></textarea>
                                        <label for="message" class="fw-semibold" style="color: #e8f4fd;">
                                            <i class="bi bi-chat-text me-1"></i>Message:
                                        </label>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <small class="fw-medium" style="color: #b8c5d1;">
                                            <i class="bi bi-info-circle me-1"></i>
                                            <span id="charCount">0</span>/200 characters
                                        </small>
                                        <button type="submit" name="send_request" id="sendRequestBtn" class="btn btn-send" style="border-radius: 8px; background: #2c3e50; color: #e8f4fd; border: none;">
                                            <i class="bi bi-send me-1"></i>Send Request
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-8">
                        <div class="card messages-card border-0" style="border-radius: 15px; background: #16213e; border: 1px solid #2c3e50;">
                            <div class="card-header" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-chat-square-text me-2" style="color: #e8f4fd;"></i>
                                        <h5 class="card-title mb-0 fw-bold" style="color: #e8f4fd;">Conversation</h5>
                                        <span class="badge ms-2 fw-semibold" style="background: #2c3e50; color: #e8f4fd;"><?php echo count($messages); ?> messages</span>
                                    </div>
                                    <?php if (count($messages) > 0): ?>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm" id="selectMessagesBtn" onclick="toggleMessageSelection()" style="border-radius: 8px 0 0 8px; background: #6c757d; color: #ffffff; border: none;">
                                                <i class="bi bi-check-square me-1"></i> Select
                                            </button>
                                            <button type="button" class="btn btn-sm" id="deleteSelectedBtn" data-bs-toggle="modal" data-bs-target="#deleteSelectedModal" style="display: none; border-radius: 0; background: #2c3e50; color: #e8f4fd; border: none;">
                                                <i class="bi bi-trash me-1"></i> Delete Selected
                                            </button>
                                            <button type="button" class="btn btn-sm" data-bs-toggle="modal" data-bs-target="#deleteAllModal" style="border-radius: 0 8px 8px 0; background: #dc3545; color: #ffffff; border: none;">
                                                <i class="bi bi-trash-fill me-1"></i> Delete All
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-body p-0" style="background: #16213e;">
                                <div class="message-list">
                                    <?php if (count($messages) > 0): ?>
                                        <?php foreach ($messages as $msg): ?>
                                            <?php 
                                            $isIncoming = $msg['receiver_id'] == $_SESSION['user_id'];
                                            $isDeliveryMessage = strpos($msg['message'], 'Items:') !== false && 
                                                                strpos($msg['message'], 'SKU:') !== false && 
                                                                strpos($msg['message'], 'Quantity:') !== false;
                                            ?>
                                            <div class="message-item <?php echo $isIncoming ? 'incoming' : 'outgoing'; ?> <?php echo $msg['is_read'] ? '' : 'unread'; ?> <?php echo $isDeliveryMessage ? 'delivery-message' : ''; ?>">
                                                <div class="message-checkbox" style="display: none;">
                                                    <input type="checkbox" class="form-check-input message-checkbox-input" value="<?php echo $msg['id']; ?>" id="msg_<?php echo $msg['id']; ?>">
                                                </div>
                                                <div class="message-avatar">
                                                    <?php if ($isIncoming): ?>
                                                        <div class="avatar incoming">
                                                            <i class="bi bi-building"></i>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="avatar outgoing">
                                                            <i class="bi bi-person-check-fill"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="message-content-wrapper">
                                                    <div class="message-header">
                                                        <div class="message-sender">
                                                            <?php if ($isIncoming): ?>
                                                                <strong><?php echo htmlspecialchars($msg['company_name'] ?? $msg['sender_name']); ?></strong>
                                                                <span class="badge bg-info">Supplier</span>
                                                                <?php if ($isDeliveryMessage): ?>
                                                                    <span class="badge bg-success">Delivery</span>
                                                                <?php endif; ?>
                                                            <?php else: ?>
                                                                <strong>You</strong>
                                                                <span class="badge bg-success">Manager</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="message-time">
                                                            <i class="bi bi-clock me-1"></i>
                                                            <?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?>
                                                        </div>
                                                    </div>
                                                    <div class="message-content">
                                                        <?php if ($isDeliveryMessage): ?>
                                                            <div class="delivery-info">
                                                                <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                                            </div>
                                                        <?php else: ?>
                                                            <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <?php if ($isIncoming && $isDeliveryMessage && !$msg['is_read']): ?>
                                                        <?php
                                                        // Parse delivery message
                                                        preg_match('/Items: (.*?)\nSKU: (.*?)\nQuantity: (\d+)/s', $msg['message'], $matches);
                                                        if (count($matches) >= 4):
                                                            $itemName = $matches[1];
                                                            $sku = $matches[2];
                                                            $quantity = $matches[3];
                                                            
                                                            // Find item_id by SKU
                                                            $stmt = $pdo->prepare("SELECT id FROM inventory WHERE sku = ?");
                                                            $stmt->execute([$sku]);
                                                            $item = $stmt->fetch();
                                                            $item_id = $item ? $item['id'] : 0;
                                                        ?>
                                                        <div class="delivery-actions" style="background: #16213e; border: 1px solid #2c3e50; border-radius: 8px; padding: 15px; margin-top: 10px;">
                                                            <div class="delivery-summary">
                                                                <h6 style="color: #e8f4fd;"><i class="bi bi-box me-1"></i>Delivery Request</h6>
                                                                <p class="mb-2" style="color: #e8f4fd;"><strong>Item:</strong> <?php echo htmlspecialchars($itemName); ?></p>
                                                                <p class="mb-2" style="color: #e8f4fd;"><strong>SKU:</strong> <code style="background: #1a1a2e; color: #e8f4fd; border: 1px solid #2c3e50; padding: 2px 6px; border-radius: 4px;"><?php echo htmlspecialchars($sku); ?></code></p>
                                                                <p class="mb-3" style="color: #e8f4fd;"><strong>Quantity:</strong> <?php echo $quantity; ?> units</p>
                                                            </div>
                                                            <div class="action-buttons">
                                                                <form action="" method="POST" class="d-inline">
                                                                    <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                                                    <input type="hidden" name="supplier_id" value="<?php echo $msg['supplier_id']; ?>">
                                                                    <input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
                                                                    <input type="hidden" name="quantity" value="<?php echo $quantity; ?>">
                                                                    <button type="submit" name="accept_delivery" class="btn btn-sm" style="background: #28a745; color: #ffffff; border: none; border-radius: 6px;">
                                                                        <i class="bi bi-check-circle me-1"></i>Accept Delivery
                                                                    </button>
                                                                </form>
                                                                <button type="button" class="btn btn-sm reject-btn" 
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#rejectDeliveryModal"
                                                                        data-message-id="<?php echo $msg['id']; ?>"
                                                                        data-supplier-id="<?php echo $msg['supplier_id']; ?>"
                                                                        style="background: #dc3545; color: #ffffff; border: none; border-radius: 6px;">
                                                                    <i class="bi bi-x-circle me-1"></i>Reject
                                                                </button>
                                                            </div>
                                                        </div>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                    
                                                    <div class="message-actions">
                                                        <?php if ($isIncoming && !$isDeliveryMessage && !$msg['is_read']): ?>
                                                            <form action="" method="POST" class="d-inline">
                                                                <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                                                <button type="submit" name="mark_as_read" class="btn btn-sm" style="background: #6c757d; color: #ffffff; border: none; border-radius: 6px;">
                                                                    <i class="bi bi-check-circle me-1"></i> Mark as Read
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                        <?php if ($isIncoming && !$isDeliveryMessage && !empty($msg['supplier_id'])): ?>
                                                            <button type="button" class="btn btn-sm reply-btn" 
                                                                    data-supplier-id="<?php echo $msg['supplier_id']; ?>" 
                                                                    data-supplier-name="<?php echo htmlspecialchars($msg['company_name']); ?>"
                                                                    style="background: #28a745; color: #ffffff; border: none; border-radius: 6px;">
                                                                <i class="bi bi-reply me-1"></i> Reply
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="empty-state">
                                            <div class="empty-icon">
                                                <i class="bi bi-chat-square"></i>
                                            </div>
                                            <h5 class="empty-title">No messages yet</h5>
                                            <p class="empty-message">Start communicating with suppliers by sending a request.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Reject Delivery Modal -->
    <div class="modal fade" id="rejectDeliveryModal" tabindex="-1" aria-labelledby="rejectDeliveryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius: 15px; border: 1px solid #2c3e50; background: #16213e;">
                <div class="modal-header" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                    <h5 class="modal-title fw-bold" id="rejectDeliveryModalLabel" style="color: #e8f4fd;">
                        <i class="bi bi-x-circle me-2"></i>Reject Delivery
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1);"></button>
                </div>
                <form action="" method="POST">
                    <input type="hidden" id="reject_message_id" name="message_id">
                    <input type="hidden" id="reject_supplier_id" name="supplier_id">
                    <div class="modal-body p-4" style="background: #16213e;">
                        <div class="mb-4 text-center">
                            <i class="bi bi-exclamation-triangle" style="font-size: 3rem; color: #dc3545;"></i>
                            <h6 class="fw-semibold mt-2" style="color: #e8f4fd;">Are you sure you want to reject this delivery?</h6>
                        </div>
                        <div class="mb-3">
                            <label for="reason" class="form-label fw-semibold" style="color: #e8f4fd;">
                                <i class="bi bi-chat-text me-1"></i>Reason for Rejection:
                            </label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" required 
                                      style="border-radius: 8px; border: 1px solid #2c3e50; background: #1a1a2e; color: #e8f4fd;" 
                                      placeholder="Please provide a reason for rejecting this delivery..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #2c3e50; background: #16213e;">
                        <button type="button" class="btn" data-bs-dismiss="modal" style="border-radius: 8px; background: #6c757d; color: #ffffff; border: none;">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </button>
                        <button type="submit" name="reject_delivery" class="btn" style="border-radius: 8px; background: #dc3545; color: #ffffff; border: none;">
                            <i class="bi bi-x-circle me-1"></i>Reject Delivery
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Selected Messages Modal -->
    <div class="modal fade" id="deleteSelectedModal" tabindex="-1" aria-labelledby="deleteSelectedModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius: 15px; border: 1px solid #2c3e50; background: #16213e;">
                <div class="modal-header" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                    <h5 class="modal-title fw-bold" id="deleteSelectedModalLabel" style="color: #e8f4fd;">
                        <i class="bi bi-exclamation-triangle me-2"></i>Delete Selected Messages
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1);"></button>
                </div>
                <div class="modal-body p-4" style="background: #16213e;">
                    <div class="text-center mb-4">
                        <i class="bi bi-exclamation-triangle" style="font-size: 3rem; color: #ffc107;"></i>
                        <h6 class="fw-semibold mt-2" style="color: #e8f4fd;">Delete Selected Messages</h6>
                    </div>
                    <div class="alert border-0" style="background: #1a1a2e; border-radius: 8px; border: 1px solid #2c3e50;">
                        <i class="bi bi-info-circle-fill me-2" style="color: #17a2b8;"></i>
                        <strong style="color: #e8f4fd;">Only messages you sent will be permanently deleted!</strong>
                    </div>
                    <p class="fw-medium" style="color: #e8f4fd;">Are you sure you want to remove the <strong><span id="selectedCount">0</span> selected message(s)</strong> from your view?</p>
                    <p class="fw-semibold" style="color: #17a2b8;"><i class="bi bi-info-circle me-1"></i><strong>Only messages you sent will be permanently deleted. Received messages will remain for the sender.</strong></p>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #2c3e50; background: #16213e;">
                    <button type="button" class="btn" data-bs-dismiss="modal" style="border-radius: 8px; background: #6c757d; color: #ffffff; border: none;">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                    </button>
                    <form action="" method="POST" class="d-inline" id="deleteSelectedForm">
                        <div id="selectedMessagesInputs"></div>
                        <button type="submit" name="delete_selected_messages" class="btn" style="border-radius: 8px; background: #2c3e50; color: #e8f4fd; border: none;">
                            <i class="bi bi-trash me-1"></i>Yes, Delete Selected Messages
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete All Messages Modal -->
    <div class="modal fade" id="deleteAllModal" tabindex="-1" aria-labelledby="deleteAllModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius: 15px; border: 1px solid #2c3e50; background: #16213e;">
                <div class="modal-header" style="background: #16213e; border-radius: 15px 15px 0 0; border-bottom: 1px solid #2c3e50;">
                    <h5 class="modal-title fw-bold" id="deleteAllModalLabel" style="color: #e8f4fd;">
                        <i class="bi bi-exclamation-triangle me-2"></i>Warning: Delete All Messages
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1);"></button>
                </div>
                <div class="modal-body p-4" style="background: #16213e;">
                    <div class="text-center mb-4">
                        <i class="bi bi-exclamation-triangle" style="font-size: 4rem; color: #dc3545;"></i>
                        <h6 class="fw-semibold mt-2" style="color: #dc3545;">Delete All Messages</h6>
                    </div>
                    <div class="alert border-0" style="background: #1a1a2e; border-radius: 8px; border: 1px solid #2c3e50;">
                        <i class="bi bi-info-circle-fill me-2" style="color: #17a2b8;"></i>
                        <strong style="color: #e8f4fd;">Only your sent messages will be deleted!</strong>
                    </div>
                    <p class="fw-medium" style="color: #e8f4fd;">Are you sure you want to delete <strong>all messages you sent</strong>? This will permanently remove:</p>
                    <ul class="list-unstyled">
                        <li class="mb-2" style="color: #e8f4fd;"><i class="bi bi-arrow-right me-2" style="color: #dc3545;"></i>All messages you have sent to suppliers</li>
                        <li class="mb-2" style="color: #e8f4fd;"><i class="bi bi-arrow-right me-2" style="color: #17a2b8;"></i>Received messages will remain for the senders</li>
                    </ul>
                    <p class="fw-bold" style="color: #17a2b8;"><i class="bi bi-info-circle me-1"></i><strong>Only your sent messages will be deleted. Received messages will stay intact.</strong></p>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #2c3e50; background: #16213e;">
                    <button type="button" class="btn" data-bs-dismiss="modal" style="border-radius: 8px; background: #6c757d; color: #ffffff; border: none;">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                    </button>
                    <form action="" method="POST" class="d-inline">
                        <button type="submit" name="delete_all_messages" class="btn" style="border-radius: 8px; background: #dc3545; color: #ffffff; border: none;">
                            <i class="bi bi-trash me-1"></i>Yes, Delete All Messages
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/supply_chain.js"></script>
    <script>
        let selectionMode = false;

        function toggleMessageSelection() {
            selectionMode = !selectionMode;
            const checkboxes = document.querySelectorAll('.message-checkbox');
            const selectBtn = document.getElementById('selectMessagesBtn');
            const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');
            const messageList = document.querySelector('.message-list');
            
            if (selectionMode) {
                checkboxes.forEach(checkbox => checkbox.style.display = 'block');
                selectBtn.innerHTML = '<i class="bi bi-x-square"></i> Cancel Selection';
                selectBtn.className = 'btn btn-secondary btn-sm';
                // Add class for selection mode hover effect
                if (messageList) {
                    messageList.classList.add('selection-mode-active');
                }
            } else {
                checkboxes.forEach(checkbox => {
                    checkbox.style.display = 'none';
                    const input = checkbox.querySelector('input');
                    if (input) input.checked = false;
                });
                selectBtn.innerHTML = '<i class="bi bi-check-square"></i> Select Messages';
                selectBtn.className = 'btn btn-warning btn-sm';
                deleteSelectedBtn.style.display = 'none';
                // Remove class when selection mode is off
                if (messageList) {
                    messageList.classList.remove('selection-mode-active');
                }
            }
            updateDeleteButton();
        }

        function updateDeleteButton() {
            const checkedBoxes = document.querySelectorAll('.message-checkbox-input:checked');
            const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');
            const selectedCount = document.getElementById('selectedCount');
            
            if (checkedBoxes.length > 0) {
                deleteSelectedBtn.style.display = 'inline-block';
                if (selectedCount) selectedCount.textContent = checkedBoxes.length;
            } else {
                deleteSelectedBtn.style.display = 'none';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            // Ensure forms can submit properly
            const sendRequestForm = document.getElementById('sendRequestForm');
            if (sendRequestForm) {
                sendRequestForm.addEventListener('submit', function(e) {
                    // Don't prevent default - let form submit
                    const supplierId = document.getElementById('supplier_id');
                    const messageText = document.getElementById('message');
                    
                    // Basic validation - only alert, don't block
                    if (!supplierId || !supplierId.value || supplierId.value === '') {
                        e.preventDefault();
                        alert('Please select a supplier');
                        return false;
                    }
                    
                    if (!messageText || !messageText.value || messageText.value.trim() === '') {
                        e.preventDefault();
                        alert('Please enter a message');
                        return false;
                    }
                    
                    // Allow form to submit
                    return true;
                });
            }
            
            const replyButtons = document.querySelectorAll('.reply-btn');
            const supplierSelect = document.getElementById('supplier_id');
            const messageTextarea = document.getElementById('message');

            replyButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const supplierId = this.getAttribute('data-supplier-id');

                    // Set the supplier in the dropdown
                    for (let option of supplierSelect.options) {
                        if (option.value === supplierId) {
                            option.selected = true;
                            break;
                        }
                    }

                    // Clear the message textarea
                    messageTextarea.value = '';
                    messageTextarea.focus();
                });
            });

            // Add this for reject button modal
            const rejectButtons = document.querySelectorAll('.reject-btn');
            const rejectMessageIdInput = document.getElementById('reject_message_id');
            const rejectSupplierIdInput = document.getElementById('reject_supplier_id');

            rejectButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const messageId = this.getAttribute('data-message-id');
                    const supplierId = this.getAttribute('data-supplier-id');
                    rejectMessageIdInput.value = messageId;
                    rejectSupplierIdInput.value = supplierId;
                });
            });

            // Add event listeners to checkboxes
            document.querySelectorAll('.message-checkbox-input').forEach(checkbox => {
                checkbox.addEventListener('change', updateDeleteButton);
            });

            // Update delete selected modal when opened
            document.getElementById('deleteSelectedModal').addEventListener('show.bs.modal', function () {
                const checkedBoxes = document.querySelectorAll('.message-checkbox-input:checked');
                const selectedCount = document.getElementById('selectedCount');
                const selectedMessagesInputs = document.getElementById('selectedMessagesInputs');
                
                selectedCount.textContent = checkedBoxes.length;
                
                // Clear previous inputs
                selectedMessagesInputs.innerHTML = '';
                
                // Add hidden inputs for selected messages
                checkedBoxes.forEach(checkbox => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'selected_messages[]';
                    input.value = checkbox.value;
                    selectedMessagesInputs.appendChild(input);
                });
            });
            
            // Scroll to latest message after sending (if redirected from send) - no color changes
            if (window.location.search.includes('msg=success')) {
                setTimeout(function() {
                    const firstMessage = document.querySelector('.message-item');
                    if (firstMessage) {
                        firstMessage.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        // No highlight - midnight express only, no color changes on scroll
                    }
                    // Also scroll the message list container to top
                    const messageList = document.querySelector('.message-list');
                    if (messageList) {
                        messageList.scrollTop = 0;
                    }
                }, 100);
            }
            
            // Selected messages - midnight-express background only, no color changes on scroll
            document.querySelectorAll('.message-checkbox-input').forEach(function(checkbox) {
                checkbox.addEventListener('change', function() {
                    const messageItem = this.closest('.message-item');
                    if (this.checked) {
                        messageItem.style.backgroundColor = '#2c3e50'; // Midnight-express only
                        messageItem.style.transition = 'none'; // No transitions
                    } else {
                        messageItem.style.backgroundColor = '#1a1a2e'; // Return to default midnight express
                        messageItem.style.transition = 'none'; // No transitions
                    }
                });
            });
            
            // No hover color changes - midnight express only, no color changes on scroll or selection
        });
    </script>
    
    <style>
        /* Prevent any color changes or transitions on scroll or interaction */
        .card {
            transition: none !important;
        }
        .card:hover {
            transform: none !important;
            background: inherit !important;
        }
        .btn:hover {
            transform: none !important;
            transition: none !important;
            background: inherit !important;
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
        /* Message item styling - matching supplier_messages.php design */
        .message-item {
            background: #1a1a2e;
            border: 1px solid #2c3e50;
            border-radius: 12px;
            margin: 1rem;
            padding: 1.5rem;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .message-item:hover {
            transform: translateX(8px);
            border-color: #17a2b8;
            background: #1e1e3a;
        }
        
        /* Hover effect when in selection mode - grey that pairs with midnight express */
        .selection-mode-active .message-item:hover {
            background: #3a4454 !important; /* Grey hover to show which message you're choosing */
            transition: background-color 0.2s ease !important;
            transform: translateX(8px);
        }
        
        .selection-mode-active .message-item:hover:has(.message-checkbox-input:checked) {
            background: #2c3e50 !important; /* Keep selected color on hover */
        }
        
        /* Selected messages - midnight-express background only */
        .message-item.selected,
        .message-item:has(.message-checkbox-input:checked) {
            background: #2c3e50 !important; /* Midnight express for selected */
            transition: background-color 0.2s ease !important;
        }
        
        .message-checkbox-input:checked + label,
        .message-item:has(.message-checkbox-input:checked) {
            background: #2c3e50 !important; /* Midnight express for selected */
        }
        
        .message-item.unread {
            border-left: 4px solid #28a745;
            background: #1a1a2e;
        }
        
        .message-item.incoming {
            border-left: 4px solid #17a2b8;
        }
        
        .message-item.outgoing {
            border-left: 4px solid #6c757d;
            background: #1a1a2e !important;
            border: 1px solid #2c3e50 !important;
        }
        
        .message-item.delivery-message {
            border-left: 4px solid #1a3a5c;
            background: #1a1a2e !important;
            border: 1px solid #2c3e50 !important;
        }
        
        .message-item.delivery-message:hover {
            background: #1e1e3a !important;
            border-color: #2c3e50 !important;
        }
        
        /* Prevent any scroll animations or color changes */
        .message-list {
            scroll-behavior: smooth;
            max-height: 600px;
            overflow-y: auto;
            padding: 0;
        }
        
        .message-list::-webkit-scrollbar {
            width: 6px;
        }
        
        .message-list::-webkit-scrollbar-track {
            background: #2c3e50;
            border-radius: 3px;
        }
        
        .message-list::-webkit-scrollbar-thumb {
            background: #17a2b8;
            border-radius: 3px;
        }
        
        .message-list::-webkit-scrollbar-thumb:hover {
            background: #138496;
        }
        
        /* Badge styling - matching supplier_messages.php */
        .badge {
            font-size: 0.8rem;
            padding: 0.5rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .badge.bg-info {
            background: linear-gradient(135deg, #17a2b8, #138496) !important;
            color: #ffffff !important;
            border: 1px solid #17a2b8;
            box-shadow: 0 2px 4px rgba(23, 162, 184, 0.3);
        }
        
        .badge.bg-success {
            background: linear-gradient(135deg, #28a745, #218838) !important;
            color: #ffffff !important;
            border: 1px solid #28a745;
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
        }
        
        .message-sender .badge {
            font-size: 0.75rem;
            padding: 0.4rem 0.8rem;
            border-radius: 15px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Avatar styling - matching supplier_messages.php */
        .message-avatar {
            flex-shrink: 0;
            margin-top: 0.25rem;
        }
        
        .avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        
        .avatar.incoming {
            background: linear-gradient(135deg, #17a2b8, #138496);
        }
        
        .avatar.outgoing {
            background: linear-gradient(135deg, #6c757d, #5a6268);
        }
        
        /* Character count styling */
        #charCount {
            color: #1a3a5c;
            font-weight: bold;
        }
        
        /* Delivery info styling - midnight express background only */
        .delivery-info {
            background: #16213e; /* Midnight express background */
            border: 1px solid #2c3e50; /* Midnight express border */
            border-radius: 12px;
            padding: 20px;
            margin: 10px 0;
            color: #e8f4fd;
            box-shadow: none;
            position: relative;
            overflow: hidden;
            line-height: 1.8;
            font-size: 0.95rem;
            letter-spacing: 0.3px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }
        
        .delivery-info strong {
            color: #e8f4fd;
            font-weight: 600;
            margin-right: 8px;
            display: inline-block;
            min-width: 140px;
        }
        
        /* Enhanced delivery info with better spacing and formatting */
        .delivery-info br + strong {
            margin-top: 8px;
            display: inline-block;
        }
        
        .delivery-info br {
            line-height: 1.6;
        }
        /* Message content wrapper - matching supplier_messages.php */
        .message-content-wrapper {
            flex: 1;
            min-width: 0;
        }
        
        /* Message header - matching supplier_messages.php */
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .message-sender {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .message-sender strong {
            color: #e8f4fd !important;
            font-weight: 600;
            background-color: #16213e !important;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            border: 1px solid #2c3e50;
        }
        
        .message-time {
            color: #b8c5d1 !important;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        /* Message content - matching supplier_messages.php */
        .message-content {
            color: #e8f4fd !important;
            line-height: 1.6;
            margin-bottom: 1rem;
            background: #16213e;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #2c3e50;
            font-size: 0.95rem;
        }
        
        /* Delivery message content - midnight express background only */
        .message-item.delivery-message .message-content {
            background: #16213e !important;
            border: 1px solid #2c3e50 !important;
        }
        
        .message-item.delivery-message .delivery-info {
            background: #16213e !important;
            border: 1px solid #2c3e50 !important;
        }
        
        .message-content * {
            color: #e8f4fd !important;
        }
        
        /* Message actions - matching supplier_messages.php */
        .message-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 0.5rem;
        }
        
        .message-actions .btn {
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
        }
        
        /* Action buttons styling */
        .action-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 15px;
        }
        
        /* Empty state - matching supplier_messages.php */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #b8c5d1;
        }
        
        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            color: #6c757d;
            opacity: 0.7;
        }
        
        .empty-title {
            color: #e8f4fd;
            font-weight: 600;
            margin-bottom: 0.75rem;
            font-size: 1.1rem;
        }
        
        .empty-message {
            color: #b8c5d1;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        /* Message checkbox positioning */
        .message-checkbox {
            position: absolute;
            top: 1rem;
            right: 1rem;
            z-index: 10;
        }
    </style>
</body>
</html>
