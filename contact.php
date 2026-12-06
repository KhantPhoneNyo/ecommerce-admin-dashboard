<?php
session_start(); // Ensure session is started at the very beginning

// Include necessary files
include("connect.php"); // Ensure this connects to your database ($pdo object in this context)
require_once 'functions.php';// Include functions for isLoggedIn() and getCurrentUser()
// data.php is not used in the contact form logic, but keeping for consistency if other pages include it.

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
        // Assuming $pdo is the database connection object from connect.php
        if ($userId && isset($pdo)) {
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
    error_log("Error fetching cart data or user status on contact.php: " . $e->getMessage());
    // On error, default values remain, ensuring page still loads
}


$success_message = "";
$error_message = "";

// Handle form submission
if (isset($_POST['submit'])) {
    // Sanitize and trim input data
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    // Server-side validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } elseif (!empty($phone) && !preg_match('/^[\+]?[1-9][\d]{0,15}$/', $phone)) {
        $error_message = "Please enter a valid phone number (e.g., +1234567890).";
    } else {
        try {
            // SQL to create 'contacts' table if it doesn't exist
            // Assuming $pdo is the connection object from connect.php (not $conn)
            $sql = "CREATE TABLE IF NOT EXISTS contacts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(100) NOT NULL,
                phone VARCHAR(20),
                subject VARCHAR(200) NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            $pdo->exec($sql); // Execute the table creation query using $pdo

            // Prepare the SQL statement for inserting contact message
            $stmt = $pdo->prepare("INSERT INTO contacts (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");

            // Execute the prepared statement with sanitized data
            if ($stmt->execute([$name, $email, $phone, $subject, $message])) {
                $success_message = "Thank you for your message! We'll get back to you within 24 hours.";
                // Clear form data after successful submission
                $_POST = array(); // This will clear the form fields on reload
            } else {
                $error_message = "Failed to send message. Please try again.";
                // Log detailed error info for debugging on the server
                error_log("Contact form insert failed: " . json_encode($stmt->errorInfo()));
            }
        } catch(PDOException $e) {
            $error_message = "Database error. Please try again later.";
            // Log the exception message for server-side debugging
            error_log("Contact form database exception: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - MotoRide</title>
    <!-- Link to your main stylesheet for common site-wide styles -->
    <link rel="stylesheet" href="css/styles.css">
    <!-- Link to your contact-specific stylesheet -->
    <link rel="stylesheet" href="css/contact.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- Specific CSS for the alert messages within the form (kept here as it's specific to alerts) -->
    <style>
        .alert {
            padding: 10px 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert i {
            margin-right: 10px;
        }

        /* New styles for the search bar (copied here from your provided style block) */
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
        /* End Login/Sign Up/Logout styles */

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
                <li><a href="products.php">Products</a></li> <!-- Corrected from productss.php -->
                <li><a href="about.php">About</a></li>
                <li><a href="cart.php">Cart</a></li>
                <li><a href="contact.php" class="active">Contact</a></li> <!-- 'Contact' is active -->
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

    <main>
        <!-- Contact Hero Section -->
        <section class="contact-hero">
            <div>
                <h1>Contact Us</h1>
                <p>Get in touch with our motorcycle experts</p>
            </div>
        </section>

        <div class="contact-container">
            <div class="contact-grid">
                <div class="contact-info">
                    <h2>Get In Touch</h2>
                    <p>Have questions about our motorcycles or need assistance? We're here to help!</p>

                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h4>Visit Our Showroom</h4>
                            <p>123 Motorcycle Avenue<br>Bike City, BC 12345</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <h4>Call Us</h4>
                            <p>+1 (555) 123-BIKE<br>Mon-Sat: 9AM-7PM</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <h4>Email Us</h4>
                            <p>info@motoride.com<br>support@motoride.com</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <h4>Business Hours</h4>
                            <p>Mon-Fri: 9AM-7PM<br>Sat: 9AM-5PM<br>Sun: Closed</p>
                        </div>
                    </div>
                </div>

                <div class="contact-form">
                    <h2>Send Us a Message</h2>

                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo htmlspecialchars($success_message); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="contact.php" id="contactForm">
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" required
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone"
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="subject">Subject *</label>
                            <select id="subject" name="subject" required>
                                <option value="">Select a subject</option>
                                <option value="General Inquiry" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'General Inquiry') ? 'selected' : ''; ?>>General Inquiry</option>
                                <option value="Bike Information" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'Bike Information') ? 'selected' : ''; ?>>Bike Information</option>
                                <option value="Service & Maintenance" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'Service & Maintenance') ? 'selected' : ''; ?>>Service & Maintenance</option>
                                <option value="Parts & Accessories" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'Parts & Accessories') ? 'selected' : ''; ?>>Parts & Accessories</option>
                                <option value="Financing" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'Financing') ? 'selected' : ''; ?>>Financing</option>
                                <option value="Complaint" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'Complaint') ? 'selected' : ''; ?>>Complaint</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="message">Message *</label>
                            <textarea id="message" name="message" required placeholder="Tell us how we can help you..."><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                        </div>

                        <button type="submit" name="submit" class="btn-submit">
                            <i class="fas fa-paper-plane"></i> Send Message
                        </button>
                    </form>
                </div>
            </div>

            <div class="map-section">
                <h2>Find Our Location</h2>
                <div class="map-container">
                    <p><i class="fas fa-map-marker-alt"></i> Visit our showroom to see our complete collection of motorcycles</p>
                    <p>123 Motorcycle Avenue, Bike City, BC 12345</p>

                    <div>
                                            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15276.994511599827!2d96.12658425!3d16.8052824!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x30c1ed06bbd37f19%3A0x7d6537b2d56d2a41!2sYangon%2C%20Myanmar%20(Burma)!5e0!3m2!1sen!2sus!4v1700000000000!5m2!1sen!2sus" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>

                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer section, reused from your common site structure -->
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

    <!-- Include your general JavaScript file -->
    <script src="js/main.js"></script>
    <!-- Your client-side validation script for the contact form -->
    <script>
        // Client-side validation function to display messages within the page
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const subject = document.getElementById('subject').value;
            const message = document.getElementById('message').value.trim();
            const phone = document.getElementById('phone').value.trim();

            let clientErrorMessage = "";

            if (!name || !email || !subject || !message) {
                clientErrorMessage = 'Please fill in all required fields.';
            } else {
                // Email validation
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    clientErrorMessage = 'Please enter a valid email address.';
                }

                // Phone validation (only if phone is provided)
                if (phone && !/^[\+]?[1-9][\d]{0,15}$/.test(phone)) {
                    clientErrorMessage = 'Please enter a valid phone number (e.g., +1234567890).';
                }
            }

            // Display client-side error message if any
            if (clientErrorMessage) {
                e.preventDefault(); // Prevent form submission
                const formContainer = document.querySelector('.contact-form');
                let existingAlert = formContainer.querySelector('.alert-error.client-side');

                if (existingAlert) {
                    existingAlert.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${clientErrorMessage}`;
                } else {
                    existingAlert = document.createElement('div');
                    existingAlert.className = 'alert alert-error client-side';
                    existingAlert.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${clientErrorMessage}`;
                    formContainer.insertBefore(existingAlert, formContainer.querySelector('form'));
                }
                // Clear any success message if an error occurs
                const successAlert = formContainer.querySelector('.alert-success');
                if (successAlert) successAlert.remove();
            } else {
                // If no client-side error, remove any existing client-side error message
                const existingAlert = document.querySelector('.alert-error.client-side');
                if (existingAlert) existingAlert.remove();
            }
        });

        // Function to remove server-side messages after a delay (optional, for better UX)
        document.addEventListener('DOMContentLoaded', function() {
            const serverSuccessAlert = document.querySelector('.alert-success:not(.client-side)');
            const serverErrorAlert = document.querySelector('.alert-error:not(.client-side)');

            if (serverSuccessAlert || serverErrorAlert) {
                setTimeout(() => {
                    if (serverSuccessAlert) serverSuccessAlert.remove();
                    if (serverErrorAlert) serverErrorAlert.remove();
                }, 5000); // Remove after 5 seconds
            }
        });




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
