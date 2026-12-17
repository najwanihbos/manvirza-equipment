<?php
/**
 * Inventaris Unit Fisik & Audit Trail — Konsol Internal MANVIRZA
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$u = require_permission('inventory.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_permission('inventory.manage');
    $action = $_POST['action'] ?? '';

    if ($action === 'add_unit') {
        $eqId = (int) ($_POST['equipment_id'] ?? 0);
        $assetCode = strtoupper(trim((string) ($_POST['asset_code'] ?? '')));
        $serial = trim((string) ($_POST['serial_number'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));
        if ($eqId <= 0 || $assetCode === '') {
            set_flash('error', 'Peralatan dan Asset Code wajib diisi.');
        } else {
            $chk = db()->prepare('SELECT id FROM equipment_units WHERE asset_code = ?');
            $chk->execute([$assetCode]);
            if ($chk->fetch()) {
                set_flash('error', 'Asset Code ' . $assetCode . ' sudah terdaftar.');
            } else {
                db()->prepare('INSERT INTO equipment_units (equipment_id, asset_code, serial_number, condition_status, availability_status, notes) VALUES (?, ?, ?, "baik", "tersedia", ?)')
                    ->execute([$eqId, $assetCode, $serial, $notes]);
                $uid = (int) db()->lastInsertId();
                log_inventory($uid, (int) $u['id'], 'Registrasi Unit Baru', 'Unit fisik ' . $assetCode . ' ditambahkan ke gudang');
                set_flash('success', 'Unit fisik ' . $assetCode . ' berhasil ditambahkan.');
            }
        }
    } elseif ($action === 'update_unit') {
        $unitId = (int) ($_POST['unit_id'] ?? 0);
        $avail = (string) ($_POST['availability_status'] ?? 'tersedia');
        $cond = (string) ($_POST['condition_status'] ?? 'baik');
        db()->prepare('UPDATE equipment_units SET availability_status = ?, condition_status = ? WHERE id = ?')
            ->execute([$avail, $cond, $unitId]);
        log_inventory($unitId, (int) $u['id'], 'Perubahan Status Unit', "Status -> $avail, Kondisi -> $cond");
        set_flash('success', 'Status unit fisik diperbarui.');
    }

    header('Location: ' . app_url('admin/inventory.php'));
    exit;
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$where = ['1=1'];
$params = [];
if ($statusFilter !== '') {
    $where[] = 'eu.availability_status = ?';
    $params[] = $statusFilter;
}

$unitStmt = db()->prepare(
    'SELECT eu.*, e.name AS eq_name, c.category_name
     FROM equipment_units eu
     JOIN equipment e ON e.id = eu.equipment_id
     JOIN categories c ON c.id = e.category_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY eu.asset_code ASC'
);
$unitStmt->execute($params);
$units = $unitStmt->fetchAll();

$equipList = db()->query('SELECT id, name, code_prefix FROM equipment WHERE status = "aktif" ORDER BY name ASC')->fetchAll();
$logs = db()->query(
    'SELECT il.*, eu.asset_code, u.name AS actor_name
     FROM inventory_logs il
     JOIN equipment_units eu ON eu.id = il.equipment_unit_id
     LEFT JOIN users u ON u.id = il.user_id
     ORDER BY il.activity_date DESC, il.id DESC
     LIMIT 20'
)->fetchAll();

render_admin_header('Inventaris Fisik', 'inventory', 'Pelacakan Unit Fisik (Asset Code) & Audit Trail', 'Kelola 6 status ketersediaan per unit fisik dan pantau log pergerakan barang.');
?>

<div class="flex flex-wrap gap-2">
  <a href="<?= e(app_url('admin/inventory.php')) ?>" class="btn btn-sm <?= $statusFilter === '' ? 'btn-secondary' : 'btn-outline' ?>">Semua (<?= count($units) ?>)</a>
  <?php foreach (['tersedia','dipesan','sedang_disewa','dalam_pemeriksaan','rusak','dalam_perbaikan'] as $st): ?>
    <a href="<?= e(app_url('admin/inventory.php?status=' . $st)) ?>" class="btn btn-sm <?= $statusFilter === $st ? 'btn-secondary' : 'btn-outline' ?>"><?= ucwords(str_replace('_', ' ', $st)) ?></a>
  <?php endforeach; ?>
</div>

<div class="admin-split">
  <section class="card overflow-hidden">
    <div class="p-4 border-b">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Daftar Unit Fisik</h2>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col">Asset Code</th>
            <th scope="col">Peralatan</th>
            <th scope="col">Kondisi</th>
            <th scope="col">Status Ketersediaan</th>
            <?php if (has_permission('inventory.manage')): ?><th scope="col" class="text-right">Perbarui</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($units as $un): ?>
            <tr>
              <td class="font-mono text-mono-sm text-brand-slate"><strong><?= e($un['asset_code']) ?></strong></td>
              <td><?= e($un['eq_name']) ?></td>
              <td class="text-body-sm"><?= e(ucwords(str_replace('_', ' ', $un['condition_status']))) ?></td>
              <td><?= status_badge($un['availability_status'], 'inventory') ?></td>
              <?php if (has_permission('inventory.manage')): ?>
                <td class="text-right">
                  <form method="post" class="flex justify-end gap-1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_unit">
                    <input type="hidden" name="unit_id" value="<?= (int) $un['id'] ?>">
                    <select name="condition_status" class="input-control" style="padding:4px 6px;font-size:12px;width:110px">
                      <?php foreach (['baik','cukup','rusak_ringan','rusak_berat'] as $c): ?>
                        <option value="<?= $c ?>" <?= $un['condition_status'] === $c ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $c)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <select name="availability_status" class="input-control" style="padding:4px 6px;font-size:12px;width:135px">
                      <?php foreach (['tersedia','dipesan','sedang_disewa','dalam_pemeriksaan','rusak','dalam_perbaikan'] as $st): ?>
                        <option value="<?= $st ?>" <?= $un['availability_status'] === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-secondary btn-sm">Simpan</button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <aside class="flex flex-col gap-6">
    <?php if (has_permission('inventory.manage')): ?>
      <div class="card p-5 flex flex-col gap-3">
        <h2 class="text-title-lg text-brand-slate" style="margin:0">Tambah Unit Fisik Baru</h2>
        <form method="post" class="flex flex-col gap-3">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_unit">
          <label class="form-label">
            <span class="form-label-text">Jenis Peralatan</span>
            <select name="equipment_id" class="input-control">
              <?php foreach ($equipList as $el): ?>
                <option value="<?= (int) $el['id'] ?>"><?= e($el['name']) ?> (<?= e($el['code_prefix']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="form-label">
            <span class="form-label-text">Asset Code Unik</span>
            <input type="text" name="asset_code" required placeholder="CAM-FX3-04" class="input-control font-mono">
          </label>
          <label class="form-label">
            <span class="form-label-text">Nomor Seri Pabrik</span>
            <input type="text" name="serial_number" placeholder="SN-..." class="input-control font-mono">
          </label>
          <button type="submit" class="btn btn-primary btn-full">Daftarkan Unit Fisik</button>
        </form>
      </div>
    <?php endif; ?>

    <div class="card p-5 flex flex-col gap-3">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Audit Log Pergerakan Terbaru</h2>
      <div class="flex flex-col gap-2">
        <?php foreach ($logs as $lg): ?>
          <div class="rounded-sm p-2.5 text-body-sm" style="background:var(--surface-low);border:1px solid var(--outline-variant)">
            <div class="flex justify-between">
              <strong class="font-mono text-brand-slate"><?= e($lg['asset_code']) ?></strong>
              <span class="font-mono text-mono-sm text-muted"><?= e(tanggal_id($lg['activity_date'], true)) ?></span>
            </div>
            <div><strong><?= e($lg['activity']) ?></strong> — <?= e($lg['notes']) ?></div>
            <div class="text-label-sm text-muted">Oleh: <?= e($lg['actor_name'] ?: 'Sistem') ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </aside>
</div>

<?php render_admin_footer(); ?>
