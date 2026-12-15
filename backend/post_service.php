<?php
session_start();
include 'config.php';

$title = $_POST['title'];
$desc = $_POST['description'];

$user_id = $_SESSION['user_id'];

$conn->query("INSERT INTO services(title,description,user_id)
VALUES('$title','$desc','$user_id')");

header("Location: ../frontend/dashboard.php");
?>
