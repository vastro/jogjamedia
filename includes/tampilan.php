<?php
/**
 * Komponen tampilan portal — dipakai halaman publik.
 */
require_once __DIR__ . '/fungsi.php';

/**
 * Kepala halaman portal (head HTML + topbar + header + navigasi + ticker).
 * $judul batal/NULL berarti memakai judul default situs.
 */
function portal_kepala(?string $judul = null, ?string $deskripsi = null, string $url_untuk_meta = ''): void
{
    $peng = pengaturan_semua();
    $kategori_nav = q_semua_kategori();
    $ticker = q_berita('', 'b.published_at DESC', [], '6');
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $aktif = static function (string $href) use ($uri): string {
        // Cocokkan path + query yang diawali href (mis. kategori.php?slug=wisata&page=2)
        $cocok = $uri === $href
            || str_starts_with($uri, $href . '?')
            || str_starts_with($uri, $href . '&')
            || str_starts_with($uri, $href . '%3F');
        return $cocok ? ' class="aktif"' : '';
    };
    $meta_judul     = $judul ?: $peng['seo_judul'];
    $meta_deskripsi = $deskripsi ?: $peng['seo_deskripsi'];
    $meta_url       = $url_untuk_meta !== '' ? url_absolut($url_untuk_meta) : url_absolut();
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($meta_judul) ?></title>
<meta name="description" content="<?= esc($meta_deskripsi) ?>">
<?php if ($peng['seo_keywords'] !== ''): ?>
<meta name="keywords" content="<?= esc($peng['seo_keywords']) ?>">
<?php endif; ?>
<meta property="og:site_name" content="jogjamedia.id">
<meta property="og:type" content="<?= $judul ? 'article' : 'website' ?>">
<meta property="og:title" content="<?= esc($meta_judul) ?>">
<meta property="og:description" content="<?= esc($meta_deskripsi) ?>">
<meta property="og:url" content="<?= esc($meta_url) ?>">
<?= tag_favicon() ?>
<link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
<?= style_tema() ?>
</head>
<body>

<div class="topbar">
  <div class="container">
    <span><?= esc(tanggal_id(date('Y-m-d H:i:s'))) ?></span>
    <div class="kanan">
      <a href="<?= u('tentang.php') ?>">Tentang</a>
      <a href="<?= u('admin/login.php') ?>">Login Admin</a>
    </div>
  </div>
</div>

<header class="header-utama">
  <div class="container">
    <a class="logo" href="<?= u() ?>">
      <?= logo_situs(46) ?>
      <span class="teks">
        <span class="nama">jogjamedia<span>.id</span></span><br>
        <span class="slogan">Berita Jogja Terkini &amp; Terpercaya</span>
      </span>
    </a>
    <form class="cari" action="<?= u('pencarian.php') ?>" method="get">
      <input type="text" name="q" placeholder="Cari berita, topik, atau peristiwa…" value="<?= esc($_GET['q'] ?? '') ?>" maxlength="80">
      <button type="submit" aria-label="Cari">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
      </button>
    </form>
  </div>
</header>

<nav class="navigasi">
  <div class="container">
    <ul>
      <li><a href="<?= u() ?>"<?= $uri === BASE_URL . '/' ? ' class="aktif"' : '' ?>>Beranda</a></li>
      <?php foreach ($kategori_nav as $k): ?>
      <li><a href="<?= u('kategori.php?slug=' . urlencode($k['slug'])) ?>"<?= $aktif(u('kategori.php?slug=' . $k['slug'])) ?>><?= esc($k['nama']) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <button class="hamburger" type="button" onclick="document.getElementById('nav-mobile').classList.toggle('terbuka')" aria-label="Menu">&#9776;</button>
  </div>
</nav>
<div class="navigasi-mobile" id="nav-mobile">
  <div class="container">
    <form action="<?= u('pencarian.php') ?>" method="get" style="padding:10px 0" class="cari-mobile">
      <input type="text" name="q" placeholder="Cari berita…" maxlength="80" style="width:100%;padding:10px 16px;border:0;border-radius:8px;font:inherit;font-size:14px;outline:none">
    </form>
    <?php foreach ($kategori_nav as $k): ?>
    <a href="<?= u('kategori.php?slug=' . urlencode($k['slug'])) ?>"><?= esc($k['nama']) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<?php if ($ticker): ?>
<div class="ticker">
  <div class="container">
    <span class="label">
      <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M13 2 3 14h7v8l10-12h-7z"/></svg>
      <span class="teks-penuh">Terkini</span>
    </span>
    <div class="jendela">
      <div class="lacak">
        <?php for ($i = 0; $i < 2; $i++): foreach ($ticker as $t): ?>
        <a class="item" href="<?= u('artikel.php?slug=' . urlencode($t['slug'])) ?>">
          <span class="jam"><?= esc(waktu_lalu($t['published_at'])) ?></span>
          <span class="judul"><?= esc($t['judul']) ?></span>
          <span class="pemisah">&bull;</span>
        </a>
        <?php endforeach; endfor; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<main class="container">
<?php
}

