<?php
/** Login admin — sesi berbasis username/password. */
require_once __DIR__ . '/../includes/fungsi.php';

session_start_aman();

// Sudah login? langsung dashboard.
if (admin_aktif()) redirect(u('admin/index.php'));

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $st = db()->prepare('SELECT * FROM admin WHERE username = ? OR email = ? LIMIT 1');
    $st->execute([$username, $username]);
    $admin = $st->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = [
            'id'       => (int)$admin['id'],
            'nama'     => $admin['nama'],
            'email'    => $admin['email'],
            'username' => $admin['username'],
            'role'     => $admin['role'],
        ];
        redirect(u('admin/index.php'));
    }
    $error = 'Username atau password salah. Silakan coba lagi.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Admin — jogjamedia.id</title>
<link rel="icon" type="image/svg+xml" href="<?= u('assets/img/favicon.svg') ?>">
<link rel="stylesheet" href="<?= u('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= u('assets/css/admin.css') ?>">
</head>
<body class="admin">

<div class="halaman-login">
  <form class="kartu-login" method="post" action="<?= u('admin/login.php') ?>">
    <a class="logo" href="<?= u() ?>">
      <span class="kotak">JM</span>
      <span class="teks">
        <span class="nama" style="font-size:20px">jogjamedia<span>.id</span></span><br>
        <span class="slogan">Panel Administrator</span>
      </span>
    </a>
    <h1>Masuk ke Dashboard</h1>
    <p class="sub">Kelola berita, kategori, dan komentar portal.</p>

    <?php if ($flash = flash_ambil()): ?>
    <div class="pemberitahuan"><?= esc($flash) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="pemberitahuan merah"><?= esc($error) ?></div>
    <?php endif; ?>

    <label for="username">Username atau Email</label>
    <input type="text" id="username" name="username" placeholder="admin" required autofocus maxlength="120">

    <label for="password">Password</label>
    <input type="password" id="password" name="password" placeholder="••••••••" required maxlength="100">

    <button class="btn" type="submit">Masuk &rarr;</button>

    <div class="tautan-login">
      <a href="<?= u('admin/lupa-password.php') ?>">Lupa password?</a>
      <span>&bull;</span>
      <a href="<?= u('admin/buat-akun.php') ?>">Buat akun</a>
    </div>
    <p class="catatan">
      <a href="<?= u() ?>" style="color:var(--brand);font-weight:700">&larr; Kembali ke portal</a>
    </p>
  </form>
</div>

</body>
</html>
