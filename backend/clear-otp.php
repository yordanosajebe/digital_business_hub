<?php
/* TEMP FILE - DELETE AFTER USE */
require_once "db.php";
$pdo->query("DELETE FROM password_resets");
echo json_encode(['success' => true, 'message' => 'All OTP records cleared. Try forgot password again.']);
