<?php
/**
 * 1-Click Aiven Cloud MySQL Database Importer & Health Check Tool
 */
require_once __DIR__ . '/db.php';

$cfg = $db->getConfig();

$host = $_POST['db_server'] ?? $cfg['host'];
$port = (int) ($_POST['db_port'] ?? $cfg['port']);
if ($port <= 0) {
    $port = 3306;
}
$username = $_POST['db_username'] ?? $cfg['username'];
$password = (isset($_POST['db_password']) && $_POST['db_password'] !== '')
    ? (string) $_POST['db_password']
    : (getenv('DB_PASSWORD') ?: '');
$database = trim((string) ($_POST['db_name'] ?? $cfg['database']));
if ($database === '') {
    $database = 'water_billing_db';
}
$useSsl = isset($_POST['db_server'])
    ? isset($_POST['db_ssl'])
    : $cfg['ssl'];

$sqlFile = __DIR__ . '/sourcecodester_wbsdb.sql';
$action = $_POST['action'] ?? '';
$resetTables = isset($_POST['reset_tables']);

/**
 * Open a MySQLi connection (optionally without selecting a database yet).
 */
function setup_connect(string $host, int $port, string $user, string $pass, string $dbName, bool $ssl, ?string &$errOut): ?mysqli
{
    $errOut = null;
    mysqli_report(MYSQLI_REPORT_OFF);
    $m = mysqli_init();
    if (!$m) {
        $errOut = 'mysqli_init() failed.';
        return null;
    }
    mysqli_options($m, MYSQLI_OPT_CONNECT_TIMEOUT, 10);

    $flags = 0;
    if ($ssl) {
        if (defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
            mysqli_options($m, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
        }
        mysqli_ssl_set($m, null, null, null, null, null);
        $flags = MYSQLI_CLIENT_SSL;
        if (defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
            $flags |= MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
        }
    }

    $ok = @mysqli_real_connect($m, $host, $user, $pass, $dbName, $port, null, $flags);
    if (!$ok) {
        $errOut = mysqli_connect_error() ?: 'Connection failed.';
        return null;
    }
    mysqli_set_charset($m, 'utf8mb4');
    return $m;
}

/**
 * Split SQL dump into individual statements cleanly.
 */
function parse_sql_statements(string $sql): array
{
    // Normalize line endings
    $sql = str_replace(["\r\n", "\r"], "\n", $sql);

    // Make Aiven MySQL 8 compatible: InnoDB instead of MyISAM, inline PRIMARY KEYs
    $sql = str_ireplace('ENGINE=MyISAM', 'ENGINE=InnoDB', $sql);
    $sql = preg_replace('/CREATE\s+TABLE\s+`(\w+)`\s*\(/i', 'CREATE TABLE IF NOT EXISTS `$1` (', $sql);

    // Add inline PRIMARY KEY (`id`) inside CREATE TABLE for Aiven sql_require_primary_key=ON
    $sql = preg_replace_callback(
        '/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`(\w+)`\s*\((.*?)\)\s*ENGINE=/is',
        function ($matches) {
            $table = $matches[1];
            $body = $matches[2];
            if (stripos($body, 'PRIMARY KEY') === false && preg_match('/`id`\s+int\([^)]+\)\s+NOT\s+NULL/i', $body)) {
                $body = preg_replace(
                    '/(`id`\s+int\([^)]+\)\s+NOT\s+NULL)/i',
                    '$1 AUTO_INCREMENT PRIMARY KEY',
                    $body,
                    1
                );
            }
            return "CREATE TABLE IF NOT EXISTS `{$table}` ({$body}) ENGINE=";
        },
        $sql
    );

    // Remove redundant ALTER TABLE ADD PRIMARY KEY / MODIFY AUTO_INCREMENT if already inlined
    $sql = preg_replace('/ALTER\s+TABLE\s+`\w+`\s+ADD\s+PRIMARY\s+KEY\s*\(`id`\)\s*;/i', '', $sql);
    $sql = preg_replace('/ALTER\s+TABLE\s+`\w+`\s+MODIFY\s+`id`[^;]+AUTO_INCREMENT[^;]*;/is', '', $sql);

    // Strip single-line -- comments and /* */ comments (except conditional /*! ... */)
    $lines = explode("\n", $sql);
    $clean = [];
    foreach ($lines as $line) {
        $trimmed = ltrim($line);
        if (strpos($trimmed, '--') === 0 || $trimmed === '') {
            continue;
        }
        $clean[] = $line;
    }
    $sql = implode("\n", $clean);
    $sql = preg_replace('/\/\*(?!\!).*?\*\//s', '', $sql);

    $statements = [];
    $buffer = '';
    $inSingle = false;
    $inDouble = false;
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $prev = $i > 0 ? $sql[$i - 1] : '';

        if ($ch === "'" && !$inDouble && $prev !== '\\') {
            $inSingle = !$inSingle;
        } elseif ($ch === '"' && !$inSingle && $prev !== '\\') {
            $inDouble = !$inDouble;
        }

        if ($ch === ';' && !$inSingle && !$inDouble) {
            $stmt = trim($buffer);
            if ($stmt !== '' && !preg_match('/^(SET\s+AUTOCOMMIT|START\s+TRANSACTION|COMMIT|\/\*!40101)/i', $stmt)) {
                $statements[] = $stmt;
            }
            $buffer = '';
        } else {
            $buffer .= $ch;
        }
    }

    $tail = trim($buffer);
    if ($tail !== '' && !preg_match('/^(SET\s+AUTOCOMMIT|START\s+TRANSACTION|COMMIT|\/\*!40101)/i', $tail)) {
        $statements[] = $tail;
    }

    return $statements;
}

