<?php
session_start();

$errors = [];
if (isset($_SESSION['registration_errors'])) {
    $errors = $_SESSION['registration_errors'];
    unset($_SESSION['registration_errors']); // Clear the errors after retrieving
}

echo json_encode(['errors' => $errors]);
?>
