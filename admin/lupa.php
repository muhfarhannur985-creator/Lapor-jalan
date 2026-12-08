<?php
require '../config.php';

// Tabel kode pemulihan dibuat otomatis bila belum ada (tidak perlu impor ulang database).
db()->exec('CREATE TABLE IF NOT EXISTS pemulihan_sandi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  petugas_id INT NOT NULL,
  kode_hash VARCHAR(255) NOT NULL,
  kadaluarsa DATETIME NOT NULL,
  percobaan TINYINT NOT NULL DEFAULT 0,
  dibuat DATETIME NOT NULL,
  INDEX (petugas_id)
) ENGINE=InnoDB');

$err = ''; $info = ''; $langkah = 1; $u = ''; $selesai = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';
    $u = trim($_POST['u'] ?? '');

    if ($aksi === 'kirim') {
        // ---- Langkah 1: kirim kode pemulihan ke email admin ----
        if ($u === '') {
            $err = 'Isi nama pengguna.';
        } elseif (!throttle('lupa_kirim', ip(), 5, 60) || !throttle('lupa_kirim_u', strtolower($u), 3, 60)) {
            $err = 'Terlalu banyak permintaan kode. Coba lagi dalam satu jam.';
        } else {
            $q = db()->prepare('SELECT id, username, nama FROM petugas WHERE username=?'); $q->execute([$u]);
            $p = $q->fetch();
            $ok = true;
            if ($p) {
                db()->prepare('DELETE FROM pemulihan_sandi WHERE petugas_id=?')->execute([$p['id']]);
                $kode  = kode_pemulihan_baru();           // format XXXX-XXXX-XXXX-XXXX
                $menit = intdiv(PEMULIHAN_BERLAKU, 60);
                $teks  = "Halo Admin,\n\nAda permintaan atur ulang kata sandi petugas di ".APP_NAME." untuk akun:\n"
                       . "    Nama pengguna : ".$p['username']."\n    Nama          : ".$p['nama']."\n\n"
                       . "Kode pemulihan:\n\n    $kode\n\n"
                       . "Kode berlaku $menit menit dan hanya bisa dipakai sekali. Berikan kode ini hanya kepada petugas yang bersangkutan.\n"
                       . "Jika permintaan ini tidak dikenal, abaikan email ini.\n\n".APP_NAME.' '.APP_KOTA;
                $html  = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:480px;margin:auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;color:#1e293b">'
                       . '<h2 style="margin:0 0 4px;color:#0f2a4a">'.h(APP_NAME).'</h2>'
                       . '<p style="margin:0 0 20px;color:#64748b;font-size:13px">Atur ulang kata sandi petugas</p>'
                       . '<p>Ada permintaan atur ulang kata sandi untuk akun <b>'.h($p['username']).'</b> ('.h($p['nama']).').</p>'
                       . '<p style="font-size:26px;font-weight:bold;letter-spacing:4px;text-align:center;background:#f1f5f9;border-radius:8px;padding:14px;margin:16px 0">'.h($kode).'</p>'
                       . '<p style="font-size:13px;color:#475569">Kode berlaku <b>'.$menit.' menit</b> dan hanya bisa dipakai sekali. Berikan kode ini hanya kepada petugas yang bersangkutan.</p>'
                       . '<p style="font-size:12px;color:#94a3b8">Jika permintaan ini tidak dikenal, abaikan email ini.</p></div>';
                [$ok, $galat] = kirim_email(ADMIN_EMAIL, 'Kode pemulihan kata sandi '.APP_NAME.': '.$p['username'], $teks, $html);
                if ($ok) {
                    db()->prepare('INSERT INTO pemulihan_sandi (petugas_id,kode_hash,kadaluarsa,dibuat) VALUES (?,?,?,?)')
                        ->execute([$p['id'], password_hash($kode, PASSWORD_DEFAULT), date('Y-m-d H:i:s', time() + PEMULIHAN_BERLAKU), date('Y-m-d H:i:s')]);
                } else {
                    $err = $galat ?: 'Kode gagal dikirim.';
                }
            }
            if (!$err) {
                // Pesan sama baik nama pengguna terdaftar maupun tidak (tidak membocorkan daftar akun).
                $langkah = 2;
                $info = 'Jika nama pengguna terdaftar, kode pemulihan telah dikirim ke email admin ('.samarkan_email(ADMIN_EMAIL).'). Minta kode tersebut kepada admin, lalu isi di bawah.';
            }
        }
    } elseif ($aksi === 'reset') {
        // ---- Langkah 2: kode + kata sandi baru ----
        $langkah = 2;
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
            $q = db()->prepare('SELECT id FROM petugas WHERE username=?'); $q->execute([$u]);
            $p = $q->fetch();
            $v = null;
            if ($p) {
                $q = db()->prepare('SELECT * FROM pemulihan_sandi WHERE petugas_id=? ORDER BY id DESC LIMIT 1');
                $q->execute([$p['id']]);
                $v = $q->fetch();
            }
            if (!$p || !$v || strtotime($v['kadaluarsa']) < time()) {
                throttle('lupa', $kunci, 5, 30);
                $err = 'Kode kedaluwarsa atau belum diminta. Kirim kode baru.';
                $langkah = 1;
            } elseif ((int)$v['percobaan'] >= 5) {
                $err = 'Terlalu banyak salah. Kirim kode baru.';
                $langkah = 1;
            } elseif (!password_verify($kode, $v['kode_hash'])) {
                db()->prepare('UPDATE pemulihan_sandi SET percobaan=percobaan+1 WHERE id=?')->execute([$v['id']]);
                throttle('lupa', $kunci, 5, 30);
                $err = 'Kode pemulihan salah.';
            } else {
                db()->prepare('UPDATE petugas SET sandi_hash=? WHERE id=?')->execute([password_hash($baru, PASSWORD_DEFAULT), $p['id']]);
                db()->prepare('DELETE FROM pemulihan_sandi WHERE petugas_id=?')->execute([$p['id']]);   // sekali pakai
                db()->prepare("DELETE FROM percobaan WHERE jenis IN ('login','lupa') AND kunci=?")->execute([$kunci]);
                $selesai = true;
            }
        }
    }
}
$judul = 'Lupa kata sandi'; $petugas = null;
include '_kepala.php';
?>
<main class="auth">
<?php if ($selesai): ?>
  <div class="kartu-auth">
    <img src="../assets/logo.svg" alt="" class="auth-logo">
    <h1>Kata sandi diganti</h1>
    <div class="flash ok">Anda sudah bisa masuk dengan kata sandi baru.</div>
    <a class="btn full" href="login.php">Masuk sekarang</a>
  </div>
