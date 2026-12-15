<?php
declare(strict_types=1);

// -----------------------------
// LOAD DATABASE (PDO VERSION)
// -----------------------------
require_once __DIR__ . "/db.php";

// -----------------------------
// SECURE SESSION START
// -----------------------------
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax'
    ]);
}

// -----------------------------
// ALLOW ONLY POST
// -----------------------------
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../frontend/login.html");
    exit();
}

// -----------------------------
// GET INPUT SAFELY
// -----------------------------
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

// -----------------------------
// VALIDATION
// -----------------------------
if ($email === '' || $password === '') {
    header("Location: ../frontend/login.html?error=" . urlencode("Please fill all fields."));
    exit();
}

// -----------------------------
// FETCH USER (SECURE PDO)
// -----------------------------
$stmt = $pdo->prepare("
    SELECT user_id, first_name, role, password 
    FROM users 
    WHERE email = :email 
    LIMIT 1
");

$stmt->execute([":email" => $email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// -----------------------------
// CHECK USER + PASSWORD
// -----------------------------
if (!$user || !password_verify($password, $user["password"])) {
    header("Location: ../frontend/login.html?error=" . urlencode("Invalid email or password."));
    exit();
}

// -----------------------------
// SECURE SESSION
// -----------------------------
session_regenerate_id(true);

$_SESSION["user_id"] = $user["user_id"];
$_SESSION["name"]    = $user["first_name"];
$_SESSION["role"]    = $user["role"];

// -----------------------------
// ROLE-BASED REDIRECT
// -----------------------------
switch ($user["role"]) {

    case "student":
        header("Location: /digital_business_hub/backend/student-dashboard.php");
        break;

    case "company":
        header("Location: /digital_business_hub/backend/company-dashboard.php");
        break;

    case "admin":
        header("Location: /digital_business_hub/backend/admin-dashboard.php");
        break;

    default:
        session_destroy();
        exit("Invalid user role.");
}

exit();
