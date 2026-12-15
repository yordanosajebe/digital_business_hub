<?php
session_start();
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../frontend/register.html");
    exit();
}

function redirectError(string $msg, string $type = ''): void {
    $url = "../frontend/register.html?error=" . urlencode($msg);
    if ($type) $url .= "&type=" . urlencode($type);
    header("Location: $url");
    exit();
}

$role = trim($_POST["role"] ?? "student");
if (!in_array($role, ["student", "company"])) $role = "student";

/* ── Common fields ── */
$first_name  = trim($_POST["first_name"]  ?? "");
$last_name   = trim($_POST["last_name"]   ?? "");
$username    = trim($_POST["username"]    ?? "");
$email       = trim($_POST["email"]       ?? "");
$password    = $_POST["password"]         ?? "";

/* ── Student-only ── */
$middle_name = trim($_POST["middle_name"] ?? "");

/* ── Company-only ── */
$company_name = trim($_POST["company_name"] ?? "");
$industry     = trim($_POST["industry"]     ?? "");
$location     = trim($_POST["location"]     ?? "");
$website      = trim($_POST["website"]      ?? "");
$description  = trim($_POST["description"]  ?? "");

/* ── Validation ── */
if (empty($first_name) || empty($last_name) || empty($username) || empty($email) || empty($password)) {
    redirectError("Please fill all required fields.", $role);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirectError("Invalid email address.", $role);
}
if (strlen($password) < 6) {
    redirectError("Password must be at least 6 characters.", $role);
}
if ($role === "company" && empty($company_name)) {
    redirectError("Company name is required.", $role);
}
if ($role === "company" && empty($industry)) {
    redirectError("Please select your industry.", $role);
}

/* ── Check duplicates ── */
$check = $pdo->prepare("SELECT user_id FROM users WHERE email = ? OR username = ?");
$check->execute([$email, $username]);
if ($check->fetch()) {
    redirectError("Email or username already exists.", $role);
}

/* ── Sanitize website ── */
if ($website && !preg_match('/^https?:\/\//', $website)) {
    $website = 'https://' . $website;
}

$hashed = password_hash($password, PASSWORD_DEFAULT);

try {
    $pdo->beginTransaction();

    /* Insert user */
    $stmt = $pdo->prepare("
        INSERT INTO users (first_name, middle_name, last_name, username, email, password, role)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$first_name, $middle_name, $last_name, $username, $email, $hashed, $role]);
    $user_id = (int) $pdo->lastInsertId();

    if ($role === "company") {
        /* Insert company profile */
        $cp = $pdo->prepare("
            INSERT INTO company_profiles (company_id, user_id, company_name, industry, location, website, description)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $cp->execute([$user_id, $user_id, $company_name, $industry, $location, $website, $description]);
    }

    if ($role === "student") {
        /* Insert student profile stub */
        $sp = $pdo->prepare("INSERT INTO student_profiles (user_id) VALUES (?)");
        $sp->execute([$user_id]);
    }

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Registration error: " . $e->getMessage());
    redirectError("Registration failed. Please try again.", $role);
}

/* ── Auto-login after registration ── */
session_regenerate_id(true);
$_SESSION["user_id"] = $user_id;
$_SESSION["name"]    = $first_name;
$_SESSION["role"]    = $role;

/* ── Redirect to correct dashboard ── */
if ($role === "student") {
    header("Location: /digital_business_hub/backend/student-dashboard.php");
} elseif ($role === "company") {
    header("Location: /digital_business_hub/backend/company-dashboard.php");
}
exit();
