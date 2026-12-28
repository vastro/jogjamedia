<?php
/**
 * Konfigurasi database — jogjamedia.id
 *
 * Cara pakai di XAMPP:
 *   1. Salin folder "jogjamedia" ke htdocs.
 *   2. Import sql/jogjamedia.sql lewat phpMyAdmin (buat database jogjamedia dulu).
 *   3. Sesuaikan user/password di bawah ini (default XAMPP: root tanpa password).
 *
 * Lingkungan sandbox akan otomatis memakai variabel lingkungan (DB_HOST dst.).
 */

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'jogjamedia');

/** Folder aplikasi (untuk URL). Otomatis terdeteksi, mis. /jogjamedia di htdocs. */
$jm_root_fs  = dirname(__DIR__); // path fisik root aplikasi
$jm_docroot  = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$jm_rel      = str_starts_with($jm_root_fs, $jm_docroot) ? substr($jm_root_fs, strlen($jm_docroot)) : '';
define('ROOT_DIR', $jm_root_fs);
define('BASE_URL', rtrim($jm_rel, '/'));

/** URL lengkap untuk path di dalam aplikasi. Contoh: u('artikel.php?slug=...') */
function u(string $path = ''): string
{
    return BASE_URL . ($path === '' ? '/' : '/' . ltrim($path, '/'));
}

/** Versi aset untuk cache-busting CSS/JS — naikkan setiap kali aset diubah. */
define('ASSET_VER', '2.1');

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

/** Koneksi PDO tunggal. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
