<?php
require_once __DIR__ . '/db.php';

$owner_id = (int) ($_REQUEST['id'] ?? 0);
$id = (int) ($_POST['id'] ?? $owner_id);
$lname = mysqli_real_escape_string($conn, (string) ($_POST['lname'] ?? ''));
$fname = mysqli_real_escape_string($conn, (string) ($_POST['fname'] ?? ''));
$mi = mysqli_real_escape_string($conn, (string) ($_POST['mi'] ?? ''));
$address = mysqli_real_escape_string($conn, (string) ($_POST['address'] ?? ''));
$contact = mysqli_real_escape_string($conn, (string) ($_POST['contact'] ?? ''));

wbs_query($conn, "UPDATE owners SET id = '{$id}', lname = '{$lname}', fname = '{$fname}', mi = '{$mi}', address = '{$address}', contact = '{$contact}' WHERE id = '{$owner_id}'");
wbs_redirect('billing.php');
