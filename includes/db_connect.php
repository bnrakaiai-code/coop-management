<?php
$host = "sql306.infinityfree.com";
$dbuser = "if0_43561620";
$dbpass = "CoopManagebyPPS";
$dbname = "if0_43561620_internships";

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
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