<?php
header('Content-Type: application/json');
require_once "db.php";
require_once "mailer.php";

$email = trim($_POST['email'] ?? '');

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

// Check user exists
$stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
$stmt->execute([$email]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'No account found with that email.']);
    exit;
}

// Rate limit
$stmt = $pdo->prepare("SELECT COUNT(*) FROM password_resets WHERE email = ? AND created_at > NOW() - INTERVAL 10 MINUTE");
$stmt->execute([$email]);
if ($stmt->fetchColumn() >= 3) {
    echo json_encode(['success' => false, 'message' => 'Too many requests. Wait 10 minutes.']);
    exit;
}

// Generate 6-digit OTP
$otp = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
$otp_hash = hash('sha256', $otp);
$expires = date("Y-m-d H:i:s", strtotime("+10 minutes"));

// Save to DB
try {
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
    $stmt = $pdo->prepare("INSERT INTO password_resets (email, token_hash, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$email, $otp_hash, $expires]);
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'System error. Try again.']);
    exit;
}

// Send email
$html = "
<!DOCTYPE html>
<html>
<body style='font-family:Arial,sans-serif;background:#f4f4f4;padding:30px;'>
  <div style='max-width:500px;margin:auto;background:#fff;border-radius:10px;padding:30px;box-shadow:0 2px 8px rgba(0,0,0,0.1);text-align:center;'>
    <h2 style='color:#2563eb;margin:0 0 20px;'>Digital Business Hub</h2>
    <p style='color:#555;font-size:15px;margin:0 0 10px;'>Your password reset code is:</p>
    <div style='
      background:#f0f9ff;
      border:2px solid #2563eb;
      border-radius:8px;
      padding:20px;
      margin:20px 0;
      font-size:36px;
      font-weight:bold;
      letter-spacing:8px;
      color:#2563eb;
    '>$otp</div>
    <p style='color:#888;font-size:13px;margin:10px 0 0;'>This code expires in <strong>2 minutes</strong>.</p>
    <p style='color:#888;font-size:13px;margin:5px 0 0;'>If you didn't request this, ignore this email.</p>
  </div>
</body>
</html>
";

$sent = sendMail($email, "Your Password Reset Code – Digital Business Hub", $html);

if (!$sent) {
    /* ── FALLBACK: Return OTP in response for local development ── */
    /* Remove this in production when email is configured */
    echo json_encode([
        'success' => true,
        'dev_otp' => $otp,
        'dev_note' => 'Email sending failed (SMTP blocked). OTP shown for development only.'
    ]);
    exit;
}

echo json_encode(['success' => true]);
