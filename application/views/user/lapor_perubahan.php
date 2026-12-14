<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Formulir laporan perubahan TKA yang sudah SELESAI:
 * pindah lokasi, perpanjangan dokumen, atau berhenti bekerja / pulang.
 * Variabel: $tka, $riwayat
 */
$csrf_name = $this->security->get_csrf_token_name();
$csrf_hash = $this->security->get_csrf_hash();
$tgl = function ($v) { return ! empty($v) && strtotime($v) > 0 ? date('d-m-Y', strtotime($v)) : '—'; };
?>
<!DOCTYPE html>
<html lang="<?= current_lang() == 'indonesian' ? 'id' : 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lapor Perubahan TKA — SITLAKEB TKA</title>
    <link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/shared.css') ?>">
    <style>
        .lp-grid { display:grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap:20px; align-items:start; }
        @media (max-width: 960px) { .lp-grid { grid-template-columns: 1fr; } }
        .lp-jenis { display:grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap:10px; margin-bottom:18px; }
        @media (max-width: 640px) { .lp-jenis { grid-template-columns: 1fr; } }
        .lp-jenis label { display:flex; gap:10px; align-items:flex-start; border:1.5px solid var(--c-border); border-radius:12px; padding:12px; cursor:pointer; background:#fff; }
        .lp-jenis label:hover { border-color: var(--c-primary); }
        .lp-jenis input { margin-top:3px; accent-color: var(--c-primary); }
        .lp-jenis .judul { font-weight:700; font-size:.88rem; }
        .lp-jenis .sub { font-size:.76rem; color:var(--c-text-muted); line-height:1.4; }
        .lp-jenis label.aktif { border-color: var(--c-primary); background: var(--c-primary-light); }
        .lp-jenis label.bahaya.aktif { border-color:#e11d48; background:#fff1f2; }
        .lp-bagian { display:none; }
        .lp-bagian.tampil { display:block; }
        .lp-baris { display:grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap:14px; }
        @media (max-width: 640px) { .lp-baris { grid-template-columns: 1fr; } }
        .lp-field { margin-bottom:14px; }
        .lp-field label { display:block; font-size:.8rem; font-weight:600; margin-bottom:6px; color:var(--c-text-mid); }
        .lp-field .now { display:block; font-size:.74rem; color:var(--c-text-muted); margin-top:4px; }
        .lp-field input, .lp-field select, .lp-field textarea { width:100%; }
        .lp-peringatan { background:#fff1f2; border:1px solid #fecdd3; color:#9f1239; border-radius:10px; padding:10px 12px; font-size:.84rem; margin-bottom:14px; line-height:1.5; }
        .lp-kv { display:flex; justify-content:space-between; gap:12px; padding:8px 0; border-top:1px solid #eef2f0; font-size:.85rem; }
        .lp-kv:first-child { border-top:0; }
        .lp-kv span:first-child { color:var(--c-text-muted); }
        .lp-kv span:last-child { font-weight:600; text-align:right; }
    </style>
<link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">
</head>
<body>

<?php $this->load->view('user/sidebar'); ?>

<div class="page-wrapper">
    <header class="topnav">
        <div class="topnav-breadcrumb">
            <a href="<?= base_url('dashboard') ?>" style="color:var(--c-text-muted);text-decoration:none;"><i class="fas fa-home"></i></a>
            <i class="fas fa-chevron-right" style="font-size:8px;"></i>
            <a href="<?= base_url('user/detail/' . (int) $tka->id) ?>" style="color:var(--c-text-muted);text-decoration:none;"><?= e($tka->nama_tka) ?></a>
            <i class="fas fa-chevron-right" style="font-size:8px;"></i>
            <strong>Lapor Perubahan</strong>
        </div>
    </header>

    <main class="page-content">
        <div class="page-header" style="margin-bottom:18px;">
            <h1 class="page-title">Lapor Perubahan TKA</h1>
            <p class="page-subtitle">Laporkan bila <?= e($tka->nama_tka) ?> pindah lokasi kerja, memperpanjang dokumen, atau berhenti bekerja. Laporan langsung tercatat dan diteruskan ke Disnaker.</p>
        </div>

        <?php $this->load->view('partials/flash'); ?>

        <div class="lp-grid">
            <div class="surface">
                <div class="surface-header"><div class="surface-title"><i class="fas fa-pen-to-square"></i> Formulir Laporan</div></div>
                <div class="surface-body" style="padding:18px;">
                    <form method="post" action="<?= base_url('user/simpan_perubahan/' . (int) $tka->id) ?>" id="formLapor">
                        <input type="hidden" name="<?= $csrf_name ?>" value="<?= $csrf_hash ?>">

                        <div class="lp-jenis" role="radiogroup" aria-label="Jenis laporan">
                            <label><input type="radio" name="jenis" value="PINDAH_LOKASI" required>
                                <span><span class="judul">Pindah lokasi</span><br><span class="sub">Lokasi kerja atau alamat tinggal berubah</span></span></label>
                            <label><input type="radio" name="jenis" value="PERPANJANGAN">
                                <span><span class="judul">Perpanjangan dokumen</span><br><span class="sub">Paspor, KITAS, atau notifikasi baru</span></span></label>
                            <label class="bahaya"><input type="radio" name="jenis" value="BERHENTI">
                                <span><span class="judul">Berhenti / pulang</span><br><span class="sub">TKA tidak lagi bekerja di perusahaan</span></span></label>
                        </div>

                        <div class="lp-bagian" data-jenis="PINDAH_LOKASI">
                            <div class="lp-field">
                                <label for="lokasi_kerja">Lokasi kerja baru *</label>
                                <input class="form-input" type="text" id="lokasi_kerja" name="lokasi_kerja" maxlength="100" value="<?= e($tka->lokasi_kerja ?? '') ?>">
                                <span class="now">Sekarang: <?= e($tka->lokasi_kerja ?: '—') ?></span>
                            </div>
                            <div class="lp-field">
                                <label for="alamat_tinggal">Alamat tinggal (bila berubah)</label>
                                <textarea class="form-input" id="alamat_tinggal" name="alamat_tinggal" rows="3" maxlength="1000"><?= e($tka->alamat_tinggal ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="lp-bagian" data-jenis="PERPANJANGAN">
                            <p class="field-hint" style="margin:0 0 12px;">Isi hanya dokumen yang diperpanjang. Kolom yang tidak diubah biarkan seperti semula.</p>
                            <div class="lp-baris">
                                <div class="lp-field"><label for="passport_no">Nomor paspor</label>
                                    <input class="form-input" type="text" id="passport_no" name="passport_no" maxlength="50" value="<?= e($tka->passport_no ?? '') ?>"></div>
                                <div class="lp-field"><label for="passport_expiry">Paspor berlaku s/d</label>
                                    <input class="form-input" type="date" id="passport_expiry" name="passport_expiry" value="<?= e($tka->passport_expiry ?? '') ?>">
                                    <span class="now">Sekarang: <?= $tgl($tka->passport_expiry ?? NULL) ?></span></div>
                                <div class="lp-field"><label for="kitas_no">Nomor KITAS</label>
                                    <input class="form-input" type="text" id="kitas_no" name="kitas_no" maxlength="50" value="<?= e($tka->kitas_no ?? '') ?>"></div>
                                <div class="lp-field"><label for="kitas_expiry">KITAS berlaku s/d</label>
                                    <input class="form-input" type="date" id="kitas_expiry" name="kitas_expiry" value="<?= e($tka->kitas_expiry ?? '') ?>">
                                    <span class="now">Sekarang: <?= $tgl($tka->kitas_expiry ?? NULL) ?></span></div>
                                <div class="lp-field"><label for="notifikasi_no">Nomor notifikasi</label>
                                    <input class="form-input" type="text" id="notifikasi_no" name="notifikasi_no" maxlength="50" value="<?= e($tka->notifikasi_no ?? '') ?>"></div>
                                <div class="lp-field"><label for="notifikasi_date">Tanggal notifikasi</label>
                                    <input class="form-input" type="date" id="notifikasi_date" name="notifikasi_date" value="<?= e($tka->notifikasi_date ?? '') ?>"></div>
                                <div class="lp-field"><label for="notifikasi_expiry">Notifikasi berlaku s/d</label>
                                    <input class="form-input" type="date" id="notifikasi_expiry" name="notifikasi_expiry" value="<?= e($tka->notifikasi_expiry ?? '') ?>">
                                    <span class="now">Sekarang: <?= $tgl($tka->notifikasi_expiry ?? NULL) ?></span></div>
                            </div>
                        </div>

                        <div class="lp-bagian" data-jenis="BERHENTI">
                            <div class="lp-peringatan">
                                <i class="fas fa-triangle-exclamation"></i>
                                Setelah dilaporkan berhenti, surat keterangan TKA ini <strong>tidak berlaku lagi</strong> (terlihat saat QR surat dipindai),
                                pengingat masa berlaku dihentikan, dan laporan ini tidak bisa dibatalkan sendiri. Hubungi Disnaker bila salah lapor.
                            </div>
                            <div class="lp-baris">
                                <div class="lp-field"><label for="tanggal_berhenti">Tanggal berhenti bekerja *</label>
                                    <input class="form-input" type="date" id="tanggal_berhenti" name="tanggal_berhenti" max="<?= date('Y-m-d', strtotime('+31 days')) ?>"></div>
                                <div class="lp-field"><label for="alasan_berhenti">Alasan *</label>
                                    <select class="form-select" id="alasan_berhenti" name="alasan_berhenti">
                                        <option value="">— Pilih alasan —</option>
                                        <?php foreach (Mutasi_model::ALASAN_BERHENTI as $a): ?>
                                        <option value="<?= e($a) ?>"><?= e($a) ?></option>
                                        <?php endforeach; ?>
                                    </select></div>
                            </div>
                            <label style="display:flex;gap:8px;align-items:flex-start;font-size:.85rem;margin-bottom:14px;">
                                <input type="checkbox" name="konfirmasi" value="1" style="margin-top:3px;">
                                Saya menyatakan <?= e($tka->nama_tka) ?> sudah/akan berhenti bekerja di perusahaan kami pada tanggal di atas.
                            </label>
                        </div>

                        <div class="lp-field">
                            <label for="keterangan">Keterangan (opsional)</label>
                            <textarea class="form-input" id="keterangan" name="keterangan" rows="3" maxlength="1000" placeholder="Mis. nomor surat perpanjangan, alamat kantor baru, rencana kepulangan"></textarea>
                        </div>

                        <div class="btn-row" style="display:flex;gap:10px;flex-wrap:wrap;">
                            <button type="submit" class="btn-primary" id="btnKirim" disabled><i class="fas fa-paper-plane"></i> Kirim Laporan</button>
                            <a href="<?= base_url('user/detail/' . (int) $tka->id) ?>" class="btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>

            <div>
                <div class="surface" style="margin-bottom:20px;">
                    <div class="surface-header"><div class="surface-title"><i class="fas fa-id-card"></i> Data Saat Ini</div></div>
                    <div class="surface-body" style="padding:6px 18px 12px;">
                        <div class="lp-kv"><span>Nama TKA</span><span><?= e($tka->nama_tka) ?></span></div>
                        <div class="lp-kv"><span>Jabatan</span><span><?= e($tka->jabatan ?: '—') ?></span></div>
                        <div class="lp-kv"><span>Lokasi kerja</span><span><?= e($tka->lokasi_kerja ?: '—') ?></span></div>
                        <div class="lp-kv"><span>Paspor s/d</span><span><?= $tgl($tka->passport_expiry ?? NULL) ?></span></div>
                        <div class="lp-kv"><span>KITAS s/d</span><span><?= $tgl($tka->kitas_expiry ?? NULL) ?></span></div>
                        <div class="lp-kv"><span>Notifikasi s/d</span><span><?= $tgl($tka->notifikasi_expiry ?? NULL) ?></span></div>
                    </div>
                </div>
                <?php $this->load->view('partials/riwayat_mutasi', ['tka' => $tka, 'riwayat' => $riwayat]); ?>
            </div>
        </div>
    </main>
</div>

<?php $this->load->view('footer'); ?>

<script>
(function () {
    var form = document.getElementById('formLapor');
    var btn  = document.getElementById('btnKirim');
    var radios = form.querySelectorAll('input[name="jenis"]');
    function pilih(nilai) {
        radios.forEach(function (r) { r.closest('label').classList.toggle('aktif', r.checked); });
        form.querySelectorAll('.lp-bagian').forEach(function (b) {
            var tampil = b.getAttribute('data-jenis') === nilai;
            b.classList.toggle('tampil', tampil);
            // Kolom di bagian tersembunyi tidak ikut dikirim
            b.querySelectorAll('input,select,textarea').forEach(function (el) { el.disabled = !tampil; });
        });
        var berhenti = nilai === 'BERHENTI';
        document.getElementById('lokasi_kerja').required = nilai === 'PINDAH_LOKASI';
        document.getElementById('tanggal_berhenti').required = berhenti;
        document.getElementById('alasan_berhenti').required = berhenti;
        form.querySelector('input[name="konfirmasi"]').required = berhenti;
        btn.disabled = !nilai;
        btn.style.background = berhenti ? '#e11d48' : '';
        btn.innerHTML = berhenti ? '<i class="fas fa-user-slash"></i> Laporkan Berhenti' : '<i class="fas fa-paper-plane"></i> Kirim Laporan';
    }
    radios.forEach(function (r) { r.addEventListener('change', function () { pilih(r.value); }); });
    pilih('');
    form.addEventListener('submit', function (e) {
        var j = form.querySelector('input[name="jenis"]:checked');
        if (j && j.value === 'BERHENTI' && !confirm(<?= json_encode('Laporkan ' . $tka->nama_tka . ' berhenti bekerja? Surat keterangannya akan tidak berlaku lagi.', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>)) {
            e.preventDefault();
        }
    });
})();
</script>
</body>
</html>
