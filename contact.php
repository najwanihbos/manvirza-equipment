<?php
/**
 * Contact & Location — Informasi Kontak & Lokasi Studio/Gudang Manvirza
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helper.php';

$cs = company_settings();
$pageTitle = 'Kontak & Lokasi — MANVIRZA Equipment';
$activeNav = 'contact';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="container-public py-8 flex flex-col gap-6">
  <div>
    <h1 class="text-headline-lg text-brand-slate" style="margin:0">Kontak &amp; Lokasi Pengambilan</h1>
    <p class="text-body-md text-muted mt-1" style="margin-bottom:0">Hubungi tim operasional Manvirza untuk konsultasi produksi, pengambilan armada, atau bantuan darurat.</p>
  </div>

  <div class="grid-2">
    <div class="card p-6 flex flex-col gap-4">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Alamat Studio &amp; Gudang</h2>
      <div>
        <span class="text-label-md text-secondary-link">Alamat Kantor Utama</span>
        <p class="text-body-md mt-1" style="margin-bottom:0"><?= e($cs['address_primary'] ?? '-') ?></p>
      </div>
      <div class="border-t" style="padding-top:12px">
        <span class="text-label-md text-secondary-link">Lokasi Pengambilan / Gudang</span>
        <p class="text-body-md mt-1" style="margin-bottom:0"><?= e($cs['address_warehouse'] ?? '-') ?></p>
      </div>
      <div class="border-t" style="padding-top:12px">
        <span class="text-label-md text-secondary-link">Jam Operasional</span>
        <p class="font-mono text-mono-sm mt-1" style="margin-bottom:0"><?= e($cs['operational_hours'] ?? '-') ?></p>
      </div>
    </div>

    <div class="card p-6 flex flex-col gap-4">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Saluran Resmi &amp; Rekening</h2>
      <div>
        <span class="text-label-md text-muted">WhatsApp / Telepon</span>
        <p class="font-mono text-title-lg text-brand-slate mt-1" style="margin-bottom:0"><?= e($cs['phone_whatsapp'] ?? '+62 815-3333-8083') ?></p>
      </div>
      <div>
        <span class="text-label-md text-muted">Media Sosial</span>
        <p class="text-body-md mt-1" style="margin:0">Instagram: <strong><?= e($cs['instagram'] ?? '@manvirzaequipment') ?></strong></p>
        <p class="text-body-md mt-1" style="margin:0">YouTube: <strong><?= e($cs['youtube'] ?? 'Manvirza Broadcast Indonesia') ?></strong></p>
      </div>
      <div class="border-t" style="padding-top:12px">
        <span class="text-label-md text-muted">Rekening Pembayaran Resmi</span>
        <p class="font-mono text-mono-md text-brand-slate mt-1" style="margin:0">
          <?= e($cs['bank_name'] ?? 'Bank BCA') ?> · <?= e($cs['bank_account_number'] ?? '8465-0921-4401') ?>
        </p>
        <p class="text-body-sm text-muted" style="margin:2px 0 0">a.n. <?= e($cs['bank_account_holder'] ?? 'PT Manvirza Media Sinema') ?></p>
      </div>
      <div class="flex gap-3 mt-2">
        <a href="https://wa.me/<?= e($cs['whatsapp_digits'] ?? '6281533338083') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success">
          <?= icon('chat', 'w-4 h-4') ?>
          <span>Chat WhatsApp</span>
        </a>
        <a href="<?= e(app_url('assistant.php')) ?>" class="btn btn-outline">Tanya AI Assistant</a>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

