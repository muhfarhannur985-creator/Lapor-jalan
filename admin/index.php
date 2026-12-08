<?php
require '../config.php';
$petugas = wajib_petugas();
$s = $_GET['s'] ?? '';
$w = ''; $p = [];
if (in_array($s, STATUS, true)) { $w = ' WHERE status=?'; $p[] = $s; }
$q = db()->prepare("SELECT * FROM laporan$w ORDER BY CASE status WHEN 'Baru' THEN 0 WHEN 'Diproses' THEN 1 ELSE 2 END,
   CASE tingkat WHEN 'Berat' THEN 0 WHEN 'Sedang' THEN 1 ELSE 2 END, dibuat DESC");
$q->execute($p);
$rows = $q->fetchAll();
$hit = ['Baru' => 0, 'Diproses' => 0, 'Selesai' => 0];
foreach (db()->query('SELECT status, COUNT(*) n FROM laporan GROUP BY status')->fetchAll() as $r) $hit[$r['status']] = (int)$r['n'];
$rek = db()->query("SELECT kecamatan, COUNT(*) n FROM laporan WHERE status<>'Selesai' GROUP BY kecamatan ORDER BY n DESC LIMIT 5")->fetchAll();
$flash = pesan();
$judul = 'Laporan';
include '_kepala.php';
?>
<main class="wrap">
  <?php if ($flash): ?><div class="flash <?= $flash[1] ?>" role="status"><?= h($flash[0]) ?></div><?php endif; ?>
  <div class="judul-halaman"><div><p class="eyebrow">Halo, <?= h($petugas['nama']) ?></p><h1>Laporan warga</h1></div></div>

  <div class="statistik">
    <div class="stat merah"><b><?= $hit['Baru'] ?></b><span>Laporan baru</span></div>
    <div class="stat kuning"><b><?= $hit['Diproses'] ?></b><span>Sedang diproses</span></div>
    <div class="stat hijau"><b><?= $hit['Selesai'] ?></b><span>Selesai</span></div>
  </div>
  <?php if ($rek): ?><p class="meta">Kecamatan dengan laporan terbuka terbanyak:
    <?php foreach ($rek as $i => $r): ?><?= $i ? ', ' : '' ?><b><?= h($r['kecamatan']) ?></b> (<?= $r['n'] ?>)<?php endforeach; ?></p><?php endif; ?>

  <div class="tab-status" role="tablist">
    <a href="index.php" class="<?= $s === '' ? 'aktif' : '' ?>">Semua</a>
    <?php foreach (STATUS as $x): ?><a href="?s=<?= $x ?>" class="<?= $s === $x ? 'aktif' : '' ?>"><?= $x ?></a><?php endforeach; ?>
  </div>

  <?php if (!$rows): ?><p class="kosong">Belum ada laporan untuk tampilan ini.</p><?php endif; ?>
  <div class="daftar-admin">
  <?php foreach ($rows as $r): ?>
    <article class="kartu-lap st-<?= strtolower($r['status']) ?>">
      <img src="../uploads/<?= h($r['foto']) ?>" alt="Foto laporan #<?= (int)$r['id'] ?>" loading="lazy">
      <div class="isi">
        <div class="baris-atas"><span class="badge <?= strtolower($r['status']) ?>"><?= h($r['status']) ?></span><span class="meta">#<?= (int)$r['id'] ?> · <?= h(tgl($r['dibuat'], true)) ?></span></div>
        <h3><?= h($r['jalan']) ?></h3>
        <p class="meta"><?= h($r['kelurahan'] ? 'Kel. '.$r['kelurahan'].', ' : '') ?>Kec. <?= h($r['kecamatan']) ?> · kerusakan <b><?= h(strtolower($r['tingkat'])) ?></b></p>
        <div class="tags"><?php foreach (hashtags($r) as [$t]): ?><span class="tag"><?= h($t) ?></span><?php endforeach; ?></div>
        <form method="post" action="aksi.php" class="aksi">
          <input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="aksi" value="buka">
          <button class="btn kecil" type="submit">Lihat Laporan</button>
          <?php if ($r['status'] === 'Baru'): ?><span class="petunjuk">Status otomatis menjadi “Diproses”</span><?php endif; ?>
        </form>
        <form method="post" action="aksi.php" class="aksi" onsubmit="return confirm('Hapus laporan #<?= (int)$r['id'] ?> secara permanen?')">
          <input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="aksi" value="hapus">
          <button class="btn kecil bahaya" type="submit">Hapus</button>
        </form>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</main></body></html>
