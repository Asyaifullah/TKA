<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| PROFIL & KONTAK INSTANSI (ditampilkan di halaman Beranda)
| -------------------------------------------------------------------------
| Sesuaikan dengan data resmi Dinas Tenaga Kerja Kota Bekasi.
| Nilai awal diambil dari footer aplikasi versi sebelumnya; mohon diverifikasi.
| Nilai yang dikosongkan ('') tidak akan ditampilkan di halaman.
*/
$config['site'] = [
    'instansi'     => 'Dinas Tenaga Kerja Kota Bekasi',
    'alamat'       => 'Jl. Rawa Tembaga I No. 1, Margajaya, Bekasi Selatan 17141',
    'telepon'      => '',
    'email'        => 'disnaker@kotabekasi.go.id',
    'jam_layanan'  => 'Senin – Jumat, 08.00 – 16.00 WIB',
    'website'      => 'www.kotabekasi.go.id',
    // Tautan Google Maps (opsional), mis. https://maps.app.goo.gl/xxxx
    'maps_url'     => '',
];
