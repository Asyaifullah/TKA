<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Home — halaman beranda publik (company profile).
 *
 * Halaman pertama yang dilihat pengunjung sebelum login: profil layanan,
 * alur pengajuan, persyaratan dokumen, FAQ, dan kontak. Tidak memerlukan
 * login dan TIDAK menampilkan data pribadi apa pun; statistik yang tampil
 * hanya angka agregat.
 *
 * Informasi kontak diatur di application/config/site.php.
 */
class Home extends MY_Controller {

    public function index() {
        $this->config->load('site');
        $this->load->model('Tka_model');

        $data = [
            'site'      => $this->config->item('site'),
            'logged_in' => (bool) $this->session->userdata('logged_in'),
            'stats'     => $this->public_stats(),
        ];
        $this->load->view('home/index', $data);
    }

    /**
     * Angka ringkas untuk beranda. Hanya jumlah (agregat), tanpa identitas.
     *
     * @return array{perusahaan:int, diproses:int, selesai:int}
     */
    private function public_stats() {
        $by_status = $this->Tka_model->count_grouped_by_status();
        $diproses  = 0;
        foreach (PENDING_STATUSES as $status) {
            $diproses += $by_status[$status] ?? 0;
        }

        return [
            'perusahaan' => (int) $this->db->where(['role' => 'user', 'is_active' => 1])->count_all_results('users'),
            'diproses'   => $diproses,
            'selesai'    => (int) ($by_status['SELESAI'] ?? 0),
        ];
    }
}
