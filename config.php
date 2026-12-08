<?php
// =====================================================================
//  LaporJalan Makassar - konfigurasi & fungsi bantu
// =====================================================================
date_default_timezone_set('Asia/Makassar');

// Baca pengaturan dari Environment Variables (Railway). Bila kosong, pakai nilai bawaan (XAMPP/localhost).
function env(string $k, string $bawaan = ''): string { $v = getenv($k); return ($v === false || $v === '') ? $bawaan : $v; }

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
session_start();

// ---------- Identitas aplikasi (ganti di sini, tampil di seluruh halaman) ----------
const APP_NAME    = 'LaporJalan';
const APP_KOTA    = 'Makassar';
const APP_TAGLINE = 'Lapor. Pantau. Tuntas.';

// ---------- Database: XAMPP / Laragon (localhost) ----------
// Untuk hosting InfinityFree, ganti dengan data dari menu MySQL Databases.
// Di Railway: tambahkan MySQL, variabel MYSQLHOST, MYSQLPORT, MYSQLDATABASE, MYSQLUSER, MYSQLPASSWORD terbaca otomatis.
define('DB_HOST', env('MYSQLHOST', 'localhost'));
define('DB_PORT', env('MYSQLPORT', '3306'));
define('DB_NAME', env('MYSQLDATABASE', 'laporjalan1'));
define('DB_USER', env('MYSQLUSER', 'root'));
define('DB_PASS', env('MYSQLPASSWORD', ''));

// ---------- Verifikasi Email / Gmail (OTP) ----------
// Kode OTP hanya dikirim ke email, tidak pernah ditampilkan di layar. Pilih salah satu:
// 'gmail' : kode dikirim lewat SMTP Gmail langsung (butuh GMAIL_USER dan GMAIL_APP_PASSWORD). Cocok untuk XAMPP/localhost. Tidak jalan di InfinityFree.
// 'relay' : kode dikirim lewat Google Apps Script (HTTPS). Cocok untuk InfinityFree karena SMTP diblokir.
// 'brevo' : kode dikirim lewat API Brevo (HTTPS). Cocok untuk Railway karena SMTP sering diblokir.
define('OTP_MODE', strtolower(trim(env('OTP_MODE', 'gmail'), " \t\n\r\"'")));   // abaikan spasi, kutip, huruf besar

// Mode 'relay': URL web app Google Apps Script (berakhiran /exec) dan token rahasia.
// RELAY_TOKEN harus sama persis dengan TOKEN di skrip Apps Script.
define('RELAY_URL', env('RELAY_URL'));
define('RELAY_TOKEN', env('RELAY_TOKEN'));

// Mode 'brevo': API key Brevo dan alamat pengirim yang SUDAH diverifikasi di Brevo (Senders, Domains & IP).
define('BREVO_API_KEY', env('BREVO_API_KEY'));
define('BREVO_SENDER_EMAIL', env('BREVO_SENDER_EMAIL'));
define('BREVO_SENDER_NAME', env('BREVO_SENDER_NAME', 'LaporJalan Makassar'));

// Mode 'gmail' saja (kosongkan kalau memakai 'relay' atau 'brevo').
define('GMAIL_USER', env('GMAIL_USER'));
define('GMAIL_APP_PASSWORD', env('GMAIL_APP_PASSWORD'));
const GMAIL_NAMA        = 'LaporJalan Makassar';   // nama pengirim yang tampil di kotak masuk
const OTP_MASA_BERLAKU  = 300;                // detik (5 menit)
const OTP_MAKS_SALAH    = 5;                  // salah kode maksimal per permintaan

// ---------- Lupa kata sandi petugas ----------
// Kode pemulihan dikirim ke email admin ini (bukan ke email petugas).
const ADMIN_EMAIL       = 'muhfarhannur985@gmail.com';
const PEMULIHAN_BERLAKU = 900;                // detik (15 menit)

// ---------- Data wilayah (dikunci: Kota Makassar) ----------
function wilayah(): array { static $w; return $w ??= require __DIR__.'/wilayah.php'; }
define('KECAMATAN', array_keys(wilayah()));
const STATUS  = ['Baru', 'Diproses', 'Selesai'];
const TINGKAT = ['Ringan', 'Sedang', 'Berat'];
// Kotak batas kasar Kota Makassar (termasuk Kepulauan Sangkarrang)
const BATAS = ['lat_min' => -5.30, 'lat_max' => -4.95, 'lng_min' => 119.20, 'lng_max' => 119.62];

