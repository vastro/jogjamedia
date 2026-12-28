<?php
/**
 * Kelola akun: daftar akun, tambah akun (khusus admin), hapus akun,
 * dan ubah password akun yang sedang masuk.
 */
require_once __DIR__ . '/includes/kerangka.php';
wajib_admin();

$user = admin_aktif();
$adalah_admin = ($user['role'] ?? '') === 'admin';

$kesalahan = [];

// ---------- Aksi ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string)($_POST['aksi'] ?? '');

    // Tambah akun baru (khusus administrator)
    if ($aksi === 'buat') {
        if (!$adalah_admin) {
            $kesalahan[] = 'Hanya administrator yang dapat menambah akun.';
        } else {
            $nama      = trim((string)($_POST['nama'] ?? ''));
            $username  = trim((string)($_POST['username'] ?? ''));
            $email     = trim((string)($_POST['email'] ?? ''));
            $role      = ($_POST['role'] ?? 'editor') === 'admin' ? 'admin' : 'editor';
            $password  = (string)($_POST['password'] ?? '');
            $konfirm   = (string)($_POST['password_konfirmasi'] ?? '');

            $kesalahan = validasi_akun($nama, $username, $email, $password, $konfirm, $role);
            if (!$kesalahan) {
                buat_akun($nama, $username, $email, $password, $role);
                flash_set('Akun "' . $username . '" berhasil dibuat.');
                redirect(u('admin/akun.php'));
            }
        }
    }

    // Ubah password akun yang sedang masuk
    if ($aksi === 'password') {
        $lama     = (string)($_POST['password_lama'] ?? '');
        $baru     = (string)($_POST['password_baru'] ?? '');
        $konfirm  = (string)($_POST['password_konfirmasi'] ?? '');

        $st = db()->prepare('SELECT * FROM admin WHERE id = ? LIMIT 1');
        $st->execute([(int)$user['id']]);
        $baris = $st->fetch();

        if (!$baris || !password_verify($lama, $baris['password'])) {
            $kesalahan[] = 'Password saat ini salah.';
        } elseif (strlen($baru) < 6) {
            $kesalahan[] = 'Password baru minimal 6 karakter.';
        } elseif ($baru !== $konfirm) {
            $kesalahan[] = 'Konfirmasi password tidak sama.';
        } else {
            $st = db()->prepare('UPDATE admin SET password = ? WHERE id = ?');
            $st->execute([password_hash($baru, PASSWORD_DEFAULT), (int)$user['id']]);
            flash_set('Password Anda berhasil diperbarui.');
            redirect(u('admin/akun.php'));
        }
    }

    // Hapus akun (khusus administrator, dengan pengaman)
    if ($aksi === 'hapus') {
        $id_hapus = (int)($_POST['id'] ?? 0);
        if (!$adalah_admin) {
            $kesalahan[] = 'Hanya administrator yang dapat menghapus akun.';
        } elseif ($id_hapus === (int)$user['id']) {
            $kesalahan[] = 'Anda tidak dapat menghapus akun yang sedang digunakan.';
        } else {
            $st = db()->prepare('SELECT nama FROM admin WHERE id = ? LIMIT 1');
            $st->execute([$id_hapus]);
            $target = $st->fetch();

            if (!$target) {
                $kesalahan[] = 'Akun tidak ditemukan.';
            } else {
                $st = db()->prepare('SELECT COUNT(*) FROM berita WHERE admin_id = ?');
                $st->execute([$id_hapus]);
                $jumlahBerita = (int)$st->fetchColumn();

                if ($jumlahBerita > 0) {
                    $kesalahan[] = 'Akun "' . $target['nama'] . '" masih memiliki ' . $jumlahBerita . ' berita. Pindahkan/hapus beritanya dahulu.';
                } else {
                    $st = db()->query('SELECT COUNT(*) FROM admin');
                    if ((int)$st->fetchColumn() <= 1) {
                        $kesalahan[] = 'Minimal harus tersisa satu akun di sistem.';
                    } else {
                        $st = db()->prepare('DELETE FROM admin WHERE id = ?');
                        $st->execute([$id_hapus]);
                        flash_set('Akun "' . $target['nama'] . '" berhasil dihapus.');
                        redirect(u('admin/akun.php'));
                    }
                }
            }
        }
    }
}

// ---------- Data ----------
$semua_akun = db()->query(
    'SELECT a.*, (SELECT COUNT(*) FROM berita b WHERE b.admin_id = a.id) AS jumlah_berita
     FROM admin a ORDER BY a.role = "admin" DESC, a.nama'
)->fetchAll();

admin_kepala('Akun', 'akun');
?>

