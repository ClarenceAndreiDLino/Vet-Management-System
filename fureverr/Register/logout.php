<?php
// Logout: clear session and return to login
session_start();
session_destroy();
header("Location: index.php");
exit();
?>
