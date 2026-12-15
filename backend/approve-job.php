<?php
declare(strict_types=1);

require_once "db.php";
require_once "auth.php";

requireLogin();
requireRole("admin");

// ===============================
// METHOD CHECK (SECURITY)
// ===============================
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    exit("Method not allowed.");
}

// ===============================
// VALIDATE INPUT
// ===============================
$job_id = $_GET['id'] ?? null;

if (!$job_id || !is_numeric($job_id)) {
    exit("Invalid job ID.");
}

// ===============================
// FETCH JOB (REAL CHECK)
// ===============================
$stmt = $pdo->prepare("
    SELECT job_id, status, job_title, company_id
    FROM jobs
    WHERE job_id = ?
    LIMIT 1
");

$stmt->execute([$job_id]);
$job = $stmt->fetch();

if (!$job) {
    exit("Job not found.");
}

// ===============================
// ALREADY APPROVED CHECK
// ===============================
if ($job['status'] === 'approved') {
    header("Location: admin-dashboard.php?msg=already_approved");
    exit();
}

// ===============================
// APPROVE JOB (WORLD-CLASS UPDATE)
// ===============================
$stmt = $pdo->prepare("
    UPDATE jobs
    SET status = 'approved'
    WHERE job_id = ?
");

$success = $stmt->execute([$job_id]);

// ===============================
// OPTIONAL: LOG ACTION (PRO LEVEL FEATURE)
// ===============================
// (You can create admin_logs table later)
// $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action, target_id, created_at)
// VALUES (?, 'APPROVE_JOB', ?, NOW())");
// $stmt->execute([$_SESSION["user_id"], $job_id]);

// ===============================
// REDIRECT WITH STATUS
// ===============================
if ($success) {
    $from = $_GET['from'] ?? 'dashboard';
    $redirect = $from === 'jobs' ? 'admin-jobs.php?msg=approved' : 'admin-dashboard.php?msg=job_approved';
    header("Location: $redirect");
    exit();
}

exit("Failed to approve job.");
?>
