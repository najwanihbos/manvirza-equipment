<?php
/**
 * Manajemen Knowledge Base AI — Konsol Internal MANVIRZA (FR-73..FR-75)
 */
require_once __DIR__ . '/../includes/admin_layout.php';

$u = require_permission('kb.manage');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_kb') {
        $name = trim((string) ($_POST['document_name'] ?? ''));
        $cat = (string) ($_POST['category'] ?? 'FAQ');
        $kw = trim((string) ($_POST['keywords'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $access = ($_POST['access_status'] ?? 'public') === 'restricted' ? 'restricted' : 'public';

        if ($name === '' || $content === '') {
            set_flash('error', 'Judul dokumen dan isi pengetahuan wajib diisi.');
        } else {
            db()->prepare(
                'INSERT INTO knowledge_base (document_name, category, keywords, content, access_status, indexed_status, updated_by)
                 VALUES (?, ?, ?, ?, ?, "indexed", ?)'
            )->execute([$name, $cat, $kw, $content, $access, (int) $u['id']]);
            set_flash('success', 'Dokumen Knowledge Base "' . $name . '" ditambahkan dan terindeks.');
        }
    } elseif ($action === 'toggle_access') {
        $id = (int) ($_POST['id'] ?? 0);
        $target = ($_POST['target'] ?? 'public') === 'restricted' ? 'restricted' : 'public';
        db()->prepare('UPDATE knowledge_base SET access_status = ?, updated_by = ? WHERE id = ?')
            ->execute([$target, (int) $u['id'], $id]);
        set_flash('info', 'Status akses dokumen diperbarui menjadi ' . $target . '.');
    } elseif ($action === 'delete_kb') {
        $id = (int) ($_POST['id'] ?? 0);
        db()->prepare('DELETE FROM knowledge_base WHERE id = ?')->execute([$id]);
        set_flash('info', 'Dokumen dihapus dari Knowledge Base.');
    }

    header('Location: ' . app_url('admin/knowledge-base.php'));
    exit;
}

$docs = db()->query(
    'SELECT kb.*, u.name AS updater_name FROM knowledge_base kb LEFT JOIN users u ON u.id = kb.updated_by ORDER BY kb.id DESC'
)->fetchAll();

render_admin_header('Knowledge Base AI', 'kb', 'Manajemen Basis Pengetahuan AI Assistant', 'Dokumen berstatus Public dapat dijawab ke pelanggan; Restricted hanya untuk internal.');
?>

<div class="admin-split">
  <section class="card overflow-hidden">
    <div class="p-4 border-b">
      <h2 class="text-title-lg text-brand-slate" style="margin:0">Dokumen Knowledge Base (<?= count($docs) ?>)</h2>
    </div>
    <div class="flex flex-col">
      <?php foreach ($docs as $d): ?>
        <div class="p-5 border-b flex flex-col gap-2">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <strong class="text-title-lg text-brand-slate"><?= e($d['document_name']) ?></strong>
              <span class="text-label-sm text-secondary-link"> · <?= e($d['category']) ?></span>
            </div>
            <div class="flex items-center gap-2">
              <span class="status-badge <?= $d['access_status'] === 'public' ? 'badge-success' : 'badge-warning' ?>">
                <span class="status-dot"></span><span><?= $d['access_status'] === 'public' ? 'Public' : 'Restricted (Internal)' ?></span>
              </span>
              <span class="status-badge badge-info"><span class="status-dot"></span><span><?= e(ucfirst($d['indexed_status'])) ?></span></span>
            </div>
          </div>
          <p class="text-body-sm text-muted" style="margin:0"><?= e($d['content']) ?></p>
          <div class="flex flex-wrap items-center justify-between gap-2 mt-1">
            <span class="font-mono text-mono-sm text-muted">Keywords: <?= e($d['keywords']) ?></span>
            <div class="flex gap-2">
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_access">
                <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                <input type="hidden" name="target" value="<?= $d['access_status'] === 'public' ? 'restricted' : 'public' ?>">
                <button type="submit" class="btn btn-outline btn-sm">Ubah ke <?= $d['access_status'] === 'public' ? 'Restricted' : 'Public' ?></button>
              </form>
              <form method="post" onsubmit="return confirm('Hapus dokumen ini?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_kb">
                <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <aside class="card p-5 flex flex-col gap-3">
    <h2 class="text-title-lg text-brand-slate" style="margin:0">Tambah Dokumen Pengetahuan</h2>
    <form method="post" class="flex flex-col gap-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_kb">
      <label class="form-label">
        <span class="form-label-text">Judul Dokumen</span>
        <input type="text" name="document_name" required placeholder="Mis. SOP Sewa Generator Set" class="input-control">
      </label>
      <div class="grid-2" style="gap:10px">
        <label class="form-label">
          <span class="form-label-text">Kategori</span>
          <select name="category" class="input-control">
            <?php foreach (['Profil','Pricelist','Katalog','Manual','SOP','FAQ','Layanan'] as $c): ?>
              <option value="<?= $c ?>"><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-label">
          <span class="form-label-text">Hak Akses</span>
          <select name="access_status" class="input-control">
            <option value="public">Public (Pelanggan)</option>
            <option value="restricted">Restricted (Internal)</option>
          </select>
        </label>
      </div>
      <label class="form-label">
        <span class="form-label-text">Kata Kunci Pencarian</span>
        <input type="text" name="keywords" placeholder="genset krisbow bensin solar daya" class="input-control">
      </label>
      <label class="form-label">
        <span class="form-label-text">Isi Pengetahuan Resmi</span>
        <textarea name="content" rows="5" required placeholder="Tuliskan fakta resmi dari Manvirza..." class="input-control"></textarea>
      </label>
      <button type="submit" class="btn btn-primary btn-full">Simpan &amp; Indeks ke AI</button>
    </form>
  </aside>
</div>

<?php render_admin_footer(); ?>
