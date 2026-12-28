# Catatan Perubahan — jogjamedia.id

Tanggal: 28 Desember 2026

## Ringkasan

Empat ronde pembaruan diterapkan:

- **Ronde pertama**: (1) menu **Lupa Password** dan **Buat Akun**, (2) kredensial
  akun demo dihilangkan dari halaman login, (3) **editor teks kaya** pada form artikel.
- **Ronde kedua**: (4) **Pengaturan Situs di dashboard** — logo utama,
  favicon, warna tema, dan SEO kini bisa diubah tanpa menyentuh kode, ditambah
  (5) cache-busting aset CSS/JS dan perapian editor.
- **Ronde ketiga**: perbaikan deploy ke hosting — (6) halaman ramah
  saat koneksi database gagal (bukan blank/500), (7) kompatibilitas PHP 7.4+,
  (8) `config/koneksi-lokal.php` agar kredensial tidak terhapus saat update,
  (9) tabel `pengaturan` dibuat **otomatis** di database yang sudah ada
  (**cukup 1 database, tidak perlu import SQL**), (10) dump SQL tanpa
  `CREATE DATABASE`/`USE`, (11) halaman diagnosis `cek-server.php`.
- **Ronde keempat (terbaru)**: (12) **tautan "Login Admin" dihilangkan dari
  frontend** (topbar & footer — dashboard tetap bisa dibuka lewat
  `/admin/login.php` langsung), (13) **semua URL artikel berakhiran `.html`**
  (mis. `/festival-danjure-2026.html`) dengan `.htaccess` bawaan.

**Perubahan skema database**: ronde kedua menambah tabel `pengaturan`.
Untuk instalasi baru, tabel ini sudah ada di `sql/jogjamedia.sql`. Untuk
instalasi yang sudah berjalan **tidak perlu import SQL apa pun** — tabel
dibuat otomatis oleh aplikasi (ronde 3). Bila tabel belum dimigrasi, situs
tetap berjalan dengan pengaturan default.

## Ronde 4 — Tanpa Login Admin di Frontend + URL Artikel .html

Ditujukan untuk permintaan: hilangkan admin login di frontend dan ubah slug
URL semua artikel agar berakhiran `.html`.

| Berkas | Status | Keterangan |
|---|---|---|
| `includes/tampilan.php` | Diubah | Tautan "Login Admin" dihapus dari **topbar** dan **footer** portal. Dashboard admin tidak terpengaruh — dibuka langsung di `admin/login.php` (disarankan: jangan disebar; gunakan bookmark pribadi). |
| `config/koneksi.php` | Diubah | Helper baru `url_artikel($slug)` → `/slug-artikel.html` (BASE_URL ikut). |
| `index.php`, `includes/tampilan.php`, `admin/berita.php`, `admin/komentar.php`, `artikel.php` | Diubah | Seluruh 16 titik pembuatan tautan artikel kini memakai `url_artikel()`: ticker, headline, kartu beranda, sidebar populer, terkini, artikel terkait, tautan "Lihat" admin, tautan komentar admin, breadcrumb-meta og:url, tombol bagikan (WA/FB/salin), dan action form komentar. |
| `artikel.php` | Diubah | Redirect sukses/gagal komentar kini kembali ke `/slug.html?terkirim=1#form-komentar`; og:url dan tautan bagikan memakai URL `.html` absolut. |
| `.htaccess` | Baru | Rewrite `/judul-artikel.html` → `artikel.php?slug=judul-artikel`; berkas/folder nyata (admin/, uploads/, assets/, *.php) dilayani apa adanya; folder `config/`, `includes/`, `sql/` diblokir dari akses langsung. Bekerja otomatis di Hostinger/XAMPP (Apache). |
| Kompatibilitas | Tetap | URL lama `artikel.php?slug=...` **tetap berfungsi** — tidak ada tautan rusak; mesin pencari mengikuti canonical/og:url baru. |

