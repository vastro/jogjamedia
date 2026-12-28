<?php
/** Form tulis/edit berita + unggah cover. */
require_once __DIR__ . '/includes/kerangka.php';
wajib_admin();

$id = (int)($_GET['id'] ?? 0);
$berita = null;
$editing_id = 0;
if ($id > 0) {
    $st = db()->prepare('SELECT * FROM berita WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $berita = $st->fetch();
    if (!$berita) redirect(u('admin/berita.php'));
    $editing_id = (int)$berita['id'];
}

// ---------- Simpan ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul     = trim((string)($_POST['judul'] ?? ''));
    $slug      = slugify(trim((string)($_POST['slug'] ?? '')) ?: $judul);
    $ringkasan = trim((string)($_POST['ringkasan'] ?? ''));
    $isi       = trim((string)($_POST['isi'] ?? ''));
    $tags      = trim((string)($_POST['tags'] ?? ''));
    $kategori  = (int)($_POST['kategori_id'] ?? 0);
    $status    = ($_POST['status'] ?? 'draft') === 'publish' ? 'publish' : 'draft';
    $headline  = isset($_POST['headline']) ? 1 : 0;
    $featured  = isset($_POST['featured']) ? 1 : 0;
    $cover     = trim((string)($_POST['cover_lama'] ?? ''));

    $kesalahan = [];
    if ($judul === '') $kesalahan[] = 'Judul wajib diisi.';
    if ($ringkasan === '') $kesalahan[] = 'Ringkasan wajib diisi.';
    $isi_polos = trim(strip_tags($isi));
    if ($isi === '' || ($isi_polos === '' && stripos($isi, '<img') === false)) $kesalahan[] = 'Isi berita wajib diisi.';
    if ($kategori <= 0) $kesalahan[] = 'Kategori wajib dipilih.';

    // Rapikan & amankan HTML hasil editor sebelum disimpan
    $isi = bersihkan_html($isi);

    // Cek slug unik
    $st = db()->prepare('SELECT id FROM berita WHERE slug = ? AND id <> ? LIMIT 1');
    $st->execute([$slug, $id]);
    if ($st->fetch()) {
        $n = 2;
        while (true) {
            $coba = $slug . '-' . $n++;
            $st->execute([$coba, $id]);
            if (!$st->fetch()) { $slug = $coba; break; }
        }
    }

    // Unggah cover (opsional)
    if (empty($kesalahan) && !empty($_FILES['cover']['name']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES['cover']['tmp_name']);
        $boleh = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (isset($boleh[$mime])) {
            if ($_FILES['cover']['size'] <= 5 * 1024 * 1024) {
                $namaFile = 'uploads/cover-' . $slug . '-' . time() . '.' . $boleh[$mime];
                $tujuan = ROOT_DIR . '/' . $namaFile;
                if (move_uploaded_file($_FILES['cover']['tmp_name'], $tujuan)) {
                    // hapus cover lama jika milik aplikasi
                    if ($cover !== '' && str_starts_with($cover, 'uploads/') && is_file(ROOT_DIR . '/' . $cover)) {
                        @unlink(ROOT_DIR . '/' . $cover);
                    }
                    $cover = $namaFile;
                } else {
                    $kesalahan[] = 'Gagal menyimpan berkas gambar ke folder uploads/.';
                }
            } else {
                $kesalahan[] = 'Ukuran gambar maksimal 5 MB.';
            }
        } else {
            $kesalahan[] = 'Format gambar harus JPG, PNG, WEBP, atau GIF.';
        }
    }

    if (empty($kesalahan)) {
        if ($headline === 1) db()->exec('UPDATE berita SET headline = 0 WHERE headline = 1');

        if ($berita) {
            $st = db()->prepare(
                'UPDATE berita SET judul=?, slug=?, ringkasan=?, isi=?, tags=?, cover=?, kategori_id=?,
                 status=?, headline=?, featured=?,
                 published_at = IF(? = "publish", COALESCE(published_at, NOW()), published_at)
                 WHERE id=?'
            );
            $st->execute([$judul, $slug, $ringkasan, $isi, $tags, $cover, $kategori, $status, $headline, $featured, $status, $id]);
            flash_set('Perubahan berita berhasil disimpan.');
        } else {
            $st = db()->prepare(
                'INSERT INTO berita (judul, slug, ringkasan, isi, tags, cover, kategori_id, admin_id, status, headline, featured, published_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, IF(? = "publish", NOW(), NULL))'
            );
            $st->execute([$judul, $slug, $ringkasan, $isi, $tags, $cover, $kategori, (int)admin_aktif()['id'], $status, $headline, $featured, $status]);
            flash_set('Berita baru berhasil ' . ($status === 'publish' ? 'dipublikasikan.' : 'disimpan sebagai draft.'));
        }
        redirect(u('admin/berita.php'));
    }

    // Gagal: tampilkan kembali nilai terisi
    $berita = compact('judul', 'slug', 'ringkasan', 'isi', 'tags', 'cover') + ['kategori_id' => $kategori, 'status' => $status, 'headline' => $headline, 'featured' => $featured];
}