<?php if ($kesalahan): ?>
<div class="pemberitahuan merah"><strong>Periksa kembali:</strong>
  <ul style="margin:6px 0 0 18px">
    <?php foreach ($kesalahan as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<div class="panel">
  <div class="kepala-panel">
    <h2>Daftar Akun</h2>
    <span style="font-size:12px;color:var(--muted)"><?= count($semua_akun) ?> akun terdaftar</span>
  </div>
  <table class="tabel">
    <tr><th>Nama</th><th>Username</th><th>Email</th><th>Peran</th><th>Berita</th><th>Terdaftar</th><?php if ($adalah_admin): ?><th>Aksi</th><?php endif; ?></tr>
    <?php foreach ($semua_akun as $a): ?>
    <tr<?= (int)$a['id'] === (int)$user['id'] ? ' style="background:#fffdf0"' : '' ?>>
      <td>
        <div class="judul-berita"><?= esc($a['nama']) ?><?= (int)$a['id'] === (int)$user['id'] ? ' <span class="lencana-tanda featured" style="background:#a16207">Anda</span>' : '' ?></div>
      </td>
      <td><?= esc($a['username']) ?></td>
      <td><?= esc($a['email']) ?></td>
      <td><span class="lencana-status <?= esc($a['role']) ?>"><?= esc(ucfirst($a['role'])) ?></span></td>
      <td><?= angka_id((int)$a['jumlah_berita']) ?></td>
      <td><?= esc(tanggal_pendek($a['created_at'])) ?></td>
      <?php if ($adalah_admin): ?>
      <td>
        <?php if ((int)$a['id'] !== (int)$user['id']): ?>
        <form method="post" action="<?= u('admin/akun.php') ?>" onsubmit="return konfirmasi(event, 'Hapus akun &quot;<?= esc($a['nama']) ?>&quot;? Akun yang masih memiliki berita tidak dapat dihapus.')">
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
          <button class="btn kecil merah" type="submit">Hapus</button>
        </form>
        <?php else: ?>
        <span style="color:var(--muted);font-size:12.5px">&mdash;</span>
        <?php endif; ?>
      </td>
      <?php endif; ?>
    </tr>
    <?php endforeach; ?>
  </table>
</div>

<div style="display:grid;grid-template-columns:1.2fr 1fr;gap:24px;align-items:start" class="dua-kolom">
  <?php if ($adalah_admin): ?>
  <div class="panel">
    <div class="kepala-panel"><h2>Tambah Akun</h2></div>
    <div class="badan-panel">
      <form method="post" action="<?= u('admin/akun.php') ?>" class="form-berita">
        <input type="hidden" name="aksi" value="buat">
        <div class="baris-2">
          <div>
            <label>Nama Lengkap *</label>
            <input type="text" name="nama" required maxlength="100" placeholder="mis. Rizal Fahmi Nugroho" value="<?= esc($_POST['nama'] ?? '') ?>">
          </div>
          <div>
            <label>Username *</label>
            <input type="text" name="username" required minlength="3" maxlength="50" placeholder="huruf, angka, garis bawah" value="<?= esc($_POST['username'] ?? '') ?>">
          </div>
        </div>
        <label>Email *</label>
        <input type="email" name="email" required maxlength="120" placeholder="nama@jogjamedia.id" value="<?= esc($_POST['email'] ?? '') ?>">
        <div class="baris-2">
          <div>
            <label>Password *</label>
            <input type="password" name="password" required minlength="6" maxlength="100" placeholder="minimal 6 karakter">
          </div>
          <div>
            <label>Ulangi Password *</label>
            <input type="password" name="password_konfirmasi" required minlength="6" maxlength="100" placeholder="ulangi password">
          </div>
        </div>
        <label>Peran *</label>
        <select name="role">
          <option value="editor">Editor — menulis &amp; mengelola berita</option>
          <option value="admin">Administrator — akses penuh termasuk akun</option>
        </select>
        <div style="margin-top:16px">
          <button class="btn" type="submit">+ Buat Akun</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="panel">
    <div class="kepala-panel"><h2>Ubah Password Saya</h2></div>
    <div class="badan-panel">
      <form method="post" action="<?= u('admin/akun.php') ?>" class="form-berita">
        <input type="hidden" name="aksi" value="password">
        <label>Password Saat Ini *</label>
        <input type="password" name="password_lama" required maxlength="100" placeholder="password yang sedang dipakai">
        <label>Password Baru *</label>
        <input type="password" name="password_baru" required minlength="6" maxlength="100" placeholder="minimal 6 karakter">
        <label>Ulangi Password Baru *</label>
        <input type="password" name="password_konfirmasi" required minlength="6" maxlength="100" placeholder="ulangi password baru">
        <div style="margin-top:16px">
          <button class="btn" type="submit">Simpan Password</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php admin_ekor(); ?>
