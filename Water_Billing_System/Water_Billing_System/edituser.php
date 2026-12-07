<?php
session_start();
require_once __DIR__ . '/db.php';

$user_id = (int) ($_REQUEST['id'] ?? 0);
$result = wbs_query($conn, "SELECT * FROM user WHERE id = '{$user_id}'");
$test = ($result && $result instanceof mysqli_result) ? mysqli_fetch_array($result) : null;
if (!$test) {
    die("Error: Data not found..");
}
$id = $test['id'];
$username = $test['username'];
$password = $test['password'];
$name = $test['name'];
?>
<p><h1>Users Update</h1></p>
  <form method="post" action="edituserecex.php">
<table width="342" border="0">
  <tr>
    <td width="107"></td>
    <td width="315"><input type="hidden" name="id" value="<?php echo (int)$id; ?>" /></td>
  </tr>
  <tr>
    <td>Username:</td>
    <td><input type="text" name="username" value="<?php echo htmlspecialchars((string)$username, ENT_QUOTES, 'UTF-8'); ?>"/></td>
  </tr>
  <tr>
    <td>Password:</td>
    <td><input type="text" name="password" value="<?php echo htmlspecialchars((string)$password, ENT_QUOTES, 'UTF-8'); ?>" /></td>
  </tr>
  <tr>
    <td>Name:</td>
    <td><input type="text" name="name" value="<?php echo htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8'); ?>"/></td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td><input type="submit" name="save" value="Edit" /></td>
  </tr>
</table>
</form>
