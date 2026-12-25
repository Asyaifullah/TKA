<?php
/**
 * Font (dan ikon) dari CDN untuk halaman publik.
 *
 * CSS dipasang setelah halaman selesai dimuat supaya tidak menunda tampilan
 * pertama. Teks tampil dulu dengan font bawaan perangkat.
 *
 * Variabel: $ikon (bool) TRUE bila halaman memakai Font Awesome.
 */
$css_eksternal = ['https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap'];
if ( ! empty($ikon)) {
    $css_eksternal[] = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css';
}
?>
<script>
window.addEventListener('load', function () {
    <?= json_encode($css_eksternal, JSON_UNESCAPED_SLASHES) ?>.forEach(function (href) {
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = href;
        // Di awal <head> agar CSS halaman tetap menang bila aturannya sama
        document.head.insertBefore(link, document.head.firstChild);
    });
});
</script>
<noscript>
<?php foreach ($css_eksternal as $href): ?>
<link rel="stylesheet" href="<?= e($href) ?>">
<?php endforeach; ?>
</noscript>
