<?php
/**
 * Konfigurasi Utama Aplikasi MANVIRZA Equipment
 */

$envFile = __DIR__ . '/.env.php';
$env = file_exists($envFile) ? require $envFile : [];

if (!function_exists('app_env')) {
    /**
     * Mengambil nilai konfigurasi dari Environment Variable sistem/cloud terlebih dahulu,
     * lalu fallback ke config/.env.php untuk pengembangan lokal XAMPP.
     */
    function app_env(string $key, ?string $default = null, array $localEnv = []): ?string
    {
        $val = getenv($key);
        if ($val !== false) {
            return (string) $val;
        }
        if (array_key_exists($key, $_ENV)) {
            return (string) $_ENV[$key];
        }
        if (array_key_exists($key, $_SERVER)) {
            return (string) $_SERVER[$key];
        }
        if (array_key_exists($key, $localEnv)) {
            return (string) $localEnv[$key];
        }
        return $default;
    }
}

$appEnvName = app_env('APP_ENV', 'local', $env) ?: 'local';
$isVercel = app_env('VERCEL', null, $env) !== null;
$defaultBaseUrl = ($isVercel || $appEnvName === 'production') ? '' : '/manvirzaequipmentproject';
$rawBaseUrl = app_env('BASE_URL', $defaultBaseUrl, $env);

define('APP_NAME', app_env('APP_NAME', 'MANVIRZA Equipment', $env) ?: 'MANVIRZA Equipment');
define('APP_ENV', $appEnvName);
define('BASE_URL', rtrim((string) $rawBaseUrl, '/'));
define('ROOT_PATH', dirname(__DIR__));

// Batas upload sesuai Edge Case #20 & Design Brief (maks 2MB)
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);
define('UPLOAD_PROOFS_DIR', ROOT_PATH . '/assets/uploads/proofs');
define('UPLOAD_EQUIPMENT_DIR', ROOT_PATH . '/assets/uploads/equipment');
define('UPLOAD_HANDOVER_DIR', ROOT_PATH . '/assets/uploads/handover');
define('UPLOAD_KB_DIR', ROOT_PATH . '/assets/uploads/kb');

// Aturan bisnis Pricelist MFE October 2026
define('GUARD_FEE_PER_DAY', 300000);
define('DP_PERCENT', 50);
define('LATE_PAYMENT_DAILY_PERCENT', 2);

// Timezone resmi operasional WIB
date_default_timezone_set('Asia/Jakarta');

/**
 * Helper membuat URL absolut lokal terhadap BASE_URL
 */
function app_url(string $path = ''): string
{
    if (preg_match('#^(https?://|data:)#i', $path)) {
        return $path;
    }
    $path = ltrim($path, '/');
    return $path === '' ? BASE_URL . '/' : BASE_URL . '/' . $path;
}

