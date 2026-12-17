<?php
/**
 * Helper Umum, Format Data, Icon SVG Lokal, Status Badge & Logika Ketersediaan
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Escape HTML aman untuk mencegah XSS
 */
function e(mixed $val): string
{
    return htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format Rupiah tanpa desimal (sesuai Design System: Rp 350.000)
 */
function rupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Format tanggal Bahasa Indonesia (contoh: 02 Des 2026)
 */
function tanggal_id(?string $dateStr, bool $withTime = false): string
{
    if (empty($dateStr)) {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $d = date('d', $ts);
    $m = $bulan[(int) date('n', $ts)] ?? date('M', $ts);
    $y = date('Y', $ts);
    $res = "{$d} {$m} {$y}";
    if ($withTime) {
        $res .= ' · ' . date('H:i', $ts) . ' WIB';
    }
    return $res;
}

/**
 * Ambil pengaturan profil perusahaan dari database
 */
function company_settings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $rows = db()->query('SELECT setting_key, setting_value FROM company_settings')->fetchAll();
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

/**
 * Hitung jumlah hari sewa minimal 1 hari (selisih tanggal mulai - selesai)
 */
function rental_days(string $startDate, string $endDate): int
{
    $s = strtotime($startDate);
    $e = strtotime($endDate);
    if ($s === false || $e === false || $e < $s) {
        return 0;
    }
    $diff = (int) round(($e - $s) / 86400);
    return max(1, $diff);
}

/**
 * Hitung sisa unit fisik yang tersedia untuk suatu alat pada periode tertentu.
 * Memperhitungkan unit berstatus tersedia/dipesan/sedang_disewa dikurangi booking bertumpuk pada rentang tanggal.
 */
function available_units_count(int $equipmentId, ?string $startDate = null, ?string $endDate = null, ?int $excludeBookingId = null): int
{
    // Total unit layak sewa (tidak rusak, tidak dalam perbaikan, tidak dalam pemeriksaan)
    $stmtTotal = db()->prepare(
        'SELECT COUNT(*) FROM equipment_units
         WHERE equipment_id = ?
           AND availability_status IN ("tersedia", "dipesan", "sedang_disewa")'
    );
    $stmtTotal->execute([$equipmentId]);
    $totalOperational = (int) $stmtTotal->fetchColumn();

    if ($totalOperational <= 0) {
        return 0;
    }

    // Jika tanpa filter tanggal, hitung unit berstatus 'tersedia' saat ini
    if (empty($startDate) || empty($endDate)) {
        $stmtNow = db()->prepare(
            'SELECT COUNT(*) FROM equipment_units WHERE equipment_id = ? AND availability_status = "tersedia"'
        );
        $stmtNow->execute([$equipmentId]);
        return (int) $stmtNow->fetchColumn();
    }

    // Hitung unit yang sudah terkunci oleh booking aktif pada tanggal bertumpuk
    // Interval bertumpuk: b.start_date < $endDate AND b.end_date > $startDate (atau sama jika 1 hari)
    $sql = 'SELECT COALESCE(SUM(bd.quantity), 0)
            FROM booking_details bd
            JOIN bookings b ON b.id = bd.booking_id
            WHERE bd.equipment_id = ?
              AND b.status IN ("menunggu_pembayaran", "menunggu_verifikasi", "siap_diambil", "sedang_disewa", "terlambat")
              AND (
                  (b.start_date <= ? AND b.end_date >= ?)
                  AND NOT (b.end_date = ? AND ? > ?)
                  AND NOT (b.start_date = ? AND ? > ?)
              )';
    // Simplifikasi interval sewa berbasis tanggal inklusif/eksklusif:
    // Untuk rental harian, sewa 05-07 Des (2 hari) berbenturan jika ada sewa pada 05-06 atau 06-08,
    // namun sewa selesai 05 Des masih boleh diambil sore jika tanggal mulai 05 Des? Agar aman & nol bentrok:
    // Dua rentang [s1, e1] dan [s2, e2] bentrok jika s1 < e2 AND e1 > s2 (atau s1 == s2 saat durasi 1 hari)
    $sql = 'SELECT COALESCE(SUM(bd.quantity), 0)
            FROM booking_details bd
            JOIN bookings b ON b.id = bd.booking_id
            WHERE bd.equipment_id = ?
              AND b.status IN ("menunggu_pembayaran", "menunggu_verifikasi", "siap_diambil", "sedang_disewa", "terlambat")
              AND (b.start_date < ? AND b.end_date > ?)';

    $params = [$equipmentId, $endDate, $startDate];
    if ($startDate === $endDate) {
        $sql = 'SELECT COALESCE(SUM(bd.quantity), 0)
                FROM booking_details bd
                JOIN bookings b ON b.id = bd.booking_id
                WHERE bd.equipment_id = ?
                  AND b.status IN ("menunggu_pembayaran", "menunggu_verifikasi", "siap_diambil", "sedang_disewa", "terlambat")
                  AND (b.start_date <= ? AND b.end_date >= ?)';
        $params = [$equipmentId, $endDate, $startDate];
    }

    if ($excludeBookingId !== null) {
        $sql .= ' AND b.id != ?';
        $params[] = $excludeBookingId;
    }

    $stmtBooked = db()->prepare($sql);
    $stmtBooked->execute($params);
    $bookedQty = (int) $stmtBooked->fetchColumn();

    return max(0, $totalOperational - $bookedQty);
}

/**
 * Jumlah item di keranjang session saat ini
 */
function cart_count(): int
{
    $items = $_SESSION['cart']['items'] ?? [];
    $total = 0;
    foreach ($items as $qty) {
        $total += (int) $qty;
    }
    return $total;
}

/**
 * Catat aktivitas unit fisik ke inventory_logs (Audit Trail PRD)
 */
function log_inventory(int $unitId, ?int $userId, string $activity, string $notes = ''): void
{
    $stmt = db()->prepare(
        'INSERT INTO inventory_logs (equipment_unit_id, user_id, activity, activity_date, notes)
         VALUES (?, ?, ?, NOW(), ?)'
    );
    $stmt->execute([$unitId, $userId, $activity, $notes]);
}

/**
 * Validasi upload file (gambar atau bukti transfer) - Edge Case #20
 * Mengembalikan ['ok' => true, 'path' => 'assets/uploads/...'] atau ['ok' => false, 'error' => '...']
 */
function handle_upload(array $file, string $targetDir, string $relativePrefix, array $allowedExts = ['jpg', 'jpeg', 'png', 'pdf']): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Silakan pilih file terlebih dahulu.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Terjadi kesalahan saat mengunggah file (kode: ' . (int) $file['error'] . ').'];
    }
    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Ukuran file melebihi batas maksimal 2 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'Format file tidak didukung. Gunakan format: ' . strtoupper(implode(', ', $allowedExts)) . '.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'pdf'  => ['application/pdf'],
    ];

    $validMimes = $allowedMimes[$ext] ?? [];
    if (!in_array($mime, $validMimes, true)) {
        return ['ok' => false, 'error' => 'Isi file tidak sesuai dengan ekstensi (' . e($mime) . ').'];
    }

    $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    $relativePath = rtrim($relativePrefix, '/') . '/' . $filename;

    // Jika berjalan di Vercel dengan BLOB_READ_WRITE_TOKEN, simpan ke Vercel Blob agar persisten
    $blobToken = function_exists('app_env') ? (string) app_env('BLOB_READ_WRITE_TOKEN', '') : '';
    if ($blobToken !== '') {
        $blobUrl = upload_to_vercel_blob($file['tmp_name'], $relativePath, $mime, $blobToken);
        if ($blobUrl !== null) {
            return [
                'ok'   => true,
                'path' => $blobUrl,
            ];
        }
        return ['ok' => false, 'error' => 'Gagal mengunggah file ke Vercel Blob Storage.'];
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }

    $destPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file unggahan ke server.'];
    }

    return [
        'ok'   => true,
        'path' => $relativePath,
    ];
}

