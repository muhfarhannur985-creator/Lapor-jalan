// LaporJalan Makassar - halaman peta
const MAKASSAR = [-5.1477, 119.4327];
const GARIS = L.latLngBounds([BATAS.lat_min, BATAS.lng_min], [BATAS.lat_max, BATAS.lng_max]);
const WARNA = {merah: '#E5383B', kuning: '#E8A317', hijau: '#16A34A'};
const $ = id => document.getElementById(id);
const tiles = () => L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
  {maxZoom: 19, attribution: '&copy; OpenStreetMap'});

/* ---------- Peta publik: merah = belum ditangani, kuning = sedang diproses, hijau = sudah ---------- */
const peta = L.map('peta-publik', {scrollWheelZoom: false, maxBounds: GARIS.pad(0.3), minZoom: 10}).setView(MAKASSAR, 12);
tiles().addTo(peta);
const penanda = {};
TITIK.forEach(t => {
  const m = L.circleMarker([t.lat, t.lng], {radius: t.tingkat === 'Berat' ? 11 : 8, color: '#fff', weight: 2.5,
    fillColor: WARNA[t.warna], fillOpacity: .95}).addTo(peta);
  const box = document.createElement('div'); box.className = 'popup';
  const img = document.createElement('img'); img.src = t.foto; img.alt = '';
  const b = document.createElement('b'); b.textContent = t.jalan;
  const lok = document.createElement('div'); lok.className = 't'; lok.textContent = t.lokasi;
  const s = document.createElement('div'); s.className = 't'; s.textContent = t.label + ' · kerusakan ' + t.tingkat.toLowerCase();
  box.append(img, b, lok, s); m.bindPopup(box);
  penanda[t.id] = m;
});
if (TITIK.length > 1) peta.fitBounds(TITIK.map(t => [t.lat, t.lng]), {padding: [40, 40], maxZoom: 15});
else if (TITIK.length === 1) peta.setView([TITIK[0].lat, TITIK[0].lng], 15);

// Dari daftar laporan: peta.php?id=NN langsung memfokuskan titik tersebut
const fokusId = new URLSearchParams(location.search).get('id');
if (fokusId && penanda[fokusId]) { peta.setView(penanda[fokusId].getLatLng(), 17); penanda[fokusId].openPopup(); }

