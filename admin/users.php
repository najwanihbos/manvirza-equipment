<?php
/**
 * Manajemen Pengguna & 11 Role — Khusus Administrator (FR-06, FR-07)
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$u = require_permission('users.manage');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_user') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $roleId = (int) ($_POST['role_id'] ?? 1);
        $pass = (string) ($_POST['password'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($pass) < 6) {
            set_flash('error', 'Nama, email valid, dan password minimal 6 karakter wajib diisi.');
        } else {
            $chk = db()->prepare('SELECT id FROM users WHERE email = ?');
            $chk->execute([$email]);
            if ($chk->fetch()) {
                set_flash('error', 'Email sudah terdaftar.');
            } else {
                db()->prepare('INSERT INTO users (name, email, password, phone, role_id, status) VALUES (?, ?, ?, ?, ?, "aktif")')
                    ->execute([$name, $email, password_hash($pass, PASSWORD_BCRYPT), $phone, $roleId]);
                set_flash('success', 'Akun "' . $name . '" berhasil dibuat.');
            }
        }
    } elseif ($action === 'update_user') {
        $uid = (int) ($_POST['user_id'] ?? 0);
        $roleId = (int) ($_POST['role_id'] ?? 1);
        $status = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';
        if ($uid === (int) $u['id'] && $status === 'nonaktif') {
            set_flash('error', 'Administrator tidak dapat menonaktifkan akunnya sendiri.');
        } else {
            db()->prepare('UPDATE users SET role_id = ?, status = ? WHERE id = ?')->execute([$roleId, $status, $uid]);
            set_flash('success', 'Role & status pengguna diperbarui.');
        }
    }

    header('Location: ' . app_url('admin/users.php'));
    exit;
}

$roles = db()->query('SELECT * FROM roles ORDER BY id ASC')->fetchAll();
$users = db()->query(
    'SELECT u.*, r.role_name FROM users u JOIN roles r ON r.id = u.role_id ORDER BY r.is_internal DESC, u.id ASC'
)->fetchAll();

render_admin_header('Pengguna & Role', 'users', 'Manajemen Akun & Hak Akses (11 Role)', 'Kelola akun internal maupun pelanggan beserta pembagian peran RBAC.');
?>

<div class="admin-split">
  <section class="card overflow-hidden">
    <div class="p-4 border-b">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Daftar Pengguna (<?= count($users) ?>)</h2>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col">Nama &amp; Email</th>
            <th scope="col">No. HP</th>
            <th scope="col">Role &amp; Status</th>
            <th scope="col" class="text-right">Simpan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $usr): ?>
            <tr>
              <td>
                <strong><?= e($usr['name']) ?></strong>
                <div class="font-mono text-mono-sm text-muted"><?= e($usr['email']) ?></div>
              </td>
              <td class="font-mono text-mono-sm"><?= e($usr['phone'] ?: '-') ?></td>
              <td colspan="2">
                <form method="post" class="flex flex-wrap items-center justify-end gap-2">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_user">
                  <input type="hidden" name="user_id" value="<?= (int) $usr['id'] ?>">
                  <select name="role_id" class="input-control" style="width:190px;padding:5px 8px;font-size:12px">
                    <?php foreach ($roles as $rl): ?>
                      <option value="<?= (int) $rl['id'] ?>" <?= (int) $usr['role_id'] === (int) $rl['id'] ? 'selected' : '' ?>><?= e($rl['role_name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <select name="status" class="input-control" style="width:100px;padding:5px 8px;font-size:12px">
                    <option value="aktif" <?= $usr['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $usr['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                  </select>
                  <button type="submit" class="btn btn-secondary btn-sm">Simpan</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <aside class="card p-5 flex flex-col gap-3">
    <h2 class="text-title-lg text-brand-slate" style="margin:0">Tambah Pengguna Baru</h2>
    <form method="post" class="flex flex-col gap-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_user">
      <label class="form-label">
        <span class="form-label-text">Nama Lengkap</span>
        <input type="text" name="name" required class="input-control">
      </label>
      <label class="form-label">
        <span class="form-label-text">Email</span>
        <input type="email" name="email" required class="input-control">
      </label>
      <label class="form-label">
        <span class="form-label-text">Nomor HP / WhatsApp</span>
        <input type="tel" name="phone" class="input-control font-mono">
      </label>
      <label class="form-label">
        <span class="form-label-text">Role</span>
        <select name="role_id" class="input-control">
          <?php foreach ($roles as $rl): ?>
            <option value="<?= (int) $rl['id'] ?>"><?= e($rl['role_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="form-label">
        <span class="form-label-text">Password Awal (min 6 karakter)</span>
        <input type="password" name="password" required minlength="6" class="input-control">
      </label>
      <button type="submit" class="btn btn-primary btn-full">Buat Akun</button>
    </form>
  </aside>
</div>

<?php render_admin_footer(); ?>
