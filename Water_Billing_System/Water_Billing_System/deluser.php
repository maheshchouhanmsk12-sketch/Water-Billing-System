<?php
session_start();
require_once __DIR__ . '/db.php';

$id = (int) ($_REQUEST['id'] ?? 0);
$result = wbs_query($conn, "SELECT * FROM user WHERE id = '{$id}'");
$test = ($result && $result instanceof mysqli_result) ? mysqli_fetch_array($result) : null;
if (!$test) {
    die("Error: Data not found..");
}
$id = $test['id'];
?>
<form action="deluserexec.php" method="post">
<p>Are you sure you want to delete this record!</p>
<input type="hidden" name="id" value="<?php echo (int)$id; ?>" />
<input type="submit" name="ok" value="Delete">
</form>
