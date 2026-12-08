</main>

<footer class="foot"><b><?= APP_NAME ?> <?= APP_KOTA ?></b> · <?= APP_TAGLINE ?><br>Proyek UAS. Prototipe aspirasi warga untuk wilayah Kota <?= APP_KOTA ?>.</footer>

<?php // Variabel dari halaman: $peta (bool), $js_data (string JS inline), $skrip (daftar nama file di assets/) ?>
<?php if (!empty($peta)): ?><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><?php endif; ?>
<?php if (!empty($js_data)): ?><script><?= $js_data ?></script><?php endif; ?>
<?php foreach (($skrip ?? []) as $f): ?><script src="assets/<?= h($f) ?>?v=4"></script><?php endforeach; ?>
</body>
</html>
