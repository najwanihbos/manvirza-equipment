<?php
/**
 * Customer Dashboard & Rental History — MANVIRZA Equipment
 * Slicing presisi mengacu pada customer_dashboard_history_desktop & mobile (Stitch).
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helper.php';

$u = require_login();
if (is_internal_user() && !has_permission('customer.book')) {
    header('Location: ' . app_url('admin/index.php'));
    exit;
}

$uid = (int) $u['id'];
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));

// Summary KPIs
$activeCount = (int) db()->query("SELECT COUNT(*) FROM bookings WHERE user_id = $uid AND status IN ('menunggu_pembayaran','menunggu_verifikasi','siap_diambil','sedang_disewa','terlambat')")->fetchColumn();
$verifyCount = (int) db()->query("SELECT COUNT(*) FROM bookings WHERE user_id = $uid AND status IN ('menunggu_pembayaran','menunggu_verifikasi')")->fetchColumn();
$doneCount = (int) db()->query("SELECT COUNT(*) FROM bookings WHERE user_id = $uid AND status = 'selesai'")->fetchColumn();

// Latest active order for highlight card
$latestStmt = db()->prepare(
    'SELECT b.*,
     (SELECT GROUP_CONCAT(e.name SEPARATOR ", ") FROM booking_details bd JOIN equipment e ON e.id = bd.equipment_id WHERE bd.booking_id = b.id) AS item_names
     FROM bookings b
     WHERE b.user_id = ? AND b.status != "dibatalkan"
     ORDER BY b.created_at DESC
     LIMIT 1'
);
$latestStmt->execute([$uid]);
$latestOrder = $latestStmt->fetch();

// History table with filter & search
$where = ['b.user_id = ?'];
$params = [$uid];
if ($statusFilter !== '') {
    $where[] = 'b.status = ?';
    $params[] = $statusFilter;
}
if ($q !== '') {
    $where[] = 'b.booking_code LIKE ?';
    $params[] = '%' . $q . '%';
}

$histStmt = db()->prepare(
    'SELECT b.*,
     (SELECT GROUP_CONCAT(e.name SEPARATOR ", ") FROM booking_details bd JOIN equipment e ON e.id = bd.equipment_id WHERE bd.booking_id = b.id) AS item_names,
     (SELECT payment_status FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS payment_status
     FROM bookings b
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY b.created_at DESC'
);
$histStmt->execute($params);
$orders = $histStmt->fetchAll();

$pageTitle = 'Pesanan Saya — MANVIRZA Equipment';
$activeNav = 'account';
require __DIR__ . '/../includes/header.php';
?>

<main id="main-content" class="container-public py-8 flex flex-col gap-8">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <h1 class="text-headline-lg text-brand-slate" style="margin:0">Halo, <?= e($u['name']) ?></h1>
      <p class="text-body-md text-muted mt-1" style="margin-bottom:0">
        Pantau status pesanan aktif, verifikasi pembayaran, dan riwayat penyewaan Anda.
      </p>
    </div>
    <div class="flex flex-wrap gap-2">
      <a href="<?= e(app_url('account/profile.php')) ?>" class="btn btn-outline">Profil &amp; Akun</a>
      <a href="<?= e(app_url('catalog.php')) ?>" class="btn btn-primary">
        <?= icon('add', 'w-4 h-4') ?>
        <span>Sewa Alat Baru</span>
      </a>
    </div>
  </div>

  <!-- 3 Summary Cards -->
  <section class="grid-3">
    <article class="card p-5">
      <span class="text-label-md text-muted">Pesanan Aktif</span>
      <p class="text-headline-lg text-brand-slate mt-1" style="margin-bottom:0">
        <?= $activeCount ?> <span class="text-body-sm text-muted" style="font-weight:400">dalam proses</span>
      </p>
    </article>
    <article class="card p-5">
      <span class="text-label-md text-muted">Menunggu Pembayaran / Verifikasi</span>
      <p class="text-headline-lg text-brand-slate mt-1" style="margin-bottom:0">
        <?= $verifyCount ?> <span class="text-body-sm text-muted" style="font-weight:400">transaksi</span>
      </p>
    </article>
    <article class="card p-5">
      <span class="text-label-md text-muted">Total Sewa Selesai</span>
      <p class="text-headline-lg text-brand-slate mt-1" style="margin-bottom:0">
        <?= $doneCount ?> <span class="text-body-sm text-muted" style="font-weight:400">transaksi</span>
      </p>
    </article>
  </section>

  <!-- Active Order Highlight + 4-Step Progress -->
  <?php if ($latestOrder):
    $st = $latestOrder['status'];
    $step1 = true;
    $step2 = in_array($st, ['siap_diambil', 'sedang_disewa', 'terlambat', 'selesai'], true);
    $step3 = in_array($st, ['sedang_disewa', 'terlambat', 'selesai'], true);
    $step4 = ($st === 'selesai');
  ?>
    <section class="card p-6 flex flex-col gap-5">
      <div class="flex flex-wrap items-center justify-between gap-4 border-b" style="padding-bottom:16px">
        <div>
          <span class="text-label-sm text-muted">Pesanan Terbaru</span>
          <h2 class="font-mono text-headline-md text-brand-slate" style="margin:2px 0">
            <a href="<?= e(app_url('account/order.php?code=' . urlencode($latestOrder['booking_code']))) ?>"><?= e($latestOrder['booking_code']) ?></a>
          </h2>
          <p class="text-body-sm text-muted" style="margin:0">
            <?= e($latestOrder['item_names']) ?> · <span class="font-mono"><?= e(tanggal_id($latestOrder['start_date'])) ?> – <?= e(tanggal_id($latestOrder['end_date'])) ?></span>
          </p>
        </div>
        <div class="flex items-center gap-3">
          <?= status_badge($st, 'booking') ?>
          <?php if ($st === 'menunggu_pembayaran'): ?>
            <a href="<?= e(app_url('payment.php?code=' . urlencode($latestOrder['booking_code']))) ?>" class="btn btn-primary btn-sm">Bayar Sekarang</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="grid-4 text-body-sm">
        <div class="flex items-center gap-2 <?= $step1 ? 'text-success' : 'text-muted' ?>">
          <?= icon('check_circle', 'w-5 h-5') ?>
          <span>Pesanan Dibuat</span>
        </div>
        <div class="flex items-center gap-2 <?= $step2 ? 'text-success' : ($st === 'menunggu_verifikasi' ? 'text-amber' : 'text-muted') ?>">
          <?= icon($step2 ? 'check_circle' : 'hourglass_top', 'w-5 h-5') ?>
          <span>Verifikasi Bayar</span>
        </div>
        <div class="flex items-center gap-2 <?= $step3 ? 'text-success' : ($st === 'siap_diambil' ? 'text-secondary-link' : 'text-muted') ?>">
          <?= icon('inventory_2', 'w-5 h-5') ?>
          <span>Siap / Diambil</span>
        </div>
        <div class="flex items-center gap-2 <?= $step4 ? 'text-success' : 'text-muted' ?>">
          <?= icon('task_alt', 'w-5 h-5') ?>
          <span>Selesai</span>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- Rental History Table + Filter -->
  <section class="card overflow-hidden">
    <div class="p-5 border-b flex flex-wrap items-center justify-between gap-4">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Riwayat Penyewaan</h2>
      <form method="get" action="<?= e(app_url('account/index.php')) ?>" class="flex flex-wrap gap-2">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari kode booking..." class="input-control font-mono" style="width:200px">
        <select name="status" class="input-control" style="width:180px">
          <option value="">Semua Status</option>
          <option value="menunggu_pembayaran" <?= $statusFilter === 'menunggu_pembayaran' ? 'selected' : '' ?>>Belum Dibayar</option>
          <option value="menunggu_verifikasi" <?= $statusFilter === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
          <option value="siap_diambil" <?= $statusFilter === 'siap_diambil' ? 'selected' : '' ?>>Siap Diambil</option>
          <option value="sedang_disewa" <?= $statusFilter === 'sedang_disewa' ? 'selected' : '' ?>>Sedang Disewa</option>
          <option value="terlambat" <?= $statusFilter === 'terlambat' ? 'selected' : '' ?>>Terlambat</option>
          <option value="selesai" <?= $statusFilter === 'selesai' ? 'selected' : '' ?>>Selesai</option>
        </select>
        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
      </form>
    </div>

    <?php if (empty($orders)): ?>
      <div class="p-8 text-center text-muted">Belum ada transaksi penyewaan yang sesuai.</div>
    <?php else: ?>
      <!-- Desktop Table -->
      <div class="desktop-table-only table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Kode Booking</th>
              <th scope="col">Peralatan</th>
              <th scope="col">Tanggal Sewa</th>
              <th scope="col">Status</th>
              <th scope="col" class="text-right">Total</th>
              <th scope="col" class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
              <tr class="<?= $o['status'] === 'terlambat' ? 'row-overdue' : '' ?>">
                <td class="font-mono text-mono-sm text-brand-slate"><?= e($o['booking_code']) ?></td>
                <td><?= e($o['item_names']) ?></td>
                <td class="font-mono text-mono-sm text-muted"><?= e(tanggal_id($o['start_date'])) ?> – <?= e(tanggal_id($o['end_date'])) ?></td>
                <td><?= status_badge($o['status'], 'booking') ?></td>
                <td class="text-right font-mono text-mono-sm text-brand-slate"><?= e(rupiah($o['total_price'])) ?></td>
                <td class="text-right">
                  <div class="flex justify-end gap-2">
                    <a href="<?= e(app_url('account/order.php?code=' . urlencode($o['booking_code']))) ?>" class="btn btn-outline btn-sm">Detail</a>
                    <?php if (in_array($o['payment_status'] ?? '', ['belum_dibayar', 'gagal'], true) && $o['status'] !== 'dibatalkan'): ?>
                      <a href="<?= e(app_url('payment.php?code=' . urlencode($o['booking_code']))) ?>" class="btn btn-primary btn-sm">Bayar</a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Mobile Stacked Order Cards -->
      <div class="mobile-cards-only p-4">
        <?php foreach ($orders as $o): ?>
          <article class="card p-4 flex flex-col gap-3">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-mono-sm text-brand-slate"><?= e($o['booking_code']) ?></span>
              <?= status_badge($o['status'], 'booking') ?>
            </div>
            <div>
              <h3 class="text-title-lg" style="margin:0"><?= e($o['item_names']) ?></h3>
              <p class="font-mono text-mono-sm text-muted mt-1" style="margin-bottom:0">
                <?= e(tanggal_id($o['start_date'])) ?> – <?= e(tanggal_id($o['end_date'])) ?> · <?= e(rupiah($o['total_price'])) ?>
              </p>
            </div>
            <div class="flex gap-2">
              <a href="<?= e(app_url('account/order.php?code=' . urlencode($o['booking_code']))) ?>" class="btn btn-outline btn-sm flex-1">Lihat Detail</a>
              <?php if (in_array($o['payment_status'] ?? '', ['belum_dibayar', 'gagal'], true) && $o['status'] !== 'dibatalkan'): ?>
                <a href="<?= e(app_url('payment.php?code=' . urlencode($o['booking_code']))) ?>" class="btn btn-primary btn-sm flex-1">Bayar</a>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