// ---------- Database ----------
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
        try {
            $pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, $opt);
        } catch (PDOException $e) {
            error_log('[LaporJalan] Koneksi database gagal: '.$e->getMessage());   // tampil di Railway Logs
            http_response_code(500);
            exit('Koneksi database gagal. Periksa pengaturan database di server.');
        }
    }
    return $pdo;
}

// ---------- Umum ----------
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf(): string {
    if (empty($_SESSION['t'])) $_SESSION['t'] = bin2hex(random_bytes(16));
    return $_SESSION['t'];
}
function cek_csrf(): void {
    if (!hash_equals($_SESSION['t'] ?? '', $_POST['t'] ?? '')) {
        http_response_code(400);
        exit('Sesi tidak valid. Kembali dan muat ulang halaman.');
    }
}
function pesan(?string $teks = null, string $jenis = 'ok') {
    if ($teks !== null) { $_SESSION['pesan'] = [$teks, $jenis]; return; }
    $p = $_SESSION['pesan'] ?? null; unset($_SESSION['pesan']); return $p;
}
function ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }
function tgl(?string $t, bool $jam = false): string {
    if (!$t) return '-';
    $b = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $x = strtotime($t);
    return date('j', $x).' '.$b[(int)date('n', $x) - 1].' '.date('Y', $x).($jam ? ', '.date('H.i', $x) : '');
}

// Batasi percobaan berulang (anti tebak sandi / spam OTP). Mengembalikan true bila MASIH BOLEH.
function throttle(string $jenis, string $kunci, int $maks, int $menit, bool $catat = true): bool {
    $batas = date('Y-m-d H:i:s', time() - $menit * 60);
    db()->prepare('DELETE FROM percobaan WHERE waktu < ?')->execute([date('Y-m-d H:i:s', time() - 86400)]);
    $q = db()->prepare('SELECT COUNT(*) FROM percobaan WHERE jenis=? AND kunci=? AND waktu >= ?');
    $q->execute([$jenis, $kunci, $batas]);
    if ((int)$q->fetchColumn() >= $maks) return false;
    if ($catat) db()->prepare('INSERT INTO percobaan (jenis,kunci,waktu) VALUES (?,?,?)')->execute([$jenis, $kunci, date('Y-m-d H:i:s')]);
    return true;
}

// ---------- Email ----------
// Rapikan alamat email. Mengembalikan null bila format tidak valid.
function norm_email(string $s): ?string {
    $e = strtolower(trim($s));
    return ($e !== '' && mb_strlen($e) <= 100 && filter_var($e, FILTER_VALIDATE_EMAIL)) ? $e : null;
}
// budi.santoso@gmail.com -> bu•••••@gmail.com
function samarkan_email(string $e): string {
    [$u, $d] = explode('@', $e, 2) + ['', ''];
    return mb_substr($u, 0, 2).'•••••@'.$d;
}

