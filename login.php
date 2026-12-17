<?php
/**
 * Login & Registrasi Pelanggan — MANVIRZA Equipment
 * Slicing presisi mengacu pada login_register_desktop & login_register_mobile (Stitch).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helper.php';

if (is_logged_in()) {
    header('Location: ' . (is_internal_user() ? app_url('admin/index.php') : app_url('account/index.php')));
    exit;
}

$mode = ($_GET['mode'] ?? ($_POST['mode'] ?? 'login')) === 'register' ? 'register' : 'login';
$redirect = trim((string) ($_GET['redirect'] ?? ($_POST['redirect'] ?? '')));
$errors = [];
$old = ['email' => '', 'name' => '', 'phone' => '', 'institution' => '', 'role_id' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if ($mode === 'login') {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $old['email'] = $email;

        if ($email === '' || $password === '') {
            $errors[] = 'Email dan password wajib diisi.';
        } else {
            $stmt = db()->prepare(
                'SELECT u.*, r.is_internal FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ? LIMIT 1'
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password'])) {
                $errors[] = 'Email atau password tidak sesuai.';
            } elseif ($user['status'] !== 'aktif') {
                $errors[] = 'Akun Anda sedang dinonaktifkan. Hubungi Administrator Manvirza.';
            } else {
                login_user((int) $user['id']);
                set_flash('success', 'Selamat datang kembali, ' . $user['name'] . '.');
                if ($redirect !== '' && str_starts_with($redirect, '/')) {
                    header('Location: ' . $redirect);
                } elseif ((int) $user['is_internal'] === 1) {
                    header('Location: ' . app_url('admin/index.php'));
                } else {
                    header('Location: ' . app_url('account/index.php'));
                }
                exit;
            }
        }
    } else {
        // Registrasi pelanggan (role 1: Mahasiswa, 2: Kru Produksi, 3: Production House)
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $institution = trim((string) ($_POST['institution'] ?? ''));
        $roleId = (int) ($_POST['role_id'] ?? 1);
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        $old = compact('name', 'email', 'phone', 'institution', 'roleId');
        $old['role_id'] = $roleId;

        if (!in_array($roleId, [1, 2, 3], true)) {
            $roleId = 1;
        }
        if ($name === '' || mb_strlen($name) < 3) {
            $errors[] = 'Nama lengkap minimal 3 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format alamat email tidak valid.';
        }
        if ($phone === '' || mb_strlen($phone) < 9) {
            $errors[] = 'Nomor WhatsApp aktif wajib diisi dengan benar.';
        }
        if (mb_strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        if (empty($errors)) {
            $chk = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $chk->execute([$email]);
            if ($chk->fetch()) {
                $errors[] = 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ins = db()->prepare(
                    'INSERT INTO users (name, email, password, phone, institution, role_id, status) VALUES (?, ?, ?, ?, ?, ?, "aktif")'
                );
                $ins->execute([$name, $email, $hash, $phone, $institution, $roleId]);
                $newId = (int) db()->lastInsertId();
                login_user($newId);
                set_flash('success', 'Registrasi berhasil! Selamat datang, ' . $name . '.');
                header('Location: ' . ($redirect !== '' && str_starts_with($redirect, '/') ? $redirect : app_url('account/index.php')));
                exit;
            }
        }
    }
}

$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $mode === 'register' ? 'Daftar Akun' : 'Masuk' ?> — MANVIRZA Equipment</title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css?v=2')) ?>">
</head>
<body class="flex items-center justify-center p-6" style="min-height:100vh">
  <?php require __DIR__ . '/includes/loading_screen.php'; ?>
  <main class="card p-8 flex flex-col gap-5" style="width:100%;max-width:460px;box-shadow:var(--shadow-md)">
    <div class="flex flex-col items-center text-center gap-3">
      <a href="<?= e(app_url()) ?>">
        <img src="<?= e(app_url('assets/img/logo-blue.png')) ?>" alt="Manvirza Media Sinema" style="height:40px;width:auto;object-fit:contain">
      </a>
      <div>
        <h1 class="text-headline-md text-brand-slate" style="margin:0">
          <?= $mode === 'register' ? 'Daftar Akun Penyewa' : 'Masuk ke MANVIRZA Equipment' ?>
        </h1>
        <p class="text-body-sm text-muted mt-1" style="margin-bottom:0">
          Akses katalog penyewaan, status transaksi, atau konsol operasional internal.
        </p>
      </div>
    </div>

    <!-- Mode Switcher (Masuk / Daftar Akun) -->
    <div class="grid-2 rounded-sm p-1" style="grid-template-columns:1fr 1fr;gap:4px;background:var(--surface-low);border:1px solid var(--outline-variant)">
      <a href="<?= e(app_url('login.php?mode=login' . ($redirect ? '&redirect=' . urlencode($redirect) : ''))) ?>" class="text-center rounded-sm text-label-md" style="padding:8px;<?= $mode === 'login' ? 'background:var(--surface-lowest);color:var(--brand-slate);box-shadow:var(--shadow-xs)' : 'color:var(--on-surface-variant)' ?>">
        Masuk
      </a>
      <a href="<?= e(app_url('login.php?mode=register' . ($redirect ? '&redirect=' . urlencode($redirect) : ''))) ?>" class="text-center rounded-sm text-label-md" style="padding:8px;<?= $mode === 'register' ? 'background:var(--surface-lowest);color:var(--brand-slate);box-shadow:var(--shadow-xs)' : 'color:var(--on-surface-variant)' ?>">
        Daftar Akun
      </a>
    </div>

    <?php foreach ($flashes as $fl): ?>
      <div class="alert alert-<?= $fl['type'] === 'error' ? 'error' : 'success' ?>" role="status"><?= e($fl['message']) ?></div>
    <?php endforeach; ?>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error flex-col" role="alert" style="gap:4px">
        <?php foreach ($errors as $err): ?>
          <div><?= e($err) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($mode === 'login'): ?>
      <form method="post" action="<?= e(app_url('login.php?mode=login')) ?>" class="flex flex-col gap-4" data-prevent-double-submit>
        <?= csrf_field() ?>
        <input type="hidden" name="mode" value="login">
        <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

        <label class="form-label">
          <span class="form-label-text">Email</span>
          <input type="email" name="email" value="<?= e($old['email']) ?>" required autocomplete="email" placeholder="nama@email.com" class="input-control">
        </label>

        <label class="form-label">
          <span class="flex items-center justify-between">
            <span class="form-label-text">Password</span>
            <a href="<?= e(app_url('forgot-password.php')) ?>" class="text-label-sm text-secondary-link">Lupa password?</a>
          </span>
          <input type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password Anda" class="input-control">
        </label>

        <button type="submit" class="btn btn-primary btn-full mt-1" data-loading-text="Memverifikasi...">Masuk ke Akun</button>
      </form>

      <!-- Info Akun Demo Ringkas (Memudahkan Pengujian Per Role) -->
      <details class="rounded-sm p-3" style="background:var(--surface-low);border:1px solid var(--outline-variant)">
        <summary class="text-label-md text-brand-slate" style="cursor:pointer">Lihat Daftar Akun Demo (Password: <code class="font-mono">Manvirza123!</code>)</summary>
        <div class="text-body-sm text-muted mt-2 font-mono" style="font-size:11px;line-height:1.6">
          <div>Pelanggan: raka@manvirza.demo</div>
          <div>Kru / PH: nadia@manvirza.demo / ph@manvirza.demo</div>
          <div>Administrator: admin@manvirza.demo</div>
          <div>Staff Gudang: gudang@manvirza.demo</div>
          <div>Teknisi: teknisi@manvirza.demo</div>
          <div>Operasional: operasional@manvirza.demo</div>
          <div>Pengelola Alat: pengelola@manvirza.demo</div>
          <div>Supervisor: supervisor@manvirza.demo</div>
          <div>CR / Marketing: cr@manvirza.demo / marketing@manvirza.demo</div>
        </div>
      </details>
    <?php else: ?>
      <form method="post" action="<?= e(app_url('login.php?mode=register')) ?>" class="flex flex-col gap-3" data-prevent-double-submit>
        <?= csrf_field() ?>
        <input type="hidden" name="mode" value="register">
        <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

        <label class="form-label">
          <span class="form-label-text">Nama Lengkap</span>
          <input type="text" name="name" value="<?= e($old['name']) ?>" required placeholder="Contoh: Raka Pratama" class="input-control">
        </label>

        <label class="form-label">
          <span class="form-label-text">Email</span>
          <input type="email" name="email" value="<?= e($old['email']) ?>" required placeholder="nama@email.com" class="input-control">
        </label>

        <div class="grid-2" style="gap:10px">
          <label class="form-label">
            <span class="form-label-text">Nomor WhatsApp</span>
            <input type="tel" name="phone" value="<?= e($old['phone']) ?>" required placeholder="081234567890" class="input-control font-mono">
          </label>
          <label class="form-label">
            <span class="form-label-text">Kategori Penyewa</span>
            <select name="role_id" class="input-control">
              <option value="1" <?= (int) $old['role_id'] === 1 ? 'selected' : '' ?>>Mahasiswa</option>
              <option value="2" <?= (int) $old['role_id'] === 2 ? 'selected' : '' ?>>Kru Produksi</option>
              <option value="3" <?= (int) $old['role_id'] === 3 ? 'selected' : '' ?>>Umum / PH</option>
            </select>
          </label>
        </div>

        <label class="form-label">
          <span class="form-label-text">Kampus / Instansi / PH (Opsional)</span>
          <input type="text" name="institution" value="<?= e($old['institution']) ?>" placeholder="Contoh: ISI Yogyakarta / Indie Film" class="input-control">
        </label>

        <div class="grid-2" style="gap:10px">
          <label class="form-label">
            <span class="form-label-text">Password (min 6 karakter)</span>
            <input type="password" name="password" required minlength="6" class="input-control">
          </label>
          <label class="form-label">
            <span class="form-label-text">Ulangi Password</span>
            <input type="password" name="password_confirm" required minlength="6" class="input-control">
          </label>
        </div>

        <button type="submit" class="btn btn-primary btn-full mt-2" data-loading-text="Mendaftarkan...">Buat Akun Penyewa</button>
      </form>
    <?php endif; ?>

    <p class="text-body-sm text-center text-muted border-t" style="padding-top:14px;margin:0">
      <a href="<?= e(app_url()) ?>" class="text-secondary-link">← Kembali ke Beranda Katalog</a>
    </p>
  </main>
  <script src="<?= e(app_url('assets/js/app.js?v=2')) ?>"></script>
</body>
</html>

