<?php
/**
 * AI Assistant Service — Mesin Tanya Jawab Berbasis Knowledge Base Lokal Manvirza
 * Memenuhi FR-67 s/d FR-75: hanya menjawab dari KB & katalog resmi, tidak boleh halusinasi,
 * dan menyediakan eskalasi WhatsApp Manvirza jika jawaban tidak ditemukan.
 */
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

class AssistantService
{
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

        // Analisis jawaban dari basis pengetahuan & katalog resmi
        $result = self::searchKnowledgeAndCatalog($question);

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

