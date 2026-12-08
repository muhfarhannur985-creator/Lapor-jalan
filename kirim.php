<?php
require 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
cek_csrf();
if (!empty($_POST['website'])) { header('Location: index.php'); exit; } // honeypot anti-bot

function gagal(string $m) { pesan($m, 'err'); header('Location: lapor.php'); exit; }
function teks(string $k, int $maks): string { return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $maks); }

$nama   = teks('nama', 80);
$alamat = teks('alamat_pelapor', 200);
$email  = norm_email(teks('email', 100));
$jalan  = teks('jalan', 150);
$detail = teks('detail_lokasi', 200);
$ket    = teks('keterangan', 1000);
$kec    = $_POST['kecamatan'] ?? '';
$kel    = $_POST['kelurahan'] ?? '';
$tingkat = $_POST['tingkat'] ?? 'Sedang';
$lat = filter_var($_POST['lat'] ?? '', FILTER_VALIDATE_FLOAT);
$lng = filter_var($_POST['lng'] ?? '', FILTER_VALIDATE_FLOAT);

// --- Data pelapor (wajib, agar laporan dapat dipertanggungjawabkan) ---
if (mb_strlen($nama) < 3) gagal('Nama lengkap wajib diisi.');
if (mb_strlen($alamat) < 10) gagal('Alamat pelapor wajib diisi lengkap (jalan, nomor, RT/RW).');
if (!$email) gagal('Alamat email tidak valid.');
// Email harus sudah lolos verifikasi OTP pada sesi ini
$ok = $_SESSION['email_ok'] ?? null;
if (!$ok || $ok['email'] !== $email || $ok['sampai'] < time()) gagal('Verifikasi email belum selesai atau sudah kedaluwarsa. Verifikasi ulang.');

// --- Lokasi (wilayah dikunci Kota Makassar) ---
if ($jalan === '') gagal('Nama jalan wajib diisi.');
if (!in_array($kec, KECAMATAN, true)) gagal('Pilih kecamatan yang valid.');
if (!in_array($kel, wilayah()[$kec]['kelurahan'], true)) gagal('Pilih kelurahan yang sesuai dengan kecamatan.');
if (!in_array($tingkat, TINGKAT, true)) gagal('Tingkat kerusakan tidak valid.');
if ($lat === false || $lng === false || $lat < BATAS['lat_min'] || $lat > BATAS['lat_max'] || $lng < BATAS['lng_min'] || $lng > BATAS['lng_max'])
    gagal('Tandai lokasi di peta dalam wilayah Kota Makassar.');

// --- Foto ---
$f = $_FILES['foto'] ?? null;
if (!$f || $f['error'] !== UPLOAD_ERR_OK) gagal('Foto wajib diunggah.');
if ($f['size'] > 5 * 1024 * 1024) gagal('Ukuran foto maksimal 5 MB.');
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
$ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
if (!$ext) gagal('Format foto harus JPG, PNG, atau WebP.');

$nama_file = bin2hex(random_bytes(8)).'.'.$ext;
$tujuan = __DIR__.'/uploads/'.$nama_file;
// Simpan ulang lewat GD agar metadata EXIF (lokasi GPS, tipe perangkat) pada foto pelapor terhapus.
$disimpan = false;
if (function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring((string)file_get_contents($f['tmp_name'])))) {
    if ($ext === 'jpg' && function_exists('exif_read_data')) {
        $ex = @exif_read_data($f['tmp_name']); $o = is_array($ex) ? (int)($ex['Orientation'] ?? 1) : 1;
        $sudut = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($sudut) { $putar = imagerotate($img, $sudut, 0); if ($putar) $img = $putar; }
    }
    if ($ext === 'jpg') $disimpan = imagejpeg($img, $tujuan, 85);
    elseif ($ext === 'png') { imagesavealpha($img, true); $disimpan = imagepng($img, $tujuan, 6); }
    else $disimpan = function_exists('imagewebp') && imagewebp($img, $tujuan, 85);
}
if (!$disimpan && !move_uploaded_file($f['tmp_name'], $tujuan)) gagal('Foto gagal disimpan. Periksa izin folder uploads.');

$q = db()->prepare('INSERT INTO laporan (nama,alamat_pelapor,email,email_terverifikasi,jalan,kecamatan,kelurahan,detail_lokasi,lat,lng,tingkat,keterangan,foto)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
$q->execute([$nama, $alamat, $email, 1, $jalan, $kec, $kel, $detail ?: null, $lat, $lng, $tingkat, $ket ?: null, $nama_file]);

unset($_SESSION['email_ok']);   // satu verifikasi untuk satu laporan
pesan('Laporan terkirim. Terima kasih sudah peduli pada jalan kita. Pantau statusnya di peta dan daftar laporan.');
header('Location: laporan.php#daftar'); exit;
