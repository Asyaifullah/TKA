<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Statistik TKA untuk pimpinan. Variabel dari Statistik::kumpulkan()
 * + $sidebar (view sidebar sesuai role) + $role.
 */
$q = function (array $extra = []) use ($tahun, $cakupan) {
    return http_build_query(array_filter(array_merge(['tahun' => $tahun, 'cakupan' => $cakupan], $extra)));
};
$js = function ($v) { return json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); };
$cols = function ($rows) { return [array_column($rows, 'label'), array_column($rows, 'total')]; };
$judul_periode = ($tahun ? 'Tahun ' . $tahun : 'Semua tahun') . ' · ' . ($cakupan === 'aktif' ? 'TKA aktif bekerja' : 'Termasuk yang sudah berhenti');
?>
<!DOCTYPE html>
<html lang="<?= current_lang() == 'indonesian' ? 'id' : 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistik TKA - SITLAKEB TKA</title>
    <link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/shared.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .st-filter { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; }
        .st-filter label { display:block; font-size:.75rem; font-weight:600; color:var(--c-text-muted); margin-bottom:4px; }
        .st-filter select { min-width:170px; }
        .st-cards { display:grid; grid-template-columns: repeat(5, minmax(0,1fr)); gap:14px; margin:18px 0; }
        @media (max-width: 1100px) { .st-cards { grid-template-columns: repeat(3, minmax(0,1fr)); } }
        @media (max-width: 640px)  { .st-cards { grid-template-columns: repeat(2, minmax(0,1fr)); } }
        .st-card { background:#fff; border:1px solid var(--c-border); border-radius:14px; padding:16px; }
        .st-card .lbl { font-size:.75rem; color:var(--c-text-muted); font-weight:600; }
        .st-card .val { font-size:1.7rem; font-weight:800; margin-top:4px; color:var(--c-text); }
        .st-card .val.hijau { color:var(--c-primary); }
        .st-card .val.merah { color:#be123c; }
        .st-grid { display:grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap:18px; }
        @media (max-width: 960px) { .st-grid { grid-template-columns: 1fr; } }
        .st-box { background:#fff; border:1px solid var(--c-border); border-radius:14px; overflow:hidden; }
        .st-box h2 { margin:0; padding:14px 18px; font-size:.92rem; font-weight:700; border-bottom:1px solid var(--c-border); display:flex; gap:8px; align-items:center; }
        .st-box .isi { padding:14px 18px; }
        .st-chart { position:relative; height:280px; }
        .st-kosong { color:var(--c-text-muted); font-size:.85rem; padding:30px 0; text-align:center; }
        .st-tabel { width:100%; border-collapse:collapse; font-size:.86rem; }
        .st-tabel td, .st-tabel th { padding:8px 4px; border-top:1px solid #eef2f0; text-align:left; }
        .st-tabel th { font-size:.72rem; color:var(--c-text-muted); text-transform:uppercase; letter-spacing:.03em; border-top:0; }
        .st-tabel td.n { text-align:right; font-weight:700; width:70px; }
        .st-bar { height:6px; background:var(--c-primary-light); border-radius:4px; margin-top:4px; }
        .st-bar span { display:block; height:100%; background:var(--c-primary); border-radius:4px; }
        .topnav-burger { display:none; width:36px; height:36px; border:1px solid var(--c-border); background:#fff; border-radius:9px; margin-right:6px; cursor:pointer; }
        @media (max-width: 768px) { .topnav-burger { display:inline-flex; align-items:center; justify-content:center; } }
    </style>
<link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">
</head>
<body>

<?php $this->load->view($sidebar); ?>

<div class="page-wrapper">
    <header class="topnav">
        <div class="topnav-breadcrumb">
            <?php if ($role === 'admin'): ?>
            <button class="topnav-burger" id="sidebarBurger" aria-label="Buka menu" onclick="if (window.openAdminSidebar) window.openAdminSidebar();"><i class="fas fa-bars"></i></button>
            <?php endif; ?>
            <a href="<?= base_url('dashboard') ?>" style="color:var(--c-text-muted);text-decoration:none;"><i class="fas fa-home"></i></a>
            <i class="fas fa-chevron-right" style="font-size:8px;"></i>
            <strong>Statistik TKA</strong>
        </div>
        <div class="topnav-actions">
            <a class="btn-primary" style="height:36px;padding:0 14px;" href="<?= base_url('statistik/pdf?' . $q()) ?>" target="_blank" rel="noopener">
                <i class="fas fa-file-pdf"></i> <span class="btn-label">Cetak PDF</span>
            </a>
        </div>
    </header>

    <main class="page-content">
        <div class="page-header" style="margin-bottom:14px;">
            <h1 class="page-title">Statistik Tenaga Kerja Asing</h1>
            <p class="page-subtitle">TKA yang laporannya sudah selesai diproses Disnaker Kota Bekasi. <?= e($judul_periode) ?>.</p>
        </div>

        <form method="get" action="<?= base_url('statistik') ?>" class="st-filter" aria-label="Filter statistik">
            <div>
                <label for="f-tahun">Tahun pengajuan</label>
                <select class="form-select" id="f-tahun" name="tahun" onchange="this.form.submit()">
                    <option value="">Semua tahun</option>
                    <?php foreach ($daftar_tahun as $t): ?>
                    <option value="<?= $t ?>" <?= $tahun === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($siklus): ?>
            <div>
                <label for="f-cakupan">Cakupan</label>
                <select class="form-select" id="f-cakupan" name="cakupan" onchange="this.form.submit()">
                    <option value="aktif" <?= $cakupan === 'aktif' ? 'selected' : '' ?>>Hanya yang masih bekerja</option>
                    <option value="semua" <?= $cakupan === 'semua' ? 'selected' : '' ?>>Termasuk yang sudah berhenti</option>
                </select>
            </div>
            <?php endif; ?>
            <noscript><button class="btn-secondary" type="submit">Terapkan</button></noscript>
        </form>

        <div class="st-cards">
            <div class="st-card"><div class="lbl">TKA tercatat</div><div class="val"><?= number_format($ringkasan['total'], 0, ',', '.') ?></div></div>
            <div class="st-card"><div class="lbl">Masih bekerja</div><div class="val hijau"><?= number_format($ringkasan['aktif'], 0, ',', '.') ?></div></div>
            <div class="st-card"><div class="lbl">Sudah berhenti</div><div class="val merah"><?= $siklus ? number_format($ringkasan['berhenti'], 0, ',', '.') : '-' ?></div></div>
            <div class="st-card"><div class="lbl">Perusahaan pengguna</div><div class="val"><?= number_format($ringkasan['perusahaan'], 0, ',', '.') ?></div></div>
            <div class="st-card"><div class="lbl">Negara asal</div><div class="val"><?= number_format($ringkasan['negara'], 0, ',', '.') ?></div></div>
        </div>

        <div class="st-grid">
            <?php
            $kotak = [
                ['c-tahun',  'fa-chart-line',     'Tren per tahun pengajuan', [array_map('strval', array_keys($per_tahun)), array_values($per_tahun)], 'line'],
                ['c-negara', 'fa-earth-asia',     'Kebangsaan',               $cols($negara), 'bar'],
                ['c-bidang', 'fa-industry',       'Bidang usaha',             $cols($bidang), 'bar'],
                ['c-lokasi', 'fa-location-dot',   'Lokasi kerja',             $cols($lokasi), 'bar'],
                ['c-kelamin','fa-venus-mars',     'Jenis kelamin',            $cols($kelamin), 'doughnut'],
                ['c-notif',  'fa-file-signature', 'Jenis notifikasi',         $cols($jenis_notif), 'doughnut'],
            ];
            foreach ($kotak as $k): ?>
            <section class="st-box">
                <h2><i class="fas <?= $k[1] ?>"></i> <?= e($k[2]) ?></h2>
                <div class="isi">
                    <?php if (empty($k[3][1])): ?>
                    <div class="st-kosong">Belum ada data.</div>
                    <?php else: ?>
                    <div class="st-chart"><canvas id="<?= $k[0] ?>" role="img" aria-label="Grafik <?= e($k[2]) ?>"
                        data-type="<?= $k[4] ?>" data-labels='<?= $js($k[3][0]) ?>' data-values='<?= $js($k[3][1]) ?>'></canvas></div>
                    <?php endif; ?>
                </div>
            </section>
            <?php endforeach; ?>

            <?php foreach ([['fa-building', '10 perusahaan dengan TKA terbanyak', $perusahaan, 'Perusahaan'], ['fa-briefcase', 'Jabatan terbanyak', $jabatan, 'Jabatan']] as $t):
                $maks = max(array_merge([1], array_column($t[2], 'total'))); ?>
            <section class="st-box">
                <h2><i class="fas <?= $t[0] ?>"></i> <?= e($t[1]) ?></h2>
                <div class="isi">
                    <?php if (empty($t[2])): ?>
                    <div class="st-kosong">Belum ada data.</div>
                    <?php else: ?>
                    <table class="st-tabel">
                        <thead><tr><th><?= e($t[3]) ?></th><th style="text-align:right;">TKA</th></tr></thead>
                        <tbody>
                        <?php foreach ($t[2] as $r): ?>
                            <tr><td><?= e($r['label']) ?><div class="st-bar"><span style="width:<?= round($r['total'] / $maks * 100) ?>%"></span></div></td>
                                <td class="n"><?= number_format($r['total'], 0, ',', '.') ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </section>
            <?php endforeach; ?>
        </div>

        <p class="field-hint" style="margin-top:16px;">Dibuat <?= e($dibuat) ?> WIB. Angka dihitung dari isian perusahaan; penulisan yang berbeda (mis. "Cikarang" dan "Cikarang Pusat") terhitung terpisah.</p>
    </main>
</div>

<?php $this->load->view('footer'); ?>

<script>
(function () {
    if (typeof Chart === 'undefined') return;
    var hijau = '#087456', palet = ['#087456', '#22896a', '#5fb79a', '#a7dcc8', '#f59e0b', '#3b82f6', '#8b5cf6', '#ef4444', '#14b8a6', '#64748b', '#cbd5e1'];
    Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
    document.querySelectorAll('canvas[data-type]').forEach(function (c) {
        var type = c.getAttribute('data-type');
        var labels = JSON.parse(c.getAttribute('data-labels'));
        var values = JSON.parse(c.getAttribute('data-values'));
        var horizontal = type === 'bar';
        new Chart(c, {
            type: type,
            data: { labels: labels, datasets: [{
                label: 'Jumlah TKA', data: values,
                backgroundColor: type === 'doughnut' ? palet : (type === 'line' ? 'rgba(8,116,86,.12)' : hijau),
                borderColor: type === 'doughnut' ? '#fff' : hijau,
                borderWidth: type === 'line' ? 2 : (type === 'doughnut' ? 2 : 0),
                borderRadius: type === 'bar' ? 6 : 0, fill: type === 'line', tension: .3, pointRadius: 4
            }] },
            options: {
                maintainAspectRatio: false, indexAxis: horizontal ? 'y' : 'x',
                plugins: { legend: { display: type === 'doughnut', position: 'bottom' } },
                scales: type === 'doughnut' ? {} : {
                    x: { beginAtZero: true, ticks: { precision: 0 }, grid: { display: !horizontal } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { display: horizontal ? false : true } }
                }
            }
        });
    });
})();
</script>
</body>
</html>