/**
 * Mengunggah file biner ke Vercel Blob REST API menggunakan BLOB_READ_WRITE_TOKEN.
 */
function upload_to_vercel_blob(string $tmpPath, string $blobPath, string $mime, string $token): ?string
{
    $body = @file_get_contents($tmpPath);
    if ($body === false) {
        return null;
    }

    $encodedPath = implode('/', array_map('rawurlencode', explode('/', ltrim($blobPath, '/'))));
    $endpoint = 'https://blob.vercel-storage.com/' . $encodedPath;

    $headers = [
        'Authorization: Bearer ' . $token,
        'x-api-version: 7',
        'x-content-type: ' . $mime,
        'x-vercel-blob-access: public',
        'Content-Type: ' . $mime,
    ];

    $ctx = stream_context_create([
        'http' => [
            'method'        => 'PUT',
            'header'        => implode("\r\n", $headers) . "\r\n",
            'content'       => $body,
            'ignore_errors' => true,
            'timeout'       => 20,
        ],
    ]);

    $response = @file_get_contents($endpoint, false, $ctx);
    if ($response === false) {
        error_log('Vercel Blob upload failed: empty HTTP response');
        return null;
    }

    $data = json_decode($response, true);
    if (!is_array($data) || empty($data['url'])) {
        error_log('Vercel Blob upload failed: ' . $response);
        return null;
    }

    return (string) $data['url'];
}

/**
 * Renderer StatusBadge Baku (Design Brief Prinsip 3: warna semantik + indikator + label teks baku)
 */
