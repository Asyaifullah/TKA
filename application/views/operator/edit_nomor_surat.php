<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Nomor Surat - SITLAKEB TKA Operator</title>
    <link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/shared.css') ?>">
    <style>
        html, body { height: 100%; }
        .page-wrapper { min-height: 100vh; display: flex; flex-direction: column; }
        .page-content { flex: 1 0 auto; }
        footer, .site-footer { flex-shrink: 0; }

        /* ── Mobile Menu & Overlay ── */

        /* ── Hero ── */
        .doc-hero {
            background: #1c4f8f;
            border-radius: var(--r-xl);
            padding: 24px 28px;
            display: flex; align-items: center; gap: 20px;
            margin-bottom: 20px;
            position: relative; overflow: hidden;
        }
        .doc-hero::before {
            content: ''; position: absolute; top: -40px; right: -40px;
            width: 180px; height: 180px; border-radius: 50%;
            background: rgba(255,255,255,0.06);
        }
        .doc-hero::after {
            content: ''; position: absolute; bottom: -50px; right: 120px;
            width: 120px; height: 120px; border-radius: 50%;
            background: rgba(255,255,255,0.04);
        }
        .doc-hero-icon {
            width: 64px; height: 64px; border-radius: var(--r-lg);
            background: rgba(255,255,255,0.2);
            border: 2px solid rgba(255,255,255,0.25);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.6rem; color: white; flex-shrink: 0; z-index: 1;
        }
        .doc-hero-info { flex: 1; z-index: 1; }
        .doc-hero-info .dh-name {
            font-family: var(--font-head);
            font-size: 1.1rem; font-weight: 800;
            color: white; margin-bottom: 3px; letter-spacing: -0.01em;
        }
        .doc-hero-info .dh-sub {
            font-size:14px; color: rgba(255,255,255,0.75);
            display: flex; align-items: center; gap: 6px;
        }
        .doc-hero-info .dh-sub i { font-size: 10px; }
        .doc-hero-badges { display: flex; flex-direction: column; align-items: flex-end; gap: 6px; z-index: 1; }
        .hero-badge {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 4px 12px; border-radius: 20px;
            font-size:13px; font-weight: 700; font-family: var(--font-head);
        }
        .hb-selesai  { background: #0f8a63; color: #06583f; }
        .hb-locked   { background: rgba(255,255,255,0.18); color: rgba(255,255,255,0.85); }
        .hb-mode     { background: rgba(255,255,255,0.22); color: white; }

        /* ── Warning banner ── */
        .warn-banner {
            display: flex; align-items: flex-start; gap: 14px;
            background: #fdf3dc;
            border: 1px solid #efd596;
            border-radius: var(--r-lg);
            padding: 16px 20px;
            margin-bottom: 20px;
        }
        .warn-banner .wb-icon {
            width: 36px; height: 36px; flex-shrink: 0;
            border-radius: var(--r-sm);
            background: #fdf3dc; color: #b97a0a;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; margin-top: 1px;
        }
        .warn-banner .wb-title {
            font-family: var(--font-head); font-size:14px; font-weight: 700;
            color: #7a4d00; margin-bottom: 4px;
        }
        .warn-banner .wb-body {
            font-size:14px; color: #7a4d00; line-height: 1.6;
        }
        .warn-banner .wb-body strong { font-weight: 700; }

        /* ── Form rows (desktop grid) ── */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0;
        }
        .form-row {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 16px 22px;
            border-bottom: 1px solid var(--c-border);
        }
        .form-row:nth-child(odd) { border-right: 1px solid var(--c-border); }
        .form-row:last-child,
        .form-row:nth-last-child(2):nth-child(odd) { border-bottom: none; }
        .form-row.full-width { grid-column: 1 / -1; border-right: none; }

        .form-icon {
            width: 32px; height: 32px; border-radius: var(--r-sm);
            background: #e8f0fa; color: #2f6db5;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; flex-shrink: 0; margin-top: 6px;
        }
        .form-icon.locked { background: #eef2f0; color: #66736d; }
        .form-field { flex: 1; }

        .form-label-inline {
            font-size:13px; font-weight: 700;

            color: var(--c-text-muted); margin-bottom: 5px; display: block;
        }
        .form-control-clean {
            width: 100%;
            font-family: 'Courier New', monospace;
            font-size:14px; font-weight: 500;
            color: var(--c-primary);
            background: var(--c-surface, #fff);
            border: 1px solid var(--c-border);
            border-radius: var(--r-sm);
            padding: 7px 11px;
            transition: border-color 0.18s, box-shadow 0.18s;
            outline: none;
        }
        .form-control-clean:focus {
            border-color: #2f6db5;
            box-shadow: 0 0 0 3px #e8f0fa;
        }
        .form-control-clean:disabled {
            background: #f5f7f6; color: #66736d;
            cursor: not-allowed; font-family: 'Courier New', monospace;
        }
        .field-hint {
            font-size:13px; color: var(--c-text-muted);
            margin-top: 4px; display: flex; align-items: center; gap: 4px;
        }

        /* ── Info row ── */
        .info-row {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 14px 22px;
            border-bottom: 1px solid var(--c-border);
        }
        .info-row:last-child { border-bottom: none; }
        .info-icon {
            width: 32px; height: 32px; border-radius: var(--r-sm);
            background: var(--c-primary-light); color: var(--c-primary);
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; flex-shrink: 0; margin-top: 1px;
        }
        .info-label { font-size:13px; font-weight: 700; color: var(--c-text-muted); margin-bottom: 3px; }
        .info-value { font-size:14px; font-weight: 500; color: var(--c-text); }
        .info-value.mono { font-family: 'Courier New', monospace; font-size:14px; color: var(--c-primary); }

        /* ── Status badge ── */
        .sts-inline {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 3px 10px; border-radius: 6px;
            font-size:13px; font-weight: 700; font-family: var(--font-head);
        }
        .sts-inline::before { content: ''; width: 6px; height: 6px; border-radius: 50%; }
        .sts-selesai  { background: #e7f4ee; color: #0a6847; }
        .sts-selesai::before  { background: #0f8a63; }
        .sts-lainnya  { background: #fdf3dc; color: #7a4d00; }
        .sts-lainnya::before  { background: #b97a0a; }

        /* ─────────────────────────────────────────
           MOBILE OVERRIDES (≤ 768px)
        ───────────────────────────────────────── */
        @media (max-width: 768px) {

            /* show burger */

            /* page padding */
            .page-content { padding: 12px !important; }

            /* hero: horizontal tetap tapi lebih ringkas */
            .doc-hero {
                padding: 16px;
                gap: 14px;
                border-radius: 16px;
                margin-bottom: 14px;
            }
            .doc-hero-icon {
                width: 48px; height: 48px; font-size: 1.25rem;
            }
            .doc-hero-info .dh-name { font-size: 0.95rem; margin-bottom: 2px; }
            .doc-hero-info .dh-sub  { font-size:13px; }
            .doc-hero-badges {
                /* pindah ke bawah hero-info agar tidak overflow */
                flex-direction: row;
                align-items: center;
                flex-wrap: wrap;
                gap: 5px;
            }
            /* susun ulang: icon + info baris atas, badges baris bawah */
            .doc-hero { flex-wrap: wrap; }
            .doc-hero-badges { flex: 0 0 100%; justify-content: flex-start; }
            .hero-badge { font-size:13px; padding: 3px 10px; }

            /* warn banner: horizontal tetap, lebih kompak */
            .warn-banner {
                padding: 14px 16px;
                gap: 12px;
                border-radius: 14px;
                margin-bottom: 14px;
            }
            .warn-banner .wb-icon { width: 32px; height: 32px; font-size: 13px; }
            .warn-banner .wb-title { font-size:14px; }
            .warn-banner .wb-body  { font-size:13px; }

            /* layout: single column */
            .two-col-layout {
                display: flex !important;
                flex-direction: column !important;
                gap: 14px !important;
            }

            @media (max-width: 768px) {
            .col-left .surface:first-child {
                margin-bottom: 14px !important; /* ganti angka sesuai selera */
            }
            }

            /* surface margin */
            .surface { margin-bottom: 0 !important; border-radius: 16px !important; }

            /* info-row lebih ringkas */
            .info-row { padding: 12px 16px; gap: 10px; }
            .info-icon { width: 28px; height: 28px; font-size: 11px; }
            .info-label { font-size:13px; }
            .info-value { font-size:14px; }

            /* form grid: 1 kolom */
            .form-grid { grid-template-columns: 1fr !important; }
            .form-row {
                border-right: none !important;
                border-bottom: 1px solid var(--c-border) !important;
                padding: 13px 16px;
                gap: 10px;
            }
            .form-row:last-child { border-bottom: none !important; }
            .form-icon { width: 28px; height: 28px; font-size: 11px; margin-top: 18px; }
            .form-label-inline { font-size:13px; }
            .form-control-clean { font-size: 16px !important; padding: 9px 12px; } /* 16px cegah zoom iOS */
            .field-hint { font-size:13px; }

            /* aksi: full-width stacked */
            .surface-body.actions-body {
                padding: 14px !important;
                gap: 10px !important;
            }
            .btn-primary, .btn-secondary {
                width: 100% !important;
                justify-content: center !important;
                padding: 13px 16px !important;
                font-size:14.5px !important;
                border-radius: 12px !important;
            }
            .btn-primary { font-weight: 700 !important; }

            /* panduan: lebih compact */
            .guide-body { padding: 12px 14px !important; }
            .guide-body > div { font-size:13px !important; }
        }

        @media (max-width: 400px) {
            .page-content { padding: 10px !important; }
            .doc-hero { padding: 14px 12px; }
            .dh-name { font-size:14.5px; }
        }
    </style>
<!-- Design system: dimuat terakhir agar menyeragamkan tampilan -->
<link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">
</head>
<body>

<?php $this->load->view('operator/sidebar'); ?>

<div class="page-wrapper">

    <header class="topnav">
        <div class="topnav-breadcrumb">
            <a href="<?= base_url('operator/dashboard') ?>" style="color:var(--c-text-muted);text-decoration:none;"><i class="fas fa-home"></i></a>
            <i class="fas fa-chevron-right" style="font-size:8px;"></i>
            <a href="<?= base_url('operator/semua_tka') ?>" style="color:var(--c-text-muted);text-decoration:none;">Seluruh TKA</a>
            <i class="fas fa-chevron-right" style="font-size:8px;"></i>
            <strong>Edit Nomor Surat</strong>
        </div>
        <div class="topnav-actions">
            <a href="<?= base_url('operator/semua_tka') ?>" class="topnav-btn" title="Kembali">
                <i class="fas fa-arrow-left"></i>
            </a>
        </div>
    </header>

    <main class="page-content">

        <?php $isSelesai = ($tka->status === 'SELESAI'); ?>

        <!-- Hero -->
        <div class="doc-hero">
            <div class="doc-hero-icon">
                <i class="fas fa-file-signature"></i>
            </div>
            <div class="doc-hero-info">
                <div class="dh-name"><?= htmlspecialchars($tka->nama_tka) ?></div>
                <div class="dh-sub">
                    <i class="fas fa-building"></i>
                    <?= htmlspecialchars($tka->perusahaan ?? '-') ?>
                </div>
            </div>
            <div class="doc-hero-badges">
                <?php if($isSelesai): ?>
                    <span class="hero-badge hb-selesai">
                        <i class="fas fa-check-circle"></i> Selesai
                    </span>
                    <span class="hero-badge hb-mode">
                        <i class="fas fa-pen-to-square"></i> Mode Edit
                    </span>
                <?php else: ?>
                    <span class="hero-badge hb-locked">
                        <i class="fas fa-lock"></i> Terkunci
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Warning banner jika belum selesai -->
        <?php if(!$isSelesai): ?>
        <div class="warn-banner">
            <div class="wb-icon"><i class="fas fa-triangle-exclamation"></i></div>
            <div>
                <div class="wb-title">Nomor Surat Belum Dapat Diedit</div>
                <div class="wb-body">
                    Nomor surat hanya dapat diedit jika status pengajuan sudah <strong>SELESAI</strong> (telah disetujui semua pejabat).
                    Status saat ini: <strong><?= e($tka->status) ?></strong>. Selesaikan proses approval terlebih dahulu.
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Grid layout: desktop 2 col, mobile 1 col -->
        <div class="dua-kolom">

            <!-- LEFT -->
            <div class="col-left">

                <!-- Info TKA -->
                <div class="surface" style="margin-bottom:20px;">
                    <div class="surface-header">
                        <div class="surface-title">
                            <i class="fas fa-circle-info" style="color:#2f6db5;"></i>
                            Info Pengajuan
                        </div>
                    </div>
                    <div>
                        <div class="info-row">
                            <div class="info-icon"><i class="fas fa-user-tie"></i></div>
                            <div>
                                <div class="info-label">Nama TKA</div>
                                <div class="info-value"><?= htmlspecialchars($tka->nama_tka) ?></div>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-icon"><i class="fas fa-building"></i></div>
                            <div>
                                <div class="info-label">Perusahaan</div>
                                <div class="info-value"><?= htmlspecialchars($tka->perusahaan ?? '-') ?></div>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-icon"><i class="fas fa-circle-dot"></i></div>
                            <div>
                                <div class="info-label">Status Pengajuan</div>
                                <div class="info-value" style="margin-top:2px;">
                                    <?php if($isSelesai): ?>
                                        <span class="sts-inline sts-selesai">Selesai</span>
                                    <?php else: ?>
                                        <span class="sts-inline sts-lainnya"><?= e($tka->status) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form nomor surat -->
                <div class="surface">
                    <div class="surface-header">
                        <div class="surface-title">
                            <i class="fas fa-hashtag" style="color:#2f6db5;"></i>
                            Nomor Surat
                            <?php if(!$isSelesai): ?>
                                <span style="background:#fdf3dc;color:#7a4d00;padding:2px 8px;border-radius:20px;font-size:13px;font-weight:600;">
                                    <i class="fas fa-lock" style="font-size:9px;"></i> Terkunci
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <form id="formNomor"
                          action="<?= base_url('operator/update_nomor_surat/'.$tka->id) ?>"
                          method="post"
                          <?= !$isSelesai ? 'style="pointer-events:none;opacity:0.6;"' : '' ?>>
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">

                        <div class="form-grid">

                            <div class="form-row">
                                <div class="form-icon <?= !$isSelesai ? 'locked' : '' ?>">
                                    <i class="fas fa-paper-plane"></i>
                                </div>
                                <div class="form-field">
                                    <label class="form-label-inline" for="nomor_keluar">Nomor Surat Keluar</label>
                                    <input type="text" id="nomor_keluar" name="nomor_surat_keluar"
                                           class="form-control-clean"
                                           value="<?= htmlspecialchars($tka->nomor_surat_keluar ?? '') ?>"
                                           placeholder="005/HR/WI/I/2026"
                                           autocomplete="off"
                                           <?= !$isSelesai ? 'disabled' : 'required' ?>>
                                    <div class="field-hint">
                                        <i class="fas fa-circle-info" style="font-size:9px;"></i>
                                        Surat dari Disnaker, contoh: 005/HR/WI/I/2026
                                    </div>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-icon <?= !$isSelesai ? 'locked' : '' ?>">
                                    <i class="fas fa-inbox"></i>
                                </div>
                                <div class="form-field">
                                    <label class="form-label-inline" for="nomor_permohonan">Nomor Surat Permohonan</label>
                                    <input type="text" id="nomor_permohonan" name="nomor_surat_permohonan"
                                           class="form-control-clean"
                                           value="<?= htmlspecialchars($tka->nomor_surat_permohonan ?? '') ?>"
                                           placeholder="005/HR/VI/2026"
                                           autocomplete="off"
                                           <?= !$isSelesai ? 'disabled' : 'required' ?>>
                                    <div class="field-hint">
                                        <i class="fas fa-circle-info" style="font-size:9px;"></i>
                                        Surat dari perusahaan, contoh: 005/HR/VI/2026
                                    </div>
                                </div>
                            </div>

                        </div>
                    </form>
                </div>

            </div><!-- /col-left -->

            <!-- RIGHT -->
            <div class="col-right">

                <!-- Aksi -->
                <div class="surface">
                    <div class="surface-header">
                        <div class="surface-title">
                            <i class="fas fa-bolt" style="color:#b97a0a;"></i>
                            Aksi
                        </div>
                    </div>
                    <div class="surface-body actions-body" style="padding:16px; display:flex; flex-direction:column; gap:8px;">

                        <?php if($isSelesai): ?>
                            <button type="submit" form="formNomor"
                                    class="btn-primary"
                                    style="justify-content:center; border:none; cursor:pointer;">
                                <i class="fas fa-floppy-disk"></i> Simpan Perubahan
                            </button>
                        <?php else: ?>
                            <button class="btn-primary" disabled
                                    style="justify-content:center; opacity:0.45; cursor:not-allowed; border:none;">
                                <i class="fas fa-lock"></i> Tidak Dapat Diedit
                            </button>
                        <?php endif; ?>

                        <a href="<?= base_url('operator/semua_tka') ?>"
                           class="btn-secondary"
                           style="justify-content:center;">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>

                    </div>
                </div>

                <!-- Panduan -->
                <div class="surface" style="margin-top:16px;">
                    <div class="surface-header">
                        <div class="surface-title">
                            <i class="fas fa-lightbulb" style="color:#b97a0a;"></i>
                            Panduan
                        </div>
                    </div>
                    <div class="guide-body" style="padding:14px 18px;">
                        <div style="font-size:14px;color:var(--c-text-muted);line-height:1.7;">
                            <div style="display:flex;gap:8px;margin-bottom:8px;">
                                <i class="fas fa-circle-check" style="color:#0f8a63;margin-top:3px;font-size:10px;flex-shrink:0;"></i>
                                <span>Nomor surat <strong>hanya bisa diedit</strong> setelah status pengajuan <strong>SELESAI</strong>.</span>
                            </div>
                            <div style="display:flex;gap:8px;margin-bottom:8px;">
                                <i class="fas fa-circle-check" style="color:#0f8a63;margin-top:3px;font-size:10px;flex-shrink:0;"></i>
                                <span><strong>Surat Keluar</strong> adalah nomor surat resmi dari Disnaker.</span>
                            </div>
                            <div style="display:flex;gap:8px;">
                                <i class="fas fa-circle-check" style="color:#0f8a63;margin-top:3px;font-size:10px;flex-shrink:0;"></i>
                                <span><strong>Surat Permohonan</strong> adalah nomor surat yang dikirim perusahaan.</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div><!-- /col-right -->

        </div><!-- /two-col-layout -->

    </main>

    <?php $this->load->view('footer'); ?>
</div>

</body>
</html>