**Catatan deploy**: `.htaccess` ikut dalam ZIP — pastikan ter-extract ke
`public_html` (Pilihan A) atau folder `jogjamedia/` (Pilihan B). Jika memakai
server bukan-Apache (mis. nginx), butuh rule ekuivalen; URL lama tetap sah
sebagai jalan keluar.

## Ronde 3 — Perbaikan Deploy (hosting, blank/500, satu database)

Ditujukan untuk laporan: situs blank/HTTP 500 di Hostinger dan keinginan
"cukup 1 database, database baru digabung dengan yang lama".

| Berkas | Status | Keterangan |
|---|---|---|
| `config/koneksi.php` | Diubah ulang | (1) **Halaman ramah saat koneksi database gagal** — bukan halaman putih 500: menjelaskan penyebab paling umum (kredensial terhapus saat extract ZIP, database belum di-import, MySQL mati) + detail teknis; (2) **kompatibel PHP 7.4+** — `str_starts_with`/`str_contains`/`str_ends_with` diberi pola cadangan; (3) **`config/koneksi-lokal.php`** — berkas override kredensial yang TIDAK ada di ZIP sehingga tidak pernah terhapus saat extract pembaruan; (4) `ASSET_VER` naik ke 2.2. |
| `includes/fungsi.php` | Diubah | **Migrasi otomatis**: `buat_tabel_pengaturan()` membuat tabel `pengaturan` + nilai default di database yang SUDAH DIPAKAI (sintaks portabel MySQL/SQLite); `pengaturan_semua()` dan `simpan_pengaturan()` memanggilnya bila tabel tidak ada. Jadi update aplikasi **tidak butuh import SQL**. |
| `admin/pengaturan.php` | Diubah | Simpan pengaturan dibungkus try-catch: bila tabel tak bisa dibuat/dipakai, muncul pesan jelas dengan petunjuk import migrasi — bukan halaman putih. |
| `sql/jogjamedia.sql` | Diubah ulang | **Dihapus `DROP DATABASE`/`CREATE DATABASE`/`USE`** — dump kini bisa di-import langsung ke database pilihan Anda (cukup 1 database, juga di hosting shared yang melarang membuat database via SQL). Instalasi baru: buat database kosong → pilih → Import. |
| `sql/migrasi-pengaturan.sql` | Diubah ulang | `USE` dihapus — dijalankan pada database yang SUDAH DIPAKAI situs (data lama aman, tidak ada tabel dihapus). Jadi "database baru digabung dengan yang lama" = pilih database lama → Import berkas ini. Hanya perlu bila hak CREATE dibatasi. |
| `cek-server.php` | Baru | Halaman diagnosis: versi PHP, ekstensi, status koneksi DB + daftar tabel yang kurang, folder uploads, ada/tidaknya `koneksi-lokal.php`. Untuk menemukan penyebab blank/500 dengan cepat. **Hapus setelah dipakai** (peringatan besar ada di halamannya). |

**Penyebab paling mungkin blank/500 yang dilaporkan:** saat ZIP pembaruan
di-extract di File Manager, `config/koneksi.php` ikut tertimpa → kredensial
Hostinger kembali ke bawaan XAMPP (`root`/`jogjamedia`) → koneksi database
gagal → PDOException tidak tertangani → HTTP 500 halaman putih. Solusi
sekarang: buat `config/koneksi-lokal.php` sekali (lihat
`PANDUAN-DEPLOY-HOSTINGER.md` Langkah 4), dan bila koneksi gagal pun halaman
kini menjelaskan masalahnya, bukan blank.

## Ronde 2 — Pengaturan Situs (logo, favicon, warna, SEO)

