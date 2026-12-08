// LaporJalan Makassar - halaman buat laporan
console.log('[OTP] lapor.js v4 dimuat');
const MAKASSAR = [-5.1477, 119.4327];
const GARIS = L.latLngBounds([BATAS.lat_min, BATAS.lng_min], [BATAS.lat_max, BATAS.lng_max]);
const $ = id => document.getElementById(id);
const tiles = () => L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
  {maxZoom: 19, attribution: '&copy; OpenStreetMap'});

/* ---------- Form: kecamatan -> kelurahan (otomatis), wilayah terkunci Makassar ---------- */
const kec = $('kecamatan'), kel = $('kelurahan');
kec.onchange = () => {
  kel.replaceChildren(new Option(kec.value ? 'Pilih kelurahan' : 'Pilih kecamatan dulu', ''));
  const w = WILAYAH[kec.value];
  kel.disabled = !w;                         // kelurahan tidak bisa diisi sebelum kecamatan dipilih
  if (!w) return;
  w.kel.forEach(k => kel.add(new Option(k, k)));
  picker.setView(w.pusat, 14);               // pusatkan peta pemilih ke kecamatan terpilih
};

/* ---------- Peta pemilih lokasi (dibatasi wilayah Makassar) ---------- */
const picker = L.map('picker', {maxBounds: GARIS.pad(0.2), minZoom: 10}).setView(MAKASSAR, 12);
tiles().addTo(picker);
let pin = null;
function setTitik(lat, lng) {
  if (!GARIS.contains([lat, lng])) {
    $('koord').textContent = 'Titik di luar wilayah Kota Makassar. Pilih lokasi di dalam kota.'; return false;
  }
  if (pin) pin.setLatLng([lat, lng]);
  else pin = L.marker([lat, lng], {draggable: true}).addTo(picker).on('dragend', e => {
    const p = e.target.getLatLng(); if (!setTitik(p.lat, p.lng)) pin.setLatLng([$('lat').value, $('lng').value]);
  });
  $('lat').value = lat.toFixed(6); $('lng').value = lng.toFixed(6);
  $('koord').textContent = 'Titik dipilih: ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
  return true;
}
picker.on('click', e => setTitik(e.latlng.lat, e.latlng.lng));
$('gps').onclick = () => {
  const info = $('koord');
  if (!navigator.geolocation) { info.textContent = 'GPS tidak tersedia, klik peta saja.'; return; }
  info.textContent = 'Mencari lokasi Anda...';
  navigator.geolocation.getCurrentPosition(p => {
    if (setTitik(p.coords.latitude, p.coords.longitude)) picker.setView([p.coords.latitude, p.coords.longitude], 17);
  }, () => { info.textContent = 'Lokasi tidak bisa diambil. Klik peta untuk menandai titik.'; }, {timeout: 10000});
};

/* ---------- Pratinjau foto ---------- */
$('foto').onchange = e => {
  const f = e.target.files[0]; if (!f) return;
  const img = document.createElement('img'); img.alt = 'Pratinjau foto'; img.src = URL.createObjectURL(f);
  $('fotoBox').replaceChildren(img);
};

/* ---------- Verifikasi Email / Gmail (OTP) ---------- */
const email = $('email'), info = $('otp-info');
let terverifikasi = false;
function pesan(teks, jenis) { info.textContent = teks; info.className = jenis || ''; }
function setVerif(ya) {
  terverifikasi = ya;
  $('badgeEmail').hidden = !ya;
  email.readOnly = ya; $('kirimOtp').disabled = ya;
  $('kirim').disabled = !ya;
  $('hintKirim').hidden = ya;
  if (ya) $('otpBox').hidden = true;
}
async function panggil(isi) {
  const r = await fetch('otp.php', {method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify(Object.assign({t: $('token').value}, isi))});
  return r.json();
}
email.addEventListener('input', () => { if (terverifikasi) setVerif(false); });
$('ubahEmail').onclick = () => { setVerif(false); email.readOnly = false; $('otp').value = ''; pesan('Silakan isi email baru lalu kirim kode.'); email.focus(); };
$('kirimOtp').onclick = async () => {
  if (!email.value.trim()) { pesan('Isi alamat email dulu.', 'err'); return; }
  $('kirimOtp').disabled = true; pesan('Mengirim kode...');
  try {
    const d = await panggil({aksi: 'kirim', email: email.value});
    pesan(d.pesan, d.ok ? 'ok' : 'err');

    // ---- Log status pengiriman email ke Console DevTools ----
    if (d.ok && d.mode === 'gmail') console.log('[OTP] ✅ Email BERHASIL terkirim ke', email.value);
    else if (d.ok) console.warn('[OTP] Mode "' + d.mode + '": email TIDAK dikirim sungguhan (ubah OTP_MODE ke \'gmail\' di config.php).');
    else console.error('[OTP] ❌ Email GAGAL terkirim:', d.pesan);

    if (d.ok) {
      $('otpBox').hidden = false; $('otp').focus();
      $('demoBox').hidden = !d.kode_demo; if (d.kode_demo) $('demoKode').textContent = d.kode_demo;
      let sisa = 60; const awal = $('kirimOtp');
      const tik = setInterval(() => { awal.textContent = 'Kirim ulang (' + --sisa + ')';
        if (sisa <= 0) { clearInterval(tik); awal.textContent = 'Kirim ulang'; awal.disabled = terverifikasi; } }, 1000);
      return;
    }
  } catch (e) {
    console.error('[OTP] ❌ Gagal menghubungi server / respons bukan JSON (cek error PHP di tab Network):', e);
    pesan('Gagal menghubungi server. Coba lagi.', 'err');
  }
  $('kirimOtp').disabled = false;
};
$('cekOtp').onclick = async () => {
  try {
    const d = await panggil({aksi: 'verifikasi', email: email.value, kode: $('otp').value});
    pesan(d.pesan, d.ok ? 'ok' : 'err');
    if (d.ok) setVerif(true);
  } catch (e) { pesan('Gagal menghubungi server. Coba lagi.', 'err'); }
};

/* ---------- Validasi sebelum kirim ---------- */
$('form').addEventListener('submit', e => {
  let salah = null;
  if (!kec.value) salah = [kec, 'Pilih kecamatan.'];
  else if (!kel.value) salah = [kel, 'Pilih kelurahan.'];
  else if (!$('lat').value) salah = [$('picker'), 'Tandai lokasi di peta terlebih dahulu.'];
  else if (!$('foto').files.length) salah = [$('fotoBox'), 'Foto kerusakan wajib diunggah.'];
  else if (!terverifikasi) salah = [email, 'Verifikasi email dulu.'];
  else for (const el of $('form').querySelectorAll('[required]')) if (!el.value && !el.disabled && el.type !== 'file') { salah = [el, 'Lengkapi kolom yang wajib diisi.']; break; }
  if (salah) {
    e.preventDefault();
    $('hintKirim').hidden = false; $('hintKirim').textContent = salah[1];
    salah[0].scrollIntoView({behavior: 'smooth', block: 'center'});
    if (salah[0].focus && salah[0].tagName !== 'DIV') salah[0].focus({preventScroll: true});
  }
});
