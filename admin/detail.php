<?php
require '../config.php';
$petugas = wajib_petugas();
$q = db()->prepare('SELECT * FROM laporan WHERE id=?'); $q->execute([(int)($_GET['id'] ?? 0)]);
$r = $q->fetch();
if (!$r) { pesan('Laporan tidak ditemukan.', 'err'); header('Location: index.php'); exit; }
$flash = pesan();
$judul = 'Laporan #'.$r['id'];
include '_kepala.php';
?>
<main class="wrap">
  <p class="kembali"><a href="index.php">← Semua laporan</a></p>
  <?php if ($flash): ?><div class="flash <?= $flash[1] ?>" role="status"><?= h($flash[0]) ?></div><?php endif; ?>
  <div class="judul-halaman"><div>
    <p class="eyebrow">Laporan #<?= (int)$r['id'] ?> · <?= h(tgl($r['dibuat'], true)) ?></p>
    <h1><?= h($r['jalan']) ?></h1></div>
    <span class="badge besar <?= strtolower($r['status']) ?>"><?= h($r['status']) ?></span></div>

  <div class="detail-grid">
    <section class="panel">
      <a href="../uploads/<?= h($r['foto']) ?>" target="_blank" rel="noopener"><img class="foto-detail" src="../uploads/<?= h($r['foto']) ?>" alt="Foto kerusakan"></a>
      <dl class="data">
        <dt>Lokasi</dt><dd><?= h($r['kelurahan'] ? 'Kel. '.$r['kelurahan'].', ' : '') ?>Kec. <?= h($r['kecamatan']) ?>, Kota Makassar</dd>
        <?php if ($r['detail_lokasi']): ?><dt>Patokan</dt><dd><?= h($r['detail_lokasi']) ?></dd><?php endif; ?>
        <dt>Tingkat kerusakan</dt><dd><?= h($r['tingkat']) ?></dd>
        <dt>Keterangan</dt><dd><?= $r['keterangan'] ? nl2br(h($r['keterangan'])) : '<span class="redup">Tidak ada keterangan</span>' ?></dd>
        <dt>Tagar</dt><dd class="tags"><?php foreach (hashtags($r) as [$t]): ?><span class="tag"><?= h($t) ?></span><?php endforeach; ?></dd>
        <dt>Riwayat</dt><dd>Masuk <?= h(tgl($r['dibuat'], true)) ?>
          <?php if ($r['diproses_pada']): ?><br>Diproses <?= h(tgl($r['diproses_pada'], true)) ?> oleh <?= h($r['ditangani_oleh']) ?><?php endif; ?>
          <?php if ($r['selesai_pada']): ?><br>Selesai <?= h(tgl($r['selesai_pada'], true)) ?><?php endif; ?></dd>
      </dl>
    </section>

    <aside>
      <section class="panel privat">
        <h2>Data pelapor <span class="lencana-privat">Hanya petugas</span></h2>
        <p class="meta">Tidak tampil di situs publik. Gunakan untuk konfirmasi bila laporan mencurigakan atau diduga hoaks.</p>
        <dl class="data">
          <dt>Nama</dt><dd><?= h($r['nama'] ?: '-') ?></dd>
          <dt>Email</dt><dd><?php if ($r['email']): ?><a href="mailto:<?= h($r['email']) ?>"><?= h($r['email']) ?></a>
              <?php if ($r['email_terverifikasi']): ?><span class="centang" title="Email lolos verifikasi OTP">✓ Terverifikasi</span><?php else: ?><span class="redup">belum terverifikasi</span><?php endif; ?><?php else: ?>-<?php endif; ?></dd>
          <dt>Alamat pelapor</dt><dd><?= h($r['alamat_pelapor'] ?: '-') ?></dd>
        </dl>
      </section>

      <section class="panel">
        <h2>Titik lokasi</h2>
        <div id="peta-detail" data-lat="<?= h($r['lat']) ?>" data-lng="<?= h($r['lng']) ?>" data-status="<?= h($r['status']) ?>"></div>
        <p><a href="https://www.google.com/maps?q=<?= h($r['lat']) ?>,<?= h($r['lng']) ?>" target="_blank" rel="noopener">Buka di Google Maps</a></p>
      </section>

      <section class="panel tindakan">
        <?php if ($r['status'] === 'Baru'): ?>
          <p>Laporan ini belum diterima. Menerimanya akan mengubah status menjadi <b>Diproses</b>.</p>
          <form method="post" action="aksi.php"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="aksi" value="buka">
            <button class="btn full" type="submit">Terima Laporan</button></form>
        <?php elseif ($r['status'] === 'Diproses'): ?>
          <p>Laporan sedang diproses. Setelah jalan diperbaiki, simpan status untuk menandainya <b>Selesai</b> (titik di peta publik berubah hijau).</p>
          <form method="post" action="aksi.php" onsubmit="return confirm('Tandai laporan ini sebagai Selesai?')"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="aksi" value="simpan">
            <button class="btn full" type="submit">Simpan Status</button></form>
        <?php else: ?>
          <p class="selesai-info">✓ Laporan ini sudah selesai ditangani<?= $r['selesai_pada'] ? ' pada '.h(tgl($r['selesai_pada'], true)) : '' ?>.</p>
        <?php endif; ?>
      </section>

      <section class="panel zona-hapus">
        <h2>Hapus laporan</h2>
        <p class="meta">Untuk laporan palsu, ganda, atau tidak pantas. Laporan dan fotonya dihapus permanen dan tidak bisa dikembalikan.</p>
        <form method="post" action="aksi.php" onsubmit="return confirm('Hapus laporan #<?= (int)$r['id'] ?> secara permanen? Tindakan ini tidak bisa dibatalkan.')"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="aksi" value="hapus">
          <button class="btn bahaya full" type="submit">Hapus Laporan</button></form>
      </section>
    </aside>
  </div>
</main>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../assets/admin.js"></script>
</body></html>
