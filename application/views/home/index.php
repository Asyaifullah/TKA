<?php
/**
 * Beranda publik (company profile) — dimuat oleh Home::index().
 *
 * Variabel: $site (array kontak dari config/site.php), $logged_in (bool),
 *           $stats (array angka agregat: perusahaan, diproses, selesai).
 * Teks: application/language/{bahasa}/home_lang.php
 *
 * Arah desain: situs layanan pemerintah yang lugas. Bilah instansi dan hero
 * hijau tua, satu elemen yang menonjol yaitu rantai persetujuan (hal paling
 * khas dari layanan ini); sisanya rata kiri, datar, dipisah garis tipis.
 * Huruf: Plus Jakarta Sans (dirancang untuk identitas kota Jakarta) agar
 * terasa lokal dan resmi tanpa kaku. Warna: hijau identitas aplikasi.
 */
$L = function ($key) { return $this->lang->line($key); };

$chain = ['home_chain_kasi', 'home_chain_kabid', 'home_chain_sekdis', 'home_chain_kadis'];

$requirements = [
    ['home_req_1', TRUE], ['home_req_2', TRUE], ['home_req_3', TRUE],
    ['home_req_4', TRUE], ['home_req_5', TRUE], ['home_req_6', TRUE],
    ['home_req_7', TRUE], ['home_req_8', TRUE], ['home_req_9', TRUE],
    ['home_req_10', FALSE],
];

$contacts = [
    ['alamat',      'home_contact_address'],
    ['telepon',     'home_contact_phone'],
    ['email',       'home_contact_email'],
    ['jam_layanan', 'home_contact_hours'],
];
$fmt = function ($n) { return number_format((int) $n, 0, ',', '.'); };
?>
<!DOCTYPE html>
<html lang="<?= current_lang() == 'indonesian' ? 'id' : 'en' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="<?= e($L('home_meta_desc')) ?>">
<title><?= e($L('home_title')) ?></title>
<link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">
<?php $this->load->view('partials/aset_eksternal', ['ikon' => FALSE]); ?>

<style>
/* ========================================================
   1. TOKEN & DASAR (sama dengan assets/css/theme.css)
   ======================================================== */