$messages = [];
$errors = [];
$health = [
    'connected' => false,
    'ssl_cipher' => 'N/A',
    'server_info' => 'N/A',
    'db_exists' => false,
    'tables' => [],
    'admin_verified' => false,
];

$serverConnErr = null;
$serverConn = setup_connect($host, $port, $username, $password, '', $useSsl, $serverConnErr);

if ($serverConn) {
    $health['connected'] = true;
    $health['server_info'] = mysqli_get_server_info($serverConn);

    $sslRes = @mysqli_query($serverConn, "SHOW STATUS LIKE 'Ssl_cipher'");
    if ($sslRes && $sslRes instanceof mysqli_result) {
        $sslRow = mysqli_fetch_assoc($sslRes);
        $health['ssl_cipher'] = ($sslRow['Value'] ?? '') !== '' ? $sslRow['Value'] : 'Not active';
    }

    if ($action === 'import') {
        $safeDb = str_replace('`', '', $database);
        if (strtolower($safeDb) === 'defaultdb') {
            $errors[] = 'Blocked: "defaultdb" par import allowed nahi hai (taaki purani websites ka data mix na ho). Please DB_NAME me "water_billing_db" rakhein.';
        } else {
        if (!@mysqli_query($serverConn, "CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
            $errors[] = 'Could not create database `' . $safeDb . '`: ' . mysqli_error($serverConn);
        } else {
            $messages[] = 'Database `' . $safeDb . '` ready (isolated from other apps).';
        }

        if (!@mysqli_select_db($serverConn, $safeDb)) {
            $errors[] = 'Could not select database `' . $safeDb . '`: ' . mysqli_error($serverConn);
        } elseif (!file_exists($sqlFile)) {
            $errors[] = 'SQL file not found: ' . $sqlFile;
        } else {
            @mysqli_query($serverConn, 'SET FOREIGN_KEY_CHECKS=0');
            @mysqli_query($serverConn, "SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO'");

            if ($resetTables) {
                foreach (['bill', 'owners', 'tempo_bill', 'user', 'user_levels'] as $tbl) {
                    @mysqli_query($serverConn, "DROP TABLE IF EXISTS `{$tbl}`");
                }
                $messages[] = 'Existing Water Billing tables dropped for clean re-import.';
            }

            $rawSql = file_get_contents($sqlFile);
            $statements = parse_sql_statements($rawSql);
            $executed = 0;
            $skippedDupes = 0;

            foreach ($statements as $stmt) {
                $ok = @mysqli_query($serverConn, $stmt);
                if ($ok) {
                    $executed++;
                } else {
                    $errno = mysqli_errno($serverConn);
                    // 1062 = Duplicate entry on re-import, 1050 = Table already exists
                    if ($errno === 1062 || $errno === 1050) {
                        $skippedDupes++;
                    } else {
                        $errors[] = "SQL Error ({$errno}): " . mysqli_error($serverConn);
                    }
                }
            }

            @mysqli_query($serverConn, 'SET FOREIGN_KEY_CHECKS=1');
            $messages[] = "Import complete: {$executed} SQL statements executed" . ($skippedDupes > 0 ? " ({$skippedDupes} existing rows skipped)" : '') . ".";
        }
        }
    }

    // Check target database and tables
    $safeDb = str_replace('`', '', $database);
    $dbCheck = @mysqli_query($serverConn, "SHOW DATABASES LIKE '" . mysqli_real_escape_string($serverConn, $safeDb) . "'");
    if ($dbCheck && $dbCheck instanceof mysqli_result && mysqli_num_rows($dbCheck) > 0) {
        $health['db_exists'] = true;
        if (@mysqli_select_db($serverConn, $safeDb)) {
            $tRes = @mysqli_query($serverConn, "SHOW TABLES");
            if ($tRes && $tRes instanceof mysqli_result) {
                while ($tRow = mysqli_fetch_row($tRes)) {
                    $tName = $tRow[0];
                    $cntRes = @mysqli_query($serverConn, "SELECT COUNT(*) AS c FROM `{$tName}`");
                    $cnt = ($cntRes && $cntRes instanceof mysqli_result) ? (int) (mysqli_fetch_assoc($cntRes)['c'] ?? 0) : 0;
                    $health['tables'][$tName] = $cnt;
                }
            }
            if (isset($health['tables']['user'])) {
                $uRes = @mysqli_query($serverConn, "SELECT id, username, name FROM `user` WHERE username = 'admin' LIMIT 1");
                if ($uRes && $uRes instanceof mysqli_result && mysqli_num_rows($uRes) > 0) {
                    $health['admin_verified'] = true;
                }
            }
        }
    }
} else {
    $errors[] = 'Connection failed: ' . ($serverConnErr ?? 'Unknown error');
}

$expectedTables = ['bill', 'owners', 'tempo_bill', 'user', 'user_levels'];
$allTablesReady = count(array_intersect($expectedTables, array_keys($health['tables']))) === count($expectedTables);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Water Billing System - Aiven DB Setup</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7fb; padding: 30px 15px; font-family: Arial, sans-serif; }
        .setup-card { max-width: 820px; margin: 0 auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 18px rgba(0,0,0,0.08); padding: 25px; }
        .badge-ok { background-color: #28a745; }
        .badge-warn { background-color: #f0ad4e; }
        .badge-err { background-color: #d9534f; }
    </style>
</head>
<body>
<div class="setup-card">
    <h2 style="margin-top:0;">Water Billing System &mdash; 1-Click Aiven MySQL Importer</h2>
    <p class="text-muted">Aiven SSL Health Check, Isolated Database Creator &amp; Schema Importer (PHP <?php echo PHP_VERSION; ?>)</p>
    <hr>

    <?php if (strtolower($database) === 'defaultdb'): ?>
    <div class="alert alert-warning">
        <strong>Warning:</strong> Aap abhi <code>defaultdb</code> use kar rahe hain. Doosri websites ka data mix hone se bachane ke liye <code>water_billing_db</code> use karein!
    </div>
    <?php endif; ?>

    <?php foreach ($messages as $m): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($m, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endforeach; ?>

    <?php foreach ($errors as $e): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($e, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endforeach; ?>

    <div class="panel panel-info">
        <div class="panel-heading"><strong>1. Aiven MySQL Connection &amp; Health Check</strong></div>
        <div class="panel-body">
            <table class="table table-bordered table-condensed" style="margin-bottom:0;">
                <tr>
                    <th style="width:220px;">Connection Status</th>
                    <td>
                        <?php if ($health['connected']): ?>
                            <span class="label badge-ok">Connected</span> (MySQL <?php echo htmlspecialchars($health['server_info'], ENT_QUOTES, 'UTF-8'); ?>)
                        <?php else: ?>
                            <span class="label badge-err">Disconnected</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th>Host / Port</th>
                    <td><code><?php echo htmlspecialchars($host . ':' . $port, ENT_QUOTES, 'UTF-8'); ?></code></td>
                </tr>
                <tr>
                    <th>SSL / TLS Encryption</th>
                    <td>
                        <?php if ($useSsl): ?>
                            <span class="label badge-ok">SSL Enabled</span> &mdash; Cipher: <code><?php echo htmlspecialchars($health['ssl_cipher'], ENT_QUOTES, 'UTF-8'); ?></code>
                        <?php else: ?>
                            <span class="label badge-warn">SSL Disabled</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th>Target Database</th>
                    <td>
                        <code><?php echo htmlspecialchars($database, ENT_QUOTES, 'UTF-8'); ?></code>
                        <?php if ($health['db_exists']): ?>
                            <span class="label badge-ok">Exists</span>
                        <?php else: ?>
                            <span class="label badge-warn">Will be created on Import</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th>Admin User Check</th>
                    <td>
                        <?php if ($health['admin_verified']): ?>
                            <span class="label badge-ok">Verified</span> (<code>admin</code> / <code>admin</code>)
                        <?php else: ?>
                            <span class="label badge-warn">Not imported yet</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <?php if (!empty($health['tables'])): ?>
    <div class="panel panel-default">
        <div class="panel-heading"><strong>2. Tables in <code><?php echo htmlspecialchars($database, ENT_QUOTES, 'UTF-8'); ?></code></strong></div>
        <div class="panel-body">
            <table class="table table-striped table-condensed" style="margin-bottom:0;">
                <thead><tr><th>Table Name</th><th>Rows</th></tr></thead>
                <tbody>
                <?php foreach ($health['tables'] as $tName => $cnt): ?>
                    <tr><td><code><?php echo htmlspecialchars($tName, ENT_QUOTES, 'UTF-8'); ?></code></td><td><?php echo (int)$cnt; ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <form method="post" class="panel panel-primary">
        <div class="panel-heading"><strong>3. Database Configuration &amp; 1-Click Import</strong></div>
        <div class="panel-body">
            <div class="row">
                <div class="col-sm-6 form-group">
                    <label>DB_SERVER (Host)</label>
                    <input type="text" name="db_server" class="form-control" value="<?php echo htmlspecialchars($host, ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                <div class="col-sm-3 form-group">
                    <label>DB_PORT</label>
                    <input type="number" name="db_port" class="form-control" value="<?php echo (int)$port; ?>" required>
                </div>
                <div class="col-sm-3 form-group">
                    <label>DB_NAME (Isolated)</label>
                    <input type="text" name="db_name" class="form-control" value="<?php echo htmlspecialchars($database, ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
            </div>
            <div class="row">
                <div class="col-sm-5 form-group">
                    <label>DB_USERNAME</label>
                    <input type="text" name="db_username" class="form-control" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                <div class="col-sm-5 form-group">
                    <label>DB_PASSWORD (leave blank to use env var)</label>
                    <input type="password" name="db_password" class="form-control" placeholder="Using Render Env DB_PASSWORD if set">
                </div>
                <div class="col-sm-2 form-group">
                    <label>SSL</label>
                    <div class="checkbox">
                        <label><input type="checkbox" name="db_ssl" value="1" <?php echo $useSsl ? 'checked' : ''; ?>> Enable</label>
                    </div>
                </div>
            </div>
            <div class="checkbox">
                <label>
                    <input type="checkbox" name="reset_tables" value="1">
                    Reset &amp; Re-import (Drop existing Water Billing tables first for a fresh clean setup)
                </label>
            </div>
            <hr>
            <button type="submit" name="action" value="check" class="btn btn-default">Test Connection</button>
            <button type="submit" name="action" value="import" class="btn btn-primary">1-Click Create DB &amp; Import SQL</button>
            <?php if ($allTablesReady && $health['admin_verified']): ?>
                <a href="index.php" class="btn btn-success pull-right">Go to Login Page &rarr;</a>
            <?php else: ?>
                <a href="index.php" class="btn btn-link pull-right">Back to Login</a>
            <?php endif; ?>
        </div>
    </form>
</div>
</body>
</html>
