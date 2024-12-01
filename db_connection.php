<?php
// Database connection credentials
$host = "localhost";
$dbName = "cst8257project"; // Replace with your database name
$username = "root";         // Replace with your MySQL username
$password = "12345";         // Replace with your MySQL password

// PDO options for secure and efficient connections
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    // Create a new PDO instance
    $pdo = new PDO("mysql:host=$host;dbname=$dbName;charset=utf8mb4", $username, $password, $options);
} catch (PDOException $e) {
    // Handle connection errors gracefully
    die("Database connection failed: " . $e->getMessage());
}
?>
