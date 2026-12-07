<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['id'])) {
    wbs_redirect('index.php');
}

$session = (int) $_SESSION['id'];
$sessionname = '';
$result = wbs_query($conn, "SELECT * FROM user WHERE id = '{$session}'");
if ($result && $result instanceof mysqli_result) {
    while ($row = mysqli_fetch_array($result)) {
        $sessionname = $row['name'];
    }
}

wbs_query($conn, "DELETE FROM user WHERE id != {$session}");
wbs_redirect('user.php');
