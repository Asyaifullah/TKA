<!DOCTYPE html>
<html lang="<?= current_lang() == 'indonesian' ? 'id' : 'en' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<meta name="description" content="<?= e($this->lang->line('auth_register_desc')) ?>">
<title><?= $this->lang->line('auth_register_title') ?></title>

<link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">
<link rel="preload" as="image" href="<?= base_url('assets/images/bg-pemerintahan2-kecil.webp') ?>" media="(max-width: 960px)">
<link rel="preload" as="image" href="<?= base_url('assets/images/bg-pemerintahan2.webp') ?>" media="(min-width: 960.1px)">
<?php $this->load->view('partials/aset_eksternal', ['ikon' => TRUE]); ?>

<style>
/* ========================================================
   1. RESET & BASE STYLES
   ======================================================== */
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:'Inter',sans-serif;
    min-height:100vh;
    background:#f6f8f7;
    overflow-x: hidden;
}

/* ========================================================
   2. LAYOUT CONTAINER (RESPONSIVE FLEXBOX)
   ======================================================== */
.register-page{
    width:100%;
    min-height:100vh;
    position:relative;

    background:
    linear-gradient(
        to right,
        rgba(255,255,255,.65) 35%, 
        rgba(255,255,255,.85) 100%
    ),
    url("<?= base_url('assets/images/bg-pemerintahan2.webp') ?>");

    background-size:cover;
    background-position:center;
    background-repeat:no-repeat;

    display:flex;
    flex-direction: row;
    align-items:center;
    justify-content:center;
    gap:60px;

    padding:40px 5%;
}

.register-page::before{
    content:"";
    position:absolute;
    inset:0;
    background:
        radial-gradient(circle at 14% 10%, rgba(8,116,86,.05), transparent 30%),
        radial-gradient(circle at 88% 88%, rgba(8,116,86,.08), transparent 32%);
    pointer-events:none;
}

/* ========================================================
   3. LEFT SECTION (BRAND & FEATURES)
   ======================================================== */
.left-section{
    width:100%;
    max-width:700px;
    position:relative;
    z-index:2;

    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    text-align:center;
    flex: 1 1 0%;
}

.logo-box img{
    width:180px;
    height:180px;
    object-fit:contain;
    margin-bottom:18px;
}

.brand-title{
    font-size:46px;
    font-weight:800;
    color:#14211c;
    letter-spacing:-1.5px;
    margin-bottom:12px;
}

.brand-title span{
    color:#087456;
}

.brand-subtitle{
    color:#111827;
    font-size:20px;
    line-height:1.6;
    margin-bottom:45px;
    font-weight:700;
}

/* Fitur Barisan Horizontal Moderen */
.feature-grid{
    display:flex;
    flex-direction:row;
    justify-content:center;
    align-items:flex-start;
    gap:24px;
    width:100%;
}

.feature-card{
    flex:1;
    max-width:150px;
    display:flex;
    flex-direction:column;
    align-items:center;
    text-align:center;
}

.feature-card i{
    width:48px;
    height:48px;

    display:flex;
    align-items:center;
    justify-content:center;

    background:#ffffff;
    color:#087456;
    border-radius:14px;
    font-size:20px;
    margin-bottom:12px;
    border:1px solid rgba(8,116,86,.12);
    box-shadow: 0 4px 12px rgba(0,0,0,0.04);
}

.feature-card p{
    color:#14211c;
    font-size:13px;
    line-height:1.4;
    font-weight:700;
}

/* ========================================================
   4. RIGHT SECTION (WHITE REGISTER CARD)
   ======================================================== */
.right-section{
    position:relative;
    z-index:2;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:20px;
    flex: 1 1 0%;
    max-width: 520px;
}

.register-card{
    width:100%;
    max-height:85vh;
    overflow-y:auto;

    background:#ffffff;
    border:1px solid #ffffff;
    border-radius:32px;

    padding:40px 35px;
    box-shadow:0 30px 60px rgba(15,23,42,.12);
}

.register-card::-webkit-scrollbar{
    width:6px;
}

.register-card::-webkit-scrollbar-track{
    background:transparent;
}

.register-card::-webkit-scrollbar-thumb{
    background:rgba(8,116,86,.25);
    border-radius:999px;
}

.form-title{
    margin-bottom:20px;
}

.form-title h2{
    color:#14211c;
    font-size:26px;
    font-weight:800;
    margin-bottom:6px;
}

.form-title p{
    color:#6b7a73;
    font-size:14px;
}

.alert-box{
    display:flex;
    align-items:center;
    gap:10px;
    border-radius:12px;
    padding:12px 14px;
    margin-bottom:18px;
    font-size:13px;
}

.alert-box i{
    font-size:13px;
    flex-shrink:0;
}

.alert-err{
    background:#fff1f2;
    border:1px solid #fecdd3;
    color:#9f1239;
}

