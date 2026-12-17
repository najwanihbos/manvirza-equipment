<?php
/**
 * Homepage — MANVIRZA Equipment
 * Slicing presisi mengacu pada homepage_desktop & homepage_mobile (Stitch).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helper.php';
require_once __DIR__ . '/modules/catalog/CatalogService.php';
require_once __DIR__ . '/modules/booking/BookingService.php';

// Quick Add to Cart dari Homepage
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'quick_add') {
    require_csrf();
    $eqId = (int) ($_POST['equipment_id'] ?? 0);
    $res = BookingService::addItem($eqId, 1);
    set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    header('Location: ' . app_url('index.php'));
    exit;
}

$categories = CatalogService::getCategoriesWithCount();
$featured = CatalogService::getFeatured(4);
$activePromos = CatalogService::activePromotions();
$topPromo = $activePromos[0] ?? null;

$defaultStart = date('Y-m-d', strtotime('+1 day'));
$defaultEnd = date('Y-m-d', strtotime('+3 days'));

$pageTitle = 'MANVIRZA Equipment — Sewa Peralatan Produksi & Sinema Yogyakarta';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content">
  <!-- Hero Showcase + Quick Availability Checker -->
  <section class="hero-section">
    <div class="hero-grid">
      <div class="flex flex-col gap-6">
        <div class="hero-pill">
          <span class="text-amber"><?= icon('verified', 'w-4 h-4') ?></span>
          <span>Manvirza Media Sinema · Sleman, Yogyakarta</span>
        </div>

        <h1 class="text-display-lg" style="margin:0;color:var(--dark-on-surface)">
          Peralatan Produksi Siap Pakai dengan Ketersediaan Terjadwal.
        </h1>

        <p class="text-body-lg" style="margin:0;color:var(--dark-on-surface-variant);max-width:54ch">
          Cek stok unit kamera, lensa, lighting, dan audio sesuai tanggal syuting Anda, pesan langsung secara online, dan pantau serah terima dalam satu platform.
        </p>

        <form action="<?= e(app_url('catalog.php')) ?>" method="get" class="hero-search-bar" data-date-validate>
          <label class="form-label">
            <span class="form-label-text">Cari Peralatan</span>
            <div class="input-with-icon">
              <span class="input-icon"><?= icon('search', 'w-4 h-4') ?></span>
              <input type="search" name="q" placeholder="Sony FX3, Aputure..." class="input-control">
            </div>
          </label>
          <label class="form-label">
            <span class="form-label-text">Mulai</span>
            <input type="date" name="start_date" value="<?= e($defaultStart) ?>" class="input-control font-mono">
          </label>
          <label class="form-label">
            <span class="form-label-text">Selesai</span>
            <input type="date" name="end_date" value="<?= e($defaultEnd) ?>" class="input-control font-mono">
          </label>
          <div>
            <button type="submit" class="btn btn-primary btn-full">Cek Ketersediaan</button>
          </div>
          <p class="date-range-error text-body-sm text-danger" style="display:none;grid-column:1/-1;margin:0"></p>
        </form>
      </div>

      <div>
        <div class="rounded-lg overflow-hidden" style="border:1px solid var(--dark-outline-variant);background:var(--brand-slate)">
          <img src="<?= e(app_url('assets/img/hero-cinema-rig.svg')) ?>" alt="Rig kamera sinema digital di studio Manvirza Media Sinema" style="width:100%;aspect-ratio:16/10;object-fit:cover">
        </div>
      </div>
    </div>
  </section>

  <!-- Active Promo Strip (Otomatis sembunyi jika tidak ada promo aktif sesuai FR-90) -->
  <?php if ($topPromo): ?>
    <section class="promo-strip">
      <div class="promo-strip-inner">
        <div class="flex flex-wrap items-center gap-3">
          <span class="promo-tag">
            <?= icon('local_offer', 'w-4 h-4') ?>
            <span>Promo Aktif</span>
          </span>
          <p class="text-body-md" style="margin:0;color:var(--light-on-tertiary-container)">
            <?= e($topPromo['title']) ?> · Kode: <strong class="font-mono"><?= e($topPromo['promo_code']) ?></strong> · Berlaku hingga <span class="font-mono"><?= e(tanggal_id($topPromo['end_date'])) ?></span>
          </p>
        </div>
        <a href="<?= e(app_url('promotions.php')) ?>" class="text-label-lg flex items-center gap-1" style="color:var(--light-on-tertiary-container)">
          <span>Lihat Detail Promo</span>
          <?= icon('arrow_forward', 'w-4 h-4') ?>
        </a>
      </div>
    </section>
  <?php endif; ?>

  <!-- Category Grid -->
  <section class="container-public py-12">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
      <div>
        <h2 class="text-headline-lg text-brand-slate" style="margin:0">Kategori Peralatan</h2>
        <p class="text-body-md text-muted mt-1" style="margin-bottom:0">Pilih kelompok alat sesuai kebutuhan departemen produksi Anda.</p>
      </div>
      <a href="<?= e(app_url('catalog.php')) ?>" class="text-label-lg text-secondary-link">Semua Kategori</a>
    </div>

    <div class="grid-4">
      <?php foreach (array_slice($categories, 0, 8) as $cat): ?>
        <a href="<?= e(app_url('catalog.php?cat=' . (int) $cat['id'])) ?>" class="card card-hover p-4 flex items-center gap-4">
          <div class="bg-brand-slate rounded-sm flex items-center justify-center shrink-0" style="width:48px;height:48px">
            <?= icon($cat['icon'], 'w-6 h-6') ?>
          </div>
          <div class="min-w-0">
            <h3 class="text-title-lg truncate" style="margin:0"><?= e($cat['category_name']) ?></h3>
            <p class="text-body-sm text-muted" style="margin:2px 0 0"><?= (int) $cat['ready_units'] ?> unit siap sewa</p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Featured Equipment Grid -->
  <section style="background:var(--surface-low);border-top:1px solid var(--outline-variant);border-bottom:1px solid var(--outline-variant)" class="py-12">
    <div class="container-public">
      <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
        <div>
          <h2 class="text-headline-lg text-brand-slate" style="margin:0">Peralatan Unggulan</h2>
          <p class="text-body-md text-muted mt-1" style="margin-bottom:0">Status ketersediaan unit diperbarui langsung dari sistem inventaris gudang.</p>
        </div>
        <a href="<?= e(app_url('catalog.php')) ?>" class="btn btn-outline">
          <span>Buka Katalog Lengkap</span>
          <?= icon('arrow_forward', 'w-4 h-4') ?>
        </a>
      </div>

      <div class="grid-4">
        <?php foreach ($featured as $item):
          $avail = (int) $item['available_units'];
          $imgSrc = $item['primary_image'] ? app_url($item['primary_image']) : app_url('assets/img/equipment/cam-fx3.svg');
        ?>
          <article class="card-equip">
            <a href="<?= e(app_url('equipment.php?id=' . (int) $item['id'])) ?>" class="card-equip-media">
              <img src="<?= e($imgSrc) ?>" alt="<?= e($item['name']) ?>" style="<?= $avail <= 0 ? 'opacity:0.65' : '' ?>">
              <div class="card-equip-badge">
                <?php if ($avail > 1): ?>
                  <span role="status" class="status-badge badge-success"><span class="status-dot"></span><span>Tersedia (<?= $avail ?> unit)</span></span>
                <?php elseif ($avail === 1): ?>
                  <span role="status" class="status-badge badge-warning"><span class="status-dot"></span><span>Sisa 1 unit</span></span>
                <?php else: ?>
                  <span role="status" class="status-badge badge-error"><span class="status-dot"></span><span>Sedang Disewa</span></span>
                <?php endif; ?>
              </div>
            </a>
            <div class="card-equip-body">
              <div>
                <span class="text-label-sm text-secondary-link" style="text-transform:uppercase;letter-spacing:0.05em"><?= e($item['category_name']) ?></span>
                <h3 class="text-title-lg mt-1" style="margin-bottom:0">
                  <a href="<?= e(app_url('equipment.php?id=' . (int) $item['id'])) ?>"><?= e($item['name']) ?></a>
                </h3>
              </div>
              <p class="font-mono text-mono-md text-brand-slate" style="margin:0;font-weight:600">
                <?= e(rupiah($item['price_per_day'])) ?> <span class="text-body-sm text-muted" style="font-family:var(--font-body);font-weight:400">/ hari</span>
              </p>
              <div class="card-equip-footer">
                <?php if ($avail > 0): ?>
                  <form method="post" action="<?= e(app_url('index.php')) ?>" class="w-full" data-prevent-double-submit>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="quick_add">
                    <input type="hidden" name="equipment_id" value="<?= (int) $item['id'] ?>">
                    <button type="submit" class="btn btn-primary btn-full" data-loading-text="Menambahkan...">
                      <span>+ Keranjang</span>
                    </button>
                  </form>
                <?php else: ?>
                  <button type="button" disabled class="btn btn-full">Tidak Tersedia</button>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- How to Rent + AI Assistant Banner -->
  <section class="container-public py-12">
    <div class="detail-layout items-center">
      <div class="flex flex-col gap-5">
        <h2 class="text-headline-lg text-brand-slate" style="margin:0">Alur Penyewaan Terintegrasi</h2>
        <div class="grid-2">
          <div class="card p-4 flex items-start gap-3">
            <span class="text-amber shrink-0"><?= icon('date_range', 'w-6 h-6') ?></span>
            <div>
              <h3 class="text-title-lg" style="margin:0">Pilih Alat &amp; Jadwal</h3>
              <p class="text-body-sm text-muted mt-1" style="margin-bottom:0">Tentukan tanggal sewa untuk mengunci ketersediaan unit fisik.</p>
            </div>
          </div>
          <div class="card p-4 flex items-start gap-3">
            <span class="text-amber shrink-0"><?= icon('receipt_long', 'w-6 h-6') ?></span>
            <div>
              <h3 class="text-title-lg" style="margin:0">Checkout &amp; Bayar</h3>
              <p class="text-body-sm text-muted mt-1" style="margin-bottom:0">Dapatkan kode booking dan unggah bukti DP 50% atau lunas.</p>
            </div>
          </div>
          <div class="card p-4 flex items-start gap-3">
            <span class="text-amber shrink-0"><?= icon('inventory_2', 'w-6 h-6') ?></span>
            <div>
              <h3 class="text-title-lg" style="margin:0">Ambil di Gudang</h3>
              <p class="text-body-sm text-muted mt-1" style="margin-bottom:0">Pengambilan 15.00–01.00 WIB dengan jaminan identitas resmi.</p>
            </div>
          </div>
          <div class="card p-4 flex items-start gap-3">
            <span class="text-amber shrink-0"><?= icon('task_alt', 'w-6 h-6') ?></span>
            <div>
              <h3 class="text-title-lg" style="margin:0">Kembali &amp; Selesai</h3>
              <p class="text-body-sm text-muted mt-1" style="margin-bottom:0">Pemeriksaan kondisi alat transparan hingga transaksi selesai.</p>
            </div>
          </div>
        </div>
      </div>

      <div class="bg-brand-slate rounded-lg p-6 flex flex-col gap-4" style="box-shadow:var(--shadow-md)">
        <div class="flex items-center gap-2" style="color:var(--dark-secondary)">
          <?= icon('smart_toy', 'w-6 h-6') ?>
          <span class="text-label-lg">AI Assistant Manvirza</span>
        </div>
        <h3 class="text-headline-md" style="margin:0;color:#fff">Butuh rekomendasi rig atau info SOP sewa?</h3>
        <p class="text-body-md" style="margin:0;color:var(--light-on-primary-container)">
          Tanyakan spesifikasi teknis, pricelist Oktober 2026, syarat mahasiswa, hingga ketentuan denda dan Guard langsung berbasis dokumen resmi Manvirza.
        </p>
        <div class="mt-2">
          <a href="<?= e(app_url('assistant.php')) ?>" class="btn btn-outline" style="color:var(--brand-slate)">
            <?= icon('chat', 'w-4 h-4') ?>
            <span>Mulai Tanya AI Assistant</span>
          </a>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

