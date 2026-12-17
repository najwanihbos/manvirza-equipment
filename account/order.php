<?php
/**
 * Detail Transaksi & Invoice Pelanggan — MANVIRZA Equipment
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helper.php';

$u = require_login();
$code = trim((string) ($_GET['code'] ?? ''));

$stmt = db()->prepare('SELECT * FROM bookings WHERE booking_code = ? LIMIT 1');
$stmt->execute([$code]);
$booking = $stmt->fetch();

if (!$booking || ((int) $booking['user_id'] !== (int) $u['id'] && !has_permission('bookings.view'))) {
    http_response_code(403);
    set_flash('error', 'Transaksi tidak ditemukan atau akses ditolak.');
    header('Location: ' . app_url('account/index.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_booking') {
    require_csrf();
    if ($booking['status'] === 'menunggu_pembayaran' && (int) $booking['user_id'] === (int) $u['id']) {
        $pdo = db();
        $pdo->prepare('UPDATE bookings SET status = "dibatalkan" WHERE id = ?')->execute([(int) $booking['id']]);
        $pdo->prepare('UPDATE payments SET payment_status = "gagal", rejection_reason = "Dibatalkan oleh penyewa sebelum pembayaran" WHERE booking_id = ?')->execute([(int) $booking['id']]);
        set_flash('info', 'Pesanan ' . $booking['booking_code'] . ' telah dibatalkan.');
    } else {
        set_flash('error', 'Pesanan yang sudah dibayar/diproses tidak dapat dibatalkan mandiri. Hubungi admin Manvirza.');
    }
    header('Location: ' . app_url('account/order.php?code=' . urlencode($code)));
    exit;
}

$detailsStmt = db()->prepare(
    'SELECT bd.*, e.name, e.code_prefix,
     (SELECT GROUP_CONCAT(eu.asset_code SEPARATOR ", ")
      FROM booking_unit_allocations bua
      JOIN equipment_units eu ON eu.id = bua.equipment_unit_id
      WHERE bua.booking_detail_id = bd.id) AS allocated_codes
     FROM booking_details bd
     JOIN equipment e ON e.id = bd.equipment_id
     WHERE bd.booking_id = ?'
);
$detailsStmt->execute([(int) $booking['id']]);
$details = $detailsStmt->fetchAll();

$payStmt = db()->prepare('SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC');
$payStmt->execute([(int) $booking['id']]);
$payments = $payStmt->fetchAll();

$rentStmt = db()->prepare(
    'SELECT rr.*, ret.actual_return_date, ret.is_late, ret.late_tier, ret.late_fee, ret.condition_summary, ret.condition_notes
     FROM rental_records rr
     LEFT JOIN return_records ret ON ret.rental_id = rr.id
     WHERE rr.booking_id = ? LIMIT 1'
);
$rentStmt->execute([(int) $booking['id']]);
$rental = $rentStmt->fetch();

$pageTitle = 'Detail Pesanan ' . $booking['booking_code'] . ' — MANVIRZA Equipment';
$activeNav = 'account';
require __DIR__ . '/../includes/header.php';
?>

<main id="main-content" class="container-public py-8 flex flex-col gap-6">
  <div class="flex flex-wrap items-center justify-between gap-4 no-print">
    <a href="<?= e(app_url('account/index.php')) ?>" class="btn btn-outline btn-sm">
      <?= icon('arrow_back', 'w-4 h-4') ?>
      <span>Kembali ke Daftar Pesanan</span>
    </a>
    <div class="flex gap-2">
      <button type="button" onclick="window.print()" class="btn btn-outline btn-sm">
        <?= icon('print', 'w-4 h-4') ?>
        <span>Cetak Invoice</span>
      </button>
      <?php if (in_array($booking['status'], ['menunggu_pembayaran'], true)): ?>
        <a href="<?= e(app_url('payment.php?code=' . urlencode($booking['booking_code']))) ?>" class="btn btn-primary btn-sm">Bayar / Upload Bukti</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Invoice Header -->
  <section class="card p-6 flex flex-wrap items-center justify-between gap-4">
    <div>
      <span class="text-label-sm text-muted">Kode Booking Resmi</span>
      <h1 class="font-mono text-headline-md text-brand-slate" style="margin:2px 0"><?= e($booking['booking_code']) ?></h1>
      <p class="text-body-sm text-muted" style="margin:0">
        Penyewa: <strong><?= e($booking['customer_name']) ?></strong> (<?= e($booking['customer_phone']) ?>) ·
        Jadwal: <span class="font-mono"><?= e(tanggal_id($booking['start_date'])) ?> – <?= e(tanggal_id($booking['end_date'])) ?> (<?= (int) $booking['duration_days'] ?> hari)</span>
      </p>
    </div>
    <?= status_badge($booking['status'], 'booking') ?>
  </section>

  <!-- Equipment Details Table -->
  <section class="card overflow-hidden">
    <div class="p-5 border-b">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Rincian Peralatan &amp; Biaya</h2>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col">Peralatan</th>
            <th scope="col">Unit Fisik (Asset Code)</th>
            <th scope="col">Tarif / Hari</th>
            <th scope="col">Qty</th>
            <th scope="col" class="text-right">Subtotal (<?= (int) $booking['duration_days'] ?> hari)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($details as $d): ?>
            <tr>
              <td><strong><?= e($d['name']) ?></strong></td>
              <td class="font-mono text-mono-sm text-muted"><?= e($d['allocated_codes'] ?: 'Dialokasikan setelah verifikasi') ?></td>
              <td class="font-mono text-mono-sm"><?= e(rupiah($d['rental_price'])) ?></td>
              <td class="font-mono text-mono-sm"><?= (int) $d['quantity'] ?></td>
              <td class="text-right font-mono text-mono-sm"><?= e(rupiah($d['subtotal'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="p-5 flex flex-col gap-2" style="background:var(--surface-low)">
      <div class="flex justify-between text-body-sm">
        <span class="text-muted">Subtotal Alat</span>
        <span class="font-mono"><?= e(rupiah($booking['subtotal'])) ?></span>
      </div>
      <?php if ((float) $booking['discount_amount'] > 0): ?>
        <div class="flex justify-between text-body-sm text-success">
          <span>Diskon Promo</span>
          <span class="font-mono">- <?= e(rupiah($booking['discount_amount'])) ?></span>
        </div>
      <?php endif; ?>
      <?php if ((float) $booking['guard_fee'] > 0): ?>
        <div class="flex justify-between text-body-sm">
          <span class="text-muted">Equipment Guard Fee</span>
          <span class="font-mono">+ <?= e(rupiah($booking['guard_fee'])) ?></span>
        </div>
      <?php endif; ?>
      <div class="flex justify-between text-title-lg text-brand-slate border-t" style="padding-top:10px;margin-top:4px">
        <span>Total Tagihan (Skema: <?= $booking['payment_plan'] === 'dp_50' ? 'DP 50%' : 'Lunas 100%' ?>)</span>
        <span class="font-mono"><?= e(rupiah($booking['total_price'])) ?></span>
      </div>
    </div>
  </section>

  <!-- Payment History & Handover/Return Info -->
  <div class="grid-2">
    <section class="card p-5 flex flex-col gap-3">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Catatan Pembayaran</h2>
      <?php foreach ($payments as $p): ?>
        <div class="rounded-sm p-3 flex flex-col gap-2" style="background:var(--surface-low);border:1px solid var(--outline-variant)">
          <div class="flex items-center justify-between gap-2">
            <span class="font-mono text-mono-md text-brand-slate"><?= e(rupiah($p['amount'])) ?> (<?= strtoupper(e($p['payment_type'])) ?>)</span>
            <?= status_badge($p['payment_status'], 'payment') ?>
          </div>
          <span class="text-body-sm text-muted"><?= e($p['payment_method']) ?> · <?= e(tanggal_id($p['payment_date'], true)) ?></span>
          <?php if (!empty($p['rejection_reason'])): ?>
            <p class="text-body-sm text-danger" style="margin:0">Alasan penolakan: <?= e($p['rejection_reason']) ?></p>
          <?php endif; ?>
          <?php if ($p['payment_status'] === 'gagal' || $p['payment_status'] === 'belum_dibayar'): ?>
            <a href="<?= e(app_url('payment.php?code=' . urlencode($booking['booking_code']))) ?>" class="btn btn-primary btn-sm no-print" style="width:fit-content">Unggah Bukti Transfer</a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </section>

    <section class="card p-5 flex flex-col gap-3">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Status Serah Terima &amp; Pengembalian</h2>
      <?php if (!$rental): ?>
        <p class="text-body-sm text-muted" style="margin:0">Peralatan belum diambil di gudang. Pengambilan paling awal pukul 15.00 WIB dengan membawa jaminan identitas (KTP/SIM/NPWP/Paspor).</p>
      <?php else: ?>
        <div class="text-body-sm flex flex-col gap-1">
          <div><strong>Tanggal Pengambilan:</strong> <span class="font-mono"><?= e(tanggal_id($rental['pickup_date'], true)) ?></span></div>
          <div><strong>Batas Kembali:</strong> <span class="font-mono"><?= e(tanggal_id($rental['expected_return_date'], true)) ?></span></div>
          <div><strong>Jaminan:</strong> <?= e($rental['identity_guarantee_type']) ?> (<?= e($rental['identity_guarantee_note']) ?>)</div>
          <?php if (!empty($rental['actual_return_date'])): ?>
            <div class="border-t mt-2" style="padding-top:8px">
              <div><strong>Tanggal Kembali Aktual:</strong> <span class="font-mono"><?= e(tanggal_id($rental['actual_return_date'], true)) ?></span></div>
              <div><strong>Kondisi Alat:</strong> <?= e(ucfirst($rental['condition_summary'])) ?> — <?= e($rental['condition_notes']) ?></div>
              <?php if ((float) $rental['late_fee'] > 0): ?>
                <div class="text-danger"><strong>Denda Keterlambatan:</strong> <span class="font-mono"><?= e(rupiah($rental['late_fee'])) ?></span></div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($booking['status'] === 'menunggu_pembayaran' && (int) $booking['user_id'] === (int) $u['id']): ?>
        <form method="post" class="mt-2 no-print" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="cancel_booking">
          <button type="submit" class="btn btn-danger btn-sm">Batalkan Pesanan</button>
        </form>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
