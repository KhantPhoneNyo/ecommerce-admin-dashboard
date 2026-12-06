<?php
session_start();
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: checkout.php");
    exit();
}

// Database connection
$host = 'localhost';
$dbname = 'motorbike_store';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create orders table if it doesn't exist
    $createOrdersTable = "
        CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            order_number VARCHAR(20) UNIQUE NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            address TEXT NOT NULL,
            city VARCHAR(100) NOT NULL,
            state VARCHAR(50) NOT NULL,
            zip_code VARCHAR(10) NOT NULL,
            country VARCHAR(50) NOT NULL,
            payment_method VARCHAR(50) NOT NULL,
            subtotal DECIMAL(10,2) NOT NULL,
            shipping DECIMAL(10,2) NOT NULL,
            tax DECIMAL(10,2) NOT NULL,
            total DECIMAL(10,2) NOT NULL,
            order_notes TEXT,
            status VARCHAR(50) DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ";
    $pdo->exec($createOrdersTable);
    
    // Create order_items table if it doesn't exist
    $createOrderItemsTable = "
        CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_name VARCHAR(255) NOT NULL,
            product_category VARCHAR(100),
            price DECIMAL(10,2) NOT NULL,
            quantity INT NOT NULL,
            total DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        )
    ";
    $pdo->exec($createOrderItemsTable);
    
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get form data
$firstName = sanitizeInput($_POST['firstName']);
$lastName = sanitizeInput($_POST['lastName']);
$email = sanitizeInput($_POST['email']);
$phone = sanitizeInput($_POST['phone']);
$address = sanitizeInput($_POST['address']);
$city = sanitizeInput($_POST['city']);
$state = sanitizeInput($_POST['state']);
$zipCode = sanitizeInput($_POST['zipCode']);
$country = sanitizeInput($_POST['country']);
$paymentMethod = sanitizeInput($_POST['paymentMethod']);
$orderNotes = sanitizeInput($_POST['orderNotes'] ?? '');

// Get cart items and calculate totals
$cartItems = $_SESSION['cart'] ?? [];
$subtotal = 0;

foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$shipping = 99.99;
$tax = $subtotal * 0.10;
$total = $subtotal + $shipping + $tax;

// Generate unique order number
$orderNumber = 'MR' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

try {
    $pdo->beginTransaction();
    
    // Insert order
    $orderSql = "
        INSERT INTO orders (
            user_id, order_number, first_name, last_name, email, phone,
            address, city, state, zip_code, country, payment_method,
            subtotal, shipping, tax, total, order_notes
        ) VALUES (
            :user_id, :order_number, :first_name, :last_name, :email, :phone,
            :address, :city, :state, :zip_code, :country, :payment_method,
            :subtotal, :shipping, :tax, :total, :order_notes
        )
    ";
    
    $orderStmt = $pdo->prepare($orderSql);
    $orderStmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':order_number' => $orderNumber,
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':email' => $email,
        ':phone' => $phone,
        ':address' => $address,
        ':city' => $city,
        ':state' => $state,
        ':zip_code' => $zipCode,
        ':country' => $country,
        ':payment_method' => $paymentMethod,
        ':subtotal' => $subtotal,
        ':shipping' => $shipping,
        ':tax' => $tax,
        ':total' => $total,
        ':order_notes' => $orderNotes
    ]);
    
    $orderId = $pdo->lastInsertId();
    
    // Insert order items
    $itemSql = "
        INSERT INTO order_items (order_id, product_name, product_category, price, quantity, total)
        VALUES (:order_id, :product_name, :product_category, :price, :quantity, :total)
    ";
    
    $itemStmt = $pdo->prepare($itemSql);
    
    foreach ($cartItems as $item) {
        $itemStmt->execute([
            ':order_id' => $orderId,
            ':product_name' => $item['name'],
            ':product_category' => $item['category'],
            ':price' => $item['price'],
            ':quantity' => $item['quantity'],
            ':total' => $item['price'] * $item['quantity']
        ]);
    }
    
    $pdo->commit();
    
    // Clear cart
    unset($_SESSION['cart']);
    
    // Redirect to success page
    header("Location: order_success.php?order=" . $orderNumber);
    exit();
    
} catch (Exception $e) {
    $pdo->rollback();
    $_SESSION['checkout_error'] = "Order processing failed. Please try again.";
    header("Location: checkout.php");
    exit();
}
?>
