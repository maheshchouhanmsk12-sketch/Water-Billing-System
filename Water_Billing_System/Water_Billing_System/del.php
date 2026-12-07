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
?>
<form action="delecex.php" method="post">
<h4>Are you sure you want to delete <br /></h4><h5><?php echo htmlspecialchars((string)$lname, ENT_QUOTES, 'UTF-8'); ?></h5>
<input type="hidden" name="id" value="<?php echo (int)$id; ?>" />
<input type="submit" name="ok" value="Delete">
</form>
