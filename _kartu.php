<?php
// Fungsi bersama untuk kartu laporan dan tautan filter. Tidak memuat data pelapor.
function url_laporan(array $p = []): string {
    $a = array_filter($p, fn($v) => $v !== '' && $v !== null);
    return 'laporan.php'.($a ? '?'.http_build_query($a) : '').'#daftar';
}

function kartu_laporan(array $r): void {
    $wr = warna_status($r['status']); ?>
    <article class="kartu <?= $wr ?>">
      <img src="uploads/<?= h($r['foto']) ?>" alt="Foto kerusakan di <?= h($r['jalan']) ?>" loading="lazy">
      <div class="isi">
        <div class="atas"><span class="status-pill <?= $wr ?>"><i></i><?= h(status_publik($r['status'])) ?></span>
          <?php if ($r['email_terverifikasi']): ?><span class="verif-kecil" title="Pelapor lolos verifikasi email">✓ Pelapor terverifikasi</span><?php endif; ?></div>
        <h3><?= h($r['jalan']) ?></h3>
        <p class="meta"><?= h($r['kelurahan'] ? 'Kel. '.$r['kelurahan'].', ' : '') ?>Kec. <?= h($r['kecamatan']) ?> · <?= h(tgl($r['dibuat'])) ?></p>
        <?php if ($r['detail_lokasi']): ?><p class="meta">📍 <?= h($r['detail_lokasi']) ?></p><?php endif; ?>
        <?php if ($r['keterangan']): ?><p><?= h(mb_strimwidth($r['keterangan'], 0, 140, '…')) ?></p><?php endif; ?>
        <div class="tags"><?php foreach (hashtags($r) as [$t, $f]): ?><a class="tag" href="<?= h(url_laporan($f)) ?>"><?= h($t) ?></a><?php endforeach; ?></div>
        <div class="aksi-bawah"><a href="peta.php?id=<?= (int)$r['id'] ?>#peta">Lihat di peta</a>
          <a href="https://www.google.com/maps?q=<?= h($r['lat']) ?>,<?= h($r['lng']) ?>" target="_blank" rel="noopener">Google Maps</a></div>
      </div>
    </article>
<?php }
