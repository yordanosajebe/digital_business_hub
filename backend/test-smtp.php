<?php
/**
 * SMTP CONNECTION TEST
 * Visit: http://localhost/digital_business_hub/backend/test-smtp.php
 * DELETE after testing!
 */

$results = [];

// Test port 587
$fp587 = @fsockopen('smtp.gmail.com', 587, $errno, $errstr, 5);
$results['Port 587 (TLS)'] = $fp587 ? '✅ OPEN — can connect' : '❌ BLOCKED — ' . $errstr;
if ($fp587) fclose($fp587);

// Test port 465
$fp465 = @fsockopen('ssl://smtp.gmail.com', 465, $errno, $errstr, 5);
$results['Port 465 (SSL)'] = $fp465 ? '✅ OPEN — can connect' : '❌ BLOCKED — ' . $errstr;
if ($fp465) fclose($fp465);

// Test Mailtrap port 2525
$fpm = @fsockopen('sandbox.smtp.mailtrap.io', 2525, $errno, $errstr, 5);
$results['Mailtrap 2525'] = $fpm ? '✅ OPEN — can connect' : '❌ BLOCKED — ' . $errstr;
if ($fpm) fclose($fpm);

echo '<!DOCTYPE html><html><head><style>
body{font-family:Arial,sans-serif;max-width:600px;margin:40px auto;padding:20px;background:#f8fafc}
h2{color:#0f172a;margin-bottom:20px}
.row{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;background:#fff;border-radius:10px;margin-bottom:10px;box-shadow:0 1px 4px rgba(0,0,0,.08)}
.label{font-weight:600;color:#374151;font-size:15px}
.result{font-size:14px}
.note{background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:14px 18px;font-size:13px;color:#92400e;margin-top:20px}
</style></head><body>';

echo '<h2>📧 SMTP Connection Test</h2>';

foreach ($results as $label => $result) {
    $color = str_contains($result, '✅') ? '#065f46' : '#991b1b';
    $bg    = str_contains($result, '✅') ? '#d1fae5' : '#fee2e2';
    echo "<div class='row' style='border-left:4px solid $color'>
        <span class='label'>$label</span>
        <span class='result' style='color:$color;background:$bg;padding:4px 12px;border-radius:99px'>$result</span>
    </div>";
}

echo '<div class="note">
    <strong>What to do:</strong><br>
    • If Port 587 or 465 shows ✅ → Gmail will work<br>
    • If Mailtrap 2525 shows ✅ → Use Mailtrap<br>
    • If all show ❌ → Your firewall is blocking all outbound SMTP
</div>';

echo '</body></html>';
