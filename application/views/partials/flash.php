<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/** Pesan flash (success / error / info / warning) untuk halaman baru. */
$warna = [
    'success' => ['#e7f4ee', '#0a6847', '#b5dccb', 'fa-check-circle'],
    'error'   => ['#fcebea', '#a32019', '#f0bfbb', 'fa-exclamation-circle'],
    'warning' => ['#fdf3dc', '#7a4d00', '#efd596', 'fa-triangle-exclamation'],
    'info'    => ['#e8f0fa', '#1c4f8f', '#bcd2ec', 'fa-info-circle'],
];
foreach ($warna as $jenis => $w):
    $pesan = $this->session->flashdata($jenis);
    if ( ! $pesan) continue; ?>
<div role="<?= $jenis === 'error' ? 'alert' : 'status' ?>" style="display:flex;gap:10px;align-items:flex-start;background:<?= $w[0] ?>;color:<?= $w[1] ?>;border:1px solid <?= $w[2] ?>;border-radius:12px;padding:12px 16px;margin:0 0 16px;font-size:14.5px;line-height:1.5;">
    <i class="fas <?= $w[3] ?>" style="margin-top:3px;"></i>
    <div><?= $pesan /* pesan dari controller sendiri, boleh berisi HTML validation_errors() */ ?></div>
</div>
<?php endforeach; ?>
