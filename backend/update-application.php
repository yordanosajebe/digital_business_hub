<?php
require_once "auth.php";
require_once "db.php";
requireLogin();
requireRole("company");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: company-dashboard.php");
    exit();
}

$application_id = (int)($_POST["application_id"] ?? 0);
$action         = $_POST["action"] ?? '';
$redirect       = $_POST["redirect"] ?? 'company-dashboard.php';

if (!$application_id || !in_array($action, ["approved", "rejected"])) {
    header("Location: company-dashboard.php");
    exit();
}

/* Verify this application belongs to this company */
$check = $pdo->prepare("
    SELECT a.application_id FROM applications a
    JOIN jobs j ON a.job_id = j.job_id
    WHERE a.application_id = ? AND j.company_id = ?
");
$check->execute([$application_id, $_SESSION["user_id"]]);
if (!$check->fetch()) {
    header("Location: company-dashboard.php");
    exit();
}

$pdo->prepare("UPDATE applications SET status = ? WHERE application_id = ?")
    ->execute([$action, $application_id]);

$safeRedirect = in_array($redirect, ['company-dashboard.php', 'company-applicants.php'])
    ? $redirect : 'company-dashboard.php';

header("Location: $safeRedirect?msg=$action");
exit();
