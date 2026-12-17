<?php
/**
 * About Us & Official SOP — Profil Manvirza Media Sinema & Syarat Ketentuan Pricelist Oct 2026
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helper.php';

$cs = company_settings();
$pageTitle = 'Tentang & SOP Penyewaan — MANVIRZA Equipment';
$activeNav = 'about';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="container-public py-8 flex flex-col gap-8">
  <section class="bg-brand-obsidian rounded-lg p-8 flex flex-col gap-3">
    <span class="text-label-md text-amber" style="text-transform:uppercase;letter-spacing:0.06em">Profil Resmi Mitra</span>
    <h1 class="text-headline-lg" style="margin:0;color:#fff"><?= e($cs['company_name'] ?? 'Manvirza Media Sinema') ?></h1>
    <p class="text-body-lg" style="margin:0;color:var(--dark-on-surface-variant);max-width:68ch">
      Rumah penyewaan peralatan produksi sinema, broadcast, lighting, dan audio profesional di Sleman, Daerah Istimewa Yogyakarta—melayani mahasiswa produksi media, kru film, hingga Production House.
    </p>
  </section>

  <section class="grid-2">
    <div class="card p-6 flex flex-col gap-3">
      <h2 class="text-headline-md text-brand-slate" style="margin:0">Syarat &amp; Ketentuan Sewa</h2>
      <ul class="text-body-md text-muted" style="margin:0;padding-left:20px;display:flex;flex-direction:column;gap:8px">
        <li>Wajib menyerahkan <strong>Jaminan Identitas</strong> asli (KTP / SIM / NPWP / Paspor).</li>
        <li>Alat dan penyewa wajib difoto saat serah terima di gudang Manvirza.</li>
        <li>Mengisi formulir pemesanan online dan menyetujui syarat ketentuan berlaku.</li>
        <li>Hitungan sewa berlaku harian pukul <span class="font-mono">00.00 – 23.59 WIB</span> per tanggal.</li>
        <li>Pengambilan alat paling awal pukul <span class="font-mono">15.00 WIB</span> (bila siap) dan paling lambat pukul <span class="font-mono">01.00 WIB</span>.</li>
        <li>Paket kamera set / lighting besar bertanda khusus wajib menggunakan <strong>Equipment Guard</strong> (<span class="font-mono">Rp 300.000 / hari</span>).</li>
      </ul>
    </div>

    <div class="card p-6 flex flex-col gap-3">
      <h2 class="text-headline-md text-brand-slate" style="margin:0">Ketentuan DP, Pembatalan &amp; Denda</h2>
      <ul class="text-body-md text-muted" style="margin:0;padding-left:20px;display:flex;flex-direction:column;gap:8px">
        <li><strong>DP 50%</strong> untuk mengunci booking (hangus apabila terjadi pembatalan sepihak). Pelunasan maksimal saat pengembalian alat.</li>
        <li>Pembatalan alat <span class="font-mono">H-7</span> dikenakan denda <span class="font-mono">25%</span>; pembatalan <span class="font-mono">Hari-H</span> dikenakan denda <span class="font-mono">50%</span> per item.</li>
        <li>Pembatalan invoice yang sudah terbit dikenakan denda <span class="font-mono">25%</span> (<span class="font-mono">100%</span> pada Hari-H).</li>
        <li><strong>Overtime Pengembalian:</strong> Terlambat 30 menit (<span class="font-mono">00.30 WIB</span>) denda <span class="font-mono">25%</span>; 2 jam (<span class="font-mono">02.00 WIB</span>) denda <span class="font-mono">50%</span>; 5 jam (<span class="font-mono">05.00 WIB</span>) denda <span class="font-mono">100%</span> total tagihan.</li>
        <li>Keterlambatan pelunasan pembayaran setelah pengembalian dikenakan denda <span class="font-mono">2% / hari</span>.</li>
        <li>Kerusakan alat di lokasi menjadi tanggung jawab penuh penyewa sesuai estimasi perbaikan / database MFED.</li>
      </ul>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

