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
?>
<p><h1>Owners Update</h1></p>
  <form method="post" action="editecex.php">
<table width="342" border="0">
  <tr>
    <td width="107">Owners Id:</td>
    <td width="315"><input type="text" name="id" value="<?php echo htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8'); ?>" /></td>
  </tr>
  <tr>
    <td>Last Name:</td>
    <td><input type="text" name="lname" value="<?php echo htmlspecialchars((string)$lname, ENT_QUOTES, 'UTF-8'); ?>"/></td>
  </tr>
  <tr>
    <td>First Name:</td>
    <td><input type="text" name="fname" value="<?php echo htmlspecialchars((string)$fname, ENT_QUOTES, 'UTF-8'); ?>" /></td>
  </tr>
  <tr>
    <td>MI:</td>
    <td><input type="text" name="mi" value="<?php echo htmlspecialchars((string)$mi, ENT_QUOTES, 'UTF-8'); ?>"/></td>
  </tr>
  <tr>
    <td>Address:</td>
    <td><input type="text" name="address" value="<?php echo htmlspecialchars((string)$address, ENT_QUOTES, 'UTF-8'); ?>" /></td>
  </tr>
  <tr>
    <td>Contact:</td>
    <td><input type="text" name="contact" value="<?php echo htmlspecialchars((string)$contact, ENT_QUOTES, 'UTF-8'); ?>"/></td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td><input type="submit" name="save" value="Edit" /></td>
  </tr>
</table>
</form>
