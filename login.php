<?php
session_start(); // Ensure session is started at the very beginning

// Include necessary files
include("connect.php"); // Assuming this connects to your database and returns $pdo object
require_once 'functions.php';// Include functions for isLoggedIn() and getCurrentUser()

// --- PHP: Calculate cart item count and determine login status for header display ---
$initialTotalItemsCount = 0; // Initialize to prevent "Undefined variable" warning

// Variables for conditional header display (Login/Logout buttons)
$isLoggedIn = false; // Default value
$username = '';      // Default value

try {
    // Check if isLoggedIn function exists and user is logged in
    if (function_exists('isLoggedIn') && isLoggedIn()) {
        $isLoggedIn = true; // Set flag
        $currentUser = getCurrentUser(); // Get logged-in user data
        $username = htmlspecialchars($currentUser['username'] ?? 'User'); // Safely get username
        $userId = $currentUser['id'] ?? null; // Get user ID for database cart lookup

        // Fetch cart items count from DB for logged-in user
        // Assuming $pdo is the database connection object from connect.php
        if ($userId && isset($pdo)) { // Ensure $pdo is available for DB operations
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
        // For guest users (not logged in), calculate from session cart
        if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $product) {
                $initialTotalItemsCount += $product['qty'] ?? 0; // Safely add quantity
            }
        }
    }
} catch (Exception $e) {
    error_log("Error fetching cart data or user status on login.php: " . $e->getMessage());
    // On error, default values remain, ensuring page still loads
}


// Initialize variables to store messages (for form submission feedback)
$error_message = "";
$success_message = "";

