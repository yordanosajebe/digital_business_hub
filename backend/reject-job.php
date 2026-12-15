<?php
declare(strict_types=1);
require_once "db.php";
require_once "auth.php";
requireLogin();
requireRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    exit("Method not allowed.");
}

$job_id = $_GET['id'] ?? null;
if (!$job_id || !is_numeric($job_id)) {
    header("Location: admin-dashboard.php");
    exit();
}

$stmt = $pdo->prepare("UPDATE jobs SET status = 'rejected' WHERE job_id = ?");
$stmt->execute([$job_id]);

$from = $_GET['from'] ?? 'dashboard';
$redirect = $from === 'jobs' ? 'admin-jobs.php?msg=rejected' : 'admin-dashboard.php?msg=job_rejected';
header("Location: $redirect");
exit();