function status_badge(string $status, string $domain = 'booking'): string
{
    $maps = [
        'booking' => [
            'menunggu_pembayaran'  => ['Belum Dibayar', 'badge-warning'],
            'menunggu_verifikasi'  => ['Menunggu Verifikasi', 'badge-warning'],
            'siap_diambil'         => ['Siap Diambil', 'badge-success'],
            'sedang_disewa'        => ['Sedang Disewa', 'badge-info'],
            'terlambat'            => ['Terlambat', 'badge-error'],
            'selesai'              => ['Selesai', 'badge-success'],
            'dibatalkan'           => ['Dibatalkan', 'badge-neutral'],
        ],
        'payment' => [
            'belum_dibayar'        => ['Belum Dibayar', 'badge-warning'],
            'menunggu_verifikasi'  => ['Menunggu Verifikasi', 'badge-warning'],
            'berhasil'             => ['Berhasil', 'badge-success'],
            'gagal'                => ['Gagal', 'badge-error'],
            'dikembalikan'         => ['Dikembalikan / Refund', 'badge-neutral'],
        ],
        'inventory' => [
            'tersedia'             => ['Tersedia', 'badge-success'],
            'dipesan'              => ['Dipesan', 'badge-warning'],
            'sedang_disewa'        => ['Sedang Disewa', 'badge-info'],
            'dalam_pemeriksaan'    => ['Dalam Pemeriksaan', 'badge-warning'],
            'rusak'                => ['Rusak', 'badge-error'],
            'dalam_perbaikan'      => ['Dalam Perbaikan', 'badge-info'],
        ],
        'maintenance' => [
            'antrean'              => ['Antrean', 'badge-warning'],
            'dalam_pemeriksaan'    => ['Dalam Pemeriksaan', 'badge-warning'],
            'dalam_perbaikan'      => ['Dalam Perbaikan', 'badge-info'],
            'selesai'              => ['Selesai', 'badge-success'],
            'rusak_permanen'       => ['Rusak Permanen', 'badge-error'],
        ],
    ];

    $entry = $maps[$domain][$status] ?? [ucwords(str_replace('_', ' ', $status)), 'badge-neutral'];
    [$label, $cls] = $entry;

    return '<span role="status" class="status-badge ' . $cls . '">'
        . '<span class="status-dot" aria-hidden="true"></span>'
        . '<span>' . e($label) . '</span>'
        . '</span>';
}

/**
 * Icon SVG lokal (pengganti Material Symbols agar tampil instan 100% offline)
 */
function icon(string $name, string $class = 'w-5 h-5'): string
{
    $paths = [
        'videocam'           => '<path d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>',
        'camera'             => '<path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/>',
        'wb_incandescent'    => '<path d="M9 18h6M10 22h4M15.09 14c.18-.98.65-1.74 1.41-2.5A4.65 4.65 0 0018 8 6 6 0 006 8c0 1 .23 2.23 1.5 3.5A4.61 4.61 0 018.91 14"/>',
        'mic'                => '<path d="M12 1a3 3 0 00-3 3v8a3 3 0 006 0V4a3 3 0 00-3-3z"/><path d="M19 10v2a7 7 0 01-14 0v-2M12 19v4M8 23h8"/>',
        'photo_camera_front' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M7 5l2-2h6l2 2"/>',
        'monitor'            => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'flight'             => '<path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 00-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>',
        'bolt'               => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'shopping_bag'       => '<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/>',
        'add_shopping_cart'  => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/><path d="M12 9v4M10 11h4"/>',
        'smart_toy'          => '<rect x="3" y="8" width="18" height="12" rx="3"/><path d="M12 2v6M8 14h.01M16 14h.01M9 17h6"/>',
        'search'             => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'verified'           => '<path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'local_offer'        => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
        'arrow_forward'      => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'arrow_back'         => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'date_range'         => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'receipt_long'       => '<path d="M4 2v20l3-2 3 2 3-2 3 2 3-2V2l-3 2-3-2-3 2-3-2-3 2z"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="12" x2="16" y2="12"/>',
        'inventory_2'        => '<path d="M21 8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16Z"/><path d="M3.27 6.96L12 12.01l8.73-5.05M12 22.08V12"/>',
        'task_alt'           => '<circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/>',
        'check_circle'       => '<circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/>',
        'chat'               => '<path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>',
        'delete'             => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/>',
        'chevron_right'      => '<polyline points="9 18 15 12 9 6"/>',
        'content_copy'       => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/>',
        'cloud_upload'       => '<path d="M16 16l-4-4-4 4M12 12v9"/><path d="M20.39 18.39A5 5 0 0018 9h-1.26A8 8 0 103 16.3"/>',
        'hourglass_top'      => '<path d="M6 2h12v6l-6 4 6 4v6H6v-6l6-4-6-4V2z"/>',
        'dashboard'          => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'payments'           => '<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>',
        'qr_code_2'          => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM17 17h4v4h-4z"/>',
        'build'              => '<path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>',
        'bar_chart'          => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'warning'            => '<path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'receipt'            => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'menu'               => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'tune'               => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'send'               => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'close'              => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'logout'             => '<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'person'             => '<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'settings'           => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/>',
        'shield'             => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'add'                => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'edit'               => '<path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'visibility'         => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'print'              => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'menu_book'          => '<path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z"/><path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z"/>',
        'history'            => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'group'              => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>',
    ];

    $d = $paths[$name] ?? '<circle cx="12" cy="12" r="9"/>';
    return '<svg class="' . e($class) . ' shrink-0 inline-block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