:root{
    --green:#087456;--green-dark:#06583f;--green-tint:#e9f3ef;
    --deep:#0e2b22;       /* hijau tua: bilah instansi, hero, footer */
    --deep-line:#2a4a3f;
    --on-deep:#c9d8d2;    /* teks paragraf di atas hijau tua */
    --ink:#14211c;--body:#3d4b45;--muted:#56645e;
    --line:#dfe5e2;--line-strong:#b9c5bf;--paper:#f5f7f6;
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth;scroll-padding-top:88px}
body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:var(--body);background:#fff;line-height:1.65;font-size:16px;-webkit-font-smoothing:antialiased}
h1,h2,h3{color:var(--ink);line-height:1.2;letter-spacing:-.015em;text-wrap:balance}
a{color:inherit}
.wrap{width:100%;max-width:1200px;margin:0 auto;padding:0 32px}
.band{padding:96px 0}
.band.alt{background:var(--paper)}
h2{font-size:clamp(26px,3vw,36px);font-weight:700;letter-spacing:-.02em;margin-bottom:16px}
.skip{position:absolute;left:16px;top:-60px;z-index:99;background:#fff;color:var(--green);font-weight:600;padding:10px 16px;border-radius:8px}
.skip:focus{top:12px}

.btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 22px;border-radius:8px;font-family:inherit;font-weight:600;font-size:16px;line-height:1;text-decoration:none;white-space:nowrap;border:1px solid transparent;transition:background-color .15s,border-color .15s,color .15s}
.btn:active{transform:translateY(1px)}
.btn-primary{background:var(--green);color:#fff}
.btn-primary:hover{background:var(--green-dark)}
.btn-secondary{border-color:var(--line-strong);color:var(--ink);background:#fff}
.btn-secondary:hover{border-color:var(--green);color:var(--green)}
.on-deep .btn-primary{background:#fff;color:var(--deep)}
.on-deep .btn-primary:hover{background:var(--green-tint)}
.on-deep .btn-secondary{background:transparent;border-color:#6f8d82;color:#fff}
.on-deep .btn-secondary:hover{border-color:#fff;color:#fff}
a:focus-visible,button:focus-visible,summary:focus-visible{outline:3px solid #2f8f73;outline-offset:2px;border-radius:4px}
.on-deep a:focus-visible{outline-color:#8fe0c3}

/* ========================================================
   2. BILAH INSTANSI & NAVBAR
   ======================================================== */
.strip{background:var(--deep);color:var(--on-deep);font-size:14px}
.strip .wrap{display:flex;align-items:center;justify-content:space-between;gap:20px;min-height:40px}
.lang{display:flex;gap:4px;font-weight:600}
.lang a{display:grid;place-items:center;min-width:44px;height:40px;text-decoration:none;color:var(--on-deep)}
.lang a:hover{color:#fff}
.lang a.active{color:#fff;box-shadow:inset 0 -3px 0 #5fd0a8}
.nav{position:sticky;top:0;z-index:50;background:#fff;border-bottom:1px solid var(--line)}
.nav-inner{display:flex;align-items:center;justify-content:space-between;height:76px;gap:24px}
.brand{display:flex;align-items:center;gap:12px;text-decoration:none}
.brand img{width:44px;height:44px;object-fit:contain}
.brand b{display:block;font-size:18px;font-weight:800;color:var(--ink);white-space:nowrap;line-height:1.25}
.brand small{display:block;font-size:14px;color:var(--muted);line-height:1.3;white-space:nowrap}
.nav-links{display:flex;gap:28px;list-style:none}
.nav-links a{font-size:16px;font-weight:500;text-decoration:none;color:var(--body)}
.nav-links a:not(.btn){display:inline-flex;align-items:center;min-height:44px}
.nav-links a:not(.btn):hover{color:var(--green);text-decoration:underline;text-underline-offset:6px}
.nav-actions{display:flex;align-items:center;gap:10px}
.nav-actions .btn{min-height:44px;padding:0 18px;font-size:15px}
.menu-btn{display:none;width:44px;height:44px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;cursor:pointer}
.menu-btn span,.menu-btn span::before,.menu-btn span::after{display:block;width:18px;height:2px;background:var(--ink);margin:0 auto;position:relative;transition:transform .2s}
.menu-btn span::before,.menu-btn span::after{content:"";position:absolute;left:0}
.menu-btn span::before{top:-6px}
.menu-btn span::after{top:6px}
.menu-btn[aria-expanded="true"] span{background:transparent}
.menu-btn[aria-expanded="true"] span::before{transform:translateY(6px) rotate(45deg)}
.menu-btn[aria-expanded="true"] span::after{transform:translateY(-6px) rotate(-45deg)}
.mobile-only{display:none}

/* ========================================================
   3. HERO: kiri ajakan, kanan rantai persetujuan
   ======================================================== */
.hero{background:var(--deep);color:var(--on-deep);padding:88px 0}
.hero-grid{display:grid;grid-template-columns:1.2fr .8fr;gap:72px;align-items:center}
.hero h1{color:#fff;font-size:clamp(32px,4.4vw,54px);font-weight:700;line-height:1.12;letter-spacing:-.03em;margin-bottom:24px}
.hero .lead{font-size:18px;max-width:52ch;margin-bottom:36px}
.hero-actions{display:flex;flex-wrap:wrap;gap:12px}
.chain{border-radius:12px;padding:32px;background:#fff;color:var(--body)}
.chain h2{font-size:18px;font-weight:600;letter-spacing:-.01em;margin-bottom:16px}
.chain ol{list-style:none;position:relative}
.chain ol::before{content:"";position:absolute;left:17px;top:24px;bottom:24px;width:2px;background:var(--line)}
.chain li{position:relative;display:flex;align-items:center;gap:16px;padding:9px 0;font-weight:600;color:var(--ink)}
.chain li i{flex:none;width:36px;height:36px;border-radius:50%;display:grid;place-items:center;font-style:normal;font-size:15px;font-weight:700;background:#fff;border:2px solid var(--green);color:var(--green);position:relative;z-index:1}
.chain li.done i{background:var(--green);color:#fff}
.chain p{font-size:15px;color:var(--muted);margin-top:16px;padding-top:16px;border-top:1px solid var(--line)}

/* Angka agregat dari database */
.angka{border-bottom:1px solid var(--line)}
.stats{display:grid;grid-template-columns:repeat(3,1fr) auto;align-items:center}
.stats div{padding:28px 32px 28px 0}
.stats div + div{padding-left:32px;border-left:1px solid var(--line)}
.stats b{display:block;font-size:36px;font-weight:700;letter-spacing:-.02em;color:var(--ink);font-variant-numeric:tabular-nums;line-height:1.2}
.stats span{color:var(--muted)}
.stats-caption{font-size:15px;color:var(--muted)}

/* ========================================================
   4. TENTANG & FITUR
   ======================================================== */
.split{display:grid;grid-template-columns:.8fr 1.2fr;gap:72px;align-items:start}
.split p + p{margin-top:16px}
.sub-title{font-size:20px;margin-bottom:12px;letter-spacing:-.01em}
.features{display:grid;grid-template-columns:1fr 1fr;gap:0 48px}
.features div{padding:20px 0;border-top:1px solid var(--line)}
.features h3{font-size:17px;font-weight:600;margin-bottom:4px}

/* ========================================================
   5. LANGKAH (memang berurutan, jadi pakai nomor)
   ======================================================== */
.steps{background:#fff;list-style:none;display:grid;grid-template-columns:repeat(5,1fr);margin-top:32px;counter-reset:s;border:1px solid var(--line);border-radius:12px;overflow:hidden}
.steps li{counter-increment:s;padding:28px 24px}
.steps li + li{border-left:1px solid var(--line)}
.steps li::before{content:counter(s);display:grid;place-items:center;width:40px;height:40px;border-radius:50%;background:var(--green-tint);color:var(--green);font-size:17px;font-weight:700;margin-bottom:20px}
.steps h3{font-size:17px;font-weight:600;margin-bottom:6px}

/* ========================================================
   6. PERSYARATAN
   ======================================================== */
.req{list-style:none;display:grid;grid-template-columns:1fr 1fr;gap:0 48px}
.req li{display:flex;justify-content:space-between;gap:12px;padding:15px 0;border-bottom:1px solid var(--line);color:var(--ink);font-weight:500}
.req li small{font-size:15px;color:var(--muted);font-weight:500;white-space:nowrap}

/* ========================================================
   7. FAQ
   ======================================================== */
.faq details{border-bottom:1px solid var(--line)}
.faq details:first-child{border-top:1px solid var(--line)}
.faq summary{list-style:none;cursor:pointer;padding:20px 40px 20px 0;font-size:17px;font-weight:600;color:var(--ink);position:relative}
.faq summary:hover{color:var(--green)}
.faq summary::-webkit-details-marker{display:none}
.faq summary::after{content:"";position:absolute;right:8px;top:50%;width:9px;height:9px;border-right:2px solid var(--green);border-bottom:2px solid var(--green);transform:translateY(-70%) rotate(45deg);transition:transform .2s}
.faq details[open] summary::after{transform:translateY(-30%) rotate(-135deg)}
.faq details p{padding:0 40px 22px 0;max-width:65ch}

/* ========================================================
   8. AJAKAN & FOOTER
   ======================================================== */
.ajakan{background:var(--green-tint);padding:56px 0}
.ajakan .wrap{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:24px 48px}
.ajakan h2{font-size:clamp(24px,2.4vw,28px);margin-bottom:6px}
footer{background:var(--deep);color:var(--on-deep);padding:64px 0 0}
.foot-grid{display:grid;grid-template-columns:1.1fr .7fr 1.2fr;gap:48px 64px;padding-bottom:48px}
footer h2{color:#fff;font-size:18px;letter-spacing:-.01em;margin-bottom:12px}
footer .brand b{color:#fff}
footer .brand small{color:var(--on-deep)}
footer .brand + p{margin-top:20px;max-width:36ch}
.foot-links{list-style:none}
.foot-links a{display:inline-flex;align-items:center;min-height:40px;text-decoration:none}
footer a:hover{color:#fff;text-decoration:underline;text-underline-offset:4px}
.contact dl{display:grid;gap:14px;margin-top:16px}
.contact dt{font-size:15px}
.contact dd,.contact dd a{color:#fff;font-weight:500}
.foot-end{border-top:1px solid var(--deep-line);padding:20px 0;font-size:15px}

/* ========================================================
   9. RESPONSIF
   ======================================================== */
@media (max-width:1160px){
    .nav-links{gap:20px}
    .brand small{display:none}
}
@media (max-width:1023px){
    .band{padding:72px 0}
    .menu-btn{display:block}
    .nav-links{display:none;position:absolute;top:76px;left:0;right:0;background:#fff;flex-direction:column;gap:0;padding:4px 32px 24px;border-bottom:1px solid var(--line)}
    .nav-links.open{display:flex}
    .nav-links a:not(.btn){display:flex;min-height:52px;border-bottom:1px solid var(--line)}
    .brand small{display:block}
    .hero{padding:64px 0}
    .hero-grid,.split{grid-template-columns:1fr;gap:48px}
    .steps{grid-template-columns:1fr}
    .steps li{display:grid;grid-template-columns:40px 1fr;column-gap:20px;padding:22px 24px}
    .steps li::before{grid-row:1 / 3;margin:0}
    .steps li + li{border-left:0;border-top:1px solid var(--line)}
    .stats{grid-template-columns:repeat(3,1fr)}
    .stats-caption{grid-column:1/-1;padding:0 0 20px}
    .foot-grid{grid-template-columns:1fr 1fr}
}
@media (max-width:640px){
    .wrap{padding:0 20px}
    .band{padding:56px 0}
    .strip-jam{display:none}
    .strip .wrap{font-size:13px;gap:8px}
    .nav-links{padding:4px 20px 24px}
    .nav-actions .btn{display:none}
    .mobile-only{display:block}
    .nav-links li.mobile-only a.btn{display:flex;width:100%;margin-top:12px}
    .nav-links li.mobile-only a.btn-primary{color:#fff}
    .hero{padding:48px 0}
    .hero-actions .btn,.ajakan .btn{flex:1 1 100%}
    .chain{padding:24px 20px}
    .stats div{padding:18px 12px 18px 0}
    .stats div + div{padding-left:12px}
    .stats b{font-size:28px}
    .stats span{font-size:14px;line-height:1.35;display:block}
    .features,.req,.foot-grid{grid-template-columns:1fr}
}
@media (max-width:374px){
    .nav-inner{gap:12px}
    .nav .brand small{display:none}
}
@media (prefers-reduced-motion:reduce){
    html{scroll-behavior:auto}
    *{transition:none!important}
}
</style>
</head>
<body>
<a class="skip" href="#isi"><?= $L('home_skip') ?></a>

<div class="strip on-deep">
    <div class="wrap">
        <span><?= $L('home_strip') ?></span>
        <?php if ( ! empty($site['jam_layanan'])): ?><span class="strip-jam"><?= $L('home_contact_hours') ?>: <?= e($site['jam_layanan']) ?></span><?php endif; ?>
        <div class="lang" role="group" aria-label="Bahasa / Language">
            <a href="<?= lang_url('indonesian') ?>" class="<?= current_lang() == 'indonesian' ? 'active' : '' ?>" lang="id" title="Bahasa Indonesia">ID</a>
            <a href="<?= lang_url('english') ?>" class="<?= current_lang() == 'english' ? 'active' : '' ?>" lang="en" title="English">EN</a>
        </div>
    </div>
</div>

<header class="nav">
    <div class="wrap nav-inner">
        <a href="<?= base_url() ?>" class="brand">
            <img src="<?= base_url('assets/images/logo_kota_bekasi.webp') ?>" alt="Logo Kota Bekasi" width="44" height="44">
            <span><b>SITLAKEB TKA</b><small><?= e($site['instansi'] ?? '') ?></small></span>
        </a>

        <ul class="nav-links" id="navLinks">
            <li><a href="#tentang"><?= $L('home_nav_about') ?></a></li>
            <li><a href="#langkah"><?= $L('home_nav_flow') ?></a></li>
            <li><a href="#persyaratan"><?= $L('home_nav_requirements') ?></a></li>
            <li><a href="#faq"><?= $L('home_nav_faq') ?></a></li>
            <li><a href="#kontak"><?= $L('home_nav_contact') ?></a></li>
            <?php if ($logged_in): ?>
                <li class="mobile-only"><a href="<?= base_url('dashboard') ?>" class="btn btn-primary"><?= $L('home_btn_dashboard') ?></a></li>
            <?php else: ?>
                <li class="mobile-only"><a href="<?= base_url('login') ?>" class="btn btn-secondary"><?= $L('home_btn_login') ?></a></li>
                <li class="mobile-only"><a href="<?= base_url('register') ?>" class="btn btn-primary"><?= $L('home_btn_register') ?></a></li>
            <?php endif; ?>
        </ul>

        <div class="nav-actions">
            <?php if ($logged_in): ?>
                <a href="<?= base_url('dashboard') ?>" class="btn btn-primary"><?= $L('home_btn_dashboard') ?></a>
            <?php else: ?>
                <a href="<?= base_url('login') ?>" class="btn btn-secondary"><?= $L('home_btn_login') ?></a>
                <a href="<?= base_url('register') ?>" class="btn btn-primary"><?= $L('home_btn_register') ?></a>
            <?php endif; ?>
            <button type="button" class="menu-btn" id="menuBtn" aria-label="<?= e($L('home_btn_menu')) ?>" aria-expanded="false" aria-controls="navLinks"><span></span></button>
        </div>
    </div>
</header>

<main id="isi">
<section class="hero on-deep">
    <div class="wrap hero-grid">
        <div>
            <h1><?= $L('home_hero_title') ?></h1>
            <p class="lead"><?= $L('home_hero_text') ?></p>
            <div class="hero-actions">
                <?php if ($logged_in): ?>
                    <a href="<?= base_url('dashboard') ?>" class="btn btn-primary"><?= $L('home_btn_dashboard') ?></a>
                <?php else: ?>
                    <a href="<?= base_url('register') ?>" class="btn btn-primary"><?= $L('home_hero_cta') ?></a>
                    <a href="<?= base_url('login') ?>" class="btn btn-secondary"><?= $L('home_btn_login') ?></a>
                <?php endif; ?>
            </div>
        </div>

        <aside class="chain" aria-labelledby="chainTitle">
            <h2 id="chainTitle"><?= $L('home_chain_title') ?></h2>
            <ol>
                <?php foreach ($chain as $i => $key): ?>
                    <li><i aria-hidden="true"><?= $i + 1 ?></i><?= $L($key) ?></li>
                <?php endforeach; ?>
                <li class="done"><i aria-hidden="true">&#10003;</i><?= $L('home_chain_done') ?></li>
            </ol>
            <p><?= $L('home_chain_note') ?></p>
        </aside>
    </div>
</section>

<!-- Angka agregat asli dari database, tanpa data pribadi -->
<section class="angka" aria-label="<?= e($L('home_stats_caption')) ?>">
    <div class="wrap stats">
        <div><b><?= $fmt($stats['perusahaan']) ?></b><span><?= $L('home_stat_companies') ?></span></div>
        <div><b><?= $fmt($stats['diproses']) ?></b><span><?= $L('home_stat_process') ?></span></div>
        <div><b><?= $fmt($stats['selesai']) ?></b><span><?= $L('home_stat_done') ?></span></div>
        <p class="stats-caption"><?= $L('home_stats_caption') ?></p>
    </div>
</section>

<section class="band" id="tentang">
    <div class="wrap split">
        <div>
            <h2><?= $L('home_about_title') ?></h2>
            <p><?= $L('home_about_p1') ?></p>
            <p><?= $L('home_about_p2') ?></p>
        </div>
        <div>
            <h2 class="sub-title"><?= $L('home_services_title') ?></h2>
            <div class="features">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                    <div>
                        <h3><?= $L("home_svc{$i}_title") ?></h3>
                        <p><?= $L("home_svc{$i}_text") ?></p>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</section>

<section class="band alt" id="langkah">
    <div class="wrap">
        <h2><?= $L('home_flow_title') ?></h2>
        <ol class="steps">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <li>
                    <h3><?= $L("home_flow{$i}_title") ?></h3>
                    <p><?= $L("home_flow{$i}_text") ?></p>
                </li>
            <?php endfor; ?>
        </ol>
    </div>
</section>

<section class="band" id="persyaratan">
    <div class="wrap split">
        <div>
            <h2><?= $L('home_req_title') ?></h2>
            <p><?= $L('home_req_note') ?></p>
        </div>
        <ul class="req">
            <?php foreach ($requirements as [$key, $required]): ?>
                <li><?= $L($key) ?><?php if ( ! $required): ?> <small><?= $L('home_req_optional') ?></small><?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="band alt" id="faq">
    <div class="wrap split">
        <h2><?= $L('home_faq_title') ?></h2>
        <div class="faq">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <details>
                    <summary><?= $L("home_faq{$i}_q") ?></summary>
                    <p><?= $L("home_faq{$i}_a") ?></p>
                </details>
            <?php endfor; ?>
        </div>
    </div>
</section>

<?php if ( ! $logged_in): ?>
<section class="ajakan">
    <div class="wrap">
        <div>
            <h2><?= $L('home_cta_title') ?></h2>
            <p><?= $L('home_cta_text') ?></p>
        </div>
        <a href="<?= base_url('register') ?>" class="btn btn-primary"><?= $L('home_hero_cta') ?></a>
    </div>
</section>
<?php endif; ?>
</main>

<footer class="on-deep" id="kontak">
    <div class="wrap foot-grid">
        <div>
            <a href="<?= base_url() ?>" class="brand">
                <img src="<?= base_url('assets/images/logo_kota_bekasi.webp') ?>" alt="" width="44" height="44" loading="lazy">
                <span><b>SITLAKEB TKA</b><small><?= e($site['instansi'] ?? '') ?></small></span>
            </a>
            <p><?= $L('home_footer_tagline') ?></p>
        </div>
        <nav aria-label="<?= e($L('home_footer_nav')) ?>">
            <h2><?= $L('home_footer_nav') ?></h2>
            <ul class="foot-links">
                <li><a href="#tentang"><?= $L('home_nav_about') ?></a></li>
                <li><a href="#langkah"><?= $L('home_nav_flow') ?></a></li>
                <li><a href="#persyaratan"><?= $L('home_nav_requirements') ?></a></li>
                <li><a href="#faq"><?= $L('home_nav_faq') ?></a></li>
            </ul>
        </nav>
        <div class="contact">
            <h2><?= $L('home_contact_title') ?></h2>
            <p><?= $L('home_contact_text') ?></p>
            <dl>
                <?php foreach ($contacts as [$field, $label]): ?>
                    <?php if (empty($site[$field])) continue; ?>
                    <div>
                        <dt><?= $L($label) ?></dt>
                        <dd>
                            <?php if ($field === 'email'): ?>
                                <a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a>
                            <?php elseif ($field === 'telepon'): ?>
                                <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $site['telepon'])) ?>"><?= e($site['telepon']) ?></a>
                            <?php else: ?>
                                <?= e($site[$field]) ?>
                            <?php endif; ?>
                            <?php if ($field === 'alamat' && ! empty($site['maps_url']) && preg_match('#^https://#i', $site['maps_url'])): ?>
                                <br><a href="<?= e($site['maps_url']) ?>" target="_blank" rel="noopener noreferrer"><?= $L('home_contact_maps') ?></a>
                            <?php endif; ?>
                        </dd>
                    </div>
                <?php endforeach; ?>
            </dl>        </div>
    </div>
    <div class="wrap"><p class="foot-end">&copy; <?= date('Y') ?> <?= e($site['instansi'] ?? '') ?></p></div>
</footer>

<script>
// Menu ponsel: buka/tutup, dan tutup lagi setelah memilih tautan
(function () {
    var btn = document.getElementById('menuBtn');
    var links = document.getElementById('navLinks');
    function setOpen(open) {
        links.classList.toggle('open', open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    btn.addEventListener('click', function () { setOpen(!links.classList.contains('open')); });
    links.addEventListener('click', function (e) { if (e.target.closest('a')) setOpen(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
})();
</script>
</body>
</html>
