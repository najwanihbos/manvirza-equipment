<?php
/**
 * Manvirza AI Service — Asisten Digital Berbasis Gemini Interactions API + Knowledge Base Resmi Manvirza
 * Memenuhi FR-67 s/d FR-75: menjawab akurat dari KB & katalog real-time, anti-halusinasi,
 * fallback otomatis ke mesin lokal bila API gagal, serta eskalasi WhatsApp Manvirza.
 */
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

class AssistantService
{
    public static function isApiConfigured(): bool
    {
        return function_exists('app_env') && trim((string) app_env('GEMINI_API_KEY', '')) !== '';
    }

    public static function getOrCreateConversation(?int $userId): int
    {
        if (!empty($_SESSION['ai_conv_id'])) {
            $convId = (int) $_SESSION['ai_conv_id'];
            $chk = db()->prepare('SELECT id FROM ai_conversations WHERE id = ?');
            $chk->execute([$convId]);
            if ($chk->fetch()) {
                return $convId;
            }
        }

        $token = session_id() ?: bin2hex(random_bytes(16));
        $stmt = db()->prepare('INSERT INTO ai_conversations (user_id, session_token) VALUES (?, ?)');
        $stmt->execute([$userId, $token]);
        $convId = (int) db()->lastInsertId();
        $_SESSION['ai_conv_id'] = $convId;
        return $convId;
    }