$kategori_semua = q_semua_kategori();
admin_kepala($berita ? 'Edit Berita' : 'Tulis Berita Baru', 'berita');
?>

<?php if (!empty($kesalahan)): ?>
<div class="pemberitahuan merah"><strong>Periksa kembali:</strong>
  <ul style="margin:6px 0 0 18px">
    <?php foreach ($kesalahan as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<form class="panel form-berita" method="post" action="<?= u('admin/berita-form.php' . ($editing_id ? '?id=' . $editing_id : '')) ?>" enctype="multipart/form-data">
  <div class="kepala-panel">
    <h2><?= $berita ? 'Edit Berita #' . (int)$berita['id'] : 'Berita Baru' ?></h2>
    <div style="display:flex;gap:8px">
      <a class="btn kecil kelabu" href="<?= u('admin/berita.php') ?>">&larr; Batal</a>
      <button class="btn kecil hijau" type="submit" name="status" value="publish">Simpan &amp; Publish</button>
      <button class="btn kecil kelabu" type="submit" name="status" value="draft">Simpan Draft</button>
    </div>
  </div>

  <div class="badan-panel" style="display:grid;grid-template-columns:1.7fr 1fr;gap:24px">
    <div>
      <label>Judul Berita *</label>
      <input type="text" name="judul" id="judul" required maxlength="200" value="<?= esc($berita['judul'] ?? '') ?>" placeholder="Contoh: Festival Art Jog 2026 Hadirkan 120 Karya Seni">

      <label>Slug URL <span class="ket-label">(dipakai sebagai alamat artikel, otomatis dari judul)</span></label>
      <input type="text" name="slug" id="slug" maxlength="220" value="<?= esc($berita['slug'] ?? '') ?>" placeholder="festival-art-jog-2026">

      <label>Ringkasan * <span class="ket-label">(tampil di kartu berita, maksimal ±400 karakter)</span></label>
      <textarea name="ringkasan" rows="3" required maxlength="400" placeholder="Ringkasan singkat 2–3 kalimat…"><?= esc($berita['ringkasan'] ?? '') ?></textarea>

      <label>Isi Berita * <span class="ket-label">(gunakan bilah alat: tebal, judul, daftar, tautan, gambar)</span></label>
      <div class="editor-isi" data-base="<?= esc(BASE_URL) ?>" data-endpoint="<?= esc(u('admin/upload-gambar.php')) ?>">
        <div class="editor-toolbar">
          <button type="button" data-cmd="bold" title="Tebal"><b>B</b></button>
          <button type="button" data-cmd="italic" title="Miring"><i>I</i></button>
          <button type="button" data-cmd="underline" title="Garis bawah"><u>U</u></button>
          <button type="button" data-cmd="strikeThrough" title="Coret"><s>S</s></button>
          <span class="pemisah-alat"></span>
          <button type="button" data-block="h2" title="Judul bagian (H2)">H2</button>
          <button type="button" data-block="h3" title="Sub-judul (H3)">H3</button>
          <button type="button" data-block="p" title="Paragraf normal">P</button>
          <span class="pemisah-alat"></span>
          <button type="button" data-cmd="insertUnorderedList" title="Daftar poin">&bull;</button>
          <button type="button" data-cmd="insertOrderedList" title="Daftar bernomor">1.</button>
          <button type="button" data-block="blockquote" title="Kutipan">&#10077;</button>
          <span class="pemisah-alat"></span>
          <button type="button" data-align="Left" title="Rata kiri">Kiri</button>
          <button type="button" data-align="Center" title="Rata tengah">Tengah</button>
          <button type="button" data-align="Right" title="Rata kanan">Kanan</button>
          <span class="pemisah-alat"></span>
          <button type="button" data-cmd="createLink" title="Sisipkan tautan">&#128279; Tautan</button>
          <button type="button" data-gambar title="Unggah gambar dari komputer">&#128444; Gambar</button>
          <span class="pemisah-alat"></span>
          <button type="button" data-cmd="undo" title="Urungkan">&#8630;</button>
          <button type="button" data-cmd="redo" title="Ulangi">&#8631;</button>
          <button type="button" data-cmd="removeFormat" title="Bersihkan format teks terpilih">&#10007; Format</button>
          <span class="pemisah-alat"></span>
          <button type="button" data-mode-toggle title="Lihat / sunting kode HTML">&lt;/&gt; HTML</button>
        </div>
        <div class="editor-area" contenteditable="true" aria-label="Isi berita"></div>
        <textarea class="editor-sumber" aria-label="Kode HTML isi berita" spellcheck="false"></textarea>
        <div class="editor-hitung"><span>Format kaya: tebal, miring, judul, daftar, kutipan, tautan, dan gambar.</span> <span class="nilai"></span></div>
        <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
      </div>
      <textarea name="isi" id="isi" hidden></textarea>

      <label>Tags <span class="ket-label">(pisahkan dengan koma)</span></label>
      <input type="text" name="tags" maxlength="255" value="<?= esc($berita['tags'] ?? '') ?>" placeholder="art jog, seni budaya, festival">
    </div>

    <div>
      <label>Kategori *</label>
      <select name="kategori_id" required>
        <option value="">— Pilih kategori —</option>
        <?php foreach ($kategori_semua as $k): ?>
        <option value="<?= (int)$k['id'] ?>"<?= (int)($berita['kategori_id'] ?? 0) === (int)$k['id'] ? ' selected' : '' ?>><?= esc($k['nama']) ?></option>
        <?php endforeach; ?>
      </select>

      <label> Cover Berita <span class="ket-label">(JPG/PNG/WEBP, maks 5 MB)</span></label>
      <input type="file" name="cover" accept="image/jpeg,image/png,image/webp,image/gif">
      <input type="hidden" name="cover_lama" value="<?= esc($berita['cover'] ?? '') ?>">
      <?php if (!empty($berita['cover'])): ?>
      <div class="pratinjau-cover"><img src="<?= u($berita['cover']) ?>" alt="Cover saat ini"></div>
      <?php endif; ?>

      <label>Penempatan</label>
      <div class="pilihan">
        <label><input type="checkbox" name="headline"<?= !empty($berita['headline']) ? ' checked' : '' ?>> Jadikan headline (berita utama beranda)</label>
        <label><input type="checkbox" name="featured"<?= !empty($berita['featured']) ? ' checked' : '' ?>> Masuk sorotan utama</label>
      </div>

      <label>Status</label>
      <select name="status_terpilih" disabled style="background:#f7f8fa">
        <option><?= ucfirst($berita['status'] ?? 'draft') ?></option>
      </select>
      <p class="ket-label" style="margin-top:8px">Gunakan tombol <strong>Simpan &amp; Publish</strong> untuk menayangkan berita, atau <strong>Simpan Draft</strong> untuk menyimpan sementara.</p>
    </div>
  </div>
</form>

<?php admin_ekor(['assets/js/editor.js']); ?>
