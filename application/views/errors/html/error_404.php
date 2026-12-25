<?php
defined('BASEPATH') OR exit('No direct script access allowed');
// Halaman error bergaya sama dengan aplikasi (tanpa ketergantungan helper CI,
// karena halaman ini bisa tampil sebelum controller selesai dimuat).
$home = config_item('base_url') ?: '/';
// Pesan bawaan CodeIgniter berbahasa Inggris
if ($heading === '404 Page Not Found') {
    $heading = 'Halaman tidak ditemukan';
    $message = '<p>Alamat yang Anda buka tidak ada atau sudah dipindahkan. Periksa kembali tautannya, atau mulai lagi dari Beranda.</p>';
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo strip_tags($heading); ?> - SITLAKEB TKA</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: #f5f7f6; color: #3d4b45; font: 16px/1.6 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif; }
    .brand { background: #0e2b22; color: #fff; padding: 20px 32px; margin: 0; font-size: 17px; font-weight: 700; }
    .brand span { display: block; color: #c9d8d2; font-size: 14px; font-weight: 400; }
    main { width: 100%; max-width: 640px; margin: auto; padding: 48px 32px 96px; }
    h1 { margin: 0 0 12px; font-size: 34px; line-height: 1.2; letter-spacing: -.02em; color: #14211c; }
    .msg p { margin: 0 0 8px; }
    a.btn { display: inline-flex; align-items: center; min-height: 48px; margin-top: 24px; padding: 0 22px; border-radius: 8px; background: #087456; color: #fff; font-weight: 600; text-decoration: none; }
    a.btn:hover { background: #06583f; }
    a.btn:focus-visible { outline: 3px solid #2f8f73; outline-offset: 2px; }
    @media (max-width: 480px) { .brand { padding: 16px 20px; } main { padding: 40px 20px 72px; } h1 { font-size: 28px; } }
</style>
</head>
<body>
    <p class="brand">SITLAKEB TKA<span>Dinas Tenaga Kerja Kota Bekasi</span></p>
    <main>
        <h1><?php echo $heading; ?></h1>
        <div class="msg"><?php echo $message; ?></div>
        <a class="btn" href="<?php echo htmlspecialchars($home, ENT_QUOTES, 'UTF-8'); ?>">Kembali ke Beranda</a>
    </main>
</body>
</html>
