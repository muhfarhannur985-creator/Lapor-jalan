<?php
// Beranda: pengantar, statistik, cara kerja, dan 3 laporan terbaru.
require 'config.php'; require_once '_kartu.php';
$s = db()->query("SELECT COUNT(*) total, COALESCE(SUM(CASE WHEN status<>'Selesai' THEN 1 ELSE 0 END),0) belum,
                  COALESCE(SUM(CASE WHEN status='Selesai' THEN 1 ELSE 0 END),0) selesai FROM laporan")->fetch();
$rows = db()->query('SELECT id,jalan,kecamatan,kelurahan,detail_lokasi,lat,lng,tingkat,keterangan,foto,status,email_terverifikasi,dibuat
                     FROM laporan ORDER BY dibuat DESC LIMIT 3')->fetchAll();

$aktif = 'beranda'; $judul = 'Laporkan jalan rusak';
ob_start(); ?>
  <div class="hero-body">
    <p class="eyebrow" style="color:var(--amber)">Aspirasi warga · Kota <?= APP_KOTA ?></p>
    <h1>Jalan rusak? <em>Laporkan</em>, pantau sampai <em>tuntas</em>.</h1>
    <p class="hero-lead">Satu foto, satu titik di peta. Laporan Anda tercatat per kelurahan, terlihat publik di peta, dan statusnya berubah dari merah menjadi hijau saat petugas menuntaskannya.</p>
    <div class="hero-cta"><a class="btn" href="lapor.php">Laporkan jalan rusak</a><a class="btn ghost" href="peta.php" style="color:#fff">Lihat peta kerusakan</a></div>
    <div class="hero-stats">
      <div class="chip-stat"><b><?= (int)$s['total'] ?></b><span>laporan masuk</span></div>
      <div class="chip-stat merah"><b><?= (int)$s['belum'] ?></b><span>belum ditangani</span></div>
      <div class="chip-stat hijau"><b><?= (int)$s['selesai'] ?></b><span>sudah ditangani</span></div>
    </div>
  </div>
<?php $hero_isi = ob_get_clean();
include '_atas.php';
?>
<section class="cara" aria-label="Cara kerja">
  <div class="langkah-kartu"><div class="no">1</div><h3>Lapor dengan foto</h3><p>Pilih kecamatan dan kelurahan, tandai titik di peta, unggah foto kerusakan.</p></div>
  <div class="langkah-kartu"><div class="no">2</div><h3>Verifikasi Email</h3><p>Email Gmail Anda diverifikasi dengan kode OTP agar laporan bisa dipertanggungjawabkan.</p></div>
  <div class="langkah-kartu"><div class="no">3</div><h3>Pantau sampai tuntas</h3><p>Titik merah berubah hijau saat petugas menyelesaikan perbaikan.</p></div>
</section>

<section>
  <div class="bagian-judul-baris">
    <div class="judul-seksi"><p class="eyebrow">Terbaru</p><h2>Laporan terbaru</h2></div>
    <a class="chip" href="laporan.php">Lihat semua laporan →</a>
  </div>
  <?php if (!$rows): ?><p class="kosong">Belum ada laporan. Jadilah yang pertama melapor.</p><?php endif; ?>
  <div class="daftar"><?php foreach ($rows as $r) kartu_laporan($r); ?></div>
</section>

<div class="band-cta">
  <div><h2>Lihat jalan rusak di sekitar Anda?</h2><p>Laporan hanya butuh beberapa menit. Identitas Anda tidak ditampilkan ke publik.</p></div>
  <a class="btn" href="lapor.php">Buat laporan</a>
</div>
<?php include '_bawah.php'; ?>
