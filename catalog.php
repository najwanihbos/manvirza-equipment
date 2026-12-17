<?php
/**
 * Equipment Catalog — Pencarian, Filter Kategori, Ketersediaan Tanggal, Pengurutan & Pagination
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helper.php';
require_once __DIR__ . '/modules/catalog/CatalogService.php';
require_once __DIR__ . '/modules/booking/BookingService.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_cart') {
    require_csrf();
    $eqId = (int) ($_POST['equipment_id'] ?? 0);
    $sDate = trim((string) ($_POST['start_date'] ?? ''));
    $eDate = trim((string) ($_POST['end_date'] ?? ''));
    $res = BookingService::addItem($eqId, 1, $sDate ?: null, $eDate ?: null);
    set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    $qs = $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '';
    header('Location: ' . app_url('catalog.php' . $qs));
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
$startDate = trim((string) ($_GET['start_date'] ?? date('Y-m-d', strtotime('+1 day'))));
$endDate = trim((string) ($_GET['end_date'] ?? date('Y-m-d', strtotime('+3 days'))));
$sort = trim((string) ($_GET['sort'] ?? 'relevant'));
$onlyAvail = isset($_GET['only_available']) ? (bool) $_GET['only_available'] : false;
$page = max(1, (int) ($_GET['page'] ?? 1));

$selectedCats = $_GET['cats'] ?? [];
if (!is_array($selectedCats)) {
    $selectedCats = [$selectedCats];
}
if (!empty($_GET['cat'])) {
    $selectedCats[] = (int) $_GET['cat'];
}
$selectedCats = array_values(array_unique(array_filter(array_map('intval', $selectedCats))));

$dateError = '';
if ($startDate !== '' && $endDate !== '' && rental_days($startDate, $endDate) <= 0) {
    $dateError = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
}

$categories = CatalogService::getCategoriesWithCount();
$result = CatalogService::searchCatalog([
    'q'              => $q,
    'categories'     => $selectedCats,
    'start_date'     => $dateError ? '' : $startDate,
    'end_date'       => $dateError ? '' : $endDate,
    'only_available' => $onlyAvail,
    'sort'           => $sort,
], $page, 9);

$pageTitle = 'Katalog Peralatan — MANVIRZA Equipment';
$activeNav = 'catalog';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="container-public py-8 flex flex-col gap-6">
  <!-- Header & Date-Range Availability Bar -->
  <section class="flex flex-col gap-4 border-b" style="padding-bottom:24px">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-headline-lg text-brand-slate" style="margin:0">Katalog Peralatan Produksi</h1>
        <p class="text-body-md text-muted mt-1" style="margin-bottom:0">
          Pilih rentang tanggal sewa untuk melihat sisa unit fisik yang tersedia pada jadwal syuting Anda.
        </p>
      </div>
      <span class="font-mono text-mono-sm text-muted">
        Menampilkan <?= count($result['items']) ?> dari <?= $result['total'] ?> peralatan
      </span>
    </div>

    <?php if ($dateError !== ''): ?>
      <div class="alert alert-error" role="alert"><?= e($dateError) ?></div>
    <?php endif; ?>

    <form action="<?= e(app_url('catalog.php')) ?>" method="get" class="card p-4" data-date-validate>
      <?php foreach ($selectedCats as $cid): ?>
        <input type="hidden" name="cats[]" value="<?= (int) $cid ?>">
      <?php endforeach; ?>
      <?php if ($onlyAvail): ?>
        <input type="hidden" name="only_available" value="1">
      <?php endif; ?>
      <div class="catalog-filter-grid">
        <label class="form-label">
          <span class="form-label-text">Kata Kunci Alat</span>
          <div class="input-with-icon">
            <span class="input-icon"><?= icon('search', 'w-4 h-4') ?></span>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari kamera, lensa, lighting..." class="input-control">
          </div>
        </label>
        <label class="form-label">
          <span class="form-label-text">Tanggal Mulai</span>
          <input type="date" name="start_date" value="<?= e($startDate) ?>" class="input-control font-mono">
        </label>
        <label class="form-label">
          <span class="form-label-text">Tanggal Selesai</span>
          <input type="date" name="end_date" value="<?= e($endDate) ?>" class="input-control font-mono">
        </label>
        <label class="form-label">
          <span class="form-label-text">Urutkan</span>
          <select name="sort" class="input-control">
            <option value="relevant" <?= $sort === 'relevant' ? 'selected' : '' ?>>Paling Relevan</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Harga Terendah</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Harga Tertinggi</option>
          </select>
        </label>
        <div>
          <button type="submit" class="btn btn-primary btn-full">Terapkan</button>
        </div>
      </div>
      <p class="date-range-error text-body-sm text-danger mt-2" style="display:none;margin-bottom:0"></p>
    </form>
  </section>

  <!-- 2-Column Catalog Layout -->
  <div class="catalog-layout">
    <!-- Sidebar Filter -->
    <aside aria-label="Filter katalog" class="card p-5 flex flex-col gap-5">
      <div class="flex items-center justify-between border-b" style="padding-bottom:12px">
        <h2 class="text-title-lg text-brand-slate" style="margin:0">Filter</h2>
        <a href="<?= e(app_url('catalog.php')) ?>" class="text-label-md text-secondary-link">Reset</a>
      </div>

      <form method="get" action="<?= e(app_url('catalog.php')) ?>" class="flex flex-col gap-5">
        <input type="hidden" name="q" value="<?= e($q) ?>">
        <input type="hidden" name="start_date" value="<?= e($startDate) ?>">
        <input type="hidden" name="end_date" value="<?= e($endDate) ?>">
        <input type="hidden" name="sort" value="<?= e($sort) ?>">

        <fieldset style="border:0;padding:0;margin:0" class="flex flex-col gap-2">
          <legend class="text-label-md mb-2">Kategori Peralatan</legend>
          <?php foreach ($categories as $cat):
            $checked = in_array((int) $cat['id'], $selectedCats, true);
          ?>
            <label class="flex items-center justify-between gap-2" style="cursor:pointer">
              <span class="flex items-center gap-2">
                <input type="checkbox" name="cats[]" value="<?= (int) $cat['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                <span class="text-body-sm"><?= e($cat['category_name']) ?></span>
              </span>
              <span class="font-mono text-mono-sm text-muted"><?= (int) $cat['equipment_count'] ?></span>
            </label>
          <?php endforeach; ?>
        </fieldset>

        <fieldset style="border:0;padding:16px 0 0;margin:0;border-top:1px solid var(--outline-variant)" class="flex flex-col gap-2">
          <legend class="text-label-md mb-2">Ketersediaan (<?= e(tanggal_id($startDate)) ?>)</legend>
          <label class="flex items-center gap-2" style="cursor:pointer">
            <input type="checkbox" name="only_available" value="1" <?= $onlyAvail ? 'checked' : '' ?>>
            <span class="text-body-sm">Hanya unit tersedia</span>
          </label>
        </fieldset>

        <button type="submit" class="btn btn-secondary btn-full">Terapkan Filter</button>
      </form>
    </aside>

    <!-- Main Product Grid -->
    <section class="flex flex-col gap-6">
      <?php if (empty($result['items'])): ?>
        <div class="card p-8 text-center flex flex-col items-center gap-3">
          <div class="text-muted"><?= icon('camera', 'w-8 h-8') ?></div>
          <h2 class="text-title-lg text-brand-slate" style="margin:0">Tidak ada alat yang cocok dengan filter atau jadwal ini</h2>
          <p class="text-body-sm text-muted" style="margin:0">Coba ubah kata kunci pencarian, kategori, atau pilih tanggal sewa lain.</p>
          <a href="<?= e(app_url('catalog.php')) ?>" class="btn btn-outline mt-2">Reset Filter</a>
        </div>
      <?php else: ?>
        <div class="grid-3">
          <?php foreach ($result['items'] as $item):
            $avail = (int) $item['available_units'];
            $imgSrc = $item['primary_image'] ? app_url($item['primary_image']) : app_url('assets/img/equipment/cam-fx3.svg');
            $detailUrl = app_url('equipment.php?id=' . (int) $item['id'] . '&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate));
          ?>
            <article class="card-equip">
              <a href="<?= e($detailUrl) ?>" class="card-equip-media">
                <img src="<?= e($imgSrc) ?>" alt="<?= e($item['name']) ?>" style="<?= $avail <= 0 ? 'opacity:0.65' : '' ?>">
                <div class="card-equip-badge">
                  <?php if ($avail > 1): ?>
                    <span role="status" class="status-badge badge-success"><span class="status-dot"></span><span>Tersedia (<?= $avail ?> unit)</span></span>
                  <?php elseif ($avail === 1): ?>
                    <span role="status" class="status-badge badge-warning"><span class="status-dot"></span><span>Sisa 1 unit</span></span>
                  <?php else: ?>
                    <span role="status" class="status-badge badge-error"><span class="status-dot"></span><span>Tidak Tersedia</span></span>
                  <?php endif; ?>
                </div>
              </a>
              <div class="card-equip-body">
                <div>
                  <span class="text-label-sm text-secondary-link" style="text-transform:uppercase"><?= e($item['category_name']) ?></span>
                  <h3 class="text-title-lg mt-1" style="margin-bottom:0">
                    <a href="<?= e($detailUrl) ?>"><?= e($item['name']) ?></a>
                  </h3>
                  <?php if ((int) $item['requires_guard'] === 1): ?>
                    <span class="text-label-sm text-amber" style="display:inline-block;margin-top:4px">*Wajib Equipment Guard</span>
                  <?php endif; ?>
                </div>
                <p class="font-mono text-mono-md text-brand-slate" style="margin:0;font-weight:600">
                  <?= e(rupiah($item['price_per_day'])) ?> <span class="text-body-sm text-muted" style="font-family:var(--font-body);font-weight:400">/ hari</span>
                </p>
                <div class="card-equip-footer">
                  <a href="<?= e($detailUrl) ?>" class="btn btn-outline btn-sm">Detail</a>
                  <?php if ($avail > 0): ?>
                    <form method="post" action="<?= e(app_url('catalog.php?' . http_build_query($_GET))) ?>" class="flex-1" data-prevent-double-submit>
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="add_cart">
                      <input type="hidden" name="equipment_id" value="<?= (int) $item['id'] ?>">
                      <input type="hidden" name="start_date" value="<?= e($startDate) ?>">
                      <input type="hidden" name="end_date" value="<?= e($endDate) ?>">
                      <button type="submit" class="btn btn-primary btn-sm btn-full" data-loading-text="Memproses...">
                        <span>+ Keranjang</span>
                      </button>
                    </form>
                  <?php else: ?>
                    <button type="button" disabled class="btn btn-sm flex-1">Tidak Tersedia</button>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($result['total_pages'] > 1): ?>
          <nav aria-label="Navigasi halaman katalog" class="flex items-center justify-center gap-2 mt-4">
            <?php for ($p = 1; $p <= $result['total_pages']; $p++):
              $params = $_GET;
              $params['page'] = $p;
              $pUrl = app_url('catalog.php?' . http_build_query($params));
            ?>
              <a href="<?= e($pUrl) ?>" class="btn btn-sm <?= $p === $result['page'] ? 'btn-secondary' : 'btn-outline' ?>">
                <?= $p ?>
              </a>
            <?php endfor; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

