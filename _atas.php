<?php
// Kepala bersama semua halaman publik.
// Variabel dari halaman: $aktif (beranda|lapor|peta|laporan), $judul, $sub, $peta (true bila memakai Leaflet),
// $hero_isi (HTML isi hero besar, hanya di beranda).
$aktif = $aktif ?? ''; $sub = $sub ?? ''; $peta = $peta ?? false; $hero_isi = $hero_isi ?? null;
$menu = ['beranda' => ['index.php', 'Beranda'], 'lapor' => ['lapor.php', 'Buat laporan'],
         'peta' => ['peta.php', 'Peta'], 'laporan' => ['laporan.php', 'Daftar laporan']];
$flash = $hero_isi === null ? pesan() : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($judul) ?> - <?= APP_NAME ?> <?= APP_KOTA ?></title>
<meta name="description" content="Platform aspirasi warga Kota Makassar untuk melaporkan jalan rusak dengan foto dan titik peta, lalu memantau penanganannya.">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<?php if ($peta): ?><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><?php endif; ?>
<link rel="stylesheet" href="assets/style.css?v=5">
</head>
<body>

<header class="hero<?= $hero_isi === null ? ' kecil' : '' ?>">
  <nav class="nav">
    <a class="brand" href="index.php" aria-label="<?= APP_NAME ?> <?= APP_KOTA ?>">
      <img src="assets/logo.svg" alt="" class="brand-logo">
      <span class="brand-name"><?= APP_NAME ?> <span><?= APP_KOTA ?></span></span>
    </a>
    <div class="nav-links">
      <?php foreach ($menu as $k => [$url, $nama]): ?>
      <a href="<?= $url ?>"<?= $k === $aktif ? ' class="aktif" aria-current="page"' : '' ?>><?= $nama ?></a>
      <?php endforeach; ?>
      <a href="admin/login.php" class="petugas">Masuk petugas</a>
    </div>
  </nav>
  <?php if ($hero_isi !== null): echo $hero_isi; else: ?>
  <div class="hero-body">
    <p class="eyebrow" style="color:var(--amber)"><?= APP_NAME ?> · Kota <?= APP_KOTA ?></p>
    <h1><?= h($judul) ?></h1>
    <?php if ($sub !== ''): ?><p class="hero-lead"><?= h($sub) ?></p><?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="jalan-hias" aria-hidden="true">
    <svg viewBox="0 0 1440 130" preserveAspectRatio="none">
      <path d="M0 130V70C240 40 480 95 720 70S1200 30 1440 60V130Z" fill="#22314F"/>
      <path d="M0 130V100C260 78 500 118 740 100S1200 70 1440 92V130Z" fill="#F5F3EC"/>
      <path class="marka-jalan" d="M0 84C260 62 500 102 740 84S1200 54 1440 76" fill="none" stroke="#FFB52E" stroke-width="3" stroke-dasharray="26 34" stroke-linecap="round"/>
    </svg>
  </div>
</header>

<main class="wrap">
<?php if ($flash): ?><div class="flash <?= h($flash[1]) ?>" role="status"><?= h($flash[0]) ?></div><?php endif; ?>
