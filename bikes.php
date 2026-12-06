<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bikes - MotoRide</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/bikes.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
</head>
<body>
    <?php
    session_start();
    include("connect.php"); // Ensure this connects to your database ($conn variable)
    require_once 'functions.php'; // Corrected path: assuming functions.php is in the same directory

    $isLoggedIn = isLoggedIn();
    $username = $isLoggedIn ? htmlspecialchars(getCurrentUser()['username']) : '';

    // Fetch initial cart item count for header display
    $initialTotalItemsCount = 0;
    try {
        if ($isLoggedIn) {
            $userId = getCurrentUser()['id'];
            $stmt = $conn->prepare("SELECT cart_id FROM carts WHERE user_id = :user_id");
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $cart = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($cart) {
                $cartId = $cart['cart_id'];
                $stmt = $conn->prepare("SELECT SUM(quantity) as total_qty FROM cart_items WHERE cart_id = :cart_id");
                $stmt->bindParam(':cart_id', $cartId, PDO::PARAM_INT);
                $stmt->execute();
                $initialTotalItemsCount = $stmt->fetch(PDO::FETCH_ASSOC)['total_qty'] ?? 0;
            }
        } else {
            if (isset($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $item) {
                    $initialTotalItemsCount += $item['quantity'];
                }
            }
        }
    } catch (Exception $e) {
        error_log("Error fetching initial cart count: " . $e->getMessage());
        $initialTotalItemsCount = 0; // Default to 0 on error
    }

    // Fetch products from the database
    $products = [];
    try {
        $stmt = $conn->prepare("SELECT product_id, name, description, price, image_url, category, brand, stock FROM products ORDER BY name ASC");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching products: " . $e->getMessage());
        // Handle error, e.g., display a message to the user
    }
    ?>

    <header>
        <nav>
            <div class="logo">
                <h1><a href="index.php">MotoRide</a></h1>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="bikes.php" class="active">Bikes</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="cart.php">Cart</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
              <form action="bikes.php" method="GET" class="search-form">
                <input type="search" name="search" placeholder="Search bikes..." aria-label="Search">
                <button type="submit">Search</button>
            </form>
            <div class="nav-buttons">
                <?php if ($isLoggedIn): ?>
                    <span style="color: white; margin-right: 1rem;">Welcome, <?php echo $username; ?>!</span>
                    <button id="profileBtn" class="btn" onclick="window.location.href='profile.php'">
                        <i class="fas fa-user"></i> Profile
                    </button>
                    <button id="logoutBtn" class="btn" onclick="window.location.href='logout.php'">Logout</button>
                <?php else: ?>
                    <button id="loginBtn" class="btn" onclick="window.location.href='login.php'">Login</button>
                    <button id="signUpBtn" class="btn" onclick="window.location.href='signup.php'">Sign Up</button>
                <?php endif; ?>
                <button id="cartBtn" class="btn cart-btn"><i class="fas fa-shopping-cart"></i> <span id="cart-item-count"><?php echo $initialTotalItemsCount; ?></span></button>
                <div class="hamburger">
                    <div class="line"></div>
                    <div class="line"></div>
                    <div class="line"></div>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="page-header">
            <div class="container">
                <h1>Our Motorcycle Collection</h1>
                <p>Find your perfect ride from our extensive selection</p>
            </div>
        </section>

        <section class="shop-content">
            <div class="container">
                <div class="shop-layout">

                    <aside class="filters-sidebar">
                        <div class="filter-section">
                            <h3>Categories</h3>
                            <div class="filter-group">
                                <label><input type="checkbox" value="sport"> Sport Bikes</label>
                                <label><input type="checkbox" value="cruiser"> Cruisers</label>
                                <label><input type="checkbox" value="naked"> Naked</label>
                                <label><input type="checkbox" value="adventure"> Adventure</label>
                                <label><input type="checkbox" value="electric"> Electric</label>
                                <label><input type="checkbox" value="touring"> Touring</label>
                            </div>
                        </div>
                        
                        <div class="filter-section">
                            <h3>Price Range</h3>
                            <div class="price-range">
                                <input type="range" id="priceRange" min="5000" max="50000" value="25000">
                                <div class="price-display">
                                    <span>$5,000</span>
                                    <span id="currentPrice">$25,000</span>
                                    <span>$50,000</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="filter-section">
                            <h3>Brand</h3>
                            <div class="filter-group">
                                <label><input type="checkbox" value="yamaha"> Yamaha</label>
                                <label><input type="checkbox" value="honda"> Honda</label>
                                <label><input type="checkbox" value="kawasaki"> Kawasaki</label>
                                <label><input type="checkbox" value="ducati"> Ducati</label>
                            </div>
                        </div>
                        
                        <button class="btn-primary clear-filters">Clear Filters</button>
                    </aside>


                    <div class="products-area">
                        <div class="shop-controls">
                            <div class="results-info">
                                <span>Showing <strong>1-<?php echo count($products); ?></strong> of <strong><?php echo count($products); ?></strong> results</span>
                            </div>


                            <div class="sort-controls">
                                <select id="sortBy">
                                    <option value="default">Default sorting</option>
                                    <option value="price-low">Price: Low to High</option>
                                    <option value="price-high">Price: High to Low</option>
                                    <option value="name">Name: A to Z</option>
                                    <option value="newest">Newest First</option>
                                </select>
                                <div class="view-toggle">
                                    <button class="view-btn active" data-view="grid"><i class="fas fa-th"></i></button>
                                    <button class="view-btn" data-view="list"><i class="fas fa-list"></i></button>
                                </div>
                            </div>
                        </div>

                        <div class="products-grid" id="productsGrid">
                            <?php if (!empty($products)): ?>
                                <?php foreach ($products as $product): ?>
                                    <div class="product-card" data-product-id="<?php echo htmlspecialchars($product['product_id']); ?>">
                                        <div class="product-image">
                                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                            <div class="product-overlay">
                                                <button class="add-to-cart-btn" data-product-id="<?php echo htmlspecialchars($product['product_id']); ?>">
                                                    <i class="fas fa-shopping-cart"></i> Add to Cart
                                                </button>
                                                <a href="product_detail.php?id=<?php echo htmlspecialchars($product['product_id']); ?>" class="view-details-btn">
                                                    <i class="fas fa-eye"></i> View Details
                                                </a>
                                            </div>
                                        </div>
                                        <div class="product-info">
                                            <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                                            <p class="product-category"><?php echo htmlspecialchars($product['category']); ?></p>
                                            <p class="product-stock"><?= $product['stock'] > 0 ? 'In Stock' : 'Out of Stock' ?></p>
                                            <div class="product-price">$<?php echo number_format($product['price'], 2); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p>No products found.</p>
                            <?php endif; ?>
                        </div>

                        <div class="pagination">
                            <button class="page-btn" disabled><i class="fas fa-chevron-left"></i></button>
                            <button class="page-btn active">1</button>
                            <button class="page-btn">2</button>
                            <button class="page-btn">3</button>
                            <button class="page-btn">4</button>
                            <button class="page-btn"><i class="fas fa-chevron-right"></i></button>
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
                <p>Your premium destination for quality motorbikes and accessories.</p>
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
            <p>&copy; 2025 MotoRide. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
    <script src="js/bikes.js"></script>
    <script>
        $(document).ready(function() {
            // Handle "Add to Cart" button click
            $(document).on('click', '.add-to-cart-btn', function(e) {
                e.preventDefault(); // Prevent default button action
                const productId = $(this).data('product-id'); // Get product ID from data attribute

                $.ajax({
                    url: 'add_to_cart.php', // The new script to handle adding to cart
                    method: 'POST',
                    data: {
                        product_id: productId,
                        quantity: 1 // Always add one at a time from this button
                    },
                    dataType: 'json', // Expect JSON response
                    success: function(response) {
                        if (response.success) {
                            // Update cart item count in the header
                            $('#cart-item-count').text(response.total_items_count);
                            // Optionally, show a success message or animation
                            alert(response.message); // Using alert for simplicity, consider a nicer modal
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX Error:", status, error, xhr.responseText);
                        alert('An error occurred while adding to cart. Please try again.');
                    }
                });
            });

            // Existing bikes.js functionality (price range, filters, etc.) would go here
            // For example:
            $('#priceRange').on('input', function() {
                $('#currentPrice').text('$' + parseInt($(this).val()).toLocaleString());
            });
            // Other filter and sorting logic...
        });
    </script>
</body>
</html>
