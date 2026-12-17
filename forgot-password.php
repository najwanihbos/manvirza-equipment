<?php
/**
 * Reset Password / Pemulihan Akun (FR-09)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helper.php';

$step = 'request';
$resetToken = trim((string) ($_GET['token'] ?? ($_POST['token'] ?? '')));
$errors = [];
$generatedLink = '';

if ($resetToken !== '') {
    $step = 'reset';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['action'] ?? '') === 'request_reset') {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Masukkan alamat email yang valid.';
        } else {
            $stmt = db()->prepare('SELECT id, name FROM users WHERE email = ? AND status = "aktif" LIMIT 1');
            $stmt->execute([$email]);
            $u = $stmt->fetch();
            if (!$u) {
                $errors[] = 'Email tidak ditemukan dalam sistem.';
            } else {
                $token = bin2hex(random_bytes(24));
                $exp = date('Y-m-d H:i:s', strtotime('+1 hour'));
                $upd = db()->prepare('UPDATE users SET reset_token = ?, reset_expires_at = ? WHERE id = ?');
                $upd->execute([$token, $exp, (int) $u['id']]);
                $generatedLink = app_url('forgot-password.php?token=' . urlencode($token));
                set_flash('success', 'Token pemulihan akun berhasil dibuat (berlaku 1 jam).');
            }
        }
    } elseif (($_POST['action'] ?? '') === 'do_reset') {
        $newPass = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        if (mb_strlen($newPass) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        } elseif ($newPass !== $confirm) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        } else {
            $stmt = db()->prepare('SELECT id FROM users WHERE reset_token = ? AND reset_expires_at >= NOW() LIMIT 1');
            $stmt->execute([$resetToken]);
            $u = $stmt->fetch();
            if (!$u) {
                $errors[] = 'Token reset tidak valid atau sudah kedaluwarsa.';
            } else {
                $hash = password_hash($newPass, PASSWORD_BCRYPT);
                $upd = db()->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_expires_at = NULL WHERE id = ?');
                $upd->execute([$hash, (int) $u['id']]);
                set_flash('success', 'Password berhasil diperbarui. Silakan masuk dengan password baru.');
                header('Location: ' . app_url('login.php'));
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
  <title>Pemulihan Password — MANVIRZA Equipment</title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css?v=2')) ?>">
</head>
<body class="flex items-center justify-center p-6" style="min-height:100vh">
  <?php require __DIR__ . '/includes/loading_screen.php'; ?>
  <main class="card p-8 flex flex-col gap-5" style="width:100%;max-width:440px">
    <div class="text-center flex flex-col items-center gap-2">
      <img src="<?= e(app_url('assets/img/logo-blue.png')) ?>" alt="Manvirza" style="height:36px;width:auto">
      <h1 class="text-headline-md text-brand-slate" style="margin:0">Pengaturan Ulang Password</h1>
      <p class="text-body-sm text-muted" style="margin:0">Masukkan email terdaftar untuk membuat tautan reset password.</p>
    </div>

    <?php foreach ($flashes as $fl): ?>
      <div class="alert alert-success"><?= e($fl['message']) ?></div>
    <?php endforeach; ?>
    <?php if (!empty($errors)): ?>
      <div class="alert alert-error flex-col"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div>
    <?php endif; ?>

    <?php if ($generatedLink !== ''): ?>
      <div class="alert alert-info flex-col gap-2">
        <span>Tautan pemulihan lokal (simulasi email XAMPP):</span>
        <a href="<?= e($generatedLink) ?>" class="btn btn-primary btn-sm">Klik untuk Atur Password Baru</a>
      </div>
    <?php elseif ($step === 'reset'): ?>
      <form method="post" class="flex flex-col gap-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="do_reset">
        <input type="hidden" name="token" value="<?= e($resetToken) ?>">
        <label class="form-label">
          <span class="form-label-text">Password Baru</span>
          <input type="password" name="password" required minlength="6" class="input-control">
        </label>
        <label class="form-label">
          <span class="form-label-text">Konfirmasi Password Baru</span>
          <input type="password" name="password_confirm" required minlength="6" class="input-control">
        </label>
        <button type="submit" class="btn btn-primary btn-full">Simpan Password Baru</button>
      </form>
    <?php else: ?>
      <form method="post" class="flex flex-col gap-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="request_reset">
        <label class="form-label">
          <span class="form-label-text">Email Terdaftar</span>
          <input type="email" name="email" required placeholder="nama@email.com" class="input-control">
        </label>
        <button type="submit" class="btn btn-primary btn-full">Buat Tautan Reset Password</button>
      </form>
    <?php endif; ?>

    <p class="text-center text-body-sm" style="margin:0">
      <a href="<?= e(app_url('login.php')) ?>" class="text-secondary-link">← Kembali ke Halaman Masuk</a>
    </p>
  </main>
  <script src="<?= e(app_url('assets/js/app.js?v=2')) ?>"></script>
</body>
</html>

