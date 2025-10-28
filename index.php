<?php
require_once 'config.php';

// Redirect to login if not logged in, otherwise to dashboard
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
} else {
    header('Location: dashboard.php');
    exit;
}
?>

