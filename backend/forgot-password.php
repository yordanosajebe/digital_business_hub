<?php
declare(strict_types=1);

require_once "db.php";
require_once "mailer.php";

/* =========================
   VALIDATE INPUT
========================= */
$email = trim($_POST['email'] ?? '');

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../frontend/forgot-password.html?msg=empty");
    exit();
}

/* =========================
   CHECK USER EXISTS
========================= */
$stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
$stmt->execute([$email]);

if (!$stmt->fetch()) {
    // Security: still show "sent" to prevent email enumeration
    header("Location: ../frontend/forgot-password.html?msg=sent");
    exit();
}

/* =========================
   RATE LIMIT (ANTI-SPAM)
========================= */
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM password_resets 
    WHERE email = ? AND created_at > NOW() - INTERVAL 10 MINUTE
");
$stmt->execute([$email]);

if ($stmt->fetchColumn() >= 3) {
    header("Location: ../frontend/forgot-password.html?msg=too_many");
    exit();
}

/* =========================
   GENERATE SECURE TOKEN
========================= */
$token      = bin2hex(random_bytes(32));
$token_hash = hash('sha256', $token);
$expires    = date("Y-m-d H:i:s", strtotime("+1 hour"));

/* =========================
   BUILD RESET LINK & EMAIL
========================= */
$link = "http://localhost/digital_business_hub/frontend/reset-password.html?token=" . urlencode($token);

$html = "
<!DOCTYPE html>
<html>
<body style='font-family:Arial,sans-serif;background:#f4f4f4;padding:30px;'>
  <div style='max-width:500px;margin:auto;background:#fff;border-radius:10px;padding:30px;box-shadow:0 2px 8px rgba(0,0,0,0.1);'>
    <h2 style='color:#2563eb;'>Digital Business Hub</h2>
    <p>Hi there,</p>
    <p>We received a request to reset your password. Click the button below to set a new one:</p>
    <p style='text-align:center;margin:30px 0;'>
      <a href='$link' style='
        display:inline-block;
        background:#2563eb;
        color:#ffffff;
        padding:12px 28px;
        border-radius:6px;
        text-decoration:none;
        font-weight:bold;
        font-size:15px;
      '>Reset My Password</a>
    </p>
    <p style='color:#555;font-size:13px;'>This link expires in <strong>1 hour</strong>.</p>
    <p style='color:#555;font-size:13px;'>If you did not request this, you can safely ignore this email.</p>
    <hr style='border:none;border-top:1px solid #eee;margin:20px 0;'>
    <p style='color:#aaa;font-size:12px;'>Digital Business Hub &mdash; Secure Password Reset</p>
  </div>
</body>
</html>
";

/* =========================
   SAVE TOKEN TO DB
========================= */
try {
    $pdo->beginTransaction();

    // Delete any old tokens for this email
    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
    $stmt->execute([$email]);

    // Insert new token
    $stmt = $pdo->prepare("
        INSERT INTO password_resets (email, token_hash, expires_at)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$email, $token_hash, $expires]);

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Password reset DB error: " . $e->getMessage());
    exit("System error. Please try again later.");
}

/* =========================
   SEND EMAIL
========================= */
$sent = sendMail($email, "Reset Your Password – Digital Business Hub", $html);

if (!$sent) {
    $rawError = $GLOBALS['mailer_last_error'] ?? 'Unknown error';
    error_log("Password reset email failed to send to: $email | Error: $rawError");
    $encodedError = urlencode($rawError);
    header("Location: ../frontend/forgot-password.html?msg=mail_error&detail=$encodedError");
    exit();
}

/* =========================
   LOG THE REQUEST
========================= */
try {
    $stmt = $pdo->prepare("
        INSERT INTO system_logs (type, message)
        VALUES ('password_reset_request', ?)
    ");
    $stmt->execute(["Password reset requested for: " . $email]);
} catch (Exception $e) {
    // Non-critical, don't block the user
    error_log("System log error: " . $e->getMessage());
}

header("Location: ../frontend/forgot-password.html?msg=sent");
exit();
