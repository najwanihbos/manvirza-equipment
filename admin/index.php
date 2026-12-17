<?php
/**
 * Admin Overview Dashboard & Antrean Operasional — MANVIRZA Equipment
 * Slicing presisi mengacu pada admin_warehouse_console_desktop & warehouse_operations_mobile (Stitch).
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$u = current_user();
$searchQ = trim((string) ($_GET['q'] ?? ''));
$tab = trim((string) ($_GET['tab'] ?? 'all'));
$selectedCode = trim((string) ($_GET['select'] ?? ''));

// Handle Quick Actions from Inspection Panel
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    if ($action === 'verify_payment') {
        if (!has_permission('payments.verify')) {
            http_response_code(403);
            die('Akses ditolak: Anda tidak berwenang memverifikasi pembayaran.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE payments SET payment_status = "berhasil", verified_by = ?, verified_at = NOW(), rejection_reason = NULL WHERE booking_id = ? AND payment_status IN ("menunggu_verifikasi","belum_dibayar")')
                ->execute([(int) $u['id'], $bookingId]);
            $pdo->prepare('UPDATE bookings SET status = "siap_diambil" WHERE id = ?')
                ->execute([$bookingId]);

            // Alokasi unit fisik jika dipilih dari dropdown
            $allocUnits = $_POST['unit_alloc'] ?? [];
            foreach ($allocUnits as $detailId => $unitId) {
                $detailId = (int) $detailId;
                $unitId = (int) $unitId;
                if ($detailId > 0 && $unitId > 0) {
                    $chk = $pdo->prepare('SELECT id FROM booking_unit_allocations WHERE booking_detail_id = ? AND equipment_unit_id = ?');
                    $chk->execute([$detailId, $unitId]);
                    if (!$chk->fetch()) {
                        $pdo->prepare('INSERT INTO booking_unit_allocations (booking_detail_id, equipment_unit_id) VALUES (?, ?)')
                            ->execute([$detailId, $unitId]);
                        $pdo->prepare('UPDATE equipment_units SET availability_status = "dipesan" WHERE id = ? AND availability_status = "tersedia"')
                            ->execute([$unitId]);
                        log_inventory($unitId, (int) $u['id'], 'Alokasi Booking', 'Dialokasikan saat verifikasi pembayaran');
                    }
                }
            }
            $pdo->commit();
            set_flash('success', 'Pembayaran diverifikasi lunas dan status pesanan diubah ke Siap Diambil.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Gagal memverifikasi pembayaran: ' . $e->getMessage());
        }
        header('Location: ' . app_url('admin/index.php'));
        exit;
    }

    if ($action === 'reject_payment') {
        if (!has_permission('payments.verify')) {
            http_response_code(403);
            die('Akses ditolak.');
        }
        $reason = trim((string) ($_POST['rejection_reason'] ?? 'Bukti transfer tidak terbaca / nominal tidak sesuai.'));
        db()->prepare('UPDATE payments SET payment_status = "gagal", rejection_reason = ?, verified_by = ?, verified_at = NOW() WHERE booking_id = ? ORDER BY id DESC LIMIT 1')
            ->execute([$reason, (int) $u['id'], $bookingId]);
        db()->prepare('UPDATE bookings SET status = "menunggu_pembayaran" WHERE id = ?')->execute([$bookingId]);
        set_flash('warning', 'Bukti pembayaran ditolak. Pelanggan diminta mengunggah ulang.');
        header('Location: ' . app_url('admin/index.php'));
        exit;
    }
}

$u = render_admin_header(
    'Overview & Antrean',
    'overview',
    'Operasional Penyewaan & Gudang',
    'Pantau verifikasi pembayaran, alokasi kode aset unit fisik, dan jadwal pengembalian hari ini.',
    $searchQ
);

// 4 KPI Summary Cards
$totalUnits = (int) db()->query('SELECT COUNT(*) FROM equipment_units')->fetchColumn();
$readyUnits = (int) db()->query('SELECT COUNT(*) FROM equipment_units WHERE availability_status = "tersedia"')->fetchColumn();
$rentedUnits = (int) db()->query('SELECT COUNT(*) FROM equipment_units WHERE availability_status = "sedang_disewa"')->fetchColumn();
$verifyQueue = (int) db()->query('SELECT COUNT(*) FROM payments WHERE payment_status = "menunggu_verifikasi"')->fetchColumn();
$overdueCount = (int) db()->query('SELECT COUNT(*) FROM bookings WHERE status = "terlambat" OR (status = "sedang_disewa" AND end_date < CURDATE())')->fetchColumn();

// Antrean Pesanan & Unit
$where = ['1=1'];
$params = [];
if ($tab === 'verify') {
    $where[] = 'b.status = "menunggu_verifikasi"';
} elseif ($tab === 'ready') {
    $where[] = 'b.status = "siap_diambil"';
} elseif ($tab === 'active') {
    $where[] = 'b.status IN ("sedang_disewa", "terlambat")';
}
if ($searchQ !== '') {
    $where[] = '(b.booking_code LIKE ? OR b.customer_name LIKE ? OR EXISTS (SELECT 1 FROM booking_details bd2 JOIN booking_unit_allocations bua2 ON bua2.booking_detail_id = bd2.id JOIN equipment_units eu2 ON eu2.id = bua2.equipment_unit_id WHERE bd2.booking_id = b.id AND eu2.asset_code LIKE ?))';
    $like = '%' . $searchQ . '%';
    array_push($params, $like, $like, $like);
}

$qStmt = db()->prepare(
    'SELECT b.*,
     (SELECT GROUP_CONCAT(eu.asset_code SEPARATOR ", ")
      FROM booking_details bd
      JOIN booking_unit_allocations bua ON bua.booking_detail_id = bd.id
      JOIN equipment_units eu ON eu.id = bua.equipment_unit_id
      WHERE bd.booking_id = b.id) AS asset_codes
     FROM bookings b
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY FIELD(b.status, "terlambat", "menunggu_verifikasi", "siap_diambil", "sedang_disewa", "menunggu_pembayaran", "selesai", "dibatalkan"), b.created_at DESC
     LIMIT 15'
);
$qStmt->execute($params);
$queue = $qStmt->fetchAll();

// Selected order for right inspection drawer
$selectedOrder = null;
if ($selectedCode !== '') {
    foreach ($queue as $row) {
        if ($row['booking_code'] === $selectedCode) {
            $selectedOrder = $row;
            break;
        }
    }
}
if (!$selectedOrder && !empty($queue)) {
    $selectedOrder = $queue[0];
}

$selectedDetails = [];
$selectedPayment = null;
if ($selectedOrder) {
    $dStmt = db()->prepare(
        'SELECT bd.*, e.name AS eq_name
         FROM booking_details bd
         JOIN equipment e ON e.id = bd.equipment_id
         WHERE bd.booking_id = ?'
    );
    $dStmt->execute([(int) $selectedOrder['id']]);
    $selectedDetails = $dStmt->fetchAll();
    foreach ($selectedDetails as &$sd) {
        $uStmt = db()->prepare('SELECT id, asset_code, condition_status, availability_status FROM equipment_units WHERE equipment_id = ? AND availability_status IN ("tersedia","dipesan") ORDER BY asset_code ASC');
        $uStmt->execute([(int) $sd['equipment_id']]);
        $sd['candidate_units'] = $uStmt->fetchAll();
    }
    unset($sd);

    $pStmt = db()->prepare('SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC LIMIT 1');
    $pStmt->execute([(int) $selectedOrder['id']]);
    $selectedPayment = $pStmt->fetch();
}
?>

<!-- 4 KPI Summary Cards -->
<section aria-label="Ringkasan operasional" class="grid-4">
  <article class="card p-4">
    <div class="flex items-center justify-between mb-1">
      <span class="text-label-md text-muted">Unit Tersedia</span>
      <span class="text-success"><?= icon('check_circle', 'w-5 h-5') ?></span>
    </div>
    <p class="text-headline-lg text-brand-slate" style="margin:0">
      <?= $readyUnits ?> <span class="text-body-sm text-muted" style="font-weight:400">/ <?= $totalUnits ?> unit</span>
    </p>
  </article>

  <article class="card p-4">
    <div class="flex items-center justify-between mb-1">
      <span class="text-label-md text-muted">Sedang Disewa</span>
      <span class="text-secondary-link"><?= icon('videocam', 'w-5 h-5') ?></span>
    </div>
    <p class="text-headline-lg text-brand-slate" style="margin:0">
      <?= $rentedUnits ?> <span class="text-body-sm text-muted" style="font-weight:400">unit keluar</span>
    </p>
  </article>

  <article class="card p-4">
    <div class="flex items-center justify-between mb-1">
      <span class="text-label-md text-muted">Perlu Verifikasi Bayar</span>
      <span class="text-amber"><?= icon('hourglass_top', 'w-5 h-5') ?></span>
    </div>
    <p class="text-headline-lg text-brand-slate" style="margin:0">
      <?= $verifyQueue ?> <span class="text-body-sm text-muted" style="font-weight:400">transaksi</span>
    </p>
  </article>

  <article class="card p-4" style="border-color:var(--error)">
    <div class="flex items-center justify-between mb-1">
      <span class="text-label-md text-danger">Terlambat Kembali</span>
      <span class="text-danger"><?= icon('warning', 'w-5 h-5') ?></span>
    </div>
    <p class="text-headline-lg text-danger" style="margin:0">
      <?= $overdueCount ?> <span class="text-body-sm text-danger" style="font-weight:400">pesanan</span>
    </p>
  </article>
</section>

<!-- Split Workspace: Antrean Pesanan & Unit + Quick Inspection Drawer -->
<div class="admin-split">
  <!-- Antrean Table -->
  <section class="card overflow-hidden">
    <div class="p-4 border-b flex flex-wrap items-center justify-between gap-3">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Antrean Pesanan &amp; Unit</h2>
      <div class="flex flex-wrap gap-2">
        <a href="<?= e(app_url('admin/index.php?tab=all')) ?>" class="btn btn-sm <?= $tab === 'all' ? 'btn-secondary' : 'btn-outline' ?>">Semua (<?= count($queue) ?>)</a>
        <a href="<?= e(app_url('admin/index.php?tab=verify')) ?>" class="btn btn-sm <?= $tab === 'verify' ? 'btn-secondary' : 'btn-outline' ?>">Verifikasi</a>
        <a href="<?= e(app_url('admin/index.php?tab=ready')) ?>" class="btn btn-sm <?= $tab === 'ready' ? 'btn-secondary' : 'btn-outline' ?>">Siap Ambil</a>
        <a href="<?= e(app_url('admin/index.php?tab=active')) ?>" class="btn btn-sm <?= $tab === 'active' ? 'btn-secondary' : 'btn-outline' ?>">Sedang Disewa</a>
      </div>
    </div>

    <?php if (empty($queue)): ?>
      <div class="p-8 text-center text-muted">Belum ada antrean pesanan pada filter ini.</div>
    <?php else: ?>
      <!-- Desktop DataTable -->
      <div class="desktop-table-only table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Kode Booking</th>
              <th scope="col">Penyewa</th>
              <th scope="col">Unit Fisik</th>
              <th scope="col">Status</th>
              <th scope="col" class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($queue as $row):
              $isSel = $selectedOrder && $selectedOrder['booking_code'] === $row['booking_code'];
              $rowCls = $row['status'] === 'terlambat' ? 'row-overdue' : ($isSel ? 'row-selected' : '');
            ?>
              <tr class="<?= $rowCls ?>">
                <td class="font-mono text-mono-sm text-brand-slate"><?= e($row['booking_code']) ?></td>
                <td><?= e($row['customer_name']) ?></td>
                <td class="font-mono text-mono-sm text-muted"><?= e($row['asset_codes'] ?: 'Belum dialokasikan') ?></td>
                <td><?= status_badge($row['status'], 'booking') ?></td>
                <td class="text-right">
                  <a href="<?= e(app_url('admin/index.php?tab=' . urlencode($tab) . '&select=' . urlencode($row['booking_code']))) ?>" class="text-label-md text-secondary-link">
                    <?= $row['status'] === 'menunggu_verifikasi' ? 'Periksa' : ($row['status'] === 'siap_diambil' ? 'Serahkan' : ($row['status'] === 'terlambat' ? 'Catat Kembali' : 'Lihat')) ?>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Mobile Stacked Warehouse Cards (Sesuai warehouse_operations_mobile) -->
      <div class="mobile-cards-only p-4">
        <?php foreach ($queue as $row): ?>
          <article class="card p-4 flex flex-col gap-3" style="<?= $row['status'] === 'terlambat' ? 'background:rgba(255,218,214,0.22);border-color:rgba(186,26,26,0.3)' : '' ?>">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-mono-sm text-brand-slate" style="font-weight:600"><?= e($row['booking_code']) ?></span>
              <?= status_badge($row['status'], 'booking') ?>
            </div>
            <div>
              <p class="text-title-lg" style="margin:0"><?= e($row['customer_name']) ?></p>
              <p class="font-mono text-mono-sm text-muted mt-1" style="margin-bottom:0">Unit: <?= e($row['asset_codes'] ?: 'Belum dialokasikan') ?></p>
            </div>
            <a href="<?= e(app_url('admin/rentals.php?q=' . urlencode($row['booking_code']))) ?>" class="btn <?= $row['status'] === 'siap_diambil' ? 'btn-primary' : 'btn-secondary' ?> btn-full">
              <?= $row['status'] === 'siap_diambil' ? 'Konfirmasi Alat Keluar' : ($row['status'] === 'terlambat' ? 'Catat Pengembalian' : 'Buka Detail') ?>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Right Inspection & Handover Drawer Panel -->
  <aside aria-label="Detail verifikasi dan alokasi unit" class="card p-5 flex flex-col gap-4">
    <?php if (!$selectedOrder): ?>
      <p class="text-body-sm text-muted">Pilih satu pesanan dari tabel di kiri untuk memeriksa detailnya.</p>
    <?php else: ?>
      <div class="flex items-center justify-between border-b" style="padding-bottom:12px">
        <div>
          <span class="text-label-sm text-muted">Detail Pesanan Terpilih</span>
          <h3 class="font-mono text-title-lg text-brand-slate" style="margin:2px 0 0"><?= e($selectedOrder['booking_code']) ?></h3>
        </div>
        <span class="font-mono text-mono-md text-brand-slate" style="font-weight:600"><?= e(rupiah($selectedOrder['total_price'])) ?></span>
      </div>

      <div class="text-body-sm">
        <div><strong>Penyewa:</strong> <?= e($selectedOrder['customer_name']) ?> (<?= e($selectedOrder['customer_phone']) ?>)</div>
        <div><strong>Jadwal:</strong> <span class="font-mono"><?= e(tanggal_id($selectedOrder['start_date'])) ?> – <?= e(tanggal_id($selectedOrder['end_date'])) ?></span></div>
      </div>

      <?php if ($selectedPayment && !empty($selectedPayment['proof_path'])): ?>
        <div class="rounded-sm p-3 flex items-center justify-between gap-2" style="background:var(--surface-low);border:1px solid var(--outline-variant)">
          <div class="flex items-center gap-2 min-w-0">
            <?= icon('receipt', 'w-5 h-5') ?>
            <span class="text-body-sm truncate"><?= e(basename($selectedPayment['proof_path'])) ?></span>
          </div>
          <a href="<?= e(app_url($selectedPayment['proof_path'])) ?>" target="_blank" rel="noopener noreferrer" class="text-label-md text-secondary-link shrink-0">Lihat Bukti</a>
        </div>
      <?php endif; ?>

      <?php if ($selectedOrder['status'] === 'menunggu_verifikasi' && has_permission('payments.verify')): ?>
        <form method="post" action="<?= e(app_url('admin/index.php')) ?>" class="flex flex-col gap-3" data-prevent-double-submit>
          <?= csrf_field() ?>
          <input type="hidden" name="booking_id" value="<?= (int) $selectedOrder['id'] ?>">

          <?php foreach ($selectedDetails as $sd): ?>
            <label class="form-label">
              <span class="form-label-text">Alokasikan Unit Fisik (<?= e($sd['eq_name']) ?>)</span>
              <select name="unit_alloc[<?= (int) $sd['id'] ?>]" class="input-control font-mono">
                <option value="">-- Pilih Asset Code --</option>
                <?php foreach ($sd['candidate_units'] as $cu): ?>
                  <option value="<?= (int) $cu['id'] ?>">
                    <?= e($cu['asset_code']) ?> (Kondisi: <?= e($cu['condition_status']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
          <?php endforeach; ?>

          <button type="submit" name="action" value="verify_payment" class="btn btn-primary btn-full" data-loading-text="Memverifikasi...">
            Verifikasi Lunas &amp; Siapkan
          </button>

          <div class="border-t" style="padding-top:10px">
            <input type="text" name="rejection_reason" placeholder="Alasan penolakan (jika ditolak)..." class="input-control mb-2">
            <button type="submit" name="action" value="reject_payment" class="btn btn-danger btn-full btn-sm">
              Tolak Bukti Pembayaran
            </button>
          </div>
        </form>
      <?php elseif (in_array($selectedOrder['status'], ['siap_diambil', 'sedang_disewa', 'terlambat'], true) && has_permission('rentals.manage')): ?>
        <a href="<?= e(app_url('admin/rentals.php?q=' . urlencode($selectedOrder['booking_code']))) ?>" class="btn btn-primary btn-full">
          <?= $selectedOrder['status'] === 'siap_diambil' ? 'Proses Serah Terima Keluar' : 'Proses Pengembalian Alat' ?>
        </a>
      <?php else: ?>
        <a href="<?= e(app_url('account/order.php?code=' . urlencode($selectedOrder['booking_code']))) ?>" class="btn btn-outline btn-full">Lihat Rincian Lengkap</a>
      <?php endif; ?>
    <?php endif; ?>
  </aside>
</div>

<?php render_admin_footer(); ?>
