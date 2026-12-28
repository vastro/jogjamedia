# Catatan Perubahan — jogjamedia.id

Tanggal: 28 Desember 2026

## Ringkasan

Tiga permintaan diterapkan pada dashboard admin: (1) menu **Lupa Password** dan
**Buat Akun**, (2) kredensial akun demo dihilangkan dari halaman login,
(3) **editor teks kaya** pada form artikel admin.

Tidak ada perubahan skema database — file SQL Anda (mis. `jogjamedia-hostinger.sql`)
tetap bisa dipakai tanpa impor ulang. Cukup timpa berkas-berkas yang berubah.

## 1. Menu Lupa Password & Buat Akun

| Berkas | Status | Keterangan |
|---|---|---|
| `admin/lupa-password.php` | Baru | Reset password 2 langkah: verifikasi **username + email terdaftar** (cocok pada akun yang sama), lalu pasang password baru. Tanpa pengiriman email (SMTP) sehingga berfungsi di XAMPP maupun hosting. |
| `admin/buat-akun.php` | Baru | Registrasi akun baru (nama, username, email, peran admin/editor, password + konfirmasi). Password di-hash `password_hash()`. |
| `admin/akun.php` | Baru | Menu **Akun** di sidebar dashboard: daftar akun, ubah password sendiri (semua peran), tambah/hapus akun (khusus administrator). Pengaman hapus: tidak bisa hapus diri sendiri, akun yang masih memiliki berita, atau akun terakhir. |
| `admin/login.php` | Diubah | Kredensial demo dihapus; ditambah tautan "Lupa password?" dan "Buat akun" + pesan sukses (flash) setelah reset/daftar. |
| `admin/includes/kerangka.php` | Diubah | Menu **Akun** di sidebar. |
| `includes/fungsi.php` | Diubah | Helper `validasi_akun()` & `buat_akun()` (validasi username/email unik, format, panjang password). |

## 2. Editor Teks Kaya pada Artikel Admin

| Berkas | Status | Keterangan |
|---|---|---|
| `assets/js/editor.js` | Baru | Editor mandiri (tanpa CDN/library eksternal): tebal, miring, garis bawah, coret, H2/H3/paragraf, daftar poin & nomor, kutipan, rata kiri/tengah/kanan, tautan, **unggah gambar dari komputer**, urungkan/ulangi, bersihkan format, **mode sumber HTML**, penghitung kata. Isi tersinkron otomatis ke `<textarea name="isi">`. |
| `admin/berita-form.php` | Diubah | Textarea isi berita diganti editor; HTML dibersihkan sebelum disimpan. Konten lama (teks polos) otomatis dikonversi menjadi paragraf saat diedit. |
| `admin/upload-gambar.php` | Baru | Endpoint JSON untuk unggah gambar isi berita: validasi MIME asli (JPG/PNG/WEBP/GIF), maks 5 MB, wajib sesi admin (balas JSON 401 saat sesi berakhir). |
| `includes/fungsi.php` | Diubah | `bersihkan_html()` — sanitasi daftar putih tag & atribut berbasis DOMDocument (menghapus `script`/`style`/`iframe`, atribut `on*`, URL `javascript:`/`data:`); `tampilkan_isi()` — konten editor dirender sebagai HTML bersih, konten lama tetap dirapikan jadi paragraf. |
| `artikel.php` | Diubah | Isi artikel tampil lewat `tampilkan_isi()`. |
| `assets/css/admin.css` | Diubah | Gaya bilah alat editor, area sunting, mode sumber, halaman login baru. |
| `assets/css/style.css` | Diubah | Gaya konten artikel kaya (h2/h3, daftar, kutipan, gambar, tabel) di portal publik. |

## 3. Lain-lain

- `README.md` disesuaikan (fitur baru, struktur folder, bagian akun tanpa kredensial demo).
- Berkas uji pengembangan (skrip uji sanitizer + E2E) berada di luar proyek, di folder `scripts/`.

## Cara Pakai Singkat

1. **Lupa password**: buka `admin/login.php` → "Lupa password?" → isi username + email yang
   terdaftar pada akun yang sama → pasang password baru → masuk.
2. **Buat akun**: tautan "Buat akun" di halaman login, atau menu **Akun → Tambah Akun**
   di dashboard (masuk sebagai administrator).
3. **Editor artikel**: form Tulis/Edit Berita → format dengan bilah alat; klik **Gambar**
   untuk mengunggah gambar dari komputer; tombol `</> HTML` untuk melihat kode sumber.
4. Ganti password bawaan (seed) lewat **Lupa Password** atau **Akun → Ubah Password Saya**.

## Catatan Keamanan

- Halaman `buat-akun.php` bersifat publik sesuai permintaan; untuk situs serius,
  batasi dengan undangan/CAPTCHA. Password minimal 6 karakter.
- Lupa password memakai kecocokan username + email (tanpa email transaksional);
  siapa pun yang tahu keduanya dapat mengganti password — pertimbangkan verifikasi
  email (SMTP) untuk produksi.
- Semua query tetap prepared statement; HTML artikel disanitasi daftar putih.
