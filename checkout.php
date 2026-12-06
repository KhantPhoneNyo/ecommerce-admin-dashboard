<?php
session_start(); // Ensure session is started at the very beginning
// Assuming head.php is included later or this file is self-contained HTML
// For a standalone file, include head.php if it defines common <head> and <body> structure
// include("head.php"); // Uncomment if head.php contains the doctype, head, and opening body tag

include("connect.php"); // Ensure this connects to your database ($pdo object in this context)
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
    error_log("Error fetching cart data or user status on checkout.php: " . $e->getMessage());
    // On error, default values remain, ensuring page still loads
}


// Check if form data is sent via POST from cart.php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve the total amount and total items from POST data
    $total_amount = isset($_POST['total_amount']) ? $_POST['total_amount'] : 0;
    $total_items = isset($_POST['total_items']) ? $_POST['total_items'] : 0;
} else {
    // Redirect to cart if accessed directly or handle error
    header('Location: cart.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout - MotoRide</title>
<link rel="stylesheet" href="css/styles.css"> <!-- Your main global stylesheet -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<link rel="stylesheet" href="css/checkout.css"> <!-- Specific styles for the checkout page -->
<style>
    /* New styles for the search bar */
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

        /* Adjust navigation for search bar on smaller screens */
        @media (max-width: 992px) {
            .nav-links {
                flex-direction: column;
                align-items: flex-start;
                width: 100%;
            }
            .search-form {
                width: calc(100% - 40px); /* Adjust width to fit */
                margin: 10px 20px;
                max-width: unset; /* Remove max-width on smaller screens */
            }
        }
        @media (max-width: 768px) {
            .nav-buttons {
                flex-direction: column;
                align-items: flex-end;
            }
            .nav-buttons .btn {
                margin-top: 10px;
            }
        }



/* Dark Mode Variables */
        :root {
            --primary-color: #ff6600;
            --accent-color: #e65c00;
            --dark-bg: #121212;
            --light-bg: #ffffff;
            --text-color: #333333;
            --light-text: #ffffff;
            --card-bg: #f8f9fa;
            --border-color: #e0e0e0;
        }

        body.dark-mode {
            background-color: var(--dark-bg);
            color: #e0e0e0;
        }
        
        body.dark-mode header,
        body.dark-mode footer {
            background-color: #1e1e1e;
        }
        
        body.dark-mode .hero h1,
        body.dark-mode .hero p,
        body.dark-mode h2,
        body.dark-mode h3 {
            color: #ffffff;
        }
        
        body.dark-mode .terms-container {
            background-color: #1e1e1e;
            box-shadow: 0 4px 10px rgba(255, 255, 255, 0.1);
            color: #e0e0e0;
        }
        
        body.dark-mode .product-card,
        body.dark-mode .category-card {
            background-color: #2c2c2c;
            border: 1px solid #444;
        }
        
        body.dark-mode .product-card:hover,
        body.dark-mode .category-card:hover {
            box-shadow: 0 4px 15px rgba(255, 255, 255, 0.1);
        }
        
        body.dark-mode .nav-links a,
        body.dark-mode .nav-links li,
        body.dark-mode .footer-section a,
        body.dark-mode .footer-section p {
            color: #e0e0e0;
        }
        
        body.dark-mode .footer-section h3 {
            color: var(--primary-color);
        }
        
        body.dark-mode .btn-secondary {
            background-color: transparent;
            color: #ff6600;
            border: 1px solid #ff6600;
        }
        
        body.dark-mode .btn-secondary:hover {
            background-color: #ff6600;
            color: #ffffff;
        }
        
        body.dark-mode .search-form input[type="search"] {
            background-color: #333;
            border-color: #444;
            color: #e0e0e0;
        }
        
        body.dark-mode .testimonial {
            background-color: #2c2c2c;
            border: 1px solid #444;
        }
        
        body.dark-mode .footer-bottom {
            background-color: #121212;
            border-top: 1px solid #333;
        }

        /* Styles for the "About" page content */
        body.dark-mode .about-us-text {
            background-color: #1e1e1e; /* Darken the text block background */
            border: 1px solid #333;
            box-shadow: 0 10px 30px rgba(255,255,255,0.05);
        }

        /* FIX: More specific style for h2 headings in the about section */
        body.dark-mode .about-content-section h2 {
            color: #ffffff; /* Correctly make the headings white */
        }
        
        /* ADDED: Style for the orange underline in dark mode */
        body.dark-mode .about-content-section h2::after {
            background-color: #ff6600;
        }

        body.dark-mode .about-content-section p,
        body.dark-mode .about-content-section ul li,
        body.dark-mode .about-content-section ul li strong {
            color: #cccccc; /* Ensure all text within the content section is readable */
        }

        body.dark-mode .about-content-section ul li {
            background-color: #2c2c2c;
            border-left: 5px solid var(--primary-color);
        }

        body.dark-mode .about-image {
            background-color: #1e1e1e;
            border: 1px solid #333;
        }
        
        /* Theme Toggle Button */
        .theme-toggle {
            background-color: transparent;
            color: var(--text-color);
            border: none;
            cursor: pointer;
            font-size: 1.5rem;
            padding: 0;
            transition: color 0.3s ease;
            margin-right: 15px; /* Add some space between this and login button */
        }
        
        body.dark-mode .theme-toggle {
            color: var(--light-text);
        }
        
        .theme-toggle .fa-sun,
        .theme-toggle .fa-moon {
            transition: transform 0.3s ease;
        }
        
        .theme-toggle:hover {
            transform: scale(1.1);
        }



</style>
</head>
<body>
   <header>
        <nav>
            <div class="logo">
                <h1><a href="index.php">MotoRide</a></h1>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="cart.php" class="active">Cart</a></li> <!-- Cart is active on this page -->
                <li><a href="contact.php">Contact</a></li>
            </ul>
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
                    <button id="logoutBtn" class="btn" onclick="window.location.href='logout.php'">Logout</button>
                <?php
                } else {
                    // User is NOT logged in
                ?>
                    <div class="nav-buttons">
                <button id="theme-toggle" class="btn theme-toggle">
                    <i class="fas fa-sun"></i>
                </button>
                    <button id="loginBtn" class="btn" onclick="window.location.href='login.php'">Login</button>
                    <button id="signUpBtn" class="btn" onclick="window.location.href='signup.php'">Sign Up</button>
                <?php
                }
                ?>
                <!-- Cart button: Displays dynamic count using $total_items -->
                <button id="cartBtn" class="btn cart-btn" onclick="window.location.href='cart.php'">
                    <i class="fas fa-shopping-cart"></i> <span><?= $total_items ?></span>
                </button>

                <div class="hamburger">
                    <div class="line"></div>
                    <div class="line"></div>
                    <div class="line"></div>
                </div>
            </div>
        </nav>
    </header>


<main>
    <div class="breadcrumbs">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="bread-inner">
                        <ul class="bread-list">
                            <!-- Breadcrumbs content here if needed -->
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="shopping-cart section"> <!-- Reusing section class for consistent padding -->
        <div class="container">
            <div class="checkout-container">
                <h2>Checkout</h2>
                <div class="summary-line">
                    <p>Total Items:</p>
                    <p><?= $total_items ?></p>
                </div>
                <div class="summary-line">
                    <p>Total Amount:</p>
                    <p>$ <?= number_format($total_amount, 2) ?></p>
                </div>
                
                <form action="finalizecheckout.php" method="post">
                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" id="name" name="name" class="form-control" required
                               value="<?= ($isLoggedIn && isset($currentUser['full_name'])) ? htmlspecialchars($currentUser['full_name']) : '' ?>">
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label">Shipping Address</label>
                        <textarea id="address" name="address" class="form-control" rows="3" required
                        ><?= ($isLoggedIn && isset($currentUser['address'])) ? htmlspecialchars($currentUser['address']) : '' ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="payment_method" class="form-label">Payment Method</label>
                        <select id="payment_method" name="payment_method" class="form-select" required>
                            <option value="credit_card">Credit Card</option>
                            <option value="paypal">PayPal</option>
                            <option value="kpay">Kpay</option>
                            <option value="ayapay">AYApay</option>
                            <!-- Add more payment options if needed -->
                        </select>
                    </div>
                    <!-- Hidden fields to pass data to finalize_checkout.php -->
                    <input type="hidden" name="total_amount" value="<?= $total_amount ?>">
                    <input type="hidden" name="total_items" value="<?= $total_items ?>">
                    <button type="submit" class="btn-finalize-checkout">Finalize Checkout</button>
                </form>
            </div>
        </div>
    </div>

    <section class="shop-services section">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="single-service">
                        <i class="ti-rocket"></i>
                        <h4>Free Shipping</h4>
                        <p>Orders over $100</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="single-service">
                        <i class="ti-reload"></i>
                        <h4>Free Return</h4>
                        <p>Within 30 days returns</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="single-service">
                        <i class="ti-lock"></i>
                        <h4>Secure Payment</h4>
                        <p>100% secure payment</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="single-service">
                        <i class="ti-tag"></i>
                        <h4>Best Price</h4>
                        <p>Guaranteed price</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    
</main>

<footer>
    <div class="footer-content">
        <div class="footer-section">
            <h3>MotoRide</h3>
            <p>Your premier destination for quality motorbikes and accessories.</p>
            <div class="social-icons">
                <a href="#"><i class="fab fa-facebook"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-x"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
        <div class="footer-section">
            <h3>Quick Links</h3>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="bikes.php">Bikes</a></li>
                <li><a href="about.php">About Us</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="faq.php">FAQ</a></li>
            </ul>
        </div>
        <div class="footer-section">
            <h3>Contact Us</h3>
            <p><i class="fas fa-map-marker-alt"></i> 123 Bike Street, City, Country</p>
            <p><i class="fas fa-phone"></i> +1 234 567 8900</p>
            <p><i class="fas fa-envelope"></i> info@motoride.com</p>
        </div>
        <div class="footer-section">
            <h3>Newsletter</h3>
            <p>Subscribe to get updates on new arrivals and special offers.</p>
            <form class="newsletter-form">
                <input type="email" placeholder="Your Email">
                <button type="submit" class="btn-primary">Subscribe</button>
            </form>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2025 MotoRide. All Rights Reserved.</p>
    </div>
</footer>




<script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggleButton = document.getElementById('theme-toggle');
            const body = document.body;

            // Check for saved theme preference in localStorage
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme) {
                body.classList.add(savedTheme);
                if (savedTheme === 'dark-mode') {
                    toggleButton.innerHTML = '<i class="fas fa-moon"></i>';
                }
            }

            toggleButton.addEventListener('click', () => {
                body.classList.toggle('dark-mode');
                const isDarkMode = body.classList.contains('dark-mode');

                // Update the button icon
                toggleButton.innerHTML = isDarkMode ? '<i class="fas fa-moon"></i>' : '<i class="fas fa-sun"></i>';

                // Save the theme preference to localStorage
                localStorage.setItem('theme', isDarkMode ? 'dark-mode' : 'light-mode');
            });
        });
    </script>
   


<!-- Assuming these scripts are necessary for global functionality -->
<script src="js/jquery.min.js"></script>
<script src="js/jquery-migrate-3.0.0.js"></script>
<script src="js/jquery-ui.min.js"></script>
<script src="js/popper.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/colors.js"></script>
<script src="js/slicknav.min.js"></script>
<script src="js/owl-carousel.js"></script>
<script src="js/magnific-popup.js"></script>
<script src="js/waypoints.min.js"></script>
<script src="js/finalcountdown.min.js"></script>
<script src="js/nicesellect.js"></script>
<script src="js/flex-slider.js"></script>
<script src="js/scrollup.js"></script>
<script src="js/onepage-nav.min.js"></script>
<script src="js/easing.js"></script>
<script src="js/active.js"></script>
<script src="js/main.js"></script>

</body>
</html>
