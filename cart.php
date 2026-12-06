<?php
session_start(); // Ensure session is started at the very beginning

// Include necessary files
include("head.php"); // Assuming this file sets up your <head> and opening <body> tag
include("connect.php"); // Assuming this file returns the $pdo object
include("data.php"); // Assuming this contains functions like showAllProducts, showSpecificProduct
require_once 'functions.php'; // Crucial for isLoggedIn() and getCurrentUser()

// --- PHP: Original Cart Value Calculation (DO NOT CHANGE this section as per request) ---
$total_items = 0;
$total_price = 0;
$cart_summary = [];

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $product) {
        $total_items += $product['qty'];
        $total_price += $product['qty'] * $product['product_price'];
        $cart_summary[] = [
            'name' => htmlspecialchars($product['product_name']),
            'qty' => $product['qty'],
            'price' => $product['product_price'],
            'total' => $product['qty'] * $product['product_price']
        ];
    }
}

$tax = 5;
$total_amount = $total_price + $tax;
// --- END Original Cart Value Calculation ---


// --- PHP: Logic for Header's Conditional Display (Login/Logout, Username) ---
$isLoggedIn = false; // Default value
$username = '';      // Default value

try {
    // Check if isLoggedIn function exists and user is logged in
    if (function_exists('isLoggedIn') && isLoggedIn()) {
        $isLoggedIn = true; // Set flag
        $currentUser = getCurrentUser(); // Get logged-in user data
        $username = htmlspecialchars($currentUser['username'] ?? 'User'); // Safely get username
    }
} catch (Exception $e) {
    // Log any errors related to user status, but page can still render
    error_log("Error fetching user status on cart.php: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - MotoRide</title>
    <!-- Assuming these links are already in your head.php -->
    <link rel="stylesheet" href="css/styles.css"> <!-- Global styles -->
    <link rel="stylesheet" href="css/product.css"> <!-- Product specific styles, if any -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

    <!-- Link to your cart.css. Place it after other stylesheets
         so its rules can override others if needed. -->
    <link rel="stylesheet" href="css/cart.css">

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
            padding: 5px 12px;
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
            padding: 5px 15px;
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


  /* Login Button Styling (adjusted to match image better) */
        #loginBtn {
            background-color: var(--dark-bg); /* Dark background matching header */
            color: var(--primary-color); /* Orange text */
            border: 1px solid var(--primary-color); /* Orange border */
            padding: 3px 10px; /* Adjusted padding to make it larger like in the image */
            font-weight: bold; /* Make text bold */
            border-radius: 5px; /* Add some border-radius for rounded corners */
            cursor: pointer;
            transition: all 0.3s ease;
        }

        #loginBtn:hover {
            background-color: var(--primary-color); /* Orange background on hover */
            color: var(--light-text); /* White text on hover */
        }

        /* Sign Up Button Styling (adjusted to match image better) */
        #signUpBtn {
            background-color: var(--primary-color); /* This will make it orange */
            color: var(--light-text); /* White text for better contrast on orange */
            border: 1px solid var(--primary-color); /* Orange border */
            padding: 3px 10px; /* Adjusted padding to match login button and image */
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

    <div class="container my-5">
        <div class="row g-4">

            <div class="col-lg-8">
                <div class="cart-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="mb-0">🛍 Shopping Cart</h4>
                        <span><?= $total_items ?> item<?= $total_items > 1 ? 's' : '' ?></span>
                    </div>
                    <hr>

                    <?php if (!empty($_SESSION['cart'])): ?>
                        <?php foreach ($_SESSION['cart'] as $product): ?>
                            <form action="cartqtycontrol.php" method="post" class="mb-3 p-3 cart-card">
                                <div class="row align-items-center">
                                    <div class="col-md-2 text-center img-box">
                                        <!-- Original image path. Make sure $product['product_image'] is correct, or adjust. -->
                                        <img src="../admin/<?= htmlspecialchars($product['product_image']) ?>" alt="Product"
                                             class="img-fluid" style="max-height: 100px;">
                                    </div>
                                    <div class="col-md-4 text-center text-md-start mt-3 mt-md-0">
                                        <h6><?= htmlspecialchars($product['product_name']) ?></h6>
                                        <p class="mb-0 text-muted">$<?= number_format($product['product_price'], 2) ?></p>
                                        <input type="hidden" name="id" value="<?= $product['product_id'] ?>">
                                    </div>
                                    <div class="col-md-3 text-center">
                                        <button class="qty-btn" name="increase" type="submit">+</button>
                                        <input class="form-control d-inline text-center" type="number" value="<?= $product['qty'] ?>" readonly style="width: 60px;">
                                        <button class="qty-btn" name="decrease" type="submit">-</button>
                                    </div>
                                    <div class="col-md-3 text-center mt-2 mt-md-0">
                                        <button name="remove" type="submit" class="btn btn-outline-danger cart-btn">
                                            <i class="fa fa-trash"></i> Remove
                                        </button>
                                    </div>
                                </div>
                            </form>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center py-4">Your cart is empty. 🛒 Why not add some items?</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="order-summary">
                    <h5>Order Summary</h5>
                    <hr>
                    <?php if (!empty($cart_summary)): ?>
                        <ul class="list-group mb-3">
                            <?php foreach ($cart_summary as $item): ?>
                                <li class="list-group-item d-flex justify-content-between">
                                    <?= $item['name'] ?> (<?= $item['qty'] ?> × $<?= number_format($item['price'], 2) ?>)
                                    <span>$<?= number_format($item['total'], 2) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between">
                        <span>Price</span>
                        <span>$<?= number_format($total_price, 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Quantity</span>
                        <span><?= $total_items ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Tax</span>
                        <span>$<?= number_format($tax, 2) ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Total</span>
                        <span>$<?= number_format($total_amount, 2) ?></span>
                    </div>


                    <div class="d-flex justify-content-between mt-4">
                        <a href="products.php" class="text-danger continue-link">← Continue Shopping</a>
                        <form action="checkout.php" method="post">
                            <input type="hidden" name="total_amount" value="<?= $total_amount ?>">
                            <input type="hidden" name="total_items" value="<?= $total_items ?>">
                            <button type="submit" class="btn btn-danger cart-btn">Checkout</button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>MotoRide</h3>
                <p>Your premium destination for quality motorbikes and accessories.</p>
                <div class="social-icons">
                    <a href="https://www.facebook.com/"><i class="fab fa-facebook"></i></a>
                    <a href="https://www.instagram.com/"><i class="fab fa-instagram"></i></a>
                    <a href="https://twitter.com/"><i class="fab fa-x"></i></a>
                    <a href="https://www.youtube.com/user/YamahaMotorUSA"><i class="fab fa-youtube"></i></a>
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
    <script src="js/main.js"></script>
    <script src="js/auth.js"></script>









</body>
</html>