| Berkas | Status | Keterangan |
|---|---|---|
| `admin/pengaturan.php` | Baru | Halaman **Pengaturan Situs** (menu ⚙ khusus administrator): unggah **logo utama** (JPG/PNG/WEBP/SVG, maks 2 MB) dan **favicon** (PNG/SVG/ICO/JPG/WEBP/GIF, maks 1 MB) lengkap dengan pratinjau + opsi kembali ke default; **pemilih warna** utama & gelap dengan pratinjau langsung (warna gelap mengikuti warna utama otomatis bila belum diatur sendiri); form **SEO** — judul situs (≤70), deskripsi (≤160), keywords (≤255). Berkas lama yang digantikan otomatis dihapus. |
| `includes/fungsi.php` | Diubah | Helper pengaturan: `pengaturan_semua()`, `pengaturan()`, `simpan_pengaturan()`, `warna_hex_aman()`, `wajib_peran_admin()`, `style_tema()` (suntik CSS variable `--brand`/`--brand-dark`), `tag_favicon()`, `logo_situs()`, dan `sanitasi_svg()` (buang `<script>`, `foreignObject`, atribut `on*`, dan href `javascript:`/`data:` dari SVG unggahan). |
| `includes/tampilan.php` | Diubah | Head portal memakai pengaturan: judul/deskripsi dari SEO (artikel tetap memakai judul & ringkasannya), `<meta name="keywords">`, tag **Open Graph** (og:site_name/type/title/description/url), favicon & logo header/footer dari pengaturan, warna tema disuntik. |
| `admin/includes/kerangka.php` | Diubah | Menu **Pengaturan** di sidebar (disembunyikan untuk editor), favicon/logo/warna dashboard ikut pengaturan. |
| `admin/login.php`, `admin/lupa-password.php`, `admin/buat-akun.php` | Diubah | Head memakai favicon, versi aset, dan warna tema dari pengaturan. |
| `admin/index.php` | Diubah | Tautan cepat **"Pengaturan Situs (Logo, Warna, SEO)"** di dashboard. |
| `config/koneksi.php` | Diubah | `ASSET_VER` + fungsi `asset()` — CSS/JS kini memakai `?v=2.1` agar perubahan tampilan langsung terlihat (cache browser tidak menyajikan aset lama). |
| `assets/css/admin.css` | Diubah | Gaya halaman Pengaturan: pemilih warna, kartu pratinjau logo/favicon, strip pratinjau tema, grid responsif. |
| `assets/css/style.css` | Tanpa perubahan | Warna tetap CSS variable `--brand`/`--brand-dark`/`--brand-light`; pengaturan menimpanya lewat `<style>` di `<head>`. |
| `sql/jogjamedia.sql` | Diubah | Tabel `pengaturan` + nilai awal (instalasi baru). |
| `sql/migrasi-pengaturan.sql` | Baru | Migrasi tabel `pengaturan` untuk instalasi lama. |

## Ronde 1 — Lupa Password & Buat Akun

| Berkas | Status | Keterangan |
|---|---|---|
| `admin/lupa-password.php` | Baru | Reset password 2 langkah: verifikasi **username + email terdaftar** (cocok pada akun yang sama), lalu pasang password baru. Tanpa pengiriman email (SMTP) sehingga berfungsi di XAMPP maupun hosting. |
| `admin/buat-akun.php` | Baru | Registrasi akun baru (nama, username, email, peran admin/editor, password + konfirmasi). Password di-hash `password_hash()`. |
| `admin/akun.php` | Baru | Menu **Akun** di sidebar dashboard: daftar akun, ubah password sendiri (semua peran), tambah/hapus akun (khusus administrator). Pengaman hapus: tidak bisa hapus diri sendiri, akun yang masih memiliki berita, atau akun terakhir. |
| `admin/login.php` | Diubah | Kredensial demo dihapus; ditambah tautan "Lupa password?" dan "Buat akun" + pesan sukses (flash) setelah reset/daftar. |
| `admin/includes/kerangka.php` | Diubah | Menu **Akun** di sidebar. |
| `includes/fungsi.php` | Diubah | Helper `validasi_akun()` & `buat_akun()` (validasi username/email unik, format, panjang password). |

