<?php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "kpndb";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4",
                    $username,
                    $password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]);

} catch (PDOException $e) {
    // Log the detailed error for debugging purposes
    error_log("Database Connection Failed: " . $e->getMessage(), 0);
    // Display a generic message to the user and stop execution
    die("Database connection failed. Please check your database server and credentials.");
}

return $pdo;
?>