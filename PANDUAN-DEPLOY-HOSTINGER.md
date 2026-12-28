# Panduan Deploy jogjamedia.id ke Hostinger

Aplikasi ini murni **PHP + MySQL** (tanpa framework), jadi kompatibel dengan semua paket Hostinger
(Shared, Premium, Business, Cloud). Total waktu ± 15 menit.

**Berkas yang Anda perlukan:**

| Berkas | Fungsi |
|---|---|
| `jogjamedia.zip` | Seluruh kode portal + dashboard admin (unggah ke hosting) |
| `jogjamedia-hostinger.sql` | Database + data contoh (**tanpa** `CREATE DATABASE` — khusus Hostinger) |

> Penting: file `sql/jogjamedia.sql` di dalam ZIP/repo GitHub adalah versi untuk **XAMPP/MySQL lokal**
> (berisi `CREATE DATABASE`). Di Hostinger jangan pakai itu — selalu pakai `jogjamedia-hostinger.sql`.

---

## Langkah 1 — Buat Database MySQL

1. Login ke **hPanel** → **Websites** → pilih situs Anda → **Databases → Management**
   (atau ketik "MySQL" di pencarian hPanel).
2. Klik **Create a New MySQL Database**:
   - *Database name*: `jogjamedia`
   - *Username*: `admin`
   - *Password*: buat yang kuat dan **simpan**.
3. Hostinger otomatis menambahkan prefix, jadi hasilnya misalnya:
   - Database: `u123456789_jogjamedia`
   - User: `u123456789_admin`
4. Catat tiga hal ini: **nama DB lengkap, username lengkap, password**.
   Host database di Hostinger shared = `localhost` (tidak perlu diubah).

## Langkah 2 — Import Database via phpMyAdmin

1. Di halaman yang sama, cari database yang baru dibuat → klik **Enter phpMyAdmin**.
2. Di phpMyAdmin, **klik nama database** Anda di sidebar kiri
   (`u123456789_jogjamedia`) — penting, supaya import masuk ke DB yang benar.
3. Tab **Import** → **Choose file** → pilih `jogjamedia-hostinger.sql` → **Go** (bawah halaman).
4. Berhasil jika muncul 4 tabel: `admin`, `kategori`, `berita`, `komentar`
   berisi 25 berita contoh Jogja.

## Langkah 3 — Unggah Kode ke `public_html`

1. hPanel → **Files → File Manager** → masuk folder **`public_html`**.
2. (Opsional tapi disarankan) hapus berkas bawaan Hostinger
   (`default.php`, `index.html`, dsb.) supaya tidak menutupi portal.
3. Klik **Upload** di toolbar → pilih `jogjamedia.zip` (≈ 2,9 MB) → tunggu selesai.
4. Klik kanan `jogjamedia.zip` → **Extract** → pilih lokasi `public_html`.
   Isi ZIP berada di dalam folder `jogjamedia/`, lalu pilih salah satu tata letak:

   **Pilihan A — domain langsung (disarankan untuk jogjamedia.id):**
   buka folder `jogjamedia`, klik kanan **Select All → Move** ke `public_html`,
   sehingga `index.php` berada langsung di `public_html`.
   Portal tampil di `https://jogjamedia.id/`

   **Pilihan B — subfolder:**
   biarkan apa adanya → portal tampil di `https://domainanda.com/jogjamedia/`
   (`config/koneksi.php` otomatis mendeteksi subfolder, tidak perlu edit URL).

5. Hapus `jogjamedia.zip` setelah selesai di-extract.

## Langkah 4 — Sambungkan Kode ke Database

1. Di File Manager, buka **`config/koneksi.php`** → klik **Edit**.
2. Ubah tiga baris konstanta (biarkan `DB_HOST` tetap `'localhost'`):

   ```php
   define('DB_USER', 'u123456789_admin');      // sebelumnya 'root'
   define('DB_PASS', 'passwordDBAnda');         // sebelumnya ''
   define('DB_NAME', 'u123456789_jogjamedia');  // sebelumnya 'jogjamedia'
   ```

3. **Save**, lalu buka domain Anda — beranda harus tampil lengkap dengan gambar.

## Langkah 5 — Versi PHP & Izin Folder

1. hPanel → **Websites** → situs Anda → **PHP Configuration** → pilih **PHP 8.1, 8.2, atau 8.3**
   (kode memakai sintaks PHP 8, mis. `str_starts_with`; versi di bawah 8.0 akan error).
2. Di halaman yang sama pastikan `upload_max_filesize` ≥ **8M** dan `post_max_size` ≥ **8M**
   (form admin membatasi cover 5 MB).
