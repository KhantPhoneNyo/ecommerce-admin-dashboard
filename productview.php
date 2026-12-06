<?php
session_start(); // Ensure session is started at the very beginning

// Include necessary files
include("head.php"); // Assuming this file sets up your <head> and opening <body> tag
include("connect.php"); // Assuming this file returns the $pdo object
include("data.php"); // Assuming this contains functions like showSpecificProduct
require_once 'functions.php'; // Crucial for isLoggedIn() and getCurrentUser()

// --- PHP: Calculate cart item count and determine login status for header display ---
$initialTotalItemsCount = 0; // Initialize to prevent "Undefined variable" warning

// Variables for conditional header display (Login/Logout buttons)
$isLoggedIn = false; // Default value


try {
    // Check if isLoggedIn function exists and user is logged in
    if (function_exists('isLoggedIn') && isLoggedIn()) {
        $isLoggedIn = true; // Set flag
        $currentUser = getCurrentUser(); // Get logged-in user data
        $username = htmlspecialchars($currentUser['username'] ?? 'User'); // Safely get username
        $userId = $currentUser['id'] ?? null; // Get user ID for database cart lookup

        // Fetch cart items count from DB for logged-in user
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
    error_log("Error fetching cart data or user status on productview.php: " . $e->getMessage());
    // On error, default values remain, ensuring page still loads
}

// Sanitize the ID from GET request
$id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);

// Fetch the specific product from the database using its ID
$product = null; // Initialize product to null
if ($id) {
    $product = showSpecificProduct($pdo, $id);
}

// Prepare image source, including a fallback for missing or incorrect paths
$productImageSrc = 'https://placehold.co/500x400/cccccc/333333?text=Image+Not+Found'; // Default placeholder
if ($product && !empty($product['product_image'])) {
    $tempPath = htmlspecialchars($product['product_image']);
    // Adjust path based on your server structure. This is a common pattern for images from admin.
    if (strpos($tempPath, 'admin/') === false && strpos($tempPath, '../admin/') === false) {
         $productImageSrc = '../admin/' . $tempPath;
    } else {
         $productImageSrc = $tempPath; // Use as is if it already contains the relative path
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Detail - <?= htmlspecialchars($product['product_name'] ?? 'MotoRide') ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        /* Global Styles for the new design */
        :root {
            --dark-bg: #121212;
            --dark-panel: #1e1e1e;
            --text-color: #f0f0f0;
            --accent-color: #ff6600;
            --secondary-accent: #ffb74d;
        }

        body {
            background-color: var(--dark-bg);
            color: var(--text-color);
            min-height: 100vh;
        }
        
        .product-main-container {
            padding: 0;
            margin-top: 50px;
            margin-bottom: 50px;
        }
        .product-image-panel {
            background-color: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            border-radius: 1rem 0 0 1rem;
        }
        .product-details-panel {
            background-color: var(--dark-panel);
            padding: 4rem;
            border-radius: 0 1rem 1rem 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        @media (max-width: 992px) {
            .product-image-panel { border-radius: 1rem 1rem 0 0; }
            .product-details-panel { border-radius: 0 0 1rem 1rem; }
        }

        /* Product image */
        .product-main-image {
            width: 100%;
            height: auto;
            max-height: 500px;
            object-fit: contain;
            filter: drop-shadow(0 0 10px rgba(255, 102, 0, 0.4));
            transition: transform 0.3s ease;
        }
        .product-main-image:hover {
            transform: scale(1.03);
        }

        /* Product details */
        .product-title {
            font-size: 3.5rem;
            font-weight: 700;
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }
        .product-price {
            font-size: 2.5rem;
            font-weight: 600;
            color: var(--secondary-accent);
            margin-bottom: 1.5rem;
        }
        .product-stock {
            color: #28a745;
            font-weight: 500;
            margin-top: 1rem;
        }
        .stars { list-style: none; padding: 0; margin: 0.5rem 0; color: #ffc107; }
        .stars li { display: inline-block; }

        .product-description-text {
            margin-top: 2rem;
            line-height: 1.8;
            color: #b0b0b0;
        }

        /* Quantity and CTA */
        .quantity-selector-container {
            display: flex;
            align-items: center;
            margin-top: 3rem;
        }
        .quantity-label {
            font-size: 1.2rem;
            color: var(--text-color);
            margin-right: 1rem;
        }
        .quantity-input {
            width: 80px;
            text-align: center;
            font-size: 1.1rem;
            background-color: #333;
            color: var(--text-color);
            border: 1px solid #555;
            border-radius: 0.5rem;
        }
        .btn-add-to-cart {
            background-color: var(--accent-color);
            color: #fff;
            border: none;
            padding: 0.8rem 2.5rem;
            font-size: 1.2rem;
            font-weight: 600;
            border-radius: 50px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .btn-add-to-cart:hover {
            background-color: #e65c00;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(255, 102, 0, 0.4);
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

/* Dark Mode Styles */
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
                <li><a href="products.php" class="active">Products</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="cart.php">Cart</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
            <form action="products.php" method="GET" class="search-form">
                <input type="search" name="search" placeholder="Search bikes..." aria-label="Search">
                <button type="submit">Search</button>
            </form>
             <div class="nav-buttons">
                <button id="theme-toggle" class="btn theme-toggle">
                    <i class="fas fa-sun"></i>
            <div class="nav-buttons">
                <?php if ($isLoggedIn): ?>
                    <span>Hello, <?= $username ?></span>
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

    <main class="container-fluid product-main-container">
        <?php if ($product): ?>
            <div class="row gx-0 product-card-container">
                <div class="col-lg-7 product-image-panel">
                    <img src="<?= $productImageSrc ?>"
                         alt="<?= htmlspecialchars($product['product_name']) ?>"
                         class="product-main-image"
                         onerror="this.onerror=null;this.src='https://placehold.co/800x600/333333/cccccc?text=Image+Not+Found';">
                </div>

                <div class="col-lg-5 product-details-panel">
                    <h1 class="product-title"><?= htmlspecialchars($product['product_name']) ?></h1>
                    <p class="product-price">$<?= number_format($product['product_price'], 2) ?></p>
                    
                    <ul class="stars p-0 m-0 d-inline-block">
                        <li><i class="fa fa-star"></i></li>
                        <li><i class="fa fa-star"></i></li>
                        <li><i class="fa fa-star"></i></li>
                        <li><i class="fa fa-star"></i></li>
                        <li><i class="fa fa-star"></i></li>
                    </ul>

                    <p class="product-stock mt-2">
                        Stock: <?= htmlspecialchars($product['product_stock']) ?>
                    </p>

                    <div class="product-description-text">
                        <h4>Description</h4>
                        <p><?= htmlspecialchars($product['product_description'] ?? 'No description available for this product.') ?></p>
                    </div>

                    <form action="addtocart.php" method="post">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($product['product_id']) ?>">
                        
                    

                        <button type="submit" class="btn btn-add-to-cart mt-4">
                            <i class="fas fa-cart-plus me-2"></i> Add To Cart
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center p-5 text-light">
                <h1 class="display-4">Product Not Found</h1>
                <p class="lead">The product you are looking for does not exist.</p>
                <a href="products.php" class="btn btn-add-to-cart mt-3">Go Back to Products</a>
            </div>
        <?php endif; ?>
    </main>

    <?php // include("footer.php"); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="js/custom.js"></script>
    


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
                    <li><a href="products.php">Products</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="cart.php">Cart</a></li>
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
            <p>© 2025 MotoRide. All Rights Reserved.</p>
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

</body>
</html>
