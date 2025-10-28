<?php
session_start();
session_destroy();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Logging out...</title>
</head>
<body>
    <script>
    // Clear username from localStorage on logout
    if (typeof(Storage) !== "undefined") {
        localStorage.removeItem('username');
    }
    // Redirect to login page
    window.location.href = 'login.php';
    </script>
</body>
</html>