<?php elseif ($langkah === 2): ?>
  <form method="post" class="kartu-auth">
    <img src="../assets/logo.svg" alt="" class="auth-logo">
    <h1>Masukkan kode pemulihan</h1>
    <?php if ($info): ?><div class="flash ok" role="status"><?= h($info) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="flash err" role="alert"><?= h($err) ?></div><?php endif; ?>
    <input type="hidden" name="t" value="<?= csrf() ?>">
    <input type="hidden" name="aksi" value="reset">
    <label for="u">Nama pengguna</label><input id="u" name="u" required value="<?= h($u) ?>" autocomplete="username">
    <label for="kode">Kode pemulihan (dari email admin)</label><input id="kode" name="kode" required autofocus placeholder="XXXX-XXXX-XXXX-XXXX" autocomplete="off" style="text-transform:uppercase">
    <label for="baru">Kata sandi baru (min. 8 karakter)</label><input id="baru" name="baru" type="password" required minlength="8" autocomplete="new-password">
    <label for="ulang">Ulangi kata sandi baru</label><input id="ulang" name="ulang" type="password" required minlength="8" autocomplete="new-password">
    <button class="btn full" type="submit">Atur ulang kata sandi</button>
    <p class="tautan-bawah"><a href="lupa.php">Kirim ulang kode</a> · <a href="login.php">Kembali ke halaman masuk</a></p>
  </form>
<?php else: ?>
  <form method="post" class="kartu-auth">
    <img src="../assets/logo.svg" alt="" class="auth-logo">
    <h1>Lupa kata sandi</h1>
    <p class="meta">Masukkan nama pengguna. Kode pemulihan akan dikirim ke <b>email admin</b> (<?= h(samarkan_email(ADMIN_EMAIL)) ?>). Kode berlaku <?= intdiv(PEMULIHAN_BERLAKU, 60) ?> menit.</p>
    <?php if ($err): ?><div class="flash err" role="alert"><?= h($err) ?></div><?php endif; ?>
    <input type="hidden" name="t" value="<?= csrf() ?>">
    <input type="hidden" name="aksi" value="kirim">
    <label for="u">Nama pengguna</label><input id="u" name="u" required autofocus value="<?= h($u) ?>" autocomplete="username">
    <button class="btn full" type="submit">Kirim kode ke email admin</button>
    <p class="tautan-bawah"><a href="login.php">Kembali ke halaman masuk</a></p>
  </form>
<?php endif; ?>
</main></body></html>