    public static function getMessages(int $conversationId): array
    {
        $stmt = db()->prepare(
            'SELECT m.*, e.name AS eq_name, e.price_per_day AS eq_price, e.slug AS eq_slug
             FROM ai_messages m
             LEFT JOIN equipment e ON e.id = m.referenced_equipment_id
             WHERE m.conversation_id = ?
             ORDER BY m.id ASC'
        );
        $stmt->execute([$conversationId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            if (!empty($r['referenced_equipment_id'])) {
                $r['eq_available'] = available_units_count((int) $r['referenced_equipment_id']);
            }
        }
        return $rows;
    }

    public static function ask(int $conversationId, string $question): array
    {
        $question = trim($question);
        if ($question === '') {
            return ['ok' => false, 'error' => 'Silakan tuliskan pertanyaan terlebih dahulu.'];
        }

        // Simpan pesan pengguna
        $insUser = db()->prepare('INSERT INTO ai_messages (conversation_id, sender, message) VALUES (?, "user", ?)');
        $insUser->execute([$conversationId, $question]);

        // Gunakan Gemini Interactions API jika GEMINI_API_KEY tersedia, fallback ke KB lokal bila gagal
        $result = null;
        if (self::isApiConfigured()) {
            try {
                $result = self::askGemini($conversationId, $question);
            } catch (Throwable $e) {
                error_log('Manvirza AI askGemini exception: ' . $e->getMessage());
                $result = null;
            }
        }

        if ($result === null) {
            $result = self::searchKnowledgeAndCatalog($question);
        }

        $insAi = db()->prepare(
            'INSERT INTO ai_messages (conversation_id, sender, message, referenced_equipment_id, source_doc, is_fallback)
             VALUES (?, "assistant", ?, ?, ?, ?)'
        );
        $insAi->execute([
            $conversationId,
            $result['answer'],
            $result['equipment_id'],
            $result['source_doc'],
            $result['is_fallback'] ? 1 : 0,
        ]);

        return ['ok' => true];
    }

    private static function askGemini(int $conversationId, string $question): ?array
    {
        $apiKey = trim((string) app_env('GEMINI_API_KEY', ''));
        if ($apiKey === '') {
            return null;
        }
        $model = trim((string) app_env('GEMINI_MODEL', 'gemini-3.5-flash-lite')) ?: 'gemini-3.5-flash-lite';

        // 1. Kumpulkan katalog real-time (1 query tanpa N+1)
        $eqRows = db()->query(
            'SELECT e.id, e.name, e.subtitle, e.price_per_day, e.requires_guard, e.included_items, e.description,
                    c.category_name, COUNT(eu.id) AS avail_units
             FROM equipment e
             JOIN categories c ON c.id = e.category_id
             LEFT JOIN equipment_units eu ON eu.equipment_id = e.id AND eu.availability_status = "tersedia"
             WHERE e.status = "aktif"
             GROUP BY e.id, e.name, e.subtitle, e.price_per_day, e.requires_guard, e.included_items, e.description, c.category_name
             ORDER BY e.id ASC'
        )->fetchAll();

        $validEqIds = [];
        $catalogLines = [];
        foreach ($eqRows as $eq) {
            $eqId = (int) $eq['id'];
            $validEqIds[$eqId] = true;
            $guard = ((int) $eq['requires_guard'] === 1) ? 'Wajib Equipment Guard Rp 300.000/hari' : 'Tanpa Guard';
            $inc = trim((string) ($eq['included_items'] ?: $eq['description']));
            $catalogLines[] = sprintf(
                '[id=%d] %s (%s) | Tarif: %s/hari | Tersedia: %d unit | %s | Kelengkapan: %s',
                $eqId,
                $eq['name'],
                $eq['category_name'],
                rupiah($eq['price_per_day']),
                (int) $eq['avail_units'],
                $guard,
                $inc
            );
        }

        // 2. Kumpulkan dokumen Knowledge Base resmi
        $kbSql = is_internal_user()
            ? 'SELECT document_name, category, content FROM knowledge_base WHERE indexed_status = "indexed" ORDER BY id ASC'
            : 'SELECT document_name, category, content FROM knowledge_base WHERE indexed_status = "indexed" AND access_status = "public" ORDER BY id ASC';
        $kbLines = [];
        foreach (db()->query($kbSql)->fetchAll() as $doc) {
            $kbLines[] = sprintf('- [%s | %s]: %s', $doc['document_name'], $doc['category'], $doc['content']);
        }

        // 3. Promo aktif saat ini
        $promoStmt = db()->query(
            'SELECT promo_code, title, discount_percent, min_days, target_segment, end_date
             FROM promotions
             WHERE status = "aktif" AND start_date <= CURDATE() AND end_date >= CURDATE()
             ORDER BY id ASC'
        );
        $promoLines = [];
        foreach ($promoStmt->fetchAll() as $p) {
            $codeText = !empty($p['promo_code']) ? ('Kode ' . $p['promo_code']) : 'Otomatis';
            $promoLines[] = sprintf(
                '- %s (%s): diskon %s%%, segmen %s, min %d hari, berlaku s/d %s',
                $p['title'],
                $codeText,
                rtrim(rtrim(number_format((float) $p['discount_percent'], 2, '.', ''), '0'), '.'),
                $p['target_segment'],
                (int) $p['min_days'],
                $p['end_date']
            );
        }

        // 4. Profil perusahaan & riwayat singkat percakapan
        $cs = company_settings();
        $historyStmt = db()->prepare(
            'SELECT sender, message FROM ai_messages WHERE conversation_id = ? ORDER BY id DESC LIMIT 7'
        );
        $historyStmt->execute([$conversationId]);
        $historyRows = array_reverse($historyStmt->fetchAll());
        $historyLines = [];
        foreach ($historyRows as $h) {
            $roleLabel = $h['sender'] === 'user' ? 'Pengguna' : 'Manvirza AI';
            $historyLines[] = $roleLabel . ': ' . $h['message'];
        }

        $systemInstruction = implode("\n", [
            'Kamu adalah Manvirza AI, asisten digital resmi platform penyewaan peralatan produksi & sinema MANVIRZA Equipment (Manvirza Media Sinema, Sleman, Yogyakarta).',
            'ATURAN KETAT ANTI-HALUSINASI:',
            '1. Jawab HANYA menggunakan data resmi di bawah ini (Katalog Alat Real-Time, Knowledge Base, Promo Aktif, dan Profil Resmi).',
            '2. Jangan pernah mengarang harga, stok, alamat, jadwal khusus, diskon di luar promo aktif, syarat pembayaran kredit/hutang, atau kebijakan yang tidak tertulis.',
            '3. Jika pertanyaan berada di luar data resmi (mis. minta antar ke lokasi khusus di luar jam operasional, negosiasi khusus, kredit/utang, atau topik di luar Manvirza), set is_fallback=true, equipment_id=null, source_doc=null, lalu sampaikan dengan sopan agar menghubungi tim operasional Manvirza via WhatsApp.',
            '4. Jawab dalam bahasa Indonesia yang ramah, ringkas, informatif, dan profesional. Jika menyebut alat spesifik dari katalog, isi equipment_id dengan id numerik alat tersebut dan source_doc dengan nama sumbernya.',
        ]);

        $userPrompt = implode("\n\n", [
            "PROFIL RESMI:\nAlamat: " . ($cs['address_primary'] ?? '-') . "\nJam Operasional: " . ($cs['operational_hours'] ?? '-') . "\nWhatsApp: " . ($cs['phone_whatsapp'] ?? '+62 815-3333-8083'),
            "PROMO AKTIF:\n" . (!empty($promoLines) ? implode("\n", $promoLines) : '- Tidak ada promo aktif saat ini.'),
            "KATALOG ALAT REAL-TIME:\n" . implode("\n", $catalogLines),
            "KNOWLEDGE BASE RESMI:\n" . implode("\n", $kbLines),
            "RIWAYAT PERCAKAPAN:\n" . implode("\n", $historyLines),
            "PERTANYAAN PENGGUNA TERBARU:\n" . $question,
        ]);

        $payload = [
            'model' => $model,
            'store' => false,
            'system_instruction' => $systemInstruction,
            'input' => $userPrompt,
            'response_mime_type' => 'application/json',
            'response_format' => [
                'type' => 'object',
                'properties' => [
                    'answer'       => ['type' => 'string'],
                    'equipment_id' => ['type' => ['integer', 'null']],
                    'source_doc'   => ['type' => ['string', 'null']],
                    'is_fallback'  => ['type' => 'boolean'],
                ],
                'required' => ['answer', 'equipment_id', 'source_doc', 'is_fallback'],
            ],
            'generation_config' => [
                'temperature'       => 0.2,
                'max_output_tokens' => 600,
            ],
        ];

        $modelsToTry = array_values(array_unique([$model, 'gemini-3.8-flash', 'gemini-3.1-flash-lite']));
        $raw = null;
        foreach ($modelsToTry as $candidateModel) {
            $payload['model'] = $candidateModel;
            $raw = self::postGeminiInteractions($apiKey, $payload);
            if ($raw !== null) {
                break;
            }
        }
        if ($raw === null) {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['steps']) || !is_array($decoded['steps'])) {
            error_log('Manvirza AI invalid response: ' . substr($raw, 0, 300));
            return null;
        }

        $outputText = '';
        foreach ($decoded['steps'] as $step) {
            if (($step['type'] ?? '') === 'model_output' && !empty($step['content']) && is_array($step['content'])) {
                foreach ($step['content'] as $part) {
                    if (($part['type'] ?? '') === 'text' && isset($part['text'])) {
                        $outputText .= (string) $part['text'];
                    }
                }
            }
        }

        $structured = json_decode(trim($outputText), true);
        if (!is_array($structured) || empty(trim((string) ($structured['answer'] ?? '')))) {
            error_log('Manvirza AI invalid JSON text: ' . substr($outputText, 0, 300));
            return null;
        }

        $eqId = isset($structured['equipment_id']) && is_numeric($structured['equipment_id'])
            ? (int) $structured['equipment_id']
            : null;
        if ($eqId !== null && !isset($validEqIds[$eqId])) {
            $eqId = null;
        }

        $sourceDoc = isset($structured['source_doc']) && trim((string) $structured['source_doc']) !== ''
            ? mb_substr(trim((string) $structured['source_doc']), 0, 150)
            : null;

        return [
            'answer'       => trim((string) $structured['answer']),
            'equipment_id' => $eqId,
            'source_doc'   => $sourceDoc,
            'is_fallback'  => !empty($structured['is_fallback']),
        ];
    }

