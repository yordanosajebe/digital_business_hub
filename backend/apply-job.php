<?php
declare(strict_types=1);

require_once "auth.php";
require_once "db.php";

requireLogin();
requireRole("student");

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$student_id = $_SESSION["user_id"];

/* =========================
   ONLY POST
========================= */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: job.php");
    exit();
}

/* =========================
   INPUT VALIDATION
========================= */
$job_id = $_POST["job_id"] ?? null;
$cover_letter = trim($_POST["cover_letter"] ?? "");

if (!$job_id || !is_numeric($job_id)) {
    exit("Invalid job.");
}

/* =========================
   CHECK JOB EXISTS
========================= */
$stmt = $conn->prepare("SELECT job_id FROM jobs WHERE job_id=? AND status='approved'");
$stmt->bind_param("i", $job_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    exit("Job not available.");
}

/* =========================
   PREVENT DUPLICATE APPLY
========================= */
$stmt = $conn->prepare("
    SELECT application_id 
    FROM applications 
    WHERE student_id=? AND job_id=?
");
$stmt->bind_param("ii", $student_id, $job_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    header("Location: job.php?msg=already_applied");
    exit();
}

/* =========================
   INSERT APPLICATION
========================= */
$stmt = $conn->prepare("
    INSERT INTO applications 
    (job_id, student_id, cover_letter, status, applied_at)
    VALUES (?, ?, ?, 'pending', NOW())
");

$stmt->bind_param("iis", $job_id, $student_id, $cover_letter);

if ($stmt->execute()) {
    header("Location: job.php?msg=applied_success");
    exit();
} else {
    exit("Application failed.");
}
?>
