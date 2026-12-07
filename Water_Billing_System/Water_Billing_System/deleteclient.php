<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['id'])) {
    wbs_redirect('index.php');
}

wbs_query($conn, "TRUNCATE TABLE owners");
wbs_redirect('clients.php');
