<?php
/**
 * Serah Terima Keluar & Pengembalian Alat — Konsol Gudang MANVIRZA
 * Mengikat asset_code unit fisik, jaminan identitas, hitung otomatis keterlambatan (25%/50%/100%),
 * dan otomatis membuat tiket maintenance jika kondisi bermasalah.
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$u = require_permission('rentals.manage');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    if ($action === 'handover_out') {
        $guaranteeType = trim((string) ($_POST['identity_guarantee_type'] ?? 'KTP'));
        $guaranteeNote = trim((string) ($_POST['identity_guarantee_note'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $selectedUnits = $_POST['unit_ids'] ?? [];

        if ($guaranteeNote === '') {
            set_flash('error', 'Catatan jaminan identitas (mis. KTP a.n. Penyewa) wajib diisi.');
            header('Location: ' . app_url('admin/rentals.php'));
            exit;
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $bStmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? LIMIT 1');
            $bStmt->execute([$bookingId]);
            $bk = $bStmt->fetch();
            if (!$bk) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }

            $expectedReturn = $bk['end_date'] . ' 23:59:00';
            $pdo->prepare(
                'INSERT INTO rental_records (booking_id, staff_id, pickup_date, expected_return_date, identity_guarantee_type, identity_guarantee_note, status, notes)
                 VALUES (?, ?, NOW(), ?, ?, ?, "dipinjam", ?)'
            )->execute([$bookingId, (int) $u['id'], $expectedReturn, $guaranteeType, $guaranteeNote, $notes]);

            $pdo->prepare('UPDATE bookings SET status = "sedang_disewa" WHERE id = ?')->execute([$bookingId]);

            // Alokasi & ubah status unit fisik menjadi sedang_disewa
            foreach ($selectedUnits as $detailId => $unitId) {
                $detailId = (int) $detailId;
                $unitId = (int) $unitId;
                if ($detailId > 0 && $unitId > 0) {
                    $chk = $pdo->prepare('SELECT id FROM booking_unit_allocations WHERE booking_detail_id = ? AND equipment_unit_id = ?');
                    $chk->execute([$detailId, $unitId]);
                    if (!$chk->fetch()) {
                        $pdo->prepare('INSERT INTO booking_unit_allocations (booking_detail_id, equipment_unit_id) VALUES (?, ?)')->execute([$detailId, $unitId]);
                    }
                    $pdo->prepare('UPDATE equipment_units SET availability_status = "sedang_disewa" WHERE id = ?')->execute([$unitId]);
                    log_inventory($unitId, (int) $u['id'], 'Serah Terima Keluar', 'Diserahkan untuk booking ' . $bk['booking_code']);
                }
            }

            $pdo->commit();
            set_flash('success', 'Serah terima alat keluar untuk ' . $bk['booking_code'] . ' berhasil dicatat.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Gagal mencatat serah terima: ' . $e->getMessage());
        }
        header('Location: ' . app_url('admin/rentals.php'));
        exit;
    }

    if ($action === 'return_in') {
        $rentalId = (int) ($_POST['rental_id'] ?? 0);
        $lateTier = trim((string) ($_POST['late_tier'] ?? 'tepat_waktu'));
        $conditionSummary = ($_POST['condition_summary'] ?? 'baik') === 'bermasalah' ? 'bermasalah' : 'baik';
        $conditionNotes = trim((string) ($_POST['condition_notes'] ?? ''));

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $rStmt = $pdo->prepare(
                'SELECT rr.*, b.id AS b_id, b.booking_code, b.total_price
                 FROM rental_records rr
                 JOIN bookings b ON b.id = rr.booking_id
                 WHERE rr.id = ? LIMIT 1'
            );
            $rStmt->execute([$rentalId]);
            $rec = $rStmt->fetch();
            if (!$rec) {
                throw new RuntimeException('Data peminjaman tidak ditemukan.');
            }

            $totalTagihan = (float) $rec['total_price'];
            $lateFee = match ($lateTier) {
                'terlambat_30m'     => round($totalTagihan * 0.25),
                'terlambat_2j'      => round($totalTagihan * 0.50),
                'terlambat_5j_plus' => round($totalTagihan * 1.00),
                default             => 0.0,
            };
            $isLate = $lateTier !== 'tepat_waktu' ? 1 : 0;

            $pdo->prepare(
                'INSERT INTO return_records (rental_id, staff_id, actual_return_date, is_late, late_tier, late_fee, condition_summary, condition_notes)
                 VALUES (?, ?, NOW(), ?, ?, ?, ?, ?)'
            )->execute([$rentalId, (int) $u['id'], $isLate, $lateTier, $lateFee, $conditionSummary, $conditionNotes]);

            $pdo->prepare('UPDATE rental_records SET status = "dikembalikan" WHERE id = ?')->execute([$rentalId]);
            $pdo->prepare('UPDATE bookings SET status = "selesai" WHERE id = ?')->execute([(int) $rec['b_id']]);

            // Update status seluruh unit terkait
            $uStmt = $pdo->prepare(
                'SELECT eu.id FROM booking_unit_allocations bua
                 JOIN booking_details bd ON bd.id = bua.booking_detail_id
                 JOIN equipment_units eu ON eu.id = bua.equipment_unit_id
                 WHERE bd.booking_id = ?'
            );
            $uStmt->execute([(int) $rec['b_id']]);
            $unitIds = $uStmt->fetchAll(PDO::FETCH_COLUMN);

            foreach ($unitIds as $unitId) {
                $unitId = (int) $unitId;
                if ($conditionSummary === 'bermasalah') {
                    $pdo->prepare('UPDATE equipment_units SET availability_status = "dalam_pemeriksaan", condition_status = "rusak_ringan" WHERE id = ?')->execute([$unitId]);
                    $pdo->prepare('INSERT INTO maintenance (equipment_unit_id, reported_by, issue_description, repair_status) VALUES (?, ?, ?, "dalam_pemeriksaan")')
                        ->execute([$unitId, (int) $u['id'], 'Laporan pengembalian (' . $rec['booking_code'] . '): ' . ($conditionNotes ?: 'Perlu pengecekan teknisi.')]);
                    log_inventory($unitId, (int) $u['id'], 'Pengembalian Bermasalah', 'Masuk antrean pemeriksaan teknisi: ' . $conditionNotes);
                } else {
                    $pdo->prepare('UPDATE equipment_units SET availability_status = "tersedia" WHERE id = ?')->execute([$unitId]);
                    log_inventory($unitId, (int) $u['id'], 'Pengembalian Baik', 'Unit kembali lengkap & siap sewa untuk ' . $rec['booking_code']);
                }
            }

            $pdo->commit();
            set_flash('success', 'Pengembalian alat dicatat. Denda keterlambatan: ' . rupiah($lateFee));
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Gagal mencatat pengembalian: ' . $e->getMessage());
        }
        header('Location: ' . app_url('admin/rentals.php'));
        exit;
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$readyStmt = db()->prepare(
    'SELECT b.* FROM bookings b WHERE b.status = "siap_diambil" ' . ($q !== '' ? 'AND b.booking_code LIKE ?' : '') . ' ORDER BY b.start_date ASC'
);
$readyStmt->execute($q !== '' ? ['%' . $q . '%'] : []);
$readyBookings = $readyStmt->fetchAll();

foreach ($readyBookings as &$rb) {
    $dStmt = db()->prepare('SELECT bd.*, e.name AS eq_name FROM booking_details bd JOIN equipment e ON e.id = bd.equipment_id WHERE bd.booking_id = ?');
    $dStmt->execute([(int) $rb['id']]);
    $rb['details'] = $dStmt->fetchAll();
    foreach ($rb['details'] as &$d) {
        $uStmt = db()->prepare('SELECT id, asset_code, condition_status FROM equipment_units WHERE equipment_id = ? AND availability_status IN ("tersedia","dipesan") ORDER BY asset_code ASC');
        $uStmt->execute([(int) $d['equipment_id']]);
        $d['units'] = $uStmt->fetchAll();
    }
    unset($d);
}
unset($rb);

$activeStmt = db()->prepare(
    'SELECT rr.*, b.booking_code, b.customer_name, b.customer_phone, b.start_date, b.end_date, b.total_price, b.status AS booking_status,
     (SELECT GROUP_CONCAT(eu.asset_code SEPARATOR ", ") FROM booking_details bd JOIN booking_unit_allocations bua ON bua.booking_detail_id = bd.id JOIN equipment_units eu ON eu.id = bua.equipment_unit_id WHERE bd.booking_id = b.id) AS asset_codes
     FROM rental_records rr
     JOIN bookings b ON b.id = rr.booking_id
     WHERE rr.status IN ("dipinjam", "terlambat") ' . ($q !== '' ? 'AND b.booking_code LIKE ?' : '') . '
     ORDER BY rr.expected_return_date ASC'
);
$activeStmt->execute($q !== '' ? ['%' . $q . '%'] : []);
$activeRentals = $activeStmt->fetchAll();

render_admin_header('Serah Terima & Pengembalian', 'rentals', 'Operasional Gudang: Serah Terima & Kembali', 'Catat alat keluar dengan pengikatan asset_code dan inspeksi pengembalian.', $q);
?>

<div class="grid-2">
  <!-- Siap Diambil (Serah Terima Keluar) -->
  <section class="flex flex-col gap-4">
    <h2 class="text-title-lg text-brand-slate" style="margin:0">Siap Diambil (<?= count($readyBookings) ?>)</h2>
    <?php if (empty($readyBookings)): ?>
      <div class="card p-6 text-muted">Tidak ada pesanan berstatus Siap Diambil.</div>
    <?php else: ?>
      <?php foreach ($readyBookings as $rb): ?>
        <article class="card p-5 flex flex-col gap-4">
          <div class="flex items-center justify-between">
            <div>
              <span class="font-mono text-title-lg text-brand-slate"><?= e($rb['booking_code']) ?></span>
              <p class="text-body-sm text-muted" style="margin:2px 0 0"><?= e($rb['customer_name']) ?> · <?= e(tanggal_id($rb['start_date'])) ?> – <?= e(tanggal_id($rb['end_date'])) ?></p>
            </div>
            <?= status_badge($rb['status'], 'booking') ?>
          </div>

          <form method="post" class="flex flex-col gap-3" data-prevent-double-submit>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="handover_out">
            <input type="hidden" name="booking_id" value="<?= (int) $rb['id'] ?>">

            <?php foreach ($rb['details'] as $d): ?>
              <label class="form-label">
                <span class="form-label-text">Pilih Unit Fisik: <?= e($d['eq_name']) ?> (<?= (int) $d['quantity'] ?>x)</span>
                <select name="unit_ids[<?= (int) $d['id'] ?>]" required class="input-control font-mono">
                  <?php foreach ($d['units'] as $un): ?>
                    <option value="<?= (int) $un['id'] ?>"><?= e($un['asset_code']) ?> (<?= e($un['condition_status']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </label>
            <?php endforeach; ?>

            <div class="grid-2" style="gap:10px">
              <label class="form-label">
                <span class="form-label-text">Jaminan Identitas</span>
                <select name="identity_guarantee_type" class="input-control">
                  <option value="KTP">KTP</option>
                  <option value="SIM">SIM</option>
                  <option value="NPWP">NPWP</option>
                  <option value="Paspor">Paspor</option>
                </select>
              </label>
              <label class="form-label">
                <span class="form-label-text">Nomor / Nama pada Identitas</span>
                <input type="text" name="identity_guarantee_note" required placeholder="Mis. KTP a.n. <?= e($rb['customer_name']) ?>" class="input-control">
              </label>
            </div>

            <label class="form-label">
              <span class="form-label-text">Catatan Kondisi Keluar</span>
              <input type="text" name="notes" placeholder="Semua unit normal & telah difoto bersama penyewa" class="input-control">
            </label>

            <button type="submit" class="btn btn-primary btn-full" data-loading-text="Menyimpan...">Konfirmasi Alat Keluar</button>
          </form>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <!-- Sedang Disewa / Terlambat (Catat Pengembalian) -->
  <section class="flex flex-col gap-4">
    <h2 class="text-title-lg text-brand-slate" style="margin:0">Sedang Disewa &amp; Terlambat (<?= count($activeRentals) ?>)</h2>
    <?php if (empty($activeRentals)): ?>
      <div class="card p-6 text-muted">Tidak ada peralatan yang sedang keluar.</div>
    <?php else: ?>
      <?php foreach ($activeRentals as $ar): ?>
        <article class="card p-5 flex flex-col gap-4" style="<?= $ar['booking_status'] === 'terlambat' ? 'border-color:var(--error);background:rgba(255,218,214,0.16)' : '' ?>">
          <div class="flex items-center justify-between">
            <div>
              <span class="font-mono text-title-lg text-brand-slate"><?= e($ar['booking_code']) ?></span>
              <p class="text-body-sm text-muted" style="margin:2px 0 0">
                <?= e($ar['customer_name']) ?> · Unit: <span class="font-mono"><?= e($ar['asset_codes'] ?: '-') ?></span>
              </p>
              <p class="font-mono text-mono-sm text-muted" style="margin:2px 0 0">
                Batas Kembali: <?= e(tanggal_id($ar['expected_return_date'], true)) ?>
              </p>
            </div>
            <?= status_badge($ar['booking_status'], 'booking') ?>
          </div>

          <form method="post" class="flex flex-col gap-3" data-prevent-double-submit>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="return_in">
            <input type="hidden" name="rental_id" value="<?= (int) $ar['id'] ?>">

            <div class="grid-2" style="gap:10px">
              <label class="form-label">
                <span class="form-label-text">Status Keterlambatan (Pricelist Hal. 51)</span>
                <select name="late_tier" class="input-control">
                  <option value="tepat_waktu">Tepat Waktu (Denda Rp 0)</option>
                  <option value="terlambat_30m">Telat 30 Menit / 00.30 WIB (25%)</option>
                  <option value="terlambat_2j">Telat 2 Jam / 02.00 WIB (50%)</option>
                  <option value="terlambat_5j_plus">Telat &ge; 5 Jam / 05.00 WIB (100%)</option>
                </select>
              </label>
              <label class="form-label">
                <span class="form-label-text">Kondisi Alat Saat Kembali</span>
                <select name="condition_summary" class="input-control">
                  <option value="baik">Baik &amp; Lengkap (Kembali ke Tersedia)</option>
                  <option value="bermasalah">Bermasalah / Rusak (Kirim ke Teknisi)</option>
                </select>
              </label>
            </div>

            <label class="form-label">
              <span class="form-label-text">Catatan Pemeriksaan Pengembalian</span>
              <input type="text" name="condition_notes" placeholder="Contoh: Lengkap normal / Port HDMI longgar..." class="input-control">
            </label>

            <button type="submit" class="btn btn-secondary btn-full" data-loading-text="Memproses Pengembalian...">Catat Pengembalian &amp; Perbarui Stok</button>
          </form>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</div>

<?php render_admin_footer(); ?>
