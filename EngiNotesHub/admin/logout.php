<?php
session_start();

// Clear admin session
$_SESSION['admin_id'] = null;
$_SESSION['admin_username'] = null;
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);

// Redirect to admin login
header("Location: login.php");
exit;
?>