function portal_ekor(): void
{
    $kategori_footer = q_semua_kategori();
    ?>
</main>

<footer class="footer">
  <div class="container atas">
    <div>
      <a class="logo" href="<?= u() ?>">
        <?= logo_situs(46) ?>
        <span class="teks">
          <span class="nama" style="color:#fff">jogjamedia<span>.id</span></span>
        </span>
      </a>
      <p class="tentang">Portal berita Yogyakarta yang menyajikan informasi terkini seputar peristiwa, wisata, kuliner, budaya, ekonomi, dan olahraga di Jogja dan sekitarnya — cepat, akurat, dan independen.</p>
      <div class="sosmed">
        <a href="#" aria-label="Facebook">FB</a>
        <a href="#" aria-label="Instagram">IG</a>
        <a href="#" aria-label="YouTube">YT</a>
        <a href="#" aria-label="X">X</a>
      </div>
    </div>
    <div>
      <h4>Rubrik</h4>
      <ul>
        <?php foreach (array_slice($kategori_footer, 0, 5) as $k): ?>
        <li><a href="<?= u('kategori.php?slug=' . urlencode($k['slug'])) ?>"><?= esc($k['nama']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h4>Tautan</h4>
      <ul>
        <li><a href="<?= u('tentang.php') ?>">Tentang Kami</a></li>
        <li><a href="<?= u('tentang.php#redaksi') ?>">Redaksi</a></li>
        <li><a href="<?= u('tentang.php#pedoman') ?>">Pedoman Media Siber</a></li>
        <li><a href="<?= u('tentang.php#kontak') ?>">Kontak</a></li>
        <li><a href="<?= u('admin/login.php') ?>">Login Admin</a></li>
      </ul>
    </div>
    <div>
      <h4>Kontak Redaksi</h4>
      <ul class="kontak">
        <li><span class="ikon">&#9679;</span> Jl. Jend. Sudirman No. 45, Yogyakarta 55223</li>
        <li><span class="ikon">&#9679;</span> redaksi@jogjamedia.id</li>
        <li><span class="ikon">&#9679;</span> (0274) 555-123</li>
      </ul>
    </div>
  </div>
  <div class="bawah">
    <div class="container">
      <span>&copy; <?= date('Y') ?> jogjamedia.id — Semua hak dilindungi.</span>
      <span>Dikelola PT Jogja Media Digital &bull; Terdaftar Dewan Pers</span>
    </div>
  </div>
</footer>
</body>
</html>
<?php
}

/* ------------------------------ Kartu berita ------------------------------ */

function badge_kategori(array $b, bool $overlay = false): string
{
    $cls = 'badge' . ($overlay ? ' overlay' : '');
    return '<a class="' . $cls . '" href="' . u('kategori.php?slug=' . urlencode($b['kategori_slug'])) . '">' . esc($b['kategori']) . '</a>';
}

function meta_baris(array $b, bool $terang = false): string
{
    $waktu = '<span>' . esc(waktu_lalu($b['published_at'])) . '</span>';
    $views = '<span>' . esc(format_views((int)$b['views'])) . ' pembaca</span>';
    return '<div class="meta" ' . ($terang ? 'style="color:rgba(255,255,255,.8)"' : '') . '>' . $waktu . $views . '</div>';
}

/** Kartu hero besar (di homepage). */
function kartu_hero(array $b): void
{
    ?>
<article class="berita-hero">
  <a href="<?= u('artikel.php?slug=' . urlencode($b['slug'])) ?>">
    <?= cover_or_fallback($b) ?>
  </a>
  <div class="tirai"></div>
  <div class="isi">
    <?= badge_kategori($b, true) ?>
    <h2><a href="<?= u('artikel.php?slug=' . urlencode($b['slug'])) ?>"><?= esc($b['judul']) ?></a></h2>
    <p class="ringkasan"><?= esc(potong($b['ringkasan'], 180)) ?></p>
    <?= meta_baris($b, true) ?>
  </div>
</article>
<?php
}

/** Kartu grid standar. */
function kartu_grid(array $b): void
{
    ?>
<article class="kartu">
  <a class="thumb" href="<?= u('artikel.php?slug=' . urlencode($b['slug'])) ?>">
    <?= cover_or_fallback($b) ?>
  </a>
  <div class="badan">
    <?= badge_kategori($b) ?>
    <h3 class="judul"><a href="<?= u('artikel.php?slug=' . urlencode($b['slug'])) ?>"><?= esc($b['judul']) ?></a></h3>
    <p class="ringkasan"><?= esc(potong($b['ringkasan'], 110)) ?></p>
    <?= meta_baris($b) ?>
  </div>
</article>
<?php
}

/** Kartu baris horizontal (pencarian, kategori). */
function kartu_baris(array $b): void
{
    ?>
<article class="kartu-baris">
  <a class="thumb" href="<?= u('artikel.php?slug=' . urlencode($b['slug'])) ?>">
    <?= cover_or_fallback($b) ?>
  </a>
  <div class="badan">
    <?= badge_kategori($b) ?>
    <h3 class="judul" style="margin-top:6px"><a href="<?= u('artikel.php?slug=' . urlencode($b['slug'])) ?>"><?= esc($b['judul']) ?></a></h3>
    <p class="ringkasan"><?= esc(potong($b['ringkasan'], 160)) ?></p>
    <div style="margin-top:8px"><?= meta_baris($b) ?></div>
  </div>
</article>
<?php
}

/** Item populer bernomor (sidebar). */
function item_populer(array $b, int $rank): void
{
    ?>
<div class="item">
  <span class="rank"><?= str_pad((string)$rank, 2, '0', STR_PAD_LEFT) ?></span>
  <a href="<?= u('artikel.php?slug=' . urlencode($b['slug'])) ?>" style="width:78px;height:56px;flex-shrink:0;overflow:hidden;border-radius:6px">
    <?= cover_or_fallback($b) ?>
  </a>
  <div>
    <div class="judul"><a href="<?= u('artikel.php?slug=' . urlencode($b['slug'])) ?>"><?= esc($b['judul']) ?></a></div>
    <div class="jam"><?= esc(waktu_lalu($b['published_at'])) ?></div>
  </div>
</div>
<?php
}

/** Judul seksi merah dengan tautan "Lihat Semua". */
function judul_seksi(string $teks, ?string $href = null): void
{
    ?>
<div class="judul-seksi">
  <h2><?= esc($teks) ?></h2>
  <?php if ($href): ?><a href="<?= $href ?>">Lihat Semua &rarr;</a><?php endif; ?>
</div>
<?php
}

/** Sidebar portal: terpopuler, rubrik, iklan. */
function sidebar_portal(): void
{
    $populer = q_berita('', 'b.views DESC', [], '5');
    $kategori_hitung = db()->query(
        'SELECT k.nama, k.slug, COUNT(b.id) AS total FROM kategori k
         LEFT JOIN berita b ON b.kategori_id = k.id AND b.status = "publish"
         GROUP BY k.id ORDER BY k.nama'
    )->fetchAll();
    ?>
<aside class="sidebar">
  <div class="box populer">
    <h3>Terpopuler</h3>
    <?php if ($populer): $r = 1; foreach ($populer as $p) item_populer($p, $r++); else: ?>
    <p style="font-size:13px;color:var(--muted);padding:10px 0">Belum ada berita.</p>
    <?php endif; ?>
  </div>

  <div class="box">
    <h3>Rubrik</h3>
    <ul class="daftar-rubrik">
      <?php foreach ($kategori_hitung as $k): ?>
      <li>
        <a href="<?= u('kategori.php?slug=' . urlencode($k['slug'])) ?>">
          <?= esc($k['nama']) ?><span class="hitung"><?= (int)$k['total'] ?> berita</span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="box-iklan">
    <strong>Ruang Iklan</strong>
    300 &times; 250<br>Pasang iklan: ads@jogjamedia.id
  </div>
</aside>
<?php
}
