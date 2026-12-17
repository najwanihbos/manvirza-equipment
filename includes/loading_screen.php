<?php
/**
 * Loading Screen Global MANVIRZA Equipment (Logo Resmi + Tungsten Spinner)
 * Ditampilkan di seluruh halaman publik, pelanggan, autentikasi, dan konsol admin.
 */
?>
<noscript><style>#mvz-page-loader{display:none!important}</style></noscript>
<div id="mvz-page-loader" class="mvz-page-loader is-visible" role="status" aria-live="polite" aria-label="Memuat halaman MANVIRZA Equipment">
  <div class="mvz-loader-card">
    <img src="<?= e(app_url('assets/img/logo-grey.png')) ?>" alt="Manvirza Media Sinema" class="mvz-loader-logo" loading="eager" decoding="sync">
    <div class="mvz-loader-status">
      <progress aria-label="Memuat halaman" class="mvz-loader-spinner"></progress>
      <span class="mvz-loader-text">MEMUAT HALAMAN...</span>
    </div>
  </div>
</div>
