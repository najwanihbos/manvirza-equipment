<?php
/**
 * Manajemen Katalog & Kategori — Konsol Internal MANVIRZA
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$u = require_permission('catalog.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_permission('catalog.manage');
    $action = $_POST['action'] ?? '';

    if ($action === 'save_equipment') {
        $eqId = (int) ($_POST['id'] ?? 0);
        $catId = (int) ($_POST['category_id'] ?? 1);
        $codePrefix = strtoupper(trim((string) ($_POST['code_prefix'] ?? 'EQ')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $subtitle = trim((string) ($_POST['subtitle'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $included = trim((string) ($_POST['included_items'] ?? ''));
        $price = (float) ($_POST['price_per_day'] ?? 0);
        $reqGuard = !empty($_POST['requires_guard']) ? 1 : 0;
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
        $status = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';

        if ($name === '' || $price <= 0) {
            set_flash('error', 'Nama peralatan dan tarif harian wajib diisi.');
        } else {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-')) . '-' . ($eqId ?: time());
            if ($eqId > 0) {
                db()->prepare(
                    'UPDATE equipment SET category_id=?, code_prefix=?, name=?, subtitle=?, description=?, included_items=?, price_per_day=?, requires_guard=?, is_featured=?, status=? WHERE id=?'
                )->execute([$catId, $codePrefix, $name, $subtitle, $desc, $included, $price, $reqGuard, $isFeatured, $status, $eqId]);
                set_flash('success', 'Data peralatan "' . $name . '" diperbarui.');
            } else {
                db()->prepare(
                    'INSERT INTO equipment (category_id, code_prefix, name, slug, subtitle, description, included_items, price_per_day, requires_guard, is_featured, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$catId, $codePrefix, $name, $slug, $subtitle, $desc, $included, $price, $reqGuard, $isFeatured, $status]);
                $eqId = (int) db()->lastInsertId();
                // Buat 1 unit fisik awal otomatis
                $assetCode = $codePrefix . '-01';
                $chkUnit = db()->prepare('SELECT id FROM equipment_units WHERE asset_code = ?');
                $chkUnit->execute([$assetCode]);
                if ($chkUnit->fetch()) {
                    $assetCode = $codePrefix . '-' . random_int(10, 99);
                }
                db()->prepare('INSERT INTO equipment_units (equipment_id, asset_code, condition_status, availability_status) VALUES (?, ?, "baik", "tersedia")')
                    ->execute([$eqId, $assetCode]);
                set_flash('success', 'Peralatan baru "' . $name . '" dan unit ' . $assetCode . ' berhasil ditambahkan.');
            }

            // Upload foto opsional (FR-26)
            if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $up = handle_upload($_FILES['photo'], UPLOAD_EQUIPMENT_DIR, 'assets/uploads/equipment', ['jpg', 'jpeg', 'png', 'webp']);
                if ($up['ok']) {
                    db()->prepare('UPDATE equipment_images SET is_primary = 0 WHERE equipment_id = ?')->execute([$eqId]);
                    db()->prepare('INSERT INTO equipment_images (equipment_id, image_path, alt_text, is_primary, sort_order) VALUES (?, ?, ?, 1, 1)')
                        ->execute([$eqId, $up['path'], $name]);
                } else {
                    set_flash('warning', 'Peralatan disimpan, namun foto gagal diunggah: ' . $up['error']);
                }
            }
        }
    } elseif ($action === 'toggle_status') {
        $eqId = (int) ($_POST['id'] ?? 0);
        $targetStatus = ($_POST['target_status'] ?? 'nonaktif') === 'aktif' ? 'aktif' : 'nonaktif';
        // Edge Case #14: tolak penghapusan/penonaktifan bila unit sedang disewa atau dipesan
        if ($targetStatus === 'nonaktif') {
            $busy = (int) db()->query("SELECT COUNT(*) FROM equipment_units WHERE equipment_id = $eqId AND availability_status IN ('dipesan','sedang_disewa')")->fetchColumn();
            if ($busy > 0) {
                set_flash('error', 'Penonaktifan ditolak: Masih ada ' . $busy . ' unit fisik alat ini yang sedang disewa atau dipesan.');
                header('Location: ' . app_url('admin/catalog.php'));
                exit;
            }
        }
        db()->prepare('UPDATE equipment SET status = ? WHERE id = ?')->execute([$targetStatus, $eqId]);
        set_flash('info', 'Status peralatan diubah menjadi ' . $targetStatus . '.');
    } elseif ($action === 'save_category') {
        $catName = trim((string) ($_POST['category_name'] ?? ''));
        $iconName = trim((string) ($_POST['icon'] ?? 'videocam'));
        $catDesc = trim((string) ($_POST['description'] ?? ''));
        if ($catName !== '') {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $catName), '-'));
            db()->prepare('INSERT INTO categories (category_name, slug, icon, description) VALUES (?, ?, ?, ?)')
                ->execute([$catName, $slug . '-' . random_int(10, 99), $iconName, $catDesc]);
            set_flash('success', 'Kategori baru "' . $catName . '" berhasil ditambahkan.');
        }
    }

    header('Location: ' . app_url('admin/catalog.php'));
    exit;
}

$editId = (int) ($_GET['edit'] ?? 0);
$editEq = null;
if ($editId > 0) {
    $st = db()->prepare('SELECT * FROM equipment WHERE id = ?');
    $st->execute([$editId]);
    $editEq = $st->fetch();
}

$categories = db()->query('SELECT * FROM categories ORDER BY sort_order ASC, category_name ASC')->fetchAll();
$equipments = db()->query(
    'SELECT e.*, c.category_name,
     (SELECT COUNT(*) FROM equipment_units eu WHERE eu.equipment_id = e.id) AS total_units,
     (SELECT COUNT(*) FROM equipment_units eu WHERE eu.equipment_id = e.id AND eu.availability_status = "tersedia") AS ready_units
     FROM equipment e
     JOIN categories c ON c.id = e.category_id
     ORDER BY e.id DESC'
)->fetchAll();

render_admin_header('Katalog & Kategori', 'catalog', 'Manajemen Katalog & Kategori Alat', 'Kelola master jenis peralatan, tarif harian, foto, serta kategori produksi.');
?>

<div class="admin-split">
  <!-- Tabel Master Peralatan -->
  <section class="card overflow-hidden">
    <div class="p-4 border-b flex items-center justify-between">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Daftar Master Peralatan (<?= count($equipments) ?>)</h2>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col">Kode / Nama Alat</th>
            <th scope="col">Kategori</th>
            <th scope="col">Tarif / Hari</th>
            <th scope="col">Unit</th>
            <th scope="col">Status</th>
            <?php if (has_permission('catalog.manage')): ?><th scope="col" class="text-right">Aksi</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($equipments as $eq): ?>
            <tr>
              <td>
                <strong><?= e($eq['name']) ?></strong>
                <div class="font-mono text-mono-sm text-muted"><?= e($eq['code_prefix']) ?></div>
              </td>
              <td><?= e($eq['category_name']) ?></td>
              <td class="font-mono text-mono-sm"><?= e(rupiah($eq['price_per_day'])) ?></td>
              <td class="font-mono text-mono-sm"><?= (int) $eq['ready_units'] ?> / <?= (int) $eq['total_units'] ?></td>
              <td>
                <span class="status-badge <?= $eq['status'] === 'aktif' ? 'badge-success' : 'badge-neutral' ?>">
                  <span class="status-dot"></span><span><?= e(ucfirst($eq['status'])) ?></span>
                </span>
              </td>
              <?php if (has_permission('catalog.manage')): ?>
                <td class="text-right">
                  <div class="flex justify-end gap-2">
                    <a href="<?= e(app_url('admin/catalog.php?edit=' . (int) $eq['id'])) ?>" class="btn btn-outline btn-sm">Ubah</a>
                    <form method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle_status">
                      <input type="hidden" name="id" value="<?= (int) $eq['id'] ?>">
                      <input type="hidden" name="target_status" value="<?= $eq['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                      <button type="submit" class="btn btn-sm <?= $eq['status'] === 'aktif' ? 'btn-danger' : 'btn-success' ?>">
                        <?= $eq['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                      </button>
                    </form>
                  </div>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Form Tambah / Ubah Peralatan & Kategori -->
  <?php if (has_permission('catalog.manage')): ?>
    <aside class="flex flex-col gap-6">
      <div class="card p-5 flex flex-col gap-4">
        <div class="flex items-center justify-between">
          <h2 class="text-title-lg text-brand-slate" style="margin:0"><?= $editEq ? 'Edit Peralatan' : 'Tambah Peralatan Baru' ?></h2>
          <?php if ($editEq): ?>
            <a href="<?= e(app_url('admin/catalog.php')) ?>" class="text-label-md text-secondary-link">Batal Edit</a>
          <?php endif; ?>
        </div>

        <form method="post" enctype="multipart/form-data" class="flex flex-col gap-3">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_equipment">
          <input type="hidden" name="id" value="<?= (int) ($editEq['id'] ?? 0) ?>">

          <label class="form-label">
            <span class="form-label-text">Kategori</span>
            <select name="category_id" class="input-control">
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= ((int) ($editEq['category_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>

          <div class="grid-2" style="gap:10px">
            <label class="form-label">
              <span class="form-label-text">Prefix Kode</span>
              <input type="text" name="code_prefix" required value="<?= e($editEq['code_prefix'] ?? '') ?>" placeholder="CAM-FX3" class="input-control font-mono">
            </label>
            <label class="form-label">
              <span class="form-label-text">Tarif / Hari (Rp)</span>
              <input type="number" name="price_per_day" required min="1000" step="1000" value="<?= (int) ($editEq['price_per_day'] ?? 100000) ?>" class="input-control font-mono">
            </label>
          </div>

          <label class="form-label">
            <span class="form-label-text">Nama Peralatan</span>
            <input type="text" name="name" required value="<?= e($editEq['name'] ?? '') ?>" placeholder="Sony FX3 Full-Frame Cinema" class="input-control">
          </label>

          <label class="form-label">
            <span class="form-label-text">Subjudul Singkat</span>
            <input type="text" name="subtitle" value="<?= e($editEq['subtitle'] ?? '') ?>" placeholder="Sony E-Mount · Cinema Line" class="input-control">
          </label>

          <label class="form-label">
            <span class="form-label-text">Deskripsi</span>
            <textarea name="description" rows="2" required class="input-control"><?= e($editEq['description'] ?? '') ?></textarea>
          </label>

          <label class="form-label">
            <span class="form-label-text">Kelengkapan Paket</span>
            <input type="text" name="included_items" value="<?= e($editEq['included_items'] ?? '') ?>" placeholder="Body, Cage, 3x Baterai, Charger" class="input-control">
          </label>

          <label class="form-label">
            <span class="form-label-text">Unggah Foto Alat (JPG/PNG/WEBP <= 2MB)</span>
            <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="input-control">
          </label>

          <div class="flex flex-wrap gap-4">
            <label class="flex items-center gap-2 text-body-sm"><input type="checkbox" name="requires_guard" value="1" <?= !empty($editEq['requires_guard']) ? 'checked' : '' ?>> Wajib Guard</label>
            <label class="flex items-center gap-2 text-body-sm"><input type="checkbox" name="is_featured" value="1" <?= !empty($editEq['is_featured']) ? 'checked' : '' ?>> Tampilkan di Unggulan</label>
          </div>

          <button type="submit" class="btn btn-primary btn-full"><?= $editEq ? 'Simpan Perubahan' : 'Tambah ke Katalog' ?></button>
        </form>
      </div>

      <div class="card p-5 flex flex-col gap-3">
        <h3 class="text-title-lg text-brand-slate" style="margin:0">Tambah Kategori Baru</h3>
        <form method="post" class="flex flex-col gap-3">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_category">
          <input type="text" name="category_name" required placeholder="Nama Kategori (mis. Kabel & Memory)" class="input-control">
          <input type="hidden" name="icon" value="videocam">
          <input type="text" name="description" placeholder="Deskripsi singkat kategori..." class="input-control">
          <button type="submit" class="btn btn-secondary btn-sm">Simpan Kategori</button>
        </form>
      </div>
    </aside>
  <?php endif; ?>
</div>

<?php render_admin_footer(); ?>
