<?php
// Endpoint JSON untuk verifikasi email/Gmail (OTP). Dipanggil oleh assets/lapor.js
require 'config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function balas(array $d, int $kode = 200) { http_response_code($kode); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') balas(['ok' => false, 'pesan' => 'Metode tidak valid.'], 405);
$in = json_decode(file_get_contents('php://input'), true) ?: [];
if (!hash_equals($_SESSION['t'] ?? '', (string)($in['t'] ?? ''))) balas(['ok' => false, 'pesan' => 'Sesi tidak valid. Muat ulang halaman.'], 400);

$email = norm_email((string)($in['email'] ?? ''));
if (!$email) balas(['ok' => false, 'pesan' => 'Alamat email tidak valid. Contoh: nama@gmail.com.']);
$aksi = $in['aksi'] ?? '';

if ($aksi === 'kirim') {
    // Jeda 60 detik per email, maksimal 5 permintaan per jam per email dan 10 per jam per perangkat
    $ada = db()->prepare('SELECT COUNT(*) FROM verifikasi_email WHERE email=? AND dibuat >= ?');
    $ada->execute([$email, date('Y-m-d H:i:s', time() - 60)]);
    if ((int)$ada->fetchColumn() > 0) balas(['ok' => false, 'pesan' => 'Tunggu 60 detik sebelum meminta kode lagi.']);
    if (!throttle('otp_email', $email, 5, 60) || !throttle('otp_ip', ip(), 10, 60))
        balas(['ok' => false, 'pesan' => 'Terlalu banyak permintaan kode. Coba lagi dalam satu jam.']);

    $hasil = sendEmail($email);   // buat kode + template OTP otomatis, lalu kirim ke email
    if (!$hasil['ok']) balas(['ok' => false, 'pesan' => $hasil['galat'] ?: 'Kode gagal dikirim.']);
    $kode = $hasil['kode'];

    db()->prepare('INSERT INTO verifikasi_email (email,kode_hash,kadaluarsa,dibuat) VALUES (?,?,?,?)')
        ->execute([$email, password_hash($kode, PASSWORD_DEFAULT), date('Y-m-d H:i:s', time() + OTP_MASA_BERLAKU), date('Y-m-d H:i:s')]);
    unset($_SESSION['email_ok']);
    $res = ['ok' => true, 'pesan' => 'Kode dikirim ke email '.samarkan_email($email).'. Cek juga folder Spam.', 'mode' => OTP_MODE];
    if (OTP_MODE === 'demo') $res['kode_demo'] = $kode;   // hanya mode demo
    balas($res);
}

if ($aksi === 'verifikasi') {
    $kode = preg_replace('/\D+/', '', (string)($in['kode'] ?? ''));
    if (strlen($kode) !== 6) balas(['ok' => false, 'pesan' => 'Masukkan 6 digit kode.']);
    $q = db()->prepare('SELECT * FROM verifikasi_email WHERE email=? AND terverifikasi=0 ORDER BY id DESC LIMIT 1');
    $q->execute([$email]);
    $v = $q->fetch();
    if (!$v || strtotime($v['kadaluarsa']) < time()) balas(['ok' => false, 'pesan' => 'Kode kedaluwarsa. Minta kode baru.']);
    if ((int)$v['percobaan'] >= OTP_MAKS_SALAH) balas(['ok' => false, 'pesan' => 'Terlalu banyak salah. Minta kode baru.']);
    if (!password_verify($kode, $v['kode_hash'])) {
        db()->prepare('UPDATE verifikasi_email SET percobaan=percobaan+1 WHERE id=?')->execute([$v['id']]);
        balas(['ok' => false, 'pesan' => 'Kode salah. Periksa lagi.']);
    }
    db()->prepare('UPDATE verifikasi_email SET terverifikasi=1 WHERE id=?')->execute([$v['id']]);
    $_SESSION['email_ok'] = ['email' => $email, 'sampai' => time() + 1800];   // berlaku 30 menit untuk satu laporan
    balas(['ok' => true, 'pesan' => 'Email terverifikasi.']);
}

balas(['ok' => false, 'pesan' => 'Aksi tidak dikenal.'], 400);
