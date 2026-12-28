<?php
/**
 * Fungsi bantu umum — jogjamedia.id
 */
require_once __DIR__ . '/../config/koneksi.php';

/** Escape output HTML. */
function esc(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Baca flash message lalu hapus. */
function flash_ambil(): ?string
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
function flash_set(string $msg): void
{
    $_SESSION['flash'] = $msg;
}

/** Redirect lalu berhenti. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ------------------------------ Tanggal & waktu ------------------------------ */

const HARI_ID    = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const BULAN_ID   = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

/** "Senin, 28 Desember 2026" */
function tanggal_id(?string $dt): string
{
    if (!$dt) return '-';
    $ts = strtotime($dt);
    return sprintf('%s, %d %s %d', HARI_ID[(int)date('w', $ts)], (int)date('j', $ts), BULAN_ID[(int)date('n', $ts)], (int)date('Y', $ts));
}

/** "28 Des 2026 • 14:35 WIB" */
function tanggal_pendek(?string $dt): string
{
    if (!$dt) return '-';
    $ts = strtotime($dt);
    return sprintf('%d %s %d • %s WIB', (int)date('j', $ts), substr(BULAN_ID[(int)date('n', $ts)], 0, 3), (int)date('Y', $ts), date('H:i', $ts));
}

/** "5 menit lalu", "kemarin", "3 hari lalu" */
function waktu_lalu(?string $dt): string
{
    if (!$dt) return '';
    $selisih = time() - strtotime($dt);
    if ($selisih < 60)       return 'baru saja';
    if ($selisih < 3600)     return floor($selisih / 60) . ' menit lalu';
    if ($selisih < 86400)    return floor($selisih / 3600) . ' jam lalu';
    $hari = floor($selisih / 86400);
    if ($hari === 1)         return 'kemarin';
    if ($hari < 7)           return $hari . ' hari lalu';
    if ($hari < 30)          return floor($hari / 7) . ' pekan lalu';
    return tanggal_pendek($dt);
}

/** 12545 -> "12,5 rb" */
function format_views(int $n): string
{
    if ($n >= 1000000) return number_format($n / 1000000, 1, ',', '') . ' jt';
    if ($n >= 1000)    return number_format($n / 1000, 1, ',', '') . ' rb';
    return (string)$n;
}

function angka_id(int $n): string
{
    return number_format($n, 0, ',', '.');
}

/* ------------------------------ Slug & teks ------------------------------ */

function slugify(string $teks): string
{
    $t = strtolower(trim($teks));
    // transliterasi sederhana
    $t = strtr($t, ['à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n']);
    $t = preg_replace('/[^a-z0-9\s-]/', '', $t);
    $t = preg_replace('/[\s-]+/', '-', trim($t));
    return $t ?: 'berita-' . time();
}

function potong(string $teks, int $panjang = 150): string
{
    $teks = trim(preg_replace('/\s+/', ' ', $teks));
    return mb_strlen($teks) > $panjang ? mb_substr($teks, 0, $panjang) . '…' : $teks;
}

/** Paragraf isi berita menjadi <p>. */
function paragraf(string $isi): string
{
    $bagian = preg_split('/\R{1,}/', trim($isi));
    $html = '';
    foreach ($bagian as $b) {
        $b = trim($b);
        if ($b === '') continue;
        $html .= '<p>' . esc($b) . '</p>';
    }
    return $html;
}

/**
 * Bersihkan HTML isi berita (hasil editor) agar aman ditampilkan:
 * hanya tag & atribut pada daftar putih yang dipertahankan.
 */
function bersihkan_html(string $html): string
{
    $html = trim($html);
    if ($html === '') return '';

    $izin_tag = [
        'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'del', 'sub', 'sup', 'hr',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre',
        'ul', 'ol', 'li', 'a', 'img', 'figure', 'figcaption', 'span', 'div',
        'table', 'thead', 'tbody', 'tr', 'th', 'td', 'caption',
    ];
    $izin_attr = [
        'a'   => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading'],
        'td'  => ['colspan', 'rowspan'],
        'th'  => ['colspan', 'rowspan'],
    ];

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $badan = $doc->getElementsByTagName('body')->item(0);
    if (!$badan) return esc($html); // gagal parsing: tampilkan sebagai teks polos

    $proses = function ($node) use (&$proses, $izin_tag, $izin_attr) {
        // iterasi mundur: indeks tetap valid saat node dihapus/dipindah
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $anak = $node->childNodes->item($i);

            // hapus komentar & instruksi proses
            if ($anak->nodeType === XML_COMMENT_NODE || $anak->nodeType === XML_PI_NODE) {
                $node->removeChild($anak);
                continue;
            }
            if ($anak->nodeType !== XML_ELEMENT_NODE) continue;

            $tag = strtolower($anak->tagName);

            // Tag di luar daftar putih (mis. script/style/iframe): buang seluruh
            // isinya agar teks di dalamnya tidak lolos.
            if (!in_array($tag, $izin_tag, true)) {
                $node->removeChild($anak);
                continue;
            }

            // Atribut: hanya daftar putih per tag
            for ($j = $anak->attributes->length - 1; $j >= 0; $j--) {
                $attr  = $anak->attributes->item($j);
                $nama  = strtolower($attr->nodeName);
                $boleh = $izin_attr[$tag] ?? [];
                if (!in_array($nama, $boleh, true)) {
                    $anak->removeAttributeNode($attr);
                    continue;
                }
                // href/src: tolak skema berbahaya (javascript:, data:, dst.);
                // path relatif seperti "uploads/foto.png" tetap diperbolehkan
                if ($nama === 'href' || $nama === 'src') {
                    $nilai = trim($attr->nodeValue);
                    if (preg_match('/^(\s*(?:javascript|data|vbscript|file|blob)\s*:)/i', $nilai)) {
                        $anak->removeAttributeNode($attr);
                    }
                }
            }

            $proses($anak);
        }
    };
    $proses($badan);

    $bagian = [];
    foreach ($badan->childNodes as $anak) {
        $bagian[] = $doc->saveHTML($anak);
    }
    return trim(implode('', $bagian));
}

