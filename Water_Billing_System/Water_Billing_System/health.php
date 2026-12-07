<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

$cfg = $db->getConfig();
$connected = ($conn instanceof mysqli);
$tables = [];
$adminExists = false;

if ($connected) {
    $res = wbs_query($conn, "SHOW TABLES");
    if ($res && $res instanceof mysqli_result) {
        while ($row = mysqli_fetch_row($res)) {
            $tables[] = $row[0];
        }
    }
    if (in_array('user', $tables, true)) {
        $u = wbs_query($conn, "SELECT id, username FROM user WHERE username = 'admin' LIMIT 1");
        if ($u && $u instanceof mysqli_result && mysqli_num_rows($u) > 0) {
            $adminExists = true;
        }
    }
}

$status = ($connected && count($tables) >= 5) ? 'ok' : ($connected ? 'db_empty' : 'db_error');
http_response_code($connected ? 200 : 503);

echo json_encode([
    'status' => $status,
    'php_version' => PHP_VERSION,
    'db_connected' => $connected,
    'db_host' => $cfg['host'],
    'db_port' => $cfg['port'],
    'db_name' => $cfg['database'],
    'ssl_enabled' => $cfg['ssl'],
    'tables_count' => count($tables),
    'tables' => $tables,
    'admin_user_ready' => $adminExists,
    'error' => $connected ? null : $db->getLastError(),
], JSON_PRETTY_PRINT);
