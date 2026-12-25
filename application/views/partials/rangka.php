<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Kerangka menu samping, dipakai semua peran (admin, operator, approval, perusahaan).
 * Berkas {peran}/sidebar.php hanya mendefinisikan isi menunya.
 *
 * Variabel:
 *   $id       id elemen nav (dipakai skrip halaman lama, mis. adminSidebar)
 *   $beranda  URI tujuan logo
 *   $nama     nama pengguna
 *   $peran    keterangan di bawah nama (jabatan / nama perusahaan)
 *   $menu     [ ['judul' => string|null, 'isi' => [ [uri, label, ikon, id_badge?], ... ]], ... ]
 *   $aktif    (opsional) alias rute, mis. ['approval' => 'approval/index']
 *
 * Gaya: assets/css/theme.css bagian "Kerangka".
 */
$uri_kini = trim(uri_string(), '/');
$uri_kini = $aktif[$uri_kini] ?? $uri_kini;

// Menu aktif = kecocokan terpanjang, supaya sub-halaman ikut menandai induknya
$uri_aktif = '';
foreach ($menu as $grup) {
    foreach ($grup['isi'] as $m) {
        $cocok = $uri_kini === $m[0] || strpos($uri_kini, $m[0] . '/') === 0;
        if ($cocok && strlen($m[0]) > strlen($uri_aktif)) { $uri_aktif = $m[0]; }
    }
}
?>
<a class="an-skip" href="#konten"><?= lang_line('sidebar_skip') ?></a>
<div class="sidebar-overlay an-overlay" id="adminOverlay"></div>

<nav class="sidebar app-nav" id="<?= e($id) ?>" aria-label="<?= e(lang_line('sidebar_menu')) ?>">
    <a class="an-brand" href="<?= base_url($beranda) ?>">
        <img src="<?= base_url('assets/images/logo_kota_bekasi.webp') ?>" alt="" width="40" height="28">
        <span class="an-text"><b>SITLAKEB TKA</b><small><?= lang_line('sidebar_disnaker') ?></small></span>
    </a>

    <div class="an-menu">
        <?php foreach ($menu as $grup): ?>
            <?php if ( ! empty($grup['judul'])): ?><p class="an-group"><?= e($grup['judul']) ?></p><?php endif; ?>
            <?php foreach ($grup['isi'] as $m): $on = $m[0] === $uri_aktif; ?>
                <a class="an-link<?= $on ? ' active' : '' ?>" href="<?= base_url($m[0]) ?>"<?= $on ? ' aria-current="page"' : '' ?> title="<?= e($m[1]) ?>">
                    <i class="fas <?= e($m[2]) ?>" aria-hidden="true"></i>
                    <span class="an-text"><?= e($m[1]) ?></span>
                    <?php if ( ! empty($m[3])): ?><span id="<?= e($m[3]) ?>" class="an-badge" style="display:none;">0</span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>

    <div class="an-foot">
        <div class="an-user">
            <span class="an-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($nama, 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
            <span class="an-text"><b><?= e($nama) ?></b><small><?= e($peran) ?></small></span>
        </div>
        <div class="an-tools">
            <div class="an-lang an-text" role="group" aria-label="Bahasa / Language">
                <a href="<?= lang_url('indonesian') ?>" lang="id" title="Bahasa Indonesia"<?= current_lang() == 'indonesian' ? ' aria-current="true"' : '' ?>>ID</a>
                <a href="<?= lang_url('english') ?>" lang="en" title="English"<?= current_lang() == 'english' ? ' aria-current="true"' : '' ?>>EN</a>
            </div>
            <button type="button" class="an-icon sb-toggle-btn" id="anCollapse" aria-expanded="true" title="<?= e(lang_line('sidebar_close')) ?>" aria-label="<?= e(lang_line('sidebar_close')) ?>">
                <i class="fas fa-angles-left" aria-hidden="true"></i>
            </button>
            <a class="an-icon an-logout" href="<?= base_url('auth/logout') ?>" title="<?= e(lang_line('sidebar_logout')) ?>" aria-label="<?= e(lang_line('sidebar_logout')) ?>"
               onclick="return confirm(<?= e(json_encode(lang_line('common_confirm_logout') ?: 'Yakin ingin keluar?')) ?>)">
                <i class="fas fa-right-from-bracket" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</nav>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
(function () {
    var nav = document.getElementById(<?= json_encode($id) ?>);
    var overlay = document.getElementById('adminOverlay');
    var tombolLipat = document.getElementById('anCollapse');
    var KUNCI = 'navTerlipat';
    var teks = <?= json_encode(['buka' => lang_line('sidebar_open'), 'tutup' => lang_line('sidebar_close'), 'menu' => lang_line('sidebar_menu')]) ?>;

    // ---- Lipat menu (desktop) ----
    function lipat(ya) {
        nav.classList.toggle('collapsed', ya);
        tombolLipat.setAttribute('aria-expanded', ya ? 'false' : 'true');
        tombolLipat.title = ya ? teks.buka : teks.tutup;
        tombolLipat.setAttribute('aria-label', tombolLipat.title);
    }
    try { lipat(localStorage.getItem(KUNCI) === '1'); } catch (e) {}
    tombolLipat.addEventListener('click', function () {
        var ya = !nav.classList.contains('collapsed');
        lipat(ya);
        try { localStorage.setItem(KUNCI, ya ? '1' : '0'); } catch (e) {}
        window.dispatchEvent(new Event('resize')); // grafik menyesuaikan lebar baru
    });

    // ---- Laci menu (ponsel dan tablet) ----
    var burger;
    function laci(buka) {
        nav.classList.toggle('mobile-open', buka);
        overlay.classList.toggle('show', buka);
        document.body.classList.toggle('body-no-scroll', buka);
        if (burger) burger.setAttribute('aria-expanded', buka ? 'true' : 'false');
    }
    window.openAdminSidebar = function () { laci(true); };
    window.closeAdminSidebar = function () { laci(false); };
    overlay.addEventListener('click', function () { laci(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && nav.classList.contains('mobile-open')) { laci(false); if (burger) burger.focus(); }
    });

    document.addEventListener('DOMContentLoaded', function () {
        var atas = document.querySelector('.topnav');
        if (atas) {
            burger = document.createElement('button');
            burger.type = 'button';
            burger.className = 'an-burger';
            burger.setAttribute('aria-label', teks.menu);
            burger.setAttribute('aria-expanded', 'false');
            burger.innerHTML = '<i class="fas fa-bars" aria-hidden="true"></i>';
            burger.addEventListener('click', function () { laci(true); nav.querySelector('.an-link').focus(); });
            atas.insertBefore(burger, atas.firstChild);
        }
        var isi = document.querySelector('.page-content, main, .content');
        if (isi && !isi.id) isi.id = 'konten';
    });
})();
</script>
