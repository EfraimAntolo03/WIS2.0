<?php
// Configure secure session settings before starting
require_once 'security.php';
configureSecureSession();
session_start();
require_once 'config.php';

// Include error modal functions
require_once 'includes/error_modal.php';

$error = '';
$success = '';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isManager()) {
        redirect('dashboard.php');
    } else {
        redirect('supplier_dashboard.php');
    }
}

// Process registration form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Security validation failed. Please try again.";
    } else {
        $username = sanitizeInput($_POST['username'] ?? '', 'string');
        $email = sanitizeInput($_POST['email'] ?? '', 'email');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $role = sanitizeInput($_POST['role'] ?? '', 'string');
        $company = sanitizeInput($_POST['company'] ?? '', 'string');
        $contact_name = capitalizeWords(sanitizeInput($_POST['contact_name'] ?? '', 'string'));
        $phone = sanitizeInput($_POST['phone'] ?? '', 'string');
        
        // Validate role
        if (!in_array($role, ['manager', 'supplier'])) {
            $error = "Invalid role selected";
        }
        // Validate input
        elseif (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
            $error = "Please fill in all required fields";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match";
        } else {
            // Enhanced password validation
            $passwordValidation = validatePassword($password);
            if (!$passwordValidation['valid']) {
                $error = $passwordValidation['message'];
            } elseif (!validateEmail($email)) {
                $error = "Please enter a valid email address";
            } elseif (strlen($username) > 255 || strlen($username) < 3) {
                $error = "Username must be between 3 and 255 characters";
            } elseif (!validatePhone($phone)) {
                $error = "Please enter a valid phone number";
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
                        
                        logSecurityEvent("New user registration", "Role: " . $role . ", Username: " . $username);
                        $success = "Registration successful! You can now login.";
                    }
                } catch (PDOException $e) {
                    $error = handleError($e->getMessage());
                    error_log("Registration database error: " . $e->getMessage());
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Warehouse Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/register.css">
</head>
<body>
    <style>
        :root { --midnight-express: #0b2239; --midnight-contrast: #ffffff; }

        /* Make the entire registration container a solid midnight express box */
        .register-container {
            background-color: var(--midnight-express);
            color: var(--midnight-contrast);
            padding: 1.25rem;
            border-radius: 0.5rem;
        }

        /* Make inner card visuals transparent and match the container */
        .register-container .form-control {
            background-color: transparent !important;
            color: var(--midnight-contrast) !important;
            border: 1px solid rgba(255,255,255,0.12) !important;
        }

        .register-container .input-group-text,
        .register-container .form-label,
        .register-container .text-muted {
            color: var(--midnight-contrast) !important;
        }

        .register-container .btn-primary {
            background-color: #0d6efd !important;
            color: #fff !important;
            border: 1px solid #0d6efd !important;
        }
    </style>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="register-container">
                    <div class="text-center mb-4">
                        <i class="bi bi-box-seam display-1 text-primary"></i>
                        <h2 class="mt-3">Create an Account</h2>
                        <p class="text-muted">Warehouse Management System</p>
                    </div>
                    
                    <?php if (!empty($error)): ?>
                        <?php showErrorModal($error, 'Registration Error'); ?>
                    <?php endif; ?>
                    
                    <?php if (!empty($success)): ?>
                        <?php showSuccessModal($success, 'Registration Successful'); ?>
                    <?php endif; ?>
                    
                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo getCSRFTokenInput(); ?>
                        <div class="mb-3">
                            <label class="form-label">Register As</label>
                            <div class="d-flex">
                                <div class="form-check me-4">
                                    <input class="form-check-input" type="radio" name="role" id="roleManager" value="manager" checked>
                                    <label class="form-check-label" for="roleManager">Manager</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="role" id="roleSupplier" value="supplier">
                                    <label class="form-check-label" for="roleSupplier">Supplier</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required maxlength="255" minlength="3" autocomplete="username">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required maxlength="255" autocomplete="email">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" pattern="(?=.*[A-Za-z]).+" title="Password must include at least one letter and be at least 8 characters" required minlength="8" maxlength="255" autocomplete="new-password">
                                    <button class="btn btn-outline-light d-none" type="button" id="togglePassword" tabindex="0" aria-label="Toggle password visibility" title="Show or hide password">
                                        <i class="bi bi-eye" id="togglePasswordIcon"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" pattern="(?=.*[A-Za-z]).+" title="Password must include at least one letter and be at least 8 characters" required minlength="8" maxlength="255" autocomplete="new-password">
                                    <button class="btn btn-outline-light d-none" type="button" id="toggleConfirmPassword" tabindex="0" aria-label="Toggle confirm password visibility" title="Show or hide password">
                                        <i class="bi bi-eye" id="toggleConfirmPasswordIcon"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="company" class="form-label">Company Name</label>
                            <input type="text" class="form-control" id="company" name="company" required maxlength="255">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="contact_name" class="form-label">Contact Name</label>
                                <input type="text" class="form-control" id="contact_name" name="contact_name" required maxlength="255">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="phone" name="phone" required maxlength="20" autocomplete="tel">
                            </div>
                        </div>
                        <br>
                        
                        <div class="text-center mt-3 mb-3">
                            <button type="submit" class="btn btn-primary" style="min-width:140px;">Register</button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p>Already have an account? <a href="login.php">Login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            // Utility to wire up an input + toggle button
            function setupToggle(inputId, btnId, iconId) {
                var input = document.getElementById(inputId);
                var btn = document.getElementById(btnId);
                var icon = document.getElementById(iconId);

                if (!input || !btn || !icon) return;

                // Show or hide the button depending on whether there's any text
                function refresh() {
                    if (input.value && input.value.length > 0) {
                        btn.classList.remove('d-none');
                    } else {
                        btn.classList.add('d-none');
                        // Ensure input is masked when empty
                        input.type = 'password';
                        icon.className = 'bi bi-eye';
                    }
                }

                // Toggle visibility on click
                btn.addEventListener('click', function() {
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.className = 'bi bi-eye-slash';
                    } else {
                        input.type = 'password';
                        icon.className = 'bi bi-eye';
                    }
                    // keep focus on the input
                    input.focus();
                });

                // Update on input events
                input.addEventListener('input', refresh);

                // Initialize
                refresh();
            }

            document.addEventListener('DOMContentLoaded', function() {
                setupToggle('password', 'togglePassword', 'togglePasswordIcon');
                setupToggle('confirm_password', 'toggleConfirmPassword', 'toggleConfirmPasswordIcon');
            });
        })();
    </script>
</body>
</html>
