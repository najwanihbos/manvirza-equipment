<?php
/**
 * Rental Cart & Checkout — MANVIRZA Equipment
 * Slicing presisi mengacu pada rental_cart_checkout_desktop & rental_cart_checkout_mobile (Stitch).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helper.php';
require_once __DIR__ . '/modules/booking/BookingService.php';
require_once __DIR__ . '/modules/catalog/CatalogService.php';

$u = current_user();
$promoCode = trim((string) ($_GET['promo'] ?? ($_POST['promo_code'] ?? ($_SESSION['cart_promo'] ?? ''))));
$addGuard = !empty($_POST['add_guard']) || !empty($_SESSION['cart_guard']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_dates') {
        $sDate = trim((string) ($_POST['start_date'] ?? ''));
        $eDate = trim((string) ($_POST['end_date'] ?? ''));
        if (rental_days($sDate, $eDate) <= 0) {
            set_flash('error', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        } else {
            BookingService::setCartDates($sDate, $eDate);
            set_flash('success', 'Jadwal penyewaan diperbarui.');
        }
        header('Location: ' . app_url('cart.php'));
        exit;
    }

    if ($action === 'update_qty') {
        $eqId = (int) ($_POST['equipment_id'] ?? 0);
        $delta = (int) ($_POST['delta'] ?? 0);
        $cart = BookingService::getCart();
        $cur = (int) ($cart['items'][$eqId] ?? 1);
        $res = BookingService::updateQty($eqId, $cur + $delta);
        if (!$res['ok']) {
            set_flash('error', $res['error']);
        }
        header('Location: ' . app_url('cart.php'));
        exit;
    }

    if ($action === 'remove_item') {
        $eqId = (int) ($_POST['equipment_id'] ?? 0);
        BookingService::removeItem($eqId);
        set_flash('info', 'Peralatan dihapus dari keranjang.');
        header('Location: ' . app_url('cart.php'));
        exit;
    }

    if ($action === 'apply_promo') {
        $code = strtoupper(trim((string) ($_POST['promo_code'] ?? '')));
        $_SESSION['cart_promo'] = $code;
        $evalPromo = BookingService::evaluateCart($code);
        if ($code === '') {
            set_flash('info', 'Kode promo dihapus.');
        } elseif ($evalPromo['promotion']) {
            set_flash('success', 'Promo "' . $evalPromo['promotion']['title'] . '" berhasil diterapkan!');
        } else {
            unset($_SESSION['cart_promo']);
            set_flash('error', 'Kode promo tidak valid, sudah berakhir, atau belum memenuhi minimal hari sewa.');
        }
        header('Location: ' . app_url('cart.php'));
        exit;
    }

    if ($action === 'checkout') {
        if (!$u) {
            set_flash('info', 'Silakan masuk atau daftar terlebih dahulu untuk menyelesaikan pemesanan.');
            header('Location: ' . app_url('login.php?redirect=' . urlencode(app_url('cart.php'))));
            exit;
        }
        if (!has_permission('customer.book')) {
            set_flash('error', 'Akun internal tidak dapat membuat pesanan pelanggan. Gunakan akun pelanggan untuk melakukan penyewaan.');
            header('Location: ' . app_url('cart.php'));
            exit;
        }
        $res = BookingService::createBooking((int) $u['id'], $_POST);
        if (!$res['ok']) {
            set_flash('error', $res['error']);
            header('Location: ' . app_url('cart.php'));
            exit;
        }
        unset($_SESSION['cart_promo'], $_SESSION['cart_guard']);
        set_flash('success', 'Pesanan ' . $res['booking_code'] . ' berhasil dibuat dan stok unit telah dikunci.');
        header('Location: ' . app_url('payment.php?code=' . urlencode($res['booking_code'])));
        exit;
    }
}

$eval = BookingService::evaluateCart($promoCode ?: null, $addGuard);
$activePromos = CatalogService::activePromotions();

$pageTitle = 'Keranjang & Checkout — MANVIRZA Equipment';
$taskFlow = [
    'back_url'   => app_url('catalog.php'),
    'back_label' => 'Kembali ke Katalog',
    'step'       => 1,
    'step1_done' => false,
];
$bodyExtraClass = 'pb-24';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="container-public py-8 flex flex-col gap-6">
  <div>
    <h1 class="text-headline-lg text-brand-slate" style="margin:0">Keranjang &amp; Pengajuan Sewa</h1>
    <p class="text-body-md text-muted mt-1" style="margin-bottom:0">Periksa daftar alat dan jadwal sewa sebelum mengunci stok unit fisik.</p>
  </div>

  <?php if (empty($eval['items'])): ?>
    <div class="card p-8 text-center flex flex-col items-center gap-4">
      <div class="text-muted"><?= icon('shopping_bag', 'w-8 h-8') ?></div>
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Keranjang sewamu masih kosong</h2>
      <p class="text-body-sm text-muted" style="margin:0">Silakan pilih kamera, lensa, lighting, atau paket produksi dari katalog peralatan Manvirza.</p>
      <a href="<?= e(app_url('catalog.php')) ?>" class="btn btn-primary">Lihat Katalog Alat</a>
    </div>
  <?php else: ?>
    <div class="checkout-layout">
      <!-- Left Column: Schedule, Items, Promo & Customer Form -->
      <div class="flex flex-col gap-6">
        <!-- Schedule Bar -->
        <section class="card p-5 flex flex-col gap-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-title-lg text-brand-slate" style="margin:0">Periode Penyewaan (00.00 – 23.59 WIB)</h2>
            <?php if ($eval['all_available']): ?>
              <span role="status" class="status-badge badge-success"><span class="status-dot"></span><span>Semua unit tersedia</span></span>
            <?php else: ?>
              <span role="status" class="status-badge badge-error"><span class="status-dot"></span><span>Ada unit melebihi stok jadwal</span></span>
            <?php endif; ?>
          </div>

          <form method="post" action="<?= e(app_url('cart.php')) ?>" class="grid-3 items-end" data-date-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_dates">
            <label class="form-label">
              <span class="form-label-text">Tanggal Mulai</span>
              <input type="date" name="start_date" value="<?= e($eval['start_date']) ?>" class="input-control font-mono">
            </label>
            <label class="form-label">
              <span class="form-label-text">Tanggal Selesai</span>
              <input type="date" name="end_date" value="<?= e($eval['end_date']) ?>" class="input-control font-mono">
            </label>
            <div class="flex items-center gap-2">
              <div class="rounded-sm flex-1 flex items-center justify-between" style="background:var(--surface-low);border:1px solid var(--outline-variant);padding:9px 12px">
                <span class="text-body-sm text-muted">Durasi</span>
                <span class="font-mono text-mono-md text-brand-slate" style="font-weight:600"><?= (int) $eval['days'] ?> Hari</span>
              </div>
              <button type="submit" class="btn btn-outline btn-sm">Ubah</button>
            </div>
            <p class="date-range-error text-body-sm text-danger" style="display:none;grid-column:1/-1;margin:0"></p>
          </form>
        </section>

        <!-- Cart Items List -->
        <section class="card overflow-hidden">
          <div class="p-5 border-b">
            <h2 class="text-title-lg text-brand-slate" style="margin:0">Daftar Peralatan (<?= count($eval['items']) ?>)</h2>
          </div>

          <?php foreach ($eval['items'] as $row):
            $eq = $row['equipment'];
            $img = $eq['primary_image'] ? app_url($eq['primary_image']) : app_url('assets/img/equipment/cam-fx3.svg');
          ?>
            <div class="p-5 border-b flex flex-wrap items-center gap-4">
              <img src="<?= e($img) ?>" alt="<?= e($eq['name']) ?>" class="rounded-sm shrink-0" style="width:96px;height:76px;object-fit:cover;background:var(--surface-low);border:1px solid var(--outline-variant)">
              <div class="flex-1" style="min-width:180px">
                <span class="text-label-sm text-secondary-link" style="text-transform:uppercase"><?= e($eq['category_name']) ?></span>
                <h3 class="text-title-lg" style="margin:2px 0"><?= e($eq['name']) ?></h3>
                <p class="font-mono text-mono-sm text-muted" style="margin:0">
                  <?= e(rupiah($eq['price_per_day'])) ?> / hari · <?= (int) $row['available_units'] ?> unit tersedia
                </p>
                <?php if (!$row['is_available']): ?>
                  <p class="text-body-sm text-danger mt-1" style="margin-bottom:0">Stok tidak mencukupi pada jadwal ini.</p>
                <?php endif; ?>
              </div>

              <div class="flex items-center gap-3">
                <form method="post" action="<?= e(app_url('cart.php')) ?>" class="qty-stepper">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_qty">
                  <input type="hidden" name="equipment_id" value="<?= (int) $eq['id'] ?>">
                  <button type="submit" name="delta" value="-1" aria-label="Kurangi jumlah <?= e($eq['name']) ?>">-</button>
                  <input type="number" value="<?= (int) $row['qty'] ?>" readonly aria-label="Jumlah <?= e($eq['name']) ?>">
                  <button type="submit" name="delta" value="1" aria-label="Tambah jumlah <?= e($eq['name']) ?>">+</button>
                </form>

                <p class="font-mono text-mono-md text-brand-slate" style="margin:0;font-weight:600;min-width:110px;text-align:right">
                  <?= e(rupiah($row['line_total'])) ?>
                </p>

                <form method="post" action="<?= e(app_url('cart.php')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="remove_item">
                  <input type="hidden" name="equipment_id" value="<?= (int) $eq['id'] ?>">
                  <button type="submit" aria-label="Hapus <?= e($eq['name']) ?> dari keranjang" class="btn btn-outline btn-sm" style="padding:8px">
                    <?= icon('delete', 'w-4 h-4') ?>
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </section>

        <!-- Promo Code Section -->
        <section class="card p-5 flex flex-col gap-3">
          <h2 class="text-title-lg text-brand-slate" style="margin:0">Kode Promo</h2>
          <form method="post" action="<?= e(app_url('cart.php')) ?>" class="flex flex-wrap gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="apply_promo">
            <input type="text" name="promo_code" value="<?= e($promoCode) ?>" placeholder="Masukkan kode promo (mis. MAHASISWA15)" class="input-control font-mono flex-1">
            <button type="submit" class="btn btn-secondary">Terapkan Promo</button>
          </form>
          <?php if (!empty($activePromos)): ?>
            <div class="text-body-sm text-muted">
              Promo aktif saat ini:
              <?php foreach ($activePromos as $ap): ?>
                <span class="font-mono" style="margin-right:8px"><strong><?= e($ap['promo_code']) ?></strong> (<?= number_format((float) $ap['discount_percent'], 0) ?>%)</span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

        <!-- Customer Data & Checkout Form -->
        <section class="card p-5 flex flex-col gap-4">
          <h2 class="text-title-lg text-brand-slate" style="margin:0">Data Penyewa &amp; Skema Pembayaran</h2>
          <form id="checkout-form" method="post" action="<?= e(app_url('cart.php')) ?>" class="flex flex-col gap-4" data-prevent-double-submit>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="checkout">
            <input type="hidden" name="promo_code" value="<?= e($eval['promotion']['promo_code'] ?? '') ?>">

            <div class="grid-2">
              <label class="form-label">
                <span class="form-label-text">Nama Lengkap / Instansi</span>
                <input type="text" name="customer_name" required value="<?= e($u['name'] ?? '') ?>" placeholder="Nama lengkap penyewa" class="input-control">
              </label>
              <label class="form-label">
                <span class="form-label-text">Nomor WhatsApp Aktif</span>
                <input type="tel" name="customer_phone" required value="<?= e($u['phone'] ?? '') ?>" placeholder="081234567890" class="input-control font-mono">
              </label>
            </div>

            <div class="grid-2">
              <label class="form-label">
                <span class="form-label-text">Opsi Pembayaran (S&amp;K Manvirza)</span>
                <select name="payment_plan" class="input-control">
                  <option value="full">Bayar Lunas 100% (<?= e(rupiah($eval['total_price'])) ?>)</option>
                  <option value="dp_50">DP 50% Kunci Booking (<?= e(rupiah($eval['dp_amount'])) ?>) · Pelunasan saat kembali</option>
                </select>
              </label>
              <div class="form-label">
                <span class="form-label-text">Equipment Guard (<?= e(rupiah(GUARD_FEE_PER_DAY)) ?>/hari)</span>
                <div class="rounded-sm" style="padding:9px 12px;background:var(--surface-low);border:1px solid var(--outline-variant)">
                  <?php if ($eval['requires_guard']): ?>
                    <span class="text-body-sm text-amber"><strong>Wajib aktif</strong> (terdapat paket cinema/lighting besar)</span>
                  <?php else: ?>
                    <label class="flex items-center gap-2" style="cursor:pointer">
                      <input type="checkbox" name="add_guard" value="1" <?= $addGuard ? 'checked' : '' ?>>
                      <span class="text-body-sm">Tambahkan Guard Pendamping Set</span>
                    </label>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <label class="form-label">
              <span class="form-label-text">Catatan Kebutuhan Produksi (Opsional)</span>
              <textarea name="notes" rows="2" placeholder="Contoh: Pengambilan jam 15.30 WIB, membawa jaminan KTP." class="input-control"></textarea>
            </label>

            <label class="flex items-start gap-2" style="cursor:pointer">
              <input type="checkbox" name="agree_terms" value="1" required style="margin-top:3px">
              <span class="text-body-sm text-muted">
                Saya menyetujui <a href="<?= e(app_url('about.php')) ?>" target="_blank" class="text-secondary-link">Syarat &amp; Ketentuan Manvirza</a> (jaminan identitas KTP/SIM/NPWP/Paspor, foto serah terima, DP 50% hangus bila batal, dan ketentuan denda keterlambatan).
              </span>
            </label>
          </form>
        </section>
      </div>

      <!-- Right Column: Sticky Order Summary -->
      <aside class="card p-6 sticky-summary flex flex-col gap-4">
        <h2 class="text-title-lg text-brand-slate" style="margin:0">Ringkasan Biaya</h2>

        <div class="flex flex-col gap-2 text-body-sm border-b" style="padding-bottom:16px">
          <div class="flex justify-between gap-2">
            <span class="text-muted">Subtotal Sewa (<?= count($eval['items']) ?> item × <?= (int) $eval['days'] ?> hari)</span>
            <span class="font-mono"><?= e(rupiah($eval['subtotal'])) ?></span>
          </div>
          <?php if ($eval['discount_amount'] > 0): ?>
            <div class="flex justify-between gap-2 text-success">
              <span>Promo <?= e($eval['promotion']['promo_code']) ?> (<?= number_format((float) $eval['promotion']['discount_percent'], 0) ?>%)</span>
              <span class="font-mono">- <?= e(rupiah($eval['discount_amount'])) ?></span>
            </div>
          <?php endif; ?>
          <?php if ($eval['guard_fee'] > 0): ?>
            <div class="flex justify-between gap-2">
              <span class="text-muted">Equipment Guard (<?= (int) $eval['days'] ?> hari)</span>
              <span class="font-mono">+ <?= e(rupiah($eval['guard_fee'])) ?></span>
            </div>
          <?php endif; ?>
        </div>

        <div class="flex items-center justify-between">
          <span class="text-label-lg text-brand-slate">Total Tagihan</span>
          <span class="font-mono text-headline-md text-brand-slate"><?= e(rupiah($eval['total_price'])) ?></span>
        </div>

        <?php if ($eval['all_available']): ?>
          <button type="submit" form="checkout-form" class="btn btn-primary btn-full" data-loading-text="Mengunci Stok &amp; Membuat Pesanan...">
            <span><?= $u ? 'Buat Pesanan &amp; Lanjut Bayar' : 'Masuk untuk Buat Pesanan' ?></span>
            <?= icon('arrow_forward', 'w-4 h-4') ?>
          </button>
        <?php else: ?>
          <button type="button" disabled class="btn btn-full">Periksa Stok Item Terlebih Dahulu</button>
        <?php endif; ?>

        <p class="text-body-sm text-muted" style="margin:0">
          Stok unit akan dikunci otomatis saat pesanan dibuat untuk mencegah pemesanan ganda.
        </p>
      </aside>
    </div>

    <!-- Mobile Sticky Bottom Summary -->
    <div class="mobile-sticky-bar">
      <div class="flex flex-col">
        <span class="text-label-sm text-muted">Total (<?= (int) $eval['days'] ?> hari)</span>
        <span class="font-mono text-title-lg text-brand-slate"><?= e(rupiah($eval['total_price'])) ?></span>
      </div>
      <?php if ($eval['all_available']): ?>
        <button type="submit" form="checkout-form" class="btn btn-primary">Buat Pesanan</button>
      <?php else: ?>
        <button type="button" disabled class="btn">Cek Stok</button>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
