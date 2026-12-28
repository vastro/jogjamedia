<?php
/** Halaman depan portal berita. */
require_once __DIR__ . '/includes/tampilan.php';

// Berita utama (headline)
$headline = q_berita_satu('AND b.headline = 1');

// Sorotan utama: berita featured, jangan dobel dengan headline
$sorotan = q_berita('AND b.featured = 1' . ($headline ? ' AND b.id <> ' . (int)$headline['id'] : ''), 'b.published_at DESC', [], '4');

// Berita terbaru
$terbaru = q_berita($headline ? 'AND b.id <> ' . (int)$headline['id'] : '', 'b.published_at DESC', [], '8');

// Rubrik tampil di halaman depan (4 rubrik)
$rubrik_depan = db()->query('SELECT * FROM kategori ORDER BY nama LIMIT 4')->fetchAll();
$berita_rubrik = [];
foreach ($rubrik_depan as $k) {
    $berita_rubrik[$k['id']] = q_berita('AND b.kategori_id = ' . (int)$k['id'], 'b.published_at DESC', [], '4');
}

portal_kepala();
?>

<section class="hero">
  <div class="grid">
    <?php if ($headline): ?>
    <div><?= kartu_hero($headline) ?></div>
    <?php endif; ?>
    <div class="sorotan">
      <h3>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2 9.4 8.6 2 9.2l5.5 4.8L5.8 21 12 17.2 18.2 21l-1.7-7 5.5-4.8-7.4-.6z"/></svg>
        Sorotan Utama
      </h3>
      <?php if ($sorotan): foreach ($sorotan as $s): ?>
      <div class="item">
        <a href="<?= u('artikel.php?slug=' . urlencode($s['slug'])) ?>" style="width:88px;height:62px;flex-shrink:0;overflow:hidden;border-radius:8px">
          <?= cover_or_fallback($s) ?>
        </a>
        <div>
          <div class="judul"><a href="<?= u('artikel.php?slug=' . urlencode($s['slug'])) ?>"><?= esc($s['judul']) ?></a></div>
          <div class="jam"><?= esc(waktu_lalu($s['published_at'])) ?></div>
        </div>
      </div>
      <?php endforeach; else: ?>
      <p style="font-size:13px;color:var(--muted)">Belum ada sorotan.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<div class="baris-utama">
  <div class="kolom-isi">
    <section class="seksi">
      <?php judul_seksi('Berita Terbaru'); ?>
      <?php if ($terbaru): ?>
      <div class="grid-kartu">
        <?php foreach ($terbaru as $b) kartu_grid($b); ?>
      </div>
      <?php else: ?>
      <p style="color:var(--muted);padding:12px 0">Belum ada berita yang dipublikasikan.</p>
      <?php endif; ?>
    </section>

    <?php foreach ($rubrik_depan as $k): if (empty($berita_rubrik[$k['id']])) continue; ?>
    <section class="seksi">
      <?php judul_seksi($k['nama'], u('kategori.php?slug=' . urlencode($k['slug']))); ?>
      <div class="grid-kartu">
        <?php foreach ($berita_rubrik[$k['id']] as $b) kartu_grid($b); ?>
      </div>
    </section>
    <?php endforeach; ?>
  </div>

  <?php sidebar_portal(); ?>
</div>

<?php portal_ekor(); ?>
