<?php
session_start();
include("connect.php");

if (isset($_POST['newsletter_email'])) {
    $email = trim($_POST['newsletter_email']);
    
    if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS newsletter (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(100) UNIQUE NOT NULL,
                subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            $conn->exec($sql);
            
            // Insert email (ignore if already exists)
            $stmt = $conn->prepare("INSERT IGNORE INTO newsletter (email) VALUES (?)");
            $stmt->execute([$email]);
            
            $_SESSION['newsletter_success'] = "Thank you for subscribing to our newsletter!";
        } catch(PDOException $e) {
            $_SESSION['newsletter_error'] = "Subscription failed. Please try again.";
        }
    } else {
        $_SESSION['newsletter_error'] = "Please enter a valid email address.";
    }
}

$redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
header("Location: " . $redirect);
exit();
?>
