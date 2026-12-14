<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Status kerja + riwayat laporan perubahan TKA (tka_mutasi).
 * $tka     : baris tka
 * $riwayat : hasil Mutasi_model::riwayat()
 * $tombol  : (opsional) URL tombol "Lapor Perubahan" untuk perusahaan
 */
if ( ! fitur_aktif('siklus') || ($tka->status ?? '') !== 'SELESAI') return;
$berhenti = ($tka->status_kerja ?? 'AKTIF') === 'BERHENTI';
$fmt = function ($k, $v) {
    if ($v === NULL || $v === '') return '(kosong)';
    if (preg_match('/_(expiry|date|berhenti)$/', $k) && strtotime($v)) return date('d-m-Y', strtotime($v));
    return mb_strimwidth((string) $v, 0, 120, '…');
};
?>
<style>
    .rm-card { background:#fff; border:1px solid var(--c-border, #dde5e1); border-radius:14px; margin:0 0 20px; overflow:hidden; }
    .rm-head { display:flex; flex-wrap:wrap; align-items:center; gap:10px; padding:14px 18px; border-bottom:1px solid var(--c-border, #dde5e1); background:var(--c-surface-2, #f6f8f7); }
    .rm-head h3 { margin:0; font-size:.95rem; font-weight:700; display:flex; gap:8px; align-items:center; }
    .rm-status { padding:3px 10px; border-radius:999px; font-size:.75rem; font-weight:700; }
    .rm-aktif { background:#ecfdf5; color:#065f46; }
    .rm-berhenti { background:#fff1f2; color:#9f1239; }
    .rm-btn { margin-left:auto; display:inline-flex; gap:6px; align-items:center; background:var(--c-primary, #087456); color:#fff; padding:7px 14px; border-radius:9px; font-size:.82rem; font-weight:600; text-decoration:none; }
    .rm-btn:hover { filter:brightness(1.08); color:#fff; }
    .rm-body { padding:6px 18px 14px; }
    .rm-item { padding:12px 0; border-top:1px solid #eef2f0; }
    .rm-item:first-child { border-top:0; }
    .rm-meta { font-size:.78rem; color:var(--c-text-muted, #8e9b95); }
    .rm-jenis { font-weight:700; font-size:.88rem; }
    .rm-diff { margin:6px 0 0; padding:0; list-style:none; font-size:.82rem; }
    .rm-diff li { padding:2px 0; }
    .rm-diff del { color:#9f1239; } .rm-diff ins { color:#065f46; text-decoration:none; font-weight:600; }
    .rm-ket { margin-top:6px; font-size:.82rem; background:#f6f8f7; border-radius:8px; padding:6px 10px; }
    .rm-kosong { font-size:.85rem; color:var(--c-text-muted, #8e9b95); padding:10px 0; }
</style>
<div class="rm-card">
    <div class="rm-head">
        <h3><i class="fas fa-route"></i> Status Kerja &amp; Laporan Perubahan</h3>
        <span class="rm-status <?= $berhenti ? 'rm-berhenti' : 'rm-aktif' ?>">
            <?= $berhenti ? 'Berhenti sejak ' . e(date('d-m-Y', strtotime($tka->tanggal_berhenti))) : 'Aktif bekerja' ?>
        </span>
        <?php if ( ! empty($tombol) && ! $berhenti): ?>
        <a class="rm-btn" href="<?= $tombol ?>"><i class="fas fa-pen-to-square"></i> Lapor Perubahan</a>
        <?php endif; ?>
    </div>
    <div class="rm-body">
        <?php if ($berhenti && ! empty($tka->alasan_berhenti)): ?>
        <div class="rm-ket" style="margin:10px 0;"><strong>Alasan berhenti:</strong> <?= e($tka->alasan_berhenti) ?></div>
        <?php endif; ?>
        <?php if (empty($riwayat)): ?>
        <div class="rm-kosong">Belum ada laporan perubahan setelah surat terbit.</div>
        <?php else: foreach ($riwayat as $r): ?>
        <div class="rm-item">
            <div class="rm-jenis"><?= e($r->label) ?></div>
            <div class="rm-meta"><?= e(date('d M Y, H:i', strtotime($r->created_at))) ?> · oleh <?= e($r->pelapor ?: 'pengguna terhapus') ?></div>
            <ul class="rm-diff">
                <?php foreach ($r->baru as $k => $v): if ($k === 'status_kerja') continue; ?>
                <li><?= e(Mutasi_model::label_kolom($k)) ?>:
                    <?php if (array_key_exists($k, $r->lama) && $r->lama[$k] !== NULL && $r->lama[$k] !== ''): ?><del><?= e($fmt($k, $r->lama[$k])) ?></del> → <?php endif; ?>
                    <ins><?= e($fmt($k, $v)) ?></ins>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php if ( ! empty($r->keterangan)): ?><div class="rm-ket"><?= nl2br(e($r->keterangan)) ?></div><?php endif; ?>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>
