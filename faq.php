<?php
session_start(); // Ensure session is started at the very beginning

// Include necessary files
include("connect.php"); // Assuming this file returns the $pdo object
// data.php might not be strictly needed for FAQ, but included for consistency if it defines shared functions
include("data.php"); // Or comment out if not actually used for fetching FAQ data from DB
require_once 'functions.php'; // Crucial for isLoggedIn() and getCurrentUser()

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
    error_log("Error fetching cart data or user status on faq.php: " . $e->getMessage());
    // On error, default values remain, ensuring page still loads
}

// FAQ data - you can fetch this from a database if needed
$faqItems = [
    [
        "question" => "What types of motorcycles does MotoRide offer?",
        "answer" => "MotoRide offers a wide range of motorcycles including sport bikes, cruisers, touring bikes, dirt bikes, and scooters from various leading manufacturers. We cater to both new riders and experienced enthusiasts.",
    ],
    [
        "question" => "Do you offer financing options for motorcycle purchases?",
        "answer" => "Yes, we provide flexible financing solutions to help you purchase your dream motorcycle. Our finance team works with multiple lenders to offer competitive rates and terms tailored to your budget. Contact us or visit our showroom to learn more.",
    ],
    [
        "question" => "Can I schedule a test ride?",
        "answer" => "We encourage test rides to ensure you find the perfect fit. You can schedule a test ride by contacting our sales team via phone or email, or by visiting our showroom during business hours. Please bring a valid motorcycle license.",
    ],
    [
        "question" => "What kind of maintenance and service do you provide?",
        "answer" => "Our certified technicians offer comprehensive maintenance and repair services, including routine oil changes, tire replacements, engine diagnostics, brake services, and major overhauls. We use genuine parts and state-of-the-art equipment.",
    ],
    [
        "question" => "Do you sell motorcycle parts and accessories?",
        "answer" => "Yes, we have a fully stocked parts and accessories department. Whether you need performance upgrades, safety gear, apparel, or replacement parts, our team can help you find exactly what you're looking for. Custom orders are also available.",
    ],
    [
        "question" => "What is your return policy?",
        "answer" => "Our return policy varies depending on the product type (motorcycles, parts, apparel). Please refer to your purchase agreement or contact our customer service team for specific details regarding returns and exchanges.",
    ],
    [
        "question" => "How can I sell my motorcycle to MotoRide?",
        "answer" => "We are always looking for quality used motorcycles. You can contact our sales department to get an appraisal for your bike. We offer fair market value and a hassle-free selling process.",
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - MotoRide</title>
    <!-- Link to your main stylesheet for common site-wide styles (e.g., header, footer, basic typography) -->
    <link rel="stylesheet" href="css/styles.css">
    <!-- Link to the specific stylesheet for the FAQ page's unique sections and layouts -->
    <link rel="stylesheet" href="css/faq.css">
    <!-- Link to Font Awesome for various icons used throughout the site (e.g., checkmarks, social icons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Optional: Add custom styles if they are NOT in styles.css -->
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

    <section class="faq-hero">
        <div>
            <h1>Frequently Asked Questions</h1>
            <p>Find answers to common questions about MotoRide and our services.</p>
        </div>
    </section>

    <div class="faq-container">
        <div class="faq-section">
            <h2>Your Questions, Answered</h2>
            <div class="faq-list">
                <?php foreach ($faqItems as $index => $item): ?>
                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleAnswer(this)">
                            <i class="fas fa-plus-circle icon-plus"></i>
                            <i class="fas fa-minus-circle icon-minus" style="display: none;"></i>
                            <h3><?php echo htmlspecialchars($item['question']); ?></h3>
                        </div>
                        <div class="faq-answer" style="display: none;">
                            <p><?php echo htmlspecialchars($item['answer']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="still-have-questions">
            <h2>Still Have Questions?</h2>
            <p>If you couldn't find the answer you were looking for, feel free to reach out to us directly.</p>
            <div class="contact-buttons">
                <a href="contact.php" class="btn-contact"><i class="fas fa-envelope"></i> Contact Us</a>
                <a href="tel:+1555123BIKE" class="btn-call"><i class="fas fa-phone"></i> Call Us</a>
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

    <script src="js/main.js"></script>
    <script>
        function toggleAnswer(element) {
            const answer = element.nextElementSibling;
            const plusIcon = element.querySelector('.icon-plus');
            const minusIcon = element.querySelector('.icon-minus');

            if (answer.style.display === "block") {
                answer.style.display = "none";
                plusIcon.style.display = "inline-block";
                minusIcon.style.display = "none";
            } else {
                answer.style.display = "block";
                plusIcon.style.display = "none";
                minusIcon.style.display = "inline-block";
            }
        }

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

    </script>
</body>
</html>
