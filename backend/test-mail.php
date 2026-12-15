<?php
/**
 * MAIL DEBUG TESTER
 * Visit: http://localhost/digital_business_hub/backend/test-mail.php
 * DELETE THIS FILE after confirming email works!
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . "/PHPMailer/src/Exception.php";
require_once __DIR__ . "/PHPMailer/src/PHPMailer.php";
require_once __DIR__ . "/PHPMailer/src/SMTP.php";
require_once __DIR__ . "/mailer.php";

echo "<!DOCTYPE html><html><head>
<style>
  body { font-family: Arial, sans-serif; max-width: 700px; margin: 40px auto; padding: 20px; }
  .ok  { background: #d1fae5; border: 1px solid #6ee7b7; padding: 16px; border-radius: 8px; }
  .err { background: #fee2e2; border: 1px solid #fca5a5; padding: 16px; border-radius: 8px; }
  code { background: #f3f4f6; padding: 2px 6px; border-radius: 4px; font-size: 13px; }
  ul   { line-height: 2; }
</style>
</head><body>";

echo "<h2>📧 Mail Debug Tester — Digital Business Hub</h2>";

// Check if credentials are still placeholders
if (MAIL_USERNAME === 'PASTE_MAILTRAP_USERNAME_HERE') {
    echo "<div class='err'>
        <h3>⚠️ Credentials not set yet!</h3>
        <p>You need to paste your Mailtrap credentials into <code>backend/mailer.php</code>.</p>
        <h4>How to get them (2 minutes, free):</h4>
        <ol>
            <li>Go to <a href='https://mailtrap.io' target='_blank'><strong>mailtrap.io</strong></a> → Sign up free</li>
            <li>Go to <strong>Email Testing → Inboxes → My Inbox</strong></li>
            <li>Click <strong>\"Show Credentials\"</strong> (or the SMTP tab)</li>
            <li>Copy <strong>Username</strong> and <strong>Password</strong></li>
            <li>Paste them into <code>backend/mailer.php</code> lines 16–17</li>
            <li>Refresh this page to test</li>
        </ol>
    </div>";
    exit;
}

// Try sending
$result = sendMail(
    'test@example.com',
    'Test Email — Digital Business Hub',
    '<h2 style=\"color:#2563eb\">✅ It works!</h2><p>PHPMailer + Mailtrap is configured correctly.</p>'
);

if ($result) {
    echo "<div class='ok'>
        <h3>✅ Email sent successfully!</h3>
        <p>Check your <a href='https://mailtrap.io' target='_blank'><strong>Mailtrap inbox</strong></a> — the email is there.</p>
        <p>Your forgot-password flow will now work. <strong>Delete this file when done.</strong></p>
    </div>";
} else {
    $err = $GLOBALS['mailer_last_error'] ?? 'Unknown error';
    echo "<div class='err'>
        <h3>❌ Email failed</h3>
        <p><strong>Error:</strong> <code>" . htmlspecialchars($err) . "</code></p>
        <p>Double-check your Mailtrap Username and Password in <code>backend/mailer.php</code>.</p>
    </div>";
}

echo "</body></html>";
?>
