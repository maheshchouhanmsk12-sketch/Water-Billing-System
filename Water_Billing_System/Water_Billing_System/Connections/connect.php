<?php
/**
 * Legacy Dreamweaver Connection Wrapper - Upgraded for PHP 8.2 & Aiven MySQL
 */
require_once __DIR__ . '/../db.php';

$cfg = $db->getConfig();
$hostname_connect = $cfg['host'];
$database_connect = $cfg['database'];
$username_connect = $cfg['username'];
$connect = $conn;
