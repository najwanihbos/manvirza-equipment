<?php
/**
 * AI Assistant Page — Pusat Bantuan Digital Berbasis Knowledge Base Resmi Manvirza
 * Slicing presisi mengacu pada ai_assistant_desktop (Stitch) & FR-67..FR-75.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helper.php';
require_once __DIR__ . '/modules/ai/AssistantService.php';

$u = current_user();
$convId = AssistantService::getOrCreateConversation($u ? (int) $u['id'] : null);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ask') {
    require_csrf();
    $q = (string) ($_POST['question'] ?? '');
    $res = AssistantService::ask($convId, $q);
    if (!$res['ok']) {
        set_flash('error', $res['error']);
    }
    header('Location: ' . app_url('assistant.php'));
    exit;
}

// Jika diarahkan dari tombol "Tanya AI" di halaman Detail Alat (?q=...)
if (!empty($_GET['q']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $prefillQ = trim((string) $_GET['q']);
} else {
    $prefillQ = '';
}

$messages = AssistantService::getMessages($convId);
$cs = company_settings();
$waDigits = $cs['whatsapp_digits'] ?? '6281533338083';
$waDisplay = $cs['phone_whatsapp'] ?? '+62 815-3333-8083';

$hasGemini = AssistantService::isApiConfigured();
$pageTitle = 'Manvirza AI — MANVIRZA Equipment';
$activeNav = 'assistant';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="container-assistant py-8 flex flex-col gap-6 flex-1">
  <!-- AI Context Header -->
  <div class="bg-brand-slate rounded-md p-5 flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3">
      <div class="rounded-sm flex items-center justify-center shrink-0" style="width:42px;height:42px;background:var(--brand-obsidian);color:var(--dark-secondary)">
        <?= icon('smart_toy', 'w-6 h-6') ?>
      </div>
      <div>
        <h1 class="text-title-lg" style="margin:0;color:var(--dark-on-surface)">Manvirza AI</h1>
        <p class="text-body-sm" style="margin:2px 0 0;color:var(--light-on-primary-container)">
          Menjawab berdasarkan Knowledge Base resmi (Pricelist Oct 2026, SOP, Katalog &amp; Manual).
        </p>
      </div>
    </div>
    <span class="status-badge" style="background:var(--brand-obsidian);color:var(--dark-secondary);border-color:var(--dark-outline-variant)">
      <span class="status-dot" style="background:var(--dark-secondary)"></span>
      <span><?= $hasGemini ? 'Manvirza AI · Terhubung ke Gemini & Basis Pengetahuan' : 'Terhubung ke Basis Pengetahuan' ?></span>
    </span>
  </div>

  <!-- Conversation Thread -->
  <section aria-label="Percakapan Manvirza AI" aria-live="polite" class="card p-6 flex flex-col gap-5">
    <?php if (empty($messages)): ?>
      <div class="flex items-start gap-3">
        <div class="rounded-sm flex items-center justify-center shrink-0" style="width:34px;height:34px;background:var(--light-secondary-container);color:var(--light-on-secondary-container)">
          <?= icon('smart_toy', 'w-5 h-5') ?>
        </div>
        <div class="rounded-lg p-4 flex flex-col gap-2" style="max-width:600px;background:var(--surface-low);border:1px solid var(--outline-variant)">
          <p class="text-body-md" style="margin:0">
            Halo! Saya <strong>Manvirza AI</strong>, asisten digital resmi <strong>MANVIRZA Equipment</strong>. Silakan tanyakan harga sewa (Pricelist Oct 2026), kelengkapan unit, syarat sewa mahasiswa, jadwal pengambilan, ketentuan DP 50% / denda, atau rekomendasi paket alat sesuai kebutuhan produksi Anda.
          </p>
        </div>
      </div>
    <?php else: ?>
      <?php foreach ($messages as $msg): ?>
        <?php if ($msg['sender'] === 'user'): ?>
          <div class="flex justify-end">
            <div class="bg-brand-slate rounded-lg p-4" style="max-width:540px">
              <p class="text-body-md" style="margin:0;color:#fff"><?= e($msg['message']) ?></p>
            </div>
          </div>
        <?php else: ?>
          <div class="flex items-start gap-3">
            <div class="rounded-sm flex items-center justify-center shrink-0" style="width:34px;height:34px;background:var(--light-secondary-container);color:var(--light-on-secondary-container)">
              <?= icon('smart_toy', 'w-5 h-5') ?>
            </div>
            <div class="rounded-lg p-4 flex flex-col gap-3" style="max-width:620px;background:var(--surface-low);border:1px solid var(--outline-variant)">
              <p class="text-body-md" style="margin:0"><?= nl2br(e($msg['message'])) ?></p>

              <?php if (!empty($msg['source_doc'])): ?>
                <span class="text-label-sm text-muted">Sumber: <?= e($msg['source_doc']) ?></span>
              <?php endif; ?>

              <?php if (!empty($msg['referenced_equipment_id']) && !empty($msg['eq_name'])): ?>
                <div class="card p-3 flex flex-wrap items-center justify-between gap-3">
                  <div>
                    <p class="text-label-md text-brand-slate" style="margin:0"><?= e($msg['eq_name']) ?></p>
                    <p class="font-mono text-mono-sm text-muted" style="margin:2px 0 0">
                      <?= (int) ($msg['eq_available'] ?? 0) ?> unit tersedia · <?= e(rupiah($msg['eq_price'])) ?> / hari
                    </p>
                  </div>
                  <a href="<?= e(app_url('equipment.php?id=' . (int) $msg['referenced_equipment_id'])) ?>" class="btn btn-primary btn-sm">Lihat Alat</a>
                </div>
              <?php endif; ?>

              <?php if ((int) $msg['is_fallback'] === 1): ?>
                <a href="https://wa.me/<?= e($waDigits) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success" style="width:fit-content">
                  <?= icon('chat', 'w-4 h-4') ?>
                  <span>Hubungi Manvirza (<?= e($waDisplay) ?>)</span>
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <!-- Quick Prompt Chips & Chat Input -->
  <div class="flex flex-col gap-3">
    <div class="flex flex-wrap gap-2">
      <button type="button" data-ai-prompt="Apakah sewa Sony FX3 sudah termasuk baterai dan kartu memori?" class="btn btn-outline btn-sm rounded-full">Kelengkapan Sony FX3?</button>
      <button type="button" data-ai-prompt="Apa syarat sewa untuk mahasiswa dan jam pengambilan alat?" class="btn btn-outline btn-sm rounded-full">Syarat sewa &amp; jam buka</button>
      <button type="button" data-ai-prompt="Bagaimana aturan DP 50% dan denda keterlambatan?" class="btn btn-outline btn-sm rounded-full">Aturan DP &amp; denda</button>
      <button type="button" data-ai-prompt="Apakah paket cinema butuh Equipment Guard dan berapa biayanya?" class="btn btn-outline btn-sm rounded-full">Info Equipment Guard</button>
      <button type="button" data-ai-prompt="Bisa kirim ke Kaliurang jam 5 pagi?" class="btn btn-outline btn-sm rounded-full">Uji eskalasi jadwal khusus</button>
    </div>

    <form id="ai-ask-form" method="post" action="<?= e(app_url('assistant.php')) ?>" class="flex gap-2" data-prevent-double-submit>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="ask">
      <input id="ai-question-input" type="text" name="question" value="<?= e($prefillQ) ?>" required placeholder="Tanyakan spesifikasi alat, pricelist, atau SOP penyewaan..." class="input-control flex-1">
      <button type="submit" class="btn btn-primary" data-loading-text="Mencari...">
        <span>Kirim</span>
        <?= icon('send', 'w-4 h-4') ?>
      </button>
    </form>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

