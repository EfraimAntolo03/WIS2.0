<?php
/**
 * Shared Login Form HTML/CSS/JS
 * Eliminates duplication between login.php and supplier_login.php
 */

/**
 * Get login form styles
 */
function getLoginFormStyles() {
    return '
    <style>
        :root { --midnight-express: #0b2239; --midnight-contrast: #ffffff; }

        /* Header area: solid midnight express background */
        .login-container .text-center.mb-4 {
            background-color: var(--midnight-express);
            color: var(--midnight-contrast);
            padding: 1.25rem 1rem;
            border-top-left-radius: 0.5rem;
            border-top-right-radius: 0.5rem;
            margin-bottom: 1rem;
        }

        .login-container .text-center.mb-4 .bi {
            color: var(--midnight-contrast);
        }

        .login-container .text-center.mb-4 .text-muted {
            color: rgba(255,255,255,0.85) !important;
        }

        /* Solid midnight-express styling for the login area */
        .login-container {
            background: linear-gradient(135deg, var(--midnight-express) 0%, #1a3a5c 50%, var(--midnight-express) 100%) !important;
            color: var(--midnight-contrast) !important;
            padding: 1rem;
            border-radius: 0.5rem;
            box-shadow: 0 8px 32px rgba(11, 34, 57, 0.3);
        }

        /* Make inner card transparent so the container color shows through */
        .login-container .card {
            background-color: transparent !important;
            color: var(--midnight-contrast) !important;
            border: none !important;
            box-shadow: none !important;
        }

        /* Ensure header text and icon are white */
        .login-container .header-block h2,
        .login-container .header-block p,
        .login-container .header-block .bi {
            color: var(--midnight-contrast) !important;
        }

        /* Inputs: transparent background but white text and light borders */
        .login-container .form-control,
        .login-container .form-select {
            background-color: transparent !important;
            color: var(--midnight-contrast) !important;
            border: 1px solid rgba(255,255,255,0.12) !important;
        }

        .login-container .input-group-text {
            background: transparent !important;
            color: var(--midnight-contrast) !important;
            border: 1px solid rgba(255,255,255,0.12) !important;
        }

        /* Buttons: keep Bootstrap primary but ensure contrast */
        .login-container .btn-primary {
            background-color: #0d6efd !important;
            color: #fff !important;
            border: 1px solid #0d6efd !important;
        }

        .login-container a { color: var(--midnight-contrast) !important; }
        .register-block { background-color: var(--midnight-express) !important; }
        
        /* Animations and Transitions */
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
        
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .login-container {
            animation: fadeInUp 0.6s ease-out;
        }
        
        .login-container .text-center.mb-4 {
            animation: fadeIn 0.8s ease-out;
        }
        
        .login-container .card {
            animation: fadeInUp 0.6s ease-out 0.2s both;
        }
        
        .login-container .form-control,
        .login-container .input-group-text,
        .login-container .form-label {
            transition: all 0.3s ease;
        }
        
        .login-container .form-control:focus {
            transform: scale(1.02);
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25) !important;
        }
        
        .login-container .btn-primary {
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .login-container .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(13, 110, 253, 0.4) !important;
        }
        
        .login-container .btn-primary:active {
            transform: translateY(0);
        }
        
        .login-container .input-group-text {
            transition: all 0.3s ease;
        }
        
        .login-container .form-control:focus + .input-group-text,
        .login-container .input-group:focus-within .input-group-text {
            border-color: rgba(13, 110, 253, 0.5) !important;
        }
        
        .login-container a {
            transition: all 0.3s ease;
        }
        
        .login-container a:hover {
            transform: translateX(3px);
            text-decoration: underline !important;
        }
        
        #togglePassword {
            transition: all 0.3s ease;
        }
        
        #togglePassword:hover {
            transform: scale(1.1);
        }
        
        .text-center.mb-4 .bi {
            animation: fadeIn 1s ease-out 0.3s both;
        }
        
        .text-center.mb-4 h2 {
            animation: slideIn 0.8s ease-out 0.4s both;
        }
        
        .text-center.mb-4 p {
            animation: fadeIn 0.8s ease-out 0.5s both;
        }
    </style>';
}

/**
 * Get login form JavaScript
 */
