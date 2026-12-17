<?php
$host   = "127.0.0.1";
$port   = "3307";
$dbuser = "root";
$dbpass = "";
$dbname = "if0_43561620_internships";

try {
    $conn = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $dbuser,
        $dbpass
    );
    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
