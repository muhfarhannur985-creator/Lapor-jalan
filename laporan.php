<?php
// Daftar laporan publik dengan filter dan halaman. Tidak memuat data pelapor.
require 'config.php'; require_once '_kartu.php';
$W = wilayah();
$kec = $_GET['kec'] ?? ''; $kel = $_GET['kel'] ?? ''; $st = $_GET['st'] ?? ''; $tk = $_GET['tingkat'] ?? '';
if (!isset($W[$kec])) { $kec = ''; $kel = ''; }
if ($kel !== '' && !in_array($kel, $W[$kec]['kelurahan'] ?? [], true)) $kel = '';
if (!in_array($st, ['belum', 'selesai'], true)) $st = '';
if (!in_array($tk, TINGKAT, true)) $tk = '';

$w = []; $p = [];
if ($kec !== '') { $w[] = 'kecamatan=?'; $p[] = $kec; }
if ($kel !== '') { $w[] = 'kelurahan=?'; $p[] = $kel; }
if ($tk !== '')  { $w[] = 'tingkat=?';   $p[] = $tk; }
if ($st === 'belum')   $w[] = "status<>'Selesai'";
if ($st === 'selesai') $w[] = "status='Selesai'";
$where = $w ? ' WHERE '.implode(' AND ', $w) : '';

$per = 12;
$c = db()->prepare('SELECT COUNT(*) FROM laporan'.$where); $c->execute($p);
$total = (int)$c->fetchColumn();
$jml = max(1, (int)ceil($total / $per));
$hal = min(max(1, (int)($_GET['hal'] ?? 1)), $jml);
$q = db()->prepare('SELECT id,jalan,kecamatan,kelurahan,detail_lokasi,lat,lng,tingkat,keterangan,foto,status,email_terverifikasi,dibuat
                    FROM laporan'.$where.' ORDER BY dibuat DESC LIMIT '.$per.' OFFSET '.(($hal - 1) * $per));
$q->execute($p);
$rows = $q->fetchAll();

$cur = ['kec' => $kec, 'kel' => $kel, 'st' => $st, 'tingkat' => $tk];
$ada_filter = $kec !== '' || $st !== '' || $tk !== '';
function url_hal(array $cur, int $n): string { return url_laporan($cur + ($n > 1 ? ['hal' => $n] : [])); }

$aktif = 'laporan'; $judul = 'Daftar laporan';
$sub = 'Semua laporan warga beserta statusnya. Identitas pelapor tidak ditampilkan.';
$skrip = ['laporan.js'];
include '_atas.php';
?>
<section id="daftar">
  <form method="get" action="laporan.php#daftar" class="filter-bar" id="filter">
    <a class="chip <?= $st === '' ? 'aktif' : '' ?>" href="<?= h(url_laporan(array_merge($cur, ['st' => '']))) ?>">Semua</a>
    <a class="chip <?= $st === 'belum' ? 'aktif' : '' ?>" href="<?= h(url_laporan(array_merge($cur, ['st' => 'belum']))) ?>">Belum ditangani</a>
    <a class="chip <?= $st === 'selesai' ? 'aktif' : '' ?>" href="<?= h(url_laporan(array_merge($cur, ['st' => 'selesai']))) ?>">Sudah ditangani</a>
    <?php if ($st): ?><input type="hidden" name="st" value="<?= h($st) ?>"><?php endif; ?>
    <?php if ($tk): ?><input type="hidden" name="tingkat" value="<?= h($tk) ?>"><?php endif; ?>
    <select name="kec" id="f-kec" aria-label="Kecamatan"><option value="">Semua kecamatan</option>
      <?php foreach (KECAMATAN as $k): ?><option <?= $k === $kec ? 'selected' : '' ?>><?= h($k) ?></option><?php endforeach; ?></select>
    <select name="kel" id="f-kel" aria-label="Kelurahan" <?= $kec === '' ? 'hidden' : '' ?>><option value="">Semua kelurahan</option>
      <?php if ($kec !== ''): foreach ($W[$kec]['kelurahan'] as $x): ?><option <?= $x === $kel ? 'selected' : '' ?>><?= h($x) ?></option><?php endforeach; endif; ?></select>
    <?php if ($ada_filter): ?><a class="hapus-filter" href="laporan.php#daftar">Hapus filter</a><?php endif; ?>
  </form>
  <p class="meta"><?= $total ?> laporan<?= $ada_filter ? ' sesuai filter' : '' ?>.</p>

  <?php if (!$rows): ?><p class="kosong">Belum ada laporan untuk filter ini. <a href="lapor.php">Buat laporan</a>.</p><?php endif; ?>
  <div class="daftar"><?php foreach ($rows as $r) kartu_laporan($r); ?></div>

  <?php if ($jml > 1): ?>
  <nav class="pager" aria-label="Halaman">
    <?php if ($hal > 1): ?><a href="<?= h(url_hal($cur, $hal - 1)) ?>">← Sebelumnya</a><?php else: ?><span class="mati">← Sebelumnya</span><?php endif; ?>
    <?php for ($i = 1; $i <= $jml; $i++): ?>
      <?php if ($i === $hal): ?><span class="aktif" aria-current="page"><?= $i ?></span><?php elseif ($i === 1 || $i === $jml || abs($i - $hal) <= 2): ?><a href="<?= h(url_hal($cur, $i)) ?>"><?= $i ?></a><?php elseif (abs($i - $hal) === 3): ?><span class="mati">…</span><?php endif; ?>
    <?php endfor; ?>
    <?php if ($hal < $jml): ?><a href="<?= h(url_hal($cur, $hal + 1)) ?>">Berikutnya →</a><?php else: ?><span class="mati">Berikutnya →</span><?php endif; ?>
  </nav>
  <?php endif; ?>
</section>
<?php include '_bawah.php'; ?>
