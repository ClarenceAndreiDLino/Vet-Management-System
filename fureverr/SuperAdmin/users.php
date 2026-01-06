<?php
session_start();
if (!isset($_SESSION['display_name'])) { header('Location: ../Register/index.php'); exit(); }
$role = $_SESSION['role'] ?? 'User';
if ($role !== 'SuperAdmin') { header('Location: ../Register/dashboard.php'); exit(); }

// Use centralized database configuration
require_once '../Register/config.php';
$db = getDatabaseConnection();
if (!$db || $db->connect_error) { die('DB connection failed'); }

// Handle SuperAdmin actions: create/update/delete
$isSuper = ($role === 'SuperAdmin');
$canManage = ($role === 'SuperAdmin');
if ($canManage && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'bulk_delete') {
        $idsCsv = $_POST['ids'] ?? '';
        $ids = array_filter(array_map('intval', explode(',', $idsCsv)));
        if (!empty($ids)) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $types = str_repeat('i', count($ids));
            $stmt = $db->prepare("DELETE FROM user WHERE UserID IN ($in)");
            $stmt->bind_param($types, ...$ids);
            $stmt->execute();
            $stmt->close();
        }
        header('Location: users.php'); exit();
    }
    if ($action === 'delete') {
        $id = (int)($_POST['UserID'] ?? 0);
        if ($id > 0) {
            $stmt = $db->prepare('DELETE FROM user WHERE UserID = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
        }
        header('Location: users.php'); exit();
    }
    if ($action === 'update') {
        $id = (int)($_POST['UserID'] ?? 0);
        $name = trim($_POST['Name'] ?? '');
        $email = trim($_POST['Email'] ?? '');
        $uRole = $_POST['Role'] ?? 'User';
        $newPassword = $_POST['Password'] ?? '';
        if ($id > 0 && $name !== '' && $email !== '' && in_array($uRole, ['SuperAdmin','Doctor','User'])) {
            if ($newPassword !== '') {
                $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                $stmt = $db->prepare('UPDATE user SET Name=?, Email=?, Role=?, Password=? WHERE UserID=?');
                $stmt->bind_param('ssssi', $name, $email, $uRole, $hash, $id);
            } else {
                $stmt = $db->prepare('UPDATE user SET Name=?, Email=?, Role=? WHERE UserID=?');
                $stmt->bind_param('sssi', $name, $email, $uRole, $id);
            }
            $stmt->execute();
            $stmt->close();
        }
        header('Location: users.php'); exit();
    }
    if ($action === 'create') {
        $name = trim($_POST['Name'] ?? '');
        $email = trim($_POST['Email'] ?? '');
        $uRole = $_POST['Role'] ?? 'User';
        $password = $_POST['Password'] ?? '';
        if ($name !== '' && $email !== '' && $password !== '' && in_array($uRole, ['SuperAdmin','Doctor','User'])) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare('INSERT INTO user (Name, Email, Password, Role) VALUES (?,?,?,?)');
            $stmt->bind_param('ssss', $name, $email, $hash, $uRole);
            @$stmt->execute();
            $stmt->close();
        }
        header('Location: users.php'); exit();
    }
}

// Load users
$users = [];
$res = $db->query('SELECT UserID, Name, Email, Role, CreatedAt FROM user ORDER BY UserID ASC');
if ($res) { while ($row = $res->fetch_assoc()) { $users[] = $row; } $res->close(); }
?>
<!DOCTYPE html>
<html>
<head>
  <meta http-equiv="refresh" content="0; url=superadmin_dashboard.php?page=users">
  <title>Redirecting…</title>
  <script>location.replace('superadmin_dashboard.php?page=users');</script>
</head>
<body>
  If you are not redirected automatically, <a href="superadmin_dashboard.php?page=users">go here</a>.
</body>
</html>


