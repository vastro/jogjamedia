<?php
/**
 * Buat akun baru (registrasi) — halaman publik dari tautan login admin.
 * Akun baru langsung dapat dipakai untuk masuk ke dashboard.
 */
require_once __DIR__ . '/../includes/fungsi.php';

session_start_aman();

// Sudah login? langsung dashboard.
if (admin_aktif()) redirect(u('admin/index.php'));

$kesalahan = [];
$isi_lama  = ['nama' => '', 'username' => '', 'email' => '', 'role' => 'editor'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isi_lama = [
        'nama'     => trim((string)($_POST['nama'] ?? '')),
        'username' => trim((string)($_POST['username'] ?? '')),
        'email'    => trim((string)($_POST['email'] ?? '')),
        'role'     => ($_POST['role'] ?? 'editor') === 'admin' ? 'admin' : 'editor',
    ];
    $password   = (string)($_POST['password'] ?? '');
    $konfirmasi = (string)($_POST['password_konfirmasi'] ?? '');

    $kesalahan = validasi_akun(
        $isi_lama['nama'], $isi_lama['username'], $isi_lama['email'],
        $password, $konfirmasi, $isi_lama['role']
    );

    if (!$kesalahan) {
        buat_akun($isi_lama['nama'], $isi_lama['username'], $isi_lama['email'], $password, $isi_lama['role']);
        flash_set('Akun "' . $isi_lama['username'] . '" berhasil dibuat. Silakan masuk.');
        redirect(u('admin/login.php'));
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Buat Akun Admin — jogjamedia.id</title>
<link rel="icon" type="image/svg+xml" href="<?= u('assets/img/favicon.svg') ?>">
<link rel="stylesheet" href="<?= u('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= u('assets/css/admin.css') ?>">
</head>
<body class="admin">

<div class="halaman-login">
  <div class="kartu-login kartu-lebar">
    <a class="logo" href="<?= u('admin/login.php') ?>">
      <span class="kotak">JM</span>
      <span class="teks">
        <span class="nama" style="font-size:20px">jogjamedia<span>.id</span></span><br>
        <span class="slogan">Panel Administrator</span>
      </span>
    </a>
    <h1>Buat Akun Baru</h1>
    <p class="sub">Daftarkan akun administrator atau editor untuk mengelola portal.</p>

    <?php if ($kesalahan): ?>
    <div class="pemberitahuan merah"><strong>Periksa kembali:</strong>
      <ul style="margin:6px 0 0 18px">
        <?php foreach ($kesalahan as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <form method="post" action="<?= u('admin/buat-akun.php') ?>">
      <label for="nama">Nama Lengkap</label>
      <input type="text" id="nama" name="nama" placeholder="mis. Dyah Ayu Prameswari" required maxlength="100" value="<?= esc($isi_lama['nama']) ?>" autofocus>

      <label for="username">Username</label>
      <input type="text" id="username" name="username" placeholder="huruf, angka, garis bawah (min. 3)" required minlength="3" maxlength="50" value="<?= esc($isi_lama['username']) ?>">

      <label for="email">Email</label>
      <input type="email" id="email" name="email" placeholder="nama@jogjamedia.id" required maxlength="120" value="<?= esc($isi_lama['email']) ?>">

      <label for="role">Peran Akun</label>
      <select id="role" name="role">
        <option value="editor"<?= $isi_lama['role'] === 'editor' ? ' selected' : '' ?>>Editor — menulis &amp; mengelola berita</option>
        <option value="admin"<?= $isi_lama['role'] === 'admin' ? ' selected' : '' ?>>Administrator — akses penuh termasuk akun</option>
      </select>

      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="minimal 6 karakter" required minlength="6" maxlength="100">

      <label for="password_konfirmasi">Ulangi Password</label>
      <input type="password" id="password_konfirmasi" name="password_konfirmasi" placeholder="ulangi password" required minlength="6" maxlength="100">

      <button class="btn" type="submit">Daftarkan Akun &rarr;</button>
    </form>

    <p class="catatan">
      Sudah punya akun?
      <a href="<?= u('admin/login.php') ?>" style="color:var(--brand);font-weight:700">Masuk di sini</a><br>
      <a href="<?= u() ?>" style="color:var(--muted)">&larr; Kembali ke portal</a>
    </p>
  </div>
</div>

</body>
</html>
