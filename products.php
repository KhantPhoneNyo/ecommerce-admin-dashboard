<?php
session_start(); // Ensure session is started at the very beginning

// Use require_once for essential files to ensure they are included and the script halts if they are missing
require_once("head.php"); // Include head section, assuming it contains meta tags, title, and CSS links
require_once("connect.php"); // Capture the PDO object returned by connect.php
require_once("data.php"); // This file should contain showAllProducts, getDistinctCategories, getDistinctProductNames functions
require_once 'functions.php'; // This file should contain isLoggedIn() and getCurrentUser()

// Basic check to ensure PDO connection is established
if (!isset($pdo) || !$pdo) {
    error_log("products.php: PDO connection not established. Check connect.php.");
    // Handle the error gracefully: in a production environment, you might redirect or show a maintenance page.
    // For now, we'll display a user-friendly message and prevent further database operations.
    echo "<div style='color: red; text-align: center; padding: 20px;'>Database connection failed. Please check 'connect.php' and your database server.</div>";
    // Exit to prevent trying to use a non-existent PDO object
    exit();
}

// --- Fetch initial cart item count for header display ---
$initialTotalItemsCount = 0;
try {
    if (isLoggedIn()) {
        $userId = getCurrentUser()['id']; // Assumes getCurrentUser() returns an array with 'id'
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
    } else {
        // For non-logged-in users, retrieve from session
        if (isset($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                // Ensure 'qty' is used as per addtocart.php session structure
                $initialTotalItemsCount += $item['qty'];
            }
        }
    }
} catch (Exception $e) {
    error_log("Error fetching initial cart count on products.php: " . $e->getMessage());
    $initialTotalItemsCount = 0; // Default to 0 on error
}

// --- Filter Logic ---
// Sanitize and validate GET parameters
$selectedCategory = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_STRING);
$selectedName = filter_input(INPUT_GET, 'name', FILTER_SANITIZE_STRING);
$searchQuery = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);

// If filters are empty strings (e.g., from 'All Categories' selection), set to null for the function
if ($selectedCategory === '') $selectedCategory = null;
if ($selectedName === '') $selectedName = null;
if ($searchQuery === '') $searchQuery = null;