/** Pola deteksi HTML "sungguhan" (nama tag dikenal) — membedakan konten editor
 *  dari teks polos konten lama, mis. "5 < 10" atau "<dua>" tidak dianggap tag. */
const POLA_TAG_HTML = '/<\/?(?:p|div|span|br|b|strong|i|em|u|s|strike|del|ins|sub|sup|hr|h[1-6]|blockquote|pre|ul|ol|li|a|img|figure|figcaption|table|thead|tbody|tr|th|td|caption|font|section|article|mark|small|center)\b[\s>\/]/i';

/**
 * Tampilkan isi berita di halaman publik:
 * konten editor (HTML) dibersihkan dulu; konten lama (teks polos) tetap
 * dirapikan menjadi paragraf.
 */
function tampilkan_isi(string $isi): string
{
    if (trim($isi) === '') return '';
    return preg_match(POLA_TAG_HTML, $isi) ? bersihkan_html($isi) : paragraf($isi);
}

function tags_array(?string $tags): array
{
    if (!$tags) return [];
    $hasil = array_filter(array_map('trim', explode(',', $tags)));
    return array_values($hasil);
}

/* ------------------------------ Sesi & admin ------------------------------ */

function session_start_aman(): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function admin_aktif(): ?array
{
    session_start_aman();
    return $_SESSION['admin'] ?? null;
}

function wajib_admin(): void
{
    if (!admin_aktif()) redirect(u('admin/login.php'));
}

/* ------------------------------ Akun admin ------------------------------ */

/** Validasi data akun; kembalikan daftar pesan kesalahan (kosong = valid). */
function validasi_akun(string $nama, string $username, string $email, string $password, string $konfirmasi, string $role, int $abaikan_id = 0): array
{
    $kesalahan = [];
    if ($nama === '') $kesalahan[] = 'Nama lengkap wajib diisi.';
    if ($username === '') {
        $kesalahan[] = 'Username wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $kesalahan[] = 'Username hanya boleh huruf, angka, dan garis bawah (3–50 karakter).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $kesalahan[] = 'Format email tidak valid.';
    if (strlen($password) < 6) $kesalahan[] = 'Password minimal 6 karakter.';
    if ($password !== $konfirmasi) $kesalahan[] = 'Konfirmasi password tidak sama.';
    if (!in_array($role, ['admin', 'editor'], true)) $kesalahan[] = 'Peran akun tidak dikenal.';
    if ($kesalahan) return $kesalahan;

    $st = db()->prepare('SELECT id FROM admin WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1');
    $st->execute([$username, $email, $abaikan_id]);
    if ($st->fetch()) $kesalahan[] = 'Username atau email sudah dipakai akun lain.';
    return $kesalahan;
}

/** Simpan akun baru ke tabel admin (password di-hash otomatis). */
function buat_akun(string $nama, string $username, string $email, string $password, string $role): void
{
    $st = db()->prepare('INSERT INTO admin (nama, username, email, password, role) VALUES (?, ?, ?, ?, ?)');
    $st->execute([$nama, $username, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
}

/* ------------------------------ Query berita ------------------------------ */

const KOLOM_BERITA = 'b.id, b.judul, b.slug, b.ringkasan, b.isi, b.cover, b.tags, b.status, b.headline, b.featured, b.views, b.kategori_id, b.published_at, b.created_at, k.nama AS kategori, k.slug AS kategori_slug, a.nama AS penulis';

/** Berita terbit + filter opsional. $limit boleh "4" atau "8 OFFSET 8". */
function q_berita(string $ekstra = '', string $urut = 'b.published_at DESC', array $params = [], string $limit = ''): array
{
    $sql = 'SELECT ' . KOLOM_BERITA . ' FROM berita b
            JOIN kategori k ON k.id = b.kategori_id
            JOIN admin a ON a.id = b.admin_id
            WHERE b.status = "publish" ' . $ekstra . ' ORDER BY ' . $urut
        . ($limit !== '' ? ' LIMIT ' . $limit : '');
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function q_berita_satu(string $ekstra = '', array $params = []): ?array
{
    $rows = q_berita($ekstra, 'b.published_at DESC', $params, '1');
    return $rows[0] ?? null;
}

/** Naikkan pembaca. */
function tambah_views(int $id): void
{
    $st = db()->prepare('UPDATE berita SET views = views + 1 WHERE id = ?');
    $st->execute([$id]);
}

/** Semua kategori terurut nama. */
function q_semua_kategori(): array
{
    return db()->query('SELECT * FROM kategori ORDER BY nama')->fetchAll();
}

/** Tampilkan cover dengan fallback awalan kategori. */
function cover_or_fallback(array $b, string $kelas = ''): string
{
    if (!empty($b['cover'])) {
        return '<img class="' . esc($kelas) . '" src="' . esc(u($b['cover'])) . '" alt="' . esc($b['judul']) . '" loading="lazy">';
    }
    $awal = mb_strtoupper(mb_substr($b['kategori'] ?? 'JM', 0, 2));
    return '<div class="' . esc($kelas) . ' cover-fallback"><span>' . esc($awal) . '</span></div>';
}
