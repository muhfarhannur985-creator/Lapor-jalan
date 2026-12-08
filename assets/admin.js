// Peta kecil di halaman detail laporan petugas
const el = document.getElementById('peta-detail');
if (el) {
  const lat = parseFloat(el.dataset.lat), lng = parseFloat(el.dataset.lng);
  const m = L.map(el, {scrollWheelZoom: false}).setView([lat, lng], 16);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(m);
  L.circleMarker([lat, lng], {radius: 11, color: '#fff', weight: 3,
    fillColor: el.dataset.status === 'Selesai' ? '#16A34A' : '#E5383B', fillOpacity: .95}).addTo(m);
}