if (isset($_POST['submit'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error_message = "Please fill in all fields.";
    } else {
        try {
            // Assuming $pdo is the database connection object from connect.php
            // Use $pdo->prepare instead of $conn->prepare for consistency if connect.php returns PDO
            $sql = "SELECT id, username, email, password FROM users WHERE email = :email";
            $stmt = $pdo->prepare($sql); // Use $pdo
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Since you're using plain text passwords now, compare directly
            if ($user && $password === $user['password']) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['logged_in'] = true; // Set logged_in session variable

                $success_message = "Login successful!";

                // We'll use JavaScript to redirect after showing the success message
                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        showLoginSuccess();
                    });
                </script>";
            } else {
                $error_message = "Invalid email or password.";
            }
        } catch(PDOException $e) {
            $error_message = "Login failed: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MotoRide</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.min.css">
    <!-- Include cart.css if it contains styles for the cart button/badge, etc. -->
    <link rel="stylesheet" href="css/cart.css">

    <style>
        /* Specific CSS for the alert messages within the form */
        .alert {
            padding: 10px 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert i {
            margin-right: 10px;
        }

        /* New styles for the search bar (copied from your index.php's style block) */
        .search-form {
            display: flex;
            align-items: center;
            margin-left: 20px; /* Adjust spacing from nav links */
            flex-grow: 1; /* Allows the search bar to take available space */
            max-width: 300px; /* Limit width */
        }
        .search-form input[type="search"] {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.9em;
            width: 100%;
            box-sizing: border-box; /* Include padding in width */
        }
        .search-form button {
            background-color: #ff6600; /* Primary button color */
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
        /* End search bar styles */

        /* Styles for Login/Sign Up/Logout buttons (copied from your index.php's style block) */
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
        /* Sign Up Button Styling (adjusted to match image better) */
        #signUpBtn {
            background-color: var(--primary-color); /* This will make it orange */
            color: var(--light-text); /* White text for better contrast on orange */
            border: 1px solid var(--primary-color); /* Orange border */
            padding: 3px 8px; /* Adjusted padding to match login button and image */
            font-weight: bold; /* Make text bold */
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 5px; /* Add some border-radius for rounded corners */
            margin-left: 10px; /* Keep spacing if needed */
        }
        #signUpBtn:hover {
            background-color: var(--accent-color); /* Uses variable for hover effect */
            border-color: var(--accent-color); /* Uses variable for hover effect */
            transform: translateY(-1px);
        }

        #logoutBtn { /* Style for logout button */
            background-color: #dc3545; /* Red color for logout, or match your primary button */
            color: white;
            border: 1px solid #dc3545;
            padding: 3px 11px;
            font-weight: normal;
        }
        #logoutBtn:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }
        .nav-buttons span { /* Style for the welcome message */
            color: white;
            margin-right: 10px;
            font-weight: 500;
        }
        .nav-buttons button {
            margin-left: 10px;
        }
        /* End Login/Sign Up/Logout styles */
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
            <!-- Added search form for consistency -->
            <form action="products.php" method="GET" class="search-form">
                <input type="search" name="search" placeholder="Search bikes..." aria-label="Search">
                <button type="submit">Search</button>
            </form>
            
            <div class="nav-buttons">
                <?php
                // CONDITIONAL DISPLAY: Login/SignUp or Welcome/Logout
                if ($isLoggedIn) {
                    // User is logged in
                ?>
                    <span style="color: white; margin-right: 1rem;">Hello, <?= $username ?></span>
                    <button id="profileBtn" class="btn" onclick="window.location.href='profile.php'">
                        <i class="fas fa-user"></i> Profile
                    </button>
                    <button id="logoutBtn" class="btn" onclick="window.location.href='logout.php'">Logout</button>
                <?php
                } else {
                    // User is NOT logged in
                    // Note: No specific 'Login' active state in the nav-links, but the form itself is for Login.
                ?>
                    <button id="signUpBtn" class="btn" onclick="window.location.href='signup.php'">Sign Up</button>
                <?php
                }
                ?>
                <!-- Shopping cart button - now dynamic -->
                <button id="cartBtn" class="btn cart-btn" onclick="window.location.href='cart.php'">
                    <i class="fas fa-shopping-cart"></i> <span><?= $initialTotalItemsCount ?></span>
                </button>
                <!-- Hamburger menu icon for mobile navigation -->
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
                        <a href="login.php" class="auth-tab active">Login</a>
                    </div>
                    
                    <div class="auth-form-container">
                        <div class="auth-header-content">
                            <h2>Welcome Back</h2>
                            <p class="auth-subtitle">Sign in to your account to continue your motorcycle journey</p>
                            
                            <form id="loginForm" class="auth-form" method="post" action="login.php">
                                <div class="form-group">
                                    <label for="email">
                                        <i class="fas fa-envelope"></i>
                                        Email Address
                                    </label>
                                    <input type="email" id="email" name="email" placeholder="Enter your email" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                    <span class="error-message"></span>
                                </div>
                                
                                <div class="form-group">
                                    <label for="password">
                                        <i class="fas fa-lock"></i>
                                        Password
                                    </label>
                                    <div class="password-input">
                                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <span class="error-message"></span>
                                </div>
                                
                                <div class="form-group remember-forgot">
                                    <div class="remember-me">
                                        <input type="checkbox" id="remember" name="remember">
                                        <label for="remember">Remember me</label>
                                    </div>

                                    <a href="forgot_password.php" class="forgot_password">Forgot Password?</a>
                                </div>
                                
                                <button type="submit" name="submit" class="btn-primary btn-block">
                                    <i class="fas fa-sign-in-alt"></i>
                                    Sign In
                                </button>
                            </form>
                            
                            <div class="auth-divider">
                                <span>or continue with</span>
                            </div>
                            
                            <div class="social-login">
                                <button class="social-btn google-btn" type="button">
                                    <i class="fab fa-google"></i>
                                    Google
                                </button>
                                <button class="social-btn facebook-btn" type="button">
                                    <i class="fab fa-facebook-f"></i>
                                    Facebook
                                </button>
                            </div>
                            
                            <div class="auth-footer">
                                <p>Don't have an account? <a href="signup.php">Create one here</a></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.all.min.js"></script>
    <script src="js/main.js"></script>
    <script src="js/auth.js"></script>

    <script>
        /**
         * Toggles the visibility of a password input field.
         * Changes the input type between 'password' and 'text' and updates the eye icon accordingly.
         * @param {string} fieldId The ID of the password input field.
         */
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const toggleButton = field.nextElementSibling; // This should be the button element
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
            } else {
                console.warn(`togglePassword: Input with ID "${fieldId}" or its toggle button/icon not found.`);
            }
        }
    </script>

    <?php if (!empty($error_message)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: '<?php echo $error_message; ?>',
                confirmButtonColor: '#d33',
                timer: 3000,
                timerProgressBar: true
            });
        });
    </script>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
    <script>
        function showLoginSuccess() {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: '<?php echo $success_message; ?>',
                confirmButtonColor: '#3085d6',
                timer: 2000,
                timerProgressBar: true
            }).then(() => {
                window.location.href = 'index.php'; // Redirect after success
            });
        }
    </script>
    <?php endif; ?>
</body>
</html>
