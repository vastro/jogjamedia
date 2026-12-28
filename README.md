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

### Dashboard admin (`/admin/`)
| Menu | File | Keterangan |
|---|---|---|
| Login | `admin/login.php` | Sesi PHP + `password_verify` |
| Dashboard | `admin/index.php` | Statistik (berita, draft, pembaca, komentar pending), grafik pembaca per rubrik |
| Kelola Berita | `admin/berita.php` | Filter & cari, publish/draft, headline, sorotan, hapus |
| Tulis/Edit | `admin/berita-form.php` | Slug otomatis, unggah cover (JPG/PNG/WEBP maks 5 MB), tags, headline/sorotan |
| Kategori | `admin/kategori.php` | Tambah/edit/hapus kategori (terproteksi jika masih ada berita) |
| Komentar | `admin/komentar.php` | Tab pending/disetujui/ditolak, setujui/tolak/hapus |

---

## Cara Menjalankan di XAMPP (Windows/macOS/Linux)

1. **Salin folder** `jogjamedia` ke folder `htdocs` XAMPP Anda
   (mis. `C:\xampp\htdocs\jogjamedia`).
2. **Nyalakan Apache & MySQL** dari XAMPP Control Panel.
3. **Buat database**:
   - Buka `http://localhost/phpmyadmin`
   - Klik *Import* dan pilih berkas `sql/jogjamedia.sql`
     (berkas ini sudah berisi `CREATE DATABASE` + struktur + data contoh,
      jadi tidak perlu membuat database manual).
4. **Sesuaikan koneksi** bila perlu di `config/koneksi.php`:
   ```php
   define('DB_HOST', 'localhost'); // default XAMPP
   define('DB_USER', 'root');
   define('DB_PASS', '');          // isi jika MySQL Anda berpassword
   define('DB_NAME', 'jogjamedia');
   ```
5. **Buka portal**: `http://localhost/jogjamedia/`
6. **Masuk dashboard**: `http://localhost/jogjamedia/admin/login.php`

### Akun demo
| Peran | Username | Password |
|---|---|---|
| Administrator | `admin` | `admin123` |
| Editor | `editor` | `editor123` |

> Ganti password demo setelah dipakai serius: jalankan
> `password_hash('passwordBaru', PASSWORD_DEFAULT)` lalu UPDATE tabel `admin`.

---

## Struktur Folder

```
jogjamedia/
├── admin/               # Dashboard admin
│   ├── includes/kerangka.php   # Sidebar, header, proteksi sesi
│   ├── index.php               # Dashboard statistik
│   ├── login.php / logout.php
│   ├── berita.php              # Daftar + aksi
│   ├── berita-form.php         # Tulis/edit + upload cover
│   ├── kategori.php            # CRUD kategori
│   └── komentar.php            # Moderasi komentar
├── assets/
│   ├── css/style.css           # Tema portal
│   ├── css/admin.css           # Tema admin
│   ├── js/admin.js             # Auto-slug, konfirmasi, pratinjau
│   └── img/favicon.svg
├── config/koneksi.php   # Koneksi PDO + BASE_URL otomatis
├── includes/
│   ├── fungsi.php       # Helper: tanggal Indonesia, slug, query, keamanan
│   └── tampilan.php     # Header/ticker/footer/kartu bersama
├── sql/jogjamedia.sql   # Dump database lengkap + data contoh
├── uploads/             # Cover berita (gambar contoh ter-include)
├── index.php, artikel.php, kategori.php, pencarian.php, tentang.php
└── README.md
```

## Skema Database

- **admin** — akun pengelola (role: admin/editor)
- **kategori** — rubrik berita (slug unik)
- **berita** — artikel (FK kategori & admin, status draft/publish, flag headline/sorotan, views)
- **komentar** — komentar pengunjung (status pending/disetujui/ditolak)

## Deploy ke Hostinger

Panduan lengkap langkah demi langkah (buat database hPanel, import SQL versi Hostinger,
unggah ke `public_html`, sambungkan koneksi, domain & SSL, ganti password demo)
ada di berkas **[PANDUAN-DEPLOY-HOSTINGER.md](PANDUAN-DEPLOY-HOSTINGER.md)**.

> Catatan: `sql/jogjamedia.sql` untuk XAMPP/MySQL lokal; untuk Hostinger gunakan varian
> **tanpa** `CREATE DATABASE` (lihat panduan deploy).

## Catatan Keamanan (untuk produksi)

- Semua query memakai **prepared statement** — bebas SQL injection.
- Output HTML di-escape lewat `esc()` — bebas XSS dari data pengguna.
- Upload gambar divalidasi **MIME asli** (finfo), bukan ekstensi, dibatasi 5 MB.
- Ganti kredensial demo, aktifkan HTTPS, dan batasi `DISPLAY_ERRORS`
  sebelum dipublikasikan ke internet.
