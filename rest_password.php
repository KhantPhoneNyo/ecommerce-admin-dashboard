<?php
session_start();
include("connect.php");
require_once 'functions.php';

// --- PHP: Calculate cart item count and determine login status for header display ---
$initialTotalItemsCount = 0;
$isLoggedIn = false;
$username = '';

try {
    if (function_exists('isLoggedIn') && isLoggedIn()) {
        $isLoggedIn = true;
        $currentUser = getCurrentUser();
        $username = htmlspecialchars($currentUser['username'] ?? 'User');
        $userId = $currentUser['id'] ?? null;

        if ($userId && isset($pdo)) {
            $stmt = $pdo->prepare("SELECT cart_id FROM carts WHERE user_id = :user_id");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $cart = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($cart) {
                $cartId = $cart['cart_id'];
                $stmt = $pdo->prepare("SELECT SUM(quantity) as total_qty FROM cart_items WHERE cart_id = :cart_id");
                $stmt->bindParam(':cart_id', $cartId, PDO::PARAM_INT);
                $stmt->execute();
                $initialTotalItemsCount = $stmt->fetch(PDO::FETCH_ASSOC)['total_qty'] ?? 0;
            }
        }
    } else {
        if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $product) {
                $initialTotalItemsCount += $product['qty'] ?? 0;
            }
        }
    }
} catch (Exception $e) {
    error_log("Error fetching cart data: " . $e->getMessage());
}

$error_message = "";
$success_message = "";
$valid_token = false;
$token = $_GET['token'] ?? '';
$user_data = null;

// Verify token from session
if (!empty($token)) {
    if (isset($_SESSION['password_reset_tokens'][$token])) {
        $token_data = $_SESSION['password_reset_tokens'][$token];
        
        // Check if token has expired
        if ($token_data['expires'] > time()) {
            $valid_token = true;
            $user_data = $token_data;
        } else {
            $error_message = "This reset link has expired. Please request a new password reset.";
            // Clean up expired token
            unset($_SESSION['password_reset_tokens'][$token]);
        }
    } else {
        $error_message = "Invalid reset token. Please request a new password reset.";
    }
} else {
    $error_message = "No reset token provided.";
}

// Handle password reset form submission
if (isset($_POST['submit']) && $valid_token && $user_data) {
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($new_password) || empty($confirm_password)) {
        $error_message = "Please fill in all fields.";
    } elseif (strlen($new_password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } else {
        try {
            $sql = "UPDATE motorbike SET password = :password WHERE id = :user_id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':password', $new_password); // Note: Using plain text as per your current system
            $stmt->bindParam(':user_id', $user_data['user_id'], PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $success_message = "Your password has been successfully reset. You can now log in with your new password.";
                $valid_token = false; // Prevent form from showing again
                
                unset($_SESSION['password_reset_tokens'][$token]);
            } else {
                $error_message = "Failed to reset password. Please try again.";
            }
        } catch(PDOException $e) {
            $error_message = "An error occurred. Please try again later.";
            error_log("Password reset error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - MotoRide</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="css/cart.css">

    <style>
        .search-form {
            display: flex;
            align-items: center;
            margin-left: 20px;
            flex-grow: 1;
            max-width: 300px;
        }
        .search-form input[type="search"] {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.9em;
            width: 100%;
            box-sizing: border-box;
        }
        .search-form button {
            background-color: #ff6600;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            margin-left: 5px;
            font-size: 0.9em;
            transition: background-color 0.3s ease;
        }
        .search-form button:hover {
            background-color: #e65c00;
        }

        #loginBtn {
            background-color: transparent;
            color: var(--light-text);
            border: 1px solid var(--primary-color);
            padding: 3px 11px;
            font-weight: normal;
        }
        #loginBtn:hover {
            background-color: var(--primary-color);
        }
        #signUpBtn {
            background-color: var(--primary-color);
            color: var(--light-text);
            border: 1px solid var(--primary-color);
            padding: 3px 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 5px;
            margin-left: 10px;
        }
        #signUpBtn:hover {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
            transform: translateY(-1px);
        }

        #logoutBtn {
            background-color: #dc3545;
            color: white;
            border: 1px solid #dc3545;
            padding: 3px 11px;
            font-weight: normal;
        }
        #logoutBtn:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }
        .nav-buttons span {
            color: white;
            margin-right: 10px;
            font-weight: 500;
        }
        .nav-buttons button {
            margin-left: 10px;
        }

        .password-strength {
            margin-top: 5px;
            font-size: 0.85em;
        }
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
    </style>
