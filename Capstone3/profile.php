<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireManager();

$error = '';
$success = '';

// Handle AJAX request for user data
if (isset($_GET['get_user'])) {
    $user_id = (int)$_GET['get_user'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode($user_data);
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'create') {
            // Create new user
            $username = sanitizeInput($_POST['username']);
            $email = sanitizeInput($_POST['email']);
            $password = $_POST['password'];
            $role = sanitizeInput($_POST['role']);
            $company = sanitizeInput($_POST['company']);
            $contact_name = capitalizeWords(sanitizeInput($_POST['contact_name']));
            $phone = sanitizeInput($_POST['phone']);

            // Validate input
            if (empty($username) || empty($email) || empty($password) || empty($role)) {
                $error = "Please fill in all required fields";
            } elseif (strlen($password) < 6) {
                $error = "Password must be at least 6 characters long";
            } elseif (preg_match('/^\d+$/', $password)) {
                $error = "Password cannot be numbers only; include letters or symbols.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address";
            } else {
                try {
                    // Check if username or email already exists
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
                    $stmt->execute([$username, $email]);
                    $count = $stmt->fetchColumn();

                    if ($count > 0) {
                        $error = "Username or email already exists";
                    } else {
                        // Hash password
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                        // Insert new user
                        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, company_name, contact_name, phone) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$username, $email, $hashed_password, $role, $company, $contact_name, $phone]);

                        // If user is a supplier, add to suppliers table
                        if ($role === 'supplier') {
                            $user_id = $pdo->lastInsertId();
                            $stmt = $pdo->prepare("INSERT INTO suppliers (user_id, company_name, contact_name, email, phone) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$user_id, $company, $contact_name, $email, $phone]);
                        }

                        $success = "Account created successfully!";
                    }
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif ($action === 'edit') {
            // Edit existing user
            $user_id = (int)$_POST['user_id'];
            $username = sanitizeInput($_POST['username']);
            $email = sanitizeInput($_POST['email']);
            $role = sanitizeInput($_POST['role']);
            $company = sanitizeInput($_POST['company']);
            $contact_name = capitalizeWords(sanitizeInput($_POST['contact_name']));
            $phone = sanitizeInput($_POST['phone']);
            $change_password = isset($_POST['change_password']) && $_POST['change_password'] === '1';
            $new_password = $_POST['new_password'] ?? '';

            // Validate input
            if (empty($username) || empty($email) || empty($role)) {
                $error = "Please fill in all required fields";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address";
            } elseif ($change_password && strlen($new_password) < 6) {
                $error = "New password must be at least 6 characters long";
            } elseif ($change_password && preg_match('/^\d+$/', $new_password)) {
                $error = "New password cannot be numbers only; include letters or symbols.";
            } else {
                try {
                    // Check if username or email already exists (excluding current user)
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?) AND id != ?");
                    $stmt->execute([$username, $email, $user_id]);
                    $count = $stmt->fetchColumn();

                    if ($count > 0) {
                        $error = "Username or email already exists";
                    } else {
                        // Update user
                        if ($change_password) {
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ?, role = ?, company_name = ?, contact_name = ?, phone = ? WHERE id = ?");
                            $stmt->execute([$username, $email, $hashed_password, $role, $company, $contact_name, $phone, $user_id]);
                        } else {
                            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, role = ?, company_name = ?, contact_name = ?, phone = ? WHERE id = ?");
                            $stmt->execute([$username, $email, $role, $company, $contact_name, $phone, $user_id]);
                        }

                        // Update suppliers table if role is supplier
                        if ($role === 'supplier') {
                            // Check if supplier already exists
                            $stmt = $pdo->prepare("SELECT id FROM suppliers WHERE user_id = ?");
                            $stmt->execute([$user_id]);
                            $existing_supplier = $stmt->fetch();
                            
                            if ($existing_supplier) {
                                // Update existing supplier
                                $stmt = $pdo->prepare("UPDATE suppliers SET company_name = ?, contact_name = ?, email = ?, phone = ? WHERE user_id = ?");
                                $stmt->execute([$company, $contact_name, $email, $phone, $user_id]);
                            } else {
                                // Insert new supplier
                                $stmt = $pdo->prepare("INSERT INTO suppliers (user_id, company_name, contact_name, email, phone) VALUES (?, ?, ?, ?, ?)");
                                $stmt->execute([$user_id, $company, $contact_name, $email, $phone]);
                            }
                        } else {
                            // If role changed from supplier to manager, remove from suppliers table
                            $stmt = $pdo->prepare("DELETE FROM suppliers WHERE user_id = ?");
                            $stmt->execute([$user_id]);
                        }

                        $success = "Account updated successfully!";
                    }
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif ($action === 'delete') {
            // Delete user
            $user_id = (int)$_POST['user_id'];

            try {
                // Don't allow deleting the current user
                if ($user_id == $_SESSION['user_id']) {
                    $error = "You cannot delete your own account";
                } else {
                    // Delete from suppliers first (if exists)
                    $stmt = $pdo->prepare("DELETE FROM suppliers WHERE user_id = ?");
                    $stmt->execute([$user_id]);

                    // Delete from users
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);

                    $success = "Account deleted successfully!";
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Get all users and separate by role
$stmt = $pdo->query("SELECT * FROM users ORDER BY username ASC");
$allUsers = $stmt->fetchAll();

$managers = array_filter($allUsers, function($user) {
    return $user['role'] === 'manager';
});

$suppliers = array_filter($allUsers, function($user) {
    return $user['role'] === 'supplier';
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/profile.css">
    <style>
        body {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
        }
        
        .main-content {
            background: #1a1a2e !important;
        }
        
        .profile-container {
            background: #16213e !important;
            color: #e8f4fd !important;
            border: 1px solid #2c3e50 !important;
            border-radius: 15px !important;
            padding: 2rem;
        }
        
        .table {
            background: #1a1a2e !important;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #2c3e50;
        }
        
        .table thead th {
            background: #1a1a2e !important;
            border: none;
            color: #e8f4fd !important;
            font-weight: 600;
            padding: 1rem 0.75rem;
            border-bottom: 2px solid #2c3e50;
        }
        
        .table tbody td {
            border: none;
            color: #e8f4fd !important;
            vertical-align: middle;
            padding: 0.75rem;
            border-bottom: 1px solid #2c3e50;
        }
        
        .table tbody tr:hover {
            background: #16213e !important;
        }
        
        .btn-custom {
            border-radius: 8px;
            padding: 0.5rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }
        
        .btn-primary-custom {
            background: #17a2b8 !important;
            color: #ffffff !important;
        }
        
        .btn-primary-custom:hover {
            background: #138496 !important;
            color: #ffffff !important;
            transform: translateY(-1px);
        }
        
        .btn-success-custom {
            background: #28a745 !important;
            color: #ffffff !important;
        }
        
        .btn-success-custom:hover {
            background: #218838 !important;
            color: #ffffff !important;
            transform: translateY(-1px);
        }
        
        .btn-warning-custom {
            background: #ffc107 !important;
            color: #000000 !important;
        }
        
        .btn-warning-custom:hover {
            background: #e0a800 !important;
            color: #000000 !important;
            transform: translateY(-1px);
        }
        
        .btn-danger-custom {
            background: #dc3545 !important;
            color: #ffffff !important;
        }
        
        .btn-danger-custom:hover {
            background: #c82333 !important;
            color: #ffffff !important;
            transform: translateY(-1px);
        }
        
        .modal-content {
            background: #16213e !important;
            color: #e8f4fd !important;
            border: 1px solid #2c3e50 !important;
            border-radius: 15px !important;
        }
        
        .modal-header {
            background: #16213e !important;
            border-bottom: 1px solid #2c3e50 !important;
            color: #e8f4fd !important;
        }
        
        .modal-body .form-control {
            background: #1a1a2e !important;
            border: 1px solid #2c3e50 !important;
            color: #e8f4fd !important;
            border-radius: 8px;
        }
        
        .modal-body .form-control:focus {
            background: #1a1a2e !important;
            border-color: #17a2b8 !important;
            color: #e8f4fd !important;
            box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
        }
        
        .modal-body .form-label {
            color: #e8f4fd !important;
        }
        
        .modal-body .form-check-label {
            color: #e8f4fd !important;
        }
        
        .modal-footer {
            background: #16213e !important;
            border-top: 1px solid #2c3e50 !important;
        }
        
        .role-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .role-manager {
            background: #17a2b8 !important;
            color: #ffffff !important;
            border: 1px solid #17a2b8;
        }
        
        .role-supplier {
            background: #28a745 !important;
            color: #ffffff !important;
            border: 1px solid #28a745;
        }
        
        /* Nav tabs styling */
        .nav-tabs {
            border-bottom: 2px solid #2c3e50;
        }
        
        .nav-tabs .nav-link {
            background: #1a1a2e;
            color: #b8c5d1;
            border: 1px solid #2c3e50;
            border-radius: 8px 8px 0 0;
            margin-right: 5px;
        }
        
        .nav-tabs .nav-link.active {
            background: #16213e;
            color: #e8f4fd;
            border-color: #2c3e50 #2c3e50 #16213e;
        }
        
        .nav-tabs .nav-link:hover {
            background: #16213e;
            color: #e8f4fd;
            border-color: #2c3e50;
        }
        
        /* Alert styling */
        .alert {
            border-radius: 10px;
            border: 1px solid #2c3e50;
        }
        
        .alert-danger {
            background: #16213e;
            color: #dc3545;
            border-color: #dc3545;
        }
        
        .alert-success {
            background: #16213e;
            color: #28a745;
            border-color: #28a745;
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
        
        /* Text muted styling */
        .text-muted {
            color: #b8c5d1 !important;
        }
        
        /* Button group styling */
        .btn-group .btn {
            margin-right: 5px;
        }
        
        .btn-group .btn:last-child {
            margin-right: 0;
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

            <div class="container-fluid mt-4">
                <div class="profile-container">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <div class="d-flex align-items-center mb-2">
                                <div class="me-3">
                                    <div style="width: 50px; height: 50px; background: #2c3e50; border-radius: 15px; display: flex; align-items: center; justify-content: center;">
                                        <i class="bi bi-people-fill" style="font-size: 1.5rem; color: #e8f4fd;"></i>
                                    </div>
                                </div>
                                <div>
                                    <h2 class="mb-1" style="color: #e8f4fd;">User Management</h2>
                                    <p class="mb-0" style="color: #b8c5d1;">View and manage manager and supplier accounts separately</p>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-custom btn-primary-custom" data-bs-toggle="modal" data-bs-target="#createUserModal">
                            <i class="bi bi-person-plus me-2"></i>Add New User
                        </button>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle me-2"></i><?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- User Type Tabs -->
                    <ul class="nav nav-tabs mb-4" id="userTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="managers-tab" data-bs-toggle="tab" data-bs-target="#managers" type="button" role="tab" aria-controls="managers" aria-selected="true">
                                <i class="bi bi-shield-check me-2"></i>Managers (<?php echo count($managers); ?>)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="suppliers-tab" data-bs-toggle="tab" data-bs-target="#suppliers" type="button" role="tab" aria-controls="suppliers" aria-selected="false">
                                <i class="bi bi-truck me-2"></i>Suppliers (<?php echo count($suppliers); ?>)
                            </button>
                        </li>
                    </ul>

                    <!-- Tab Content -->
                    <div class="tab-content" id="userTabsContent">
                        <!-- Managers Tab -->
                        <div class="tab-pane fade show active" id="managers" role="tabpanel" aria-labelledby="managers-tab">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th><i class="bi bi-person me-1"></i>Username</th>
                                            <th><i class="bi bi-envelope me-1"></i>Email</th>
                                            <th><i class="bi bi-building me-1"></i>Company</th>
                                            <th><i class="bi bi-person-check me-1"></i>Contact Name</th>
                                            <th><i class="bi bi-telephone me-1"></i>Phone</th>
                                            <th><i class="bi bi-shield me-1"></i>Role</th>
                                            <th><i class="bi bi-calendar me-1"></i>Created</th>
                                            <th><i class="bi bi-gear me-1"></i>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($managers as $user): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td><?php echo htmlspecialchars($user['company_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($user['contact_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <span class="role-badge role-manager">
                                                        <?php echo ucfirst($user['role']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-custom btn-success-custom" onclick="editUser(<?php echo $user['id']; ?>)">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                            <button type="button" class="btn btn-sm btn-custom btn-danger-custom" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($managers)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center" style="color: #b8c5d1; padding: 2rem;">
                                                    <i class="bi bi-shield-x" style="font-size: 3rem; color: #2c3e50; margin-bottom: 1rem;"></i><br>
                                                    No manager accounts found
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Suppliers Tab -->
                        <div class="tab-pane fade" id="suppliers" role="tabpanel" aria-labelledby="suppliers-tab">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th><i class="bi bi-person me-1"></i>Username</th>
                                            <th><i class="bi bi-envelope me-1"></i>Email</th>
                                            <th><i class="bi bi-building me-1"></i>Company</th>
                                            <th><i class="bi bi-person-check me-1"></i>Contact Name</th>
                                            <th><i class="bi bi-telephone me-1"></i>Phone</th>
                                            <th><i class="bi bi-shield me-1"></i>Role</th>
                                            <th><i class="bi bi-calendar me-1"></i>Created</th>
                                            <th><i class="bi bi-gear me-1"></i>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($suppliers as $user): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td><?php echo htmlspecialchars($user['company_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($user['contact_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <span class="role-badge role-supplier">
                                                        <?php echo ucfirst($user['role']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-custom btn-success-custom" onclick="editUser(<?php echo $user['id']; ?>)">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                            <button type="button" class="btn btn-sm btn-custom btn-danger-custom" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($suppliers)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center" style="color: #b8c5d1; padding: 2rem;">
                                                    <i class="bi bi-truck" style="font-size: 3rem; color: #2c3e50; margin-bottom: 1rem;"></i><br>
                                                    No supplier accounts found
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create User Modal -->
    <div class="modal fade" id="createUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Create New User</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="create_username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="create_username" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="create_email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="create_email" name="email" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="create_password" class="form-label">Password *</label>
                            <input type="password" class="form-control" id="create_password" name="password" pattern="(?=.*[A-Za-z]).+" title="Password must include at least one letter and be at least 6 characters" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role *</label>
                            <div class="d-flex">
                                <div class="form-check me-4">
                                    <input class="form-check-input" type="radio" name="role" id="create_role_manager" value="manager" checked>
                                    <label class="form-check-label" for="create_role_manager">Manager</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="role" id="create_role_supplier" value="supplier">
                                    <label class="form-check-label" for="create_role_supplier">Supplier</label>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="create_company" class="form-label">Company Name</label>
                                <input type="text" class="form-control" id="create_company" name="company">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="create_contact_name" class="form-label">Contact Name</label>
                                <input type="text" class="form-control" id="create_contact_name" name="contact_name">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="create_phone" class="form-label">Phone</label>
                            <input type="text" class="form-control" id="create_phone" name="phone">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="background: #6c757d; color: #ffffff; border: none; border-radius: 8px;">Cancel</button>
                        <button type="submit" class="btn btn-custom btn-primary-custom">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit User</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="edit_username" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="edit_email" name="email" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="change_password" name="change_password" value="1">
                                <label class="form-check-label" for="change_password">Change Password</label>
                            </div>
                        </div>
                        <div class="mb-3" id="new_password_container" style="display: none;">
                            <label for="new_password" class="form-label">New Password *</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" pattern="(?=.*[A-Za-z]).+" title="Password must include at least one letter and be at least 6 characters">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role *</label>
                            <div class="d-flex">
                                <div class="form-check me-4">
                                    <input class="form-check-input" type="radio" name="role" id="edit_role_manager" value="manager">
                                    <label class="form-check-label" for="edit_role_manager">Manager</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="role" id="edit_role_supplier" value="supplier">
                                    <label class="form-check-label" for="edit_role_supplier">Supplier</label>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_company" class="form-label">Company Name</label>
                                <input type="text" class="form-control" id="edit_company" name="company">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_contact_name" class="form-label">Contact Name</label>
                                <input type="text" class="form-control" id="edit_contact_name" name="contact_name">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_phone" class="form-label">Phone</label>
                            <input type="text" class="form-control" id="edit_phone" name="phone">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="background: #6c757d; color: #ffffff; border: none; border-radius: 8px;">Cancel</button>
                        <button type="submit" class="btn btn-custom btn-warning-custom">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete User Modal -->
    <div class="modal fade" id="deleteUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Delete User</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="user_id" id="delete_user_id">
                    <div class="modal-body">
                        <p>Are you sure you want to delete the user "<strong id="delete_username"></strong>"?</p>
                        <p class="text-danger mb-0"><small>This action cannot be undone.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="background: #6c757d; color: #ffffff; border: none; border-radius: 8px;">Cancel</button>
                        <button type="submit" class="btn btn-custom btn-danger-custom">Delete User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editUser(userId) {
            // Fetch user data and populate edit modal
            fetch(`profile.php?get_user=${userId}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('edit_user_id').value = data.id;
                    document.getElementById('edit_username').value = data.username;
                    document.getElementById('edit_email').value = data.email;
                    document.getElementById('edit_company').value = data.company_name || '';
                    document.getElementById('edit_contact_name').value = data.contact_name || '';
                    document.getElementById('edit_phone').value = data.phone || '';

                    if (data.role === 'manager') {
                        document.getElementById('edit_role_manager').checked = true;
                    } else {
                        document.getElementById('edit_role_supplier').checked = true;
                    }

                    // Reset password change checkbox
                    document.getElementById('change_password').checked = false;
                    document.getElementById('new_password_container').style.display = 'none';
                    document.getElementById('new_password').value = '';

                    const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
                    modal.show();
                })
                .catch(error => console.error('Error:', error));
        }

        function deleteUser(userId, username) {
            document.getElementById('delete_user_id').value = userId;
            document.getElementById('delete_username').textContent = username;
            const modal = new bootstrap.Modal(document.getElementById('deleteUserModal'));
            modal.show();
        }

        // Handle password change checkbox
        document.getElementById('change_password').addEventListener('change', function() {
            const container = document.getElementById('new_password_container');
            const input = document.getElementById('new_password');
            if (this.checked) {
                container.style.display = 'block';
                input.required = true;
            } else {
                container.style.display = 'none';
                input.required = false;
                input.value = '';
            }
        });
    </script>
</body>
</html>