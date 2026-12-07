<?php
session_start();
require_once __DIR__ . '/db.php';

$owner_id = (int) ($_REQUEST['id'] ?? 0);
$result = wbs_query($conn, "SELECT * FROM owners WHERE id = '{$owner_id}'");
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

$fnameSafe = mysqli_real_escape_string($conn, (string) $fname);
$q = wbs_query($conn, "SELECT Prev FROM tempo_bill WHERE Client = '{$fnameSafe}'");
$results = ($q && $q instanceof mysqli_result) ? mysqli_fetch_array($q) : null;
$previous = $results ? ($results['Prev'] ?? '0') : '0';
?>
<p><h1>Client Bill</h1></p>
 <h1>Name: <?php echo htmlspecialchars($lname . ' ' . $fname . ' ' . $mi, ENT_QUOTES, 'UTF-8'); ?></h1>
<p><?php $date = date('y/m/d H:i:s'); echo htmlspecialchars($date, ENT_QUOTES, 'UTF-8'); ?></p>
 <form method="post" action="addbill.php">
 <table width="346" border="1">
  <tr>
  <input type="hidden" name="owners_id" value="<?php echo (int)$id; ?>" />
  <input type="hidden" name="date" value="<?php echo htmlspecialchars($date, ENT_QUOTES, 'UTF-8'); ?>" />
    <td width="118">Previous Reading:</td>
    <td width="66"><input type="text" name="prev" value="<?php echo htmlspecialchars((string)$previous, ENT_QUOTES, 'UTF-8'); ?>" /></td>
    <td>ml</td>
  </tr>
  <tr>
    <td>Present Reading:</td>
    <td><input type="text" name="pres" /></td>
    <td>ml</td>
  </tr>
  <tr>
    <td>Price/ml</td>
    <td><input type="text" name="price" value="10" /></td>
    <td>Tshs</td>
  </tr>
   <tr>
    <td><input type="submit" name="total" value="Add" /></td>
  </tr>
</table>
</form>