// Kirim email lewat SMTP Gmail (SSL port 465) tanpa library tambahan. Butuh ekstensi openssl (aktif di XAMPP/Laragon).
// Mengembalikan [berhasil(bool), pesan_galat(string)]
function kirim_email(string $tujuan, string $subjek, string $isi, ?string $html = null): array {
    if (OTP_MODE === 'relay') {
        if (!function_exists('curl_init')) return [false, 'Ekstensi cURL tidak aktif di server.'];
        $ch = curl_init(RELAY_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode([
                'token'   => RELAY_TOKEN,
                'to'      => $tujuan,
                'subject' => $subjek,
                'body'    => $isi,
                'html'    => $html,
            ]),
        ]);
        $res = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($res === false) return [false, 'Gagal menghubungi layanan email: '.$err];
        if (trim((string)$res) === 'DENIED') return [false, 'Token relay salah. Samakan RELAY_TOKEN dengan TOKEN di Apps Script.'];
        return trim((string)$res) === 'OK' ? [true, ''] : [false, 'Layanan email tidak merespons dengan benar. Periksa RELAY_URL dan deployment Apps Script.'];
    }
    if (OTP_MODE === 'brevo') {
        if (BREVO_API_KEY === '' || BREVO_SENDER_EMAIL === '') return [false, 'BREVO_API_KEY / BREVO_SENDER_EMAIL belum diisi di Variables Railway.'];
        if (!function_exists('curl_init')) return [false, 'Ekstensi cURL tidak aktif di server.'];
        $badan = [
            'sender'      => ['name' => BREVO_SENDER_NAME, 'email' => BREVO_SENDER_EMAIL],
            'to'          => [['email' => $tujuan]],
            'subject'     => $subjek,
            'textContent' => $isi,
        ];
        if ($html) $badan['htmlContent'] = $html;
        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_HTTPHEADER     => ['accept: application/json', 'content-type: application/json', 'api-key: '.BREVO_API_KEY],
            CURLOPT_POSTFIELDS     => json_encode($badan),
        ]);
        $res  = curl_exec($ch);
        $err  = curl_error($ch);
        $kode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($res === false) return [false, 'Gagal menghubungi Brevo: '.$err];
        if ($kode >= 200 && $kode < 300) return [true, ''];
        $j = json_decode((string)$res, true);
        error_log('[LaporJalan] Brevo HTTP '.$kode.': '.$res);   // tampil di Railway Logs
        return [false, 'Brevo menolak pengiriman (HTTP '.$kode.'): '.($j['message'] ?? 'periksa API key dan alamat pengirim.')];
    }
    if (OTP_MODE !== 'gmail') return [false, "OTP_MODE harus 'gmail', 'relay', atau 'brevo', tetapi yang terbaca: '".OTP_MODE."'. Periksa Variables di Railway."];
    if (GMAIL_USER === '' || GMAIL_APP_PASSWORD === '') return [false, 'GMAIL_USER / GMAIL_APP_PASSWORD belum diisi di config.php.'];

    $sandi = str_replace(' ', '', GMAIL_APP_PASSWORD);
    $fp = @stream_socket_client('ssl://smtp.gmail.com:465', $no, $str, 15, STREAM_CLIENT_CONNECT,
        stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]));
    if (!$fp) return [false, 'Tidak bisa terhubung ke server Gmail ('.$str.'). Periksa internet dan ekstensi openssl.'];
    stream_set_timeout($fp, 15);

    $baca = function () use ($fp): string {
        $r = '';
        while (($l = fgets($fp, 515)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
        return $r;
    };
    $kirim = function (string $cmd, string $harap) use ($fp, $baca): bool {
        fwrite($fp, $cmd."\r\n");
        return str_starts_with($baca(), $harap);
    };

    $galat = null;
    if (!str_starts_with($baca(), '220')) $galat = 'Server Gmail tidak merespons.';
    elseif (!$kirim('EHLO localhost', '250')) $galat = 'Salam ke server Gmail ditolak.';
    elseif (!$kirim('AUTH LOGIN', '334') || !$kirim(base64_encode(GMAIL_USER), '334') || !$kirim(base64_encode($sandi), '235'))
        $galat = 'Login Gmail gagal. Pastikan memakai Sandi Aplikasi (bukan sandi Gmail biasa) dan Verifikasi 2 Langkah aktif.';
    elseif (!$kirim('MAIL FROM:<'.GMAIL_USER.'>', '250')) $galat = 'Alamat pengirim ditolak.';
    elseif (!$kirim('RCPT TO:<'.$tujuan.'>', '250')) $galat = 'Alamat email tujuan ditolak oleh Gmail.';
    elseif (!$kirim('DATA', '354')) $galat = 'Server Gmail menolak menerima pesan.';
    else {
        $nama = '=?UTF-8?B?'.base64_encode(GMAIL_NAMA).'?=';
        $head = "From: $nama <".GMAIL_USER.">\r\nTo: <$tujuan>\r\n"
              . 'Subject: =?UTF-8?B?'.base64_encode($subjek)."?=\r\n"
              . 'Date: '.date('r')."\r\nMIME-Version: 1.0\r\n";
        if ($html === null) {
            $head .= "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
            $badan = chunk_split(base64_encode($isi));
        } else {
            $b = '=_lj_'.bin2hex(random_bytes(8));
            $head .= "Content-Type: multipart/alternative; boundary=\"$b\"\r\n";
            $badan = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($isi))
                   . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($html))
                   . "--$b--\r\n";
        }
        if (!$kirim($head."\r\n".$badan."\r\n.", '250')) $galat = 'Pesan gagal dikirim oleh Gmail.';
    }
    @fwrite($fp, "QUIT\r\n"); fclose($fp);
    return $galat === null ? [true, ''] : [false, $galat];
}

