<?php
/**
 * Pemeriksa cepat server & database — jogjamedia.id
 *
 * Buka di browser: https://domainanda.com/cek-server.php
 * Berguna saat situs blank/500: langsung terlihat versi PHP, status koneksi
 * database, tabel yang kurang, dan folder uploads.
 *
 * PENTING: HAPUS berkas ini setelah masalah selesai (mengandung informasi server).
 */
require_once __DIR__ . '/includes/fungsi.php';

// Koneksi manual — TIDAK memakai db() agar halaman tetap tampil saat koneksi gagal.
$koneksi_ok = null;   // null = belum dicoba, true/false = hasil
$pesan_galat = '';
try {
    $dsn  = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo  = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $koneksi_ok = true;
} catch (Throwable $e) {
    $koneksi_ok = false;
    $pesan_galat = DB_PASS !== '' ? str_replace(DB_PASS, '••••••', $e->getMessage()) : $e->getMessage();
}

$tabel_ada = [];
if ($koneksi_ok) {
    foreach (['admin', 'kategori', 'berita', 'komentar', 'pengaturan'] as $t) {
        try {
            $pdo->query("SELECT 1 FROM `$t` LIMIT 1");
            $tabel_ada[$t] = true;
        } catch (Throwable $e) {
            $tabel_ada[$t] = false;
        }
    }
}

$php_ok      = version_compare(PHP_VERSION, '8.0.0', '>=');
$uploads_ok  = is_dir(ROOT_DIR . '/uploads') && is_writable(ROOT_DIR . '/uploads');
$lokal_ada   = is_file(__DIR__ . '/config/koneksi-lokal.php');

function status(bool $ok): string
{
    return $ok
        ? '<span style="color:#15803d;font-weight:700">&#10004; OK</span>'
        : '<span style="color:#d81b2a;font-weight:700">&#10008; BERMASALAH</span>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cek Server — jogjamedia.id</title>
<style>
  body{font-family:system-ui,Segoe UI,Arial,sans-serif;background:#f4f5f7;color:#16181d;margin:0;padding:24px 16px}
  .kotak{max-width:760px;margin:0 auto;background:#fff;border-radius:12px;box-shadow:0 6px 18px rgba(16,20,35,.12);overflow:hidden;margin-bottom:20px}
  .kepala{background:#101423;color:#fff;padding:16px 24px}
  .kepala h1{font-size:18px;margin:0}
  .isi{padding:20px 24px}
  table{width:100%;border-collapse:collapse;font-size:14px}
  td{padding:7px 4px;border-bottom:1px solid #eef0f4;vertical-align:top}
  td:first-child{width:220px;color:#6b7280}
  .peringatan{background:#fef9e7;border:1px solid #e7d47c;border-radius:8px;padding:12px 16px;font-size:13.5px;line-height:1.6}
  .petunjuk{background:#e8f1fe;border:1px solid #b9d4fb;border-radius:8px;padding:12px 16px;font-size:13.5px;line-height:1.7}
  code{background:#f1f3f5;border-radius:4px;padding:1px 6px;font-size:12.5px}
  .teknis{font-family:monospace;font-size:12px;color:#a01220;background:#fff5f5;border-radius:6px;padding:8px 10px;word-break:break-word}
</style>
</head>
<body>

<div class="kotak">
  <div class="kepala"><h1>Pemeriksa Server &amp; Database — jogjamedia.id</h1></div>
  <div class="isi">
    <div class="peringatan"><strong>&#9888; Hapus berkas ini setelah selesai!</strong>
      Buka File Manager hosting → hapus <code>cek-server.php</code> di root situs.
      Berkas ini menampilkan informasi server dan tidak boleh dibiarkan online.</div>
  </div>
</div>

<div class="kotak">
  <div class="kepala"><h2 style="font-size:15px;margin:0">Server</h2></div>
  <div class="isi">
    <table>
      <tr><td>Versi PHP</td><td><?= status($php_ok) ?> — <?= esc(PHP_VERSION) ?><?= $php_ok ? '' : ' (aplikasi butuh PHP 8.0+; di Hostinger atur lewat hPanel → PHP Configuration)' ?></td></tr>
      <tr><td>Ekstensi PDO MySQL</td><td><?= status(extension_loaded('pdo_mysql')) ?></td></tr>
      <tr><td>Ekstensi mbstring</td><td><?= status(extension_loaded('mbstring')) ?></td></tr>
      <tr><td>Folder uploads/</td><td><?= status($uploads_ok) ?><?= $uploads_ok ? '' : ' (folder uploads/ harus ada dan bisa ditulis — di Hostinger umumnya permission 755)' ?></td></tr>
      <tr><td>config/koneksi-lokal.php</td><td><?= $lokal_ada ? '<span style="color:#15803d;font-weight:700">&#10004; Ada</span>' : '<span style="color:#6b7280;font-weight:700">Belum dibuat</span> — disarankan dibuat agar kredensial tidak ikut terhapus saat ZIP pembaruan di-extract' ?></td></tr>
    </table>
  </div>
</div>

<div class="kotak">
  <div class="kepala"><h2 style="font-size:15px;margin:0">Database (<?= esc(DB_NAME) ?> @ <?= esc(DB_HOST) ?>)</h2></div>
  <div class="isi">
    <table>
      <tr><td>Koneksi</td><td><?= status($koneksi_ok === true) ?><?= $pesan_galat !== '' ? '<div class="teknis">' . esc($pesan_galat) . '</div>' : '' ?></td></tr>
      <?php if ($koneksi_ok): ?>
      <?php foreach ($tabel_ada as $t => $ada): ?>
      <tr><td>Tabel <code><?= esc($t) ?></code></td><td><?= $ada ? '<span style="color:#15803d;font-weight:700">&#10004; Ada</span>' : '<span style="color:#d81b2a;font-weight:700">&#10008; Belum ada</span>' ?></td></tr>
      <?php endforeach; ?>
      <?php if ($tabel_ada['pengaturan'] ?? false): ?>
      <tr><td>Fitur Pengaturan Situs</td><td><span style="color:#15803d;font-weight:700">&#10004; Siap dipakai</span></td></tr>
      <?php else: ?>
      <tr><td>Fitur Pengaturan Situs</td><td>Tabel <code>pengaturan</code> akan <strong>dibuat otomatis</strong> saat halaman pertama dibuka (atau import <code>sql/migrasi-pengaturan.sql</code> manual).</td></tr>
      <?php endif; ?>
      <?php endif; ?>
    </table>
  </div>
</div>

<div class="kotak">
  <div class="kepala"><h2 style="font-size:15px;margin:0">Petunjuk cepat</h2></div>
  <div class="isi">
    <div class="petunjuk">
      <strong>Koneksi gagal?</strong> Buat berkas <code>config/koneksi-lokal.php</code> berisi:<br>
      <code>&lt;?php define('DB_HOST','localhost'); define('DB_USER','userDBAnda'); define('DB_PASS','sandiDBAnda'); define('DB_NAME','namaDBAnda');</code><br><br>
      <strong>Cukup 1 database</strong> — pakai database yang sudah ada. Untuk memasang
      fitur Pengaturan Situs tidak perlu import SQL apa pun: tabel <code>pengaturan</code>
      dibuat otomatis oleh aplikasi. Setelah semua status di atas OK, hapus berkas
      <code>cek-server.php</code> dan buka portal Anda.
    </div>
  </div>
</div>

</body>
</html>
