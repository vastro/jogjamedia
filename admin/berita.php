<?php
/** Daftar berita dengan filter + aksi publikasi/hapus. */
require_once __DIR__ . '/includes/kerangka.php';
wajib_admin();

// ---------- Aksi POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0 && in_array($aksi, ['hapus', 'publish', 'draft', 'headline', 'featured'], true)) {
        if ($aksi === 'hapus') {
            $st = db()->prepare('DELETE FROM berita WHERE id = ?');
            $st->execute([$id]);
            flash_set('Berita berhasil dihapus.');
        } elseif ($aksi === 'publish' || $aksi === 'draft') {
            $status = $aksi === 'publish' ? 'publish' : 'draft';
            $st = db()->prepare('UPDATE berita SET status = ?, published_at = COALESCE(published_at, NOW()) WHERE id = ?');
            $st->execute([$status, $id]);
            flash_set($status === 'publish' ? 'Berita berhasil dipublikasikan.' : 'Berita dikembalikan ke draft.');
        } elseif ($aksi === 'headline') {
            // hanya satu headline aktif
            $cek = db()->prepare('SELECT headline FROM berita WHERE id = ?');
            $cek->execute([$id]);
            $nilai = (int)$cek->fetchColumn() ? 0 : 1;
            if ($nilai === 1) db()->exec('UPDATE berita SET headline = 0');
            $st = db()->prepare('UPDATE berita SET headline = ? WHERE id = ?');
            $st->execute([$nilai, $id]);
            flash_set($nilai === 1 ? 'Berita dijadikan headline beranda.' : 'Headline dinonaktifkan.');
        } elseif ($aksi === 'featured') {
            $cek = db()->prepare('SELECT featured FROM berita WHERE id = ?');
            $cek->execute([$id]);
            $nilai = (int)$cek->fetchColumn() ? 0 : 1;
            $st = db()->prepare('UPDATE berita SET featured = ? WHERE id = ?');
            $st->execute([$nilai, $id]);
            flash_set($nilai === 1 ? 'Berita masuk sorotan utama.' : 'Berita dikeluarkan dari sorotan.');
        }
    }
    redirect(u('admin/berita.php?' . http_build_query(array_intersect_key($_GET, ['q' => 1, 'status' => 1, 'kategori' => 1]))));
}

