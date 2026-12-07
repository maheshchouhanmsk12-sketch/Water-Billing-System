<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['id'])) {
    wbs_redirect('index.php');
}

$id = (int) ($_REQUEST['id'] ?? 0);
$prev = 0;
$owners_id = 0;
$pres = 0;
$price = 0;
$totalcons = 0;
$bill = 0;
$date = '';

$result = wbs_query($conn, "SELECT * FROM bill WHERE id = '{$id}'");
if ($result && $result instanceof mysqli_result) {
    while ($row = mysqli_fetch_array($result)) {
        $prev = (float) ($row['prev'] ?? 0);
        $owners_id = (int) ($row['owners_id'] ?? 0);
        $pres = (float) ($row['pres'] ?? 0);
        $price = (float) ($row['price'] ?? 0);
        $totalcons = $pres - $prev;
        $bill = $totalcons * $price;
        $date = $row['date'] ?? '';
    }
}

$result = wbs_query($conn, "SELECT * FROM owners WHERE id = '{$owners_id}'");
$test = ($result && $result instanceof mysqli_result) ? mysqli_fetch_array($result) : null;
if (!$test) {
    die("Error: Data not found..");
}
$id = $test['id'];
$lname = $test['lname'];
$fname = $test['fname'];
$mi = $test['mi'];
$address = $test['address'];
$contact = $test['contact'];

$session = (int) $_SESSION['id'];
$sessionname = 'Cashier';
$userResult = wbs_query($conn, "SELECT * FROM user WHERE id = '{$session}'");
if ($userResult && $userResult instanceof mysqli_result) {
    while ($row = mysqli_fetch_array($userResult)) {
        $sessionname = $row['name'];
    }
}
?>
<html>
<head><title>Smart Utilities</title>
<link rel="stylesheet" type="text/css" href="css/bootstrap/dist/css/bootstrap.css" />
<link rel="stylesheet" type="text/css" href="css/bootstrap/dist/css/bootstrap.min.css" />
<link rel="stylesheet" type="text/css" href="css/bootstrap/dist/css/bootstrap-theme.css" />
<link rel="stylesheet" type="text/css" href="css/bootstrap/dist/css/bootstrap-theme.min.css" />
<script>
function printDiv(data) {
   var printContents = document.getElementById('data').innerHTML;
   var originalContents = document.body.innerHTML;
   document.body.innerHTML = printContents;
   window.print();
   document.body.innerHTML = originalContents;
}
</script>
</head>
<body style="background-size:cover; font-family:'Courier New', Courier;">
<style type="text/css">
#data { margin: 0 auto; width:700px; padding:20px; border:#066 thin ridge; height:600px; }
</style>
<div id="data">
<center>
<h4><center><b>Water Billing System</b></center></h4>
<p>ESPSN - ESSP</p>
<p><strong>Bill Invoice</strong></p>
<p>Phone: +255 (0) 654 235</p>
<i style="text-align:right; margin-left:250px;">Date: <?php echo htmlspecialchars((string)$date, ENT_QUOTES, 'UTF-8'); ?></i>
</center>
<div id="context">
<table class="table table-striped table-bordered">
<tr><td>Last Name:</td><td><b><i><?php echo htmlspecialchars((string)$lname, ENT_QUOTES, 'UTF-8'); ?></i></b></td><td>Client ID</td><td><i>SMART/00<?php echo (int)$id; ?></i></td></tr>
<tr><td>First Name</td><td><b><i><?php echo htmlspecialchars((string)$fname, ENT_QUOTES, 'UTF-8'); ?></i></b></td><td bordercolor="#000000">Meter Number</td><td><?php echo htmlspecialchars((string)$mi, ENT_QUOTES, 'UTF-8'); ?></td></tr>
<tr><td>Address: </td><td><b><i><?php echo htmlspecialchars((string)$address, ENT_QUOTES, 'UTF-8'); ?></i></b></td></tr>
<tr><td bordercolor="#000000">Contact: </td><td><b><i><?php echo htmlspecialchars((string)$contact, ENT_QUOTES, 'UTF-8'); ?></i></b></td></tr>
<tr><td bordercolor="#000000">Previous Reading :</td><td><b><i><?php echo htmlspecialchars((string)$prev, ENT_QUOTES, 'UTF-8'); ?></i></b></td><td bordercolor="#000000">Present Reading : </td><td><b><i><?php echo htmlspecialchars((string)$pres, ENT_QUOTES, 'UTF-8'); ?></i></b></td></tr>
<tr><td bordercolor="#000000">Consuption: </td><td><b><i><?php echo htmlspecialchars((string)$totalcons, ENT_QUOTES, 'UTF-8'); ?></i></b></td><td bordercolor="#000000">Price / unit : </td>
<td><b><i><?php echo htmlspecialchars((string)$price, ENT_QUOTES, 'UTF-8'); ?>&nbsp;Tshs</i></b></td>
</tr>
<tr><td colspan="4"><center><h2>Total Invoice:<b><i> <?php echo htmlspecialchars((string)$bill, ENT_QUOTES, 'UTF-8'); ?> /= Tshs</i></b></h2></center></td></tr>
<tr><td>Casher: <?php echo htmlspecialchars((string)$sessionname, ENT_QUOTES, 'UTF-8'); ?></td><td>Signature:_____________</td></tr>
</table>
</div>
</div>
<CENTER><button type="button" class="btn btn-default" onclick="printDiv(data)"><span class="glyphicon glyphicon-print"></span>&nbsp;Print Bill</button>&nbsp;<a href="bill.php"><button class="btn btn-danger"><span class="glyphicon glyphicon-arrow-left"></span>&nbsp;Go back</button></a></CENTER>
</body>
</html>
