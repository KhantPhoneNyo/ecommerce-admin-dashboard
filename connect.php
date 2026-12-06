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
    return $pdo;

} catch (PDOException $e) {
    error_log("Database Connection Failed: " . $e->getMessage(), 0);
    die("Database connection failed. Please check your database server and credentials.");
}
?>