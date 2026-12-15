<?php
declare(strict_types=1);

require_once "db.php";

/* =========================
   GET & VALIDATE INPUT
========================= */
$token    = trim($_POST['token'] ?? '');
$password = $_POST['password'] ?? '';

if (!$token || !$password) {
    die("Invalid request. Missing token or password.");
}

if (strlen($password) < 8) {
    header("Location: ../frontend/reset-password.html?token=" . urlencode($token) . "&msg=weak_password");
    exit();
}

/* =========================
   HASH TOKEN & LOOK UP
========================= */
$token_hash = hash('sha256', $token);

$stmt = $pdo->prepare("
    SELECT email, expires_at 
    FROM password_resets 
    WHERE token_hash = ?
");
$stmt->execute([$token_hash]);
$data = $stmt->fetch();

if (!$data) {
    header("Location: ../frontend/forgot-password.html?msg=invalid_token");
    exit();
}

/* =========================
   CHECK EXPIRY
========================= */
if (strtotime($data['expires_at']) < time()) {
    // Clean up expired token
    $pdo->prepare("DELETE FROM password_resets WHERE token_hash = ?")->execute([$token_hash]);
    header("Location: ../frontend/forgot-password.html?msg=expired");
    exit();
}

/* =========================
   UPDATE PASSWORD
========================= */
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->execute([$hashedPassword, $data['email']]);

    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
    $stmt->execute([$data['email']]);

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Password reset update error: " . $e->getMessage());
    die("System error. Please try again.");
}

header("Location: ../frontend/login.html?msg=reset_success");
exit();
