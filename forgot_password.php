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

if (isset($_POST['submit'])) {
    $email = trim($_POST['email']);

    if (empty($email)) {
        $error_message = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        try {
            // Check if reset columns exist in the database
            $columnCheck = $pdo->query("SHOW COLUMNS FROM motorbike LIKE 'reset_token'");
            $resetColumnsExist = $columnCheck->rowCount() > 0;
            
            if (!$resetColumnsExist) {
                $pdo->exec("ALTER TABLE motorbike ADD COLUMN reset_token VARCHAR(64) NULL");
                $pdo->exec("ALTER TABLE motorbike ADD COLUMN reset_expires DATETIME NULL");
            }
            
            // Check if email exists in database
            $sql = "SELECT id, email FROM motorbike WHERE email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Generate reset token
                $reset_token = bin2hex(random_bytes(32));
                $reset_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                // Store reset token in database
                $sql = "UPDATE motorbike SET reset_token = :token, reset_expires = :expires WHERE email = :email";
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':token', $reset_token);
                $stmt->bindParam(':expires', $reset_expires);
                $stmt->bindParam(':email', $email);
                $stmt->execute();

                if (!function_exists('mail')) {
                    $error_message = "Email service is not configured on this server. Please contact the administrator.";
                } else {
                    // Create reset link
                    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset-password.php?token=" . $reset_token;

                    // Email content
                    $subject = "Password Reset Request - MotoRide";
                    $message = "
                    <html>
                    <head>
                        <title>Password Reset Request</title>
                    </head>
                    <body>
                        <h2>Password Reset Request</h2>
                        <p>Hello,</p>
                        <p>You have requested to reset your password for your MotoRide account.</p>
                        <p>Click the link below to reset your password:</p>
                        <p><a href='{$reset_link}' style='background-color: #ff6600; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Reset Password</a></p>
                        <p>Or copy and paste this link into your browser:</p>
                        <p>{$reset_link}</p>
                        <p>This link will expire in 1 hour.</p>
                        <p>If you did not request this password reset, please ignore this email.</p>
                        <p>Best regards,<br>MotoRide Team</p>
                    </body>
                    </html>
                    ";

                    // Email headers
                    $headers = "MIME-Version: 1.0" . "\r\n";
                    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                    $headers .= "From: noreply@motoride.com" . "\r\n";

                    // Send email
                    if (mail($email, $subject, $message, $headers)) {
                        $success_message = "Password reset instructions have been sent to your email address.";
                    } else {
                        $error_message = "Failed to send reset email. Please check your email address or try again later.";
                        error_log("Mail function failed for email: " . $email);
                    }
                }
            } else {
                // Don't reveal if email exists or not for security
                $success_message = "If an account with that email exists, password reset instructions have been sent.";
            }
        } catch(PDOException $e) {
            if (strpos($e->getMessage(), 'reset_token') !== false || strpos($e->getMessage(), 'reset_expires') !== false) {
                $error_message = "Database configuration error. Please contact the administrator.";
                error_log("Database schema error - reset columns missing: " . $e->getMessage());
            } else {
                $error_message = "Database error occurred. Please try again later.";
                error_log("Forgot password database error: " . $e->getMessage());
            }
        } catch(Exception $e) {
            $error_message = "An unexpected error occurred. Please try again later.";
            error_log("Forgot password general error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - MotoRide</title>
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
                        <a href="forgot_password.php" class="auth-tab active">Reset Password</a>
                    </div>
                    
                    <div class="auth-form-container">
                        <div class="auth-header-content">
                            <h2>Forgot Your Password?</h2>
                            <p class="auth-subtitle">Enter your email address and we'll send you instructions to reset your password</p>
                            
                            <form id="forgotPasswordForm" class="auth-form" method="post" action="forgot_password.php">
                                <div class="form-group">
                                    <label for="email">
                                        <i class="fas fa-envelope"></i>
                                        Email Address
                                    </label>
                                    <input type="email" id="email" name="email" placeholder="Enter your email address" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                    <span class="error-message"></span>
                                </div>
                                
                                <button type="submit" name="submit" class="btn-primary btn-block">
                                    <i class="fas fa-paper-plane"></i>
                                    Send Reset Instructions
                                </button>
                            </form>
                            
                            <div class="auth-footer">
                                <p>Remember your password? <a href="login.php">Back to Login</a></p>
                                <p>Don't have an account? <a href="signup.php">Create one here</a></p>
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

    <?php if (!empty($error_message)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: '<?php echo $error_message; ?>',
                confirmButtonColor: '#d33',
                timer: 4000,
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
                title: 'Email Sent!',
                text: '<?php echo $success_message; ?>',
                confirmButtonColor: '#3085d6',
                timer: 5000,
                timerProgressBar: true
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
