<?php
session_start();
include("head.php"); // Assuming this includes your <head> and opening <body> tag

// Include other necessary PHP files
include("connect.php");
include("data.php");
require_once 'functions.php'; // Crucial for isLoggedIn() and getCurrentUser()

// --- PHP: Calculate initial cart item count for header display ---
$initialTotalItemsCount = 0;
try {
    if (function_exists('isLoggedIn') && isLoggedIn()) {
        $userId = getCurrentUser()['id'];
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
        if (isset($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                $initialTotalItemsCount += $item['qty'] ?? 0;
            }
        }
    }
} catch (Exception $e) {
    error_log("Error fetching initial cart count on index.php: " . $e->getMessage());
}

$allProducts = showAllProducts($pdo);
$featuredProducts = array_slice($allProducts, 0, 4);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MotoRide - Premium Motorbikes</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
                <li><a href="index.php" class="active">Home</a></li>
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

    <main>
        <section class="hero">
        <div class="hero-background">
            <img src="img/bike.jpg " alt="Bike" class="bike">
        </div>
            <div class="hero-content">
                <h1>Ride with Confidence</h1>
                <p>Discover our premium collection of motorbikes for every rider</p>
                <button class="btn-primary" onclick="window.location.href='products.php'">Shop Now</button>
            </div>
        </section>

        <section class="featured">
            <h2>Featured Bikes</h2>
            <div class="products-grid">
                <?php if (!empty($featuredProducts)): ?>
                    <?php foreach ($featuredProducts as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php
                                $productImageSrc = htmlspecialchars($product['product_image'] ?? $product['image_url'] ?? '');
                                if (!empty($productImageSrc) && strpos($productImageSrc, '/') === false && strpos($productImageSrc, '\\') === false) {
                                     $productImageSrc = '../admin/' . $productImageSrc;
                                }
                                ?>
                                <img src="<?= $productImageSrc ?>" alt="<?= htmlspecialchars($product['product_name'] ?? 'Product Image') ?>"
                                     onerror="this.onerror=null;this.src='https://placehold.co/200x200/cccccc/333333?text=Image+Not+Found';">
                                <div class="product-tag">New</div>
                            </div>
                            <div class="product-info">
                                <h3><?= htmlspecialchars($product['product_name'] ?? 'N/A') ?></h3>
                                <p class="product-category"><?= htmlspecialchars($product['product_category'] ?? 'N/A') ?></p>
                                <div class="product-price">
                                    <span class="price">$<?= number_format($product['product_price'] ?? 0, 2) ?></span>
                                    <form action="addtocart.php" method="post" style="display:inline;">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($product['product_id'] ?? '') ?>">
                                        <input type="hidden" name="goto" value="indexpage">
                                        <button type="submit" class="add-to-cart"><i class="fas fa-shopping-cart"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No featured products available.</p>
                <?php endif; ?>
            </div>
            <div class="view-more">
                <button class="btn-secondary" onclick="window.location.href='products.php'">View All Products</button>
            </div>
        </section>

        <section class="categories">
            <h2>Browse by Category</h2>
            <div class="category-grid">
                <div class="category-card" onclick="window.location.href='products.php?search=&name=yamaha'">
                    <img src= "img/yamaha logo.webp"  alt="Yamaha logo" class="yamaha logo">
                    <h3>Yamaha</h3>
                </div>
                <div class="category-card" onclick="window.location.href='products.php?search=&name=honda'">
                    <img src= "img/honda logo.jpg"  alt="Honda logo" class="honda logo">
                    <h3>Honda</h3>
                </div>
                <div class="category-card" onclick="window.location.href='products.php?search=&name=kawasaki'">
                    <img src= "img/kawasaki logo.png"  alt="Kawasaki logo" class="kawasaki logo">
                    <h3>Kawasaki</h3>
                </div>
                <div class="category-card" onclick="window.location.href='products.php?search=&name=ducati'">
                    <img src= "img/ducati logo.png"  alt="Ducati logo" class="ducati logo">
                    <h3>Ducati</h3>
                </div>
            </div>
        </section>

        <section class="testimonials">
            <h2>What Our Customers Say</h2>
            <div class="testimonial-container">
                <div class="testimonial">
                    <div class="stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p>"The Sport Racer X1 is everything I wanted in a bike. Fast, responsive, and turns heads everywhere I go!"</p>
                    <div class="customer">
                        <h4>Michael R.</h4>
                    </div>
                </div>
                <div class="testimonial">
                    <div class="stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                    <p>"Customer service was excellent. They helped me find the perfect cruiser for my long rides. Couldn't be happier!"</p>
                    <div class="customer">
                        <h4>Sarah L.</h4>
                    </div>
                </div>
            </div>
        </section>

        <section class="terms-container">
            <h1>Terms and Conditions</h1>
            <p>Welcome to MotoRide! These terms and conditions outline the rules and regulations for the use of MotoRide's Website, located at [Your Website URL].</p>
            <p>By accessing this website we assume you accept these terms and conditions. Do not continue to use MotoRide if you do not agree to take all of the terms and conditions stated on this page.</p>

            <h2>1. Intellectual Property Rights</h2>
            <p>Other than the content you own, under these Terms, MotoRide and/or its licensors own all the intellectual property rights and materials contained in this Website. You are granted a limited license only for purposes of viewing the material contained on this Website.</p>

            <h2>2. Restrictions</h2>
            <p>You are specifically restricted from all of the following:</p>
            <ul>
                <li>Publishing any Website material in any other media;</li>
                <li>Selling, sublicensing and/or otherwise commercializing any Website material;</li>
                <li>Publicly performing and/or showing any Website material;</li>
                <li>Using this Website in any way that is or may be damaging to this Website;</li>
                <li>Using this Website in any way that impacts user access to this Website;</li>
                <li>Using this Website contrary to applicable laws and regulations, or in any way may cause harm to the Website, or to any person or business entity;</li>
                <li>Engaging in any data mining, data harvesting, data extracting or any other similar activity in relation to this Website;</li>
                <li>Using this Website to engage in any advertising or marketing.</li>
            </ul>

            <h2>3. No warranties</h2>
            <p>This Website is provided "as is," with all faults, and MotoRide expresses no representations or warranties, of any kind related to this Website or the materials contained on this Website. Also, nothing contained on this Website shall be interpreted as advising you.</p>

            <h2>4. Limitation of liability</h2>
            <p>In no event shall MotoRide, nor any of its officers, directors and employees, be held liable for anything arising out of or in any way connected with your use of this Website whether such liability is under contract. MotoRide, including its officers, directors and employees shall not be held liable for any indirect, consequential or special liability arising out of or in any way related to your use of this Website.</p>

            <h2>5. Indemnification</h2>
            <p>You hereby indemnify to the fullest extent MotoRide from and against any and/or all liabilities, costs, demands, causes of action, damages and expenses arising in any way related to your breach of any of the provisions of these Terms.</p>

            <h2>6. Severability</h2>
            <p>If any provision of these Terms is found to be invalid under any applicable law, such provisions shall be deleted without affecting the remaining provisions herein.</p>

            <h2>7. Variation of Terms</h2>
            <p>MotoRide is permitted to revise these Terms at any time as it sees fit, and by using this Website you are expected to review these Terms on a regular basis.</p>

            <h2>8. Entire Agreement</h2>
            <p>These Terms constitute the entire agreement between MotoRide and you in relation to your use of this Website, and supersede all prior agreements and understandings.</p>

            <h2>9. Governing Law & Jurisdiction</h2>
            <p>These Terms will be governed by and interpreted in accordance with the laws of [Your Country/State], and you submit to the non-exclusive jurisdiction of the state and federal courts located in [Your Country/State] for the resolution of any disputes.</p>

            <p style="text-align: center; margin-top: 40px;"><em>Last updated: July 5, 2025</em></p>
        </section>
    </main>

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
