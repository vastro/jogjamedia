<?php
/** Moderasi komentar pengunjung. */
require_once __DIR__ . '/includes/kerangka.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0 && in_array($aksi, ['setujui', 'tolak', 'hapus'], true)) {
        if ($aksi === 'setujui') {
            db()->prepare('UPDATE komentar SET status = "disetujui" WHERE id = ?')->execute([$id]);
            flash_set('Komentar disetujui dan ditampilkan di artikel.');
        } elseif ($aksi === 'tolak') {
            db()->prepare('UPDATE komentar SET status = "ditolak" WHERE id = ?')->execute([$id]);
            flash_set('Komentar ditolak.');
        } else {
            db()->prepare('DELETE FROM komentar WHERE id = ?')->execute([$id]);
            flash_set('Komentar dihapus.');
        }
    }
    redirect(u('admin/komentar.php?status=' . urlencode((string)($_GET['status'] ?? ''))));
}

$fstatus = (string)($_GET['status'] ?? 'pending');
if (!in_array($fstatus, ['pending', 'disetujui', 'ditolak', 'semua'], true)) $fstatus = 'pending';

$sql = 'SELECT c.*, b.judul, b.slug FROM komentar c JOIN berita b ON b.id = c.berita_id';
$params = [];
if ($fstatus !== 'semua') {
    $sql .= ' WHERE c.status = ?';
    $params[] = $fstatus;
}
$sql .= ' ORDER BY c.created_at DESC LIMIT 100';
$st = db()->prepare($sql);
$st->execute($params);
$komentar = $st->fetchAll();

$jumlah = [
    'pending'   => (int)db()->query('SELECT COUNT(*) FROM komentar WHERE status = "pending"')->fetchColumn(),
    'disetujui' => (int)db()->query('SELECT COUNT(*) FROM komentar WHERE status = "disetujui"')->fetchColumn(),
    'ditolak'   => (int)db()->query('SELECT COUNT(*) FROM komentar WHERE status = "ditolak"')->fetchColumn(),
    'semua'     => (int)db()->query('SELECT COUNT(*) FROM komentar')->fetchColumn(),
];

admin_kepala('Moderasi Komentar', 'komentar');
?>

<div class="panel">
  <div class="kepala-panel" style="display:block">
    <h2 style="margin-bottom:10px">Moderasi Komentar</h2>
    <?php foreach (['pending' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'semua' => 'Semua'] as $key => $label): ?>
    <a class="tab<?= $fstatus === $key ? ' aktif' : '' ?>" href="<?= u('admin/komentar.php?status=' . $key) ?>">
      <?= $label ?> (<?= angka_id($jumlah[$key]) ?>)
    </a>
    <?php endforeach; ?>
  </div>

  <table class="tabel">
    <tr><th>Pengirim</th><th>Komentar</th><th>Artikel</th><th>Status</th><th style="min-width:200px">Tindakan</th></tr>
    <?php foreach ($komentar as $c): ?>
    <tr>
      <td>
        <div style="font-weight:700"><?= esc($c['nama']) ?></div>
        <small style="color:var(--muted)"><?= esc($c['email'] ?? 'tanpa email') ?><br><?= esc(waktu_lalu($c['created_at'])) ?></small>
      </td>
      <td style="max-width:360px"><?= esc(potong($c['isi'], 180)) ?></td>
      <td><a href="<?= u('artikel.php?slug=' . urlencode($c['slug'])) ?>" target="_blank" rel="noopener" style="color:var(--brand);font-weight:600"><?= esc(potong($c['judul'], 46)) ?></a></td>
      <td><span class="lencana-status <?= esc($c['status']) ?>"><?= esc(ucfirst($c['status'])) ?></span></td>
      <td>
        <div class="tindakan">
          <?php if ($c['status'] !== 'disetujui'): ?>
          <form method="post" action="<?= u('admin/komentar.php?status=' . $fstatus) ?>">
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="aksi" value="setujui">
            <button class="btn kecil hijau" type="submit">Setujui</button>
          </form>
          <?php endif; ?>
          <?php if ($c['status'] !== 'ditolak'): ?>
          <form method="post" action="<?= u('admin/komentar.php?status=' . $fstatus) ?>">
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="aksi" value="tolak">
            <button class="btn kecil kelabu" type="submit">Tolak</button>
          </form>
          <?php endif; ?>
          <form method="post" action="<?= u('admin/komentar.php?status=' . $fstatus) ?>" onsubmit="return konfirmasi(event,'Hapus komentar ini secara permanen?')">
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="aksi" value="hapus">
            <button class="btn kecil merah" type="submit">Hapus</button>
          </form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$komentar): ?>
    <tr><td colspan="5" style="color:var(--muted);text-align:center;padding:26px">Tidak ada komentar pada tab ini.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php admin_ekor(); ?>
