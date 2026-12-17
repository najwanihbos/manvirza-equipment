<?php
/**
 * Layanan Keranjang, Kalkulasi Biaya, DP 50%, Guard Fee & Pembuatan Pesanan Atomik
 */
require_once __DIR__ . '/../../includes/helper.php';

class BookingService
{
    public static function getCart(): array
    {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [
                'start_date' => date('Y-m-d', strtotime('+1 day')),
                'end_date'   => date('Y-m-d', strtotime('+3 days')),
                'items'      => [],
            ];
        }
        return $_SESSION['cart'];
    }

    public static function setCartDates(string $startDate, string $endDate): void
    {
        self::getCart();
        $_SESSION['cart']['start_date'] = $startDate;
        $_SESSION['cart']['end_date'] = $endDate;
    }

    public static function addItem(int $equipmentId, int $qty, ?string $startDate = null, ?string $endDate = null): array
    {
        self::getCart();
        if ($startDate && $endDate) {
            if (rental_days($startDate, $endDate) <= 0) {
                return ['ok' => false, 'error' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'];
            }
            $_SESSION['cart']['start_date'] = $startDate;
            $_SESSION['cart']['end_date'] = $endDate;
        }

        $sDate = $_SESSION['cart']['start_date'];
        $eDate = $_SESSION['cart']['end_date'];

        $stmt = db()->prepare('SELECT id, name, status, is_coming_soon FROM equipment WHERE id = ? LIMIT 1');
        $stmt->execute([$equipmentId]);
        $eq = $stmt->fetch();
        if (!$eq || $eq['status'] !== 'aktif' || (int) $eq['is_coming_soon'] === 1) {
            return ['ok' => false, 'error' => 'Peralatan tidak tersedia untuk disewa saat ini.'];
        }

        $currentQty = (int) ($_SESSION['cart']['items'][$equipmentId] ?? 0);
        $newQty = max(1, $currentQty + $qty);
        $avail = available_units_count($equipmentId, $sDate, $eDate);

        if ($avail <= 0) {
            return ['ok' => false, 'error' => 'Maaf, unit ' . $eq['name'] . ' tidak tersedia pada tanggal yang dipilih.'];
        }
        if ($newQty > $avail) {
            return ['ok' => false, 'error' => 'Jumlah pesanan melebihi stok tersedia (' . $avail . ' unit) pada jadwal ini.'];
        }

        $_SESSION['cart']['items'][$equipmentId] = $newQty;
        return ['ok' => true, 'message' => $eq['name'] . ' ditambahkan ke keranjang.'];
    }

    public static function updateQty(int $equipmentId, int $qty): array
    {
        self::getCart();
        if ($qty <= 0) {
            unset($_SESSION['cart']['items'][$equipmentId]);
            return ['ok' => true];
        }
        $sDate = $_SESSION['cart']['start_date'];
        $eDate = $_SESSION['cart']['end_date'];
        $avail = available_units_count($equipmentId, $sDate, $eDate);
        if ($qty > $avail) {
            return ['ok' => false, 'error' => 'Stok tidak mencukupi. Maksimal ' . $avail . ' unit tersedia pada periode ini.'];
        }
        $_SESSION['cart']['items'][$equipmentId] = $qty;
        return ['ok' => true];
    }

    public static function removeItem(int $equipmentId): void
    {
        self::getCart();
        unset($_SESSION['cart']['items'][$equipmentId]);
    }

    /**
     * Hitung detail isi keranjang + validasi ketersediaan + kalkulasi promo & Guard Fee
     */
    public static function evaluateCart(?string $promoCode = null, bool $addGuardManual = false): array
    {
        $cart = self::getCart();
        $startDate = $cart['start_date'];
        $endDate = $cart['end_date'];
        $days = rental_days($startDate, $endDate);
        $items = $cart['items'] ?? [];

        $detailedItems = [];
        $subtotal = 0.0;
        $requiresGuard = false;
        $allAvailable = true;

        if (!empty($items)) {
            $ids = array_keys($items);
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $stmt = db()->prepare(
                "SELECT e.*, c.category_name,
                 (SELECT image_path FROM equipment_images ei WHERE ei.equipment_id = e.id AND ei.is_primary = 1 ORDER BY ei.sort_order ASC LIMIT 1) AS primary_image
                 FROM equipment e
                 JOIN categories c ON c.id = e.category_id
                 WHERE e.id IN ($ph)"
            );
            $stmt->execute($ids);
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[(int) $r['id']] = $r;
            }

            foreach ($items as $eqId => $qty) {
                $eqId = (int) $eqId;
                $qty = (int) $qty;
                if (!isset($rows[$eqId])) {
                    continue;
                }
                $eq = $rows[$eqId];
                $avail = $days > 0 ? available_units_count($eqId, $startDate, $endDate) : 0;
                $isOk = ($avail >= $qty && $qty > 0);
                if (!$isOk) {
                    $allAvailable = false;
                }
                if ((int) $eq['requires_guard'] === 1) {
                    $requiresGuard = true;
                }
                $lineTotal = (float) $eq['price_per_day'] * $qty * max(1, $days);
                $subtotal += $lineTotal;

                $detailedItems[] = [
                    'equipment'       => $eq,
                    'qty'             => $qty,
                    'available_units' => $avail,
                    'is_available'    => $isOk,
                    'line_total'      => $lineTotal,
                ];
            }
        }

        // Cek promo aktif (berdasarkan kode promo pilihan atau promo otomatis terbaik)
        $promotion = null;
        $discountAmount = 0.0;
        $today = date('Y-m-d');
        if ($promoCode !== null && trim($promoCode) !== '') {
            $pStmt = db()->prepare(
                'SELECT * FROM promotions
                 WHERE promo_code = ? AND status = "aktif" AND start_date <= ? AND end_date >= ? AND min_days <= ?
                 LIMIT 1'
            );
            $pStmt->execute([strtoupper(trim($promoCode)), $today, $today, max(1, $days)]);
            $promotion = $pStmt->fetch() ?: null;
        }
        if ($promotion) {
            $discountAmount = round($subtotal * ((float) $promotion['discount_percent'] / 100));
        }

        $guardFee = ($requiresGuard || $addGuardManual) ? (GUARD_FEE_PER_DAY * max(1, $days)) : 0.0;
        $totalPrice = max(0.0, $subtotal - $discountAmount + $guardFee);

        return [
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'days'            => $days,
            'items'           => $detailedItems,
            'all_available'   => $allAvailable,
            'requires_guard'  => $requiresGuard,
            'guard_fee'       => $guardFee,
            'promotion'       => $promotion,
            'discount_amount' => $discountAmount,
            'subtotal'        => $subtotal,
            'total_price'     => $totalPrice,
            'dp_amount'       => round($totalPrice * (DP_PERCENT / 100)),
        ];
    }

    /**
     * Buat pesanan secara atomik dengan transaction lock mencegah double booking (Edge Case #7 & #19)
     */
    public static function createBooking(int $userId, array $input): array
    {
        $customerName = trim((string) ($input['customer_name'] ?? ''));
        $customerPhone = trim((string) ($input['customer_phone'] ?? ''));
        $notes = trim((string) ($input['notes'] ?? ''));
        $paymentPlan = ($input['payment_plan'] ?? 'full') === 'dp_50' ? 'dp_50' : 'full';
        $promoCode = trim((string) ($input['promo_code'] ?? ''));
        $addGuard = !empty($input['add_guard']);
        $agreeTerms = !empty($input['agree_terms']);

        if ($customerName === '' || $customerPhone === '') {
            return ['ok' => false, 'error' => 'Nama penyewa dan nomor WhatsApp wajib diisi.'];
        }
        if (!$agreeTerms) {
            return ['ok' => false, 'error' => 'Anda wajib menyetujui Syarat & Ketentuan penyewaan Manvirza.'];
        }

        $eval = self::evaluateCart($promoCode ?: null, $addGuard);
        if (empty($eval['items'])) {
            return ['ok' => false, 'error' => 'Keranjang penyewaan Anda masih kosong.'];
        }
        if ($eval['days'] <= 0) {
            return ['ok' => false, 'error' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'];
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Re-check ketersediaan di dalam transaksi dengan row lock
            foreach ($eval['items'] as $row) {
                $eqId = (int) $row['equipment']['id'];
                $qty = (int) $row['qty'];

                // Lock unit-unit milik peralatan ini agar transaksi paralel menunggu
                $lockStmt = $pdo->prepare('SELECT id FROM equipment_units WHERE equipment_id = ? FOR UPDATE');
                $lockStmt->execute([$eqId]);

                $availNow = available_units_count($eqId, $eval['start_date'], $eval['end_date']);
                if ($availNow < $qty) {
                    $pdo->rollBack();
                    return [
                        'ok'    => false,
                        'error' => 'Stok alat "' . $row['equipment']['name'] . '" baru saja terkunci pesanan lain (tersisa ' . $availNow . ' unit).',
                    ];
                }
            }

            // Generate booking_code unik MVZ-YYYYMMDD-XXX
            $prefix = 'MVZ-' . date('Ymd') . '-';
            $seqStmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE booking_code LIKE ?');
            $seqStmt->execute([$prefix . '%']);
            $seq = (int) $seqStmt->fetchColumn() + 1;
            $bookingCode = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT) . '-' . random_int(10, 99);
            // Format bersih tetap MVZ-YYYYMMDD-XXX jika unik
            $cleanCode = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $chk = $pdo->prepare('SELECT id FROM bookings WHERE booking_code = ?');
            $chk->execute([$cleanCode]);
            if (!$chk->fetch()) {
                $bookingCode = $cleanCode;
            }

            $bStmt = $pdo->prepare(
                'INSERT INTO bookings (booking_code, user_id, customer_name, customer_phone, start_date, end_date, duration_days, subtotal, discount_amount, guard_fee, total_price, payment_plan, promotion_id, notes, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "menunggu_pembayaran")'
            );
            $bStmt->execute([
                $bookingCode,
                $userId,
                $customerName,
                $customerPhone,
                $eval['start_date'],
                $eval['end_date'],
                $eval['days'],
                $eval['subtotal'],
                $eval['discount_amount'],
                $eval['guard_fee'],
                $eval['total_price'],
                $paymentPlan,
                $eval['promotion']['id'] ?? null,
                $notes,
            ]);
            $bookingId = (int) $pdo->lastInsertId();

            $bdStmt = $pdo->prepare(
                'INSERT INTO booking_details (booking_id, equipment_id, quantity, rental_price, subtotal)
                 VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($eval['items'] as $row) {
                $bdStmt->execute([
                    $bookingId,
                    (int) $row['equipment']['id'],
                    (int) $row['qty'],
                    (float) $row['equipment']['price_per_day'],
                    (float) $row['line_total'],
                ]);
            }

            // Buat tagihan pembayaran awal (DP 50% atau Full 100%)
            $amountDue = $paymentPlan === 'dp_50' ? $eval['dp_amount'] : $eval['total_price'];
            $payType = $paymentPlan === 'dp_50' ? 'dp' : 'full';
            $pStmt = $pdo->prepare(
                'INSERT INTO payments (booking_id, payment_method, payment_type, amount, payment_status)
                 VALUES (?, "Transfer Bank BCA", ?, ?, "belum_dibayar")'
            );
            $pStmt->execute([$bookingId, $payType, $amountDue]);

            $pdo->commit();

            // Kosongkan keranjang setelah berhasil
            $_SESSION['cart']['items'] = [];

            return ['ok' => true, 'booking_code' => $bookingCode, 'booking_id' => $bookingId];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Booking failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Gagal memproses pesanan ke database. Silakan coba lagi.'];
        }
    }
}

