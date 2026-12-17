<?php
/**
 * Equipment Detail — Galeri, Cek Ketersediaan per Periode, Stepper Unit & Spesifikasi Teknis
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helper.php';
require_once __DIR__ . '/modules/catalog/CatalogService.php';
require_once __DIR__ . '/modules/booking/BookingService.php';

$id = (int) ($_GET['id'] ?? 0);
$item = CatalogService::findDetail($id);
if (!$item) {
    http_response_code(404);
    $pageTitle = 'Alat Tidak Ditemukan — MANVIRZA Equipment';
    require __DIR__ . '/includes/header.php';
    echo '<main class="container-public py-12 text-center"><h1 class="text-headline-md">Peralatan tidak ditemukan</h1><p class="text-muted">Alat yang Anda cari tidak tersedia atau telah dinonaktifkan.</p><a href="' . e(app_url('catalog.php')) . '" class="btn btn-secondary mt-4">Kembali ke Katalog</a></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$startDate = trim((string) ($_GET['start_date'] ?? ($_SESSION['cart']['start_date'] ?? date('Y-m-d', strtotime('+1 day')))));
$endDate = trim((string) ($_GET['end_date'] ?? ($_SESSION['cart']['end_date'] ?? date('Y-m-d', strtotime('+3 days')))));
$days = rental_days($startDate, $endDate);
$dateError = $days <= 0 ? 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.' : '';
$avail = $days > 0 ? available_units_count($id, $startDate, $endDate) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_detail') {
    require_csrf();
    $qty = max(1, (int) ($_POST['quantity'] ?? 1));
    $pStart = trim((string) ($_POST['start_date'] ?? $startDate));
    $pEnd = trim((string) ($_POST['end_date'] ?? $endDate));
    $res = BookingService::addItem($id, $qty, $pStart, $pEnd);
    set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    $redirectUrl = $res['ok'] ? app_url('cart.php') : app_url('equipment.php?id=' . $id . '&start_date=' . urlencode($pStart) . '&end_date=' . urlencode($pEnd));
    header('Location: ' . $redirectUrl);
    exit;
}

$specs = json_decode((string) $item['specifications'], true);
if (!is_array($specs)) {
    $specs = [];
}
$mainImg = !empty($item['images'][0]['image_path']) ? app_url($item['images'][0]['image_path']) : app_url('assets/img/equipment/cam-fx3.svg');

$pageTitle = $item['name'] . ' — MANVIRZA Equipment';
$activeNav = 'catalog';
$bodyExtraClass = 'pb-24';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="container-public py-8 flex flex-col gap-8">
  <!-- Breadcrumb -->
  <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-body-sm text-muted">
    <a href="<?= e(app_url()) ?>">Beranda</a>
    <span aria-hidden="true">/</span>
    <a href="<?= e(app_url('catalog.php?cat=' . (int) $item['category_id'])) ?>"><?= e($item['category_name']) ?></a>
    <span aria-hidden="true">/</span>
    <span style="color:var(--on-surface);font-weight:600"><?= e($item['name']) ?></span>
  </nav>

  <!-- Main 2-Column Detail -->
  <section class="detail-layout">
    <!-- Left: Image Gallery -->
    <div class="flex flex-col gap-3">
      <div class="rounded-md overflow-hidden" style="aspect-ratio:4/3;border:1px solid var(--outline-variant);background:var(--surface-low)">
        <img id="detail-main-image" src="<?= e($mainImg) ?>" alt="<?= e($item['name']) ?>" style="width:100%;height:100%;object-fit:cover">
      </div>
      <?php if (count($item['images']) > 1): ?>
        <div class="grid-4" style="grid-template-columns:repeat(4,1fr)">
          <?php foreach ($item['images'] as $idx => $img): ?>
            <button type="button" data-thumb-src="<?= e(app_url($img['image_path'])) ?>" class="rounded-sm overflow-hidden" style="aspect-ratio:4/3;padding:0;cursor:pointer;background:var(--surface-low);border:<?= $idx === 0 ? '2px solid var(--tungsten-amber)' : '1px solid var(--outline-variant)' ?>;opacity:<?= $idx === 0 ? '1' : '0.75' ?>">
              <img src="<?= e(app_url($img['image_path'])) ?>" alt="<?= e($img['alt_text'] ?: $item['name']) ?>" style="width:100%;height:100%;object-fit:cover">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Right: Configurator & Add to Cart -->
    <div class="card p-6 flex flex-col gap-5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-label-sm text-secondary-link" style="text-transform:uppercase;letter-spacing:0.05em">
          <?= e($item['category_name']) ?> <?= $item['subtitle'] ? '· ' . e($item['subtitle']) : '' ?>
        </span>
        <?php if ($avail > 1): ?>
          <span role="status" class="status-badge badge-success"><span class="status-dot"></span><span>Tersedia (<?= $avail ?> unit siap sewa)</span></span>
        <?php elseif ($avail === 1): ?>
          <span role="status" class="status-badge badge-warning"><span class="status-dot"></span><span>Sisa 1 unit siap sewa</span></span>
        <?php else: ?>
          <span role="status" class="status-badge badge-error"><span class="status-dot"></span><span>Tidak Tersedia di Jadwal Ini</span></span>
        <?php endif; ?>
      </div>

      <h1 class="text-headline-lg text-brand-slate" style="margin:0"><?= e($item['name']) ?></h1>

      <p class="font-mono text-headline-md text-brand-slate" style="margin:0">
        <?= e(rupiah($item['price_per_day'])) ?> <span class="text-body-md text-muted" style="font-family:var(--font-body);font-weight:400">/ hari</span>
      </p>

      <p class="text-body-md text-muted" style="margin:0"><?= e($item['description']) ?></p>

      <?php if ((int) $item['requires_guard'] === 1): ?>
        <div class="alert alert-warning">
          <span><strong>Ketentuan Guard:</strong> Paket ini wajib menggunakan Equipment Guard (+<?= e(rupiah(GUARD_FEE_PER_DAY)) ?>/hari) sesuai Pricelist MFE.</span>
        </div>
      <?php endif; ?>

      <!-- Cek Ketersediaan Tanggal -->
      <form method="get" action="<?= e(app_url('equipment.php')) ?>" class="rounded-sm p-4 flex flex-col gap-3" style="background:var(--surface-low);border:1px solid var(--outline-variant)" data-date-validate>
        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
        <div class="grid-2">
          <label class="form-label">
            <span class="form-label-text">Tanggal Mulai</span>
            <input type="date" name="start_date" value="<?= e($startDate) ?>" class="input-control font-mono">
          </label>
          <label class="form-label">
            <span class="form-label-text">Tanggal Selesai</span>
            <input type="date" name="end_date" value="<?= e($endDate) ?>" class="input-control font-mono">
          </label>
        </div>
        <p class="date-range-error text-body-sm text-danger" style="display:<?= $dateError ? 'block' : 'none' ?>;margin:0"><?= e($dateError) ?></p>
        <button type="submit" class="btn btn-outline btn-sm">Perbarui Cek Ketersediaan Tanggal</button>
      </form>

      <!-- Form Tambah ke Keranjang -->
      <form id="detail-add-form" method="post" action="<?= e(app_url('equipment.php?id=' . (int) $item['id'])) ?>" class="flex flex-col gap-4" data-prevent-double-submit>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_detail">
        <input type="hidden" name="start_date" value="<?= e($startDate) ?>">
        <input type="hidden" name="end_date" value="<?= e($endDate) ?>">

        <div class="flex items-center justify-between gap-4 border-t border-b" style="padding-block:12px">
          <div>
            <span class="text-label-md" style="display:block">Jumlah Unit</span>
            <span class="text-body-sm text-muted">Maksimal <?= $avail ?> unit tersedia</span>
          </div>
          <div class="qty-stepper" data-stepper>
            <button type="button" data-step="-1" aria-label="Kurangi jumlah unit">-</button>
            <input type="number" name="quantity" value="1" min="1" max="<?= max(1, $avail) ?>" data-unit-price="<?= (float) $item['price_per_day'] ?>" data-days="<?= max(1, $days) ?>">
            <button type="button" data-step="1" aria-label="Tambah jumlah unit">+</button>
          </div>
        </div>

        <div class="flex items-center justify-between">
          <span class="text-body-md text-muted">Estimasi Biaya (<span class="font-mono" data-estimate-meta><?= max(1, $days) ?> hari × 1 unit</span>)</span>
          <span class="font-mono text-title-lg text-brand-slate" data-estimate-total><?= e(rupiah((float) $item['price_per_day'] * max(1, $days))) ?></span>
        </div>

        <div class="flex flex-wrap gap-3">
          <?php if ($avail > 0 && $days > 0): ?>
            <button type="submit" class="btn btn-primary flex-1" data-loading-text="Menambahkan...">
              <?= icon('add_shopping_cart', 'w-5 h-5') ?>
              <span>Tambah ke Keranjang</span>
            </button>
          <?php else: ?>
            <button type="button" disabled class="btn flex-1">Tidak Tersedia pada Jadwal Ini</button>
          <?php endif; ?>

          <a href="<?= e(app_url('assistant.php?q=' . urlencode('Jelaskan kelengkapan dan tarif ' . $item['name']))) ?>" class="btn btn-cobalt">
            <?= icon('smart_toy', 'w-5 h-5') ?>
            <span>Tanya Manvirza AI</span>
          </a>
        </div>
      </form>
    </div>
  </section>

  <!-- Technical Specifications Table -->
  <section class="card p-6 flex flex-col gap-4">
    <h2 class="text-headline-md text-brand-slate" style="margin:0">Spesifikasi Teknis &amp; Kelengkapan</h2>
    <div class="grid-2" style="gap:0 32px">
      <?php foreach ($specs as $k => $v): ?>
        <div class="flex justify-between gap-4 border-b" style="padding-block:12px">
          <span class="text-body-sm text-muted"><?= e($k) ?></span>
          <span class="font-mono text-mono-sm text-right"><?= e($v) ?></span>
        </div>
      <?php endforeach; ?>
      <div class="flex justify-between gap-4 border-b" style="padding-block:12px">
        <span class="text-body-sm text-muted">Kelengkapan Paket</span>
        <span class="text-body-sm text-right"><?= e($item['included_items'] ?: '-') ?></span>
      </div>
      <div class="flex justify-between gap-4 border-b" style="padding-block:12px">
        <span class="text-body-sm text-muted">Kode Kategori &amp; Total Unit</span>
        <span class="font-mono text-mono-sm text-right"><?= e($item['code_prefix']) ?> (<?= (int) $item['total_units'] ?> Unit Terdaftar)</span>
      </div>
    </div>
  </section>
</main>

<!-- Sticky Bottom Bar Mobile (Sesuai Design Brief & equipment_detail_mobile) -->
<div class="mobile-sticky-bar">
  <div class="flex flex-col">
    <span class="text-label-sm text-muted">Estimasi (<span data-estimate-meta><?= max(1, $days) ?> hari × 1 unit</span>)</span>
    <span class="font-mono text-title-lg text-brand-slate" data-estimate-total><?= e(rupiah((float) $item['price_per_day'] * max(1, $days))) ?></span>
  </div>
  <?php if ($avail > 0 && $days > 0): ?>
    <button type="submit" form="detail-add-form" class="btn btn-primary">+ Keranjang</button>
  <?php else: ?>
    <button type="button" disabled class="btn">Tidak Tersedia</button>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

