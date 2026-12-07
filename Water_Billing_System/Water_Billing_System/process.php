<?php
session_start();
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    wbs_redirect('index.php');
}

$username = isset($_POST['username']) ? trim((string) $_POST['username']) : '';
$password = isset($_POST['password']) ? (string) $_POST['password'] : '';

if ($username === '' || $password === '' || !($conn instanceof mysqli)) {
    wbs_redirect('index.php?err=1');
}

$safeUser = mysqli_real_escape_string($conn, $username);
$safePass = mysqli_real_escape_string($conn, $password);

$login = wbs_query($conn, "SELECT * FROM user WHERE username = '{$safeUser}' AND password = '{$safePass}' LIMIT 1");
$row = ($login && $login instanceof mysqli_result) ? mysqli_fetch_array($login) : null;

if ($row) {
    $_SESSION['id'] = $row['id'];
    wbs_redirect('billing.php');
} else {
    wbs_redirect('index.php?err=1');
}
