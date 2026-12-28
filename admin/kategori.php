<?php
/** Kelola kategori: tambah, edit, hapus. */
require_once __DIR__ . '/includes/kerangka.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $nama = trim((string)($_POST['nama'] ?? ''));
    $deskripsi = trim((string)($_POST['deskripsi'] ?? ''));

    if ($aksi === 'hapus' && $id > 0) {
        $st = db()->prepare('SELECT COUNT(*) FROM berita WHERE kategori_id = ?');
        $st->execute([$id]);
        $jumlah = (int)$st->fetchColumn();
        if ($jumlah > 0) {
            flash_set('Kategori tidak bisa dihapus karena masih memiliki ' . angka_id($jumlah) . ' berita. Pindahkan/ hapus beritanya terlebih dahulu.');
        } else {
            db()->prepare('DELETE FROM kategori WHERE id = ?')->execute([$id]);
            flash_set('Kategori berhasil dihapus.');
        }
    } elseif (($aksi === 'tambah' || $aksi === 'edit') && $nama !== '') {
        $slug = slugify($nama);
        // pastikan slug & nama unik
        $st = db()->prepare('SELECT id FROM kategori WHERE (slug = ? OR nama = ?) AND id <> ? LIMIT 1');
        $st->execute([$slug, $nama, $id]);
        if ($st->fetch()) {
            flash_set('Nama atau slug kategori sudah dipakai. Gunakan nama lain.');
        } else {
            if ($aksi === 'tambah') {
                db()->prepare('INSERT INTO kategori (nama, slug, deskripsi) VALUES (?, ?, ?)')
                   ->execute([$nama, $slug, $deskripsi ?: null]);
                flash_set('Kategori "' . $nama . '" berhasil ditambahkan.');
            } else {
                db()->prepare('UPDATE kategori SET nama = ?, slug = ?, deskripsi = ? WHERE id = ?')
                   ->execute([$nama, $slug, $deskripsi ?: null, $id]);
                flash_set('Kategori berhasil diperbarui.');
            }
        }
    }
    redirect(u('admin/kategori.php'));
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM kategori WHERE id = ? LIMIT 1');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}

$kategori = db()->query(
    'SELECT k.*, COUNT(b.id) AS jumlah_berita
     FROM kategori k LEFT JOIN berita b ON b.kategori_id = k.id
     GROUP BY k.id ORDER BY k.nama'
)->fetchAll();

admin_kepala('Kategori Berita', 'kategori');
?>

<div style="display:grid;grid-template-columns:1.5fr 1fr;gap:24px;align-items:start" class="dua-kolom">
  <div class="panel">
    <div class="kepala-panel">
      <h2>Daftar Kategori</h2>
      <span style="font-size:12.5px;color:var(--muted)">Kategori tampil di menu navigasi portal</span>
    </div>
    <table class="tabel">
      <tr><th>Nama</th><th>Slug</th><th>Jumlah Berita</th><th>Deskripsi</th><th>Tindakan</th></tr>
      <?php foreach ($kategori as $k): ?>
      <tr>
        <td style="font-weight:700"><?= esc($k['nama']) ?></td>
        <td><code><?= esc($k['slug']) ?></code></td>
        <td><?= angka_id((int)$k['jumlah_berita']) ?></td>
        <td style="color:var(--muted);font-size:12.5px"><?= esc(potong($k['deskripsi'] ?? '-', 48)) ?></td>
        <td>
          <div class="tindakan">
            <a class="btn kecil kelabu" href="<?= u('admin/kategori.php?edit=' . (int)$k['id']) ?>">Edit</a>
            <form method="post" action="<?= u('admin/kategori.php') ?>" onsubmit="return konfirmasi(event,'Hapus kategori ini?')">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
              <button class="btn kecil merah" type="submit">Hapus</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="panel">
    <div class="kepala-panel">
      <h2><?= $edit ? 'Edit Kategori: ' . esc($edit['nama']) : 'Tambah Kategori' ?></h2>
      <?php if ($edit): ?><a class="btn kecil kelabu" href="<?= u('admin/kategori.php') ?>">+ Baru</a><?php endif; ?>
    </div>
    <form class="badan-panel" method="post" action="<?= u('admin/kategori.php') ?>">
      <input type="hidden" name="aksi" value="<?= $edit ? 'edit' : 'tambah' ?>">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <label style="display:block;font-size:13px;font-weight:700;margin-bottom:6px">Nama Kategori *</label>
      <input type="text" name="nama" required maxlength="60" value="<?= esc($edit['nama'] ?? '') ?>" placeholder="Contoh: Kuliner" style="width:100%;padding:10px 14px;border:1.5px solid #d7dce3;border-radius:8px;font:inherit;font-size:14px;outline:none">
      <label style="display:block;font-size:13px;font-weight:700;margin:14px 0 6px">Deskripsi <span style="font-weight:400;color:var(--muted)">(opsional)</span></label>
      <textarea name="deskripsi" rows="3" maxlength="255" placeholder="Ditampilkan di kepala halaman rubrik…" style="width:100%;padding:10px 14px;border:1.5px solid #d7dce3;border-radius:8px;font:inherit;font-size:14px;outline:none;resize:vertical"><?= esc($edit['deskripsi'] ?? '') ?></textarea>
      <button class="btn" type="submit" style="margin-top:14px"><?= $edit ? 'Simpan Perubahan' : '+ Tambah Kategori' ?></button>
    </form>
  </div>
</div>

<?php admin_ekor(); ?>
