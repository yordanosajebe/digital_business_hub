<?php
/* ==========================================
   Digital Business Hub - Database Connection
   WORLD-CLASS HYBRID (PDO + MYSQLI SUPPORT)
========================================== */

$host = "localhost";
$dbname = "digital_business_hub";
$username = "root";
$password = "";

/* =========================
   PDO CONNECTION (PRIMARY)
========================= */
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("PDO Connection failed.");
}

/* =========================
   MYSQLI CONNECTION (BACKUP)
   → For old code using $conn
========================= */
$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("MySQLi Connection failed: " . $conn->connect_error);
}
?>
