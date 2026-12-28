-- Migrasi 2.2: tabel `pengaturan` untuk fitur Pengaturan Situs
-- (logo utama, favicon, warna tema, SEO) — jogjamedia.id
--
-- CUKUP 1 DATABASE: berkas ini dijalankan pada database yang SUDAH DIPAKAI
-- situs (data berita/komentar Anda aman — tidak ada tabel yang dihapus).
--
-- Cara di phpMyAdmin: klik nama database Anda di sidebar kiri → tab Import →
-- pilih berkas ini → Go. Tidak perlu membuat database baru.
--
-- CATATAN: sebenarnya Anda tidak perlu import SQL sama sekali — aplikasi versi
-- 2.2 membuat tabel ini OTOMATIS saat pertama kali dipakai. Berkas ini hanya
-- cadangan untuk hosting yang membatasi hak CREATE database.

CREATE TABLE IF NOT EXISTS `pengaturan` (
  `kunci` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nilai awal (aman dijalankan ulang: baris yang sudah ada tidak ditimpa)
INSERT IGNORE INTO `pengaturan` (`kunci`, `nilai`) VALUES
('logo', ''),
('favicon', ''),
('warna_utama', '#d81b2a'),
('warna_gelap', '#a01220'),
('seo_judul', 'jogjamedia.id — Berita Jogja Terkini & Terpercaya'),
('seo_deskripsi', 'Portal berita Yogyakarta terkini: peristiwa, wisata, kuliner, budaya, ekonomi, dan olahraga di Jogja.'),
('seo_keywords', 'berita jogja, yogyakarta, wisata jogja, kuliner jogja, budaya jogja, peristiwa jogja');
