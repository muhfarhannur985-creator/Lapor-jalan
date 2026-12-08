<?php
require '../config.php';
if (!empty($_SESSION['petugas'])) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $u = trim($_POST['u'] ?? '');
    $kunci = strtolower($u).'|'.ip();
    if (!throttle('login', $kunci, 8, 15, false)) {
        $err = 'Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit, atau gunakan "Lupa kata sandi".';
    } else {
        $q = db()->prepare('SELECT * FROM petugas WHERE username=?'); $q->execute([$u]);
        $p = $q->fetch();
        // password_verify tetap dijalankan walau pengguna tidak ada, agar waktu respons seragam
        $cocok = password_verify($_POST['p'] ?? '', $p['sandi_hash'] ?? '$2y$10$itMVpLV6.qhw56H1z7OQ.eFZD5HWutIhwda7x6TwOUDdHdi.nKkHa');
        if ($p && $cocok) {
            session_regenerate_id(true);
            $_SESSION['petugas'] = ['id' => (int)$p['id'], 'username' => $p['username'], 'nama' => $p['nama']];
            header('Location: index.php'); exit;
        }
        throttle('login', $kunci, 8, 15);   // catat percobaan gagal
        $err = 'Nama pengguna atau kata sandi salah.';
    }
}
$judul = 'Masuk'; $petugas = null;
include '_kepala.php';
?>
<main class="auth">
  <form method="post" class="kartu-auth">
    <img src="../assets/logo.svg" alt="" class="auth-logo">
    <h1>Masuk petugas</h1>
    <p class="meta">Khusus petugas dinas yang menindaklanjuti laporan warga.</p>
    <?php if ($err): ?><div class="flash err" role="alert"><?= h($err) ?></div><?php endif; ?>
    <input type="hidden" name="t" value="<?= csrf() ?>">
    <label for="u">Nama pengguna</label><input id="u" name="u" required autofocus autocomplete="username">
    <label for="p">Kata sandi</label><input id="p" name="p" type="password" required autocomplete="current-password">
    <button class="btn full" type="submit">Masuk</button>
    <p class="tautan-bawah"><a href="lupa.php">Lupa kata sandi?</a> · <a href="../index.php">Kembali ke beranda</a></p>
  </form>
</main></body></html>
