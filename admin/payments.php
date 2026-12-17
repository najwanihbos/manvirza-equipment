<?php
/**
 * Verifikasi Pembayaran — Konsol Internal MANVIRZA
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$u = require_permission('payments.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_permission('payments.verify');

    $action = $_POST['action'] ?? '';
    $payId = (int) ($_POST['payment_id'] ?? 0);
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    if ($action === 'approve') {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE payments SET payment_status = "berhasil", verified_by = ?, verified_at = NOW(), rejection_reason = NULL WHERE id = ?')
                ->execute([(int) $u['id'], $payId]);
            $pdo->prepare('UPDATE bookings SET status = "siap_diambil" WHERE id = ? AND status IN ("menunggu_pembayaran","menunggu_verifikasi")')
                ->execute([$bookingId]);
            $pdo->commit();
            set_flash('success', 'Pembayaran berhasil diverifikasi lunas.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Gagal memverifikasi pembayaran.');
        }
    } elseif ($action === 'reject') {
        $reason = trim((string) ($_POST['rejection_reason'] ?? 'Bukti transfer tidak valid.'));
        db()->prepare('UPDATE payments SET payment_status = "gagal", rejection_reason = ?, verified_by = ?, verified_at = NOW() WHERE id = ?')
            ->execute([$reason, (int) $u['id'], $payId]);
        db()->prepare('UPDATE bookings SET status = "menunggu_pembayaran" WHERE id = ?')
            ->execute([$bookingId]);
        set_flash('warning', 'Pembayaran ditolak dan alasan penolakan dikirim ke pelanggan.');
    } elseif ($action === 'refund') {
        db()->prepare('UPDATE payments SET payment_status = "dikembalikan", verified_by = ?, verified_at = NOW() WHERE id = ?')
            ->execute([(int) $u['id'], $payId]);
        db()->prepare('UPDATE bookings SET status = "dibatalkan" WHERE id = ?')
            ->execute([$bookingId]);
        set_flash('info', 'Status pembayaran diperbarui menjadi Dikembalikan / Refund.');
    }

    header('Location: ' . app_url('admin/payments.php'));
    exit;
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$where = ['1=1'];
$params = [];
if ($statusFilter !== '') {
    $where[] = 'p.payment_status = ?';
    $params[] = $statusFilter;
}

$stmt = db()->prepare(
    'SELECT p.*, b.booking_code, b.customer_name, b.total_price, b.status AS booking_status, u.name AS verifier_name
     FROM payments p
     JOIN bookings b ON b.id = p.booking_id
     LEFT JOIN users u ON u.id = p.verified_by
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY FIELD(p.payment_status, "menunggu_verifikasi", "belum_dibayar", "gagal", "berhasil", "dikembalikan"), p.id DESC'
);
$stmt->execute($params);
$payments = $stmt->fetchAll();

render_admin_header('Verifikasi Pembayaran', 'payments', 'Manajemen & Verifikasi Pembayaran', 'Periksa bukti transfer manual pelanggan dan sinkronkan status pemesanan.');
?>

<div class="flex flex-wrap gap-2">
  <a href="<?= e(app_url('admin/payments.php')) ?>" class="btn btn-sm <?= $statusFilter === '' ? 'btn-secondary' : 'btn-outline' ?>">Semua</a>
  <a href="<?= e(app_url('admin/payments.php?status=menunggu_verifikasi')) ?>" class="btn btn-sm <?= $statusFilter === 'menunggu_verifikasi' ? 'btn-secondary' : 'btn-outline' ?>">Menunggu Verifikasi</a>
  <a href="<?= e(app_url('admin/payments.php?status=berhasil')) ?>" class="btn btn-sm <?= $statusFilter === 'berhasil' ? 'btn-secondary' : 'btn-outline' ?>">Berhasil</a>
  <a href="<?= e(app_url('admin/payments.php?status=belum_dibayar')) ?>" class="btn btn-sm <?= $statusFilter === 'belum_dibayar' ? 'btn-secondary' : 'btn-outline' ?>">Belum Dibayar</a>
  <a href="<?= e(app_url('admin/payments.php?status=gagal')) ?>" class="btn btn-sm <?= $statusFilter === 'gagal' ? 'btn-secondary' : 'btn-outline' ?>">Gagal</a>
</div>

<section class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th scope="col">Kode Booking</th>
          <th scope="col">Penyewa</th>
          <th scope="col">Metode / Skema</th>
          <th scope="col">Nominal</th>
          <th scope="col">Bukti</th>
          <th scope="col">Status Bayar</th>
          <th scope="col" class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td class="font-mono text-mono-sm text-brand-slate"><?= e($p['booking_code']) ?></td>
            <td><?= e($p['customer_name']) ?></td>
            <td><?= e($p['payment_method']) ?> <span class="text-muted">(<?= strtoupper(e($p['payment_type'])) ?>)</span></td>
            <td class="font-mono text-mono-sm"><?= e(rupiah($p['amount'])) ?></td>
            <td>
              <?php if (!empty($p['proof_path'])): ?>
                <a href="<?= e(app_url($p['proof_path'])) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Lihat Bukti</a>
              <?php else: ?>
                <span class="text-muted">Belum diunggah</span>
              <?php endif; ?>
            </td>
            <td><?= status_badge($p['payment_status'], 'payment') ?></td>
            <td class="text-right">
              <?php if (has_permission('payments.verify') && in_array($p['payment_status'], ['menunggu_verifikasi', 'belum_dibayar'], true)): ?>
                <form method="post" class="flex justify-end items-center gap-2">
                  <?= csrf_field() ?>
                  <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                  <input type="hidden" name="booking_id" value="<?= (int) $p['booking_id'] ?>">
                  <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">Verifikasi Lunas</button>
                  <input type="text" name="rejection_reason" placeholder="Alasan tolak..." class="input-control" style="width:140px;padding:5px 8px;font-size:12px">
                  <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm">Tolak</button>
                </form>
              <?php elseif (has_permission('payments.verify') && $p['payment_status'] === 'berhasil'): ?>
                <form method="post" onsubmit="return confirm('Ubah pembayaran menjadi Refund/Dikembalikan?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                  <input type="hidden" name="booking_id" value="<?= (int) $p['booking_id'] ?>">
                  <button type="submit" name="action" value="refund" class="btn btn-outline btn-sm">Proses Refund</button>
                </form>
              <?php else: ?>
                <span class="text-muted text-body-sm"><?= e($p['verifier_name'] ?: '-') ?></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
