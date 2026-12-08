<?php
require '../config.php';
$petugas = wajib_petugas();
$flash = null; $kodeBaru = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $q = db()->prepare('SELECT * FROM petugas WHERE id=?'); $q->execute([$petugas['id']]);
    $p = $q->fetch();
    $kunci = 'akun|'.$petugas['id'];
    if (!throttle('akun', $kunci, 6, 15, false)) {
        $flash = ['Terlalu banyak percobaan. Coba lagi nanti.', 'err'];
    } elseif (!$p || !password_verify($_POST['sekarang'] ?? '', $p['sandi_hash'])) {
        throttle('akun', $kunci, 6, 15);
        $flash = ['Kata sandi saat ini salah.', 'err'];
    } elseif (($_POST['aksi'] ?? '') === 'sandi') {
        $baru = $_POST['baru'] ?? '';
        if (strlen($baru) < 8) $flash = ['Kata sandi baru minimal 8 karakter.', 'err'];
        elseif ($baru !== ($_POST['ulang'] ?? '')) $flash = ['Pengulangan kata sandi tidak sama.', 'err'];
        else {
            db()->prepare('UPDATE petugas SET sandi_hash=? WHERE id=?')->execute([password_hash($baru, PASSWORD_DEFAULT), $p['id']]);
            $flash = ['Kata sandi berhasil diganti.', 'ok'];
        }
    } elseif (($_POST['aksi'] ?? '') === 'kode') {
        $kodeBaru = kode_pemulihan_baru();
        db()->prepare('UPDATE petugas SET pemulihan_hash=? WHERE id=?')->execute([password_hash($kodeBaru, PASSWORD_DEFAULT), $p['id']]);
    }
}
$judul = 'Akun';
include '_kepala.php';
?>
<main class="wrap sempit">
  <p class="kembali"><a href="index.php">← Semua laporan</a></p>
  <div class="judul-halaman"><div><p class="eyebrow">Masuk sebagai <?= h($petugas['username']) ?></p><h1>Akun petugas</h1></div></div>
  <?php if ($flash): ?><div class="flash <?= $flash[1] ?>" role="status"><?= h($flash[0]) ?></div><?php endif; ?>

  <?php if ($kodeBaru): ?>
  <section class="panel">
    <h2>Kode pemulihan baru</h2>
    <p><b>Simpan di tempat aman</b> (catat atau cetak). Kode ini dipakai di halaman “Lupa kata sandi” dan tidak akan ditampilkan lagi. Kode lama sudah tidak berlaku.</p>
    <div class="kode-pemulihan"><?= h($kodeBaru) ?></div>
  </section>
  <?php endif; ?>

  <section class="panel">
    <h2>Ganti kata sandi</h2>
    <form method="post" class="form-akun">
      <input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="aksi" value="sandi">
      <label for="s1">Kata sandi saat ini</label><input id="s1" name="sekarang" type="password" required autocomplete="current-password">
      <label for="b1">Kata sandi baru (min. 8 karakter)</label><input id="b1" name="baru" type="password" required minlength="8" autocomplete="new-password">
      <label for="u1">Ulangi kata sandi baru</label><input id="u1" name="ulang" type="password" required minlength="8" autocomplete="new-password">
      <button class="btn" type="submit">Simpan kata sandi</button>
    </form>
  </section>

  <section class="panel">
    <h2>Kode pemulihan</h2>
    <p class="meta">Jika lupa kata sandi, kode ini memungkinkan Anda mengatur ulang sendiri tanpa bantuan pengembang. Membuat kode baru membuat kode lama tidak berlaku.</p>
    <form method="post" class="form-akun">
      <input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="aksi" value="kode">
      <label for="s2">Kata sandi saat ini</label><input id="s2" name="sekarang" type="password" required autocomplete="current-password">
      <button class="btn ghost" type="submit">Buat kode pemulihan baru</button>
    </form>
  </section>
</main></body></html>
