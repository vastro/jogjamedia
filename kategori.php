<?php
/** Halaman daftar berita per kategori (dengan pagination). */
require_once __DIR__ . '/includes/tampilan.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$st = db()->prepare('SELECT * FROM kategori WHERE slug = ? LIMIT 1');
$st->execute([$slug]);
$kategori = $st->fetch();

if (!$kategori) {
    http_response_code(404);
    portal_kepala('Kategori Tidak Ditemukan');
    echo '<div class="kepala-halaman"><h1>Kategori tidak ditemukan</h1></div>';
    echo '<p style="margin:14px 0 30px"><a class="btn" href="' . u() . '">&larr; Kembali ke Beranda</a></p>';
    portal_ekor();
    exit;
}

$per_halaman = 8;
$hal = max(1, (int)($_GET['page'] ?? 1));

$st = db()->prepare('SELECT COUNT(*) FROM berita WHERE kategori_id = ? AND status = "publish"');
$st->execute([$kategori['id']]);
$total = (int)$st->fetchColumn();
$total_hal = max(1, (int)ceil($total / $per_halaman));
$hal = min($hal, $total_hal);
$offset = ($hal - 1) * $per_halaman;

$berita = q_berita('AND b.kategori_id = ' . (int)$kategori['id'], 'b.published_at DESC', [], $per_halaman . ' OFFSET ' . $offset);

$tautan_hal = static function (int $p) use ($kategori): string {
    return u('kategori.php?slug=' . urlencode($kategori['slug']) . ($p > 1 ? '&page=' . $p : ''));
};

portal_kepala('Berita ' . $kategori['nama'], $kategori['deskripsi'] ?: 'Kumpulan berita rubrik ' . $kategori['nama'] . ' di jogjamedia.id');
?>

<nav class="breadcrumb">
  <a href="<?= u() ?>">Beranda</a>
  <span class="pemisah">/</span>
  <span><?= esc($kategori['nama']) ?></span>
</nav>

<div class="kepala-halaman">
  <h1 style="border-left:6px solid var(--brand);padding-left:14px">Rubrik <?= esc($kategori['nama']) ?></h1>
  <p><?= esc($kategori['deskripsi'] ?: 'Berita terbaru pada rubrik ' . $kategori['nama'] . ' — total ' . angka_id($total) . ' artikel.') ?></p>
</div>

<div class="baris-utama" style="margin-top:14px">
  <div class="kolom-isi">
    <?php if ($berita): ?>
    <div class="grid-kartu">
      <?php foreach ($berita as $b) kartu_grid($b); ?>
    </div>

    <?php if ($total_hal > 1): ?>
    <div class="halaman">
      <?php if ($hal > 1): ?><a href="<?= $tautan_hal($hal - 1) ?>">&laquo; Sebelumnya</a><?php endif; ?>
      <?php for ($i = 1; $i <= $total_hal; $i++): ?>
        <?php if ($i === $hal): ?><span class="aktif"><?= $i ?></span>
        <?php else: ?><a href="<?= $tautan_hal($i) ?>"><?= $i ?></a><?php endif; ?>
      <?php endfor; ?>
      <?php if ($hal < $total_hal): ?><a href="<?= $tautan_hal($hal + 1) ?>">Berikutnya &raquo;</a><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <p style="color:var(--muted);background:#fff;padding:24px;border-radius:10px">Belum ada berita pada rubrik ini.</p>
    <?php endif; ?>
  </div>

  <?php sidebar_portal(); ?>
</div>

<?php portal_ekor(); ?>
