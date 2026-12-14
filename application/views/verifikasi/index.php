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
<title>Verifikasi Surat — SITLAKEB TKA</title>
<link rel="icon" href="<?= base_url('assets/images/logo_kota_bekasi.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: #f3f6f4; color: #1f2937; }
    .wrap { max-width: 640px; margin: 0 auto; padding: 32px 16px 48px; }
    .kop { display: flex; align-items: center; gap: 14px; margin-bottom: 24px; }
    .kop img { width: 52px; height: 52px; }
    .kop .t1 { font-weight: 700; font-size: 17px; color: #0b5e43; }
    .kop .t2 { font-size: 13px; color: #6b7280; }
    .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; overflow: hidden; }
    .status { padding: 24px; display: flex; gap: 16px; align-items: flex-start; }
    .status i { font-size: 34px; margin-top: 2px; }
    .status h1 { margin: 0 0 6px; font-size: 22px; }
    .status p { margin: 0; color: #4b5563; line-height: 1.5; }
    .ok   { background: #ecfdf3; } .ok i, .ok h1 { color: #067647; }
    .warn { background: #fffaeb; } .warn i, .warn h1 { color: #b54708; }
    .bad  { background: #fef3f2; } .bad i, .bad h1 { color: #b42318; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 12px 24px; border-top: 1px solid #f0f0f0; vertical-align: top; font-size: 15px; }
    td.k { width: 42%; color: #6b7280; }
    td.v { font-weight: 600; }
    .catatan { font-size: 13px; color: #6b7280; margin-top: 18px; line-height: 1.6; }
    @media (max-width: 480px) { td { display: block; padding: 4px 20px; border: 0; } td.k { padding-top: 14px; border-top: 1px solid #f0f0f0; width: auto; } }
</style>
</head>
<body>
<div class="wrap">
    <div class="kop">
        <img src="<?= base_url('assets/images/logo_kota_bekasi.png') ?>" alt="Logo Kota Bekasi">
        <div>
            <div class="t1">Verifikasi Surat Keterangan TKA</div>
            <div class="t2">Dinas Tenaga Kerja Kota Bekasi — SITLAKEB TKA</div>
        </div>
    </div>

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
</div>
</body>
</html>
