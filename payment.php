<?php
/**
 * Payment & Upload Proof — MANVIRZA Equipment
 * Slicing presisi mengacu pada payment_upload_proof_desktop & payment_upload_proof_mobile (Stitch).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helper.php';

$u = require_login();
$code = trim((string) ($_GET['code'] ?? ''));

$stmt = db()->prepare(
    'SELECT b.*, p.id AS payment_id, p.payment_method, p.payment_type, p.amount, p.payment_status, p.proof_path, p.rejection_reason, p.payment_date
     FROM bookings b
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.booking_code = ?
     ORDER BY p.id DESC
     LIMIT 1'
);
$stmt->execute([$code]);
$booking = $stmt->fetch();

if (!$booking || ((int) $booking['user_id'] !== (int) $u['id'] && !has_permission('payments.view'))) {
    http_response_code(403);
    set_flash('error', 'Pesanan tidak ditemukan atau Anda tidak berhak mengakses pembayaran ini.');
    header('Location: ' . app_url('account/index.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_proof') {
    require_csrf();
    $upload = handle_upload($_FILES['proof_file'] ?? [], UPLOAD_PROOFS_DIR, 'assets/uploads/proofs', ['jpg', 'jpeg', 'png', 'pdf']);
    if (!$upload['ok']) {
        set_flash('error', $upload['error']);
    } else {
        $payMethod = trim((string) ($_POST['payment_method'] ?? 'Transfer Bank BCA'));
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $updPay = $pdo->prepare(
                'UPDATE payments
                 SET payment_method = ?, payment_date = NOW(), payment_status = "menunggu_verifikasi", proof_path = ?, rejection_reason = NULL
                 WHERE id = ?'
            );
            $updPay->execute([$payMethod, $upload['path'], (int) $booking['payment_id']]);

            $updBook = $pdo->prepare('UPDATE bookings SET status = "menunggu_verifikasi" WHERE id = ?');
            $updBook->execute([(int) $booking['id']]);
            $pdo->commit();

            set_flash('success', 'Bukti pembayaran diterima. Menunggu verifikasi admin Manvirza.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Gagal menyimpan bukti pembayaran.');
        }
    }
    header('Location: ' . app_url('payment.php?code=' . urlencode($code)));
    exit;
}

$cs = company_settings();
$payStatus = $booking['payment_status'] ?? 'belum_dibayar';
$canUpload = in_array($payStatus, ['belum_dibayar', 'gagal'], true);

$pageTitle = 'Pembayaran ' . $booking['booking_code'] . ' — MANVIRZA Equipment';
$taskFlow = [
    'back_url'   => app_url('account/order.php?code=' . urlencode($booking['booking_code'])),
    'back_label' => 'Pesanan Saya',
    'step'       => 2,
    'step1_done' => true,
];
$bodyExtraClass = 'pb-24';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="container-narrow py-8 flex flex-col gap-6">
  <!-- Status & Booking Code Card -->
  <section class="card p-6 flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-col gap-1">
      <span class="text-label-sm text-muted">Kode Booking</span>
      <h1 class="font-mono text-headline-md text-brand-slate" style="margin:0"><?= e($booking['booking_code']) ?></h1>
      <p class="text-body-sm text-muted" style="margin:0">
        Jadwal sewa: <span class="font-mono"><?= e(tanggal_id($booking['start_date'])) ?> – <?= e(tanggal_id($booking['end_date'])) ?> (<?= (int) $booking['duration_days'] ?> hari)</span>
      </p>
    </div>
    <?= status_badge($payStatus, 'payment') ?>
  </section>

  <?php if ($payStatus === 'gagal' && !empty($booking['rejection_reason'])): ?>
    <div class="alert alert-error">
      <span><strong>Bukti Ditolak:</strong> <?= e($booking['rejection_reason']) ?>. Silakan unggah ulang bukti transfer yang valid.</span>
    </div>
  <?php elseif ($payStatus === 'menunggu_verifikasi'): ?>
    <div class="alert alert-warning">
      <span>Bukti pembayaran telah dikirim pada <?= e(tanggal_id($booking['payment_date'], true)) ?> dan sedang dalam antrean verifikasi tim operasional Manvirza.</span>
    </div>
  <?php elseif ($payStatus === 'berhasil'): ?>
    <div class="alert alert-success">
      <span>Pembayaran telah terverifikasi! Peralatan disiapkan oleh tim gudang Manvirza.</span>
    </div>
  <?php endif; ?>

  <!-- Total Amount & Transfer Instructions -->
  <section class="card p-6 flex flex-col gap-5">
    <div class="flex items-center justify-between border-b" style="padding-bottom:16px">
      <div>
        <span class="text-body-md text-muted" style="display:block">
          Tagihan <?= ($booking['payment_type'] ?? 'full') === 'dp' ? 'DP 50% (Minimum Booking)' : 'Lunas (100%)' ?>
        </span>
        <?php if (($booking['payment_type'] ?? 'full') === 'dp'): ?>
          <span class="text-body-sm text-muted">Total keseluruhan sewa: <span class="font-mono"><?= e(rupiah($booking['total_price'])) ?></span></span>
        <?php endif; ?>
      </div>
      <span class="font-mono text-headline-lg text-brand-slate"><?= e(rupiah($booking['amount'])) ?></span>
    </div>

    <div class="flex flex-col gap-3">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Metode Pembayaran (Transfer Bank / QRIS)</h2>
      <div class="rounded-sm p-4 flex flex-wrap items-center justify-between gap-4" style="background:var(--surface-low);border:1px solid var(--outline-variant)">
        <div>
          <span class="text-label-md" style="display:block"><?= e($cs['bank_name'] ?? 'Bank BCA') ?> · <?= e($cs['bank_account_holder'] ?? 'PT Manvirza Media Sinema') ?></span>
          <span class="font-mono text-headline-md text-brand-slate"><?= e($cs['bank_account_number'] ?? '8465-0921-4401') ?></span>
        </div>
        <button type="button" class="btn btn-cobalt btn-sm" data-copy-text="<?= e(str_replace('-', '', $cs['bank_account_number'] ?? '846509214401')) ?>">
          <?= icon('content_copy', 'w-4 h-4') ?>
          <span class="copy-label">Salin Rekening</span>
        </button>
      </div>
    </div>

    <?php if (!empty($booking['proof_path'])): ?>
      <div class="rounded-sm p-4 flex items-center justify-between gap-3" style="background:var(--surface-low);border:1px solid var(--outline-variant)">
        <div class="flex items-center gap-2">
          <?= icon('receipt', 'w-5 h-5') ?>
          <span class="text-body-sm">Bukti terunggah: <strong class="font-mono"><?= e(basename($booking['proof_path'])) ?></strong></span>
        </div>
        <a href="<?= e(app_url($booking['proof_path'])) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Lihat Bukti</a>
      </div>
    <?php endif; ?>

    <?php if ($canUpload): ?>
      <form id="payment-upload-form" method="post" action="<?= e(app_url('payment.php?code=' . urlencode($booking['booking_code']))) ?>" enctype="multipart/form-data" class="flex flex-col gap-4" data-prevent-double-submit>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="upload_proof">

        <label class="form-label">
          <span class="form-label-text">Metode Transfer yang Digunakan</span>
          <select name="payment_method" class="input-control">
            <option value="Transfer Bank BCA">Transfer Bank BCA</option>
            <option value="QRIS Manvirza">QRIS Manvirza</option>
            <option value="Transfer Bank Mandiri">Transfer Bank Mandiri</option>
          </select>
        </label>

        <div class="flex flex-col gap-2">
          <span class="form-label-text">Unggah Bukti Transfer</span>
          <label for="proof-upload" class="dropzone" data-dropzone data-allowed="jpg,jpeg,png,pdf">
            <span class="text-secondary-link"><?= icon('cloud_upload', 'w-8 h-8') ?></span>
            <span class="text-label-lg text-brand-slate">Pilih atau seret file bukti transfer di sini</span>
            <span class="text-body-sm text-muted">Format JPG, PNG, atau PDF · Maksimal 2 MB</span>
            <input id="proof-upload" type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf" required class="sr-only">
          </label>
          <p data-file-preview class="text-body-sm text-success" style="display:none;margin:0"></p>
          <p data-file-error class="text-body-sm text-danger" style="display:none;margin:0"></p>
        </div>

        <button type="submit" class="btn btn-primary btn-full" data-loading-text="Mengunggah Bukti...">
          <?= icon('verified', 'w-5 h-5') ?>
          <span>Kirim Bukti Pembayaran</span>
        </button>
      </form>
    <?php else: ?>
      <a href="<?= e(app_url('account/order.php?code=' . urlencode($booking['booking_code']))) ?>" class="btn btn-secondary btn-full">Lihat Detail &amp; Status Pesanan</a>
    <?php endif; ?>
  </section>
</main>

<?php if ($canUpload): ?>
  <div class="mobile-sticky-bar">
    <button type="submit" form="payment-upload-form" class="btn btn-primary btn-full">Kirim Bukti Pembayaran</button>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
