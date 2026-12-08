// LaporJalan Makassar - halaman daftar laporan: kelurahan menyesuaikan kecamatan
const $ = id => document.getElementById(id);
const fKec = $('f-kec'), fKel = $('f-kel');
fKec.onchange = () => { fKel.value = ''; $('filter').submit(); };
fKel.onchange = () => $('filter').submit();
