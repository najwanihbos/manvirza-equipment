<?php
/**
 * Official Footer MANVIRZA Equipment (Cinema Obsidian)
 */
$cs = company_settings();
?>
  <footer id="kontak" class="site-footer">
    <div class="footer-grid">
      <div class="flex flex-col gap-4">
        <img src="<?= e(app_url('assets/img/logo-grey.png')) ?>" alt="Manvirza Media Sinema" style="height:40px;width:auto;object-fit:contain;align-self:flex-start">
        <p class="text-body-sm" style="color:var(--dark-on-surface-variant);max-width:46ch;margin:0">
          <?= e($cs['address_primary'] ?? 'Jl. Srikandi No. 9, Kragilan, Sinduadi, Kec. Mlati, Kabupaten Sleman, D.I. Yogyakarta 55597') ?>
        </p>
        <p class="text-mono-sm font-mono" style="color:var(--dark-on-surface-variant);margin:0">
          <?= e($cs['operational_hours'] ?? 'Pengambilan 15.00 – 01.00 WIB') ?>
        </p>
      </div>

      <div class="flex flex-col gap-2">
        <h3 class="text-label-lg" style="color:var(--dark-on-surface);margin:0 0 4px">Layanan</h3>
        <a href="<?= e(app_url('catalog.php')) ?>" class="text-body-sm" style="color:var(--dark-on-surface-variant)">Katalog Peralatan</a>
        <a href="<?= e(app_url('promotions.php')) ?>" class="text-body-sm" style="color:var(--dark-on-surface-variant)">Informasi Promo</a>
        <a href="<?= e(app_url('assistant.php')) ?>" class="text-body-sm" style="color:var(--dark-on-surface-variant)">AI Assistant &amp; SOP</a>
        <a href="<?= e(app_url('about.php')) ?>" class="text-body-sm" style="color:var(--dark-on-surface-variant)">Tentang &amp; Syarat Sewa</a>
      </div>

      <div class="flex flex-col gap-2">
        <h3 class="text-label-lg" style="color:var(--dark-on-surface);margin:0 0 4px">Kontak Resmi</h3>
        <p class="font-mono text-mono-sm" style="color:var(--dark-on-surface-variant);margin:0">
          WhatsApp: <?= e($cs['phone_whatsapp'] ?? '+62 815-3333-8083') ?>
        </p>
        <p class="text-body-sm" style="color:var(--dark-on-surface-variant);margin:0">
          Instagram: <?= e($cs['instagram'] ?? '@manvirzaequipment') ?>
        </p>
        <p class="text-body-sm" style="color:var(--dark-on-surface-variant);margin:0">
          YouTube: <?= e($cs['youtube'] ?? 'Manvirza Broadcast Indonesia') ?>
        </p>
      </div>
    </div>
  </footer>

  <script src="<?= e(app_url('assets/js/app.js?v=2')) ?>"></script>
</body>
</html>

