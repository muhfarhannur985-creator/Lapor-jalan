<?php
// Halaman membuat laporan: lokasi, kondisi jalan, data pelapor + verifikasi email.
require 'config.php';
$W = wilayah();
$peta_wilayah = array_map(fn($x) => ['pusat' => $x['pusat'], 'kel' => $x['kelurahan']], $W);
$J = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

$aktif = 'lapor'; $judul = 'Buat laporan jalan rusak';
$sub = 'Wilayah dikunci untuk Kota Makassar. Isi lokasi, unggah foto, lalu verifikasi email Gmail Anda.';
$peta = true; $skrip = ['lapor.js'];
$js_data = 'const WILAYAH = '.json_encode($peta_wilayah, $J).'; const BATAS = '.json_encode(BATAS, $J).'; const MODE_OTP = '.json_encode(OTP_MODE).';';
include '_atas.php';
?>
<section id="lapor">
  <p class="meta" style="margin:0 0 4px">Ada tiga bagian singkat. Identitas dan email Anda <b>tidak ditampilkan</b> ke publik; hanya petugas yang dapat melihatnya.</p>

  <form class="form-lapor" action="kirim.php" method="post" enctype="multipart/form-data" id="form" novalidate>
    <input type="hidden" name="t" id="token" value="<?= csrf() ?>">
    <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">

    <div class="blok">
      <h3><span class="no">1</span> Lokasi kerusakan</h3>
      <p class="sub">Wilayah dikunci untuk Kota Makassar.</p>
      <div class="tiga">
        <div><label for="negara">Negara</label><input id="negara" value="Indonesia" readonly aria-readonly="true"></div>
        <div><label for="provinsi">Provinsi</label><input id="provinsi" value="Sulawesi Selatan" readonly aria-readonly="true"></div>
        <div><label for="kota">Kota</label><input id="kota" value="Kota Makassar" readonly aria-readonly="true"></div>
      </div>
      <div class="dua">
        <div><label for="kecamatan">Kecamatan</label>
          <select id="kecamatan" name="kecamatan" required><option value="">Pilih kecamatan</option>
          <?php foreach (KECAMATAN as $k): ?><option><?= h($k) ?></option><?php endforeach; ?></select></div>
        <div><label for="kelurahan">Kelurahan</label>
          <select id="kelurahan" name="kelurahan" required disabled><option value="">Pilih kecamatan dulu</option></select></div>
      </div>
      <div class="dua">
        <div><label for="jalan">Nama jalan</label><input id="jalan" name="jalan" maxlength="150" required placeholder="Jl. Perintis Kemerdekaan"></div>
        <div><label for="detail_lokasi">Patokan lokasi (opsional)</label><input id="detail_lokasi" name="detail_lokasi" maxlength="200" placeholder="Depan SPBU, dekat gerbang kampus"></div>
      </div>
      <label>Titik di peta</label>
      <div id="picker" aria-label="Peta untuk menandai lokasi"></div>
      <div class="peta-aksi"><button type="button" class="ghost" id="gps" style="color:var(--navy)">Pakai lokasi saya</button><span id="koord">Klik peta tepat di lokasi kerusakan.</span></div>
      <input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng">
    </div>

    <div class="blok">
      <h3><span class="no">2</span> Kondisi jalan</h3>
      <p class="sub">Foto jelas membantu petugas menilai tingkat kerusakan.</p>
      <label class="foto-box" for="foto" id="fotoBox"><span id="fotoTxt">Ketuk untuk memilih atau mengambil foto (JPG, PNG, WebP, maks. 5 MB)</span></label>
      <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp" required hidden>
      <fieldset><legend>Tingkat kerusakan</legend>
        <label class="pil"><input type="radio" name="tingkat" value="Ringan"><span>Ringan</span></label>
        <label class="pil"><input type="radio" name="tingkat" value="Sedang" checked><span>Sedang</span></label>
        <label class="pil"><input type="radio" name="tingkat" value="Berat"><span>Berat, berbahaya</span></label>
      </fieldset>
      <label for="keterangan">Keterangan</label>
      <textarea id="keterangan" name="keterangan" rows="3" maxlength="1000" placeholder="Contoh: lubang sedalam 15 cm, tergenang saat hujan"></textarea>
    </div>

    <div class="blok">
      <h3><span class="no">3</span> Data pelapor</h3>
      <p class="sub">Wajib diisi agar laporan dapat dipertanggungjawabkan dan mencegah hoaks.</p>
      <div class="dua">
        <div><label for="nama">Nama lengkap</label><input id="nama" name="nama" maxlength="80" required autocomplete="name"></div>
        <div><label for="alamat_pelapor">Alamat lengkap pelapor</label>
          <input id="alamat_pelapor" name="alamat_pelapor" maxlength="200" required placeholder="Jalan, nomor rumah, RT/RW, kelurahan" autocomplete="street-address"></div>
      </div>
      <label for="email">Email (Gmail)</label>
      <div class="baris-otp"><input id="email" name="email" type="email" maxlength="100" required placeholder="nama@gmail.com" autocomplete="email" inputmode="email">
        <button type="button" class="btn" id="kirimOtp">Kirim kode</button></div>
      <div class="otp-box" id="otpBox" hidden>
        <p class="demo" id="demoBox" hidden>Mode demo: kode OTP Anda <b id="demoKode"></b></p>
        <label for="otp" style="margin-top:0">Masukkan 6 digit kode dari email Anda</label>
        <div class="baris-otp"><input id="otp" inputmode="numeric" maxlength="6" placeholder="------" autocomplete="one-time-code">
          <button type="button" class="btn" id="cekOtp">Verifikasi</button></div>
      </div>
      <p id="otp-info" role="status"></p>
      <span class="terverifikasi" id="badgeEmail" hidden>✓ Email terverifikasi <button type="button" id="ubahEmail" class="tautan-kecil">Ubah email</button></span>
      <div class="privasi"><span aria-hidden="true">🔒</span><span>Nama, alamat, dan email hanya dilihat petugas untuk konfirmasi bila laporan mencurigakan. Di situs publik hanya tampil foto, lokasi, dan status.</span></div>
    </div>

    <button class="btn full" type="submit" id="kirim" disabled>Kirim laporan</button>
    <p class="hint-kirim" id="hintKirim">Verifikasi email dulu untuk mengaktifkan tombol kirim.</p>
  </form>
</section>
<?php include '_bawah.php'; ?>
