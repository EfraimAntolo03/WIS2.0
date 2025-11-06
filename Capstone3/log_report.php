<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('manager_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireLogin();
requireManager(); // Only managers can access log reports

// Get date range from form or use defaults (last 30 days)
$default_start_date = date('Y-m-d', strtotime('-30 days'));
$default_end_date = date('Y-m-d');

$start_date = isset($_GET['start_date']) ? sanitizeInput($_GET['start_date']) : $default_start_date;
$end_date = isset($_GET['end_date']) ? sanitizeInput($_GET['end_date']) : $default_end_date;

// Get user role filter
$user_role = isset($_GET['user_role']) ? sanitizeInput($_GET['user_role']) : 'all';

// Pagination settings
$perPage = 20;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Build query for log reports
$query = "
    SELECT 
        sal.id,
        sal.activity,
        sal.access_time,
        u.username,
        u.role,
        s.company_name
    FROM 
        system_access_logs sal
    JOIN 
        users u ON sal.user_id = u.id
    LEFT JOIN 
        suppliers s ON u.id = s.user_id
    WHERE 
        (sal.activity LIKE '%logged in%' OR sal.activity LIKE '%logged out%')
        AND DATE(sal.access_time) BETWEEN ? AND ?
";

$params = [$start_date, $end_date];

if ($user_role !== 'all') {
    $query .= " AND u.role = ?";
    $params[] = $user_role;
}

$query .= " ORDER BY sal.access_time DESC";

// Get total count for pagination
$count_query = str_replace("SELECT sal.id, sal.activity, sal.access_time, u.username, u.role, s.company_name", "SELECT COUNT(*)", $query);
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$totalItems = (int)$count_stmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalItems / $perPage));
$offset = ($page - 1) * $perPage;

// Validate and sanitize pagination parameters
$perPage = max(1, min(100, (int)$perPage)); // Ensure perPage is between 1 and 100
$offset = max(0, (int)$offset); // Ensure offset is non-negative

