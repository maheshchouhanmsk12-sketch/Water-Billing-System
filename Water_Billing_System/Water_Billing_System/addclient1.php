<?php
require_once __DIR__ . '/db.php';

if (isset($_POST['add'])) {
    $lname = mysqli_real_escape_string($conn, (string) ($_POST['lname'] ?? ''));
    $fname = mysqli_real_escape_string($conn, (string) ($_POST['fname'] ?? ''));
    $mi = mysqli_real_escape_string($conn, (string) ($_POST['mi'] ?? ''));
    $address = mysqli_real_escape_string($conn, (string) ($_POST['address'] ?? ''));
    $contact = mysqli_real_escape_string($conn, (string) ($_POST['contact'] ?? ''));
    $meterReader = mysqli_real_escape_string($conn, (string) ($_POST['meterReader'] ?? '0'));

    wbs_query($conn, "INSERT INTO owners (lname, fname, mi, address, contact) VALUES ('{$lname}', '{$fname}', '{$mi}', '{$address}', '{$contact}')");
    wbs_query($conn, "INSERT INTO tempo_bill (Client, Prev) VALUES ('{$fname}', '{$meterReader}')");

    wbs_redirect('clients.php');
}
wbs_redirect('clients.php');
