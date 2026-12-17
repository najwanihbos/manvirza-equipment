<?php
/**
 * Pengaturan Profil Perusahaan — Khusus Administrator (FR-14)
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$u = require_permission('settings.manage');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $fields = [
        'company_name', 'brand_name', 'address_primary', 'address_warehouse',
        'phone_whatsapp', 'whatsapp_digits', 'instagram', 'youtube',
        'bank_name', 'bank_account_number', 'bank_account_holder', 'operational_hours'
    ];
    $stmt = db()->prepare('INSERT INTO company_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    foreach ($fields as $k) {
        $stmt->execute([$k, trim((string) ($_POST[$k] ?? ''))]);
    }
    set_flash('success', 'Pengaturan profil perusahaan berhasil disimpan.');
    header('Location: ' . app_url('admin/settings.php'));
    exit;
}

$cs = company_settings();
render_admin_header('Pengaturan Profil', 'settings', 'Pengaturan Profil Resmi Manvirza', 'Perbarui kontak, alamat studio/gudang, jam operasional, dan rekening transfer.');
?>

<section class="card p-6" style="max-width:760px">
  <form method="post" class="flex flex-col gap-4">
    <?= csrf_field() ?>
    <div class="grid-2">
      <label class="form-label">
        <span class="form-label-text">Nama Perusahaan</span>
        <input type="text" name="company_name" value="<?= e($cs['company_name'] ?? '') ?>" class="input-control">
      </label>
      <label class="form-label">
        <span class="form-label-text">Nama Brand</span>
        <input type="text" name="brand_name" value="<?= e($cs['brand_name'] ?? '') ?>" class="input-control">
      </label>
    </div>

    <label class="form-label">
      <span class="form-label-text">Alamat Utama (Footer &amp; Profil)</span>
      <input type="text" name="address_primary" value="<?= e($cs['address_primary'] ?? '') ?>" class="input-control">
    </label>

    <label class="form-label">
      <span class="form-label-text">Alamat Gudang / Pengambilan</span>
      <input type="text" name="address_warehouse" value="<?= e($cs['address_warehouse'] ?? '') ?>" class="input-control">
    </label>

    <div class="grid-2">
      <label class="form-label">
        <span class="form-label-text">Nomor Telepon / WhatsApp</span>
        <input type="text" name="phone_whatsapp" value="<?= e($cs['phone_whatsapp'] ?? '') ?>" class="input-control font-mono">
      </label>
      <label class="form-label">
        <span class="form-label-text">Digit WhatsApp (wa.me)</span>
        <input type="text" name="whatsapp_digits" value="<?= e($cs['whatsapp_digits'] ?? '') ?>" class="input-control font-mono">
      </label>
    </div>

    <div class="grid-2">
      <label class="form-label">
        <span class="form-label-text">Instagram</span>
        <input type="text" name="instagram" value="<?= e($cs['instagram'] ?? '') ?>" class="input-control">
      </label>
      <label class="form-label">
        <span class="form-label-text">YouTube</span>
        <input type="text" name="youtube" value="<?= e($cs['youtube'] ?? '') ?>" class="input-control">
      </label>
    </div>

    <div class="grid-3">
      <label class="form-label">
        <span class="form-label-text">Nama Bank</span>
        <input type="text" name="bank_name" value="<?= e($cs['bank_name'] ?? '') ?>" class="input-control">
      </label>
      <label class="form-label">
        <span class="form-label-text">Nomor Rekening</span>
        <input type="text" name="bank_account_number" value="<?= e($cs['bank_account_number'] ?? '') ?>" class="input-control font-mono">
      </label>
      <label class="form-label">
        <span class="form-label-text">Atas Nama</span>
        <input type="text" name="bank_account_holder" value="<?= e($cs['bank_account_holder'] ?? '') ?>" class="input-control">
      </label>
    </div>

    <label class="form-label">
      <span class="form-label-text">Jam Operasional</span>
      <input type="text" name="operational_hours" value="<?= e($cs['operational_hours'] ?? '') ?>" class="input-control">
    </label>

    <button type="submit" class="btn btn-primary" style="width:fit-content">Simpan Pengaturan</button>
  </form>
</section>

<?php render_admin_footer(); ?>
