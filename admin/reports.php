<?php
/**
 * Laporan Operasional & Inventaris — Konsol Internal MANVIRZA (FR-76..FR-85)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helper.php';

$u = require_permission('reports.view');

$startDate = trim((string) ($_GET['start_date'] ?? date('Y-m-01')));
$endDate = trim((string) ($_GET['end_date'] ?? date('Y-m-d', strtotime('+30 days'))));
$catId = (int) ($_GET['category_id'] ?? 0);

// Query transaksi berdasarkan periode & kategori
$where = ['DATE(b.created_at) BETWEEN ? AND ?'];
$params = [$startDate, $endDate];
if ($catId > 0) {
    $where[] = 'EXISTS (SELECT 1 FROM booking_details bd2 JOIN equipment e2 ON e2.id = bd2.equipment_id WHERE bd2.booking_id = b.id AND e2.category_id = ?)';
    $params[] = $catId;
}

$sql = 'SELECT b.*,
        (SELECT GROUP_CONCAT(CONCAT(e.name, " (", bd.quantity, "x)") SEPARATOR ", ")
         FROM booking_details bd JOIN equipment e ON e.id = bd.equipment_id WHERE bd.booking_id = b.id) AS items_summary,
        (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.booking_id = b.id AND p.payment_status = "berhasil") AS paid_amount
        FROM bookings b
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY b.created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Ekspor CSV jika diminta
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-manvirza-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode Booking', 'Penyewa', 'Tanggal Sewa', 'Durasi (Hari)', 'Total Tagihan', 'Sudah Dibayar', 'Status']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['booking_code'], $r['customer_name'], $r['start_date'] . ' s/d ' . $r['end_date'], $r['duration_days'], $r['total_price'], $r['paid_amount'], $r['status']]);
    }
    fclose($out);
    exit;
}

require_once __DIR__ . '/../includes/admin_layout.php';
render_admin_header('Laporan Operasional', 'reports', 'Laporan Transaksi, Peminjaman & Kondisi Alat', 'Filter laporan berdasarkan rentang periode dan kategori peralatan.');

$categories = db()->query('SELECT * FROM categories ORDER BY sort_order ASC')->fetchAll();
$unitStats = db()->query(
    'SELECT availability_status, COUNT(*) AS cnt FROM equipment_units GROUP BY availability_status'
)->fetchAll(PDO::FETCH_KEY_PAIR);

$totalOmzet = 0.0;
$totalPaid = 0.0;
foreach ($rows as $r) {
    if ($r['status'] !== 'dibatalkan') {
        $totalOmzet += (float) $r['total_price'];
        $totalPaid += (float) $r['paid_amount'];
    }
}
?>

<form method="get" class="card p-4 flex flex-wrap items-end gap-3 no-print" data-date-validate>
  <label class="form-label">
    <span class="form-label-text">Dari Tanggal</span>
    <input type="date" name="start_date" value="<?= e($startDate) ?>" class="input-control font-mono">
  </label>
  <label class="form-label">
    <span class="form-label-text">Sampai Tanggal</span>
    <input type="date" name="end_date" value="<?= e($endDate) ?>" class="input-control font-mono">
  </label>
  <label class="form-label">
    <span class="form-label-text">Kategori Alat</span>
    <select name="category_id" class="input-control">
      <option value="0">Semua Kategori</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= $catId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button type="submit" class="btn btn-secondary">Tampilkan Laporan</button>
  <a href="<?= e(app_url('admin/reports.php?' . http_build_query(array_merge($_GET, ['export' => 'csv'])))) ?>" class="btn btn-outline">Unduh CSV</a>
  <button type="button" onclick="window.print()" class="btn btn-outline">
    <?= icon('print', 'w-4 h-4') ?>
    <span>Cetak</span>
  </button>
  <p class="date-range-error text-body-sm text-danger w-full" style="display:none;margin:0"></p>
</form>

<!-- Ringkasan KPI Periode & Kondisi Inventaris -->
<section class="grid-4">
  <article class="card p-4">
    <span class="text-label-md text-muted">Transaksi Periode</span>
    <p class="text-headline-lg text-brand-slate mt-1" style="margin-bottom:0"><?= count($rows) ?></p>
  </article>
  <article class="card p-4">
    <span class="text-label-md text-muted">Nilai Kontrak Sewa</span>
    <p class="font-mono text-title-lg text-brand-slate mt-1" style="margin-bottom:0"><?= e(rupiah($totalOmzet)) ?></p>
  </article>
  <article class="card p-4">
    <span class="text-label-md text-muted">Pembayaran Terverifikasi</span>
    <p class="font-mono text-title-lg text-success mt-1" style="margin-bottom:0"><?= e(rupiah($totalPaid)) ?></p>
  </article>
  <article class="card p-4">
    <span class="text-label-md text-muted">Unit Maintenance / Rusak</span>
    <p class="text-headline-lg text-danger mt-1" style="margin-bottom:0">
      <?= (int) (($unitStats['dalam_pemeriksaan'] ?? 0) + ($unitStats['dalam_perbaikan'] ?? 0) + ($unitStats['rusak'] ?? 0)) ?>
    </p>
  </article>
</section>

<section class="card overflow-hidden">
  <div class="p-4 border-b">
    <h2 class="text-title-lg text-brand-slate" style="margin:0">Rekap Transaksi Penyewaan</h2>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th scope="col">Kode Booking</th>
          <th scope="col">Penyewa</th>
          <th scope="col">Peralatan</th>
          <th scope="col">Periode</th>
          <th scope="col">Tagihan</th>
          <th scope="col">Terbayar</th>
          <th scope="col">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="7" class="text-center text-muted">Tidak ada transaksi pada periode yang dipilih.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono text-mono-sm text-brand-slate"><?= e($r['booking_code']) ?></td>
              <td><?= e($r['customer_name']) ?></td>
              <td><?= e($r['items_summary']) ?></td>
              <td class="font-mono text-mono-sm"><?= e(tanggal_id($r['start_date'])) ?> – <?= e(tanggal_id($r['end_date'])) ?></td>
              <td class="font-mono text-mono-sm"><?= e(rupiah($r['total_price'])) ?></td>
              <td class="font-mono text-mono-sm text-success"><?= e(rupiah($r['paid_amount'])) ?></td>
              <td><?= status_badge($r['status'], 'booking') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