</head>
<body class="auth-page">

    <header>
        <nav>
            <div class="logo">
                <h1><a href="index.php">MotoRide</a></h1>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="cart.php">Cart</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
            
            <form action="products.php" method="GET" class="search-form">
                <input type="search" name="search" placeholder="Search bikes..." aria-label="Search">
                <button type="submit">Search</button>
            </form>
            
            <div class="nav-buttons">
                <?php if ($isLoggedIn): ?>
                    <span style="color: white; margin-right: 1rem;">Hello, <?= $username ?></span>
                    <button id="profileBtn" class="btn" onclick="window.location.href='profile.php'">
                        <i class="fas fa-user"></i> Profile
                    </button>
                    <button id="logoutBtn" class="btn" onclick="window.location.href='logout.php'">Logout</button>
                <?php else: ?>
                    <button id="loginBtn" class="btn" onclick="window.location.href='login.php'">Login</button>
                    <button id="signUpBtn" class="btn" onclick="window.location.href='signup.php'">Sign Up</button>
                <?php endif; ?>
                
                <button id="cartBtn" class="btn cart-btn" onclick="window.location.href='cart.php'">
                    <i class="fas fa-shopping-cart"></i> <span><?= $initialTotalItemsCount ?></span>
                </button>
                
                <div class="hamburger">
                    <div class="line"></div>
                    <div class="line"></div>
                    <div class="line"></div>
                </div>
            </div>
        </nav>
    </header>

    <main class="auth-main">
        <div class="auth-wrapper">
            <div class="auth-container-page">
                <div class="auth-card">
                    <div class="auth-tabs">
                        <a href="reset_password.php" class="auth-tab active">Reset Password</a>
                    </div>
                    
                    <div class="auth-form-container">
                        <div class="auth-header-content">
                            <?php if ($valid_token): ?>
                                <h2>Create New Password</h2>
                                <p class="auth-subtitle">Enter your new password below</p>
                                
                                <form id="resetPasswordForm" class="auth-form" method="post" action="reset-password.php?token=<?= htmlspecialchars($token) ?>">
                                    <div class="form-group">
                                        <label for="password">
                                            <i class="fas fa-lock"></i>
                                            New Password
                                        </label>
                                        <div class="password-input">
                                            <input type="password" id="password" name="password" placeholder="Enter new password" required minlength="6">
                                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div id="passwordStrength" class="password-strength"></div>
                                        <span class="error-message"></span>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="confirm_password">
                                            <i class="fas fa-lock"></i>
                                            Confirm New Password
                                        </label>
                                        <div class="password-input">
                                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required minlength="6">
                                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <span class="error-message"></span>
                                    </div>
                                    
                                    <button type="submit" name="submit" class="btn-primary btn-block">
                                        <i class="fas fa-key"></i>
                                        Reset Password
                                    </button>
                                </form>
                            <?php else: ?>
                                <h2>Invalid Reset Link</h2>
                                <p class="auth-subtitle">This password reset link is invalid or has expired.</p>
                                <div style="text-align: center; margin-top: 20px;">
                                    <a href="forgot_password.php" class="btn-primary" style="display: inline-block; padding: 12px 24px; text-decoration: none;">
                                        <i class="fas fa-arrow-left"></i>
                                        Request New Reset Link
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <div class="auth-footer">
                                <p>Remember your password? <a href="login.php">Back to Login</a></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.all.min.js"></script>
    <script src="js/main.js"></script>
    <script src="js/auth.js"></script>

    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const toggleButton = field.nextElementSibling;
            if (field && toggleButton) {
                const icon = toggleButton.querySelector("i");
                if (field.type === "password") {
                    field.type = "text";
                    icon.classList.remove("fa-eye");
                    icon.classList.add("fa-eye-slash");
                } else {
                    field.type = "password";
                    icon.classList.remove("fa-eye-slash");
                    icon.classList.add("fa-eye");
                }
            }
        }

        // Password strength indicator
        document.getElementById('password')?.addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            if (password.length === 0) {
                strengthDiv.textContent = '';
                return;
            }
            
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            if (strength < 3) {
                strengthDiv.textContent = 'Weak password';
                strengthDiv.className = 'password-strength strength-weak';
            } else if (strength < 4) {
                strengthDiv.textContent = 'Medium strength';
                strengthDiv.className = 'password-strength strength-medium';
            } else {
                strengthDiv.textContent = 'Strong password';
                strengthDiv.className = 'password-strength strength-strong';
            }
        });

        // Password confirmation validation
        document.getElementById('confirm_password')?.addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>

    <?php if (!empty($error_message)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '<?php echo $error_message; ?>',
                confirmButtonColor: '#d33',
                timer: 5000,
                timerProgressBar: true
            });
        });
    </script>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: '<?php echo $success_message; ?>',
                confirmButtonColor: '#3085d6',
                timer: 3000,
                timerProgressBar: true
            }).then(() => {
                window.location.href = 'login.php';
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
