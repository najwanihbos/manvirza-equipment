<?php
/**
 * Manajemen Pemesanan — Konsol Internal MANVIRZA
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$u = require_permission('bookings.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    require_csrf();
    require_permission('bookings.manage');
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $newStatus = (string) ($_POST['status'] ?? '');
    $allowed = ['menunggu_pembayaran', 'menunggu_verifikasi', 'siap_diambil', 'sedang_disewa', 'terlambat', 'selesai', 'dibatalkan'];
    if (in_array($newStatus, $allowed, true)) {
        db()->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$newStatus, $bookingId]);
        if ($newStatus === 'dibatalkan') {
            // Lepas unit fisik yang baru berstatus 'dipesan'
            $unitIds = db()->prepare(
                'SELECT bua.equipment_unit_id FROM booking_unit_allocations bua
                 JOIN booking_details bd ON bd.id = bua.booking_detail_id
                 WHERE bd.booking_id = ?'
            );
            $unitIds->execute([$bookingId]);
            foreach ($unitIds->fetchAll(PDO::FETCH_COLUMN) as $uid) {
                db()->prepare('UPDATE equipment_units SET availability_status = "tersedia" WHERE id = ? AND availability_status = "dipesan"')->execute([(int) $uid]);
                log_inventory((int) $uid, (int) $u['id'], 'Pembatalan Booking', 'Unit dikembalikan ke Tersedia');
            }
        }
        set_flash('success', 'Status pemesanan berhasil diperbarui.');
    }
    header('Location: ' . app_url('admin/bookings.php'));
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(b.booking_code LIKE ? OR b.customer_name LIKE ? OR b.customer_phone LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($statusFilter !== '') {
    $where[] = 'b.status = ?';
    $params[] = $statusFilter;
}

$stmt = db()->prepare(
    'SELECT b.*,
     (SELECT GROUP_CONCAT(CONCAT(e.name, " (", bd.quantity, "x)") SEPARATOR ", ")
      FROM booking_details bd JOIN equipment e ON e.id = bd.equipment_id WHERE bd.booking_id = b.id) AS items_summary
     FROM bookings b
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY b.created_at DESC'
);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

render_admin_header('Semua Pemesanan', 'bookings', 'Manajemen Pemesanan & Transaksi', 'Pantau dan kelola seluruh transaksi penyewaan pelanggan.', $q);
?>

<div class="flex flex-wrap items-center justify-between gap-4">
  <form method="get" class="flex flex-wrap gap-2">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari kode booking / penyewa..." class="input-control font-mono" style="width:230px">
    <select name="status" class="input-control" style="width:190px">
      <option value="">Semua Status</option>
      <?php foreach (['menunggu_pembayaran','menunggu_verifikasi','siap_diambil','sedang_disewa','terlambat','selesai','dibatalkan'] as $st): ?>
        <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
  </form>
</div>

<section class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th scope="col">Kode Booking</th>
          <th scope="col">Penyewa</th>
          <th scope="col">Daftar Peralatan</th>
          <th scope="col">Jadwal Sewa</th>
          <th scope="col">Total</th>
          <th scope="col">Status</th>
          <th scope="col" class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($bookings as $b): ?>
          <tr class="<?= $b['status'] === 'terlambat' ? 'row-overdue' : '' ?>">
            <td class="font-mono text-mono-sm text-brand-slate"><?= e($b['booking_code']) ?></td>
            <td>
              <strong><?= e($b['customer_name']) ?></strong>
              <div class="font-mono text-mono-sm text-muted"><?= e($b['customer_phone']) ?></div>
            </td>
            <td><?= e($b['items_summary']) ?></td>
            <td class="font-mono text-mono-sm"><?= e(tanggal_id($b['start_date'])) ?> – <?= e(tanggal_id($b['end_date'])) ?></td>
            <td class="font-mono text-mono-sm"><?= e(rupiah($b['total_price'])) ?></td>
            <td><?= status_badge($b['status'], 'booking') ?></td>
            <td class="text-right">
              <div class="flex justify-end items-center gap-2">
                <a href="<?= e(app_url('account/order.php?code=' . urlencode($b['booking_code']))) ?>" class="btn btn-outline btn-sm">Invoice</a>
                <?php if (has_permission('bookings.manage')): ?>
                  <form method="post" class="flex gap-1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                    <select name="status" class="input-control" style="padding:4px 8px;font-size:12px;width:140px">
                      <?php foreach (['menunggu_pembayaran','menunggu_verifikasi','siap_diambil','sedang_disewa','terlambat','selesai','dibatalkan'] as $st): ?>
                        <option value="<?= $st ?>" <?= $b['status'] === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-secondary btn-sm">Ubah</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
