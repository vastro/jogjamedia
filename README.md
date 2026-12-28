# jogjamedia.id — Portal Berita + Dashboard Admin (PHP & MySQL)

Portal berita bergaya dijogja.co yang dibangun dengan **HTML, CSS, PHP (PDO), dan MySQL** —
tanpa framework. Dilengkapi dashboard admin untuk mengelola berita, kategori, dan moderasi
komentar. Kode berbasis **prepared statement (PDO)**, password ter-hash (`password_hash`),
dan validasi unggahan gambar, sehingga cukup aman untuk latihan/proyek nyata skala kecil.

---

## Fitur

### Portal publik
| Halaman | File | Keterangan |
|---|---|---|
| Beranda | `index.php` | Ticker "Terkini", hero headline, sorotan utama, grid berita terbaru, sidebar terpopuler, rubrik |
| Artikel | `artikel.php` | Isi lengkap, hitung pembaca, tags, tombol bagikan, berita terkait, komentar (moderasi) |
| Rubrik | `kategori.php` | Daftar berita per kategori + pagination |
| Pencarian | `pencarian.php` | Cari judul/ringkasan/isi/tags + pagination |
| Tentang | `tentang.php` | Profil, redaksi, pedoman media siber, kontak |

Meta SEO (judul, deskripsi, keywords, Open Graph), logo, favicon, dan warna tema
portal diambil dari **Pengaturan Situs** di dashboard — bisa diubah tanpa menyentuh kode.

### Dashboard admin (`/admin/`)
| Menu | File | Keterangan |
|---|---|---|
| Login | `admin/login.php` | Sesi PHP + `password_verify`, tautan **Lupa password** & **Buat akun** |
| Lupa Password | `admin/lupa-password.php` | Reset password dengan verifikasi username + email terdaftar (tanpa SMTP) |
| Buat Akun | `admin/buat-akun.php` | Registrasi akun baru (peran admin/editor), password di-hash otomatis |
| Dashboard | `admin/index.php` | Statistik (berita, draft, pembaca, komentar pending), grafik pembaca per rubrik |
| Kelola Berita | `admin/berita.php` | Filter & cari, publish/draft, headline, sorotan, hapus |
| Tulis/Edit | `admin/berita-form.php` | **Editor teks kaya** (tebal, judul, daftar, kutipan, tautan, unggah gambar, mode HTML, hitung kata), slug otomatis, unggah cover (JPG/PNG/WEBP maks 5 MB), tags, headline/sorotan |
| Kategori | `admin/kategori.php` | Tambah/edit/hapus kategori (terproteksi jika masih ada berita) |
| Komentar | `admin/komentar.php` | Tab pending/disetujui/ditolak, setujui/tolak/hapus |
| Akun | `admin/akun.php` | Daftar akun; admin: tambah/hapus akun; semua pengguna: ubah password sendiri |
| Pengaturan Situs | `admin/pengaturan.php` | **Logo utama & favicon** (unggahan, pratinjau, reset default), **warna tema** (pemilih warna dengan pratinjau langsung), **SEO** (judul, deskripsi, keywords). Khusus administrator |
| Unggah Gambar Editor | `admin/upload-gambar.php` | Endpoint JSON untuk gambar di dalam isi berita (validasi MIME, maks 5 MB) |

---

## Cara Menjalankan di XAMPP (Windows/macOS/Linux)

1. **Salin folder** `jogjamedia` ke folder `htdocs` XAMPP Anda
   (mis. `C:\xampp\htdocs\jogjamedia`).
2. **Nyalakan Apache & MySQL** dari XAMPP Control Panel.
3. **Buat database** (cukup 1):
   - Buka `http://localhost/phpmyadmin`
   - Buat database kosong bernama `jogjamedia`, klik nama database tersebut,
     lalu *Import* → pilih berkas `sql/jogjamedia.sql` → *Go*.
     (Dump tidak berisi `CREATE DATABASE`/`USE`, jadi harus dipilih dulu —
      ini memang disengaja agar berfungsi juga di hosting shared.)
4. **Sesuaikan koneksi** bila perlu di `config/koneksi.php`:
   ```php
   define('DB_HOST', 'localhost'); // default XAMPP
   define('DB_USER', 'root');
   define('DB_PASS', '');          // isi jika MySQL Anda berpassword
   define('DB_NAME', 'jogjamedia');
   ```
5. **Buka portal**: `http://localhost/jogjamedia/`
6. **Masuk dashboard**: `http://localhost/jogjamedia/admin/login.php`

### Memperbarui aplikasi yang sudah berjalan (cukup 1 database)

1. Timpa seluruh berkas proyek dengan versi baru. **Jangan lupa** memasang
   kembali kredensial database: cara paling aman adalah membuat berkas
   `config/koneksi-lokal.php` (berkas ini tidak ada di ZIP, jadi tidak pernah
   ikut terhapus saat extract pembaruan):
   ```php
   <?php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'userDatabaseAnda');
   define('DB_PASS', 'passwordDatabaseAnda');
   define('DB_NAME', 'namaDatabaseAnda');
   ```
2. **Tidak perlu import SQL apa pun** — tabel `pengaturan` (fitur Pengaturan
   Situs) dibuat otomatis di database yang sudah ada saat pertama dipakai.
   Berkas `sql/migrasi-pengaturan.sql` hanya cadangan bila akun database Anda
   tidak punya hak CREATE (buka database yang sudah ada → Import).
