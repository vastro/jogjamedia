<?php
/**
 * Kerangka halaman admin: pemeriksaan sesi + kepala/ekor HTML admin.
 * Setiap halaman admin memanggil: wajib_admin(); admin_kepala('Judul');
 */
require_once __DIR__ . '/../../includes/fungsi.php';

function admin_kepala(string $judul, string $menu_aktif = ''): void
{
    $user = admin_aktif();
    $st = db()->query('SELECT COUNT(*) FROM komentar WHERE status = "pending"');
    $pending = (int)$st->fetchColumn();

    $menu = [
        'dashboard'  => ['index.php', 'Dashboard', '&#9635;'],
        'berita'     => ['berita.php', 'Kelola Berita', '&#9998;'],
        'kategori'   => ['kategori.php', 'Kategori', '&#9737;'],
        'komentar'   => ['komentar.php', 'Komentar', '&#9993;'],
        'akun'       => ['akun.php', 'Akun', '&#128100;'],
        'pengaturan' => ['pengaturan.php', 'Pengaturan', '&#9881;'],
    ];

    $aktif_kelas = static fn(string $key): string => $key === $menu_aktif ? ' class="aktif"' : '';
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($judul) ?> — Admin jogjamedia.id</title>
<?= tag_favicon() ?>
<link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
<?= style_tema() ?>
</head>
<body class="admin">
<div class="susunan-admin">

  <aside class="sidebar-admin">
    <a class="logo-admin" href="<?= u('admin/index.php') ?>">
      <?= logo_situs(38, 10) ?>
      <span class="nama">jogjamedia<span>.id</span></span>
    </a>
    <div class="sub-logo">Panel Administrator</div>
    <nav>
      <div class="grup">Menu Utama</div>
      <a href="<?= u('admin/index.php') ?>"<?= $aktif_kelas('dashboard') ?>>
        <span>&#9635;</span> Dashboard
      </a>
      <a href="<?= u('admin/berita.php') ?>"<?= $aktif_kelas('berita') ?>>
        <span>&#9998;</span> Kelola Berita
      </a>
      <a href="<?= u('admin/kategori.php') ?>"<?= $aktif_kelas('kategori') ?>>
        <span>&#9737;</span> Kategori
      </a>
      <a href="<?= u('admin/komentar.php') ?>"<?= $aktif_kelas('komentar') ?>>
        <span>&#9993;</span> Komentar
        <?php if ($pending > 0): ?><span class="lencana"><?= $pending ?></span><?php endif; ?>
      </a>
      <a href="<?= u('admin/akun.php') ?>"<?= $aktif_kelas('akun') ?>>
        <span>&#128100;</span> Akun
      </a>
      <?php if (($user['role'] ?? '') === 'admin'): ?>
      <a href="<?= u('admin/pengaturan.php') ?>"<?= $aktif_kelas('pengaturan') ?>>
        <span>&#9881;</span> Pengaturan
      </a>
      <?php endif; ?>
      <div class="grup">Situs</div>
      <a href="<?= u() ?>" target="_blank" rel="noopener"><span>&#10148;</span> Lihat Portal</a>
      <a href="<?= u('admin/login.php') ?>"><span>&#8689;</span> Halaman Login</a>
    </nav>
    <div class="info-user">
      <div class="nama-user"><?= esc($user['nama'] ?? '') ?></div>
      <div class="email-user"><?= esc($user['email'] ?? '') ?> &bull; <?= esc(ucfirst($user['role'] ?? '')) ?></div>
      <a href="<?= u('admin/logout.php') ?>" style="display:inline-block;margin-top:8px;color:#fca5a5;font-weight:700">&times; Keluar</a>
    </div>
  </aside>

  <main class="konten-admin">
    <div class="bar-top">
      <div>
        <h1><?= esc($judul) ?></h1>
        <div class="sub"><?= esc(tanggal_id(date('Y-m-d H:i:s'))) ?></div>
      </div>
    </div>
    <?php if ($flash = flash_ambil()): ?>
    <div class="pemberitahuan"><?= esc($flash) ?></div>
    <?php endif; ?>
<?php
}

function admin_ekor(array $skrip_tambahan = []): void
{
    ?>
  </main>
</div>
<?php foreach ($skrip_tambahan as $skrip): ?>
<script src="<?= asset($skrip) ?>"></script>
<?php endforeach; ?>
<script src="<?= asset('assets/js/admin.js') ?>"></script>
</body>
</html>
<?php
}
