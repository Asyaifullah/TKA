<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// -------------------------------------------------------------------------
// Rute khusus. Rute lain mengikuti pola standar CodeIgniter:
//   /{controller}/{method}/{param}  contoh: /user/detail/12
// -------------------------------------------------------------------------
$route['default_controller']   = 'home';   // Beranda publik (company profile)
$route['404_override']         = '';
$route['translate_uri_dashes'] = FALSE;

// Alias URL yang mudah diingat
$route['beranda']     = 'home/index';
$route['login']       = 'auth/login';
$route['do-login']    = 'auth/do_login';
$route['register']    = 'auth/register';
$route['do-register'] = 'auth/do_register';
$route['logout']      = 'auth/logout';
$route['dashboard']   = 'dashboard/index';
$route['approval']    = 'approval/index';

// Ganti bahasa: /lang/switch/indonesian | /lang/switch/english
$route['lang/switch/(:any)'] = 'language/switch_lang/$1';

// Berkas unggahan SELALU lewat controller Files (cek login & hak akses).
// URL resmi: /berkas/{id_tka}/{nama_file}. "berkas" bukan folder fisik, jadi
// di Apache request pasti sampai ke controller; folder uploads/ sendiri
// ditolak total oleh uploads/.htaccess. /uploads/... tetap dilayani untuk
// tautan lama di Vercel (tanpa .htaccess).
// Halaman publik cek keaslian surat (dari QR di surat PDF)
$route['verifikasi/(:any)'] = 'verifikasi/index/$1';

$route['berkas/(.+)']  = 'files/serve';
$route['uploads/(.+)'] = 'files/serve';

// Ekspor admin (nama method diawali huruf kecil)
$route['admin/export_tka_xlsx']        = 'admin/export_tka_xlsx';
$route['admin/export_perusahaan_xlsx'] = 'admin/export_perusahaan_xlsx';
