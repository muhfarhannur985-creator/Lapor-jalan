<?php
// Alur status berbasis aksi petugas (tanpa dropdown):
//   Baru --[Lihat Laporan]--> Diproses --[Simpan Status]--> Selesai
require '../config.php';
$petugas = wajib_petugas();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
cek_csrf();
$id = (int)($_POST['id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$q = db()->prepare('SELECT id, status, foto FROM laporan WHERE id=?'); $q->execute([$id]);
$lap = $q->fetch();
if (!$lap) { pesan('Laporan tidak ditemukan.', 'err'); header('Location: index.php'); exit; }
$sekarang = date('Y-m-d H:i:s');

if ($aksi === 'buka') {
    if ($lap['status'] === 'Baru') {
        db()->prepare("UPDATE laporan SET status='Diproses', diproses_pada=?, ditangani_oleh=? WHERE id=? AND status='Baru'")
            ->execute([$sekarang, $petugas['username'], $id]);
        pesan('Laporan #'.$id.' diterima dan sekarang berstatus Diproses.');
    }
    header('Location: detail.php?id='.$id); exit;
}

if ($aksi === 'simpan') {
    if ($lap['status'] === 'Diproses') {
        db()->prepare("UPDATE laporan SET status='Selesai', selesai_pada=?, ditangani_oleh=? WHERE id=? AND status='Diproses'")
            ->execute([$sekarang, $petugas['username'], $id]);
        pesan('Laporan #'.$id.' ditandai Selesai. Titik di peta publik kini berwarna hijau.');
    } else {
        pesan('Laporan #'.$id.' tidak bisa diselesaikan dari status '.$lap['status'].'.', 'err');
    }
    header('Location: index.php'); exit;
}
if ($aksi === 'hapus') {
    // Hapus laporan beserta berkas fotonya. Hanya lewat POST + CSRF.
    db()->prepare('DELETE FROM laporan WHERE id=?')->execute([$id]);
    if (preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', (string)$lap['foto'])) @unlink(__DIR__.'/../uploads/'.$lap['foto']);
    pesan('Laporan #'.$id.' dihapus.');
    header('Location: index.php'); exit;
}
header('Location: index.php');
