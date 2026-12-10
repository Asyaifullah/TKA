<?php
/**
 * Beranda publik (company profile) — dimuat oleh Home::index().
 *
 * Variabel: $site (array kontak dari config/site.php), $logged_in (bool),
 *           $stats (array angka agregat: perusahaan, diproses, selesai).
 * Teks: application/language/{bahasa}/home_lang.php
 *
 * Arah desain: halaman layanan publik yang tenang dan lugas. Satu elemen
 * yang menonjol, yaitu rantai persetujuan di hero (hal paling khas dari
 * layanan ini); sisanya rata kiri, datar, dipisah garis tipis.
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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
/* ========================================================
   1. TOKEN & DASAR
   ======================================================== */
:root{
    --green:#087456;      /* warna identitas aplikasi: tombol utama & penanda */
    --green-dark:#06583f;
    --ink:#14211c;        /* teks utama, gelap kehijauan */
    --body:#3d4b45;       /* teks paragraf */
    --muted:#6b7a73;
    --line:#dde5e1;
    --paper:#f6f8f7;      /* latar bagian selang-seling */
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth;scroll-padding-top:76px}
body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:var(--body);background:#fff;line-height:1.65;font-size:16px;-webkit-font-smoothing:antialiased}
h1,h2,h3{color:var(--ink);line-height:1.2;letter-spacing:-.015em}
a{color:inherit}
.wrap{width:100%;max-width:1120px;margin:0 auto;padding:0 24px}
.band{padding:80px 0}
.band.alt{background:var(--paper);border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
h2{font-size:clamp(24px,2.6vw,30px);font-weight:700;margin-bottom:12px}

.btn{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 20px;border-radius:8px;font-family:inherit;font-weight:600;font-size:15px;line-height:1;text-decoration:none;border:1.5px solid transparent;transition:background-color .15s,border-color .15s,color .15s}
.btn-primary{background:var(--green);color:#fff}
.btn-primary:hover{background:var(--green-dark)}
.btn-secondary{border-color:var(--line);color:var(--ink);background:#fff}
.btn-secondary:hover{border-color:var(--green);color:var(--green)}
a:focus-visible,.btn:focus-visible,button:focus-visible,summary:focus-visible{outline:3px solid rgba(8,116,86,.4);outline-offset:2px}

/* ========================================================
   2. NAVBAR
   ======================================================== */
.nav{position:sticky;top:0;z-index:50;background:#fff;border-bottom:1px solid var(--line)}
.nav-inner{display:flex;align-items:center;justify-content:space-between;height:68px;gap:20px}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none}
.brand img{width:36px;height:36px;object-fit:contain}
.brand b{display:block;font-size:16px;font-weight:800;color:var(--ink);white-space:nowrap}
.brand small{display:block;font-size:12px;color:var(--muted);line-height:1.2;white-space:nowrap}
.nav-links{display:flex;gap:24px;list-style:none}
.nav-links a{font-size:15px;font-weight:500;text-decoration:none;color:var(--body)}
.nav-links a:hover{color:var(--green)}
.nav-actions{display:flex;align-items:center;gap:10px}
.lang{display:flex;font-size:13px;font-weight:600}
.lang a{padding:6px 8px;text-decoration:none;color:var(--muted);border-radius:6px}
.lang a.active{color:var(--ink);background:var(--paper)}
.menu-btn{display:none;width:44px;height:44px;border:1px solid var(--line);border-radius:8px;background:#fff;cursor:pointer}
.menu-btn span,.menu-btn span::before,.menu-btn span::after{display:block;width:18px;height:2px;background:var(--ink);margin:0 auto;position:relative;transition:transform .2s}
.menu-btn span::before,.menu-btn span::after{content:"";position:absolute;left:0}
.menu-btn span::before{top:-6px}
.menu-btn span::after{top:6px}
.menu-btn[aria-expanded="true"] span{background:transparent}
.menu-btn[aria-expanded="true"] span::before{transform:translateY(6px) rotate(45deg)}
.menu-btn[aria-expanded="true"] span::after{transform:translateY(-6px) rotate(-45deg)}
.mobile-only{display:none}

/* ========================================================
   3. HERO — kiri: ajakan; kanan: rantai persetujuan
   ======================================================== */
.hero{padding:72px 0 80px}
.hero-grid{display:grid;grid-template-columns:1.1fr .9fr;gap:64px;align-items:start}
.hero h1{font-size:clamp(32px,4.2vw,48px);font-weight:800;letter-spacing:-.025em;margin-bottom:20px;max-width:16ch}
.hero .lead{font-size:18px;max-width:52ch;margin-bottom:32px}
.hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:48px}
.stats{display:flex;gap:40px;padding-top:24px;border-top:1px solid var(--line)}
.stats div{display:flex;flex-direction:column}
.stats b{font-size:28px;font-weight:800;color:var(--ink);font-variant-numeric:tabular-nums;line-height:1.2}
.stats span{font-size:14px;color:var(--muted)}
.stats-caption{font-size:13px;color:var(--muted);margin-top:12px}

/* Rantai persetujuan: satu-satunya elemen yang diangkat dengan bayangan */
.chain{border:1px solid var(--line);border-radius:12px;padding:28px 28px 24px;background:#fff;box-shadow:0 12px 32px rgba(20,33,28,.07)}
.chain h2{font-size:15px;font-weight:600;color:var(--muted);letter-spacing:0;margin-bottom:16px}
.chain ol{list-style:none;position:relative}
.chain ol::before{content:"";position:absolute;left:15px;top:20px;bottom:20px;width:2px;background:var(--line)}
.chain li{position:relative;display:flex;align-items:center;gap:16px;padding:10px 0;font-weight:600;color:var(--ink)}
.chain li i{flex:none;width:32px;height:32px;border-radius:50%;display:grid;place-items:center;font-style:normal;font-size:13px;font-weight:700;background:#fff;border:2px solid var(--green);color:var(--green);position:relative;z-index:1}
.chain li.done i{background:var(--green);color:#fff}
.chain li.done{color:var(--green)}
.chain p{font-size:14px;color:var(--muted);margin-top:14px;padding-top:16px;border-top:1px solid var(--line)}

/* ========================================================
   4. TENTANG & FITUR
   ======================================================== */
.split{display:grid;grid-template-columns:.85fr 1.15fr;gap:64px;align-items:start}
.split p + p{margin-top:14px}
.sub-title{font-size:18px;margin-bottom:8px}
.features{display:grid;grid-template-columns:1fr 1fr;gap:0 40px}
.features div{padding:18px 0;border-top:1px solid var(--line)}
.features h3{font-size:16px;font-weight:700;margin-bottom:4px}
.features p{font-size:15px}

/* ========================================================
   5. LANGKAH (memang berurutan, jadi pakai nomor)
   ======================================================== */
.steps{list-style:none;display:grid;grid-template-columns:repeat(5,1fr);gap:28px;margin-top:36px;counter-reset:s}
.steps li{counter-increment:s;padding-top:16px;border-top:2px solid var(--line)}
.steps li::before{content:counter(s);display:block;font-size:32px;font-weight:800;color:var(--green);line-height:1;margin-bottom:12px;font-variant-numeric:tabular-nums}
.steps h3{font-size:16px;font-weight:700;margin-bottom:6px}
.steps p{font-size:15px}

/* ========================================================
   6. PERSYARATAN
   ======================================================== */
.req{list-style:none;columns:2;column-gap:40px}
.req li{break-inside:avoid;display:flex;justify-content:space-between;gap:12px;padding:13px 0;border-bottom:1px solid var(--line);color:var(--ink);font-weight:500}
.req li small{color:var(--muted);font-weight:500;white-space:nowrap}
.req-note{font-size:15px;margin-top:10px}

/* ========================================================
   7. FAQ
   ======================================================== */
.faq details{border-bottom:1px solid var(--line)}
.faq details:first-child{border-top:1px solid var(--line)}
.faq summary{list-style:none;cursor:pointer;padding:18px 36px 18px 0;font-weight:600;color:var(--ink);position:relative}
.faq summary::-webkit-details-marker{display:none}
.faq summary::after{content:"";position:absolute;right:6px;top:50%;width:9px;height:9px;border-right:2px solid var(--green);border-bottom:2px solid var(--green);transform:translateY(-70%) rotate(45deg);transition:transform .2s}
.faq details[open] summary::after{transform:translateY(-30%) rotate(-135deg)}
.faq details p{padding:0 0 20px;max-width:65ch}

/* ========================================================
   8. KONTAK & FOOTER
   ======================================================== */
.contact dl{display:grid;grid-template-columns:repeat(2,1fr);gap:20px 40px}
.contact dt{font-size:14px;color:var(--muted)}
.contact dd{color:var(--ink);font-weight:600}
.contact dd a{color:var(--green)}
footer{background:var(--ink);color:#b9c6c0;padding:28px 0;font-size:14px}
.footer-inner{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap}

/* ========================================================
   9. RESPONSIF
   ======================================================== */
@media (max-width:1080px){
    .brand small{display:none}
    .nav-links{gap:18px}
}
@media (max-width:960px){
    .band{padding:60px 0}
    .menu-btn{display:block}
    .nav-links{display:none;position:absolute;top:68px;left:0;right:0;background:#fff;flex-direction:column;gap:0;padding:4px 24px 20px;border-bottom:1px solid var(--line)}
    .nav-links.open{display:flex}
    .nav-links a{display:block;padding:13px 0;border-bottom:1px solid var(--line)}
    .hero{padding:48px 0 56px}
    .hero-grid,.split{grid-template-columns:1fr;gap:40px}
    .steps{grid-template-columns:1fr 1fr}
}
@media (max-width:600px){
    .wrap{padding:0 18px}
    .nav-actions .btn{display:none}
    .mobile-only{display:block}
    .nav-links li.mobile-only a.btn{display:flex;width:100%;margin-top:12px;padding:0 20px}
    .nav-links li.mobile-only a.btn-primary{color:#fff;border-color:var(--green)}
    .nav-links li.mobile-only a.btn-secondary{color:var(--ink);border:1.5px solid var(--line)}
    .hero-actions .btn{flex:1 1 100%}
    .stats{gap:24px;flex-wrap:wrap}
    .features,.contact dl{grid-template-columns:1fr}
    .steps{grid-template-columns:1fr}
    .req{columns:1}
}
@media (prefers-reduced-motion:reduce){
    html{scroll-behavior:auto}
    *{transition:none!important}
}
</style>
</head>
<body>

<header class="nav">
    <div class="wrap nav-inner">
        <a href="<?= base_url() ?>" class="brand">
            <img src="<?= base_url('assets/images/logo_kota_bekasi.png') ?>" alt="Logo Kota Bekasi" width="36" height="36">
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
            <div class="lang" aria-label="Bahasa / Language">
                <a href="<?= lang_url('indonesian') ?>" class="<?= current_lang() == 'indonesian' ? 'active' : '' ?>" lang="id">ID</a>
                <a href="<?= lang_url('english') ?>" class="<?= current_lang() == 'english' ? 'active' : '' ?>" lang="en">EN</a>
            </div>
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

<main>
<section class="hero">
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

            <!-- Angka agregat asli dari database, tanpa data pribadi -->
            <div class="stats">
                <div><b><?= $fmt($stats['perusahaan']) ?></b><span><?= $L('home_stat_companies') ?></span></div>
                <div><b><?= $fmt($stats['diproses']) ?></b><span><?= $L('home_stat_process') ?></span></div>
                <div><b><?= $fmt($stats['selesai']) ?></b><span><?= $L('home_stat_done') ?></span></div>
            </div>
            <p class="stats-caption"><?= $L('home_stats_caption') ?></p>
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

<section class="band alt" id="tentang">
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

<section class="band" id="langkah">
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

<section class="band alt" id="persyaratan">
    <div class="wrap split">
        <div>
            <h2><?= $L('home_req_title') ?></h2>
            <p class="req-note"><?= $L('home_req_note') ?></p>
        </div>
        <ul class="req">
            <?php foreach ($requirements as [$key, $required]): ?>
                <li><?= $L($key) ?><?php if ( ! $required): ?> <small><?= $L('home_req_optional') ?></small><?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="band" id="faq">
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

<section class="band alt contact" id="kontak">
    <div class="wrap split">
        <div>
            <h2><?= $L('home_contact_title') ?></h2>
            <p><?= $L('home_contact_text') ?></p>
        </div>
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
                            <br><a href="<?= e($site['maps_url']) ?>" target="_blank" rel="noopener noreferrer" style="font-size:14px;font-weight:500"><?= $L('home_contact_maps') ?></a>
                        <?php endif; ?>
                    </dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </div>
</section>
</main>

<footer>
    <div class="wrap footer-inner">
        <span>SITLAKEB TKA, <?= $L('home_footer_tagline') ?></span>
        <span>&copy; <?= date('Y') ?> <?= e($site['instansi'] ?? '') ?></span>
    </div>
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
