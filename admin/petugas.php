<?php
// Kelola petugas: tambah petugas baru, atur ulang kata sandi petugas lain, hapus petugas lama.
// Dibuat agar pergantian petugas admin tidak perlu bantuan pengembang atau akses manual ke database/hosting.
require '../config.php';
$petugas = wajib_petugas();
$flash = null; $tampilKode = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $q = db()->prepare('SELECT * FROM petugas WHERE id=?'); $q->execute([$petugas['id']]);
    $saya = $q->fetch();
    $kunci = 'kelola|'.$petugas['id'];
    $aksi = $_POST['aksi'] ?? '';

    // Setiap perubahan wajib konfirmasi dengan kata sandi petugas yang sedang masuk
    if (!throttle('akun', $kunci, 6, 15, false)) {
        $flash = ['Terlalu banyak percobaan. Coba lagi dalam 15 menit.', 'err'];
    } elseif (!$saya || !password_verify($_POST['konfirmasi'] ?? '', $saya['sandi_hash'])) {
        throttle('akun', $kunci, 6, 15);
        $flash = ['Kata sandi Anda salah, perubahan dibatalkan.', 'err'];
    } elseif ($aksi === 'tambah') {
        $u = strtolower(trim($_POST['username'] ?? ''));
        $nama = mb_substr(trim($_POST['nama'] ?? ''), 0, 80);
        $baru = $_POST['baru'] ?? '';
        $ada = db()->prepare('SELECT COUNT(*) FROM petugas WHERE username=?'); $ada->execute([$u]);
        if (!preg_match('/^[a-z0-9._-]{3,30}$/', $u)) $flash = ['Nama pengguna 3-30 karakter: huruf kecil, angka, titik, strip, garis bawah.', 'err'];
        elseif (mb_strlen($nama) < 3) $flash = ['Nama petugas wajib diisi.', 'err'];
        elseif (strlen($baru) < 8) $flash = ['Kata sandi minimal 8 karakter.', 'err'];
        elseif ($baru !== ($_POST['ulang'] ?? '')) $flash = ['Pengulangan kata sandi tidak sama.', 'err'];
        elseif ((int)$ada->fetchColumn() > 0) $flash = ['Nama pengguna sudah dipakai.', 'err'];
        else {
            $kode = kode_pemulihan_baru();
            db()->prepare('INSERT INTO petugas (username,nama,sandi_hash,pemulihan_hash) VALUES (?,?,?,?)')
                ->execute([$u, $nama, password_hash($baru, PASSWORD_DEFAULT), password_hash($kode, PASSWORD_DEFAULT)]);
            $flash = ['Petugas "'.$u.'" ditambahkan. Berikan kata sandi dan kode pemulihan di bawah kepadanya.', 'ok'];
            $tampilKode = [$u, $kode];
        }
    } elseif ($aksi === 'reset' || $aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $t = db()->prepare('SELECT * FROM petugas WHERE id=?'); $t->execute([$id]);
        $target = $t->fetch();
        if (!$target) {
            $flash = ['Petugas tidak ditemukan.', 'err'];
        } elseif ($aksi === 'reset') {
            $baru = $_POST['baru'] ?? '';
            if (strlen($baru) < 8) $flash = ['Kata sandi sementara minimal 8 karakter.', 'err'];
            else {
                $kode = kode_pemulihan_baru();
                db()->prepare('UPDATE petugas SET sandi_hash=?, pemulihan_hash=? WHERE id=?')
                    ->execute([password_hash($baru, PASSWORD_DEFAULT), password_hash($kode, PASSWORD_DEFAULT), $id]);
                $flash = ['Kata sandi "'.$target['username'].'" diatur ulang. Kode pemulihan lama tidak berlaku lagi.', 'ok'];
                $tampilKode = [$target['username'], $kode];
            }
        } else { // hapus
            $jumlah = (int)db()->query('SELECT COUNT(*) FROM petugas')->fetchColumn();
            if ($id === (int)$petugas['id']) $flash = ['Anda tidak bisa menghapus akun yang sedang dipakai.', 'err'];
            elseif ($jumlah <= 1) $flash = ['Minimal harus ada satu petugas.', 'err'];
            else {
                db()->prepare('DELETE FROM petugas WHERE id=?')->execute([$id]);
                $flash = ['Petugas "'.$target['username'].'" dihapus dan tidak bisa masuk lagi.', 'ok'];
            }
        }
    } else {
        $flash = ['Aksi tidak dikenal.', 'err'];
    }
}

