<?php
/**
 * Profile & Account Settings — MANVIRZA Equipment
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helper.php';

$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $institution = trim((string) ($_POST['institution'] ?? ''));
        if ($name === '' || $phone === '') {
            set_flash('error', 'Nama dan nomor WhatsApp tidak boleh kosong.');
        } else {
            db()->prepare('UPDATE users SET name = ?, phone = ?, institution = ? WHERE id = ?')
                ->execute([$name, $phone, $institution, (int) $u['id']]);
            set_flash('success', 'Profil akun berhasil diperbarui.');
        }
    } elseif ($action === 'change_password') {
        $cur = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $conf = (string) ($_POST['confirm_password'] ?? '');
        if (!password_verify($cur, $u['password'])) {
            set_flash('error', 'Password saat ini salah.');
        } elseif (mb_strlen($new) < 6) {
            set_flash('error', 'Password baru minimal 6 karakter.');
        } elseif ($new !== $conf) {
            set_flash('error', 'Konfirmasi password baru tidak cocok.');
        } else {
            db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_BCRYPT), (int) $u['id']]);
            set_flash('success', 'Password berhasil diubah.');
        }
    }
    header('Location: ' . app_url('account/profile.php'));
    exit;
}

$pageTitle = 'Profil Akun — MANVIRZA Equipment';
$activeNav = 'account';
require __DIR__ . '/../includes/header.php';
?>

<main id="main-content" class="container-public py-8 flex flex-col gap-6">
  <div class="flex items-center justify-between gap-4">
    <div>
      <h1 class="text-headline-lg text-brand-slate" style="margin:0">Profil &amp; Pengaturan Akun</h1>
      <p class="text-body-sm text-muted mt-1" style="margin-bottom:0">Role: <strong><?= e($u['role_name']) ?></strong> · <?= e($u['email']) ?></p>
    </div>
    <div class="flex gap-2">
      <a href="<?= e(app_url('account/index.php')) ?>" class="btn btn-outline btn-sm">Pesanan Saya</a>
      <a href="<?= e(app_url('logout.php')) ?>" class="btn btn-danger btn-sm">Keluar</a>
    </div>
  </div>

  <div class="grid-2">
    <section class="card p-6 flex flex-col gap-4">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Data Pribadi</h2>
      <form method="post" class="flex flex-col gap-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">
        <label class="form-label">
          <span class="form-label-text">Nama Lengkap</span>
          <input type="text" name="name" value="<?= e($u['name']) ?>" required class="input-control">
        </label>
        <label class="form-label">
          <span class="form-label-text">Nomor WhatsApp</span>
          <input type="tel" name="phone" value="<?= e($u['phone']) ?>" required class="input-control font-mono">
        </label>
        <label class="form-label">
          <span class="form-label-text">Instansi / Kampus / Production House</span>
          <input type="text" name="institution" value="<?= e($u['institution']) ?>" class="input-control">
        </label>
        <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
      </form>
    </section>

    <section class="card p-6 flex flex-col gap-4">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Ubah Password</h2>
      <form method="post" class="flex flex-col gap-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
        <label class="form-label">
          <span class="form-label-text">Password Saat Ini</span>
          <input type="password" name="current_password" required class="input-control">
        </label>
        <label class="form-label">
          <span class="form-label-text">Password Baru (min. 6 karakter)</span>
          <input type="password" name="new_password" required minlength="6" class="input-control">
        </label>
        <label class="form-label">
          <span class="form-label-text">Konfirmasi Password Baru</span>
          <input type="password" name="confirm_password" required minlength="6" class="input-control">
        </label>
        <button type="submit" class="btn btn-secondary">Perbarui Password</button>
      </form>
    </section>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
