<?php
/** Halaman pencarian berita. */
require_once __DIR__ . '/includes/tampilan.php';

$q = trim((string)($_GET['q'] ?? ''));
$per_halaman = 8;
$hal = max(1, (int)($_GET['page'] ?? 1));
$total = 0;
$total_hal = 1;
$hasil = [];

if ($q !== '') {
    $st = db()->prepare(
        'SELECT COUNT(*) FROM berita b WHERE b.status = "publish"
         AND (b.judul LIKE ? OR b.ringkasan LIKE ? OR b.isi LIKE ? OR b.tags LIKE ?)'
    );
    $like = '%' . $q . '%';
    $st->execute([$like, $like, $like, $like]);
    $total = (int)$st->fetchColumn();
    $total_hal = max(1, (int)ceil($total / $per_halaman));
    $hal = min($hal, $total_hal);
    $offset = ($hal - 1) * $per_halaman;

    $hasil = q_berita(
        'AND (b.judul LIKE ? OR b.ringkasan LIKE ? OR b.isi LIKE ? OR b.tags LIKE ?)',
        'b.published_at DESC',
        ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%', '%' . $q . '%'],
        $per_halaman . ' OFFSET ' . $offset
    );
}

$tautan_hal = static function (int $p) use ($q): string {
    return u('pencarian.php?q=' . urlencode($q) . ($p > 1 ? '&page=' . $p : ''));
};

portal_kepala($q !== '' ? 'Pencarian: ' . $q : 'Pencarian', 'Hasil pencarian berita di jogjamedia.id');
?>

<nav class="breadcrumb">
  <a href="<?= u() ?>">Beranda</a>
  <span class="pemisah">/</span>
  <span>Pencarian</span>
</nav>

<div class="kepala-halaman">
  <h1 style="border-left:6px solid var(--brand);padding-left:14px">
    <?= $q !== '' ? 'Hasil untuk &ldquo;' . esc($q) . '&rdquo;' : 'Pencarian Berita' ?>
  </h1>
  <p><?= $q !== '' ? 'Ditemukan ' . angka_id($total) . ' berita relevan.' : 'Masukkan kata kunci pada kotak pencarian di atas.' ?></p>
</div>

<div class="baris-utama" style="margin-top:14px">
  <div class="kolom-isi">
    <?php if ($q !== '' && $hasil): ?>
    <div style="display:flex;flex-direction:column;gap:14px">
      <?php foreach ($hasil as $b) kartu_baris($b); ?>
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

    <?php elseif ($q !== ''): ?>
    <p style="background:#fff;padding:28px;border-radius:10px;color:var(--muted)">
      Tidak ada berita yang cocok dengan kata kunci &ldquo;<?= esc($q) ?>&rdquo;. Coba kata kunci lain, misalnya
      <a href="<?= u('pencarian.php?q=jogja') ?>" style="color:var(--brand);font-weight:700">jogja</a>,
      <a href="<?= u('pencarian.php?q=festival') ?>" style="color:var(--brand);font-weight:700">festival</a>,
      atau <a href="<?= u('pencarian.php?q=merapi') ?>" style="color:var(--brand);font-weight:700">merapi</a>.
    </p>
    <?php endif; ?>
  </div>

  <?php sidebar_portal(); ?>
</div>

<?php portal_ekor(); ?>
