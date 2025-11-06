<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('supplier_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireSupplier();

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

// Get supplier ID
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

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $receiver_id = !empty($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    $messageText = !empty($_POST['message']) ? trim(sanitizeInput($_POST['message'])) : '';
    
    if ($receiver_id <= 0) {
        $message = "Please select a recipient";
        $messageType = "danger";
    } elseif (empty($messageText)) {
        $message = "Please enter a message";
        $messageType = "danger";
    } elseif (strlen($messageText) > 200) {
        $message = "Message cannot exceed 200 characters";
        $messageType = "danger";
    } else {
        try {
            // Verify receiver exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
            $stmt->execute([$receiver_id]);
            if (!$stmt->fetch()) {
                $message = "Recipient not found";
                $messageType = "danger";
            } else {
                // Insert message
                $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES (?, ?, ?, 0)");
                $stmt->execute([$_SESSION['user_id'], $receiver_id, $messageText]);
                
                // Create notification for receiver
                $stmt = $pdo->prepare("INSERT INTO notification_logs (user_id, notification_type, message, is_read) VALUES (?, 'message', ?, 0)");
                $stmt->execute([$receiver_id, "New message from " . $_SESSION['username']]);
                
                // Redirect to prevent form resubmission and show new message
                header("Location: supplier_messages.php?msg=success");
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

// Send delivery notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_delivery'])) {
    $receiver_id = !empty($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    $item_name = !empty($_POST['item_name']) ? sanitizeInput($_POST['item_name']) : '';
    $brand = !empty($_POST['brand']) ? sanitizeInput($_POST['brand']) : '';
    $sku = !empty($_POST['sku']) ? sanitizeInput($_POST['sku']) : '';
    $quantity = !empty($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
    $price = !empty($_POST['price']) ? (float)$_POST['price'] : 0;
    $delivery_date = !empty($_POST['delivery_date']) ? sanitizeInput($_POST['delivery_date']) : '';
    
    if ($receiver_id <= 0) {
        $message = "Please select a recipient";
        $messageType = "danger";
    } elseif (empty($item_name) || empty($brand) || empty($sku) || $quantity <= 0 || $price <= 0 || empty($delivery_date)) {
        $message = "Please fill in all required fields, including the delivery date.";
        $messageType = "danger";
    } else {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Check if item exists in supplier inventory and has sufficient quantity
            $stmt = $pdo->prepare("SELECT id, quantity FROM supplier_inventory WHERE supplier_id = ? AND item_name = ? AND brand = ? AND sku = ?");
            $stmt->execute([$supplier_id, $item_name, $brand, $sku]);
            $inventory_item = $stmt->fetch();
            
            if (!$inventory_item) {
                $message = "Item not found in your inventory. Please check the item details.";
                $messageType = "danger";
                $pdo->rollBack();
            } elseif ($inventory_item['quantity'] < $quantity) {
                $message = "Insufficient inventory. You only have {$inventory_item['quantity']} units available, but trying to deliver {$quantity} units.";
                $messageType = "danger";
                $pdo->rollBack();
            } else {
                $total_price = $quantity * $price;
                
                // Reduce inventory quantity
                $stmt = $pdo->prepare("UPDATE supplier_inventory SET quantity = quantity - ? WHERE id = ?");
                $stmt->execute([$quantity, $inventory_item['id']]);
                
                // Create delivery message
                $deliveryMessage = "Items: $item_name\nBrand: $brand\nSKU: $sku\nQuantity: $quantity\nUnit Price: ₱" . number_format($price, 2) . "\nTotal Price: ₱" . number_format($total_price, 2) . "\nDelivery Date: $delivery_date\nShipped: " . date('M d, Y') . "\nETA: " . date('M d, Y', strtotime('+3 days'));
                
                // Insert message
                $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES (?, ?, ?, 0)");
                $stmt->execute([$_SESSION['user_id'], $receiver_id, $deliveryMessage]);
                
                // Create notification for receiver
                $stmt = $pdo->prepare("INSERT INTO notification_logs (user_id, notification_type, message, is_read) VALUES (?, 'delivery', ?, 0)");
                $stmt->execute([$receiver_id, "New delivery notification: $quantity $item_name - ₱" . number_format($total_price, 2)]);
                
                // Log the activity
                $stmt = $pdo->prepare("INSERT INTO system_access_logs (user_id, activity) VALUES (?, ?)");
                $stmt->execute([$_SESSION['user_id'], "Sent delivery notification: $quantity $item_name ($brand) - Inventory reduced by $quantity units"]);
                
                // Commit transaction
                $pdo->commit();
                
                // Redirect to prevent form resubmission and show new message
                header("Location: supplier_messages.php?msg=delivery_success");
                exit;
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Database error: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Check for delivery success message in URL
if (isset($_GET['msg']) && $_GET['msg'] === 'delivery_success') {
    $message = "Delivery notification sent successfully";
    $messageType = "success";
}

// Mark message as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $message_id = (int)$_POST['message_id'];
    
    try {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND receiver_id = ?");
        $stmt->execute([$message_id, $_SESSION['user_id']]);
        
        // Redirect to prevent form resubmission
        header("Location: supplier_messages.php?msg=read");
        exit;
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Check for mark as read success message
if (isset($_GET['msg']) && $_GET['msg'] === 'read') {
    $message = "Message marked as read";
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
           u_sender.role as sender_role, 
           u_receiver.username as receiver_name
    FROM messages m
    JOIN users u_sender ON m.sender_id = u_sender.id
    JOIN users u_receiver ON m.receiver_id = u_receiver.id
    WHERE (m.sender_id = ? OR m.receiver_id = ?)
    AND NOT (
        (m.sender_id = ? AND COALESCE(m.sender_deleted, 0) = 1) OR
        (m.receiver_id = ? AND COALESCE(m.receiver_deleted, 0) = 1)
    )
    ORDER BY m.created_at DESC
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
$messages = $stmt->fetchAll();

// Get managers (for sending messages)
$stmt = $pdo->query("SELECT id, username FROM users WHERE role = 'manager'");
$managers = $stmt->fetchAll();

// Get supplier's inventory items for delivery form
$stmt = $pdo->prepare("SELECT DISTINCT item_name FROM supplier_inventory WHERE supplier_id = ? ORDER BY item_name");
$stmt->execute([$supplier_id]);
$inventory_items = $stmt->fetchAll();

// Get all inventory items with details for JavaScript
$stmt = $pdo->prepare("SELECT item_name, brand, sku, price, quantity FROM supplier_inventory WHERE supplier_id = ? ORDER BY item_name, brand");
$stmt->execute([$supplier_id]);
$inventory_details = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/supplier_messages.css">
    <style>
        body {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
        }

        .main-content {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
        }

        .container-fluid h2 {
            color: #e8f4fd;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }

        .compose-card {
            background: #16213e;
            border: 1px solid #2c3e50;
            border-radius: 15px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .compose-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #17a2b8 0%, #28a745 100%);
            border-radius: 15px 15px 0 0;
        }

        .compose-card:hover {
            transform: translateY(-3px);
            border-color: #17a2b8;
        }

        .compose-card .card-header {
            background: #2c3e50;
            color: #e8f4fd;
            border-bottom: 1px solid #34495e;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
        }

        .compose-card .card-body {
            background: #16213e;
            color: #e8f4fd;
            padding: 2rem;
        }

        .compose-form .form-floating {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .compose-form .form-floating > .form-control {
            background: #1a1a2e;
            color: #e8f4fd;
            border: 2px solid #2c3e50;
            border-radius: 12px;
            padding: 1rem 0.75rem;
            font-size: 1rem;
            margin-bottom: 1rem;
            transition: none;
        }

        .compose-form .form-floating > .form-control:focus {
            background: #1a1a2e;
            color: #e8f4fd;
            border-color: #17a2b8;
            transform: none;
        }

        .compose-form .form-floating > .form-control::placeholder {
            color: #b8c5d1;
            opacity: 0.8;
        }

        .compose-form .form-floating > label {
            color: #e8f4fd;
            font-weight: 600;
            padding: 0.75rem;
        }

        .compose-form .form-floating > .form-control:focus ~ label,
        .compose-form .form-floating > .form-control:not(:placeholder-shown) ~ label {
            color: #17a2b8;
            transform: scale(0.85) translateY(-0.5rem) translateX(0.15rem);
            transition: none;
        }

        .compose-form .form-select {
            background: #1a1a2e;
            color: #e8f4fd;
            border: 2px solid #2c3e50;
            border-radius: 12px;
            padding: 1rem 0.75rem;
            font-size: 1rem;
            margin-bottom: 1rem;
            transition: none;
        }

        .compose-form .form-select:focus {
            background: #1a1a2e;
            color: #e8f4fd;
            border-color: #17a2b8;
            transform: none;
        }

        .compose-form textarea {
            resize: vertical;
            min-height: 120px;
            font-family: inherit;
            line-height: 1.5;
            padding: 1rem 0.75rem 1rem 0.75rem;
        }

        /* Fix all textareas to have proper bottom spacing */
        textarea.form-control {
            padding: 2rem 0.75rem 1rem 0.75rem !important;
        }

        textarea.form-control::placeholder {
            padding-bottom: 1rem;
        }

        .compose-form .btn-send {
            background: linear-gradient(135deg, #17a2b8, #138496);
            border: none;
            color: #ffffff;
            border-radius: 12px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .compose-form .btn-send:hover {
            background: linear-gradient(135deg, #138496, #0c6674);
            transform: translateY(-2px);
        }

        .compose-form .btn-send:active {
            transform: translateY(0);
        }

        .nav-pills .nav-link {
            background: #1a1a2e;
            color: #e8f4fd;
            border: 2px solid #2c3e50;
            border-radius: 10px;
            margin: 0 3px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .compose-card .nav-pills .nav-link:hover {
            background: #2c3e50;
            color: #e8f4fd;
            border-color: #17a2b8;
            transform: translateY(-2px);
        }

        .compose-card .nav-pills .nav-link.active {
            background: linear-gradient(135deg, #17a2b8, #28a745);
            color: #ffffff;
            border-color: #17a2b8;
        }

        /* Delivery Form Styling - Midnight Express Theme */
        .delivery-form .form-floating {
            margin-bottom: 1.5rem;
        }

        .delivery-form .form-floating > .form-control {
            background: #1a1a2e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            border-radius: 8px;
            padding: 3rem 0.75rem 1rem 0.75rem;
            transition: none;
        }

        .delivery-form textarea.form-control {
            padding: 3rem 0.75rem 2rem 0.75rem !important;
        }

        .delivery-form .form-floating > .form-control:focus {
            background: #1a1a2e;
            color: #e8f4fd;
            border-color: #17a2b8;
            transform: none;
        }

        .delivery-form .form-floating > .form-control::placeholder {
            color: #b8c5d1;
        }

        .delivery-form .form-floating > label {
            color: #e8f4fd;
        }

        .delivery-form .form-select {
            background: #1a1a2e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            border-radius: 8px;
            padding: 1rem 0.75rem;
            transition: none;
        }

        .delivery-form .form-select:focus {
            background: #1a1a2e;
            color: #e8f4fd;
            border-color: #17a2b8;
            transform: none;
        }

        .delivery-form .form-select:disabled {
            background: #1a1a2e;
            color: #6c757d;
            border-color: #34495e;
            opacity: 0.7;
        }

        /* Auto-filled fields styling - Midnight Express Theme */
        .delivery-form .form-control[readonly] {
            background: #16213e !important;
            color: #e8f4fd !important;
            border-color: #2c3e50 !important;
        }

        .delivery-form .form-control[readonly]:focus {
            background: #16213e !important;
            color: #e8f4fd !important;
            border-color: #17a2b8 !important;
        }

        /* Specific styling for SKU, Available Quantity, Unit Price, and Total Price */
        #sku,
        #available_quantity,
        #price,
        #total_price {
            background: #16213e !important;
            color: #e8f4fd !important;
            border-color: #2c3e50 !important;
        }

        #sku:focus,
        #available_quantity:focus,
        #price:focus,
        #total_price:focus {
            background: #16213e !important;
            color: #e8f4fd !important;
            border-color: #17a2b8 !important;
        }

        #sku::placeholder,
        #available_quantity::placeholder,
        #price::placeholder,
        #total_price::placeholder {
            color: #b8c5d1 !important;
        }

        /* Enhanced search results */
        #item_search_results {
            background: #1a1a2e;
            border: 1px solid #2c3e50;
            border-radius: 8px;
        }

        #item_search_results .list-group-item {
            background: #1a1a2e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            transition: all 0.3s ease;
        }

        #item_search_results .list-group-item:hover {
            background: #2c3e50;
            color: #e8f4fd;
            border-color: #17a2b8;
        }

        .messages-card {
            background: #16213e;
            border: 1px solid #2c3e50;
            border-radius: 15px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .messages-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #17a2b8 0%, #28a745 100%);
            border-radius: 15px 15px 0 0;
        }

        .messages-card:hover {
            transform: translateY(-2px);
            border-color: #17a2b8;
        }

        .messages-card .card-header {
            background: #2c3e50;
            color: #e8f4fd;
            border-bottom: 1px solid #34495e;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
        }

        .messages-card .card-header h5 {
            color: #e8f4fd;
            font-weight: 600;
            font-size: 1.25rem;
        }

        .messages-card .card-header i {
            color: #17a2b8;
            font-size: 1.3rem;
        }

        .messages-card .card-body {
            background: #16213e;
            color: #e8f4fd;
            padding: 0;
        }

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

        .message-item.outgoing .message-content {
            background: #16213e !important;
            color: #e8f4fd !important;
            border: 1px solid #2c3e50 !important;
        }

        .message-item.outgoing .message-content * {
            color: #e8f4fd !important;
        }

        .message-item.outgoing .message-sender strong {
            color: #e8f4fd !important;
            background-color: #16213e !important;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            border: 1px solid #2c3e50;
        }

        .message-item.outgoing .message-sender .badge {
            background: linear-gradient(135deg, #28a745, #218838) !important;
            color: #ffffff !important;
            border: 1px solid #28a745 !important;
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3) !important;
        }

        .message-item.outgoing .message-time {
            color: #b8c5d1 !important;
        }

        .message-item.outgoing .message-time i {
            color: #b8c5d1 !important;
        }

        .message-checkbox {
            position: absolute;
            top: 1rem;
            right: 1rem;
            z-index: 10;
        }

        .message-avatar {
            flex-shrink: 0;
            margin-top: 0.25rem;
        }

        .message-avatar .avatar {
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

        .message-avatar .avatar.incoming {
            background: linear-gradient(135deg, #17a2b8, #138496);
        }

        .message-avatar .avatar.outgoing {
            background: linear-gradient(135deg, #6c757d, #5a6268);
        }

        .message-content-wrapper {
            flex: 1;
            min-width: 0;
        }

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

        /* Ensure "You" text follows midnight express theme */
        .message-sender * {
            color: #e8f4fd !important;
            background-color: #16213e !important;
        }

        .message-sender .badge {
            color: #ffffff !important;
            background: linear-gradient(135deg, #28a745, #218838) !important;
            border: 1px solid #28a745 !important;
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3) !important;
        }

        /* Midnight express backgrounds for all sender elements */
        .message-sender,
        .message-sender strong,
        .message-sender span {
            background-color: #16213e !important;
        }

        .message-sender strong {
            background-color: #16213e !important;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            border: 1px solid #2c3e50;
        }

        .message-header strong {
            color:rgb(0, 145, 255) !important;
            font-size: 1rem;
            font-weight: 600;
        }

        .message-time {
            color: #b8c5d1 !important;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        /* Ensure all message elements follow midnight express theme */
        .message-item * {
            color: inherit;
        }

        .message-item strong {
            color:rgb(0, 145, 255) !important;
        }

        .message-item small {
            color: #b8c5d1 !important;
        }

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

        /* Ensure all message text follows midnight express theme */
        .message-content * {
            color: #e8f4fd !important;
        }

        .message-content p {
            color: #e8f4fd !important;
            margin-bottom: 0.5rem;
        }

        .message-content br + * {
            color: #e8f4fd !important;
        }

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

        .badge {
            font-size: 0.8rem;
            padding: 0.5rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .badge.bg-primary {
            background: #007bff !important;
            color: #ffffff !important;
        }

        .badge.bg-info {
            background: #17a2b8 !important;
            color: #ffffff !important;
        }

        .badge.bg-success {
            background: #28a745 !important;
            color: #ffffff !important;
        }

        /* Enhanced role badges for midnight express theme */
        .message-sender .badge.bg-info {
            background: linear-gradient(135deg, #17a2b8, #138496) !important;
            color:rgb(255, 255, 255) !important;
            border: 1px solid #17a2b8;
            box-shadow: 0 2px 4px rgba(23, 162, 184, 0.3);
        }

        .message-sender .badge.bg-success {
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

        .text-muted {
            color: #b8c5d1 !important;
        }

        /* Ensure ALL elements follow midnight express theme */
        .messages-card * {
            color: inherit;
        }

        .messages-card .text-muted {
            color: #b8c5d1 !important;
        }

        .messages-card .badge {
            color: #ffffff !important;
        }

        .messages-card .btn {
            color: inherit;
        }

        .messages-card .btn-outline-secondary {
            color: #6c757d !important;
            border-color: #6c757d !important;
        }

        .messages-card .btn-outline-secondary:hover {
            color: #ffffff !important;
            background-color: #6c757d !important;
            border-color: #6c757d !important;
        }

        .messages-card .btn-outline-success {
            color: #28a745 !important;
            border-color: #28a745 !important;
        }

        .messages-card .btn-outline-success:hover {
            color: #ffffff !important;
            background-color: #28a745 !important;
            border-color: #28a745 !important;
        }

        /* Ensure form elements in messages card follow theme */
        .messages-card .form-check-input {
            background-color: #1a1a2e;
            border-color: #2c3e50;
        }

        .messages-card .form-check-input:checked {
            background-color: #17a2b8;
            border-color: #17a2b8;
        }

        .messages-card .form-check-input:focus {
            box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
        }

        /* Ensure all text in message list follows theme */
        .message-list * {
            color: inherit;
        }

        .message-list .text-muted {
            color: #b8c5d1 !important;
        }

        .message-list strong {
            color: #e8f4fd !important;
        }

        .message-list small {
            color: #b8c5d1 !important;
        }

        .modal-content {
            background: #16213e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            border-radius: 15px;
        }

        .modal-header {
            background: #2c3e50;
            color: #e8f4fd;
            border-bottom: 1px solid #34495e;
            border-radius: 15px 15px 0 0;
        }

        .modal-header.bg-warning {
            background: #ffc107 !important;
            color: #000000 !important;
        }

        .modal-header.bg-danger {
            background: #dc3545 !important;
            color: #ffffff !important;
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

        .list-group-item {
            background: #1a1a2e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            transition: all 0.3s ease;
        }

        .list-group-item:hover {
            background: #2c3e50;
            color: #e8f4fd;
            border-color: #17a2b8;
        }

        .list-group-item-action {
            cursor: pointer;
        }

        .form-check-input:checked {
            background-color: #17a2b8;
            border-color: #17a2b8;
        }

        .form-check-input:focus {
            box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
        }

        /* Custom scrollbar for message list */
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

        /* Search results styling */
        #item_search_results {
            background: #1a1a2e;
            border: 1px solid #2c3e50;
            border-radius: 8px;
        }

        #item_search_results .list-group-item {
            background: #1a1a2e;
            color: #e8f4fd;
            border: none;
            border-bottom: 1px solid #2c3e50;
        }

        #item_search_results .list-group-item:last-child {
            border-bottom: none;
        }

        #item_search_results .list-group-item:hover {
            background: #2c3e50;
            color: #e8f4fd;
        }

        /* Input styling for auto-filled fields - Midnight Express Theme */
        .form-control[readonly] {
            background-color: #16213e !important;
            color: #e8f4fd !important;
            border-color: #2c3e50 !important;
        }

        /* Ensure ALL form elements follow midnight express theme */
        .compose-card *,
        .delivery-form * {
            color: inherit;
        }

        .compose-card .text-muted,
        .delivery-form .text-muted {
            color: #b8c5d1 !important;
        }

        .compose-card small,
        .delivery-form small {
            color: #b8c5d1 !important;
        }

        /* Ensure character counter follows theme */
        .compose-card .text-muted span {
            color: #e8f4fd !important;
        }

        /* Animation for cards */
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

        .compose-card, .messages-card {
            animation: fadeInUp 0.6s ease-out;
        }

        .compose-card {
            animation-delay: 0.1s;
        }

        .messages-card {
            animation-delay: 0.2s;
        }

        .btn {
            border-radius: 8px;
            font-weight: 500;
            padding: 0.5rem 1.25rem;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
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

        .btn-success {
            background: #28a745;
            border: none;
            color: #ffffff;
        }

        .btn-success:hover {
            background: #218838;
            color: #ffffff;
        }

        .btn-outline-secondary {
            background: transparent;
            color: #6c757d;
            border: 1px solid #6c757d;
        }

        .btn-outline-secondary:hover {
            background: #6c757d;
            color: #ffffff;
            border-color: #6c757d;
        }

        .btn-outline-success {
            background: transparent;
            color: #28a745;
            border: 1px solid #28a745;
        }

        .btn-outline-success:hover {
            background: #28a745;
            color: #ffffff;
            border-color: #28a745;
        }

        .btn-outline-warning {
            background: transparent;
            color: #ffc107;
            border: 1px solid #ffc107;
        }

        .btn-outline-warning:hover {
            background: #ffc107;
            color: #000000;
            border-color: #ffc107;
        }

        .btn-outline-danger {
            background: transparent;
            color: #dc3545;
            border: 1px solid #dc3545;
        }

        .btn-outline-danger:hover {
            background: #dc3545;
            color: #ffffff;
            border-color: #dc3545;
        }

        .btn-warning {
            background: #ffc107;
            border: none;
            color: #000000;
        }

        .btn-warning:hover {
            background: #e0a800;
            color: #000000;
        }

        .btn-danger {
            background: #dc3545;
            border: none;
            color: #ffffff;
        }

        .btn-danger:hover {
            background: #c82333;
            color: #ffffff;
        }

        .btn-secondary {
            background: #6c757d;
            border: none;
            color: #ffffff;
        }

        .btn-secondary:hover {
            background: #5a6268;
            color: #ffffff;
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
                <div class="row mt-4">
                    <div class="col-12">
                        <h2>Messages</h2>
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
                        <div class="card compose-card">
                            <div class="card-header">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-chat-dots me-2"></i>
                                    <h5 class="card-title mb-0">Compose Message</h5>
                                </div>
                                <ul class="nav nav-pills nav-fill mt-3" id="messagesTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="compose-tab" data-bs-toggle="tab" data-bs-target="#compose" type="button" role="tab" aria-controls="compose" aria-selected="true">
                                            <i class="bi bi-envelope me-1"></i>Message
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="delivery-tab" data-bs-toggle="tab" data-bs-target="#delivery" type="button" role="tab" aria-controls="delivery" aria-selected="false">
                                            <i class="bi bi-truck me-1"></i>Delivery
                                        </button>
                                    </li>
                                </ul>
                            </div>
                            <div class="card-body">
                                <div class="tab-content" id="messagesTabsContent">
                                    <div class="tab-pane fade show active" id="compose" role="tabpanel" aria-labelledby="compose-tab">
                                        <form action="" method="POST" class="compose-form">
                                            <div class="form-floating mb-3">
                                                <select class="form-select" id="receiver_id" name="receiver_id" required>
                                                    <option value="">Select Manager</option>
                                                    <?php foreach ($managers as $manager): ?>
                                                        <option value="<?php echo $manager['id']; ?>">
                                                            <?php echo htmlspecialchars($manager['username']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <label for="receiver_id"><i class="bi bi-person me-1"></i>To:</label>
                                            </div>
                                            <div class="form-floating mb-3">
                                                <textarea class="form-control" id="message" name="message" style="height: 120px;" maxlength="200" required placeholder="Type your message here..."></textarea>
                                                <label for="message"><i class="bi bi-chat-text me-1"></i>Message:</label>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <small class="text-muted">
                                                    <span id="charCount">0</span>/200 characters
                                                </small>
                                                <button type="submit" name="send_message" class="btn btn-primary btn-send">
                                                    <i class="bi bi-send me-1"></i>Send Message
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="tab-pane fade" id="delivery" role="tabpanel" aria-labelledby="delivery-tab">
                                        <form action="" method="POST" class="delivery-form">
                                            <div class="form-floating mb-3" style="padding:8px">
                                                <select class="form-select" id="delivery_receiver_id" name="receiver_id" required>
                                                    <option value="">Select Manager</option>
                                                    <?php foreach ($managers as $manager): ?>
                                                        <option value="<?php echo $manager['id']; ?>">
                                                            <?php echo htmlspecialchars($manager['username']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <label for="delivery_receiver_id"><i class="bi bi-person me-1"></i>To:</label>
                                            </div>
                                            <div class="form-floating mb-3 position-relative">
                                                <!-- Searchable input using datalist for easier item lookup -->
                                                <input list="inventory_items_list" class="form-control" id="item_name" name="item_name" placeholder="Search items..." autocomplete="off" required>
                                                <datalist id="inventory_items_list">
                                                    <?php foreach ($inventory_items as $item): ?>
                                                        <option value="<?php echo htmlspecialchars($item['item_name']); ?>"></option>
                                                    <?php endforeach; ?>
                                                </datalist>
                                                <!-- Search results (populated by JS) -->
                                                <div id="item_search_results" class="list-group" style="position:absolute; top:100%; left:0; right:0; z-index:1000;
                                                    max-height:220px; overflow:auto; display:none;"></div>
                                                <label for="item_name"><i class="bi bi-box me-1"></i>Search Item:</label>
                                            </div>
                                            <div class="form-floating mb-3" style="padding:8px">
                                                <select class="form-select" id="brand" name="brand" required disabled>
                                                    <option value="">Select Brand</option>
                                                </select>
                                                <label for="brand"><i class="bi bi-building me-1"></i>Brand:</label>
                                            </div>
                                            <div class="form-floating mb-3">
                                                <input type="text" class="form-control" id="sku" name="sku" required placeholder="SKU will be auto-filled" readonly>
                                                <label for="sku"><i class="bi bi-upc-scan me-1"></i>SKU:</label>
                                            </div>
                                            <div class="form-floating mb-3">
                                                <input type="number" class="form-control" id="available_quantity" name="available_quantity" readonly placeholder="Available quantity will be shown here">
                                                <label for="available_quantity"><i class="bi bi-box-seam me-1"></i>Available Quantity:</label>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-floating mb-3">
                                                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" required placeholder="Enter quantity">
                                                        <label for="quantity"><i class="bi bi-hash me-1"></i>Quantity:</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-floating mb-3">
                                                        <input type="number" class="form-control" id="price" name="price" min="0.01" step="0.01" required placeholder="Price will be auto-filled" readonly>
                                                        <label for="price"><i class="bi bi-currency-dollar me-1"></i>Unit Price (₱):</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-floating mb-3">
                                                <input type="text" class="form-control" id="total_price" name="total_price" readonly placeholder="Total price will be calculated automatically">
                                                <label for="total_price"><i class="bi bi-calculator me-1"></i>Total Price (₱):</label>
                                            </div>
                                            <div class="form-floating mb-3">
                                                <input type="date" class="form-control" id="delivery_date" name="delivery_date" required>
                                                <label for="delivery_date"><i class="bi bi-calendar-event me-1"></i>Delivery Date:</label>
                                            </div>
                                            <button type="submit" name="send_delivery" class="btn btn-success btn-send">
                                                <i class="bi bi-truck me-1"></i>Send Delivery Notification
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-8">
                        <div class="card messages-card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-chat-square-text me-2"></i>
                                        <h5 class="card-title mb-0">Message History</h5>
                                        <span class="badge bg-primary ms-2"><?php echo count($messages); ?> messages</span>
                                    </div>
                                    <?php if (count($messages) > 0): ?>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-outline-warning btn-sm" id="selectMessagesBtn" onclick="toggleMessageSelection()">
                                                <i class="bi bi-check-square me-1"></i> Select
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" id="deleteSelectedBtn" data-bs-toggle="modal" data-bs-target="#deleteSelectedModal" style="display: none;">
                                                <i class="bi bi-trash me-1"></i> Delete Selected
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteAllModal">
                                                <i class="bi bi-trash-fill me-1"></i> Delete All
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="message-list">
                                    <?php if (count($messages) > 0): ?>
                                        <?php foreach ($messages as $msg): ?>
                                            <?php 
                                            $isIncoming = $msg['receiver_id'] == $_SESSION['user_id'];
                                            ?>
                                            <div class="message-item <?php echo $isIncoming ? 'incoming' : 'outgoing'; ?> <?php echo $msg['is_read'] ? '' : 'unread'; ?>">
                                                <div class="message-checkbox" style="display: none;">
                                                    <input type="checkbox" class="form-check-input message-checkbox-input" value="<?php echo $msg['id']; ?>" id="msg_<?php echo $msg['id']; ?>">
                                                </div>
                                                <div class="message-avatar">
                                                    <?php if ($isIncoming): ?>
                                                        <div class="avatar incoming">
                                                            <i class="bi bi-person-fill"></i>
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
                                                                <strong><?php echo htmlspecialchars($msg['sender_name']); ?></strong>
                                                                <span class="badge bg-info">Manager</span>
                                                            <?php else: ?>
                                                                <strong>You</strong>
                                                                <span class="badge bg-success">Supplier</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="message-time">
                                                            <i class="bi bi-clock me-1"></i>
                                                            <?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?>
                                                        </div>
                                                    </div>
                                                    <div class="message-content">
                                                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                                    </div>
                                                    <div class="message-actions">
                                                        <?php if ($isIncoming && !$msg['is_read']): ?>
                                                            <form action="" method="POST" class="d-inline">
                                                                <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                                                <button type="submit" name="mark_read" class="btn btn-sm" style="background: #6c757d; color: #ffffff; border: none; border-radius: 6px;">
                                                                    <i class="bi bi-check-circle me-1"></i> Mark as Read
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                        <?php if ($isIncoming && $msg['sender_role'] === 'manager'): ?>
                                                            <button type="button" class="btn btn-sm reply-btn" 
                                                                    data-sender-id="<?php echo $msg['sender_id']; ?>" 
                                                                    data-sender-name="<?php echo htmlspecialchars($msg['sender_name']); ?>"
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
                                            <p class="empty-message">Start a conversation by composing a message to a manager.</p>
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

    <!-- Delete Selected Messages Modal -->
    <div class="modal fade" id="deleteSelectedModal" tabindex="-1" aria-labelledby="deleteSelectedModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="deleteSelectedModalLabel">
                        <i class="bi bi-exclamation-triangle"></i> Delete Selected Messages
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info" role="alert">
                        <i class="bi bi-info-circle-fill"></i>
                        <strong>Selected messages will be permanently deleted!</strong>
                    </div>
                    <p>Are you sure you want to delete the <strong><span id="selectedCount">0</span> selected message(s)</strong>?</p>
                    <p class="text-warning"><strong>This action cannot be undone!</strong></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form action="" method="POST" class="d-inline" id="deleteSelectedForm">
                        <div id="selectedMessagesInputs"></div>
                        <button type="submit" name="delete_selected_messages" class="btn btn-warning">
                            <i class="bi bi-trash"></i> Yes, Delete Selected Messages
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete All Messages Modal -->
    <div class="modal fade" id="deleteAllModal" tabindex="-1" aria-labelledby="deleteAllModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteAllModalLabel">
                        <i class="bi bi-exclamation-triangle"></i> Warning: Delete All Messages
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <strong>This action cannot be undone!</strong>
                    </div>
                    <p>Are you sure you want to delete <strong>all messages</strong>? This will permanently remove:</p>
                    <ul>
                        <li>All messages you have sent</li>
                        <li>All messages you have received</li>
                        <li>All message history and timestamps</li>
                    </ul>
                    <p class="text-danger"><strong>This action is irreversible!</strong></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form action="" method="POST" class="d-inline">
                        <button type="submit" name="delete_all_messages" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Yes, Delete All Messages
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/supplier_messages.js"></script>
    <script>
        let selectionMode = false;

        function toggleMessageSelection() {
            selectionMode = !selectionMode;
            const checkboxes = document.querySelectorAll('.message-checkbox');
            const selectBtn = document.getElementById('selectMessagesBtn');
            const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');
            
            if (selectionMode) {
                checkboxes.forEach(checkbox => checkbox.style.display = 'block');
                selectBtn.innerHTML = '<i class="bi bi-x-square"></i> Cancel Selection';
                selectBtn.className = 'btn btn-secondary btn-sm';
            } else {
                checkboxes.forEach(checkbox => {
                    checkbox.style.display = 'none';
                    const input = checkbox.querySelector('input');
                    if (input) input.checked = false;
                });
                selectBtn.innerHTML = '<i class="bi bi-check-square"></i> Select Messages';
                selectBtn.className = 'btn btn-warning btn-sm';
                deleteSelectedBtn.style.display = 'none';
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
            const replyButtons = document.querySelectorAll('.reply-btn');
            const receiverSelect = document.getElementById('receiver_id');
            const messageTextarea = document.getElementById('message');

            replyButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const senderId = this.getAttribute('data-sender-id');

                    // Set the receiver in the compose form
                    receiverSelect.value = senderId;

                    // Focus on the message textarea
                    messageTextarea.focus();

                    // Clear the message textarea
                    messageTextarea.value = '';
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

            // Inventory data for JavaScript
            const inventoryData = <?php echo json_encode($inventory_details); ?>;
            // Helper to escape HTML
            function escapeHtml(str) {
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            // Search UI elements
            const itemSearchResults = document.getElementById('item_search_results');
            
            // Auto-calculate total price for delivery form
            const quantityInput = document.getElementById('quantity');
            const priceInput = document.getElementById('price');
            const totalPriceInput = document.getElementById('total_price');
            const itemNameSelect = document.getElementById('item_name');
            const brandSelect = document.getElementById('brand');
            const skuInput = document.getElementById('sku');
            const availableQuantityInput = document.getElementById('available_quantity');

            function calculateTotalPrice() {
                const quantity = parseFloat(quantityInput.value) || 0;
                const price = parseFloat(priceInput.value) || 0;
                const total = quantity * price;
                
                if (total > 0) {
                    totalPriceInput.value = total.toFixed(2);
                    totalPriceInput.style.backgroundColor = '#d4edda';
                    totalPriceInput.style.color = '#155724';
                } else {
                    totalPriceInput.value = '';
                    totalPriceInput.style.backgroundColor = '';
                    totalPriceInput.style.color = '';
                }
            }

            function updateBrandDropdown() {
                const selectedItem = itemNameSelect.value;
                brandSelect.innerHTML = '<option value="">Select Brand</option>';
                
                if (selectedItem) {
                    // Get unique brands for selected item
                    const brands = [...new Set(
                        inventoryData
                            .filter(item => item.item_name === selectedItem)
                            .map(item => item.brand)
                    )];
                    
                    brands.forEach(brand => {
                        const option = document.createElement('option');
                        option.value = brand;
                        option.textContent = brand;
                        brandSelect.appendChild(option);
                    });
                    
                    brandSelect.disabled = false;
                } else {
                    brandSelect.disabled = true;
                    skuInput.value = '';
                    priceInput.value = '';
                    calculateTotalPrice();
                }
            }

            // Render search results under the input (show brands and allow selecting a specific brand/item combo)
            function renderSearchResults(query) {
                const q = (query || '').toLowerCase().trim();
                if (!q) {
                    itemSearchResults.style.display = 'none';
                    itemSearchResults.innerHTML = '';
                    return;
                }

                // Find matching inventory rows by item_name or sku or brand
                const matches = inventoryData.filter(it =>
                    it.item_name.toLowerCase().includes(q) ||
                    it.brand.toLowerCase().includes(q) ||
                    it.sku.toLowerCase().includes(q)
                );

                if (matches.length === 0) {
                    itemSearchResults.style.display = 'none';
                    itemSearchResults.innerHTML = '';
                    return;
                }

                // Create list items (unique item_name + brand combos)
                const seen = new Set();
                itemSearchResults.innerHTML = '';
                matches.forEach(m => {
                    const key = m.item_name + '||' + m.brand;
                    if (seen.has(key)) return;
                    seen.add(key);

                    const a = document.createElement('button');
                    a.type = 'button';
                    a.className = 'list-group-item list-group-item-action';
                    a.innerHTML = '<strong>' + escapeHtml(m.item_name) + '</strong>' +
                                  ' <small class="text-muted">(' + escapeHtml(m.brand) + ' — SKU: ' + escapeHtml(m.sku) + ')</small>' +
                                  '<div class="small text-info">Available: ' + escapeHtml(m.quantity) + ' — ₱' + parseFloat(m.price).toFixed(2) + '</div>';
                    a.addEventListener('click', function() {
                        // Populate fields
                        itemNameSelect.value = m.item_name;
                        // populate brand dropdown and select this brand
                        brandSelect.innerHTML = '<option value="">Select Brand</option>';
                        const opt = document.createElement('option');
                        opt.value = m.brand;
                        opt.textContent = m.brand;
                        brandSelect.appendChild(opt);
                        brandSelect.value = m.brand;
                        brandSelect.disabled = false;

                        skuInput.value = m.sku;
                        priceInput.value = m.price;
                        availableQuantityInput.value = m.quantity;
                        skuInput.style.backgroundColor = '#d4edda';
                        skuInput.style.color = '#155724';
                        priceInput.style.backgroundColor = '#d4edda';
                        priceInput.style.color = '#155724';
                        availableQuantityInput.style.backgroundColor = '#d1ecf1';
                        availableQuantityInput.style.color = '#0c5460';
                        quantityInput.max = m.quantity;

                        calculateTotalPrice();
                        // hide results
                        itemSearchResults.style.display = 'none';
                        itemSearchResults.innerHTML = '';
                    });

                    itemSearchResults.appendChild(a);
                });

                itemSearchResults.style.display = 'block';
            }

            function updateSkuAndPrice() {
                const selectedItem = itemNameSelect.value;
                const selectedBrand = brandSelect.value;
                
                if (selectedItem && selectedBrand) {
                    // Find matching inventory item
                    const inventoryItem = inventoryData.find(item => 
                        item.item_name === selectedItem && item.brand === selectedBrand
                    );
                    
                    if (inventoryItem) {
                        skuInput.value = inventoryItem.sku;
                        priceInput.value = inventoryItem.price;
                        availableQuantityInput.value = inventoryItem.quantity;
                        
                        // Style the inputs
                        skuInput.style.backgroundColor = '#d4edda';
                        skuInput.style.color = '#155724';
                        priceInput.style.backgroundColor = '#d4edda';
                        priceInput.style.color = '#155724';
                        availableQuantityInput.style.backgroundColor = '#d1ecf1';
                        availableQuantityInput.style.color = '#0c5460';
                        
                        // Set max quantity for delivery
                        quantityInput.max = inventoryItem.quantity;
                        
                        calculateTotalPrice();
                    }
                } else {
                    skuInput.value = '';
                    priceInput.value = '';
                    availableQuantityInput.value = '';
                    skuInput.style.backgroundColor = '';
                    skuInput.style.color = '';
                    priceInput.style.backgroundColor = '';
                    priceInput.style.color = '';
                    availableQuantityInput.style.backgroundColor = '';
                    availableQuantityInput.style.color = '';
                    quantityInput.max = '';
                    calculateTotalPrice();
                }
            }

            // Event listeners
            if (itemNameSelect) {
                // For datalist/input, listen to input for live search and change for manual paste/selection
                itemNameSelect.addEventListener('input', function(e) {
                    renderSearchResults(this.value);
                });
                // run updateBrandDropdown on blur (in case user typed full item name)
                itemNameSelect.addEventListener('change', updateBrandDropdown);
                // hide results when clicking outside
                document.addEventListener('click', function(ev) {
                    if (!itemSearchResults.contains(ev.target) && ev.target !== itemNameSelect) {
                        itemSearchResults.style.display = 'none';
                    }
                });
            }
            
            if (brandSelect) {
                brandSelect.addEventListener('change', updateSkuAndPrice);
            }

            if (quantityInput && priceInput && totalPriceInput) {
                quantityInput.addEventListener('input', function() {
                    const availableQty = parseInt(availableQuantityInput.value) || 0;
                    const requestedQty = parseInt(this.value) || 0;
                    
                    if (requestedQty > availableQty) {
                        this.setCustomValidity(`Cannot deliver ${requestedQty} units. Only ${availableQty} units available.`);
                        this.style.borderColor = '#dc3545';
                        this.style.backgroundColor = '#f8d7da';
                    } else if (requestedQty <= 0) {
                        this.setCustomValidity('Quantity must be greater than 0');
                        this.style.borderColor = '#dc3545';
                        this.style.backgroundColor = '#f8d7da';
                    } else {
                        this.setCustomValidity('');
                        this.style.borderColor = '';
                        this.style.backgroundColor = '';
                    }
                    
                    calculateTotalPrice();
                });
                priceInput.addEventListener('input', calculateTotalPrice);
            }
            
            // Scroll to latest message after sending (if redirected from send)
            if (window.location.search.includes('msg=success') || window.location.search.includes('msg=delivery_success')) {
                setTimeout(function() {
                    const firstMessage = document.querySelector('.message-item');
                    if (firstMessage) {
                        firstMessage.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        // Highlight the latest message briefly
                        firstMessage.style.backgroundColor = 'rgba(40, 167, 69, 0.2)';
                        setTimeout(function() {
                            firstMessage.style.backgroundColor = '';
                        }, 2000);
                    }
                    // Also scroll the message list container to top
                    const messageList = document.querySelector('.message-list');
                    if (messageList) {
                        messageList.scrollTop = 0;
                    }
                }, 100);
            }
        });
    </script>
</body>
</html>