// Fetch products based on filters and search query
$products = showAllProducts($pdo, $selectedCategory, $selectedName, $searchQuery);
// Fetch distinct categories and product names for the filter dropdowns
$categories = getDistinctCategories($pdo);
$names = getDistinctProductNames($pdo);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Products - MotoRide</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/product.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <style>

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

        /* Styles for product card hover effect */
        .card {
            transition: transform 0.3s ease, box-shadow 0.3s ease; /* Smooth transition for hover effects */
        }

        .card:hover {
            transform: translateY(-5px); /* Lifts the card slightly */
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3); /* Increases shadow for depth */
        }

        /* NEW CSS FOR NAVIGATION LINK HOVER AND ACTIVE STATES */
        /* Assuming --primary-color is defined in styles.css or head.php's style block */
        /* If not, replace var(--primary-color) with #ff6600 or your desired orange */
        .nav-links a {
            position: relative;
            color: #ccc; /* Default text color for nav links */
            transition: color 0.3s ease;
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            background-color: #ff6600; /* Orange underline */
            left: 50%;
            bottom: -5px;
            transition: width 0.3s ease, left 0.3s ease;
        }

        .nav-links a:hover {
            color: #ff6600; /* Orange text on hover */
        }

        .nav-links a:hover::after {
            width: 100%;
            left: 0;
        }

        /* Active state for the current page link */
        .nav-links a.active {
            color: #ff6600; /* Orange text for active link */
        }

        .nav-links a.active::after {
            width: 100%;
            left: 0;
            background-color: #ff6600; /* Orange underline for active link */
        }

        /* Ensure .nav-links is flexible to accommodate links */
        .nav-links {
            display: flex; /* Make sure it's a flex container */
            gap: 20px; /* Space between links */
            list-style: none; /* Remove bullet points */
            padding: 0;
            margin: 0;
        }

        /* New styles for filter section */
        .filter-section {
            display: flex;
            justify-content: center; /* Center the filter forms */
            gap: 20px; /* Space between filter forms */
            margin-bottom: 30px;
            flex-wrap: wrap; /* Allow wrapping on smaller screens */
            padding: 15px;
            background-color: #f0f0f0; /* Light background for the filter bar */
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .filter-section form {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-section label {
            font-weight: bold;
            color: #555;
        }

        .filter-section select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.95em;
            background-color: white;
            cursor: pointer;
            min-width: 150px; /* Give select a minimum width */
        }

        .filter-section button {
            background-color: var(--primary-color, #ff6600); /* Use your primary color, with fallback */
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.95em;
            transition: background-color 0.3s ease;
        }

        .filter-section button:hover {
            background-color: #e65c00; /* Darker shade of primary color on hover */
        }

        /* Responsive adjustments for filter section */
        @media (max-width: 768px) {
            .filter-section {
                flex-direction: column;
                align-items: center;
                gap: 15px;
            }
            .filter-section form {
                width: 90%; /* Make forms take more width */
                justify-content: center;
            }
            .filter-section select {
                width: 100%;
                max-width: 250px; /* Max width for select */
            }
            .filter-section button {
                width: 100%;
                max-width: 250px;
            }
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

        /* New custom style for smaller product card buttons */
        .btn-product-card {
            padding: 5px 10px; /* Smaller padding */
            font-size: 0.85rem; /* Smaller font size */
            border-radius: 25px; /* Keep the rounded corners */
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
                <input type="search" name="search" placeholder="Search bikes..." aria-label="Search" value="<?= htmlspecialchars($searchQuery ?? '') ?>">
                <button type="submit">Search</button>
            </form>
            <div class="nav-buttons">
                <button id="theme-toggle" class="btn theme-toggle">
                    <i class="fas fa-sun"></i>
                </button>
                <?php if (!isLoggedIn()): ?>
                    <button id="loginBtn" class="btn" onclick="window.location.href='login.php'">Login</button>
                    <button id="signUpBtn" class="btn" onclick="window.location.href='signup.php'">Sign Up</button>
                <?php else: ?>
                    <button id="logoutBtn" class="btn" onclick="window.location.href='logout.php'">Logout</button>
                    <button id="profileBtn" class="btn" onclick="window.location.href='profile.php'">Profile</button>
                <?php endif; ?>

                <button id="cartBtn" class="btn cart-btn" onclick="window.location.href='cart.php'">
                    <i class="fas fa-shopping-cart"></i> <span id="cart-item-count"><?php echo $initialTotalItemsCount; ?></span>
                </button>
                <div class="hamburger">
                    <div class="line"></div>
                    <div class="line"></div>
                    <div class="line"></div>
                </div>
            </div>
        </nav>
    </header>

<div class="section" id="products-intro">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="section-heading">
                    <h2>Check Our Products</h2>
                    <span>View our exciting range of motorbikes.</span>
                </div>
            </div>
        </div>
    </div>
</div>

<section class="section" id="products-list">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="section-heading">
                    <h2>Our Motorbike Collection</h2>
                    <span>Find your perfect ride from our extensive selection</span>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="filter-section">
            <form action="products.php" method="GET">
                <label for="category-filter">Category:</label>
                <select name="category" id="category-filter" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>"
                            <?= ($selectedCategory === $cat) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($selectedName !== null): ?>
                    <input type="hidden" name="name" value="<?= htmlspecialchars($selectedName) ?>">
                <?php endif; ?>
                <?php if ($searchQuery !== null): ?>
                    <input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>">
                <?php endif; ?>
            </form>

            <form action="products.php" method="GET">
                <label for="name-filter">Name:</label> <select name="name" id="name-filter" onchange="this.form.submit()"> <option value="">All Names</option> <?php foreach ($names as $n): ?> <option value="<?= htmlspecialchars($n) ?>"
                            <?= ($selectedName === $n) ? 'selected' : '' ?>> <?= htmlspecialchars($n) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($selectedCategory !== null): ?>
                    <input type="hidden" name="category" value="<?= htmlspecialchars($selectedCategory) ?>">
                <?php endif; ?>
                <?php if ($searchQuery !== null): ?>
                    <input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>">
                <?php endif; ?>
            </form>

            <form action="products.php" method="GET">
                <button type="submit">Clear Filters</button>
            </form>

        </div>
    </div>
    <div class="container mt-5">
        <div class="row">
            <?php if (empty($products)): ?>
                <div class="col-12 text-center py-5">
                    <p style="font-size: 1.2em; color: #555;">No products found matching your criteria. Please try a different filter or search term.</p>
                </div>
            <?php else: ?>
                <?php foreach($products as $product): ?>
                <div class="col-lg-3 col-md-6 col-sm-12 mb-4 d-flex"> <div class="card pt-4 flex-fill" style="border-radius: 15px; overflow: hidden; box-shadow: 0 4px 8px rgba(0,0,0,0.2);">
                        <?php
                        // Prioritize 'product_image' if available, then 'image_url' or default to empty string.
                        $productImageSrc = htmlspecialchars($product['product_image'] ?? $product['image_url'] ?? '');

                        // Prepend '../admin/' as per your desired path if the image path is just a filename
                        // This assumes products.php is one level deeper than the 'admin' folder.
                        if (!empty($productImageSrc) && strpos($productImageSrc, '/') === false && strpos($productImageSrc, '\\') === false) {
                            $productImageSrc = '../admin/' . $productImageSrc;
                        }
                        ?>
                        <img src="<?= $productImageSrc ?>" class="card-img-top mx-auto" alt="<?= htmlspecialchars($product['product_name'] ?? $product['name'] ?? 'Product Image') ?>"
                            style="width: 150px; height: 150px; object-fit: contain;" onerror="this.onerror=null;this.src='https://placehold.co/150x150/cccccc/333333?text=Image+Not+Found';">
                        <div class="card-body" style="background-color: #f8f9fa;">
                            <h5 class="card-title" style="font-size: 1.25rem; font-weight: bold;"><?= htmlspecialchars($product['product_name'] ?? $product['name'] ?? 'N/A') ?></h5>
                            <p class="card-text" style="color: #6c757d;"><?= htmlspecialchars($product['product_category'] ?? $product['category'] ?? 'N/A') ?></p>
                            <p class="card-text mb-3" style="font-size: 1.25rem; font-weight: bold; color: #28a745;">$<?= number_format($product['product_price'] ?? $product['price'] ?? 0, 2) ?></p>
                            <p class="text-muted"><small><?= ($product['product_stock'] ?? $product['stock'] ?? 0) > 0 ? 'In Stock' : 'Out of Stock' ?></small></p>

                            <form action="addtocart.php" method="post" class="d-flex justify-content-between align-items-center mt-3">
                                <a href="productview.php?id=<?= htmlspecialchars($product['product_id'] ?? '')?>" class="btn btn-primary btn-product-card">View Product</a>
                                <input type="hidden" value="<?= htmlspecialchars($product['product_id'] ?? '') ?>" name="id">
                                <input type="hidden" value="products_page" name="goto"> <?php if (($product['product_stock'] ?? $product['stock'] ?? 0) > 0): ?>
                                    <button type="submit" class="btn btn-warning btn-product-card">Add to Cart</button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-secondary btn-product-card" disabled>Out of Stock</button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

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
                <li><a href="products.php">Bikes</a></li>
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
