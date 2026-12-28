-- Migrasi 2.1: tabel `pengaturan` untuk fitur Pengaturan Situs
-- (logo utama, favicon, warna tema, SEO) — jogjamedia.id
--
-- Jalankan lewat phpMyAdmin / mysql-cli pada instalasi yang sudah berjalan:
--   mysql -u root jogjamedia < sql/migrasi-pengaturan.sql
-- Untuk instalasi baru, tabel ini sudah termasuk dalam sql/jogjamedia.sql.

USE `jogjamedia`;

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
