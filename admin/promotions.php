<?php
/**
 * Manajemen Promosi — Khusus Marketing & Administrator (FR-86..FR-90)
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$u = require_permission('promotions.manage');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_promo') {
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $code = strtoupper(trim((string) ($_POST['promo_code'] ?? '')));
        $desc = trim((string) ($_POST['description'] ?? ''));
        $discount = (float) ($_POST['discount_percent'] ?? 0);
        $minDays = max(1, (int) ($_POST['min_days'] ?? 1));
        $target = trim((string) ($_POST['target_segment'] ?? 'Semua Pelanggan'));
        $start = trim((string) ($_POST['start_date'] ?? ''));
        $end = trim((string) ($_POST['end_date'] ?? ''));
        $status = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';

        if ($title === '' || $code === '' || $start === '' || $end === '' || $end < $start) {
            set_flash('error', 'Data promosi tidak valid. Pastikan judul, kode, dan periode tanggal valid.');
        } else {
            if ($id > 0) {
                db()->prepare('UPDATE promotions SET title=?, promo_code=?, description=?, discount_percent=?, min_days=?, target_segment=?, start_date=?, end_date=?, status=? WHERE id=?')
                    ->execute([$title, $code, $desc, $discount, $minDays, $target, $start, $end, $status, $id]);
                set_flash('success', 'Promosi berhasil diperbarui.');
            } else {
                db()->prepare('INSERT INTO promotions (title, promo_code, description, discount_percent, min_days, target_segment, start_date, end_date, status, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$title, $code, $desc, $discount, $minDays, $target, $start, $end, $status, (int) $u['id']]);
                set_flash('success', 'Promosi baru berhasil dipublikasikan.');
            }
        }
    } elseif ($action === 'delete_promo') {
        $id = (int) ($_POST['id'] ?? 0);
        db()->prepare('DELETE FROM promotions WHERE id = ?')->execute([$id]);
        set_flash('info', 'Promosi dihapus.');
    }

    header('Location: ' . app_url('admin/promotions.php'));
    exit;
}

$promos = db()->query('SELECT * FROM promotions ORDER BY end_date DESC')->fetchAll();
$today = date('Y-m-d');

render_admin_header('Manajemen Promosi', 'promotions', 'Manajemen Promosi & Kampanye', 'Promo yang melewati tanggal berakhir otomatis disembunyikan dari halaman pelanggan.');
?>

<div class="admin-split">
  <section class="card overflow-hidden">
    <div class="p-4 border-b">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Daftar Promosi (<?= count($promos) ?>)</h2>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col">Judul &amp; Kode</th>
            <th scope="col">Diskon</th>
            <th scope="col">Periode</th>
            <th scope="col">Tayang Publik</th>
            <th scope="col" class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($promos as $p):
            $isLive = ($p['status'] === 'aktif' && $p['start_date'] <= $today && $p['end_date'] >= $today);
          ?>
            <tr>
              <td>
                <strong><?= e($p['title']) ?></strong>
                <div class="font-mono text-mono-sm text-secondary-link"><?= e($p['promo_code']) ?> · <?= e($p['target_segment']) ?></div>
              </td>
              <td class="font-mono text-mono-sm"><?= number_format((float) $p['discount_percent'], 0) ?>%</td>
              <td class="font-mono text-mono-sm"><?= e(tanggal_id($p['start_date'])) ?> – <?= e(tanggal_id($p['end_date'])) ?></td>
              <td>
                <span class="status-badge <?= $isLive ? 'badge-success' : 'badge-neutral' ?>">
                  <span class="status-dot"></span><span><?= $isLive ? 'Aktif Tayang' : 'Tersembunyi / Berakhir' ?></span>
                </span>
              </td>
              <td class="text-right">
                <form method="post" onsubmit="return confirm('Hapus promosi ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_promo">
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <aside class="card p-5 flex flex-col gap-3">
    <h2 class="text-title-lg text-brand-slate" style="margin:0">Buat Promosi Baru</h2>
    <form method="post" class="flex flex-col gap-3" data-date-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_promo">
      <label class="form-label">
        <span class="form-label-text">Judul Promo</span>
        <input type="text" name="title" required placeholder="Diskon Produksi Akhir Tahun" class="input-control">
      </label>
      <div class="grid-2" style="gap:10px">
        <label class="form-label">
          <span class="form-label-text">Kode Promo</span>
          <input type="text" name="promo_code" required placeholder="AKHIRTAHUN20" class="input-control font-mono">
        </label>
        <label class="form-label">
          <span class="form-label-text">Diskon (%)</span>
          <input type="number" name="discount_percent" required min="1" max="90" value="15" class="input-control font-mono">
        </label>
      </div>
      <div class="grid-2" style="gap:10px">
        <label class="form-label">
          <span class="form-label-text">Mulai</span>
          <input type="date" name="start_date" required value="<?= e(date('Y-m-d')) ?>" class="input-control font-mono">
        </label>
        <label class="form-label">
          <span class="form-label-text">Berakhir</span>
          <input type="date" name="end_date" required value="<?= e(date('Y-m-d', strtotime('+30 days'))) ?>" class="input-control font-mono">
        </label>
      </div>
      <p class="date-range-error text-body-sm text-danger" style="display:none;margin:0"></p>
      <label class="form-label">
        <span class="form-label-text">Segmen Target</span>
        <input type="text" name="target_segment" value="Semua Pelanggan" class="input-control">
      </label>
      <label class="form-label">
        <span class="form-label-text">Deskripsi</span>
        <textarea name="description" rows="2" required class="input-control"></textarea>
      </label>
      <button type="submit" class="btn btn-primary btn-full">Publikasikan Promo</button>
    </form>
  </aside>
</div>

<?php render_admin_footer(); ?>