    private static function postGeminiInteractions(string $apiKey, array $payload): ?string
    {
        $url = 'https://generativelanguage.googleapis.com/v1beta/interactions';
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return null;
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $json,
                CURLOPT_HTTPHEADER     => [
                    'x-goog-api-key: ' . $apiKey,
                    'Content-Type: application/json',
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            ]);
            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($response === false || $httpCode < 200 || $httpCode >= 300) {
                error_log('Manvirza AI HTTP ' . $httpCode . ' cURL error: ' . $curlErr . ' body: ' . substr((string) $response, 0, 300));
                return null;
            }
            return (string) $response;
        }

        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "x-goog-api-key: {$apiKey}\r\nContent-Type: application/json\r\n",
                'content'       => $json,
                'ignore_errors' => true,
                'timeout'       => 20,
            ],
        ]);
        $response = @file_get_contents($url, false, $ctx);
        if ($response === false) {
            return null;
        }
        return (string) $response;
    }

    private static function searchKnowledgeAndCatalog(string $question): array
    {
        $qLower = mb_strtolower($question);
        $tokens = preg_split('/[\s,\.\?\!\-\/\(\)]+/u', $qLower, -1, PREG_SPLIT_NO_EMPTY);
        $stopWords = ['apakah', 'apa', 'bagaimana', 'gimana', 'berapa', 'bisa', 'yang', 'untuk', 'dengan', 'dan', 'atau', 'di', 'ke', 'dari', 'saya', 'aku', 'mau', 'tolong', 'info', 'ada', 'sudah', 'kalau', 'jika', 'alat', 'sewa'];
        $keywords = array_values(array_diff($tokens, $stopWords));

        if (empty($keywords)) {
            $keywords = $tokens;
        }

        // Deteksi pertanyaan di luar cakupan KB (mis. antar lokasi khusus jam 5 pagi, negosiasi khusus, dll.)
        $outOfScopeTerms = ['kaliurang', 'jam 5 pagi', 'subuh', 'diskon khusus', 'hutang', 'utang', 'kredit', 'cicil', 'cuaca', 'rekomendasi film'];
        foreach ($outOfScopeTerms as $oos) {
            if (str_contains($qLower, $oos)) {
                return self::fallbackResponse();
            }
        }

        // 1. Cari kecocokan spesifik peralatan di katalog resmi
        $eqStmt = db()->query(
            'SELECT e.*, c.category_name FROM equipment e JOIN categories c ON c.id = e.category_id WHERE e.status = "aktif"'
        );
        $bestEq = null;
        $bestEqScore = 0;

        foreach ($eqStmt->fetchAll() as $eq) {
            $haystack = mb_strtolower($eq['name'] . ' ' . $eq['subtitle'] . ' ' . $eq['description'] . ' ' . $eq['included_items'] . ' ' . $eq['category_name']);
            $score = 0;
            foreach ($keywords as $kw) {
                if (mb_strlen($kw) >= 2 && str_contains($haystack, $kw)) {
                    $score += (str_contains(mb_strtolower($eq['name']), $kw) ? 4 : 1);
                }
            }
            if ($score > $bestEqScore) {
                $bestEqScore = $score;
                $bestEq = $eq;
            }
        }

        // 2. Cari kecocokan di tabel knowledge_base (hanya public kecuali user internal)
        $allowRestricted = is_internal_user();
        $kbSql = $allowRestricted
            ? 'SELECT * FROM knowledge_base WHERE indexed_status = "indexed"'
            : 'SELECT * FROM knowledge_base WHERE indexed_status = "indexed" AND access_status = "public"';
        $kbDocs = db()->query($kbSql)->fetchAll();

        $bestKb = null;
        $bestKbScore = 0;
        foreach ($kbDocs as $doc) {
            $haystack = mb_strtolower($doc['document_name'] . ' ' . $doc['keywords'] . ' ' . $doc['content']);
            $score = 0;
            foreach ($keywords as $kw) {
                if (mb_strlen($kw) >= 2 && str_contains($haystack, $kw)) {
                    $score += (str_contains(mb_strtolower($doc['keywords'] . ' ' . $doc['document_name']), $kw) ? 3 : 1);
                }
            }
            if ($score > $bestKbScore) {
                $bestKbScore = $score;
                $bestKb = $doc;
            }
        }

        // Pilih jawaban paling relevan (Katalog vs KB)
        if ($bestEq && $bestEqScore >= 4 && $bestEqScore >= $bestKbScore) {
            $avail = available_units_count((int) $bestEq['id']);
            $guardNote = (int) $bestEq['requires_guard'] === 1
                ? ' Paket ini wajib menggunakan Equipment Guard (Rp 300.000/hari).'
                : '';
            $answer = sprintf(
                'Berdasarkan Katalog & Pricelist Resmi Manvirza, %s (%s) disewakan dengan tarif %s / hari. Kelengkapan paket: %s. Saat ini tersedia %d unit siap sewa.%s',
                $bestEq['name'],
                $bestEq['category_name'],
                rupiah($bestEq['price_per_day']),
                $bestEq['included_items'] ?: $bestEq['description'],
                $avail,
                $guardNote
            );
            return [
                'answer'       => $answer,
                'equipment_id' => (int) $bestEq['id'],
                'source_doc'   => 'Katalog Resmi & Pricelist Oct 2026',
                'is_fallback'  => false,
            ];
        }

        if ($bestKb && $bestKbScore >= 3) {
            $refEqId = ($bestEq && $bestEqScore >= 4) ? (int) $bestEq['id'] : null;
            return [
                'answer'       => $bestKb['content'],
                'equipment_id' => $refEqId,
                'source_doc'   => $bestKb['document_name'] . ' (' . $bestKb['category'] . ')',
                'is_fallback'  => false,
            ];
        }

        return self::fallbackResponse();
    }

    private static function fallbackResponse(): array
    {
        return [
            'answer'       => 'Maaf, informasi tersebut belum tersedia dalam basis pengetahuan resmi Manvirza Equipment. Agar tidak keliru, silakan hubungi tim operasional Manvirza langsung melalui WhatsApp untuk konfirmasi lebih lanjut.',
            'equipment_id' => null,
            'source_doc'   => null,
            'is_fallback'  => true,
        ];
    }
}

