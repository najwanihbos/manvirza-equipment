<?php
/**
 * Inspeksi Teknisi & Maintenance Alat — Konsol Internal MANVIRZA
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$u = require_permission('maintenance.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_permission('maintenance.manage');
    $action = $_POST['action'] ?? '';

    if ($action === 'update_ticket') {
        $tid = (int) ($_POST['id'] ?? 0);
        $unitId = (int) ($_POST['unit_id'] ?? 0);
        $status = (string) ($_POST['repair_status'] ?? 'dalam_pemeriksaan');
        $notes = trim((string) ($_POST['repair_notes'] ?? ''));
        $cost = (float) ($_POST['repair_cost'] ?? 0);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE maintenance SET technician_id = ?, repair_status = ?, repair_notes = ?, repair_cost = ? WHERE id = ?')
                ->execute([(int) $u['id'], $status, $notes, $cost, $tid]);

            // Sinkronisasi status unit fisik sesuai hasil pemeriksaan teknisi
            $newUnitAvail = match ($status) {
                'selesai'          => 'tersedia',
                'dalam_perbaikan'  => 'dalam_perbaikan',
                'rusak_permanen'   => 'rusak',
                default            => 'dalam_pemeriksaan',
            };
            $newUnitCond = $status === 'selesai' ? 'baik' : ($status === 'rusak_permanen' ? 'rusak_berat' : 'rusak_ringan');

            $pdo->prepare('UPDATE equipment_units SET availability_status = ?, condition_status = ? WHERE id = ?')
                ->execute([$newUnitAvail, $newUnitCond, $unitId]);

            log_inventory($unitId, (int) $u['id'], 'Inspeksi Teknisi: ' . $status, $notes);
            $pdo->commit();
            set_flash('success', 'Tiket maintenance diperbarui. Status unit fisik disesuaikan.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Gagal memperbarui tiket maintenance.');
        }
    } elseif ($action === 'create_ticket') {
        $unitId = (int) ($_POST['equipment_unit_id'] ?? 0);
        $issue = trim((string) ($_POST['issue_description'] ?? ''));
        if ($unitId > 0 && $issue !== '') {
            db()->prepare('INSERT INTO maintenance (equipment_unit_id, reported_by, technician_id, issue_description, repair_status) VALUES (?, ?, ?, ?, "dalam_pemeriksaan")')
                ->execute([$unitId, (int) $u['id'], (int) $u['id'], $issue]);
            db()->prepare('UPDATE equipment_units SET availability_status = "dalam_pemeriksaan" WHERE id = ?')->execute([$unitId]);
            log_inventory($unitId, (int) $u['id'], 'Tiket Maintenance Dibuat', $issue);
            set_flash('success', 'Tiket inspeksi baru dibuat.');
        }
    }

    header('Location: ' . app_url('admin/maintenance.php'));
    exit;
}

$tickets = db()->query(
    'SELECT m.*, eu.asset_code, e.name AS eq_name, tech.name AS tech_name
     FROM maintenance m
     JOIN equipment_units eu ON eu.id = m.equipment_unit_id
     JOIN equipment e ON e.id = eu.equipment_id
     LEFT JOIN users tech ON tech.id = m.technician_id
     ORDER BY FIELD(m.repair_status, "antrean", "dalam_pemeriksaan", "dalam_perbaikan", "selesai", "rusak_permanen"), m.updated_at DESC'
)->fetchAll();

$allUnits = db()->query('SELECT eu.id, eu.asset_code, e.name FROM equipment_units eu JOIN equipment e ON e.id = eu.equipment_id ORDER BY eu.asset_code ASC')->fetchAll();

render_admin_header('Inspeksi Teknisi', 'maintenance', 'Inspeksi & Perawatan Peralatan (Teknisi)', 'Periksa alat pasca-pengembalian dan perbarui kelayakan unit sebelum disewakan kembali.');
?>

<div class="admin-split">
  <section class="card overflow-hidden">
    <div class="p-4 border-b">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Antrean Maintenance &amp; Kelayakan (<?= count($tickets) ?>)</h2>
    </div>
    <div class="flex flex-col" style="divide-y:1px solid var(--outline-variant)">
      <?php foreach ($tickets as $t): ?>
        <div class="p-5 border-b flex flex-col gap-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <span class="font-mono text-title-lg text-brand-slate"><?= e($t['asset_code']) ?></span>
              <span class="text-body-sm text-muted"> · <?= e($t['eq_name']) ?></span>
            </div>
            <?= status_badge($t['repair_status'], 'maintenance') ?>
          </div>
          <p class="text-body-sm" style="margin:0"><strong>Keluhan:</strong> <?= e($t['issue_description']) ?></p>

          <?php if (has_permission('maintenance.manage')): ?>
            <form method="post" class="grid-3 items-end" style="gap:10px">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update_ticket">
              <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <input type="hidden" name="unit_id" value="<?= (int) $t['equipment_unit_id'] ?>">

              <label class="form-label">
                <span class="form-label-text">Status Perbaikan</span>
                <select name="repair_status" class="input-control">
                  <?php foreach (['antrean','dalam_pemeriksaan','dalam_perbaikan','selesai','rusak_permanen'] as $rs): ?>
                    <option value="<?= $rs ?>" <?= $t['repair_status'] === $rs ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $rs)) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>

              <label class="form-label">
                <span class="form-label-text">Biaya Perbaikan (Rp)</span>
                <input type="number" name="repair_cost" value="<?= (int) $t['repair_cost'] ?>" min="0" step="5000" class="input-control font-mono">
              </label>

              <label class="form-label">
                <span class="form-label-text">Catatan Teknisi</span>
                <input type="text" name="repair_notes" value="<?= e($t['repair_notes']) ?>" placeholder="Hasil pengecekan..." class="input-control">
              </label>

              <div style="grid-column:1/-1">
                <button type="submit" class="btn btn-primary btn-sm">Simpan Status Pemeriksaan</button>
              </div>
            </form>
          <?php else: ?>
            <p class="text-body-sm text-muted" style="margin:0">Catatan teknisi: <?= e($t['repair_notes'] ?: '-') ?> · Biaya: <span class="font-mono"><?= e(rupiah($t['repair_cost'])) ?></span></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if (has_permission('maintenance.manage')): ?>
    <aside class="card p-5 flex flex-col gap-3">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Lapor Kerusakan / Cek Rutin</h2>
      <form method="post" class="flex flex-col gap-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_ticket">
        <label class="form-label">
          <span class="form-label-text">Unit Fisik</span>
          <select name="equipment_unit_id" class="input-control font-mono">
            <?php foreach ($allUnits as $au): ?>
              <option value="<?= (int) $au['id'] ?>"><?= e($au['asset_code']) ?> — <?= e($au['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-label">
          <span class="form-label-text">Deskripsi Temuan / Keluhan</span>
          <textarea name="issue_description" required rows="3" placeholder="Jelaskan kondisi yang perlu diperiksa..." class="input-control"></textarea>
        </label>
        <button type="submit" class="btn btn-secondary btn-full">Buat Tiket Inspeksi</button>
      </form>
    </aside>
  <?php endif; ?>
</div>

<?php render_admin_footer(); ?>
