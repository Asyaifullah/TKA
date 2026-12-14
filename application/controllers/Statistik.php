<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Statistik — ringkasan TKA untuk pimpinan dan petugas.
 *
 *     /statistik          halaman grafik & tabel (filter tahun, cakupan)
 *     /statistik/pdf      versi cetak (PDF A4) untuk laporan pimpinan
 *
 * Hanya angka agregat: tidak ada nama TKA, paspor, atau dokumen.
 * Akses: admin, operator, dan pejabat approval (kasi, kabid, sekdis, kadis).
 */
class Statistik extends MY_Controller {

    const ROLES = ['admin', 'operator', 'kasi', 'kabid', 'sekdis', 'kadis'];

    public function __construct() {
        parent::__construct();
        $this->require_role(self::ROLES);
        $this->load->model('Statistik_model');
    }

    public function index() {
        $data = $this->kumpulkan();
        $role = (string) $this->session->userdata('role');
        $data['sidebar'] = in_array($role, ['admin', 'operator'], TRUE) ? $role . '/sidebar' : 'approval/sidebar';
        $data['role']    = $role;
        $this->load->view('statistik/index', $data);
    }

    public function pdf() {
        $data = $this->kumpulkan();
        $this->audit('CETAK_STATISTIK', NULL, NULL, 'Cetak statistik TKA ' . ($data['tahun'] ?: 'semua tahun') . ', cakupan ' . $data['cakupan']);
        $this->load->library('pdf_generator');
        $html = $this->load->view('statistik/pdf', $data, TRUE);
        $this->pdf_generator->generate_from_html($html, 'Statistik_TKA_' . ($data['tahun'] ?: 'Semua') . '.pdf', 'portrait');
    }

    private function kumpulkan() {
        $tahun   = (int) $this->input->get('tahun');
        $tahun   = ($tahun >= 2000 && $tahun <= 2100) ? $tahun : NULL;
        $cakupan = $this->input->get('cakupan') === 'semua' ? 'semua' : 'aktif';

        $m = $this->Statistik_model->filter($tahun, $cakupan);
        return [
            'tahun'         => $tahun,
            'cakupan'       => $cakupan,
            'daftar_tahun'  => $m->daftar_tahun(),
            'siklus'        => fitur_aktif('siklus'),
            'ringkasan'     => $m->ringkasan(),
            'per_tahun'     => $m->per_tahun(),
            'negara'        => $m->per_kolom('negara_asal', 10),
            'bidang'        => $m->per_kolom('bidang_usaha', 10),
            'lokasi'        => $m->per_kolom('lokasi_kerja', 10),
            'jabatan'       => $m->per_kolom('jabatan', 10),
            'kelamin'       => $m->per_kolom('jenis_kelamin', 5),
            'jenis_notif'   => $m->per_kolom('jenis_notifikasi', 5),
            'perusahaan'    => $m->per_perusahaan(10),
            'dibuat'        => date('d-m-Y H:i'),
        ];
    }
}
