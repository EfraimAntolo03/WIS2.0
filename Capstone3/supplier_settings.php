<?php
// Set session name BEFORE including config.php (which includes security.php)
session_name('supplier_session');
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';
requireSupplier();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$stmt = $pdo->prepare("SELECT * FROM suppliers WHERE user_id = ?");
$stmt->execute([$userId]);
$supplier = $stmt->fetch();

if (!$supplier) {
    die("Supplier information not found");
}

$logo = $supplier['logo'] ?? 'image/img.jpg';
$portalText = $supplier['portal_text'] ?? 'Supplier Portal';

// Handle form submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            // Handle logo upload
            $uploadDir = 'uploads/logos/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = uniqid() . '_' . basename($_FILES['logo']['name']);
            $uploadFile = $uploadDir . $fileName;

            $imageFileType = strtolower(pathinfo($uploadFile, PATHINFO_EXTENSION));
            if (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                throw new Exception('Only JPG, JPEG, PNG & GIF files are allowed.');
            }

            if ($_FILES['logo']['size'] > 2 * 1024 * 1024) { // 2MB
                throw new Exception('File size must be less than 2MB.');
            }

            if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadFile)) {
                $stmt = $pdo->prepare("UPDATE suppliers SET logo = ? WHERE user_id = ?");
                $stmt->execute([$uploadFile, $userId]);
                $message = '<div class="alert alert-success">Logo updated successfully.</div>';
                $logo = $uploadFile;
            } else {
                throw new Exception('Failed to upload logo.');
            }
        } elseif (isset($_POST['portal_text'])) {
            // Handle text update
            $newPortalText = trim($_POST['portal_text']);
            if (empty($newPortalText)) {
                throw new Exception('Portal text cannot be empty.');
            }

            $stmt = $pdo->prepare("UPDATE suppliers SET portal_text = ? WHERE user_id = ?");
            $stmt->execute([$newPortalText, $userId]);
            $message = '<div class="alert alert-success">Portal text updated successfully.</div>';
            $portalText = $newPortalText;
        }
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">' . $e->getMessage() . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Settings - Warehouse System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/supplier_dashboard.css">
    <style>
        /* Midnight Express Theme for Supplier Settings */
        body {
            background: #1a1a2e !important;
            color: #e8f4fd !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .main-content {
            background: #1a1a2e;
            color: #e8f4fd;
            min-height: 100vh;
            padding: 2rem;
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
            text-align: center;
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
        
        .page-header h2 i {
            color: #17a2b8;
            margin-right: 0.5rem;
        }
        
        .page-header p {
            color: #b8c5d1;
            font-size: 1.1rem;
            margin-bottom: 0;
        }
        
        /* Settings Container */
        .settings-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        /* Form Sections */
        .form-section {
            background: #16213e;
            border: 1px solid #2c3e50;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .form-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #17a2b8, #28a745);
            border-radius: 15px 15px 0 0;
        }
        
        .form-section:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.4);
        }
        
        .form-section h4 {
            color: #e8f4fd;
            font-weight: 600;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }
        
        .form-section h4 i {
            color: #17a2b8;
            margin-right: 0.75rem;
            font-size: 1.3rem;
        }
        
        /* Logo Section */
        .logo-preview {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: #1a1a2e;
            border-radius: 15px;
            border: 2px dashed #2c3e50;
        }
        
        .current-logo {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #17a2b8;
            margin-bottom: 1rem;
            box-shadow: 0 8px 24px rgba(23, 162, 184, 0.3);
            transition: all 0.3s ease;
        }
        
        .current-logo:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 32px rgba(23, 162, 184, 0.4);
        }
        
        .logo-label {
            color: #e8f4fd;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        /* Form Controls */
        .form-label {
            color: #e8f4fd;
            font-weight: 600;
            margin-bottom: 0.75rem;
            font-size: 1rem;
        }
        
        .form-control {
            background: #1a1a2e;
            color: #e8f4fd;
            border: 1px solid #2c3e50;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            font-size: 1rem;
        }
        
        .form-control:focus {
            background: #1a1a2e;
            color: #e8f4fd;
            border-color: #17a2b8;
            box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
            outline: none;
        }
        
        .form-control::placeholder {
            color: #6c757d;
        }
        
        .form-text {
            color: #b8c5d1;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        
        /* File Input Styling */
        .form-control[type="file"] {
            padding: 0.5rem;
            cursor: pointer;
        }
        
        .form-control[type="file"]::-webkit-file-upload-button {
            background: #17a2b8;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 0.5rem 1rem;
            margin-right: 1rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .form-control[type="file"]::-webkit-file-upload-button:hover {
            background: #138496;
            transform: translateY(-1px);
        }
        
        /* Buttons */
        .btn {
            border-radius: 10px;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
            border: none;
            font-size: 1rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: #ffffff;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #138496, #0f6674);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(23, 162, 184, 0.3);
        }
        
        .btn-primary i {
            margin-right: 0.5rem;
        }
        
        /* Alert Styling */
        .alert {
            border-radius: 10px;
            border: none;
            font-weight: 500;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
            border-left: 4px solid #dc3545;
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
        
        .form-section {
            animation: fadeInUp 0.6s ease-out;
        }
        
        .form-section:nth-child(2) {
            animation-delay: 0.1s;
        }
        
        .form-section:nth-child(3) {
            animation-delay: 0.2s;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
            }
            
            .page-header h2 {
                font-size: 2rem;
            }
            
            .form-section {
                padding: 1.5rem;
            }
            
            .current-logo {
                width: 120px;
                height: 120px;
            }
        }
        
        /* Loading State */
        .btn.loading {
            position: relative;
            color: transparent;
        }
        
        .btn.loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 20px;
            height: 20px;
            border: 2px solid transparent;
            border-top: 2px solid #ffffff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: translate(-50%, -50%) rotate(0deg); }
            100% { transform: translate(-50%, -50%) rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/supplier_sidebar.php'; ?>
            <div class="col-md-10 main-content">
                <!-- Page Header -->
                <div class="page-header">
                    <h2><i class="bi bi-gear"></i>Supplier Settings</h2>
                    <p>Customize your supplier portal appearance and branding</p>
                </div>
                
                <div class="settings-container">
                    <?php echo $message; ?>

                    <!-- Logo Settings -->
                    <div class="form-section">
                        <h4><i class="bi bi-image"></i>Logo Settings</h4>
                        <div class="logo-preview">
                            <img src="<?php echo htmlspecialchars($logo); ?>" alt="Current Logo" class="current-logo">
                            <div class="logo-label">Current Logo</div>
                        </div>
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-4">
                                <label for="logo" class="form-label">
                                    <i class="bi bi-cloud-upload me-2"></i>Upload New Logo
                                </label>
                                <input type="file" class="form-control" id="logo" name="logo" accept="image/*" required>
                                <div class="form-text">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Recommended: Square image, max 2MB. Supported formats: JPG, PNG, GIF
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-upload"></i>Update Logo
                            </button>
                        </form>
                    </div>

                    <!-- Portal Text Settings -->
                    <div class="form-section">
                        <h4><i class="bi bi-textarea-t"></i>Portal Text Settings</h4>
                        <form method="POST">
                            <div class="mb-4">
                                <label for="portal_text" class="form-label">
                                    <i class="bi bi-pencil-square me-2"></i>Portal Text
                                </label>
                                <input type="text" class="form-control" id="portal_text" name="portal_text" 
                                       value="<?php echo htmlspecialchars($portalText); ?>" required>
                                <div class="form-text">
                                    <i class="bi bi-info-circle me-1"></i>
                                    This text appears in the sidebar header
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-pencil"></i>Update Text
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>