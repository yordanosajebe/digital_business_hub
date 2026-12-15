<?php
session_start();
session_unset();
session_destroy();

header("Location: /digital_business_hub/frontend/login.html");
exit();
?>
