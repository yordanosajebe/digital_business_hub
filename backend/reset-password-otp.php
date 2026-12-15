<?php
header('Content-Type: application/json');
require_once "db.php";

$email    = trim($_POST['email']    ?? '');
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'Missing data.']);
    exit;
}

if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters.']);
    exit;
}

// Check verified token exists and not expired
$verified_hash = hash('sha256', 'VERIFIED_' . $email . '_' . date('Y-m-d'));

$stmt = $pdo->prepare("SELECT expires_at FROM password_resets WHERE email = ? AND token_hash = ?");
$stmt->execute([$email, $verified_hash]);
$row = $stmt->fetch();

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Session expired. Please start again.']);
    exit;
}

if (strtotime($row['expires_at']) < time()) {
    $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
    echo json_encode(['success' => false, 'message' => 'Session expired. Please start again.']);
    exit;
}

// Update password
$hashed = password_hash($password, PASSWORD_DEFAULT);

try {
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$hashed, $email]);
    $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'System error. Try again.']);
    exit;
}

echo json_encode(['success' => true]);