function getLoginFormScript() {
    return '
    <script>
        // Toggle password visibility and show toggle only when user types
        (function() {
            var toggle = document.getElementById("togglePassword");
            var pwd = document.getElementById("password");
            if (!toggle || !pwd) return;
            var icon = document.getElementById("togglePasswordIcon");

            function updateToggleVisibility() {
                if (pwd.value && pwd.value.length > 0) {
                    toggle.style.display = "inline-flex";
                    toggle.setAttribute("aria-hidden", "false");
                } else {
                    toggle.style.display = "none";
                    toggle.setAttribute("aria-hidden", "true");
                    // If hiding, ensure password is masked
                    if (pwd.type !== "password") {
                        pwd.type = "password";
                        icon.classList.remove("bi-eye-slash");
                        icon.classList.add("bi-eye");
                        toggle.setAttribute("aria-label", "Show password");
                    }
                }
            }

            // show/hide toggle when typing
            pwd.addEventListener("input", updateToggleVisibility);

            // click to toggle password visibility
            toggle.addEventListener("click", function() {
                if (pwd.type === "password") {
                    pwd.type = "text";
                    icon.classList.remove("bi-eye");
                    icon.classList.add("bi-eye-slash");
                    toggle.setAttribute("aria-label", "Hide password");
                } else {
                    pwd.type = "password";
                    icon.classList.remove("bi-eye-slash");
                    icon.classList.add("bi-eye");
                    toggle.setAttribute("aria-label", "Show password");
                }
            });

            // initialize visibility on page load (in case browser autofills)
            updateToggleVisibility();
        })();
    </script>';
}

/**
 * Render login form HTML
 * @param string $title Page title
 * @param string $headerText Header text (e.g., "Manager Login" or "Supplier Login")
 * @param string $username Current username value
 * @param string $error Error message if any
 * @param string $alternateLinkText Text for alternate login link
 * @param string $alternateLinkUrl URL for alternate login link
 */
function renderLoginForm($title, $headerText, $username, $error, $alternateLinkText, $alternateLinkUrl) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?> - Warehouse Management System</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
        <link rel="stylesheet" href="css/login.css">
        <?php echo getLoginFormStyles(); ?>
    </head>
    <body style="background: #1a1a2e !important; min-height: 100vh;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="login-container">
                        <div class="text-center mb-4">
                            <i class="bi bi-box-seam display-1 text-primary"></i>
                            <h2 class="mt-3">Warehouse Information System</h2>
                            <p class="text-muted fw-bold"><?php echo htmlspecialchars($headerText, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        
                        <?php if (!empty($error)): ?>
                            <?php showErrorModal($error, 'Login Error'); ?>
                        <?php endif; ?>

                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo getCSRFTokenInput(); ?>
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username or Email</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                                            <input type="text" class="form-control" id="username" name="username" required value="<?php echo escapeHtml($username); ?>" maxlength="255" autocomplete="username">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                            <input type="password" class="form-control" id="password" name="password" required aria-describedby="togglePasswordHelp" autocomplete="current-password" maxlength="255">
                                            <button type="button" class="btn btn-outline-secondary" id="togglePassword" aria-label="Show password" title="Show/hide password" style="display:none;" aria-hidden="true">
                                                <i class="bi bi-eye" id="togglePasswordIcon"></i>
                                            </button>
                                        </div>
                                    </div>
                            
                                    <br>

                                    <div class="grid gap-4">
                                        <div class="text-center">
                                            <button type="submit" class="btn btn-primary" style="min-width:140px;">Login</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                        
                        <div class="text-center mt-1">
                            <p style="color: white !important;"><?php echo htmlspecialchars($alternateLinkText, ENT_QUOTES, 'UTF-8'); ?>: <a href="<?php echo htmlspecialchars($alternateLinkUrl, ENT_QUOTES, 'UTF-8'); ?>" style="color:#0d6efd !important; text-decoration:underline !important;"><?php echo htmlspecialchars($headerText === 'Manager Login' ? 'Supplier Login' : 'Manager Login', ENT_QUOTES, 'UTF-8'); ?></a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
        <?php echo getLoginFormScript(); ?>
    </body>
    </html>
    <?php
}
?>