// sendEmail($email): buat kode OTP 6 digit + template pesan OTP otomatis, lalu kirim ke Gmail/email tujuan.
// Mengembalikan ['ok' => bool, 'kode' => string, 'galat' => string]
function sendEmail(string $email): array {
    $kode  = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $menit = intdiv(OTP_MASA_BERLAKU, 60);

    $teks = "Halo,\n\nKode verifikasi ".APP_NAME." Anda adalah:\n\n    $kode\n\n"
          . "Kode berlaku $menit menit. Jangan berikan kode ini kepada siapa pun.\n"
          . "Jika Anda tidak merasa meminta kode ini, abaikan email ini.\n\n".APP_NAME.' '.APP_KOTA;

    $html = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:480px;margin:auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;color:#1e293b">'
          . '<h2 style="margin:0 0 4px;color:#0f2a4a">'.h(APP_NAME).'</h2>'
          . '<p style="margin:0 0 20px;color:#64748b;font-size:13px">'.h(APP_TAGLINE).'</p>'
          . '<p>Halo, gunakan kode berikut untuk memverifikasi email Anda:</p>'
          . '<p style="font-size:34px;font-weight:bold;letter-spacing:8px;text-align:center;background:#f1f5f9;border-radius:8px;padding:14px;margin:16px 0">'.h($kode).'</p>'
          . '<p style="font-size:13px;color:#475569">Kode berlaku <b>'.$menit.' menit</b>. Jangan berikan kode ini kepada siapa pun, termasuk petugas.</p>'
          . '<p style="font-size:12px;color:#94a3b8">Jika Anda tidak merasa meminta kode ini, abaikan email ini.</p></div>';

    [$ok, $galat] = kirim_email($email, 'Kode verifikasi '.APP_NAME.': '.$kode, $teks, $html);
    return ['ok' => $ok, 'kode' => $kode, 'galat' => $galat];
}

// ---------- Tampilan laporan ----------
function status_publik(string $s): string {
    return ['Baru' => 'Belum ditangani', 'Diproses' => 'Sedang diproses', 'Selesai' => 'Sudah ditangani'][$s] ?? $s;
}
function warna_status(string $s): string { return ['Selesai' => 'hijau', 'Diproses' => 'kuning'][$s] ?? 'merah'; }

function bersihkan_tag(string $s): string {
    return preg_replace('/[^A-Za-z0-9]/', '', ucwords(strtolower($s)));
}
// Hashtag otomatis: berubah mengikuti status, tingkat, dan lokasi tiap laporan.
// Tiap elemen: [teks, parameter filter]
function hashtags(array $r): array {
    $tag = [];
    $tag[] = ['#'.['Baru' => 'LaporanBaru', 'Diproses' => 'SedangDiproses', 'Selesai' => 'SudahDitangani'][$r['status']],
              ['st' => $r['status'] === 'Selesai' ? 'selesai' : 'belum']];
    $tag[] = ['#Kerusakan'.$r['tingkat'], ['tingkat' => $r['tingkat']]];
    $tag[] = ['#'.bersihkan_tag($r['kecamatan']), ['kec' => $r['kecamatan']]];
    if (!empty($r['kelurahan'])) $tag[] = ['#'.bersihkan_tag($r['kelurahan']), ['kec' => $r['kecamatan'], 'kel' => $r['kelurahan']]];
    return $tag;
}

// ---------- Petugas ----------
function wajib_petugas(string $dasar = ''): array {
    if (empty($_SESSION['petugas'])) { header('Location: '.$dasar.'login.php'); exit; }
    // Pastikan akun masih ada: petugas yang dihapus (pergantian petugas) langsung kehilangan akses.
    $q = db()->prepare('SELECT id, username, nama FROM petugas WHERE id=?');
    $q->execute([(int)$_SESSION['petugas']['id']]);
    $p = $q->fetch();
    if (!$p) { $_SESSION = []; session_destroy(); header('Location: '.$dasar.'login.php'); exit; }
    return $_SESSION['petugas'] = ['id' => (int)$p['id'], 'username' => $p['username'], 'nama' => $p['nama']];
}
function kode_pemulihan_baru(): string {
    $a = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $k = [];
    for ($i = 0; $i < 4; $i++) { $g = ''; for ($j = 0; $j < 4; $j++) $g .= $a[random_int(0, strlen($a) - 1)]; $k[] = $g; }
    return implode('-', $k);
}
function norm_kode(string $k): string { return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $k)); }
function format_kode(string $k): string { return implode('-', str_split(norm_kode($k), 4)); }
