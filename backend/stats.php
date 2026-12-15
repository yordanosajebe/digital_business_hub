<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once "db.php";

$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM users WHERE role='student')          AS students,
        (SELECT COUNT(*) FROM users WHERE role='company')          AS companies,
        (SELECT COUNT(*) FROM jobs   WHERE status='approved')      AS live_jobs,
        (SELECT COUNT(*) FROM applications)                        AS applications
")->fetch();

echo json_encode([
    'students'     => (int)($stats['students']     ?? 0),
    'companies'    => (int)($stats['companies']    ?? 0),
    'live_jobs'    => (int)($stats['live_jobs']    ?? 0),
    'applications' => (int)($stats['applications'] ?? 0),
]);
