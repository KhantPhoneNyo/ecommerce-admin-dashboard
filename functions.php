<?php
// functions.php

// Check if user is logged in
function isLoggedIn() {
    // Ensure session is started before accessing $_SESSION
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

// Get current user information
function getCurrentUser() {
    // Ensure session is started before accessing $_SESSION
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    if (isLoggedIn()) {
        return [
            'id' => $_SESSION['user_id'] ?? null, // Use null if not set
            'username' => $_SESSION['username'] ?? 'Guest', // Use 'Guest' if not set
            'email' => $_SESSION['email'] ?? null
        ];
    }
    return null;
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Fetches product details from the database for cart display.
 *
 * @param PDO $conn The PDO database connection object.
 * @param int $productId The ID of the product to fetch.
 * @return array|false The product details as an associative array, or false if not found.
 */
function getProductDetailsForCart($conn, $productId) {
    try {
        $stmt = $conn->prepare("SELECT product_id, name, description, price, image_url FROM products WHERE product_id = :product_id");
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching product details for cart (ID: $productId): " . $e->getMessage());
        return false;
    }
}

// Display error message
function displayError($message) {
    return '<div class="error-alert"><i class="fas fa-exclamation-circle"></i>' . htmlspecialchars($message) . '</div>';
}

// Display success message
function displaySuccess($message) {
    return '<div class="success-alert"><i class="fas fa-check-circle"></i>' . htmlspecialchars($message) . '</div>';
}

// Sanitize input
function sanitizeInput($input) {
    return htmlspecialchars(trim($input));
}
?>
