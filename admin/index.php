<?php
/** Dashboard admin: statistik + ringkasan aktivitas. */
require_once __DIR__ . '/includes/kerangka.php';
wajib_admin();
admin_kepala('Dashboard', 'dashboard');

// ---------- Statistik ----------
$totalBerita   = (int)db()->query('SELECT COUNT(*) FROM berita')->fetchColumn();
$totalPublish  = (int)db()->query('SELECT COUNT(*) FROM berita WHERE status = "publish"')->fetchColumn();
$totalDraft    = (int)db()->query('SELECT COUNT(*) FROM berita WHERE status = "draft"')->fetchColumn();
$totalViews    = (int)db()->query('SELECT COALESCE(SUM(views),0) FROM berita')->fetchColumn();
$totalKategori = (int)db()->query('SELECT COUNT(*) FROM kategori')->fetchColumn();
$totalKomentar = (int)db()->query('SELECT COUNT(*) FROM komentar WHERE status = "pending"')->fetchColumn();

// Berita per kategori (jumlah + views)
$perKategori = db()->query(
    'SELECT k.nama, COUNT(b.id) AS jumlah, COALESCE(SUM(b.views),0) AS views
     FROM kategori k LEFT JOIN berita b ON b.kategori_id = k.id AND b.status = "publish"
     GROUP BY k.id ORDER BY views DESC'
)->fetchAll();
$maxViews = max(1, max(array_column($perKategori, 'views') ?: [1]));

// Berita terbaru (semua status)
$terbaru = db()->query(
    'SELECT b.id, b.judul, b.slug, b.status, b.views, b.published_at, b.created_at, k.nama AS kategori
     FROM berita b JOIN kategori k ON k.id = b.kategori_id
     ORDER BY COALESCE(b.published_at, b.created_at) DESC, b.id DESC LIMIT 6'
)->fetchAll();

// Komentar terbaru
$komentarBaru = db()->query(
    'SELECT c.id, c.nama, c.isi, c.status, c.created_at, b.judul, b.slug
     FROM komentar c JOIN berita b ON b.id = c.berita_id
     ORDER BY c.created_at DESC LIMIT 5'
)->fetchAll();

$stat = [
    ['Berita Total', angka_id($totalBerita), '#d81b2a', '#fdecec'],
    ['Terpublikasi', angka_id($totalPublish), '#16a34a', '#e7f7ee'],
    ['Draft', angka_id($totalDraft), '#6b7280', '#f3f4f6'],
    ['Total Pembaca', format_views($totalViews), '#3b82f6', '#e8f1fe'],
    ['Kategori', angka_id($totalKategori), '#a16207', '#fef9e7'],
    ['Komentar Pending', angka_id($totalKomentar), '#dc2626', '#fdecec'],
];
?>

<div class="kisi-stat">
  <?php foreach ($stat as $s): ?>
  <div class="kartu-stat">
    <div class="ikon" style="background:<?= $s[3] ?>;color:<?= $s[2] ?>">&#9679;</div>
    <div>
      <div class="angka"><?= esc($s[1]) ?></div>
      <div class="label"><?= esc($s[0]) ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div style="display:grid;grid-template-columns:1.6fr 1fr;gap:24px;align-items:start" class="dua-kolom">
  <div>
    <div class="panel">
      <div class="kepala-panel">
        <h2>Berita Terbaru</h2>
        <a class="btn kecil" href="<?= u('admin/berita-form.php') ?>">+ Tulis Berita</a>
      </div>
      <table class="tabel">
        <tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Pembaca</th></tr>
        <?php foreach ($terbaru as $b): ?>
        <tr>
          <td>
            <div class="judul-berita"><a href="<?= u('admin/berita-form.php?id=' . (int)$b['id']) ?>"><?= esc($b['judul']) ?></a></div>
            <small style="color:var(--muted)"><?= esc(waktu_lalu($b['published_at'] ?? $b['created_at'])) ?></small>
          </td>
          <td><?= esc($b['kategori']) ?></td>
          <td><span class="lencana-status <?= esc($b['status']) ?>"><?= esc(ucfirst($b['status'])) ?></span></td>
          <td><?= esc(format_views((int)$b['views'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$terbaru): ?>
        <tr><td colspan="4" style="color:var(--muted)">Belum ada berita.</td></tr>
        <?php endif; ?>
      </table>
    </div>

    <div class="panel">
      <div class="kepala-panel">
        <h2>Pembaca per Rubrik</h2>
        <span style="font-size:12px;color:var(--muted)">total tayang berita terpublikasi</span>
      </div>
      <div class="badan-panel">
        <?php foreach ($perKategori as $k): ?>
        <div class="bar-grafik">
          <span class="nama"><?= esc($k['nama']) ?></span>
          <div class="rel"><div class="isi-bar" style="width:<?= max(4, (int)round(($k['views'] / $maxViews) * 100)) ?>%"></div></div>
          <span class="nilai"><?= esc(format_views((int)$k['views'])) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div>
    <div class="panel">
      <div class="kepala-panel">
        <h2>Komentar Terbaru</h2>
        <a class="btn kecil kelabu" href="<?= u('admin/komentar.php') ?>">Moderasi</a>
      </div>
      <table class="tabel">
        <tr><th>Pengirim</th><th>Status</th></tr>
        <?php foreach ($komentarBaru as $c): ?>
        <tr>
          <td>
            <div style="font-weight:700"><?= esc($c['nama']) ?></div>
            <small style="color:var(--muted)"><?= esc(potong($c['isi'], 60)) ?></small>
          </td>
          <td><span class="lencana-status <?= esc($c['status']) ?>"><?= esc(ucfirst($c['status'])) ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$komentarBaru): ?>
        <tr><td colspan="2" style="color:var(--muted)">Belum ada komentar.</td></tr>
        <?php endif; ?>
      </table>
    </div>

    <div class="panel">
      <div class="kepala-panel"><h2>Tautan Cepat</h2></div>
      <div class="badan-panel" style="display:flex;flex-direction:column;gap:8px">
        <a class="btn kecil" href="<?= u('admin/berita-form.php') ?>">+ Tulis Berita Baru</a>
        <a class="btn kecil kelabu" href="<?= u('admin/kategori.php') ?>">Kelola Kategori</a>
        <?php if ((admin_aktif()['role'] ?? '') === 'admin'): ?>
        <a class="btn kecil kelabu" href="<?= u('admin/pengaturan.php') ?>">Pengaturan Situs (Logo, Warna, SEO)</a>
        <?php endif; ?>
        <a class="btn kecil kelabu" href="<?= u() ?>" target="_blank" rel="noopener">Lihat Portal &nearr;</a>
      </div>
    </div>
  </div>
</div>

<?php admin_ekor(); ?>
