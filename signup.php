<?php
// Enable comprehensive error reporting at the very top for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session only if it's not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure connect.php returns the PDO connection object
// Changed $conn to $pdo for consistency with other files and PDO usage
$pdo = require_once 'connect.php'; 
require_once 'functions.php'; // Include functions for isLoggedIn() and getCurrentUser()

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
        if ($userId && isset($pdo)) { // Ensure $pdo (from connect.php) is available for DB operations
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
    error_log("Error fetching cart data or user status on signup.php: " . $e->getMessage());
    // On error, default values remain, ensuring page still loads
}


$error_message = "";
$success_message = "";

if (isset($_POST['submit'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $gender = $_POST['gender'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $terms = isset($_POST['terms']);
    // The newsletter field is not included in the INSERT query based on your original code's comment.
    // If you want to store it, uncomment the line below and add 'newsletter_subscribed' to your table and INSERT query.
    // $newsletter = isset($_POST['newsletter'])? 1 : 0;

    // Validation
    if (empty($username) || empty($email) || empty($gender) || empty($password) || empty($confirmPassword)) {
        $error_message = "Please fill in all required fields.";
    } elseif (strlen($username) < 3) {
        $error_message = "Username must be at least 3 characters long.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirmPassword) {
        $error_message = "Passwords do not match.";
    } elseif (!$terms) {
        $error_message = "You must accept the terms and conditions.";
    } else {
        try {
            // Check if username already exists
            $check_username = $pdo->prepare("SELECT username FROM users WHERE username = ?"); // Use $pdo
            $check_username->execute([$username]);

            if ($check_username->rowCount() > 0) {
                $error_message = "Username already exists. Please choose a different username.";
            } else {
                // Check if email already exists
                $check_email = $pdo->prepare("SELECT email FROM users WHERE email = ?"); // Use $pdo
                $check_email->execute([$email]);

                if ($check_email->rowCount() > 0) {
                    $error_message = "An account with this email already exists.";
                } else {
                    // SECURITY WARNING: Storing password in plain text - NOT RECOMMENDED!
                    // For production, use password_hash() instead (e.g., $hashed_password = password_hash($password, PASSWORD_DEFAULT);)
                    $plain_password = $password;

                    // Insert new user into the 'users' table
                    // Ensure your 'users' table has 'username', 'email', 'password', 'gender' columns.
                    $sql = "INSERT INTO users (username, email, password, gender) VALUES (?,?,?,?)";
                    $stmt = $pdo->prepare($sql); // Use $pdo

                    if ($stmt->execute([$username, $email, $plain_password, $gender])) {
                        $success_message = "Account created successfully! Redirecting to login...";
                        // Clear form data after successful submission to prevent re-submission on refresh
                        $_POST = array();

                        // Redirect after 2 seconds using JavaScript
                        echo "<script>
                                setTimeout(function() {
                                    window.location.href = 'login.php';
                                }, 2000);
                              </script>";
                    } else {
                        $error_message = "Registration failed. Please try again.";
                    }
                }
            }
        } catch(PDOException $e) {
            // Log the detailed error for debugging, but show a generic message to the user
            error_log("Signup PDO Error: ". $e->getMessage());
            $error_message = "Registration failed due to a database error. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - MotoRide</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Include cart.css if it contains styles for the cart button/badge, etc. -->
    <link rel="stylesheet" href="css/cart.css">
    <style>
        /* Basic styling for alert messages */
       .error-alert,.success-alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 6px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: bold;
        }
       .error-alert {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
       .success-alert {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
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
        #signUpBtn { /* Note: your original HTML had SighUpBtn, changed to signUpBtn for consistency */
            background-color: #f0f0f0;
            color: #333;
            border: 1px solid #f0f0f0;
            padding: 3px 11px;
            font-weight: normal;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        #signUpBtn:hover {
            background-color: #ddd;
            border-color: #ddd;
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
                    <span>Hello, <?= $username ?></span>
                    <button id="profileBtn" class="btn" onclick="window.location.href='profile.php'">
                        <i class="fas fa-user"></i> Profile
                    </button>
                    <button id="logoutBtn" class="btn" onclick="window.location.href='logout.php'">Logout</button>
                <?php
                } else {
                    // User is NOT logged in
                ?>
                    <button id="loginBtn" class="btn" onclick="window.location.href='login.php'">Login</button>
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
                        <a href="signup.php" class="auth-tab active">Sign Up</a>
                    </div>
                    
                    <div class="auth-form-container">
                        <div class="auth-header-content">
                            <h2>Create Your Account</h2>
                            <p class="auth-subtitle">Join MotoRide community and start your motorcycle adventure</p>
                        </div>

                        <?php if (!empty($error_message)):?>
                            <div class="error-alert">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo htmlspecialchars($error_message);?>
                            </div>
                        <?php endif;?>
                        
                        <?php if (!empty($success_message)):?>
                            <div class="success-alert">
                                <i class="fas fa-check-circle"></i>
                                <?php echo htmlspecialchars($success_message);?>
                            </div>
                        <?php endif;?>
                        
                        <form id="signupForm" class="auth-form" method="post" action="signup.php">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="username">
                                        <i class="fas fa-user"></i>
                                        Username
                                    </label>
                                    <input type="text" id="username" name="username" placeholder="Choose a username" 
                                            value="<?php echo isset($_POST['username'])? htmlspecialchars($_POST['username']) : '';?>" required>
                                    <span class="error-message"></span>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">
                                        <i class="fas fa-envelope"></i>
                                        Email Address
                                    </label>
                                    <input type="email" id="email" name="email" placeholder="Enter your email" 
                                            value="<?php echo isset($_POST['email'])? htmlspecialchars($_POST['email']) : '';?>" required>
                                    <span class="error-message"></span>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="gender">
                                    <i class="fas fa-venus-mars"></i>
                                    Gender
                                </label>
                                <select id="gender" name="gender" required>
                                    <option value="">Select your gender</option>
                                    <option value="male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'male')? 'selected' : '';?>>Male</option>
                                    <option value="female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'female')? 'selected' : '';?>>Female</option>
                                    <option value="other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'other')? 'selected' : '';?>>Other</option>
                                    <option value="prefer-not-to-say" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'prefer-not-to-say')? 'selected' : '';?>>Prefer not to say</option>
                                </select>
                                <span class="error-message"></span>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="password">
                                        <i class="fas fa-lock"></i>
                                        Password
                                    </label>
                                    <div class="password-input">
                                        <input type="password" id="password" name="password" placeholder="Create password" required>
                                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <span class="error-message"></span>
                                    <div class="password-strength">
                                        <div class="strength-bar">
                                            <div class="strength-fill"></div>
                                        </div>
                                        <span class="strength-text">Password strength</span>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirmPassword">
                                        <i class="fas fa-lock"></i>
                                        Confirm Password
                                    </label>
                                    <div class="password-input">
                                        <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm password" required>
                                        <button type="button" class="password-toggle" onclick="togglePassword('confirmPassword')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <span class="error-message"></span>
                                </div>
                            </div>
                            
                            <div class="form-group terms-group">
                                <input type="checkbox" id="terms" name="terms" <?php echo (isset($_POST['terms']))? 'checked' : '';?> required>
                                <label for="terms">
                                    I agree to the <a href="#" target="_blank">Terms & Conditions</a> and <a href="#" target="_blank">Privacy Policy</a>
                                </label>
                                <span class="error-message"></span>
                            </div>
                            
                            <div class="form-group newsletter-group">
                                <input type="checkbox" id="newsletter" name="newsletter" 
                                        <?php echo (isset($_POST['newsletter']))? 'checked' : '';?>>
                                <label for="newsletter">
                                    <i class="fas fa-envelope-open"></i>
                                    Subscribe to our newsletter for updates and special offers
                                </label>
                            </div>
                            
                            <button type="submit" name="submit" class="btn-primary btn-block">
                                <i class="fas fa-user-plus"></i>
                                Create Account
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
                            <p>Already have an account? <a href="login.php">Sign in here</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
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

        // Password strength checker
        document.getElementById('password').addEventListener('input', function(e) {
            const password = e.target.value;
            const strengthBar = document.querySelector('.strength-fill');
            const strengthText = document.querySelector('.strength-text');
            
            let strength = 0;
            let text = '';
            let color = '';
            
            // Criteria for strength
            if (password.length >= 8) strength += 25;
            if (/[a-z]/.test(password)) strength += 25; // Lowercase letters
            if (/[A-Z]/.test(password)) strength += 25; // Uppercase letters
            if (/[0-9]/.test(password) && /[^A-Za-z0-9]/.test(password)) strength += 25; // Numbers AND special characters
            // FIX: Corrected the last strength condition to require BOTH numbers and special characters for the full +25

            if (password.length === 0) {
                strength = 0;
                text = 'Password strength';
                color = '#ccc'; // Default grey
            } else if (strength <= 25) {
                text = 'Weak';
                color = '#e74c3c'; // Red
            } else if (strength <= 50) {
                text = 'Fair';
                color = '#f39c12'; // Orange
            } else if (strength <= 75) {
                text = 'Good';
                color = '#f1c40f'; // Yellow
            } else {
                text = 'Strong';
                color = '#2ecc71'; // Green
            }
            
            strengthBar.style.width = strength + '%';
            strengthBar.style.backgroundColor = color;
            strengthText.textContent = `Password strength: ${text}`;
            strengthText.style.color = color;
        });

        // Client-side form validation (as a secondary layer to server-side)
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            // Retrieve values for client-side validation
            const username = document.getElementById('username').value.trim();
            const email = document.getElementById('email').value.trim();
            const gender = document.getElementById('gender').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const terms = document.getElementById('terms').checked;

            let clientErrorMessage = ""; // Initialize client-side error message

            // Basic required field checks
            if (!username || !email || !gender || !password || !confirmPassword) {
                clientErrorMessage = "Please fill in all required fields.";
            } else if (password !== confirmPassword) {
                clientErrorMessage = "Passwords do not match!";
            } else if (password.length < 6) {
                clientErrorMessage = "Password must be at least 6 characters long.";
            } else if (username.length < 3) {
                clientErrorMessage = "Username must be at least 3 characters long.";
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { // Basic email regex
                 clientErrorMessage = "Please enter a valid email address.";
            } else if (!terms) {
                clientErrorMessage = "You must accept the terms and conditions.";
            }

            // Display client-side error message if any
            if (clientErrorMessage) {
                e.preventDefault(); // Prevent form submission
                const formContainer = document.querySelector('.auth-form-container');
                let existingAlert = formContainer.querySelector('.error-alert.client-side');

                if (existingAlert) {
                    existingAlert.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${clientErrorMessage}`;
                } else {
                    existingAlert = document.createElement('div');
                    existingAlert.className = 'error-alert client-side';
                    existingAlert.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${clientErrorMessage}`;
                    formContainer.insertBefore(existingAlert, formContainer.querySelector('form'));
                }
                // Clear any server-side success message if client-side error occurs
                const successAlert = formContainer.querySelector('.success-alert');
                if (successAlert) successAlert.remove();
                return false;
            } else {
                // If no client-side error, remove any existing client-side error message
                const existingAlert = document.querySelector('.error-alert.client-side');
                if (existingAlert) existingAlert.remove();
                // Allow form submission, server-side validation will take over
                return true;
            }
        });
    </script>
    <script src="js/main.js"></script>
</body>
</html>
