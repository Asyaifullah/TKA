<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/** Pesan flash (success / error / info / warning) untuk halaman baru. */
$warna = [
    'success' => ['#ecfdf5', '#065f46', '#a7f3d0', 'fa-check-circle'],
    'error'   => ['#fff1f2', '#9f1239', '#fecdd3', 'fa-exclamation-circle'],
    'warning' => ['#fffbeb', '#92400e', '#fde68a', 'fa-triangle-exclamation'],
    'info'    => ['#eff6ff', '#1e40af', '#bfdbfe', 'fa-info-circle'],
];
foreach ($warna as $jenis => $w):
    $pesan = $this->session->flashdata($jenis);
    if ( ! $pesan) continue; ?>
<div role="<?= $jenis === 'error' ? 'alert' : 'status' ?>" style="display:flex;gap:10px;align-items:flex-start;background:<?= $w[0] ?>;color:<?= $w[1] ?>;border:1px solid <?= $w[2] ?>;border-radius:12px;padding:12px 16px;margin:0 0 16px;font-size:.9rem;line-height:1.5;">
    <i class="fas <?= $w[3] ?>" style="margin-top:3px;"></i>
    <div><?= $pesan /* pesan dari controller sendiri, boleh berisi HTML validation_errors() */ ?></div>
</div>
<?php endforeach; ?>
