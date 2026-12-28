<?php
/** Halaman detail artikel + komentar. */
require_once __DIR__ . '/includes/tampilan.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$b = $slug !== '' ? q_berita_satu('AND b.slug = ?', [$slug]) : null;

if (!$b) {
    http_response_code(404);
    portal_kepala('Berita Tidak Ditemukan');
    echo '<div class="kepala-halaman"><h1>404 — Berita tidak ditemukan</h1><p>Artikel yang Anda cari tidak tersedia atau sudah dipindahkan.</p></div>';
    echo '<p style="margin:14px 0 30px"><a class="btn" href="' . u() . '">&larr; Kembali ke Beranda</a></p>';
    portal_ekor();
    exit;
}

// Hitung pembaca
tambah_views((int)$b['id']);

// Terkait: satu kategori, bukan artikel ini
$terkait = q_berita('AND b.kategori_id = ' . (int)$b['kategori_id'] . ' AND b.id <> ' . (int)$b['id'], 'b.published_at DESC', [], '3');

// Simpan komentar baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'komentar') {
    $nama = trim((string)($_POST['nama'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $isi = trim((string)($_POST['isi'] ?? ''));
    if ($nama !== '' && $isi !== '' && mb_strlen($isi) <= 1500) {
        $st = db()->prepare('INSERT INTO komentar (berita_id, nama, email, isi) VALUES (?, ?, ?, ?)');
        $st->execute([$b['id'], mb_substr($nama, 0, 80), mb_substr($email, 0, 120) ?: null, $isi]);
        redirect(u('artikel.php?slug=' . urlencode($b['slug']) . '&terkirim=1#form-komentar'));
    }
    redirect(u('artikel.php?slug=' . urlencode($b['slug']) . '#form-komentar'));
}

// Komentar disetujui
$st = db()->prepare('SELECT nama, isi, created_at FROM komentar WHERE berita_id = ? AND status = "disetujui" ORDER BY created_at DESC');
$st->execute([$b['id']]);
$komentar = $st->fetchAll();

$avatar = static function (string $nama): string {
    $huruf = mb_strtoupper(mb_substr(trim($nama) ?: '?', 0, 1));
    return '<div class="avatar">' . esc($huruf) . '</div>';
};

$tags = tags_array($b['tags']);

portal_kepala($b['judul'], potong($b['ringkasan'], 155), u('artikel.php?slug=' . urlencode($b['slug'])));
?>

<nav class="breadcrumb">
  <a href="<?= u() ?>">Beranda</a>
  <span class="pemisah">/</span>
  <a href="<?= u('kategori.php?slug=' . urlencode($b['kategori_slug'])) ?>"><?= esc($b['kategori']) ?></a>
  <span class="pemisah">/</span>
  <span><?= esc(potong($b['judul'], 48)) ?></span>
</nav>

<div class="baris-utama" style="margin-top:10px">
  <div class="kolom-isi">
    <article class="artikel-lengkap">
      <?= badge_kategori($b) ?>
      <h1><?= esc($b['judul']) ?></h1>
      <div class="meta-tunggal">
        <span class="penulis"><?= esc($b['penulis']) ?></span>
        <span><?= esc(tanggal_pendek($b['published_at'] ?? $b['created_at'])) ?></span>
        <span><?= esc(angka_id((int)$b['views'] + 1)) ?> pembaca</span>
      </div>

      <figure>
        <?= cover_or_fallback($b) ?>
        <figcaption>Foto: jogjamedia.id<?= $tags && !empty($b['cover']) ? ' — ' . esc($tags[0]) : '' ?></figcaption>
      </figure>

      <div class="isi-artikel">
        <?= tampilkan_isi($b['isi']) ?>
      </div>

      <?php if ($tags): ?>
      <div class="tag-list">
        <?php foreach ($tags as $t): ?>
        <a href="<?= u('pencarian.php?q=' . urlencode($t)) ?>">#<?= esc($t) ?></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="berbagi">
        <span>Bagikan:</span>
        <?php $tautan_artikel = url_absolut('artikel.php?slug=' . urlencode($b['slug'])); ?>
        <a href="https://wa.me/?text=<?= rawurlencode($b['judul'] . ' — ' . $tautan_artikel) ?>" target="_blank" rel="noopener" aria-label="WhatsApp">W</a>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($tautan_artikel) ?>" target="_blank" rel="noopener" aria-label="Facebook">F</a>
        <a href="https://twitter.com/intent/tweet?text=<?= rawurlencode($b['judul']) ?>&url=<?= rawurlencode($tautan_artikel) ?>" target="_blank" rel="noopener" aria-label="X">X</a>
      </div>
    </article>

    <?php if ($terkait): ?>
    <section class="seksi" style="margin-top:26px">
      <?php judul_seksi('Berita Terkait'); ?>
      <div class="grid-kartu">
        <?php foreach ($terkait as $t) kartu_grid($t); ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="komentar">
      <h3 style="font-size:18px;margin-bottom:6px">Komentar (<?= count($komentar) ?>)</h3>

      <?php if (!empty($_GET['terkirim'])): ?>
      <div class="pemberitahuan">Komentar Anda berhasil dikirim dan sedang menunggu moderasi redaksi. Terima kasih!</div>
      <?php endif; ?>

      <?php if ($komentar): foreach ($komentar as $c): ?>
      <div class="komentar-item">
        <?= $avatar($c['nama']) ?>
        <div>
          <span class="nama"><?= esc($c['nama']) ?></span>
          <span class="waktu"><?= esc(waktu_lalu($c['created_at'])) ?></span>
          <p class="isi"><?= esc($c['isi']) ?></p>
        </div>
      </div>
      <?php endforeach; else: ?>
      <p style="color:var(--muted);font-size:14px;padding:8px 0 4px">Belum ada komentar. Jadilah yang pertama!</p>
      <?php endif; ?>

      <form class="form-komentar" id="form-komentar" method="post" action="<?= u('artikel.php?slug=' . urlencode($b['slug'])) ?>">
        <input type="hidden" name="aksi" value="komentar">
        <h4>Tinggalkan Komentar</h4>
        <div class="baris">
          <input type="text" name="nama" placeholder="Nama Anda *" required maxlength="80">
          <input type="email" name="email" placeholder="Email (tidak wajib)" maxlength="120">
        </div>
        <textarea name="isi" rows="4" placeholder="Tulis komentar yang santun dan relevan… *" required maxlength="1500"></textarea>
        <button class="btn" type="submit">Kirim Komentar</button>
      </form>
    </section>
  </div>

  <?php sidebar_portal(); ?>
</div>

<?php portal_ekor(); ?>
