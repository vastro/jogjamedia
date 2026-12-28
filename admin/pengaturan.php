<?php
/** Pengaturan Situs: logo utama, favicon, warna tema, dan SEO — khusus admin. */
require_once __DIR__ . '/includes/kerangka.php';
wajib_admin();
wajib_peran_admin();

/**
 * Simpan satu unggahan gambar untuk pengaturan situs.
 * Validasi lewat isi berkas (finfo), bukan sekadar nama/ekstensi.
 * SVG dibersihkan dari <script>, atribut event, dan href berbahaya.
 */
function simpan_gambar_pengaturan(string $field, array $boleh, int $maks, string $awalan, string $label, array &$kesalahan): ?string
{
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($_FILES[$field]['tmp_name']);
    if (!isset($boleh[$mime])) {
        $kesalahan[] = $label . ': format berkas tidak didukung.';
        return null;
    }
    if ($_FILES[$field]['size'] > $maks) {
        $kesalahan[] = $label . ': ukuran berkas maksimal ' . round($maks / 1048576) . ' MB.';
        return null;
    }
    $nama = 'uploads/' . $awalan . '-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $boleh[$mime];
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], ROOT_DIR . '/' . $nama)) {
        $kesalahan[] = $label . ': gagal menyimpan berkas ke folder uploads/.';
        return null;
    }
    if ($boleh[$mime] === 'svg' && !sanitasi_svg(ROOT_DIR . '/' . $nama)) {
        @unlink(ROOT_DIR . '/' . $nama);
        $kesalahan[] = $label . ': berkas SVG tidak valid sehingga ditolak.';
        return null;
    }
    return $nama;
}

$peng      = pengaturan_semua();
$kesalahan = [];

// ---------- Simpan ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Warna tema
    $warna_utama = warna_hex_aman($_POST['warna_utama'] ?? '');
    $warna_gelap = warna_hex_aman($_POST['warna_gelap'] ?? '');
    if (!$warna_utama) $kesalahan[] = 'Warna utama tidak valid — gunakan pemilih warna atau format #rrggbb.';
    if (!$warna_gelap) $kesalahan[] = 'Warna gelap tidak valid — gunakan pemilih warna atau format #rrggbb.';

    // SEO
    $seo_judul     = trim((string)($_POST['seo_judul'] ?? ''));
    $seo_deskripsi = trim((string)($_POST['seo_deskripsi'] ?? ''));
    $seo_keywords  = trim((string)($_POST['seo_keywords'] ?? ''));
    if (mb_strlen($seo_judul) > 70)      $kesalahan[] = 'Judul SEO maksimal 70 karakter.';
    if (mb_strlen($seo_deskripsi) > 160) $kesalahan[] = 'Deskripsi SEO maksimal 160 karakter.';
    if (mb_strlen($seo_keywords) > 255)  $kesalahan[] = 'Keywords maksimal 255 karakter.';

    // Logo & favicon (diproses hanya bila validasi teks lolos agar tidak ada berkas yatim)
    $logo_lama    = $peng['logo'];
    $favicon_lama = $peng['favicon'];
    $logo_baru    = null;
    $favicon_baru = null;

    if (empty($kesalahan)) {
        if (!empty($_FILES['logo']['name']) && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $logo_baru = simpan_gambar_pengaturan(
                'logo',
                ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'],
                2 * 1024 * 1024,
                'logo',
                'Logo utama',
                $kesalahan
            );
        }
        if (!empty($_FILES['favicon']['name']) && ($_FILES['favicon']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $favicon_baru = simpan_gambar_pengaturan(
                'favicon',
                ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
                 'image/svg+xml' => 'svg', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'],
                1024 * 1024,
                'favicon',
                'Favicon',
                $kesalahan
            );
        }
    }

    if (empty($kesalahan)) {
        $hapus_logo    = isset($_POST['hapus_logo']);
        $hapus_favicon = isset($_POST['hapus_favicon']);
        $logo_final    = $hapus_logo ? '' : ($logo_baru ?? $logo_lama);
        $favicon_final = $hapus_favicon ? '' : ($favicon_baru ?? $favicon_lama);

        try {
            simpan_pengaturan([
                'logo'          => $logo_final,
                'favicon'       => $favicon_final,
                'warna_utama'   => $warna_utama,
                'warna_gelap'   => $warna_gelap,
                'seo_judul'     => $seo_judul,
                'seo_deskripsi' => $seo_deskripsi,
                'seo_keywords'  => $seo_keywords,
            ]);
        } catch (Throwable $e) {
            $kesalahan[] = 'Gagal menyimpan pengaturan ke database. Coba jalankan '
                . 'sql/migrasi-pengaturan.sql di phpMyAdmin pada database situs Anda '
                . '(rincian teknis: ' . $e->getMessage() . ')';
        }

        if (empty($kesalahan)) {
        // Hapus berkas lama yang digantikan atau di-reset (hanya milik aplikasi)
        $berkas_diganti = [];
        if (($logo_baru !== null && $logo_baru !== $logo_lama) || ($hapus_logo && $logo_lama !== ''))    $berkas_diganti[] = $logo_lama;
        if (($favicon_baru !== null && $favicon_baru !== $favicon_lama) || ($hapus_favicon && $favicon_lama !== '')) $berkas_diganti[] = $favicon_lama;
        foreach ($berkas_diganti as $berkas) {
            if ($berkas !== '' && str_starts_with($berkas, 'uploads/') && is_file(ROOT_DIR . '/' . $berkas)) {
                @unlink(ROOT_DIR . '/' . $berkas);
            }
        }

        flash_set('Pengaturan situs berhasil disimpan.');
        redirect(u('admin/pengaturan.php'));
        }
    }

    // Gagal: tampilkan kembali nilai terisi
    $peng = array_merge($peng, [
        'warna_utama'   => $warna_utama ?: $peng['warna_utama'],
        'warna_gelap'   => $warna_gelap ?: $peng['warna_gelap'],
        'seo_judul'     => $seo_judul,
        'seo_deskripsi' => $seo_deskripsi,
        'seo_keywords'  => $seo_keywords,
    ]);
}

