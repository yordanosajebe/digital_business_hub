<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once "db.php";

$companies = $pdo->query("
    SELECT cp.company_id, cp.company_name, cp.industry, cp.location, cp.website, cp.description,
           (SELECT COUNT(*) FROM jobs WHERE company_id = cp.company_id AND status = 'approved') AS live_jobs
    FROM company_profiles cp
    WHERE cp.verified = 1
    ORDER BY live_jobs DESC, cp.company_id DESC
    LIMIT 12
")->fetchAll();

echo json_encode($companies);
