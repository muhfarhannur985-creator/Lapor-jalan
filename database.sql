-- LaporJalan Makassar - skema database (instalasi baru)
-- Impor lewat phpMyAdmin ke database yang sudah dibuat/dipilih.
-- Jika Anda sudah punya tabel 'laporan' versi lama, pakai upgrade.sql saja.

CREATE TABLE IF NOT EXISTS laporan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NULL,                  -- PRIVAT: hanya tampil untuk petugas
  alamat_pelapor VARCHAR(200) NULL,       -- PRIVAT
  email VARCHAR(100) NULL,                -- PRIVAT, wajib & diverifikasi OTP
  email_terverifikasi TINYINT(1) NOT NULL DEFAULT 0,
  jalan VARCHAR(150) NOT NULL,
  kecamatan VARCHAR(40) NOT NULL,
  kelurahan VARCHAR(60) NULL,
  detail_lokasi VARCHAR(200) NULL,        -- patokan lokasi (tampil publik)
  lat DECIMAL(9,6) NOT NULL,
  lng DECIMAL(9,6) NOT NULL,
  tingkat ENUM('Ringan','Sedang','Berat') NOT NULL DEFAULT 'Sedang',
  keterangan TEXT NULL,
  foto VARCHAR(80) NOT NULL,
  status ENUM('Baru','Diproses','Selesai') NOT NULL DEFAULT 'Baru',
  dibuat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diproses_pada DATETIME NULL,
  selesai_pada DATETIME NULL,
  ditangani_oleh VARCHAR(50) NULL,
  INDEX (kecamatan), INDEX (kelurahan), INDEX (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS petugas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  nama VARCHAR(80) NOT NULL,
  sandi_hash VARCHAR(255) NOT NULL,
  pemulihan_hash VARCHAR(255) NULL,       -- hash kode pemulihan (untuk lupa kata sandi)
  dibuat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS verifikasi_email (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(100) NOT NULL,
  kode_hash VARCHAR(255) NOT NULL,
  kadaluarsa DATETIME NOT NULL,
  percobaan TINYINT NOT NULL DEFAULT 0,
  terverifikasi TINYINT(1) NOT NULL DEFAULT 0,
  dibuat DATETIME NOT NULL,
  INDEX (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pemulihan_sandi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  petugas_id INT NOT NULL,
  kode_hash VARCHAR(255) NOT NULL,        -- hash kode pemulihan sekali pakai (dikirim ke email admin)
  kadaluarsa DATETIME NOT NULL,
  percobaan TINYINT NOT NULL DEFAULT 0,
  dibuat DATETIME NOT NULL,
  INDEX (petugas_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS percobaan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jenis VARCHAR(20) NOT NULL,
  kunci VARCHAR(120) NOT NULL,
  waktu DATETIME NOT NULL,
  INDEX (jenis, kunci, waktu)
) ENGINE=InnoDB;

-- Petugas awal: username 'admin'. Kata sandi awal sesuai yang Anda tetapkan.
-- Setelah masuk, buka menu "Akun" untuk mengganti kata sandi dan membuat kode pemulihan baru.
INSERT INTO petugas (username, nama, sandi_hash, pemulihan_hash)
SELECT 'admin', 'Petugas Dinas', '$2y$10$9x45mk2//ryduE96d9kW9eZ2bj9Kdb.JKg6EBcK6Pv6n2rbkciiqi', '$2y$10$vW0AsGBC5aPWszfGmRcdge87NHfYWOiCRAPI44dONKPnI9bRhZIS.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM petugas WHERE username='admin');
