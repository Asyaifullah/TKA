<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Surat Keterangan Laporan Keberadaan TKA — versi PDF (dompdf).
 * Isi & tata letak mengikuti application/template/template_surat.docx.
 * Variabel: $d (teks placeholder), $logo, $ttd, $foto, $qr (data URI atau NULL),
 *           $url_verifikasi (alamat halaman cek keaslian, atau NULL).
 */
$v = function ($key) use ($d) { return e($d[$key] ?? '-'); };
$rows = [
    ['Nama lengkap tenaga kerja asing', $v('nama_tka')],
    ['Jenis Kelamin', $v('jenis_kelamin')],
    ['Negara, Tempat Tanggal Lahir', $v('tempat_lahir') . ', Tanggal ' . $v('tanggal_lahir')],
    ['Kebangsaan', $v('kebangsaan')],
    ['Jabatan', $v('jabatan')],
    ['Passport nomor &amp; berlaku s/d tgl', $v('passport_no') . ' s/d Tanggal ' . $v('passport_expiry')],
    ['Kartu Izin Tinggal Terbatas/NIORA', $v('kitas_no')],
    ['Nomor dan Tanggal RPTKA', $v('rptka_no') . ', Tanggal ' . $v('rptka_date')],
    ['Nomor dan Tanggal Notifikasi', $v('notifikasi_no') . ', Tanggal ' . $v('notifikasi_date')],
    ['Jenis Notifikasi', $v('jenis_notifikasi')],
    ['Masa Berlaku Notifikasi', $v('masa_berlaku_notifikasi')],
    ['Lunas DKP - TKA', $v('lunas_dkp')],
    ['Lokasi Kerja', $v('lokasi_kerja')],
    ['Alamat Sekarang', $v('alamat_tinggal')],
    ['Nama Perusahaan', $v('perusahaan')],
    ['Bidang Usaha/Industri', $v('bidang_usaha')],
    ['Alamat Perusahaan', $v('alamat_perusahaan')],
];
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Keterangan TKA</title>
<style>
    @page { margin: 12mm 13mm 14mm 13mm; }
    body { font-family: 'Times-Roman', 'Times New Roman', serif; font-size: 11.5pt; line-height: 1.3; color: #000; }
    table { border-collapse: collapse; }
    .kop { width: 100%; }
    .kop td { vertical-align: middle; }
    .kop .logo { width: 92px; text-align: center; }
    .kop .logo img { width: 80px; height: 80px; }
    .kop .teks { text-align: center; padding-right: 92px; }
    .kop .l1 { font-size: 15pt; font-weight: bold; }
    .kop .l2 { font-size: 17pt; font-weight: bold; }
    .kop .l3 { font-size: 10pt; }
    .garis { border-top: 3px solid #000; border-bottom: 1px solid #000; height: 2px; margin: 4px 0 12px; }
    .judul { text-align: center; font-weight: bold; text-decoration: underline; font-size: 12pt; }
    .nomor { text-align: center; margin: 2px 0 12px; }
    p { margin: 0 0 8px; text-align: justify; }
    .data { width: 100%; margin: 4px 0 10px; }
    .data td { vertical-align: top; padding: 1px 2px; }
    .data .no { width: 24px; }
    .data .label { width: 230px; }
    .data .titik { width: 10px; }
    .bawah { width: 100%; margin-top: 10px; }
    .bawah td { vertical-align: top; }
    .foto img { width: 113px; height: 151px; border: 1px solid #000; }
    .ttd { width: 300px; }
    .ttd .gambar { height: 80px; }
    .ttd .gambar img { max-width: 170px; max-height: 80px; }
    .nama { font-weight: bold; text-decoration: underline; }
    .tembusan { margin-top: 18px; font-size: 10.5pt; }
    .tembusan ol { margin: 2px 0 0 18px; padding: 0; }
    .akhir { width: 100%; margin-top: 18px; }
    .akhir td { vertical-align: top; }
    .akhir .tembusan { margin-top: 0; }
    .qr { width: 210px; text-align: center; font-size: 8pt; line-height: 1.2; }
    .qr img { width: 84px; height: 84px; }
    .qr .kecil { font-size: 7pt; word-wrap: break-word; }
</style>
</head>
<body>

<table class="kop">
    <tr>
        <td class="logo"><?php if ($logo): ?><img src="<?= $logo ?>" alt="Logo"><?php endif; ?></td>
        <td class="teks">
            <div class="l1">PEMERINTAH KOTA BEKASI</div>
            <div class="l2">DINAS TENAGA KERJA</div>
            <div class="l3">Jalan Rawa Tembaga I No. 1 Margajaya, Bekasi Selatan 17141</div>
            <div class="l3">Laman www.kotabekasi.go.id, Pos-el disnakerkotabekasiurc@gmail.com</div>
        </td>
    </tr>
</table>
<div class="garis"></div>

<div class="judul">SURAT KETERANGAN LAPORAN KEBERADAAN TENAGA KERJA ASING<br>DI <?= $v('perusahaan') ?></div>
<div class="nomor">Nomor: <?= $v('nomor_surat_keluar') ?></div>

<p>Berdasarkan surat Human Resources Manager <?= $v('perusahaan') ?>, <?= $v('nama_pic') ?>, Nomor: <?= $v('nomor_surat_permohonan') ?> Tanggal <?= $v('tanggal_surat_permohonan') ?> Perihal Permohonan Surat Keterangan Laporan Keberadaan Tenaga Kerja Asing,
dengan ini Kepala Dinas Tenaga Kerja Kota Bekasi menerangkan bahwa:</p>

<table class="data">
    <?php foreach ($rows as $i => $r): ?>
    <tr>
        <td class="no"><?= $i + 1 ?>.</td>
        <td class="label"><?= $r[0] ?></td>
        <td class="titik">:</td>
        <td><?= $r[1] ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<p>Bahwa yang bersangkutan telah melaporkan keberadaannya di Dinas Tenaga Kerja Kota Bekasi sesuai dengan
Peraturan Daerah Kota Bekasi Nomor 11 Tahun 2024 tentang Penyelenggaraan Ketenagakerjaan Pasal 55 ayat (2)
&ldquo;Pengguna TKA wajib melaporkan keberadaannya kepada Dinas&rdquo;.</p>
<p>Demikian Surat Keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>

<table class="bawah">
    <tr>
        <td class="foto"><?php if ($foto): ?><img src="<?= $foto ?>" alt="Foto TKA"><?php endif; ?></td>
        <td class="ttd">
            Dicatat dan dibukukan<br>
            pada tanggal: <?= $v('tanggal_surat') ?><br>
            Plt. Kepala Dinas Tenaga Kerja,
            <div class="gambar"><?php if ($ttd): ?><img src="<?= $ttd ?>" alt="TTD"><?php endif; ?></div>
            <span class="nama"><?= $v('kepala_dinas') ?></span><br>
            Pembina Utama Muda / IV.c<br>
            NIP. <?= $v('nip_kepala_dinas') ?>
        </td>
    </tr>
</table>

<table class="akhir">
    <tr>
        <td>
            <div class="tembusan">
                Tembusan:
                <ol>
                    <li>Wali Kota Bekasi</li>
                    <li>Wakil Wali Kota Bekasi</li>
                    <li>Sekretaris Daerah Kota Bekasi</li>
                    <li>Plt. Inspektur Kota Bekasi</li>
                    <li>Kepala Badan Kesatuan Bangsa dan Politik Kota Bekasi</li>
                </ol>
            </div>
        </td>
        <?php if ( ! empty($qr)): ?>
        <td class="qr">
            <img src="<?= $qr ?>" alt="QR verifikasi"><br>
            Pindai untuk memeriksa keaslian surat<br>
            <span class="kecil"><?= e($url_verifikasi) ?></span>
        </td>
        <?php endif; ?>
    </tr>
</table>

</body>
</html>
