<?php
require_once __DIR__ . '/db.php';

$user_id = (int) ($_REQUEST['id'] ?? 0);
$id = (int) ($_POST['id'] ?? $user_id);
$username = mysqli_real_escape_string($conn, (string) ($_POST['username'] ?? ''));
$password = mysqli_real_escape_string($conn, (string) ($_POST['password'] ?? ''));
$name = mysqli_real_escape_string($conn, (string) ($_POST['name'] ?? ''));

wbs_query($conn, "UPDATE user SET id = '{$id}', username = '{$username}', password = '{$password}', name = '{$name}' WHERE id = '{$user_id}'");
wbs_redirect('user.php');
