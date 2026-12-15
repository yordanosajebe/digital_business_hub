<?php
header('Content-Type: application/json');
require_once "db.php";

$email = trim($_POST['email'] ?? '');
$otp   = trim($_POST['otp']   ?? '');

if (!$email || !$otp) {
    echo json_encode(['success' => false, 'message' => 'Missing data.']);
    exit;
}

$otp_hash = hash('sha256', $otp);

$stmt = $pdo->prepare("SELECT expires_at FROM password_resets WHERE email = ? AND token_hash = ?");
$stmt->execute([$email, $otp_hash]);
$row = $stmt->fetch();

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Incorrect code. Try again.']);
    exit;
}

if (strtotime($row['expires_at']) < time()) {
    $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
    echo json_encode(['success' => false, 'message' => 'Code expired. Request a new one.']);
    exit;
}

// Mark as verified — store a verified flag by updating token_hash to a special value
$verified_hash = hash('sha256', 'VERIFIED_' . $email . '_' . date('Y-m-d'));
$new_expires   = date("Y-m-d H:i:s", strtotime("+10 minutes"));
$pdo->prepare("UPDATE password_resets SET token_hash = ?, expires_at = ? WHERE email = ?")
    ->execute([$verified_hash, $new_expires, $email]);

echo json_encode(['success' => true]);
