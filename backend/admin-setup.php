<?php
/**
 * ADMIN SETUP — ONE TIME USE
 * Access: http://localhost/digital_business_hub/backend/admin-setup.php
 * DELETE THIS FILE after creating the admin account!
 */
require_once "db.php";

/* ── Secret key to prevent unauthorized access ── */
define('SETUP_KEY', 'DBH_ADMIN_2026');

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Verify secret key */
    if (($_POST['setup_key'] ?? '') !== SETUP_KEY) {
        $error = 'Invalid setup key.';
    } else {

        $first_name = trim($_POST['first_name'] ?? '');
        $last_name  = trim($_POST['last_name']  ?? '');
        $email      = trim($_POST['email']      ?? '');
        $username   = trim($_POST['username']   ?? '');
        $password   = $_POST['password']        ?? '';

        if (!$first_name || !$last_name || !$email || !$username || !$password) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } else {
            /* Check if admin already exists */
            $check = $pdo->prepare("SELECT user_id FROM users WHERE role = 'admin' LIMIT 1");
            $check->execute();
            if ($check->fetch()) {
                $error = 'An admin account already exists. Delete this file immediately.';
            } else {
                /* Check duplicate email/username */
                $dup = $pdo->prepare("SELECT user_id FROM users WHERE email = ? OR username = ?");
                $dup->execute([$email, $username]);
                if ($dup->fetch()) {
                    $error = 'Email or username already in use.';
                } else {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $stmt   = $pdo->prepare("
                        INSERT INTO users (first_name, last_name, username, email, password, role)
                        VALUES (?, ?, ?, ?, ?, 'admin')
                    ");
                    if ($stmt->execute([$first_name, $last_name, $username, $email, $hashed])) {
                        $success = 'Admin account created! <strong>Delete this file now.</strong>';
                    } else {
                        $error = 'Database error. Try again.';
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Setup | Digital Business Hub</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',system-ui,sans-serif;background:#0f172a;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.card{background:#1e293b;border-radius:20px;padding:40px;width:100%;max-width:480px;box-shadow:0 25px 60px rgba(0,0,0,.5)}
.logo{text-align:center;margin-bottom:32px}
.logo h1{font-size:22px;font-weight:800;color:#fff;margin-bottom:4px}
.logo p{font-size:13px;color:#64748b}
.warn{background:#7f1d1d;border:1px solid #ef4444;color:#fca5a5;padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:24px;text-align:center}
.err{background:#450a0a;border:1px solid #dc2626;color:#fca5a5;padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:16px}
.ok{background:#052e16;border:1px solid #16a34a;color:#86efac;padding:16px;border-radius:10px;font-size:14px;margin-bottom:16px;text-align:center}
.fg{margin-bottom:16px}
.fg label{display:block;font-size:12px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px}
.fg input{width:100%;padding:11px 14px;background:#0f172a;border:1.5px solid #334155;border-radius:9px;font-size:14px;color:#f1f5f9;outline:none;transition:border-color .15s;font-family:inherit}
.fg input:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.15)}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.btn{width:100%;padding:13px;background:linear-gradient(135deg,#dc2626,#b91c1c);color:#fff;border:none;border-radius:10px;font-size:15px;font-weight:700;cursor:pointer;margin-top:8px;transition:opacity .15s}
.btn:hover{opacity:.9}
.note{font-size:11px;color:#475569;text-align:center;margin-top:16px;line-height:1.7}
</style>
</head>
<body>
<div class="card">
    <div class="logo">
        <h1>🔐 Admin Setup</h1>
        <p>Digital Business Hub — One-time admin creation</p>
    </div>

    <div class="warn">⚠️ This page must be deleted after use. Never share this URL.</div>

    <?php if ($error): ?><div class="err">❌ <?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="ok">✅ <?php echo $success; ?> <br><a href="../frontend/login.html" style="color:#4ade80">Go to Login →</a></div><?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST">
        <div class="fg">
            <label>Setup Key *</label>
            <input type="password" name="setup_key" placeholder="Enter setup key" required>
        </div>
        <div class="g2">
            <div class="fg"><label>First Name *</label><input type="text" name="first_name" placeholder="First" required></div>
            <div class="fg"><label>Last Name *</label><input type="text" name="last_name" placeholder="Last" required></div>
        </div>
        <div class="fg"><label>Username *</label><input type="text" name="username" placeholder="admin_username" required></div>
        <div class="fg"><label>Email *</label><input type="email" name="email" placeholder="admin@digitalbusinesshub.com" required></div>
        <div class="fg"><label>Password * (min 8 chars)</label><input type="password" name="password" placeholder="Strong password" required></div>
        <button type="submit" class="btn">🔐 Create Admin Account</button>
    </form>
    <div class="note">Setup Key: <strong style="color:#94a3b8">DBH_ADMIN_2026</strong><br>Change this in the file before use.</div>
    <?php endif; ?>
</div>
</body>
</html>
