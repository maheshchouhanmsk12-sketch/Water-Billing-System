<?php
require_once __DIR__ . '/db.php';

$owners_id = (int) ($_POST['owners_id'] ?? 0);
$prev = (float) ($_POST['prev'] ?? 0);
$pres = (float) ($_POST['pres'] ?? 0);
$totalcun = $pres - $prev;
$price = (float) ($_POST['price'] ?? 0);
$pricetotal = $totalcun * $price;
$date = mysqli_real_escape_string($conn, (string) ($_POST['date'] ?? date('y/m/d H:i:s')));

$prevSafe = mysqli_real_escape_string($conn, (string) $prev);
$presSafe = mysqli_real_escape_string($conn, (string) $pres);
$priceTotalSafe = mysqli_real_escape_string($conn, (string) $pricetotal);

wbs_query($conn, "INSERT INTO bill (owners_id, prev, pres, price, date) VALUES ('{$owners_id}', '{$prevSafe}', '{$presSafe}', '{$priceTotalSafe}', '{$date}')");
wbs_query($conn, "UPDATE tempo_bill SET Prev = '{$presSafe}' WHERE id = '{$owners_id}'");

echo '<script>alert("success"); window.location.href="bill.php";</script>';
exit;
