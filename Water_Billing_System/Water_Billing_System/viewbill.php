<?php require_once __DIR__ . '/db.php'; ?>
<html>
<head>
<link rel="stylesheet" type="text/css" href="css/bootstrap/dist/css/bootstrap.css" />
<link rel="stylesheet" type="text/css" href="css/bootstrap/dist/css/bootstrap.min.css" />
<link rel="stylesheet" type="text/css" href="css/bootstrap/dist/css/bootstrap-theme.css" />
<link rel="stylesheet" type="text/css" href="css/bootstrap/dist/css/bootstrap-theme.min.css" />
</head>

<h4>Note: Bill Amount = Total Consumption * Price/unit<br />&copy; 2016</h4>
<?php
$id = (int) ($_REQUEST['id'] ?? 0);
$result = wbs_query($conn, "SELECT * FROM bill WHERE owners_id = '{$id}'");

echo "<table class=\"table table-striped table-hover table-bordered\">
<tr>
<th>Id</th>
<th>Previous Reading</th>
<th>Present Reading</th>
<th>Consuption</th>
<th>Price</th>
<th>Date</th>
<th>Bill Amount</th>
<th>Action</th>
</tr>";

if ($result && $result instanceof mysqli_result) {
    while ($row = mysqli_fetch_array($result)) {
        $prev = (float) ($row['prev'] ?? 0);
        $pres = (float) ($row['pres'] ?? 0);
        $price = (float) ($row['price'] ?? 0);
        $totalcons = $pres - $prev;
        $bill = $totalcons * $price;
        echo "<tr>";
        echo "<td>" . htmlspecialchars((string)$row['id'], ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>" . htmlspecialchars((string)$prev, ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>" . htmlspecialchars((string)$pres, ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>" . htmlspecialchars((string)$totalcons, ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>" . htmlspecialchars((string)$price, ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>" . htmlspecialchars((string)$row['date'], ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>" . htmlspecialchars((string)$bill, ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td><a rel='facebox' href='viewpayment.php?id=" . urlencode((string)$row['id']) . "'><span class=\"glyphicon glyphicon-eye-open\">View</span></a> | ";
        echo "<a rel='facebox' href='delbill.php?id=" . urlencode((string)$row['id']) . "'>Del</a></td>";
        echo "</tr>";
    }
}
echo "</table>";
?>
</html>
