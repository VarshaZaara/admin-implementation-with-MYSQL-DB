<?php
// db.php
$host = 'localhost';
$dbname = 'prems_dental_db';
$username = 'root';      // Change to your MySQL username on live server
$password = 'varsha';          // Change to your MySQL password on live server

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
