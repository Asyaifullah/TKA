<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Kartu "Dokumen TKA akan habis" untuk dashboard admin & perusahaan.
 * $peringatan  : hasil Pengingat_service::akan_habis()
 * $link_detail : prefix URI detail, mis. 'admin/detail_tka/' atau 'user/detail/'
 * $tampil_perusahaan : bool, tampilkan kolom perusahaan (admin)
 */
if (empty($peringatan)) return;
$maks  = 8;
$lebih = count($peringatan) - $maks;
?>
<style>
    .pz-card { background:#fff; border:1px solid #fde68a; border-left:4px solid #d97706; border-radius:14px; padding:18px 20px; margin:0 0 20px; }
    .pz-head { display:flex; align-items:center; gap:10px; font-weight:700; color:#92400e; margin-bottom:10px; }
    .pz-head small { font-weight:500; color:#a16207; }
    .pz-list { list-style:none; margin:0; padding:0; }
    .pz-list li { display:flex; flex-wrap:wrap; align-items:center; gap:6px 12px; padding:9px 0; border-top:1px solid #fef3c7; font-size:.9rem; }
    .pz-list li:first-child { border-top:0; }
    .pz-nama { font-weight:600; color:#1f2937; text-decoration:none; }
    .pz-nama:hover { text-decoration:underline; }
    .pz-dok { color:#6b7280; }
    .pz-badge { margin-left:auto; padding:3px 10px; border-radius:999px; font-size:.78rem; font-weight:700; white-space:nowrap; }
    .pz-habis { background:#fee2e2; color:#b91c1c; }
    .pz-dekat { background:#ffedd5; color:#c2410c; }
    .pz-nanti { background:#fef9c3; color:#a16207; }
</style>
<div class="pz-card" role="region" aria-label="Dokumen TKA akan habis">
    <div class="pz-head">
        <i class="fas fa-calendar-xmark"></i>
        <?= e($this->lang->line('pz_title') ?: 'Dokumen TKA akan habis (60 hari ke depan)') ?>
        <small>· <?= count($peringatan) ?></small>
    </div>
    <ul class="pz-list">
        <?php foreach (array_slice($peringatan, 0, $maks) as $p):
            $kelas = $p->sisa_hari < 0 ? 'pz-habis' : ($p->sisa_hari <= 7 ? 'pz-dekat' : 'pz-nanti');
            $teks  = $p->sisa_hari < 0
                ? sprintf($this->lang->line('pz_expired') ?: 'Habis %d hari lalu', -$p->sisa_hari)
                : ($p->sisa_hari === 0 ? ($this->lang->line('pz_today') ?: 'Habis hari ini')
                                       : sprintf($this->lang->line('pz_days_left') ?: '%d hari lagi', $p->sisa_hari));
        ?>
        <li>
            <a class="pz-nama" href="<?= base_url($link_detail . $p->tka_id) ?>"><?= e($p->nama_tka) ?></a>
            <?php if ( ! empty($tampil_perusahaan)): ?><span class="pz-dok"><?= e($p->perusahaan) ?></span><?php endif; ?>
            <span class="pz-dok"><?= e($p->label) ?> · <?= date('d-m-Y', strtotime($p->tanggal_habis)) ?></span>
            <span class="pz-badge <?= $kelas ?>"><?= e($teks) ?></span>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($lebih > 0): ?>
    <div class="pz-dok" style="margin-top:8px;font-size:.85rem;"><?= sprintf($this->lang->line('pz_more') ?: '+ %d dokumen lainnya', $lebih) ?></div>
    <?php endif; ?>
</div>