$daftar = db()->query('SELECT id, username, nama, dibuat FROM petugas ORDER BY id')->fetchAll();
$judul = 'Kelola petugas';
include '_kepala.php';
?>
<main class="wrap sempit">
  <p class="kembali"><a href="index.php">← Semua laporan</a></p>
  <div class="judul-halaman"><div><p class="eyebrow">Pergantian petugas</p><h1>Kelola petugas</h1></div></div>
  <?php if ($flash): ?><div class="flash <?= h($flash[1]) ?>" role="status"><?= h($flash[0]) ?></div><?php endif; ?>

  <?php if ($tampilKode): ?>
  <section class="panel">
    <h2>Kode pemulihan untuk <?= h($tampilKode[0]) ?></h2>
    <p><b>Catat sekarang.</b> Kode ini hanya tampil sekali dan dipakai di halaman “Lupa kata sandi”.</p>
    <div class="kode-pemulihan"><?= h($tampilKode[1]) ?></div>
  </section>
  <?php endif; ?>

  <section class="panel">
    <h2>Petugas terdaftar</h2>
    <?php foreach ($daftar as $d): $saya_ini = (int)$d['id'] === (int)$petugas['id']; ?>
    <div class="baris-petugas" style="padding:12px 0;border-top:1px solid #E4E0D2">
      <p style="margin:0"><b><?= h($d['username']) ?></b> · <?= h($d['nama']) ?><?= $saya_ini ? ' <span class="redup">(Anda)</span>' : '' ?>
        <br><span class="meta">Dibuat <?= h(tgl($d['dibuat'])) ?></span></p>
      <?php if (!$saya_ini): ?>
      <details style="margin-top:8px"><summary>Atur ulang kata sandi atau hapus</summary>
        <form method="post" class="form-akun" onsubmit="return confirm('Lanjutkan?')">
          <input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
          <label>Kata sandi sementara baru (min. 8 karakter)</label><input name="baru" type="password" minlength="8" autocomplete="new-password">
          <label>Kata sandi Anda (konfirmasi)</label><input name="konfirmasi" type="password" required autocomplete="current-password">
          <button class="btn ghost" type="submit" name="aksi" value="reset">Atur ulang kata sandi</button>
          <button class="btn ghost" type="submit" name="aksi" value="hapus" formnovalidate>Hapus petugas</button>
        </form>
      </details>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </section>

  <section class="panel">
    <h2>Tambah petugas baru</h2>
    <p class="meta">Untuk petugas pengganti. Petugas lama bisa dihapus di atas setelah akun baru dibuat.</p>
    <form method="post" class="form-akun">
      <input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="aksi" value="tambah">
      <label for="tu">Nama pengguna</label><input id="tu" name="username" required maxlength="30" autocomplete="off" placeholder="contoh: budi.pupr">
      <label for="tn">Nama petugas</label><input id="tn" name="nama" required maxlength="80" autocomplete="off">
      <label for="tb">Kata sandi awal (min. 8 karakter)</label><input id="tb" name="baru" type="password" required minlength="8" autocomplete="new-password">
      <label for="tl">Ulangi kata sandi awal</label><input id="tl" name="ulang" type="password" required minlength="8" autocomplete="new-password">
      <label for="tk">Kata sandi Anda (konfirmasi)</label><input id="tk" name="konfirmasi" type="password" required autocomplete="current-password">
      <button class="btn" type="submit">Tambah petugas</button>
    </form>
  </section>
</main></body></html>
