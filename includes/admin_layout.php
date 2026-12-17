<?php
/**
 * Layout Shell Konsol Operasional Internal (/admin/*)
 * Menampilkan sidebar kiri Deep Cinema Slate (#1E2E3A) modular berdasarkan role_permissions.
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helper.php';

function render_admin_header(string $pageTitle, string $activeMenu, string $headerTitle, string $headerSubtitle, string $searchQuery = ''): array
{
    $u = require_permission('admin.access');

    // Hitung badge antrean dinamis
    $pendingPayments = (int) db()->query('SELECT COUNT(*) FROM payments WHERE payment_status = "menunggu_verifikasi"')->fetchColumn();
    $pendingMaintenance = (int) db()->query('SELECT COUNT(*) FROM maintenance WHERE repair_status IN ("antrean","dalam_pemeriksaan","dalam_perbaikan")')->fetchColumn();
    $flashes = get_flashes();
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — Konsol MANVIRZA</title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css?v=2')) ?>">
</head>
<body>
  <?php require __DIR__ . '/loading_screen.php'; ?>
  <a href="#main-content" class="sr-only skip-link">Langsung ke konten utama</a>

  <div class="admin-shell">
    <!-- Left Sidebar (RBAC Modular Console) -->
    <aside aria-label="Menu konsol operasional" class="admin-sidebar">
      <div class="p-4 flex items-center justify-between" style="border-bottom:1px solid var(--dark-outline-variant)">
        <a href="<?= e(app_url('admin/index.php')) ?>" class="flex items-center gap-2">
          <img src="<?= e(app_url('assets/img/logo-grey.png')) ?>" alt="Manvirza Media Sinema" style="height:30px;width:auto;object-fit:contain">
        </a>
        <button id="admin-sidebar-toggle" type="button" class="mobile-menu-btn" aria-label="Buka menu konsol" style="background:var(--brand-obsidian);border-color:var(--dark-outline-variant);color:#fff;width:36px;height:36px">
          <?= icon('menu', 'w-5 h-5') ?>
        </button>
      </div>

      <nav id="admin-sidebar-nav" class="admin-sidebar-nav">
        <a href="<?= e(app_url('admin/index.php')) ?>" class="admin-nav-item <?= $activeMenu === 'overview' ? 'active' : '' ?>">
          <span class="flex items-center gap-3"><?= icon('dashboard', 'w-5 h-5') ?><span>Overview &amp; Antrean</span></span>
        </a>

        <?php if (has_permission('payments.view')): ?>
          <a href="<?= e(app_url('admin/payments.php')) ?>" class="admin-nav-item <?= $activeMenu === 'payments' ? 'active' : '' ?>">
            <span class="flex items-center gap-3"><?= icon('payments', 'w-5 h-5') ?><span>Verifikasi Bayar</span></span>
            <?php if ($pendingPayments > 0): ?>
              <span class="font-mono text-mono-sm" style="background:var(--tungsten-amber);color:#fff;padding:2px 8px;border-radius:9999px"><?= $pendingPayments ?></span>
            <?php endif; ?>
          </a>
        <?php endif; ?>

        <?php if (has_permission('bookings.view')): ?>
          <a href="<?= e(app_url('admin/bookings.php')) ?>" class="admin-nav-item <?= $activeMenu === 'bookings' ? 'active' : '' ?>">
            <span class="flex items-center gap-3"><?= icon('receipt_long', 'w-5 h-5') ?><span>Semua Pemesanan</span></span>
          </a>
        <?php endif; ?>

        <?php if (has_permission('rentals.manage')): ?>
          <a href="<?= e(app_url('admin/rentals.php')) ?>" class="admin-nav-item <?= $activeMenu === 'rentals' ? 'active' : '' ?>">
            <span class="flex items-center gap-3"><?= icon('inventory_2', 'w-5 h-5') ?><span>Serah Terima &amp; Kembali</span></span>
          </a>
        <?php endif; ?>

        <?php if (has_permission('catalog.view')): ?>
          <a href="<?= e(app_url('admin/catalog.php')) ?>" class="admin-nav-item <?= $activeMenu === 'catalog' ? 'active' : '' ?>">
            <span class="flex items-center gap-3"><?= icon('videocam', 'w-5 h-5') ?><span>Katalog &amp; Kategori</span></span>
          </a>
        <?php endif; ?>

        <?php if (has_permission('inventory.view')): ?>
          <a href="<?= e(app_url('admin/inventory.php')) ?>" class="admin-nav-item <?= $activeMenu === 'inventory' ? 'active' : '' ?>">
            <span class="flex items-center gap-3"><?= icon('qr_code_2', 'w-5 h-5') ?><span>Inventaris Fisik</span></span>
          </a>
        <?php endif; ?>

        <?php if (has_permission('maintenance.view')): ?>
          <a href="<?= e(app_url('admin/maintenance.php')) ?>" class="admin-nav-item <?= $activeMenu === 'maintenance' ? 'active' : '' ?>">
            <span class="flex items-center gap-3"><?= icon('build', 'w-5 h-5') ?><span>Inspeksi Teknisi</span></span>
            <?php if ($pendingMaintenance > 0): ?>
              <span class="font-mono text-mono-sm" style="background:var(--info);color:#fff;padding:2px 8px;border-radius:9999px"><?= $pendingMaintenance ?></span>
            <?php endif; ?>
          </a>
        <?php endif; ?>

        <?php if (has_permission('promotions.manage')): ?>
          <a href="<?= e(app_url('admin/promotions.php')) ?>" class="admin-nav-item <?= $activeMenu === 'promotions' ? 'active' : '' ?>">
            <span class="flex items-center gap-3"><?= icon('local_offer', 'w-5 h-5') ?><span>Promosi</span></span>
          </a>
        <?php endif; ?>

        <?php if (has_permission('kb.manage')): ?>
          <a href="<?= e(app_url('admin/knowledge-base.php')) ?>" class="admin-nav-item <?= $activeMenu === 'kb' ? 'active' : '' ?>">
            <span class="flex items-center gap-3"><?= icon('menu_book', 'w-5 h-5') ?><span>Knowledge Base AI</span></span>
          </a>
        <?php endif; ?>

        <?php if (has_permission('reports.view')): ?>
          <a href="<?= e(app_url('admin/reports.php')) ?>" class="admin-nav-item <?= $activeMenu === 'reports' ? 'active' : '' ?>">
            <span class="flex items-center gap-3"><?= icon('bar_chart', 'w-5 h-5') ?><span>Laporan</span></span>
          </a>
        <?php endif; ?>

        <?php if (has_permission('users.manage')): ?>
          <a href="<?= e(app_url('admin/users.php')) ?>" class="admin-nav-item <?= $activeMenu === 'users' ? 'active' : '' ?>">
            <span class="flex items-center gap-3"><?= icon('group', 'w-5 h-5') ?><span>Pengguna &amp; Role</span></span>
          </a>
        <?php endif; ?>

        <?php if (has_permission('settings.manage')): ?>
          <a href="<?= e(app_url('admin/settings.php')) ?>" class="admin-nav-item <?= $activeMenu === 'settings' ? 'active' : '' ?>">
            <span class="flex items-center gap-3"><?= icon('settings', 'w-5 h-5') ?><span>Pengaturan Profil</span></span>
          </a>
        <?php endif; ?>

        <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--dark-outline-variant);display:flex;flex-direction:column;gap:4px">
          <a href="<?= e(app_url()) ?>" class="admin-nav-item">
            <span class="flex items-center gap-3"><?= icon('visibility', 'w-4 h-4') ?><span>Lihat Halaman Publik</span></span>
          </a>
          <a href="<?= e(app_url('logout.php')) ?>" class="admin-nav-item">
            <span class="flex items-center gap-3"><?= icon('logout', 'w-4 h-4') ?><span>Keluar</span></span>
          </a>
        </div>
      </nav>

      <div class="p-4 flex items-center gap-3" style="border-top:1px solid var(--dark-outline-variant)">
        <div class="font-headline text-label-lg" style="width:36px;height:36px;border-radius:9999px;background:var(--brand-obsidian);color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0">
          <?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?>
        </div>
        <div class="min-w-0">
          <p class="text-label-md truncate" style="margin:0;color:#fff"><?= e($u['name']) ?></p>
          <p class="text-label-sm truncate" style="margin:0;color:var(--light-on-primary-container)"><?= e($u['role_name']) ?></p>
        </div>
      </div>
    </aside>

    <!-- Main Fluid Workspace -->
    <div class="admin-main">
      <header class="admin-topbar">
        <div>
          <h1 class="font-headline text-headline-md text-brand-slate" style="margin:0"><?= e($headerTitle) ?></h1>
          <p class="text-body-sm text-muted" style="margin:2px 0 0"><?= e($headerSubtitle) ?></p>
        </div>
        <form action="<?= e(app_url('admin/index.php')) ?>" method="get" class="input-with-icon no-print" style="width:270px;max-width:100%">
          <span class="input-icon"><?= icon('search', 'w-4 h-4') ?></span>
          <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Cari kode booking / asset_code..." class="input-control">
        </form>
      </header>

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

      <main id="main-content" class="p-6 flex flex-col gap-6">
    <?php
    return $u;
}

function render_admin_footer(): void
{
    ?>
      </main>
    </div>
  </div>
  <script src="<?= e(app_url('assets/js/app.js?v=2')) ?>"></script>
</body>
</html>
    <?php
}