3. Folder **`uploads/`** harus bisa ditulis agar upload cover dari dashboard sukses.
   Di Hostinger permission 755 biasanya sudah cukup; jika upload gagal, ubah menjadi 775
   (File Manager → klik kanan folder → Permissions).

## Langkah 6 — Domain & SSL (untuk jogjamedia.id)

- **Domain dibeli di Hostinger**: otomatis terhubung; pastikan domain di-*assign* ke hosting ini
  (hPanel → Websites → *Add/Assign domain*).
- **Domain di registrar lain**: arahkan nameserver ke
  `ns1.dns-parking.com` dan `ns2.dns-parking.com`, atau A record ke IP hosting Anda
  (lihat hPanel → Websites → Details → *Site IP*).
- **SSL gratis**: hPanel → **Security → SSL** → *Install SSL* (Let's Encrypt) untuk domain,
  lalu aktifkan **Force HTTPS**. Kode portal otomatis memakai `https` pada URL berbagi
  setelah SSL aktif.

## Langkah 7 — Login & Ganti Password Demo (WAJIB)

1. Buka `https://domainanda.com/admin/login.php`
2. Masuk dengan akun demo:
   - `admin` / `admin123`
   - `editor` / `editor123`
3. **Segera ganti password** (dashboard belum punya menu ganti password). Cara aman:
   - Buat berkas sementara `ganti-password.php` di `public_html` lewat File Manager, isi:

     ```php
     <?php
     // SEMENTARA — HAPUS BERKAS INI SETELAH DIPAKAI!
     require __DIR__ . '/config/koneksi.php';
     session_start_aman();
     $baru = 'GantiDenganPasswordKuat123!'; // <-- tulis password baru di sini
     $st = db()->prepare('UPDATE admin SET password = ?');
     $st->execute([password_hash($baru, PASSWORD_DEFAULT)]);
     echo 'Password semua akun diganti. HAPUS BERKAS INI SEKARANG.';
     ```

   - Akses berkas itu lewat browser sekali, pastikan muncul pesan OK,
     lalu **hapus berkasnya** dari File Manager.
4. Selesai — dashboard siap dipakai untuk menulis berita asli.

---

## Checklist Akhir

- [ ] Beranda tampil dengan gambar & ticker "Terkini"
- [ ] Artikel bisa dibuka, komentar tampil (yang berstatus disetujui)
- [ ] `admin/login.php` bisa masuk dengan akun demo
- [ ] Tulis berita baru + upload cover dari dashboard sukses
- [ ] Password demo sudah diganti dan `ganti-password.php` sudah dihapus

## Alternatif: Deploy via Git

Hostinger menyediakan fitur Git di hPanel (**Websites → Git**):
- Repository: `https://github.com/vastro/jogjamedia`
- Branch: `main`
- Target path: `public_html`

Cocok kalau Anda sering memperbarui kode — tinggal *pull* ulang tiap perubahan.
(Import database tetap lewat Langkah 2.)

## Troubleshooting

| Gejala | Penyebab & solusi |
|---|---|
| `Access denied for user ...` | `DB_USER`/`DB_PASS`/`DB_NAME` di `config/koneksi.php` belum sesuai nama berprefix `u123...` |
| Halaman kosong / error 500 | Versi PHP < 8.0 → ubah ke 8.1+; detail error ada di hPanel → Advanced → **PHP Error Log** |
| Beranda tampil tapi gambar kosong | Folder `uploads/` tidak ikut terunggah atau permission salah → pastikan `uploads/` ada, chmod 755/775 |
| Import SQL gagal "CREATE DATABASE command denied" | Anda memakai `sql/jogjamedia.sql` (versi XAMPP) — gunakan `jogjamedia-hostinger.sql` |
| Komentar pengunjung tidak muncul | Wajar: statusnya *pending* — setujui lewat dashboard → menu Komentar |
| Tampilan berantakan / CSS rusak | Struktur folder tidak sesuai Pilihan A atau B; `BASE_URL` otomatis — jangan di-hardcode |
| Upload cover ditolak | `upload_max_filesize` < 5M → naikkan di PHP Configuration |

## Catatan Keamanan Produksi

- Ganti password demo (Langkah 7) dan hapus skrip sementara.
- Aktifkan SSL + Force HTTPS.
- Bila perlu, batasi akses `phpMyAdmin` dan aktifkan fitur *malware scanner* bawaan Hostinger.
- Semua query aplikasi sudah memakai prepared statement dan output ter-escape, aman untuk SQL injection/XSS standar.
