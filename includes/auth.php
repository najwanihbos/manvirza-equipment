<?php
/**
 * Autentikasi, Session Aman, CSRF & RBAC (Role-Based Access Control)
 */

require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_name('MVZ_SESSID');
    session_start();
}

/**
 * Mengambil atau membuat token CSRF sesi aktif
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render input hidden CSRF untuk form HTML
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validasi token CSRF pada setiap request POST
 */
function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Wajib validasi CSRF atau hentikan request dengan 403
 */
function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        die('Permintaan ditolak: Token keamanan (CSRF) tidak valid atau sesi telah kedaluwarsa. Silakan muat ulang halaman.');
    }
}

/**
 * Mengambil data user yang sedang login (termasuk role dan daftar permission)
 */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cached = null;
    static $cachedId = null;

    $uid = (int) $_SESSION['user_id'];
    if ($cached !== null && $cachedId === $uid) {
        return $cached;
    }

    $stmt = db()->prepare(
        'SELECT u.*, r.role_slug, r.role_name, r.is_internal
         FROM users u
         JOIN roles r ON r.id = u.role_id
         WHERE u.id = ? AND u.status = "aktif"
         LIMIT 1'
    );
    $stmt->execute([$uid]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    $permStmt = db()->prepare(
        'SELECT p.permission_name
         FROM role_permissions rp
         JOIN permissions p ON p.id = rp.permission_id
         WHERE rp.role_id = ?'
    );
    $permStmt->execute([(int) $user['role_id']]);
    $user['permissions'] = $permStmt->fetchAll(PDO::FETCH_COLUMN);

    $cached = $user;
    $cachedId = $uid;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_internal_user(): bool
{
    $u = current_user();
    return $u !== null && (int) $u['is_internal'] === 1;
}

function has_permission(string $permission): bool
{
    $u = current_user();
    if (!$u) {
        return false;
    }
    if ($u['role_slug'] === 'administrator') {
        return true;
    }
    return in_array($permission, $u['permissions'] ?? [], true);
}

/**
 * Login user berdasarkan ID setelah verifikasi password sukses
 */
function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

/**
 * Logout bersih
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Middleware: Wajib login, jika belum arahkan ke /login.php
 */
function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $redirect = $_SERVER['REQUEST_URI'] ?? app_url();
        header('Location: ' . app_url('login.php?redirect=' . urlencode($redirect)));
        exit;
    }
    return $u;
}

/**
 * Middleware: Wajib punya permission tertentu; tolak akses dengan HTTP 403 (Edge Case #4)
 */
function require_permission(string $permission): array
{
    $u = require_login();
    if (!has_permission($permission)) {
        http_response_code(403);
        $pageTitle = 'Akses Ditolak (403)';
        require __DIR__ . '/header.php';
        echo '<main class="mx-auto max-w-2xl px-page-margin py-16 text-center flex flex-col items-center gap-4">';
        echo '<div class="h-14 w-14 rounded-full bg-light-error-container text-light-on-error-container flex items-center justify-center">' . icon('shield', 'w-7 h-7') . '</div>';
        echo '<h1 class="font-headline text-headline-md text-brand-slate">Akses Ditolak (403)</h1>';
        echo '<p class="text-body-md text-light-on-surface-variant">Akun Anda (<strong>' . e($u['role_name']) . '</strong>) tidak memiliki izin untuk mengakses halaman atau tindakan ini.</p>';
        echo '<div class="flex gap-3 mt-2">';
        if (is_internal_user()) {
            echo '<a href="' . e(app_url('admin/index.php')) . '" class="btn btn-secondary">Kembali ke Konsol Admin</a>';
        } else {
            echo '<a href="' . e(app_url('account/index.php')) . '" class="btn btn-secondary">Ke Dashboard Saya</a>';
        }
        echo '<a href="' . e(app_url()) . '" class="btn btn-outline">Ke Beranda</a>';
        echo '</div></main>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $u;
}

/**
 * Flash message helper
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

