<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Halaman publik hasil pemindaian QR surat keterangan.
 * $hasil: 'sah' | 'tidak_berlaku' | 'tidak_ditemukan' | 'terbatas'
 * $surat (array) dan $berhenti (array|null) hanya ada untuk 'sah'/'tidak_berlaku'.
 */
$judul = [
    'sah'             => ['Surat Sah', 'Surat keterangan ini tercatat di sistem Dinas Tenaga Kerja Kota Bekasi.', 'ok', 'fa-circle-check'],
    'tidak_berlaku'   => ['Surat Tidak Berlaku Lagi', 'Surat ini pernah diterbitkan, tetapi tenaga kerja asing yang bersangkutan sudah dilaporkan berhenti bekerja.', 'warn', 'fa-triangle-exclamation'],
    'tidak_ditemukan' => ['Surat Tidak Ditemukan', 'Kode pada QR tidak cocok dengan surat mana pun di sistem. Bisa jadi surat ini palsu, atau QR rusak saat dicetak. Hubungi Disnaker Kota Bekasi untuk memastikan.', 'bad', 'fa-circle-xmark'],
    'terbatas'        => ['Terlalu Banyak Percobaan', 'Silakan coba lagi beberapa menit lagi.', 'bad', 'fa-hourglass-half'],
][$hasil];
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Verifikasi Surat - SITLAKEB TKA</title>
<link rel="icon" href="<?= base_url('favicon.ico') ?>">
<?php $this->load->view('partials/aset_eksternal', ['ikon' => TRUE]); ?>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; font: 16px/1.6 'Plus Jakarta Sans', system-ui, sans-serif; background: #f5f7f6; color: #3d4b45; }
    .kop { background: #0e2b22; color: #c9d8d2; }
    .kop > div { display: flex; align-items: center; gap: 14px; max-width: 720px; margin: 0 auto; padding: 16px 20px; }
    .kop img { width: 48px; height: 44px; object-fit: contain; }
    .kop .t1 { color: #fff; font-weight: 700; font-size: 17px; line-height: 1.35; }
    .kop .t2 { font-size: 14px; }
    .wrap { max-width: 720px; margin: 0 auto; padding: 32px 20px 56px; }
    .card { background: #fff; border: 1px solid #dfe5e2; border-radius: 12px; overflow: hidden; }
    .status { padding: 28px; display: flex; gap: 16px; align-items: flex-start; }
    .status i { font-size: 32px; margin-top: 2px; }
    .status h1 { margin: 0 0 6px; font-size: 26px; line-height: 1.25; letter-spacing: -.015em; }
    .status p { margin: 0; }
    .ok   { background: #e7f4ee; } .ok i, .ok h1 { color: #0a6847; }
    .warn { background: #fdf3dc; } .warn i, .warn h1 { color: #7a4d00; }
    .bad  { background: #fcebea; } .bad i, .bad h1 { color: #a32019; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 14px 28px; border-top: 1px solid #dfe5e2; vertical-align: top; }
    td.k { width: 40%; color: #56645e; }
    td.v { color: #14211c; font-weight: 600; }
    .catatan { font-size: 15px; color: #56645e; margin: 20px 0 0; }
    @media (max-width: 480px) { .status { padding: 20px; } td { display: block; padding: 2px 20px 14px; border: 0; } td.k { padding: 14px 20px 0; border-top: 1px solid #dfe5e2; width: auto; } }
</style>
</head>
<body>
<header class="kop">
    <div>
        <img src="<?= base_url('assets/images/logo_kota_bekasi.webp') ?>" alt="Logo Kota Bekasi" width="48" height="44">
        <div>
            <div class="t1">Verifikasi Surat Keterangan TKA</div>
            <div class="t2">Dinas Tenaga Kerja Kota Bekasi, SITLAKEB TKA</div>
        </div>
    </div>
</header>
<main class="wrap">
    <div class="card">
        <div class="status <?= $judul[2] ?>">
            <i class="fa-solid <?= $judul[3] ?>" aria-hidden="true"></i>
            <div>
                <h1><?= e($judul[0]) ?></h1>
                <p><?= e($judul[1]) ?></p>
            </div>
        </div>

        <?php if ( ! empty($surat)): ?>
        <table>
            <tr><td class="k">Nomor surat</td><td class="v"><?= e($surat['nomor']) ?></td></tr>
            <tr><td class="k">Tanggal surat</td><td class="v"><?= e($surat['tanggal']) ?></td></tr>
            <tr><td class="k">Nama tenaga kerja asing</td><td class="v"><?= e($surat['nama_tka']) ?></td></tr>
            <tr><td class="k">Kebangsaan</td><td class="v"><?= e($surat['kebangsaan']) ?></td></tr>
            <tr><td class="k">Jabatan</td><td class="v"><?= e($surat['jabatan']) ?></td></tr>
            <tr><td class="k">Perusahaan</td><td class="v"><?= e($surat['perusahaan']) ?></td></tr>
            <tr><td class="k">Lokasi kerja</td><td class="v"><?= e($surat['lokasi']) ?></td></tr>
            <?php if ( ! empty($perubahan)): ?>
            <tr><td class="k">Laporan perubahan</td><td class="v">Ada, terakhir <?= e($perubahan) ?>. Data di atas adalah data terbaru, bisa berbeda dengan yang tercetak di surat.</td></tr>
            <?php endif; ?>
            <?php if ( ! empty($berhenti)): ?>
            <tr><td class="k">Berhenti bekerja sejak</td><td class="v"><?= e($berhenti['tanggal']) ?></td></tr>
            <tr><td class="k">Alasan</td><td class="v"><?= e($berhenti['alasan']) ?></td></tr>
            <?php endif; ?>
        </table>
        <?php endif; ?>
    </div>

    <p class="catatan">
        Cocokkan data di atas dengan surat yang Anda pegang. Bila ada yang berbeda (nama, nomor surat, atau perusahaan),
        surat tersebut patut diduga telah diubah. Nomor paspor dan data pribadi lain sengaja tidak ditampilkan.
    </p>
</main>
</body>
</html>
