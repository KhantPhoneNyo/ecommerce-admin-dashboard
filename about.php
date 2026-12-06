<?php
session_start(); // Ensure session is started at the very beginning

// Include necessary files
include("connect.php"); // Assuming this file returns the $pdo object
// Data.php might not be strictly needed for a static about page, but included for consistency
include("data.php"); // Assuming showAllProducts is here (or just ensuring $pdo is available)
require_once 'functions.php'; // Crucial for isLoggedIn() and getCurrentUser()

// --- PHP: Calculate initial cart item count for header display ---
$initialTotalItemsCount = 0; // Initialize to prevent "Undefined variable" warning

try {
    // Check if isLoggedIn function exists and user is logged in
    if (function_exists('isLoggedIn') && isLoggedIn()) {
        $currentUser = getCurrentUser(); // Get logged-in user data
        $username = htmlspecialchars($currentUser['username'] ?? 'User'); // Safely get username
        $userId = $currentUser['id'] ?? null; // Get user ID for cart lookup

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
        // For guest users, calculate total from $_SESSION['cart']
        $username = ''; // No username if not logged in
        if (isset($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                $initialTotalItemsCount += $item['qty'] ?? 0;
            }
        }
    }
} catch (Exception $e) {
    error_log("Error fetching initial cart count on about.php: " . $e->getMessage());
    // Keep $initialTotalItemsCount at its initialized 0 value on error
}

// Check login status again for direct HTML usage in the header
$isLoggedIn = (function_exists('isLoggedIn') && isLoggedIn());
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - MotoRide</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/about.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>



 /* Login Button Styling (adjusted to match image better) */
        #loginBtn {
            background-color: var(--dark-bg); /* Dark background matching header */
            color: var(--primary-color); /* Orange text */
            border: 1px solid var(--primary-color); /* Orange border */
            padding: 7px 15px; /* Adjusted padding to make it larger like in the image */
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
            padding: 7px 8px; /* Adjusted padding to match login button and image */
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
                <li><a href="about.php" class="active">About</a></li>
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
                <?php if ($isLoggedIn): ?>
                    <span style="color: white; margin-right: 1rem;">Welcome, <?php echo htmlspecialchars($username); ?>!</span>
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

    <main>
        <section class="about-hero">
            <div class="hero-content">
                <h1>Our Story</h1>
                <p>Passion, Performance, and the Open Road</p>
            </div>
        </section>

        <section class="about-content-section container">
            <div class="about-us-text">
                <h2>Who We Are</h2>
                <p>Welcome to MotoRide, where the roar of an engine meets the thrill of the open road. Founded in 2010 by a group of avid motorcycle enthusiasts, our mission has always been to provide fellow riders with not just bikes, but experiences that last a lifetime.</p>
                <p>We started small, with a dream of building a community where quality, passion, and customer satisfaction ride hand-in-hand. Today, MotoRide stands as a premier destination for motorcycle enthusiasts, offering a curated selection of the finest bikes, gear, and accessories.</p>

                <h2>Our Philosophy</h2>
                <p>At MotoRide, we believe that riding is more than just a hobby—it's a lifestyle. It's about freedom, adventure, and the unbreakable bond between rider and machine. Our philosophy is rooted in:</p>
                <ul>
                    <li><strong>Quality:</strong> Every bike and product we offer is rigorously inspected to meet the highest standards.</li>
                    <li><strong>Community:</strong> We foster a welcoming environment for all riders, from seasoned veterans to those just starting their journey.</li>
                    <li><strong>Innovation:</strong> We continuously seek out the latest advancements in motorcycle technology and design.</li>
                    <li><strong>Service:</strong> Our dedicated team is committed to providing exceptional support and expert advice.</li>
                </ul>

                <h2>Our Team</h2>
                <p>Our team comprises experienced riders, certified mechanics, and passionate customer service professionals who understand the nuances of the motorcycle world. We're here to guide you, answer your questions, and ensure you have everything you need for your next adventure.</p>

                <p>Thank you for choosing MotoRide. We look forward to being a part of your riding story.</p>
            </div>
            

            <div class="about-image">
                <img src="img/about2.jpg" alt="MotoRide Team" class="rounded-lg shadow-lg">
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
    <script src="js/main.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>
