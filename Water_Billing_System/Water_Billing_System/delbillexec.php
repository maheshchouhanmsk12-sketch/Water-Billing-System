<?php
require_once __DIR__ . '/db.php';

$id = (int) ($_POST['id'] ?? 0);
wbs_query($conn, "DELETE FROM bill WHERE id = '{$id}'");
wbs_redirect('bill.php');