.alert-success{
    background:#ecfdf5;
    border:1px solid #a7f3d0;
    color:#065f46;
}

.section-title{
    font-size:11px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:#6b7a73;
    margin:24px 0 12px;
    display:flex;
    align-items:center;
    gap:8px;
}

.section-title::after{
    content:"";
    flex:1;
    height:1px;
    background:rgba(148,163,184,.25);
}

.section-title:first-of-type{
    margin-top:0;
}

.field{
    margin-bottom:16px;
}

.field label{
    display:block;
    font-size:13px;
    font-weight:700;
    color:#14211c;
    margin-bottom:7px;
}

.field label .req{
    color:#f43f5e;
    margin-left:2px;
}

.input-wrap{
    position:relative;
}

.input-icon{
    position:absolute;
    left:15px;
    top:50%;
    transform:translateY(-50%);
    color:#8e9b95;
    font-size:14px;
    pointer-events:none;
}

.input-icon.top{
    top:14px;
    transform:none;
}

.form-input{
    width:100%;
    height:44px;
    border:1px solid #dde5e1;
    border-radius:12px;
    background:#f6f8f7;
    padding:0 44px;
    font-size:14px;
    color:#14211c;
    outline:none;
    font-family:'Inter',sans-serif;
    transition:.2s ease;
}

.form-input:focus{
    background:#fff;
    border-color:#087456;
    box-shadow:0 0 0 4px rgba(8,116,86,.12);
}

textarea.form-input{
    height:auto;
    min-height:78px;
    resize:vertical;
    padding-top:12px;
}

select.form-input{
    cursor:pointer;
}

.toggle-btn{
    position:absolute;
    right:14px;
    top:50%;
    transform:translateY(-50%);
    border:none;
    background:transparent;
    color:#8e9b95;
    cursor:pointer;
    padding:5px;
}

.hint{
    font-size:12px;
    color:#6b7a73;
    margin-top:5px;
    display:flex;
    align-items:flex-start;
    gap:5px;
}

.hint i{
    font-size:11px;
    margin-top:2px;
    flex-shrink:0;
}

.btn-submit{
    width:100%;
    height:48px;
    border:none;
    border-radius:12px;
    background:linear-gradient(135deg,#087456,#0f5f49);
    color:white;
    font-size:15px;
    font-weight:800;
    cursor:pointer;
    font-family:'Inter',sans-serif;
    margin-top:10px;
    box-shadow:0 10px 20px rgba(8,116,86,.2);
    transition:.2s ease;
}

.btn-submit:hover{
    transform:translateY(-1px);
    box-shadow:0 14px 26px rgba(8,116,86,.28);
}

.form-footer{
    text-align:center;
    margin-top:20px;
    font-size:13px;
    color:#6b7a73;
}

.form-footer a{
    color:#087456;
    text-decoration:none;
    font-weight:800;
}

.form-footer a:hover{
    text-decoration:underline;
}

.access-info {
    text-align:center;
    font-size:12px;
    color:#3d4b45;
    line-height:1.5;
    background: rgba(255, 255, 255, 0.75);
    padding: 8px 16px;
    border-radius: 20px;
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255,255,255,0.6);
}

/* ========================================================
   5. BREAKPOINTS MEDIA QUERIES (BREAKDOWN RESPONSIVE)
   ======================================================== */

@media(max-width:1200px){
    .register-page{
        gap:40px;
    }
    .brand-title{
        font-size:40px;
    }
    .brand-subtitle{
        font-size:17px;
    }
    .logo-box img{
        width:150px;
        height:150px;
    }
    .feature-grid{
        gap: 16px;
    }
}

@media(max-width:992px){
    body{
        overflow-y:auto;
    }
    .register-page{
        flex-direction:column;
        justify-content:flex-start;
        gap:40px;
        padding:60px 24px;
        background:
        linear-gradient(
            rgba(255,255,255,.80),
            rgba(255,255,255,.90)
        ),
        url("<?= base_url('assets/images/bg-pemerintahan2-kecil.webp') ?>");
    }
    .left-section{
        max-width:100%;
        flex: none;
    }
    .feature-grid {
        flex-wrap: wrap;
        justify-content: center;
        gap: 20px;
    }
    .right-section{
        width:100%;
        max-width:520px;
        flex: none;
    }
    .register-card{
        max-height: none; /* Hilangkan scroll area jika di tablet/HP */
    }
}

@media(max-width:600px){
    .register-page {
        padding: 40px 16px;
        gap: 30px;
    }
    .brand-title{
        font-size:32px;
        letter-spacing: -1px;
    }
    .brand-subtitle{
        font-size:15px;
        margin-bottom:30px;
    }
    .feature-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
        max-width: 340px;
    }
    .feature-card {
        max-width: 100%;
    }
    .register-card{
        padding:35px 20px;
        border-radius:24px;
    }
}