## Ronde 1 — Editor Teks Kaya pada Artikel Admin

| Berkas | Status | Keterangan |
|---|---|---|
| `assets/js/editor.js` | Baru | Editor mandiri (tanpa CDN/library eksternal): tebal, miring, garis bawah, coret, H2/H3/paragraf, daftar poin & nomor, kutipan, rata kiri/tengah/kanan, tautan, **unggah gambar dari komputer**, urungkan/ulangi, bersihkan format, **mode sumber HTML**, penghitung kata. Isi tersinkron otomatis ke `<textarea name="isi">`. |
| `admin/berita-form.php` | Diubah | Textarea isi berita diganti editor; HTML dibersihkan sebelum disimpan. Konten lama (teks polos) otomatis dikonversi menjadi paragraf saat diedit. |
| `admin/upload-gambar.php` | Baru | Endpoint JSON untuk unggah gambar isi berita: validasi MIME asli (JPG/PNG/WEBP/GIF), maks 5 MB, wajib sesi admin (balas JSON 401 saat sesi berakhir). |
| `includes/fungsi.php` | Diubah | `bersihkan_html()` — sanitasi daftar putih tag & atribut berbasis DOMDocument (menghapus `script`/`style`/`iframe`, atribut `on*`, URL `javascript:`/`data:`); `tampilkan_isi()` — konten editor dirender sebagai HTML bersih, konten lama tetap dirapikan jadi paragraf. |
| `artikel.php` | Diubah | Isi artikel tampil lewat `tampilkan_isi()`. |
| `assets/css/admin.css` | Diubah | Gaya bilah alat editor, area sunting, mode sumber, halaman login baru. |
| `assets/css/style.css` | Diubah | Gaya konten artikel kaya (h2/h3, daftar, kutipan, gambar, tabel) di portal publik. |

## Lain-lain

- `README.md` disesuaikan (fitur Pengaturan Situs, struktur folder, skema database).
- Berkas uji pengembangan (skrip uji sanitizer + E2E, 71 kasus) berada di luar
  proyek, di folder `scripts/` — seluruhnya lulus.

## Cara Pakai Singkat

1. **Pengaturan Situs**: dashboard → menu **⚙ Pengaturan** → unggah logo/favicon,
   pilih warna (pratinjau berubah langsung), isi SEO → **Simpan Pengaturan**.
   Portal, dashboard, dan halaman login langsung memakai nilai barunya.
2. **Lupa password**: buka `admin/login.php` → "Lupa password?" → isi username + email yang
   terdaftar pada akun yang sama → pasang password baru → masuk.
3. **Buat akun**: tautan "Buat akun" di halaman login, atau menu **Akun → Tambah Akun**
   di dashboard (masuk sebagai administrator).
4. **Editor artikel**: form Tulis/Edit Berita → format dengan bilah alat; klik **Gambar**
   untuk mengunggah gambar dari komputer; tombol `</> HTML` untuk melihat kode sumber.
5. **Upgrade dari versi lama**: jalankan `sql/migrasi-pengaturan.sql`, timpa berkas
   proyek, lalu tekan **Ctrl+F5** di browser bila tampilan tidak berubah.

## Catatan Keamanan

- Halaman `buat-akun.php` bersifat publik sesuai permintaan; untuk situs serius,
  batasi dengan undangan/CAPTCHA. Password minimal 6 karakter.
- Lupa password memakai kecocokan username + email (tanpa email transaksional);
  siapa pun yang tahu keduanya dapat mengganti password — pertimbangkan verifikasi
  email (SMTP) untuk produksi.
- Unggahan logo/favicon divalidasi MIME asli dan SVG dibersihkan dari skrip;
  halaman Pengaturan hanya dapat dibuka administrator.
- Semua query tetap prepared statement; HTML artikel disanitasi daftar putih.
