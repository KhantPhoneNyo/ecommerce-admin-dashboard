<?php
// Enable error reporting for debugging purposes
ini_set('display_errors', 1);
error_reporting(E_ALL);

include("head.php");
session_start();

// Initialize variables to hold the status and message
$status = 'error';
$message = 'An unknown error occurred. Please try again.';

// Check if form data is sent via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve the form data
    $total_amount = isset($_POST['total_amount']) ? $_POST['total_amount'] : 0;
    $name = isset($_POST['name']) ? $_POST['name'] : '';
    $address = isset($_POST['address']) ? $_POST['address'] : '';
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : '';

    // Validate input data
    if (empty($name) || empty($address) || empty($payment_method)) {
        $message = 'Please fill in all required fields.';
    } else {
        try {
            // Database connection using PDO
            include("connect.php");

            // Start a transaction to ensure atomicity of order creation
            $pdo->beginTransaction();

            // --- Step 1: Insert into 'payment' table and get payment_id ---
            $sql_payment = "INSERT INTO payment (payment_type, pay_date) VALUES (:payment_type, NOW())";
            $stmt_payment = $pdo->prepare($sql_payment);
            $stmt_payment->bindParam(':payment_type', $payment_method);
            $stmt_payment->execute();
            $payment_id = $pdo->lastInsertId();

            // --- Step 2: Insert into 'orders' table and get order_id ---
            // In a real application, retrieve the user ID from your authentication session.
            $user_id = $_SESSION['user_id'] ?? 1; // Fallback to 1 for testing purposes

            if (empty($user_id)) {
                throw new Exception("User ID is missing or invalid. Please ensure you are logged in.");
            }

            $sql_order = "INSERT INTO orders (user_id, order_date, total_amount, payment_id) VALUES (:user_id, NOW(), :total_amount, :payment_id)";
            $stmt_order = $pdo->prepare($sql_order);
            $stmt_order->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt_order->bindParam(':total_amount', $total_amount, PDO::PARAM_STR);
            $stmt_order->bindParam(':payment_id', $payment_id, PDO::PARAM_INT);
            $stmt_order->execute();
            $order_id = $pdo->lastInsertId();

            // --- Step 3: Insert into 'orderdetails' table for each item in the cart ---
            if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
                $sql_order_detail = "INSERT INTO orderdetails (product_id, order_id, qty) VALUES (:product_id, :order_id, :qty)";
                $stmt_order_detail = $pdo->prepare($sql_order_detail);

                foreach ($_SESSION['cart'] as $product) {
                    if (!isset($product['product_id'])) {
                        throw new Exception("Product ID is missing for an item in the cart.");
                    }
                    $product_id = $product['product_id'];
                    $qty = $product['qty'];

                    $stmt_order_detail->bindParam(':product_id', $product_id, PDO::PARAM_INT);
                    $stmt_order_detail->bindParam(':order_id', $order_id, PDO::PARAM_INT);
                    $stmt_order_detail->bindParam(':qty', $qty, PDO::PARAM_INT);
                    $stmt_order_detail->execute();
                }
            } else {
                throw new Exception("Your cart was empty when attempting to finalize checkout.");
            }

            // Commit the transaction if all insertions were successful
            $pdo->commit();

            // Set success status and message
            $status = 'success';
            $message = 'Thank you for your purchase! Your order has been placed successfully. Order ID: ' . $order_id;
            
            // Clear the cart after successful order placement
            unset($_SESSION['cart']);

        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = 'There was a database error placing your order. Please try again. Error: ' . htmlspecialchars($e->getMessage());
        } catch (Exception $e) {
            $message = 'An application error occurred: ' . htmlspecialchars($e->getMessage());
        }
    }
} else {
    // Redirect to cart if finalize_checkout.php is accessed directly without POST data
    header('Location: cart.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f5f5;
            color: #333;
        }
        .order-status-card {
            max-width: 600px;
            margin: 50px auto;
            border-radius: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        .status-icon {
            font-size: 4rem;
            line-height: 1;
            margin-bottom: 1rem;
            display: inline-block;
            border-radius: 50%;
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .success-icon {
            color: #fff;
            background-color: #ff8c00; /* Darker orange for the icon background */
        }
        .error-icon {
            color: #fff;
            background-color: #dc3545; /* Retain red for error */
        }
        .card-title.text-success {
            color: #ff8c00 !important; /* Overrides Bootstrap's green for success */
            font-weight: 700;
        }
        .btn-primary-orange {
            background-color: #ff8c00; /* Orange primary button */
            border-color: #ff8c00;
            color: #fff;
            font-weight: 600;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            transition: background-color 0.3s ease;
        }
        .btn-primary-orange:hover {
            background-color: #ff9d2e; /* Lighter orange on hover */
            border-color: #ff9d2e;
            color: #fff;
        }
        .btn-outline-secondary-custom {
            color: #6c757d;
            border-color: #ced4da;
            font-weight: 600;
            padding: 0.75rem 2rem;
            border-radius: 50px;
        }
        .btn-outline-secondary-custom:hover {
            background-color: #e9ecef;
            color: #333;
            border-color: #ced4da;
        }
    </style>
</head>
<body>
    <div class="container d-flex justify-content-center align-items-center min-vh-100">
        <div class="card order-status-card text-center p-5">
            <div class="card-body">
                <?php if ($status === 'success'): ?>
                    <div class="status-icon success-icon">✓</div>
                    <h2 class="card-title text-success mb-3">Order Confirmed!</h2>
                <?php else: ?>
                    <div class="status-icon error-icon">✗</div>
                    <h2 class="card-title text-danger mb-3">Order Failed</h2>
                <?php endif; ?>
                
                <p class="card-text mb-4">
                    <?= htmlspecialchars($message) ?>
                </p>
                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                    <a href="products.php" class="btn btn-primary-orange btn-lg">Continue Shopping</a>
                    <a href="orderhistory.php" class="btn btn-outline-secondary-custom btn-lg">View My Orders</a>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
