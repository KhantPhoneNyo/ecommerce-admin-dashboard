<?php
session_start();

// Include necessary files
include("connect.php");
include("data.php");
require_once 'functions.php';

// --- PHP: Calculate initial cart item count for header display ---
$initialTotalItemsCount = 0;
try {
    if (function_exists('isLoggedIn') && isLoggedIn()) {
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
        $username = '';
        if (isset($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                $initialTotalItemsCount += $item['qty'] ?? 0;
            }
        }
    }
} catch (Exception $e) {
    error_log("Error fetching initial cart count on faq.php: " . $e->getMessage());
}

$isLoggedIn = (function_exists('isLoggedIn') && isLoggedIn());
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - MotoRide</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Dark Mode Toggle Switch styles */
        .dark-mode-toggle {
            width: 55px;
            height: 30px;
            background-color: #ff6600;
            border-radius: 15px;
            position: relative;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-right: 15px;
            border: 1px solid #ff6600;
        }

        .dark-mode-toggle .slider {
            position: absolute;
            top: 2px;
            left: 2px;
            width: 26px;
            height: 26px;
            background-color: white;
            border-radius: 50%;
            transition: transform 0.3s;
        }

        .dark-mode-toggle .slider .icon {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: #ff6600;
            font-size: 14px;
        }

        body.dark-mode .dark-mode-toggle {
            background-color: #333;
            border: 1px solid #ccc;
        }

        body.dark-mode .dark-mode-toggle .slider {
            transform: translateX(25px);
        }

        body.dark-mode .dark-mode-toggle .slider .icon {
            color: #ff6600;
        }

        /* General dark mode styles for the rest of the page */
        body.dark-mode {
            background-color: #121212;
            color: #f1f1f1;
        }

        body.dark-mode header, body.dark-mode footer {
            background-color: #1e1e1e;
        }

        body.dark-mode .nav-links a {
            color: #f1f1f1;
        }
        
        body.dark-mode .logo a,
        body.dark-mode .footer-section h3 {
            color: #ff6600;
        }

        body.dark-mode .search-form input[type="search"] {
            background-color: #2c2c2c;
            color: #f1f1f1;
            border-color: #444;
        }
        
        body.dark-mode .search-form button {
            background-color: #ff6600;
            color: white;
        }

        /* FAQ page specific styles */
        .faq-container {
            max-width: 900px;
            margin: 80px auto 50px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        
        body.dark-mode .faq-container {
            background-color: #1e1e1e;
            color: #f1f1f1;
            box-shadow: 0 4px 10px rgba(255, 255, 255, 0.1);
        }

        .faq-container h1 {
            text-align: center;
            font-size: 2.5em;
            color: #333;
            margin-bottom: 40px;
        }
        
        body.dark-mode .faq-container h1 {
            color: #f1f1f1;
        }

        .faq-item {
            margin-bottom: 30px;
        }
        .faq-item h3 {
            font-size: 1.5em;
            color: #ff6600;
            margin-bottom: 10px;
        }
        .faq-item p {
            font-size: 1em;
            line-height: 1.6;
            color: #666;
        }
        body.dark-mode .faq-item p {
            color: #cccccc;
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
                <li><a href="cart.php">Cart</a></li>
                <li><a href="contact.php">Contact</a></li>
                 <form action="products.php" method="GET" class="search-form">
                <input type="search" name="search" placeholder="Search bikes..." aria-label="Search">
                <button type="submit">Search</button>
            </form>
            <div class="nav-buttons">
                <div id="darkModeToggle" class="dark-mode-toggle">
                    <div class="slider">
                        <i class="fas fa-sun icon"></i>
                    </div>
                </div>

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

    <main>
        <section class="faq-container">
            <h1>Frequently Asked Questions</h1>
            
            <div class="faq-item">
                <h3>How do I place an order?</h3>
                <p>To place an order, simply browse our product catalog, add the items you wish to purchase to your cart, and proceed to checkout. You can either log in to your existing account or checkout as a guest. Follow the on-screen instructions to provide your shipping and payment details.</p>
            </div>

            <div class="faq-item">
                <h3>What payment methods do you accept?</h3>
                <p>We accept a variety of payment methods, including major credit cards (Visa, Mastercard, American Express), PayPal, and other secure payment gateways. You will see all available options during the checkout process.</p>
            </div>

            <div class="faq-item">
                <h3>What is your shipping policy?</h3>
                <p>We offer various shipping options. Shipping costs and delivery times depend on your location and the selected shipping method. You will receive a tracking number via email once your order has been shipped to monitor its progress.</p>
            </div>

            <div class="faq-item">
                <h3>How can I return a product?</h3>
                <p>We have a 30-day return policy. If you are not satisfied with your purchase, you can return the item within 30 days of receiving it for a full refund or exchange. The item must be in its original condition. Please contact our customer support team to initiate a return.</p>
            </div>

            <div class="faq-item">
                <h3>Is it safe to shop on your website?</h3>
                <p>Yes, we take security very seriously. Our website uses SSL encryption to protect your personal and payment information. We do not store your credit card details on our servers.</p>
            </div>
        </section>
    </main>

    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>MotoRide</h3>
                <p>Your premier destination for quality motorbikes and accessories.</p>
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
                    <li><a href="help.php">Help</a></li>


                    
            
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

    <script src="js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const darkModeToggle = document.getElementById('darkModeToggle');
            const body = document.body;

            // Check for saved preference in local storage on page load
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                body.classList.add('dark-mode');
                darkModeToggle.querySelector('.icon').classList.remove('fa-sun');
                darkModeToggle.querySelector('.icon').classList.add('fa-moon');
            } else {
                body.classList.remove('dark-mode');
                darkModeToggle.querySelector('.icon').classList.remove('fa-moon');
                darkModeToggle.querySelector('.icon').classList.add('fa-sun');
            }

            // Toggle dark mode on button click
            darkModeToggle.addEventListener('click', () => {
                body.classList.toggle('dark-mode');
                
                // Save preference to local storage
                if (body.classList.contains('dark-mode')) {
                    localStorage.setItem('theme', 'dark');
                    darkModeToggle.querySelector('.icon').classList.remove('fa-sun');
                    darkModeToggle.querySelector('.icon').classList.add('fa-moon');
                } else {
                    localStorage.setItem('theme', 'light');
                    darkModeToggle.querySelector('.icon').classList.remove('fa-moon');
                    darkModeToggle.querySelector('.icon').classList.add('fa-sun');
                }
            });
        });
    </script>
</body>
</html>