@media(max-width:400px){
    .logo-box img{
        width:110px;
        height:110px;
    }
    .brand-title{
        font-size:28px;
    }
    .feature-card p {
        font-size: 11px;
    }
    .form-title h2 {
        font-size: 22px;
    }
}
</style>
<!-- Design system: dimuat terakhir agar menyeragamkan tampilan -->
<link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/auth.css') ?>">
</head>

<body>
<a href="<?= base_url() ?>" class="back-home">
    <i class="fas fa-arrow-left"></i> <?= $this->lang->line('home_back_home') ?>
</a>

<div class="register-page" role="main">

    <section class="left-section">
        <div class="logo-box">
            <a href="<?= base_url() ?>"><img src="<?= base_url('assets/images/logo_kota_bekasi.webp') ?>" alt="Logo Kota Bekasi"></a>
        </div>

        <h1 class="brand-title">
            <?= $this->lang->line('auth_brand_name') ?>
        </h1>

        <p class="brand-subtitle">
            <?= $this->lang->line('auth_brand_subtitle') ?><br>
            <?= $this->lang->line('auth_brand_agency') ?>
        </p>

        <div class="feature-grid">
            <div class="feature-card">
                <i class="fas fa-file-alt"></i>
                <p><?= $this->lang->line('auth_feature_1') ?></p>
            </div>

            <div class="feature-card">
                <i class="fas fa-tasks"></i>
                <p><?= $this->lang->line('auth_feature_2') ?></p>
            </div>

            <div class="feature-card">
                <i class="fas fa-bell"></i>
                <p><?= $this->lang->line('auth_feature_3') ?></p>
            </div>

            <div class="feature-card">
                <i class="fas fa-download"></i>
                <p><?= $this->lang->line('auth_feature_4') ?></p>
            </div>
        </div>
    </section>

    <section class="right-section">
        <!-- Language Switcher -->
        <div class="lang-switcher">
            <a href="<?= lang_url('indonesian') ?>" class="<?= current_lang() == 'indonesian' ? 'active' : '' ?>">
                <i class="fas fa-globe"></i> <?= $this->lang->line('lang_indonesian') ?>
            </a>
            <a href="<?= lang_url('english') ?>" class="<?= current_lang() == 'english' ? 'active' : '' ?>">
                <i class="fas fa-globe"></i> <?= $this->lang->line('lang_english') ?>
            </a>
        </div>

        <div class="register-card">

            <div class="form-title">
                <h2><?= $this->lang->line('auth_register_heading') ?></h2>
                <p><?= $this->lang->line('auth_register_subtitle') ?></p>
            </div>

            <?php if($this->session->flashdata('error')): ?>
                <div class="alert-box alert-err">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $this->session->flashdata('error') ?>
                </div>
            <?php endif; ?>

            <?php if($this->session->flashdata('success')): ?>
                <div class="alert-box alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= $this->session->flashdata('success') ?>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('auth/do_register') ?>" method="post">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>"
                       value="<?= $this->security->get_csrf_hash(); ?>">

                <div class="section-title"><?= $this->lang->line('auth_company_data') ?></div>

                <div class="field">
                    <label for="perusahaan"><?= $this->lang->line('auth_company_name') ?> <span class="req">*</span></label>
                    <div class="input-wrap">
                        <i class="fas fa-building input-icon"></i>
                        <input type="text" id="perusahaan" name="perusahaan" class="form-input"
                               placeholder="<?= $this->lang->line('auth_company_placeholder') ?>"
                               value="<?= set_value('perusahaan') ?>" required>
                    </div>
                </div>

                <div class="field">
                    <label for="nama"><?= $this->lang->line('auth_pic_name') ?> <span class="req">*</span></label>
                    <div class="input-wrap">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="nama" name="nama" class="form-input"
                               placeholder="<?= $this->lang->line('auth_pic_placeholder') ?>"
                               value="<?= set_value('nama') ?>" required>
                    </div>
                </div>

                <div class="field">
                    <label for="no_hp"><?= $this->lang->line('auth_phone_label') ?> <span class="req">*</span></label>
                    <div class="input-wrap">
                        <i class="fas fa-phone input-icon"></i>
                        <input type="tel" id="no_hp" name="no_hp" class="form-input"
                               placeholder="081234567890"
                               value="<?= set_value('no_hp') ?>"
                               pattern="[0-9]+"
                               maxlength="13"
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                               required>
                    </div>
                    <div class="hint">
                        <i class="fas fa-circle-info"></i>
                        <?= $this->lang->line('auth_phone_hint') ?>
                    </div>
                </div>

                <div class="field">
                    <label for="alamat"><?= $this->lang->line('auth_address_label') ?> <span class="req">*</span></label>
                    <div class="input-wrap">
                        <i class="fas fa-map-marker-alt input-icon top"></i>
                        <textarea id="alamat" name="alamat" class="form-input"
                                  placeholder="<?= $this->lang->line('auth_address_placeholder') ?>"
                                  required><?= set_value('alamat') ?></textarea>
                    </div>
                </div>

                <div class="section-title"><?= $this->lang->line('auth_account_login') ?></div>

                <div class="field">
                    <label for="email"><?= $this->lang->line('auth_company_email') ?> <span class="req">*</span></label>
                    <div class="input-wrap">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email" class="form-input"
                               placeholder="<?= $this->lang->line('auth_company_email_placeholder') ?>"
                               value="<?= set_value('email') ?>" required autocomplete="email">
                    </div>
                </div>

                <div class="field">
                    <label for="password"><?= $this->lang->line('auth_password') ?> <span class="req">*</span></label>
                    <div class="input-wrap">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="password" name="password" class="form-input"
                               placeholder="<?= $this->lang->line('auth_password_min') ?>"
                               required style="padding-right:44px;">
                        <button type="button" class="toggle-btn" onclick="togglePass('password', this)" aria-label="<?= $this->lang->line('auth_show_password') ?>">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                    <div class="hint">
                        <i class="fas fa-circle-info"></i>
                        <?= $this->lang->line('auth_password_hint') ?>
                    </div>
                </div>

                <div class="section-title"><?= $this->lang->line('auth_account_security') ?></div>

                <div class="field">
                    <label for="security_question"><?= $this->lang->line('auth_security_question') ?> <span class="req">*</span></label>
                    <div class="input-wrap">
                        <i class="fas fa-shield-halved input-icon"></i>
                        <select id="security_question" name="security_question" class="form-input" required>
                            <option value=""><?= $this->lang->line('auth_select_question') ?></option>
                            <option value="Siapa nama ibu kandung Anda?"><?= $this->lang->line('auth_sq_mother') ?></option>
                            <option value="Siapa nama hewan peliharaan pertama Anda?"><?= $this->lang->line('auth_sq_pet') ?></option>
                            <option value="Apa nama sekolah dasar Anda?"><?= $this->lang->line('auth_sq_school') ?></option>
                            <option value="Di kota mana Anda lahir?"><?= $this->lang->line('auth_sq_city') ?></option>
                            <option value="Apa makanan favorit Anda?"><?= $this->lang->line('auth_sq_food') ?></option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="security_answer"><?= $this->lang->line('auth_security_answer') ?> <span class="req">*</span></label>
                    <div class="input-wrap">
                        <i class="fas fa-key input-icon"></i>
                        <input type="text" id="security_answer" name="security_answer" class="form-input"
                               placeholder="<?= $this->lang->line('auth_security_answer_placeholder') ?>" required>
                    </div>
                    <div class="hint">
                        <i class="fas fa-circle-info"></i>
                        <?= $this->lang->line('auth_security_hint') ?>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-user-plus" style="font-size:13px; margin-right:8px;"></i>
                    <?= $this->lang->line('auth_btn_register') ?>
                </button>
            </form>

            <div class="form-footer">
                <?= $this->lang->line('auth_has_account') ?> <a href="<?= base_url('auth/login') ?>"><?= $this->lang->line('auth_login_link') ?></a>
            </div>

        </div>

    </section>

