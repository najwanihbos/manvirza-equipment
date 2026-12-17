<?php
/**
 * Promotions Page — Daftar Promo Aktif (otomatis menyembunyikan promo kedaluwarsa sesuai FR-90)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helper.php';
require_once __DIR__ . '/modules/catalog/CatalogService.php';

$promos = CatalogService::activePromotions();

$pageTitle = 'Promo Aktif — MANVIRZA Equipment';
$activeNav = 'promotions';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="container-public py-8 flex flex-col gap-6">
  <div class="flex flex-wrap items-end justify-between gap-4 border-b" style="padding-bottom:20px">
    <div>
      <h1 class="text-headline-lg text-brand-slate" style="margin:0">Promo &amp; Penawaran Aktif</h1>
      <p class="text-body-md text-muted mt-1" style="margin-bottom:0">
        Gunakan kode promo berikut pada halaman keranjang sebelum mengunci pesanan penyewaan Anda.
      </p>
    </div>
    <a href="<?= e(app_url('catalog.php')) ?>" class="btn btn-primary">Jelajahi Katalog</a>
  </div>

  <?php if (empty($promos)): ?>
    <div class="card p-8 text-center">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Belum ada promo aktif saat ini</h2>
      <p class="text-body-sm text-muted mt-2">Pantau terus halaman ini atau cek paket bundling di katalog peralatan.</p>
    </div>
  <?php else: ?>
    <div class="grid-2">
      <?php foreach ($promos as $p): ?>
        <article class="card p-6 flex flex-col gap-4">
          <div class="flex items-center justify-between gap-3">
            <span class="promo-tag">
              <?= icon('local_offer', 'w-4 h-4') ?>
              <span>Diskon <?= number_format((float) $p['discount_percent'], 0) ?>%</span>
            </span>
            <span class="status-badge badge-success"><span class="status-dot"></span><span>Aktif s/d <?= e(tanggal_id($p['end_date'])) ?></span></span>
          </div>
          <div>
            <h2 class="text-headline-md text-brand-slate" style="margin:0"><?= e($p['title']) ?></h2>
            <p class="text-body-md text-muted mt-2" style="margin-bottom:0"><?= e($p['description']) ?></p>
          </div>
          <div class="rounded-sm p-3 flex flex-wrap items-center justify-between gap-3" style="background:var(--surface-low);border:1px solid var(--outline-variant)">
            <div>
              <span class="text-label-sm text-muted" style="display:block">Segmen: <?= e($p['target_segment']) ?> · Min. <?= (int) $p['min_days'] ?> hari</span>
              <span class="font-mono text-title-lg text-brand-slate"><?= e($p['promo_code']) ?></span>
            </div>
            <button type="button" class="btn btn-outline btn-sm" data-copy-text="<?= e($p['promo_code']) ?>">
              <?= icon('content_copy', 'w-4 h-4') ?>
              <span class="copy-label">Salin Kode</span>
            </button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

