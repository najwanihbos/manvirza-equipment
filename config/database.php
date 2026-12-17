<?php
/**
 * Koneksi Database PDO MySQL/MariaDB
 * Menggunakan prepared statements native dan mode error exception.
 */

require_once __DIR__ . '/app.php';

/**
 * Mengembalikan instance PDO jika koneksi berhasil, atau null jika gagal (tanpa menghentikan skrip).
 */
function try_db(): ?PDO
{
    static $pdo = null;
    static $attempted = false;

    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if ($attempted) {
        return null;
    }
    $attempted = true;

    $envFile = __DIR__ . '/.env.php';
    $localEnv = file_exists($envFile) ? require $envFile : [];

    $host = app_env('DB_HOST', 'localhost', $localEnv);
    $port = app_env('DB_PORT', '3306', $localEnv);
    $name = app_env('DB_NAME', 'manvirza_equipment', $localEnv);
    $user = app_env('DB_USER', 'root', $localEnv);
    $pass = app_env('DB_PASS', '', $localEnv);
    $charset = app_env('DB_CHARSET', 'utf8mb4', $localEnv);
    $sslMode = strtolower((string) app_env('DB_SSL', 'false', $localEnv));
    $sslCa = trim((string) app_env('DB_SSL_CA', '', $localEnv));

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $name, $charset);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 5,
    ];

    if ($sslCa !== '') {
        if (str_contains($sslCa, 'BEGIN CERTIFICATE')) {
            $tmpCa = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'manvirza_db_ca.pem';
            if (!file_exists($tmpCa) || file_get_contents($tmpCa) !== $sslCa) {
                file_put_contents($tmpCa, $sslCa);
            }
            $options[PDO::MYSQL_ATTR_SSL_CA] = $tmpCa;
        } elseif (file_exists($sslCa)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        }
    } elseif (in_array($sslMode, ['1', 'true', 'yes', 'required'], true)) {
        $systemCa = '/etc/ssl/certs/ca-certificates.crt';
        if (file_exists($systemCa)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $systemCa;
        } else {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
    }

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        $pdo = null;
    }

    return $pdo;
}

function db(): PDO
{
    $pdo = try_db();
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    http_response_code(503);
    die('Maaf, layanan database sedang tidak dapat diakses. Silakan periksa konfigurasi koneksi database Anda.');
}

