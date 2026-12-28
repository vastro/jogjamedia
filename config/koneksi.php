<?php
/**
 * Konfigurasi database — jogjamedia.id
 *
 * Cara pakai di XAMPP:
 *   1. Salin folder "jogjamedia" ke htdocs.
 *   2. Import sql/jogjamedia.sql lewat phpMyAdmin (buat database jogjamedia dulu).
 *   3. Sesuaikan user/password di bawah ini (default XAMPP: root tanpa password).
 *
 * Cara pakai di HOSTING (Hostinger dll.) — cukup 1 database:
 *   1. Buat berkas `config/koneksi-lokal.php` (tidak ada di ZIP, jadi TIDAK
 *      ikut terhapus saat ZIP pembaruan di-extract) berisi:
 *
 *      <?php
 *      define('DB_HOST', 'localhost');
 *      define('DB_USER', 'u123456789_admin');
 *      define('DB_PASS', 'passwordDatabaseAnda');
 *      define('DB_NAME', 'u123456789_jogjamedia');
 *
 *   2. Berkas ini memakai nilai tersebut. Tabel `pengaturan` (fitur Pengaturan
 *      Situs) dibuat OTOMATIS di database yang sudah ada — tidak perlu import
 *      SQL apa pun saat memperbarui aplikasi.
 *
 * Lingkungan sandbox akan otomatis memakai variabel lingkungan (DB_HOST dst.).
 */

/* ---------------------- Kompatibilitas PHP 7.4+ ---------------------- */
/* Fungsi khusus PHP 8 disediakan versi cadangannya agar aplikasi tetap
   berjalan di PHP 7.4 (direkomendasikan tetap PHP 8.1+). */

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}
if (!function_exists('str_ends_with')) {
    function str_ends_with(string $haystack, string $needle): bool
    {
        return $needle === '' || substr($haystack, -strlen($needle)) === $needle;
    }
}

/* ---------------------- Kredensial database ---------------------- */

/** Override pribadi untuk hosting — buat berkas ini sendiri, tidak ada di ZIP. */
if (is_file(__DIR__ . '/koneksi-lokal.php')) {
    require __DIR__ . '/koneksi-lokal.php';
}

if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: '3306');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') ?: '');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'jogjamedia');

/** Folder aplikasi (untuk URL). Otomatis terdeteksi, mis. /jogjamedia di htdocs. */
$jm_root_fs  = dirname(__DIR__); // path fisik root aplikasi
$jm_docroot  = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$jm_rel      = str_starts_with($jm_root_fs, $jm_docroot) ? substr($jm_root_fs, strlen($jm_docroot)) : '';
define('ROOT_DIR', $jm_root_fs);
define('BASE_URL', rtrim($jm_rel, '/'));

/** URL lengkap untuk path di dalam aplikasi. Contoh: u('kategori.php?slug=...') */
function u(string $path = ''): string
{
    return BASE_URL . ($path === '' ? '/' : '/' . ltrim($path, '/'));
}

/** URL artikel dengan akhiran .html — contoh: /peristiwa-di-jogja.html.
 *  Pemetaan /slug.html -> artikel.php?slug=slug ditangani .htaccess (Apache/
 *  Hostinger) atau router server uji; URL lama artikel.php?slug= tetap sah. */
function url_artikel(string $slug): string
{
    return u($slug) . '.html';
}

/** Versi aset untuk cache-busting CSS/JS — naikkan setiap kali aset diubah. */
define('ASSET_VER', '2.2');

/** URL aset statis dengan nomor versi agar browser memuat salinan terbaru. */
function asset(string $path): string
{
    return u($path) . '?v=' . ASSET_VER;
}

/** URL absolut (host + path) untuk meta/OG & tombol berbagi. */
define('SITE_URL', (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http') . '://'
    . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL);

function url_absolut(string $path = ''): string
{
    return SITE_URL . ($path === '' ? '/' : '/' . ltrim($path, '/'));
}

/**
 * Halaman ramah saat koneksi database gagal — menggantikan halaman putih 500.
 * Menjelaskan penyebab paling umum dan cara memperbaikinya.
 */
function halaman_kesalahan_db(string $pesan_teknis): void
{
    if (!headers_sent()) http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    // Jangan pernah menampilkan sandi di halaman
    $pesan_teknis = DB_PASS !== '' ? str_replace(DB_PASS, '••••••', $pesan_teknis) : $pesan_teknis;
    $pesan = htmlspecialchars($pesan_teknis, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Koneksi Database Gagal — jogjamedia.id</title>
<style>
  body{font-family:system-ui,Segoe UI,Arial,sans-serif;background:#f4f5f7;color:#16181d;margin:0;padding:24px 16px}
  .kotak{max-width:680px;margin:40px auto;background:#fff;border-radius:12px;box-shadow:0 6px 18px rgba(16,20,35,.12);overflow:hidden}
  .kepala{background:#d81b2a;color:#fff;padding:18px 24px}
  .kepala h1{font-size:20px;margin:0}
  .isi{padding:22px 24px}
  .isi p{margin:0 0 12px;line-height:1.6;font-size:14.5px}
  ol{margin:0 0 14px;padding-left:22px}
  li{margin-bottom:8px;line-height:1.55;font-size:14px}
  code{background:#f1f3f5;border-radius:4px;padding:1px 6px;font-size:13px}
  .teknis{background:#fff5f5;border:1px solid #f2c4c8;border-radius:8px;padding:12px 14px;font-family:monospace;font-size:12.5px;word-break:break-word;color:#a01220;margin-top:6px}
</style>
</head>
<body>
<div class="kotak">
  <div class="kepala"><h1>Koneksi Database Gagal</h1></div>
  <div class="isi">
    <p>Situs tidak dapat terhubung ke database MySQL. Penyebab paling umum:</p>
    <ol>
      <li><strong>Kredensial belum diisi / terhapus</strong> — setiap kali ZIP pembaruan
      di-extract, berkas <code>config/koneksi.php</code> kembali ke bawaan.
      Buat berkas <code>config/koneksi-lokal.php</code> berisi kredensial Anda
      (berkas ini tidak pernah ikut terhapus):</li>
    </ol>
    <p style="margin-top:-4px"><code>&lt;?php define('DB_USER','userDB'); define('DB_PASS','sandiDB'); define('DB_NAME','namaDB');</code></p>
    <ol start="2">
      <li><strong>Database belum di-import</strong> — cukup 1 database: pilih database
      yang sudah ada di phpMyAdmin, lalu import <code>sql/migrasi-pengaturan.sql</code>.
      Untuk instalasi baru, buat database kosong lalu import <code>sql/jogjamedia.sql</code>.</li>
      <li><strong>Database MySQL belum berjalan</strong> — di XAMPP pastikan MySQL aktif;
      di Hostinger cek hPanel → Databases.</li>
    </ol>
    <p>Setelah memperbaiki, muat ulang halaman ini.</p>
    <p class="teknis">Detail teknis: {$pesan}</p>
  </div>
</div>
</body>
</html>
HTML;
    exit;
}

/** Koneksi PDO tunggal. Gagal koneksi menampilkan halaman ramah (bukan putih). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            halaman_kesalahan_db($e->getMessage());
        }
    }
    return $pdo;
}
