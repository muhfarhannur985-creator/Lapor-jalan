<?php
require '../config.php';
$err = ''; $kodeBaru = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $u = trim($_POST['u'] ?? '');
    $kode = format_kode($_POST['kode'] ?? '');
    $baru = $_POST['baru'] ?? ''; $ulang = $_POST['ulang'] ?? '';
    $kunci = strtolower($u).'|'.ip();
    if (!throttle('lupa', $kunci, 5, 30, false)) {
        $err = 'Terlalu banyak percobaan. Coba lagi dalam 30 menit.';
    } elseif (strlen($baru) < 8) {
        $err = 'Kata sandi baru minimal 8 karakter.';
    } elseif ($baru !== $ulang) {
        $err = 'Pengulangan kata sandi tidak sama.';
    } else {
        $q = db()->prepare('SELECT * FROM petugas WHERE username=?'); $q->execute([$u]);
        $p = $q->fetch();
        if ($p && $p['pemulihan_hash'] && password_verify($kode, $p['pemulihan_hash'])) {
            $kodeBaru = kode_pemulihan_baru();   // kode lama hangus, wajib simpan kode baru
            db()->prepare('UPDATE petugas SET sandi_hash=?, pemulihan_hash=? WHERE id=?')
                ->execute([password_hash($baru, PASSWORD_DEFAULT), password_hash($kodeBaru, PASSWORD_DEFAULT), $p['id']]);
            db()->prepare("DELETE FROM percobaan WHERE jenis IN ('login','lupa') AND kunci=?")->execute([$kunci]);
        } else {
            throttle('lupa', $kunci, 5, 30);
            $err = 'Nama pengguna atau kode pemulihan tidak cocok.';
        }
    }
}
$judul = 'Lupa kata sandi'; $petugas = null;
include '_kepala.php';
?>
<main class="auth">
<?php if ($kodeBaru): ?>
  <div class="kartu-auth">
    <img src="../assets/logo.svg" alt="" class="auth-logo">
    <h1>Kata sandi diganti</h1>
    <div class="flash ok">Anda sudah bisa masuk dengan kata sandi baru.</div>
    <p><b>Simpan kode pemulihan baru ini.</b> Kode lama tidak berlaku lagi dan kode ini tidak akan ditampilkan lagi.</p>
    <div class="kode-pemulihan"><?= h($kodeBaru) ?></div>
    <a class="btn full" href="login.php">Masuk sekarang</a>
  </div>
<?php else: ?>
  <form method="post" class="kartu-auth">
    <img src="../assets/logo.svg" alt="" class="auth-logo">
    <h1>Lupa kata sandi</h1>
    <p class="meta">Masukkan nama pengguna dan <b>kode pemulihan</b> (16 karakter) yang disimpan petugas saat akun dibuat atau terakhir diperbarui. Tidak perlu menghubungi pengembang.</p>
    <?php if ($err): ?><div class="flash err" role="alert"><?= h($err) ?></div><?php endif; ?>
    <input type="hidden" name="t" value="<?= csrf() ?>">
    <label for="u">Nama pengguna</label><input id="u" name="u" required autofocus autocomplete="username">
    <label for="kode">Kode pemulihan</label><input id="kode" name="kode" required placeholder="XXXX-XXXX-XXXX-XXXX" autocomplete="off" style="text-transform:uppercase">
    <label for="baru">Kata sandi baru (min. 8 karakter)</label><input id="baru" name="baru" type="password" required minlength="8" autocomplete="new-password">
    <label for="ulang">Ulangi kata sandi baru</label><input id="ulang" name="ulang" type="password" required minlength="8" autocomplete="new-password">
    <button class="btn full" type="submit">Atur ulang kata sandi</button>
    <p class="tautan-bawah"><a href="login.php">Kembali ke halaman masuk</a></p>
  </form>
<?php endif; ?>
</main></body></html>
