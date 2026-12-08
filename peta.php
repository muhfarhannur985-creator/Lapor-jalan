<?php
// Peta publik: merah = belum ditangani, kuning = sedang diproses, hijau = sudah ditangani.
require 'config.php';
$rows = db()->query('SELECT id,jalan,kecamatan,kelurahan,lat,lng,tingkat,status,foto FROM laporan ORDER BY dibuat DESC LIMIT 500')->fetchAll();
$s = db()->query("SELECT COALESCE(SUM(CASE WHEN status='Baru' THEN 1 ELSE 0 END),0) belum,
                  COALESCE(SUM(CASE WHEN status='Diproses' THEN 1 ELSE 0 END),0) proses,
                  COALESCE(SUM(CASE WHEN status='Selesai' THEN 1 ELSE 0 END),0) selesai FROM laporan")->fetch();
$titik = array_map(fn($r) => ['id' => (int)$r['id'], 'lat' => (float)$r['lat'], 'lng' => (float)$r['lng'], 'jalan' => $r['jalan'],
    'status' => $r['status'], 'label' => status_publik($r['status']), 'warna' => warna_status($r['status']), 'tingkat' => $r['tingkat'],
    'lokasi' => ($r['kelurahan'] ? 'Kel. '.$r['kelurahan'].', ' : '').'Kec. '.$r['kecamatan'], 'foto' => 'uploads/'.$r['foto']], $rows);
$J = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

$aktif = 'peta'; $judul = 'Peta kerusakan jalan';
$sub = 'Di mana saja jalan yang rusak di Kota Makassar? Klik titik untuk melihat foto dan statusnya.';
$peta = true; $skrip = ['peta.js'];
$js_data = 'const TITIK = '.json_encode($titik, $J).'; const BATAS = '.json_encode(BATAS, $J).';';
include '_atas.php';
?>
<section id="peta">
  <div class="legenda"><span><i class="titik merah"></i> Merah: belum ditangani (<?= (int)$s['belum'] ?>)</span><span><i class="titik kuning"></i> Kuning: sedang diproses (<?= (int)$s['proses'] ?>)</span><span><i class="titik hijau"></i> Hijau: sudah ditangani (<?= (int)$s['selesai'] ?>)</span></div>
  <div id="peta-publik"></div>
  <p class="meta" style="margin-top:14px">Ingin melihat dalam bentuk daftar? <a href="laporan.php">Buka daftar laporan</a>. Menemukan jalan rusak? <a href="lapor.php">Buat laporan</a>.</p>
</section>
<?php include '_bawah.php'; ?>
