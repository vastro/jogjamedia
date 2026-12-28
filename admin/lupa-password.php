<?php
/**
 * Lupa password — reset dengan konfirmasi username + email terdaftar.
 * Tanpa pengiriman email: pengguna membuktikan kepemilikan akun dengan
 * mencocokkan username DAN email, lalu langsung memasang password baru.
 */
require_once __DIR__ . '/../includes/fungsi.php';

session_start_aman();

// Sudah login? tidak perlu reset password.
if (admin_aktif()) redirect(u('admin/index.php'));

$langkah = 1;
$error   = null;
$akun    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string)($_POST['aksi'] ?? '');

    // Langkah 1: cari akun berdasarkan username + email yang cocok
    if ($aksi === 'cari') {
        $username = trim((string)($_POST['username'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));

        if ($username === '' || $email === '') {
            $error = 'Username dan email wajib diisi.';
        } else {
            $st = db()->prepare('SELECT * FROM admin WHERE username = ? OR email = ? LIMIT 1');
            $st->execute([$username, $username]);
            $akun = $st->fetch();

            if (!$akun || strcasecmp((string)$akun['email'], $email) !== 0) {
                $error = 'Kombinasi username dan email tidak cocok dengan akun manapun.';
                $akun = null;
            } else {
                $langkah = 2;
            }
        }
    }

    // Langkah 2: pasang password baru (identitas diverifikasi ulang dari basis data)
    if ($aksi === 'reset') {
        $username = trim((string)($_POST['username'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $baru     = (string)($_POST['password_baru'] ?? '');
        $konfirm  = (string)($_POST['password_konfirmasi'] ?? '');

        $st = db()->prepare('SELECT * FROM admin WHERE username = ? AND email = ? LIMIT 1');
        $st->execute([$username, $email]);
        $akun = $st->fetch();

        if (!$akun) {
            $error   = 'Sesi reset tidak valid. Silakan ulangi dari awal.';
            $langkah = 1;
        } elseif (strlen($baru) < 6) {
            $error   = 'Password baru minimal 6 karakter.';
            $langkah = 2;
        } elseif ($baru !== $konfirm) {
            $error   = 'Konfirmasi password tidak sama dengan password baru.';
            $langkah = 2;
        } else {
            $st = db()->prepare('UPDATE admin SET password = ? WHERE id = ?');
            $st->execute([password_hash($baru, PASSWORD_DEFAULT), (int)$akun['id']]);
            flash_set('Password berhasil diubah. Silakan masuk dengan password baru Anda.');
            redirect(u('admin/login.php'));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lupa Password — jogjamedia.id</title>
<link rel="icon" type="image/svg+xml" href="<?= u('assets/img/favicon.svg') ?>">
<link rel="stylesheet" href="<?= u('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= u('assets/css/admin.css') ?>">
</head>
<body class="admin">

<div class="halaman-login">
  <div class="kartu-login">
    <a class="logo" href="<?= u('admin/login.php') ?>">
      <span class="kotak">JM</span>
      <span class="teks">
        <span class="nama" style="font-size:20px">jogjamedia<span>.id</span></span><br>
        <span class="slogan">Panel Administrator</span>
      </span>
    </a>
    <h1>Lupa Password</h1>
    <p class="sub"><?= $langkah === 1 ? 'Masukkan username dan email akun Anda untuk verifikasi.' : 'Buat password baru untuk akun Anda.' ?></p>

    <?php if ($error): ?>
    <div class="pemberitahuan merah"><?= esc($error) ?></div>
    <?php endif; ?>

    <?php if ($langkah === 1): ?>
    <form method="post" action="<?= u('admin/lupa-password.php') ?>">
      <input type="hidden" name="aksi" value="cari">

      <label for="username">Username atau Email</label>
      <input type="text" id="username" name="username" placeholder="mis. admin" required autofocus maxlength="120">

      <label for="email">Email Terdaftar</label>
      <input type="email" id="email" name="email" placeholder="nama@jogjamedia.id" required maxlength="120">

      <button class="btn" type="submit">Verifikasi Akun &rarr;</button>
    </form>

    <?php else: ?>
    <div class="pemberitahuan">
      Akun ditemukan: <strong><?= esc($akun['nama']) ?></strong> (<?= esc($akun['username']) ?> &bull; <?= esc($akun['email']) ?>)
    </div>
    <form method="post" action="<?= u('admin/lupa-password.php') ?>">
      <input type="hidden" name="aksi" value="reset">
      <input type="hidden" name="username" value="<?= esc($akun['username']) ?>">
      <input type="hidden" name="email" value="<?= esc($akun['email']) ?>">

      <label for="password_baru">Password Baru</label>
      <input type="password" id="password_baru" name="password_baru" placeholder="minimal 6 karakter" required minlength="6" maxlength="100" autofocus>

      <label for="password_konfirmasi">Ulangi Password Baru</label>
      <input type="password" id="password_konfirmasi" name="password_konfirmasi" placeholder="ulangi password baru" required minlength="6" maxlength="100">

      <button class="btn" type="submit">Simpan Password Baru</button>
    </form>
    <?php endif; ?>

    <p class="catatan">
      <a href="<?= u('admin/login.php') ?>" style="color:var(--brand);font-weight:700">&larr; Kembali ke halaman login</a>
    </p>
  </div>
</div>

</body>
</html>
