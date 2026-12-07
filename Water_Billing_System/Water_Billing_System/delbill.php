<?php
session_start();
require_once __DIR__ . '/db.php';

$id = (int) ($_REQUEST['id'] ?? 0);
$result = wbs_query($conn, "SELECT * FROM bill WHERE id = '{$id}'");
$test = ($result && $result instanceof mysqli_result) ? mysqli_fetch_array($result) : null;
if (!$test) {
    $result = wbs_query($conn, "SELECT * FROM owners WHERE id = '{$id}'");
    $test = ($result && $result instanceof mysqli_result) ? mysqli_fetch_array($result) : null;
}
if (!$test) {
    die("Error: Data not found..");
}
$recordId = $id;
$label = $test['lname'] ?? ('Bill #' . $id);
?>
<form action="delbillexec.php" method="post">
<h1>Are you sure you want to delete this record <?php echo htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8'); ?></h1>
<input type="hidden" name="id" value="<?php echo (int)$recordId; ?>" />
<input type="submit" name="ok" value="Delete">
</form>
