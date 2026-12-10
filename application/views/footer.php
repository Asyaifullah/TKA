<?php
/**
 * Footer halaman dalam aplikasi. Data instansi diambil dari
 * application/config/site.php (sama dengan halaman Beranda).
 */
$site = (array) $this->config->item('site');
?>
<footer class="app-footer">
    <div class="footer-inner">
        <span>&copy; <?= date('Y') ?> SITLAKEB TKA, <?= e($site['instansi'] ?? '') ?></span>
        <?php if ( ! empty($site['alamat'])): ?><span><?= e($site['alamat']) ?></span><?php endif; ?>
        <?php if ( ! empty($site['email'])): ?><span><a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a></span><?php endif; ?>
    </div>
</footer>

<style>
    .app-footer { border-top: 1px solid #dde5e1; padding: 16px 32px; font-size: 13px; color: #6b7a73; background: #fff; }
    .footer-inner { display: flex; flex-wrap: wrap; gap: 6px 24px; justify-content: space-between; }
    .app-footer a { color: inherit; }
    @media (max-width: 768px) { .app-footer { padding: 14px 20px; } .footer-inner { flex-direction: column; } }
</style>
