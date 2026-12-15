<?php
session_start();
include 'config.php';

$title = $_POST['title'];
$file = $_FILES['file']['name'];
$tmp = $_FILES['file']['tmp_name'];

move_uploaded_file($tmp, "../uploads/".$file);

$user_id = $_SESSION['user_id'];

$conn->query("INSERT INTO resources(title,file_path,user_id)
VALUES('$title','$file','$user_id')");

header("Location: ../frontend/dashboard.php");
?>
