<?php
require_once "db.php";
require_once "auth.php";
requireLogin();
requireRole("admin");

$id = $_GET['id'] ?? null;
if (!$id || !is_numeric($id)) {
    header("Location: admin-companies.php");
    exit();
}

$pdo->prepare("UPDATE company_profiles SET verified=1 WHERE company_id=?")->execute([$id]);

$from = $_GET['from'] ?? 'companies';
header("Location: admin-companies.php?msg=verified");
exit();
