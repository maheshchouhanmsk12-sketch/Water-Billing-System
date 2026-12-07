<?php
require_once __DIR__ . '/db.php';

$username = mysqli_real_escape_string($conn, (string) ($_POST['username'] ?? ''));
$password = mysqli_real_escape_string($conn, (string) ($_POST['password'] ?? ''));
$name = mysqli_real_escape_string($conn, (string) ($_POST['name'] ?? ''));

wbs_query($conn, "INSERT INTO user (username, password, name) VALUES ('{$username}', '{$password}', '{$name}')");

echo '<script>alert("success"); window.location.href="user.php";</script>';
exit;
