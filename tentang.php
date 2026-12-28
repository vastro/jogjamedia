<?php
/** Halaman tentang: profil, redaksi, pedoman, kontak. */
require_once __DIR__ . '/includes/tampilan.php';

portal_kepala('Tentang Kami', 'Profil, redaksi, pedoman media siber, dan kontak jogjamedia.id');
?>

<nav class="breadcrumb">
  <a href="<?= u() ?>">Beranda</a>
  <span class="pemisah">/</span>
  <span>Tentang Kami</span>
</nav>

<div class="baris-utama" style="margin-top:10px">
  <div class="kolom-isi">
    <article class="artikel-lengkap">
      <h1>Tentang jogjamedia.id</h1>
      <div class="isi-artikel" style="margin-top:10px">
        <p><strong>jogjamedia.id</strong> adalah portal berita daring yang berbasis di Yogyakarta, Daerah Istimewa Yogyakarta. Kami menghadirkan berita terkini seputar peristiwa kota, wisata, kuliner, seni budaya, ekonomi, olahraga, serta perkembangan teknologi di Jogja dan sekitarnya &mdash; cepat, akurat, dan berimbang.</p>
        <p>Redaksi kami bekerja mengikuti kaidah jurnalistik yang baik: memverifikasi setiap informasi sebelum tayang, menjaga privasi sumber, serta memberikan ruang hak jawab yang setara kepada semua pihak. Konten dapat dibaca secara gratis melalui peramban ponsel maupun komputer.</p>
        <p>Sebagai media siber yang berkomitmen pada Undang-Undang ITE dan Pedoman Pemberitaan Media Siber yang ditetapkan Dewan Pers, kami menyediakan mekanisme koreksi, hak jawab, dan hak koreksi yang dapat diakses melalui kontak redaksi di bawah.</p>
      </div>

      <h2 id="redaksi" style="font-size:20px;margin:26px 0 12px;padding-top:18px;border-top:1px solid var(--line)">Susunan Redaksi</h2>
      <table style="width:100%;border-collapse:collapse;font-size:14px">
        <tr style="background:var(--page)"><th style="text-align:left;padding:10px 12px">Jabatan</th><th style="text-align:left;padding:10px 12px">Nama</th></tr>
        <?php
        $redaksi = [
          ['Pemimpin Redaksi', 'Dyah Ayu Prameswari'],
          ['Editor Pelaksana', 'Rizal Fahmi Nugroho'],
          ['Redaktur Rubrik Kota', 'Sekar Larasati'],
          ['Redaktur Rubrik Wisata &amp; Budaya', 'Bagus Winarno'],
          ['Reporter Utama', 'Galih Setyawan'],
          ['Reporter', 'Anindya Maharani'],
        ];
        foreach ($redaksi as $i => $r): ?>
        <tr style="<?= $i % 2 ? 'background:var(--page)' : '' ?>">
          <td style="padding:9px 12px"><?= esc($r[0]) ?></td>
          <td style="padding:9px 12px;font-weight:600"><?= esc($r[1]) ?></td>
        </tr>
        <?php endforeach; ?>
      </table>

      <h2 id="pedoman" style="font-size:20px;margin:26px 0 12px;padding-top:18px;border-top:1px solid var(--line)">Pedoman Media Siber</h2>
      <div class="isi-artikel">
        <p>jogjamedia.id mengacu pada Pedoman Pemberitaan Media Siber Dewan Pers. Verifikasi berita dilakukan melalui minimal dua sumber independen; berita yang belum terverifikasi tidak akan kita publikasikan. Setiap pihak yang merasa dirugikan dapat mengajukan hak jawab melalui email redaksi, dan akan kami tayangkan dalam 2&times;24 jam tanpa pengubahan makna.</p>
        <p>Materi yang dikirim pembaca melalui kolom komentar adalah tanggung jawab pengirim. Redaksi berhak menyaring komentar yang mengandung SARA, ujaran kebencian, atau pelanggaran hukum lainnya.</p>
      </div>

      <h2 id="kontak" style="font-size:20px;margin:26px 0 12px;padding-top:18px;border-top:1px solid var(--line)">Kontak &amp; Kantor</h2>
      <div class="isi-artikel">
        <p><strong>PT Jogja Media Digital</strong><br>Jl. Jend. Sudirman No. 45, Kota Yogyakarta, DIY 55223<br>Email: redaksi@jogjamedia.id &bull; Iklan: ads@jogjamedia.id<br>Telepon: (0274) 555-123 &bull; WhatsApp Redaksi: 0812-3456-7890</p>
        <p>Jam kerja redaksi: Senin&ndash;Jumat 08.00&ndash;20.00 WIB, Sabtu&ndash;Minggu 09.00&ndash;15.00 WIB. Rubrik berita terkini dipantau 24 jam.</p>
      </div>
    </article>
  </div>

  <?php sidebar_portal(); ?>
</div>

<?php portal_ekor(); ?>