3. Bila halaman tetap kosong/error, buka `cek-server.php` di browser untuk
   melihat status PHP, koneksi database, dan kelengkapan tabel — lalu **hapus
   berkas itu** setelah selesai.

### Persyaratan

- PHP **7.4 atau lebih baru** (fungsi PHP 8 sudah disediakan pola cadangannya);
  direkomendasikan PHP 8.1+.
- MySQL/MariaDB dengan ekstensi PDO + mbstring.
- Apache (XAMPP/Hostinger) untuk URL artikel `.html` — rule rewrite sudah
  disertakan dalam `.htaccess`; tanpa rewrite, URL lama
  `artikel.php?slug=...` tetap berfungsi.

### Format URL artikel

Tautan artikel memakai akhiran `.html` — contoh:
`https://jogjamedia.id/festival-wayang-jogja-2026.html` (slug + `.html`).
Pemetaannya diatur `.htaccess`:

```
/judul-artikel.html  ->  artikel.php?slug=judul-artikel
```

- Tidak ada tautan "Login Admin" di frontend — dashboard dibuka langsung di
  `admin/login.php` (simpan sebagai bookmark pribadi redaksi).
- URL lama `artikel.php?slug=...` tetap valid sehingga tautan lama tidak mati.

### Akun admin

Tidak ada lagi kredensial demo yang ditampilkan di halaman login. Cara mengelola akun:

- **Masuk** — `admin/login.php` dengan username/email + password.
- **Lupa password** — tautan "Lupa password?" pada halaman login: verifikasi
  username + email terdaftar, lalu pasang password baru.
- **Buat akun** — tautan "Buat akun" pada halaman login, atau menu **Akun →
  Tambah Akun** di dashboard (khusus administrator).
- **Kelola akun** — menu **Akun** di sidebar: daftar akun, tambah/hapus akun
  (administrator), dan **Ubah Password Saya** untuk semua peran.
- Password disimpan sebagai hash `password_hash()` / diverifikasi
  `password_verify()` — tidak pernah disimpan sebagai teks polos.

---

## Struktur Folder

```
jogjamedia/
├── admin/               # Dashboard admin
│   ├── includes/kerangka.php   # Sidebar, header, proteksi sesi, helper akun
│   ├── index.php               # Dashboard statistik
│   ├── login.php / logout.php
│   ├── lupa-password.php       # Reset password (verifikasi username + email)
│   ├── buat-akun.php           # Registrasi akun baru
│   ├── akun.php                # Kelola akun + ubah password sendiri
│   ├── pengaturan.php          # Pengaturan situs: logo, favicon, warna, SEO
│   ├── upload-gambar.php       # Endpoint unggah gambar editor (JSON)
│   ├── berita.php              # Daftar + aksi
│   ├── berita-form.php         # Tulis/edit (editor teks kaya) + upload cover
│   ├── kategori.php            # CRUD kategori
│   └── komentar.php            # Moderasi komentar
├── assets/
│   ├── css/style.css           # Tema portal
│   ├── css/admin.css           # Tema admin
│   ├── js/admin.js             # Auto-slug, konfirmasi, pratinjau
│   ├── js/editor.js            # Editor teks kaya isi berita (mandiri, tanpa CDN)
│   └── img/favicon.svg
├── config/koneksi.php   # Koneksi PDO + BASE_URL otomatis
├── includes/
│   ├── fungsi.php       # Helper: tanggal Indonesia, slug, query, keamanan
│   └── tampilan.php     # Header/ticker/footer/kartu bersama
├── sql/jogjamedia.sql   # Dump database lengkap + data contoh
├── sql/migrasi-pengaturan.sql  # Migrasi tabel pengaturan untuk instalasi lama
├── uploads/             # Cover berita (gambar contoh ter-include)
├── index.php, artikel.php, kategori.php, pencarian.php, tentang.php
└── README.md
```

## Skema Database

- **admin** — akun pengelola (role: admin/editor)
- **kategori** — rubrik berita (slug unik)
- **berita** — artikel (FK kategori & admin, status draft/publish, flag headline/sorotan, views)
- **komentar** — komentar pengunjung (status pending/disetujui/ditolak)
- **pengaturan** — key-value pengaturan situs (logo, favicon, warna tema, SEO)

> Meng-upgrade instalasi lama? Jalankan `sql/migrasi-pengaturan.sql` sekali
> (aman dijalankan ulang). Bila tabel belum ada, portal tetap berjalan dengan
> pengaturan default.

## Catatan Keamanan (untuk produksi)

- Semua query memakai **prepared statement** — bebas SQL injection.
- Output HTML di-escape lewat `esc()` — bebas XSS dari data pengguna.
- Upload gambar divalidasi **MIME asli** (finfo), bukan ekstensi, dibatasi 5 MB
  (logo maks 2 MB, favicon maks 1 MB). SVG unggahan dibersihkan dari
  `<script>`, atribut event, dan href berbahaya (`sanitasi_svg()`).
- HTML dari editor isi berita dibersihkan **daftar putih tag & atribut**
  (`bersihkan_html()` berbasis DOMDocument) sebelum disimpan dan ditampilkan.
- Halaman **Buat Akun** bersifat publik sesuai permintaan; untuk produksi serius,
  batasi dengan undangan/link khusus atau CAPTCHA, aktifkan HTTPS, dan batasi
  `DISPLAY_ERRORS` sebelum dipublikasikan ke internet.