// Add LIMIT and OFFSET to main query with parameterized values
$query .= " LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($query);
// Bind existing parameters
foreach ($params as $index => $param) {
    $stmt->bindValue($index + 1, $param, PDO::PARAM_STR);
}
// Bind LIMIT and OFFSET as integers
$stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
$stmt->execute();
$log_data = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login/Logout Reports - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        body {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
        }
        
        .main-content {
            background: #1a1a2e !important;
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
        
        .activity-badge {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
        }
        
        .login-badge {
            background: #28a745 !important;
            color: #ffffff !important;
        }
        
        .logout-badge {
            background: #dc3545 !important;
            color: #ffffff !important;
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
        
        /* Role badges */
        .badge.bg-primary {
            background: #17a2b8 !important;
            color: #ffffff !important;
        }
        
        .badge.bg-success {
            background: #28a745 !important;
            color: #ffffff !important;
        }
        
        .badge.bg-secondary {
            background: #6c757d !important;
            color: #ffffff !important;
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
                                    <i class="bi bi-person-check" style="font-size: 2rem; color: #e8f4fd;"></i>
                                </div>
                            </div>
                            <div>
                                <h2 class="mb-1 fw-bold" style="color: #e8f4fd;">Login/Logout Reports</h2>
                                <p class="mb-0" style="color: #b8c5d1;">Monitor user login and logout activities</p>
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
                        </div>
                    </div>
                    <div class="card-body py-4">
                        <form action="" method="GET" class="row g-3">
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
                            <div class="col-lg-4 col-md-6">
                                <label for="user_role" class="form-label fw-semibold">
                                    <i class="bi bi-person-badge me-1"></i>User Role
                                </label>
                                <select class="form-select" id="user_role" name="user_role" onchange="this.form.submit()">
                                    <option value="all" <?php echo $user_role === 'all' ? 'selected' : ''; ?>>All Roles</option>
                                    <option value="manager" <?php echo $user_role === 'manager' ? 'selected' : ''; ?>>Manager</option>
                                    <option value="supplier" <?php echo $user_role === 'supplier' ? 'selected' : ''; ?>>Supplier</option>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Report Data -->
                <div class="card mb-4" style="background: #16213e; border: 1px solid #2c3e50; border-radius: 15px;">
                    <div class="card-header py-3" style="background: #16213e; border-bottom: 1px solid #2c3e50; border-radius: 15px 15px 0 0;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold" style="color: #e8f4fd;">
                                <i class="bi bi-table me-2"></i>Login/Logout Activity Report
                            </h6>
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge fw-semibold" style="background: #17a2b8; color: #ffffff;">
                                    <?php echo count($log_data); ?> of <?php echo $totalItems; ?> Records
                                    <?php if ($totalPages > 1): ?>
                                        (Page <?php echo $page; ?> of <?php echo $totalPages; ?>)
                                    <?php endif; ?>
                                </span>
                                <?php if (count($log_data) > 0): ?>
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
                            <table class="table table-hover mb-0" id="logTable" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Role</th>
                                        <th>Company</th>
                                        <th>Activity</th>
                                        <th>Date & Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($log_data) > 0): ?>
                                        <?php foreach ($log_data as $log): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($log['username']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $log['role'] === 'manager' ? 'primary' : 'success'; ?>">
                                                        <?php echo ucfirst($log['role']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $log['role'] === 'supplier' ? htmlspecialchars($log['company_name'] ?: 'N/A') : ''; ?></td>
                                                <td>
                                                    <?php if (strpos($log['activity'], 'logged in') !== false): ?>
                                                        <span class="badge login-badge activity-badge">
                                                            <i class="bi bi-box-arrow-in-right me-1"></i><?php echo strpos($log['activity'], 'Manager logged in') !== false ? 'Manager Login' : 'Supplier Login'; ?>
                                                        </span>
                                                    <?php elseif (strpos($log['activity'], 'logged out') !== false): ?>
                                                        <span class="badge logout-badge activity-badge">
                                                            <i class="bi bi-box-arrow-right me-1"></i><?php echo strpos($log['activity'], 'Manager logged out') !== false ? 'Manager Logout' : 'Supplier Logout'; ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary activity-badge">
                                                            <?php echo htmlspecialchars($log['activity']); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('M d, Y H:i:s', strtotime($log['access_time'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center" style="color: #b8c5d1; padding: 2rem;">
                                                <i class="bi bi-inbox" style="font-size: 3rem; color: #2c3e50; margin-bottom: 1rem;"></i><br>
                                                No login/logout activities found for the selected filters.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination-wrap">
                        <?php if ($page > 1): ?>
                            <?php
                            $prevParams = [
                                'page' => $page - 1,
                                'start_date' => htmlspecialchars($start_date, ENT_QUOTES, 'UTF-8'),
                                'end_date' => htmlspecialchars($end_date, ENT_QUOTES, 'UTF-8'),
                                'user_role' => htmlspecialchars($user_role, ENT_QUOTES, 'UTF-8')
                            ];
                            ?>
                            <a href="?<?php echo http_build_query($prevParams); ?>" 
                               class="pagination-prev">
                                <i class="bi bi-chevron-left"></i> Previous
                            </a>
                        <?php else: ?>
                            <span class="pagination-prev" disabled>
                                <i class="bi bi-chevron-left"></i> Previous
                            </span>
                        <?php endif; ?>
                        
                        <div class="page-center">
                            <span class="page-indicator"><?php echo htmlspecialchars($page, ENT_QUOTES, 'UTF-8'); ?> of <?php echo htmlspecialchars($totalPages, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        
                        <?php if ($page < $totalPages): ?>
                            <?php
                            $nextParams = [
                                'page' => $page + 1,
                                'start_date' => htmlspecialchars($start_date, ENT_QUOTES, 'UTF-8'),
                                'end_date' => htmlspecialchars($end_date, ENT_QUOTES, 'UTF-8'),
                                'user_role' => htmlspecialchars($user_role, ENT_QUOTES, 'UTF-8')
                            ];
                            ?>
                            <a href="?<?php echo http_build_query($nextParams); ?>" 
                               class="pagination-next">
                                Next <i class="bi bi-chevron-right"></i>
                            </a>
                        <?php else: ?>
                            <span class="pagination-next" disabled>
                                Next <i class="bi bi-chevron-right"></i>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportTableToCSV() {
            const table = document.getElementById('logTable');
            let csv = [];
            
            // Get headers
            const headers = [];
            for (let i = 0; i < table.rows[0].cells.length; i++) {
                headers.push(table.rows[0].cells[i].textContent.trim());
            }
            csv.push(headers.join(','));
            
            // Get data rows
            for (let i = 1; i < table.rows.length; i++) {
                const row = [];
                for (let j = 0; j < table.rows[i].cells.length; j++) {
                    let cellText = table.rows[i].cells[j].textContent.trim();
                    // Remove icons and badges styling
                    cellText = cellText.replace(/[\u00A0-\u9999<>&;]/g, ''); // Remove HTML entities and tags
                    row.push('"' + cellText.replace(/"/g, '""') + '"');
                }
                csv.push(row.join(','));
            }
            
            // Download CSV
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'login_logout_report_<?php echo htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</body>
</html>
