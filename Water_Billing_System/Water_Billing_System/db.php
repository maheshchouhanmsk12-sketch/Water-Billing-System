<?php
/**
 * Water Billing System - Database Connection (PHP 8.x & Aiven Cloud MySQL Ready)
 *
 * Supports environment variables:
 *   DB_SERVER, DB_PORT, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_SSL, DB_SSL_CA, BASE_URL
 */

mysqli_report(MYSQLI_REPORT_OFF);

if (!class_exists('DBConnection')) {
    class DBConnection
    {
        private $host;
        private $port;
        private $username;
        private $password;
        private $database;
        private $ssl;
        private $sslCa;
        private $baseUrl;
        private $conn = null;
        private $lastError = '';
        private $lastErrno = 0;

        public function __construct()
        {
            $this->host = $this->env('DB_SERVER', $this->env('DB_HOST', 'localhost'));
            $this->port = (int) $this->env('DB_PORT', '3306');
            if ($this->port <= 0) {
                $this->port = 3306;
            }
            $this->username = $this->env('DB_USERNAME', $this->env('DB_USER', 'root'));
            $this->password = $this->env('DB_PASSWORD', $this->env('DB_PASS', ''));
            $this->database = $this->env('DB_NAME', 'water_billing_db');

            $sslEnv = strtolower((string) $this->env('DB_SSL', ''));
            if ($sslEnv === 'true' || $sslEnv === '1' || $sslEnv === 'yes' || $sslEnv === 'required') {
                $this->ssl = true;
            } elseif ($sslEnv === 'false' || $sslEnv === '0' || $sslEnv === 'no') {
                $this->ssl = false;
            } else {
                // Auto-enable SSL for remote cloud hosts (e.g., Aiven MySQL)
                $this->ssl = !in_array($this->host, ['localhost', '127.0.0.1', '::1', ''], true);
            }

            $this->sslCa = $this->env('DB_SSL_CA', '');
            $this->baseUrl = $this->resolveBaseUrl();
        }

        private function env(string $key, string $default = ''): string
        {
            $val = getenv($key);
            if ($val !== false && $val !== '') {
                return (string) $val;
            }
            if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
                return (string) $_ENV[$key];
            }
            if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
                return (string) $_SERVER[$key];
            }
            if (defined($key)) {
                $c = constant($key);
                if ($c !== null && $c !== '') {
                    return (string) $c;
                }
            }
            return $default;
        }

        private function resolveBaseUrl(): string
        {
            $configured = $this->env('BASE_URL', '');
            if ($configured !== '') {
                return rtrim($configured, '/');
            }
            if (PHP_SAPI === 'cli' || empty($_SERVER['HTTP_HOST'])) {
                return '';
            }
            $proto = 'http';
            if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
                $proto = strtolower(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]);
            } elseif (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
                $proto = 'https';
            }
            $host = (string) $_SERVER['HTTP_HOST'];
            // Strip internal Render/Apache proxy port (:10000) if leaked
            $host = preg_replace('/:(10000)$/', '', $host);
            return trim($proto) . '://' . $host;
        }

        public function connect(bool $selectDatabase = true): ?mysqli
        {
            $this->lastError = '';
            $this->lastErrno = 0;

            if ($selectDatabase && strtolower($this->database) === 'defaultdb' && $this->env('ALLOW_DEFAULTDB', '') !== 'true') {
                $this->lastError = 'Safety Block: "defaultdb" is blocked to prevent mixing data with other websites. Set DB_NAME=water_billing_db and run db_setup.php.';
                $this->conn = null;
                return null;
            }

            $mysqli = mysqli_init();
            if (!$mysqli) {
                $this->lastError = 'mysqli_init() failed.';
                return null;
            }

            mysqli_options($mysqli, MYSQLI_OPT_CONNECT_TIMEOUT, 10);

            $flags = 0;
            if ($this->ssl) {
                $caPath = ($this->sslCa !== '' && file_exists($this->sslCa)) ? $this->sslCa : null;
                if ($caPath === null && defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
                    mysqli_options($mysqli, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
                }
                mysqli_ssl_set($mysqli, null, null, $caPath, null, null);
                $flags = MYSQLI_CLIENT_SSL;
                if ($caPath === null && defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
                    $flags |= MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
                }
            }

            $dbToSelect = $selectDatabase ? $this->database : '';
            $ok = @mysqli_real_connect(
                $mysqli,
                $this->host,
                $this->username,
                $this->password,
                $dbToSelect,
                $this->port,
                null,
                $flags
            );

            if (!$ok) {
                $this->lastErrno = mysqli_connect_errno();
                $this->lastError = mysqli_connect_error() ?: 'Could not connect to MySQL server.';
                $this->conn = null;
                return null;
            }

            mysqli_set_charset($mysqli, 'utf8mb4');
            $this->conn = $mysqli;
            return $this->conn;
        }

        public function getConnection(): ?mysqli
        {
            return $this->conn;
        }

        public function getLastError(): string
        {
            return $this->lastError;
        }

        public function getLastErrno(): int
        {
            return $this->lastErrno;
        }

        public function getConfig(): array
        {
            return [
                'host' => $this->host,
                'port' => $this->port,
                'username' => $this->username,
                'database' => $this->database,
                'ssl' => $this->ssl,
                'base_url' => $this->baseUrl,
            ];
        }

        public function getBaseUrl(): string
        {
            return $this->baseUrl;
        }

        public function getResolvedPassword(): string
        {
            return (string) $this->password;
        }
    }
}

if (!function_exists('wbs_query')) {
    function wbs_query($conn, string $sql)
    {
        if (!($conn instanceof mysqli)) {
            return false;
        }
        return @mysqli_query($conn, $sql);
    }
}

if (!function_exists('wbs_num_rows')) {
    function wbs_num_rows($qry): int
    {
        if ($qry && $qry instanceof mysqli_result) {
            return mysqli_num_rows($qry);
        }
        return 0;
    }
}

if (!function_exists('wbs_table_exists')) {
    function wbs_table_exists($conn, string $table): bool
    {
        if (!($conn instanceof mysqli)) {
            return false;
        }
        $safe = mysqli_real_escape_string($conn, $table);
        $qry = @mysqli_query($conn, "SHOW TABLES LIKE '{$safe}'");
        if ($qry && $qry instanceof mysqli_result) {
            return mysqli_num_rows($qry) > 0;
        }
        return false;
    }
}

if (!function_exists('wbs_redirect')) {
    function wbs_redirect(string $target): void
    {
        if (!headers_sent()) {
            header('Location: ' . $target);
            exit;
        }
        $escaped = htmlspecialchars($target, ENT_QUOTES, 'UTF-8');
        echo '<script>window.location.href="' . $escaped . '";</script>';
        exit;
    }
}

$db = new DBConnection();
$conn = $db->connect(true);
