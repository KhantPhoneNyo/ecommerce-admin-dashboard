<?php
// addtocart.php

// 1. Start output buffering immediately
ob_start();

// 2. Start the session as the very first PHP logic
session_start();

// 3. Include necessary files
include("connect.php");
include("data.php");

// No functions.php needed here based on the provided code logic,
// but ensure it doesn't output anything if it were included.
// require_once 'functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize inputs
    $id = filter_input(INPUT_POST, 'id', FILTER_SANITIZE_NUMBER_INT);
    $goto = filter_input(INPUT_POST, 'goto', FILTER_SANITIZE_STRING);

    // Fetch the specific product from the database using its ID
    // Ensure $pdo is correctly initialized by connect.php
    $product = showSpecificProduct($pdo, $id);

    // Initialize cart session if it doesn't exist
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Add the product to the cart or update its quantity
    if ($product) { // Only add if product was found
        if (!isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id] = $product;
            $_SESSION['cart'][$id]['qty'] = 1;
        } else {
            $_SESSION['cart'][$id]['qty']++;
        }
    } else {
        // Handle case where product is not found, e.g., redirect to products page with an error.
        // For now, it will fall through to the default redirect.
        error_log("addtocart.php: Product with ID $id not found.");
    }

    // Redirection logic based on the 'goto' value
    switch ($goto) {
        case "productpage":
            header("Location: products.php");
            break;
        case "viewpage":
            header("Location: productview.php?id=$id");
            break;
        case "cartpage": // Added this case as you used it in your products.php form
            header("Location: cart.php");
            break;
        default:
            // Fallback: Redirect to products page if 'goto' is invalid or not set
            // Avoid echoing "Invalid page redirection!" as it causes the header error
            header("Location: products.php");
            break;
    }
    // End script execution after sending the header
    exit;
}

// If the script is accessed via GET request or no POST data,
// you might want to redirect them to the products page as a default behavior.
header("Location: products.php");
exit;

?>