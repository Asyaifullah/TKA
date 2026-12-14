<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/** Statistik TKA — versi cetak (dompdf, A4 portrait). Variabel dari Statistik::kumpulkan(). */
$n = function ($v) { return number_format((int) $v, 0, ',', '.'); };
$tabel = function ($judul, $kolom, $rows) use ($n) {
    $total = array_sum(array_column($rows, 'total')) ?: 1;
    $h = '<h3>' . e($judul) . '</h3>';
    if (empty($rows)) {
        return $h . '<p class="kosong">Belum ada data.</p>';
    }
    $h .= '<table class="t"><thead><tr><th class="no">No</th><th>' . e($kolom) . '</th><th class="n">Jumlah</th><th class="n">%</th></tr></thead><tbody>';
    foreach ($rows as $i => $r) {
        $h .= '<tr><td class="no">' . ($i + 1) . '</td><td>' . e($r['label']) . '</td><td class="n">' . $n($r['total'])
            . '</td><td class="n">' . number_format($r['total'] / $total * 100, 1, ',', '.') . '</td></tr>';
    }
    return $h . '</tbody></table>';
};
$tahun_rows = [];
foreach ($per_tahun as $th => $jml) { $tahun_rows[] = ['label' => (string) $th, 'total' => $jml]; }
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Statistik TKA</title>
<style>
    @page { margin: 16mm 15mm 16mm 15mm; }
    body { font-family: 'Helvetica', Arial, sans-serif; font-size: 9.5pt; color: #111; }
    .kop { width: 100%; border-bottom: 2px solid #087456; padding-bottom: 6px; margin-bottom: 10px; }
    .kop td { vertical-align: middle; }
    .kop img { width: 46px; height: 46px; }
    .kop .t1 { font-size: 13pt; font-weight: bold; }
    .kop .t2 { font-size: 9pt; color: #444; }
    h1 { font-size: 13pt; margin: 6px 0 2px; }
    .sub { color: #555; margin-bottom: 10px; }
    .ring { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    .ring td { border: 1px solid #cfd8d4; padding: 6px 8px; text-align: center; width: 20%; }
    .ring .v { font-size: 14pt; font-weight: bold; color: #087456; }
    .ring .l { font-size: 8pt; color: #555; }
    h3 { font-size: 10.5pt; margin: 12px 0 4px; color: #087456; }
    .t { width: 100%; border-collapse: collapse; }
    .t th, .t td { border: 1px solid #cfd8d4; padding: 4px 6px; }
    .t th { background: #e8f5f0; font-size: 8.5pt; text-align: left; }
    .t .n { text-align: right; width: 60px; }
    .t .no { width: 26px; text-align: center; }
    .kolom { width: 100%; }
    .kolom td { vertical-align: top; width: 50%; }
    .kolom td.kiri { padding-right: 8px; } .kolom td.kanan { padding-left: 8px; }
    .kosong { color: #777; font-style: italic; }
    .kaki { margin-top: 14px; font-size: 8pt; color: #666; }
</style>
</head>
<body>
<table class="kop">
    <tr>
        <td style="width:56px;"><img src="<?= base_url('assets/images/logo_kota_bekasi.png') ?>" alt=""></td>
        <td><div class="t1">DINAS TENAGA KERJA KOTA BEKASI</div><div class="t2">SITLAKEB TKA — Sistem Informasi Pelaporan dan Monitoring Tenaga Kerja Asing</div></td>
    </tr>
</table>

<h1>Statistik Tenaga Kerja Asing</h1>
<div class="sub">
    Periode: <?= $tahun ? 'Tahun pengajuan ' . (int) $tahun : 'Semua tahun' ?> ·
    Cakupan: <?= $cakupan === 'aktif' ? 'TKA yang masih bekerja' : 'Termasuk TKA yang sudah berhenti' ?> ·
    Dicetak: <?= e($dibuat) ?> WIB
</div>

<table class="ring">
    <tr>
        <td><div class="v"><?= $n($ringkasan['total']) ?></div><div class="l">TKA tercatat</div></td>
        <td><div class="v"><?= $n($ringkasan['aktif']) ?></div><div class="l">Masih bekerja</div></td>
        <td><div class="v"><?= $siklus ? $n($ringkasan['berhenti']) : '-' ?></div><div class="l">Sudah berhenti</div></td>
        <td><div class="v"><?= $n($ringkasan['perusahaan']) ?></div><div class="l">Perusahaan pengguna</div></td>
        <td><div class="v"><?= $n($ringkasan['negara']) ?></div><div class="l">Negara asal</div></td>
    </tr>
</table>

<table class="kolom">
    <tr>
        <td class="kiri"><?= $tabel('Kebangsaan', 'Negara', $negara) ?></td>
        <td class="kanan"><?= $tabel('Bidang usaha', 'Bidang', $bidang) ?></td>
    </tr>
    <tr>
        <td class="kiri"><?= $tabel('Lokasi kerja', 'Lokasi', $lokasi) ?></td>
        <td class="kanan"><?= $tabel('Jabatan', 'Jabatan', $jabatan) ?></td>
    </tr>
    <tr>
        <td class="kiri"><?= $tabel('Jenis kelamin', 'Jenis kelamin', $kelamin) ?><?= $tabel('Jenis notifikasi', 'Jenis', $jenis_notif) ?></td>
        <td class="kanan"><?= $tabel('Tren per tahun pengajuan', 'Tahun', $tahun_rows) ?></td>
    </tr>
</table>

<?= $tabel('10 perusahaan dengan TKA terbanyak', 'Perusahaan', $perusahaan) ?>

<div class="kaki">Sumber: SITLAKEB TKA. Hanya pengajuan berstatus SELESAI. Angka dihitung dari isian perusahaan; penulisan berbeda terhitung terpisah.</div>
</body>
</html>