</div>

<script>
// Fungsi Show/Hide Password
function togglePass(id, btn){
    const input = document.getElementById(id);
    const icon = btn.querySelector('i');

    if(input.type === 'password'){
        input.type = 'text';
        icon.classList.replace('fa-eye','fa-eye-slash');
    }else{
        input.type = 'password';
        icon.classList.replace('fa-eye-slash','fa-eye');
    }
}

// Fungsi Update Jam & Tanggal Digital Real-time
function updateAccessInfo(){
    const now = new Date();

    const dateOptions = {
        day: '2-digit',
        month: 'long',
        year: 'numeric'
    };

    const dayOptions = {
        weekday: 'long'
    };

    const timeOptions = {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
    };

    const locale = '<?= current_lang() == "english" ? "en-US" : "id-ID" ?>';

    const dateText = now.toLocaleDateString(locale, dateOptions);
    const dayText = now.toLocaleDateString(locale, dayOptions);
    const timeText = now.toLocaleTimeString(locale, timeOptions);

    const dateEl = document.getElementById('current-date');
    const timeEl = document.getElementById('current-time');
    if(dateEl) dateEl.innerHTML = dayText + ', ' + dateText;
    if(timeEl) timeEl.innerHTML = timeText + ' <?= $this->lang->line("auth_wib") ?>';
}

// Eksekusi fungsi waktu
updateAccessInfo();
setInterval(updateAccessInfo, 1000);
</script>

</body>
</html>