// ---------- Filter ----------
$q = trim((string)($_GET['q'] ?? ''));
$fstatus = (string)($_GET['status'] ?? '');
$fkat = (int)($_GET['kategori'] ?? 0);

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(b.judul LIKE ? OR b.tags LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($fstatus === 'publish' || $fstatus === 'draft') {
    $where[] = 'b.status = ?';
    $params[] = $fstatus;
}
if ($fkat > 0) {
    $where[] = 'b.kategori_id = ?';
    $params[] = $fkat;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$per_hal = 10;
$hal = max(1, (int)($_GET['page'] ?? 1));
$st = db()->prepare('SELECT COUNT(*) FROM berita b JOIN kategori k ON k.id = b.kategori_id ' . $whereSql);
$st->execute($params);
$total = (int)$st->fetchColumn();
$total_hal = max(1, (int)ceil($total / $per_hal));
$hal = min($hal, $total_hal);

$sql = 'SELECT b.*, k.nama AS kategori, a.nama AS penulis FROM berita b
     JOIN kategori k ON k.id = b.kategori_id
     JOIN admin a ON a.id = b.admin_id '
     . $whereSql . ' ORDER BY COALESCE(b.published_at, b.created_at) DESC, b.id DESC LIMIT ' . $per_hal . ' OFFSET ' . (($hal - 1) * $per_hal);
$st = db()->prepare($sql);
$st->execute($params);
$berita = $st->fetchAll();

$kategori_semua = q_semua_kategori();
$qs = http_build_query(array_filter(['q' => $q, 'status' => $fstatus, 'kategori' => $fkat]));
$tautan = static fn(int $p): string => u('admin/berita.php' . ($qs ? '?' . $qs . ($p > 1 ? '&page=' . $p : '') : ($p > 1 ? '?page=' . $p : '')));

admin_kepala('Kelola Berita', 'berita');
?>

<div class="panel">
  <div class="bar-filter">
    <form method="get" action="<?= u('admin/berita.php') ?>" style="display:flex;gap:10px;flex-wrap:wrap;flex:1;align-items:center">
      <input type="text" name="q" placeholder="Cari judul / tags…" value="<?= esc($q) ?>" style="min-width:180px">
      <select name="status">
        <option value="">Semua Status</option>
        <option value="publish"<?= $fstatus === 'publish' ? ' selected' : '' ?>>Publish</option>
        <option value="draft"<?= $fstatus === 'draft' ? ' selected' : '' ?>>Draft</option>
      </select>
      <select name="kategori">
        <option value="">Semua Kategori</option>
        <?php foreach ($kategori_semua as $k): ?>
        <option value="<?= (int)$k['id'] ?>"<?= $fkat === (int)$k['id'] ? ' selected' : '' ?>><?= esc($k['nama']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn kecil kelabu" type="submit">Filter</button>
      <span class="spacer"></span>
      <span style="font-size:13px;color:var(--muted)">Total: <strong><?= angka_id($total) ?></strong> berita</span>
    </form>
    <a class="btn kecil" href="<?= u('admin/berita-form.php') ?>">+ Tulis Berita</a>
  </div>

  <table class="tabel">
    <tr>
      <th style="width:64px">Cover</th>
      <th>Judul</th>
      <th>Kategori</th>
      <th>Status</th>
      <th>Pembaca</th>
      <th style="min-width:210px">Tindakan</th>
    </tr>
    <?php foreach ($berita as $b): ?>
    <tr>
      <td class="sel-cetak"><a href="<?= u($b['cover'] ?? '') ?>" target="_blank" rel="noopener"><?= cover_or_fallback($b) ?></a></td>
      <td>
        <div class="judul-berita">
          <a href="<?= u('admin/berita-form.php?id=' . (int)$b['id']) ?>"><?= esc($b['judul']) ?></a>
        </div>
        <small style="color:var(--muted)">
          <?= esc($b['penulis'] ?? '—') ?> &bull; <?= esc(waktu_lalu($b['published_at'] ?? $b['created_at'])) ?>
        </small>
        <?php if ((int)$b['headline'] === 1): ?> <span class="lencana-tanda headline">HEADLINE</span><?php endif; ?>
        <?php if ((int)$b['featured'] === 1): ?> <span class="lencana-tanda featured">SOROTAN</span><?php endif; ?>
      </td>
      <td><?= esc($b['kategori']) ?></td>
      <td><span class="lencana-status <?= esc($b['status']) ?>"><?= esc(ucfirst($b['status'])) ?></span></td>
      <td><?= esc(format_views((int)$b['views'])) ?></td>
      <td>
        <div class="tindakan">
          <form method="post" action="<?= u('admin/berita.php') ?>" onsubmit="return konfirmasi(event,'Ubah status berita ini?')">
            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
            <input type="hidden" name="aksi" value="<?= $b['status'] === 'publish' ? 'draft' : 'publish' ?>">
            <button class="btn kecil <?= $b['status'] === 'publish' ? 'kelabu' : 'hijau' ?>" type="submit">
              <?= $b['status'] === 'publish' ? 'Buat Draft' : 'Publish' ?>
            </button>
          </form>
          <a class="btn kecil kelabu" href="<?= u('admin/berita-form.php?id=' . (int)$b['id']) ?>">Edit</a>
          <a class="btn kecil kelabu" href="<?= u('artikel.php?slug=' . urlencode($b['slug'])) ?>" target="_blank" rel="noopener">Lihat</a>
          <form method="post" action="<?= u('admin/berita.php') ?>" onsubmit="return konfirmasi(event,'Yakin menghapus berita ini? Tindakan tidak bisa dibatalkan.')">
            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
            <input type="hidden" name="aksi" value="hapus">
            <button class="btn kecil merah" type="submit">Hapus</button>
          </form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$berita): ?>
    <tr><td colspan="6" style="color:var(--muted);text-align:center;padding:26px">Tidak ada berita yang cocok dengan filter.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php if ($total_hal > 1): ?>
<div class="halaman">
  <?php for ($i = 1; $i <= $total_hal; $i++): ?>
    <?php if ($i === $hal): ?><span class="aktif"><?= $i ?></span>
    <?php else: ?><a href="<?= $tautan($i) ?>"><?= $i ?></a><?php endif; ?>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php admin_ekor(); ?>
