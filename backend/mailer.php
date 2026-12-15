<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . "/PHPMailer/src/Exception.php";
require_once __DIR__ . "/PHPMailer/src/PHPMailer.php";
require_once __DIR__ . "/PHPMailer/src/SMTP.php";

/* ============================================================
   MAILER — HTTP API via cURL (bypasses all SMTP firewall blocks)
   Uses Brevo free API (300 emails/day, no credit card)
   Port 443 HTTPS — never blocked by ISPs or firewalls
   ============================================================
   Setup (2 min):
   1. Go to https://app.brevo.com → Sign up free
   2. Settings → API Keys → Generate API Key
   3. Paste key below
   ============================================================ */

define('BREVO_API_KEY', 'PASTE_YOUR_BREVO_API_KEY_HERE');
define('MAIL_FROM_EMAIL', 'yordanosajebe@gmail.com');
define('MAIL_FROM_NAME',  'Digital Business Hub');

function sendMail(string $to, string $subject, string $htmlBody): bool
{
    /* ── Brevo HTTP API (works even when SMTP is blocked) ── */
    if (BREVO_API_KEY !== 'PASTE_YOUR_BREVO_API_KEY_HERE') {
        $payload = json_encode([
            'sender'      => ['name' => MAIL_FROM_NAME, 'email' => MAIL_FROM_EMAIL],
            'to'          => [['email' => $to]],
            'subject'     => $subject,
            'htmlContent' => $htmlBody,
        ]);

        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'accept: application/json',
                'api-key: ' . BREVO_API_KEY,
                'content-type: application/json',
            ],
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if (!$curlErr && $httpCode >= 200 && $httpCode < 300) {
            return true;
        }

        $GLOBALS['mailer_last_error'] = $curlErr
            ? 'Network error: ' . $curlErr
            : 'Brevo error ' . $httpCode . ': ' . $response;
        return false;
    }

    $GLOBALS['mailer_last_error'] = 'Email not configured. Please set up Brevo API key in mailer.php';
    return false;
}
