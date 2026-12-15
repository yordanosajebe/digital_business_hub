<?php
// DATABASE CONFIGURATION (PROFESSIONAL STANDARD)

$host = "localhost";
$username = "root";
$password = "";
$database = "digital_business_hub";

// CREATE CONNECTION
$conn = new mysqli($host, $username, $password, $database);

// CHECK CONNECTION
if ($conn->connect_error) {
    die("❌ Database Connection Failed: " . $conn->connect_error);
}

// SET UTF-8 CHARACTER SUPPORT (IMPORTANT FOR PROFESSIONAL PROJECTS)
$conn->set_charset("utf8");

?>
