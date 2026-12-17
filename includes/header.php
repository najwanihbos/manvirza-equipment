<?php
/**
 * Header & Top Navigation Shell (Publik & Customer)
 * Variabel opsional sebelum require:
 *   $pageTitle (string)
 *   $activeNav (string: 'home'|'catalog'|'promotions'|'assistant'|'about'|'contact'|'account')
 *   $taskFlow (array|null: ['back_url'=>..., 'back_label'=>..., 'step'=>1|2, 'step1_done'=>bool])
 *   $bodyExtraClass (string)
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helper.php';

$pageTitle = $pageTitle ?? 'MANVIRZA Equipment — Sewa Peralatan Produksi & Sinema Yogyakarta';
$activeNav = $activeNav ?? '';
$taskFlow = $taskFlow ?? null;
$bodyExtraClass = $bodyExtraClass ?? '';
$u = current_user();
$cartQty = cart_count();
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css?v=2')) ?>">
</head>
<body class="<?= e($bodyExtraClass) ?>">
  <?php require __DIR__ . '/loading_screen.php'; ?>
  <a href="#main-content" class="sr-only skip-link">Langsung ke konten utama</a>

<?php if ($taskFlow !== null): ?>
  <!-- Task Flow Header (Sesuai desain Stitch Cart & Payment) -->
  <header class="site-header">
    <div class="site-header-inner">
      <div class="flex items-center gap-4">
        <a href="<?= e($taskFlow['back_url']) ?>" class="nav-link">
          <?= icon('arrow_back', 'w-5 h-5') ?>
          <span><?= e($taskFlow['back_label']) ?></span>
        </a>
        <span class="hidden-sm" style="height:20px;width:1px;background:var(--outline-variant);display:inline-block" aria-hidden="true"></span>
        <a href="<?= e(app_url()) ?>" aria-label="Beranda MANVIRZA">
          <img src="<?= e(app_url('assets/img/logo-blue.png')) ?>" alt="Manvirza Media Sinema" style="height:32px;width:auto;object-fit:contain">
        </a>
      </div>

      <ol aria-label="Tahap pemesanan" class="flex items-center gap-3 text-label-md" style="list-style:none;margin:0;padding:0">
        <li class="flex items-center gap-2" style="color:<?= !empty($taskFlow['step1_done']) ? 'var(--success)' : 'var(--brand-slate)' ?>">
          <?php if (!empty($taskFlow['step1_done'])): ?>
            <?= icon('check_circle', 'w-5 h-5') ?>
            <span>Pesanan Dibuat</span>
          <?php else: ?>
            <span class="font-mono text-mono-sm" style="width:24px;height:24px;border-radius:9999px;background:var(--tungsten-amber);color:#fff;display:inline-flex;align-items:center;justify-content:center">1</span>
            <span>Keranjang &amp; Data</span>
          <?php endif; ?>
        </li>
        <span aria-hidden="true" class="text-muted"><?= icon('chevron_right', 'w-4 h-4') ?></span>
        <li class="flex items-center gap-2" style="color:<?= ((int) ($taskFlow['step'] ?? 1) === 2) ? 'var(--brand-slate)' : 'var(--on-surface-variant)' ?>">
          <span class="font-mono text-mono-sm" style="width:24px;height:24px;border-radius:9999px;<?= ((int) ($taskFlow['step'] ?? 1) === 2) ? 'background:var(--tungsten-amber);color:#fff;' : 'border:1px solid var(--outline-variant);background:var(--surface-low);' ?>display:inline-flex;align-items:center;justify-content:center">2</span>
          <span>Pembayaran</span>
        </li>
      </ol>
    </div>
  </header>
<?php else: ?>
  <!-- Top Navigation Shell -->
  <header class="site-header">
    <div class="site-header-inner">
      <a href="<?= e(app_url()) ?>" class="flex items-center gap-3" aria-label="MANVIRZA Equipment Beranda">
        <img src="<?= e(app_url('assets/img/logo-blue.png')) ?>" alt="Manvirza Media Sinema" class="brand-logo-img">
      </a>

      <nav aria-label="Navigasi utama" class="nav-desktop">
        <a href="<?= e(app_url()) ?>" class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>" <?= $activeNav === 'home' ? 'aria-current="page"' : '' ?>>Beranda</a>
        <a href="<?= e(app_url('catalog.php')) ?>" class="nav-link <?= $activeNav === 'catalog' ? 'active' : '' ?>" <?= $activeNav === 'catalog' ? 'aria-current="page"' : '' ?>>Katalog Alat</a>
        <a href="<?= e(app_url('promotions.php')) ?>" class="nav-link <?= $activeNav === 'promotions' ? 'active' : '' ?>" <?= $activeNav === 'promotions' ? 'aria-current="page"' : '' ?>>Promo</a>
        <a href="<?= e(app_url('assistant.php')) ?>" class="nav-link nav-link-ai <?= $activeNav === 'assistant' ? 'active' : '' ?>" <?= $activeNav === 'assistant' ? 'aria-current="page"' : '' ?>>
          <?= icon('smart_toy', 'w-4 h-4') ?>
          <span>AI Assistant</span>
        </a>
        <a href="<?= e(app_url('about.php')) ?>" class="nav-link <?= $activeNav === 'about' ? 'active' : '' ?>" <?= $activeNav === 'about' ? 'aria-current="page"' : '' ?>>Tentang &amp; SOP</a>
        <a href="<?= e(app_url('contact.php')) ?>" class="nav-link <?= $activeNav === 'contact' ? 'active' : '' ?>" <?= $activeNav === 'contact' ? 'aria-current="page"' : '' ?>>Kontak</a>
      </nav>

      <div class="header-actions">
        <a href="<?= e(app_url('cart.php')) ?>" aria-label="Keranjang penyewaan, <?= $cartQty ?> item" class="cart-btn">
          <?= icon('shopping_bag', 'w-5 h-5') ?>
          <?php if ($cartQty > 0): ?>
            <span class="cart-badge" aria-live="polite"><?= $cartQty ?></span>
          <?php endif; ?>
        </a>

        <?php if ($u): ?>
          <?php if (is_internal_user()): ?>
            <a href="<?= e(app_url('admin/index.php')) ?>" class="btn btn-secondary btn-sm">
              <?= icon('dashboard', 'w-4 h-4') ?>
              <span>Konsol Admin</span>
            </a>
          <?php else: ?>
            <a href="<?= e(app_url('account/index.php')) ?>" class="btn btn-outline btn-sm" style="gap:8px">
              <span style="width:24px;height:24px;border-radius:9999px;background:var(--brand-slate);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:700">
                <?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?>
              </span>
              <span><?= e(explode(' ', $u['name'])[0]) ?></span>
            </a>
          <?php endif; ?>
        <?php else: ?>
          <a href="<?= e(app_url('login.php')) ?>" class="btn btn-secondary">Masuk</a>
        <?php endif; ?>

        <button id="mobile-menu-open" type="button" class="mobile-menu-btn" aria-label="Buka menu navigasi">
          <?= icon('menu', 'w-5 h-5') ?>
        </button>
      </div>
    </div>
  </header>

  <!-- Mobile Navigation Drawer -->
  <div id="mobile-drawer-backdrop" class="mobile-drawer-backdrop"></div>
  <aside id="mobile-drawer-panel" class="mobile-drawer-panel" aria-label="Menu navigasi mobile">
    <div class="flex items-center justify-between border-b" style="padding-bottom:12px">
      <img src="<?= e(app_url('assets/img/logo-blue.png')) ?>" alt="Manvirza" style="height:28px;width:auto">
      <button id="mobile-menu-close" type="button" class="mobile-menu-btn" aria-label="Tutup menu">
        <?= icon('close', 'w-5 h-5') ?>
      </button>
    </div>
    <nav class="flex flex-col gap-3">
      <a href="<?= e(app_url()) ?>" class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>">Beranda</a>
      <a href="<?= e(app_url('catalog.php')) ?>" class="nav-link <?= $activeNav === 'catalog' ? 'active' : '' ?>">Katalog Alat</a>
      <a href="<?= e(app_url('promotions.php')) ?>" class="nav-link <?= $activeNav === 'promotions' ? 'active' : '' ?>">Promo</a>
      <a href="<?= e(app_url('assistant.php')) ?>" class="nav-link nav-link-ai <?= $activeNav === 'assistant' ? 'active' : '' ?>">AI Assistant</a>
      <a href="<?= e(app_url('about.php')) ?>" class="nav-link <?= $activeNav === 'about' ? 'active' : '' ?>">Tentang &amp; SOP</a>
      <a href="<?= e(app_url('contact.php')) ?>" class="nav-link <?= $activeNav === 'contact' ? 'active' : '' ?>">Kontak</a>
      <a href="<?= e(app_url('cart.php')) ?>" class="nav-link">Keranjang (<?= $cartQty ?>)</a>
    </nav>
    <div class="border-t flex flex-col gap-2" style="margin-top:auto;padding-top:16px">
      <?php if ($u): ?>
        <div class="text-body-sm text-muted">Masuk sebagai <strong><?= e($u['name']) ?></strong></div>
        <?php if (is_internal_user()): ?>
          <a href="<?= e(app_url('admin/index.php')) ?>" class="btn btn-secondary btn-full">Konsol Admin</a>
        <?php else: ?>
          <a href="<?= e(app_url('account/index.php')) ?>" class="btn btn-secondary btn-full">Pesanan Saya</a>
        <?php endif; ?>
        <a href="<?= e(app_url('logout.php')) ?>" class="btn btn-outline btn-full">Keluar</a>
      <?php else: ?>
        <a href="<?= e(app_url('login.php')) ?>" class="btn btn-primary btn-full">Masuk / Daftar</a>
      <?php endif; ?>
    </div>
  </aside>
<?php endif; ?>

<?php if (!empty($flashes)): ?>
  <div class="toast-stack" aria-live="polite">
    <?php foreach ($flashes as $fl):
      $cls = match ($fl['type']) {
          'success' => 'alert-success',
          'error'   => 'alert-error',
          'warning' => 'alert-warning',
          default   => 'alert-info',
      };
    ?>
      <div class="alert <?= $cls ?> toast-item" role="status" data-auto-dismiss="true">
        <span><?= e($fl['message']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

