<?php
session_start();

/* Check if user is logged in */
function requireLogin() {
    if (!isset($_SESSION["user_id"])) {
        header("Location: /digital_business_hub/frontend/login.html");
        exit();
    }
}

/* Check role access */
function requireRole($role) {
    if (!isset($_SESSION["role"]) || $_SESSION["role"] !== $role) {
        header("Location: /digital_business_hub/frontend/login.html");
        exit();
    }
}

/* Logout function */
function logout() {
    session_unset();
    session_destroy();
    header("Location: /digital_business_hub/frontend/login.html");
    exit();
}
?>
