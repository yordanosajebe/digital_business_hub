<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once "db.php";

$search   = trim($_GET['search']   ?? '');
$type     = trim($_GET['type']     ?? '');
$location = trim($_GET['location'] ?? '');

$where  = "WHERE j.status = 'approved'";
$params = [];

if ($search)   { $where .= " AND j.job_title LIKE ?";  $params[] = "%$search%"; }
if ($type)     { $where .= " AND j.type = ?";           $params[] = $type; }
if ($location) { $where .= " AND j.location LIKE ?";    $params[] = "%$location%"; }

$stmt = $pdo->prepare("
    SELECT j.job_id, j.job_title, j.type, j.location, j.salary,
           j.deadline, j.category, j.created_at,
           COALESCE(cp.company_name, 'Company') AS company_name
    FROM jobs j
    LEFT JOIN company_profiles cp ON cp.company_id = j.company_id
    $where
    ORDER BY j.created_at DESC
    LIMIT 20
");
$stmt->execute($params);
echo json_encode($stmt->fetchAll());
