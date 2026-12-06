<?php
// Enable error reporting for debugging purposes
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Start the session to manage user data
session_start();

// Include the header and other necessary files
include("head.php");
include("connect.php");
require_once 'functions.php';

// --- PHP: Calculate initial cart item count for header display ---
$initialTotalItemsCount = 0;
$isLoggedIn = false;
$username = '';

try {
    if (function_exists('isLoggedIn') && isLoggedIn()) {
        $isLoggedIn = true;
        $currentUser = getCurrentUser();
        $username = htmlspecialchars($currentUser['username'] ?? 'User');
        $userId = $currentUser['id'] ?? null;

        if ($userId) {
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
        if (isset($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                $initialTotalItemsCount += $item['qty'] ?? 0;
            }
        }
    }
} catch (Exception $e) {
    error_log("Error fetching initial cart count on orderhistory.php: " . $e->getMessage());
    $initialTotalItemsCount = 0;
}

// =============================================================
// Security Warning: This code bypasses login for demonstration.
// Do not use this in a production environment.
// =============================================================
$user_id = $_GET['user_id'] ?? 1; // Unsafely getting user_id from URL, defaults to 1
$orders = [];
$message = '';

if (empty($user_id)) {
    $message = '<p class="text-warning text-center">Please provide a user ID to view order history.</p>';
} else {
    try {
        $sql_orders = "
            SELECT
                o.order_id,
                o.order_date,
                o.total_amount,
                p.payment_type
            FROM
                orders o
            JOIN
                payment p ON o.payment_id = p.id
            WHERE
                o.user_id = :user_id
            ORDER BY
                o.order_date DESC
        ";
        $stmt_orders = $pdo->prepare($sql_orders);
        $stmt_orders->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt_orders->execute();
        $orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);

        if (empty($orders)) {
            $message = '<p class="text-info text-center">You have no orders yet. Start shopping!</p>';
        }

    } catch (PDOException $e) {
        $message = '<p class="text-danger text-center">Error fetching order history: ' . htmlspecialchars($e->getMessage()) . '</p>';
    } catch (Exception $e) {
        $message = '<p class="text-danger text-center">An application error occurred: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
}
// =============================================================
// End of modified section
// =============================================================
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History - MotoRide</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
/* Optional: Add specific styles for the terms section if needed */
        .terms-container {
            max-width: 900px;
            margin: 80px auto 50px auto; /* Adjust top margin to clear header */
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            line-height: 1.6;
            color: #333;
        }

        .terms-container h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 2.5em;
            font-weight: 700;
        }

        .terms-container h2 {
            color: #555;
            margin-top: 30px;
            margin-bottom: 15px;
            font-size: 1.8em;
            font-weight: 600;
        }

        .terms-container p {
            margin-bottom: 15px;
            text-align: justify;
        }

        .terms-container ol, .terms-container ul {
            margin-bottom: 15px;
            margin-left: 20px;
        }

        .terms-container li {
            margin-bottom: 8px;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .terms-container {
                margin: 60px 15px 30px 15px;
                padding: 20px;
            }
            .terms-container h1 {
                font-size: 2em;
            }
            .terms-container h2 {
                font-size: 1.5em;
            }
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





        .page-title {
            color: var(--primary-color, #ff6600);
            font-weight: bold;
            text-align: center;
            margin-bottom: 2rem;
            position: relative;
            padding-bottom: 10px;
        }

        .page-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background-color: var(--accent-color, #ff8c00);
            border-radius: 2px;
        }
        
        .order-card {
            background-color: var(--card-bg, #fff);
            border: 1px solid var(--border-color, #e0e0e0);
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
        }

        .order-header {
            background-color: var(--light-bg, #f8f9fa);
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color, #e9ecef);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            color: var(--text-color, #333);
        }
        
        body.dark-mode .order-header {
            background-color: #2c2c2c;
            border-bottom: 1px solid #444;
            color: #e0e0e0;
        }

        .order-summary-info {
            display: flex;
            gap: 1.5rem;
        }

        .order-summary-item strong {
            color: var(--primary-color, #ff8c00);
            font-weight: 700;
        }
        
        .order-details-body {
            padding: 1.5rem;
            background-color: var(--light-bg, #fff);
            border-top: 1px solid var(--border-color, #e9ecef);
        }

        body.dark-mode .order-details-body {
            background-color: #1e1e1e;
            border-top: 1px solid #333;
        }
        
        .order-details-body h5 {
            color: var(--text-color, #333);
            font-weight: 600;
            margin-bottom: 1rem;
        }

        body.dark-mode .order-details-body h5 {
            color: #e0e0e0;
        }

        .order-details-body .table {
            color: var(--text-color, #333);
        }
        
        body.dark-mode .order-details-body .table {
            color: #e0e0e0;
        }

        .order-details-body .table thead th {
            background-color: var(--light-bg, #f8f9fa);
            border-bottom: 2px solid var(--border-color, #dee2e6);
            color: var(--text-color, #333);
        }

        body.dark-mode .order-details-body .table thead th {
            background-color: #2c2c2c;
            border-bottom: 2px solid #444;
            color: #e0e0e0;
        }

        .order-details-body .table tbody tr:hover {
            background-color: var(--border-color, #f1f1f1);
        }
        
        body.dark-mode .order-details-body .table tbody tr:hover {
            background-color: #2c2c2c;
        }
        
        .table-striped > tbody > tr:nth-of-type(odd) > * {
            background-color: var(--card-bg, #f8f9fa);
        }
        
        body.dark-mode .table-striped > tbody > tr:nth-of-type(odd) > * {
            background-color: #242424;
        }
        
        .btn-primary-orange {
            background-color: var(--primary-color, #ff6600);
            border-color: var(--primary-color, #ff6600);
            color: #fff;
            font-weight: 600;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .btn-primary-orange:hover {
            background-color: var(--accent-color, #e65c00);
            border-color: var(--accent-color, #e65c00);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        /* Adjustments for dark mode on the whole page */
        body.dark-mode .container {
            background-color: var(--dark-bg, #121212);
        }
        body.dark-mode .text-info {
            color: #90caf9 !important; /* Light blue for info messages */
        }
        body.dark-mode .text-danger {
            color: #ef9a9a !important; /* Light red for danger messages */
        }
        
        /* ... your existing styles ... */

    /* Remove underline from all footer links */
    .footer-section.links ul li a {
        text-decoration: none;
    }

    /* Your existing CSS rules should remain */
    .page-title {
        color: var(--primary-color, #ff6600);
        font-weight: bold;
        text-align: center;
        margin-bottom: 2rem;
        position: relative;
        padding-bottom: 10px;
    }

    /* ... all other styles ... */
    
    /* Remove underline from all links inside the nav */
    .nav-links a {
        text-decoration: none;
        border-bottom: none;
    }

    /* Also remove the underline from the active link, as a different rule might apply it */
    .nav-links a.active {
        text-decoration: none;
        border-bottom: none;
    }

    /* To remove the underline from "MotoRide," you'll need to find the specific CSS rule for its parent element or the link itself, and add 'text-decoration: none;' to it. */
    .logo a {
        text-decoration: none;
        border-bottom: none;
    } 


    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <header>
        <nav>
            <div class="logo">
                <h1><a href="index.php">MotoRide</a></h1>
            </div>
            <ul class="nav-links">
                <li><a href="index.php" class="">Home</a></li>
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
                <button id="theme-toggle" class="btn theme-toggle">
                    <i class="fas fa-sun"></i>
                </button>
                <button id="loginBtn" class="btn" onclick="window.location.href='login.php'">Login</button>
                <button id="signUpBtn" class="btn" onclick="window.location.href='signup.php'">Sign Up</button>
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

    <main class="container my-5 flex-grow-1">
        <h1 class="page-title">Your Order History</h1>

        <?= $message ?>

        <?php if (!empty($orders)): ?>
            <div class="row justify-content-center">
                <div class="col-md-10 col-lg-8">
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div class="order-header d-flex justify-content-between align-items-center">
                                <div class="fw-bold">
                                    Order #<?= htmlspecialchars($order['order_id']) ?>
                                </div>
                                <div class="order-summary-info">
                                    <div class="order-summary-item">
                                        <strong>Date:</strong> <span><?= date('M d, Y', strtotime($order['order_date'])) ?></span>
                                    </div>
                                    <div class="order-summary-item">
                                        <strong>Total:</strong> <span>$<?= number_format($order['total_amount'], 2) ?></span>
                                    </div>
                                    <div class="order-summary-item d-none d-md-block">
                                        <strong>Payment:</strong> <span><?= htmlspecialchars($order['payment_type']) ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="order-details-body">
                                <h5 class="text-secondary">Items in this Order:</h5>
                                <?php
                                // Fetch order details for the current order
                                $sql_order_items = "
                                    SELECT
                                        od.qty,
                                        p.product_name,
                                        p.product_price as price
                                    FROM
                                        orderdetails od
                                    JOIN
                                        products p ON od.product_id = p.product_id
                                    WHERE
                                        od.order_id = :order_id
                                ";
                                $stmt_order_items = $pdo->prepare($sql_order_items);
                                $stmt_order_items->bindParam(':order_id', $order['order_id'], PDO::PARAM_INT);
                                $stmt_order_items->execute();
                                $order_items = $stmt_order_items->fetchAll(PDO::FETCH_ASSOC);

                                if (!empty($order_items)):
                                ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Product</th>
                                                    <th>Quantity</th>
                                                    <th>Price</th>
                                                    <th>Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($order_items as $item): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                                                        <td><?= htmlspecialchars($item['qty']) ?></td>
                                                        <td>$<?= number_format($item['price'], 2) ?></td>
                                                        <td>$<?= number_format($item['qty'] * $item['price'], 2) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No items found for this order.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="text-center mt-5">
            <a href="products.php" class="btn btn-primary-orange btn-lg">Continue Shopping</a>
        </div>
    </main>

    <footer class="footer mt-auto">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section about">
                    <h3>About MotoRide</h3>
                    <p>We are a leading provider of high-quality motorcycles and accessories.</p>
                    <div class="socials">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                <div class="footer-section links">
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
                <div class="footer-section contact">
                    <h3>Contact Us</h3>
                    <p><i class="fas fa-map-marker-alt"></i> 123 Bike Street, City, Country</p>
                    <p><i class="fas fa-phone"></i> +1 234 567 8900</p>
                    <p><i class="fas fa-envelope"></i> info@motoride.com</p>
                </div>
                <div class="footer-section newsletter">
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
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggleButton = document.getElementById('theme-toggle');
            const body = document.body;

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

                toggleButton.innerHTML = isDarkMode ? '<i class="fas fa-moon"></i>' : '<i class="fas fa-sun"></i>';
                localStorage.setItem('theme', isDarkMode ? 'dark-mode' : 'light-mode');
            });
        });
    </script>
</body>
</html>