admin_kepala('Pengaturan Situs', 'pengaturan');
?>

<?php if (!empty($kesalahan)): ?>
<div class="pemberitahuan merah"><strong>Periksa kembali:</strong>
  <ul style="margin:6px 0 0 18px">
    <?php foreach ($kesalahan as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<form class="form-berita" method="post" action="<?= u('admin/pengaturan.php') ?>" enctype="multipart/form-data">
  <div class="panel" style="margin-bottom:0">
    <div class="kepala-panel">
      <h2>Identitas, Tampilan &amp; SEO Portal</h2>
      <button class="btn kecil hijau" type="submit">Simpan Pengaturan</button>
    </div>
  </div>

  <div class="panel">
    <div class="kepala-panel"><h2>Logo &amp; Favicon</h2></div>
    <div class="badan-panel grid-pengaturan">
      <div>
        <label>Logo Utama <span class="ket-label">(tampil di header &amp; footer portal; JPG/PNG/WEBP/SVG, maks 2 MB)</span></label>
        <div class="pratinjau-logo">
          <?php if ($peng['logo'] !== ''): ?>
          <img src="<?= u($peng['logo']) ?>" alt="Logo saat ini">
          <span>Logo saat ini</span>
          <?php else: ?>
          <span class="kotak" style="width:46px;height:46px;background:var(--brand);color:#fff;display:inline-flex;align-items:center;justify-content:center;border-radius:12px;font-weight:900">JM</span>
          <span>Belum ada logo — memakai inisial &ldquo;JM&rdquo;</span>
          <?php endif; ?>
        </div>
        <input type="file" name="logo" accept="image/jpeg,image/png,image/webp,image/svg+xml">
        <div class="pilihan">
          <label><input type="checkbox" name="hapus_logo"> Kembalikan ke logo default (inisial JM)</label>
        </div>
        <p class="ket-label">Unggah logo berlatang transparan (PNG/SVG) agar rapi di atas latar putih header.</p>
      </div>
      <div>
        <label>Favicon <span class="ket-label">(ikon kecil di tab browser; PNG/SVG/ICO/JPG/WEBP, maks 1 MB)</span></label>
        <div class="pratinjau-logo">
          <?php if ($peng['favicon'] !== ''): ?>
          <img src="<?= u($peng['favicon']) ?>" alt="Favicon saat ini" style="width:32px;height:32px;object-fit:contain">
          <span>Favicon saat ini</span>
          <?php else: ?>
          <img src="<?= u('assets/img/favicon.svg') ?>" alt="Favicon bawaan" style="width:32px;height:32px">
          <span>Memakai favicon bawaan</span>
          <?php endif; ?>
        </div>
        <input type="file" name="favicon" accept="image/png,image/svg+xml,image/x-icon,image/jpeg,image/webp,image/gif">
        <div class="pilihan">
          <label><input type="checkbox" name="hapus_favicon"> Kembalikan ke favicon default</label>
        </div>
        <p class="ket-label">Gunakan ukuran persegi (mis. 64&times;64 atau 512&times;512 piksel) agar tidak gepeng.</p>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="kepala-panel"><h2>Warna Tema</h2></div>
    <div class="badan-panel">
      <div class="grid-warna">
        <div>
          <label for="warna_utama">Warna Utama <span class="ket-label">(tombol, navigasi, judul seksi)</span></label>
          <input type="color" id="warna_utama" name="warna_utama" value="<?= esc($peng['warna_utama']) ?>">
          <p class="ket-label" style="margin-top:6px">Kode saat ini: <code><?= esc($peng['warna_utama']) ?></code></p>
        </div>
        <div>
          <label for="warna_gelap">Warna Gelap <span class="ket-label">(hover navigasi, tombol, gradasi)</span></label>
          <input type="color" id="warna_gelap" name="warna_gelap" value="<?= esc($peng['warna_gelap']) ?>">
          <p class="ket-label" style="margin-top:6px">Kode saat ini: <code><?= esc($peng['warna_gelap']) ?></code></p>
        </div>
      </div>
      <p class="ket-label" style="margin-top:10px">Warna gelap mengikuti warna utama secara otomatis bila Anda belum mengaturnya sendiri.</p>
      <div class="pratinjau-tema" aria-hidden="true">
        <span class="pt-nav" id="pt-nav">Navigasi</span>
        <span class="pt-badge" id="pt-badge">Rubrik</span>
        <span class="pt-tombol" id="pt-tombol">Tombol</span>
        <span class="pt-teks" id="pt-teks">Teks aksen</span>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="kepala-panel">
      <h2>SEO — Mesin Pencari &amp; Media Sosial</h2>
      <span style="font-size:12px;color:var(--muted)">berlaku untuk beranda &amp; nilai default semua halaman</span>
    </div>
    <div class="badan-panel">
      <label>Judul Situs (SEO) <span class="ket-label">(tampil di tab browser &amp; hasil Google, maks 70 karakter)</span></label>
      <input type="text" name="seo_judul" maxlength="70" value="<?= esc($peng['seo_judul']) ?>" placeholder="jogjamedia.id — Berita Jogja Terkini & Terpercaya">

      <label>Deskripsi Situs (Meta Description) <span class="ket-label">(ringkasan di hasil pencarian, maks 160 karakter)</span></label>
      <textarea name="seo_deskripsi" rows="3" maxlength="160" placeholder="Portal berita Yogyakarta terkini…"><?= esc($peng['seo_deskripsi']) ?></textarea>

      <label>Keywords <span class="ket-label">(pisahkan dengan koma, maks 255 karakter)</span></label>
      <input type="text" name="seo_keywords" maxlength="255" value="<?= esc($peng['seo_keywords']) ?>" placeholder="berita jogja, wisata jogja, kuliner jogja">

      <p class="ket-label">Halaman artikel tetap memakai judul &amp; ringkasan berita masing-masing untuk meta-nya; pengaturan ini dipakai beranda, kategori, pencarian, dan halaman statis.</p>
    </div>
  </div>

  <div style="display:flex;justify-content:flex-end;margin-bottom:24px">
    <button class="btn hijau" type="submit">Simpan Pengaturan</button>
  </div>
</form>

<script>
(function () {
  "use strict";
  var utama = document.getElementById("warna_utama");
  var gelap = document.getElementById("warna_gelap");
  if (!utama || !gelap) return;
  var gelapDisentuh = false;
  gelap.addEventListener("input", function () { gelapDisentuh = true; });

  function salur(hex, f) { // kalikan tiap kanal RGB dengan faktor (menggelapkan)
    var r = parseInt(hex.slice(1, 3), 16), g = parseInt(hex.slice(3, 5), 16), b = parseInt(hex.slice(5, 7), 16);
    function bag(v) {
      var h = Math.max(0, Math.min(255, Math.round(v * f))).toString(16);
      return h.length === 1 ? "0" + h : h;
    }
    return "#" + bag(r) + bag(g) + bag(b);
  }
  function cerah(hex, p) { // campur dengan putih (mencerahkan)
    var r = parseInt(hex.slice(1, 3), 16), g = parseInt(hex.slice(3, 5), 16), b = parseInt(hex.slice(5, 7), 16);
    function bag(v) {
      var h = Math.round(v + (255 - v) * p).toString(16);
      return h.length === 1 ? "0" + h : h;
    }
    return "#" + bag(r) + bag(g) + bag(b);
  }
  function perbarui() {
    var u = utama.value, g = gelapDisentuh ? gelap.value : salur(u, 0.75);
    if (!gelapDisentuh) gelap.value = g;
    var akar = document.documentElement.style;
    akar.setProperty("--brand", u);
    akar.setProperty("--brand-dark", g);
    akar.setProperty("--brand-light", cerah(u, 0.9));
  }
  utama.addEventListener("input", perbarui);
  gelap.addEventListener("input", perbarui);
})();
</script>

<?php admin_ekor(); ?>
