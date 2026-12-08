<?php
// Kepala halaman bersama untuk area petugas. Variabel: $judul, $petugas (opsional)
?>
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($judul) ?> - <?= APP_NAME ?> Petugas</title>
<link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="../assets/style.css?v=5">
</head>
<body class="admin">
<header class="topbar">
  <a class="brand" href="index.php"><img src="../assets/logo.svg" alt="" class="brand-logo"><span class="brand-name"><?= APP_NAME ?> <small>Petugas</small></span></a>
  <?php if (!empty($petugas)): ?>
  <nav class="topnav"><a href="index.php">Laporan</a><a href="petugas.php">Petugas</a><a href="akun.php">Akun</a><a href="../index.php" target="_blank" rel="noopener">Lihat situs</a><a href="logout.php" class="keluar">Keluar</a></nav>
  <?php endif; ?>
</header>
