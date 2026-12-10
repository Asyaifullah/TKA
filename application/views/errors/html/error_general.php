<?php
defined('BASEPATH') OR exit('No direct script access allowed');
// Halaman error bergaya sama dengan aplikasi (tanpa ketergantungan helper CI,
// karena halaman ini bisa tampil sebelum controller selesai dimuat).
$home = config_item('base_url') ?: '/';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo strip_tags($heading); ?> — SITLAKEB TKA</title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
        padding: 24px; background: #f6f8f7; color: #3d4b45;
        font: 15px/1.6 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
    }
    .box { width: 100%; max-width: 480px; background: #fff; border: 1px solid #dde5e1; border-radius: 12px; padding: 36px; }
    .brand { font-size: 13px; font-weight: 700; color: #087456; margin: 0 0 20px; }
    h1 { margin: 0 0 8px; font-size: 24px; line-height: 1.25; color: #14211c; }
    .msg p { margin: 0 0 8px; color: #6b7a73; }
    a.btn {
        display: inline-flex; align-items: center; height: 44px; margin-top: 20px; padding: 0 18px;
        border-radius: 8px; background: #087456; color: #fff; font-weight: 700; text-decoration: none;
    }
    a.btn:hover { background: #06583f; }
    a.btn:focus-visible { outline: 3px solid rgba(8,116,86,.35); outline-offset: 2px; }
</style>
</head>
<body>
    <main class="box">
        <p class="brand">SITLAKEB TKA</p>
        <h1><?php echo $heading; ?></h1>
        <div class="msg"><?php echo $message; ?></div>
        <a class="btn" href="<?php echo htmlspecialchars($home, ENT_QUOTES, 'UTF-8'); ?>">Kembali ke Beranda</a>
    </main>
</body>
</html>
