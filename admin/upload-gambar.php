<?php
/** Endpoint unggah gambar untuk editor isi berita (dipanggil via fetch). */
require_once __DIR__ . '/includes/kerangka.php';

// Endpoint fetch: balas JSON 401 (bukan redirect halaman) agar editor
// dapat menampilkan pesan yang jelas saat sesi berakhir.
if (!admin_aktif()) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(['ok' => false, 'pesan' => 'Sesi berakhir. Silakan masuk kembali.'], JSON_UNESCAPED_SLASHES);
    exit;
}

wajib_admin();

header('Content-Type: application/json; charset=utf-8');

function balas_json(array $data): void
{
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    balas_json(['ok' => false, 'pesan' => 'Metode permintaan tidak valid.']);
}

if (empty($_FILES['gambar']['name']) || ($_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    balas_json(['ok' => false, 'pesan' => 'Tidak ada berkas gambar yang diterima.']);
}

// Validasi tipe berdasarkan isi berkas (bukan sekadar nama/ekstensi)
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($_FILES['gambar']['tmp_name']);
$boleh = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

if (!isset($boleh[$mime])) {
    balas_json(['ok' => false, 'pesan' => 'Format gambar harus JPG, PNG, WEBP, atau GIF.']);
}
if ($_FILES['gambar']['size'] > 5 * 1024 * 1024) {
    balas_json(['ok' => false, 'pesan' => 'Ukuran gambar maksimal 5 MB.']);
}

if (!is_dir(ROOT_DIR . '/uploads')) {
    balas_json(['ok' => false, 'pesan' => 'Folder uploads/ tidak ditemukan di server.']);
}

$namaFile = 'uploads/artikel-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $boleh[$mime];
$tujuan   = ROOT_DIR . '/' . $namaFile;

if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $tujuan)) {
    balas_json(['ok' => false, 'pesan' => 'Gagal menyimpan berkas gambar ke folder uploads/.']);
}

// Path relatif aplikasi ("uploads/...") — konsisten dengan kolom cover tabel berita.
balas_json(['ok' => true, 'url' => $namaFile]);
