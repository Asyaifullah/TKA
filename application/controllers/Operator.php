<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Operator — Admin Operator Disnaker: memantau pengajuan, menetapkan nomor
 * surat untuk pengajuan SELESAI, mengunduh surat, kirim notifikasi, dan chat
 * dengan perusahaan.
 */
class Operator extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->require_role('operator');
        $this->load->model([
            'Tka_model',
            'Berkas_model',
            'User_model',
            'Surat_template_model',
            'Notification_model',
            'Approval_log_model',
            'Chat_model',
        ]);
    }

    public function dashboard() {
        $data['total_tka']     = $this->db->count_all('tka');
        $data['total_selesai'] = $this->db->where('status', 'SELESAI')->count_all_results('tka');
        $data['total_proses']  = $this->db
            ->where_in('status', ['MENUNGGU_KASI','MENUNGGU_KABID','MENUNGGU_SEKDIS','MENUNGGU_KADIS'])
            ->count_all_results('tka');
        $data['total_ditolak'] = $this->db->where('status', 'DITOLAK')->count_all_results('tka');

        $sql = "
            SELECT
                t.*,
                u.perusahaan,
                u.nama AS nama_pic
            FROM tka t
            LEFT JOIN users u ON u.id = t.user_id
            ORDER BY
                CASE
                    WHEN t.status = 'SELESAI'
                     AND (t.nomor_surat_keluar IS NULL OR t.nomor_surat_keluar = '')
                    THEN 0
                    WHEN t.status IN (
                        'MENUNGGU_KASI','MENUNGGU_KABID',
                        'MENUNGGU_SEKDIS','MENUNGGU_KADIS'
                    ) THEN 1
                    WHEN t.status = 'SELESAI' THEN 2
                    ELSE 3
                END ASC,
                t.created_at DESC
            LIMIT 10
        ";
        $data['recent_tka'] = $this->db->query($sql)->result();

        $this->load->library('pengingat_service');
        $data['peringatan'] = $this->pengingat_service->akan_habis();

        $this->load->view('operator/dashboard', $data);
    }

    public function semua_tka() {
        $this->db->select('tka.*, users.perusahaan, users.nama AS nama_pic');
        $this->db->from('tka');
        $this->db->join('users', 'users.id = tka.user_id');
        $this->db->order_by('tka.created_at', 'DESC');
        $data['all_tka'] = $this->db->get()->result();
        $this->load->view('operator/semua_tka', $data);
    }

    public function detail_tka($id) {
        $tka = $this->Tka_model->get_by_id((int) $id);
        if (!$tka) show_404();
        $user = $this->User_model->get_by_id($tka->user_id);
        $data['tka']            = $tka;
        $data['perusahaan_nama']= $user ? $user->perusahaan : '-';
        $data['berkas']         = $this->Berkas_model->get_by_tka($id);
        $data['logs']           = $this->Approval_log_model->get_by_tka($id);
        $this->load->model('Mutasi_model');
        $data['riwayat']        = $this->Mutasi_model->riwayat($id);
        $this->load->view('operator/detail_tka', $data);
    }

    public function edit_nomor_surat($tka_id) {
        $tka = $this->Tka_model->get_by_id($tka_id);
        if (!$tka) show_404();
        if ($tka->status != 'SELESAI') {
            $this->session->set_flashdata('error', $this->lang->line('operator_flash_letter_edit_status'));
            redirect('operator/semua_tka');
        }
        $user = $this->User_model->get_by_id($tka->user_id);
        $tka->perusahaan = $user ? $user->perusahaan : '-';
        $data['tka'] = $tka;
        $this->load->view('operator/edit_nomor_surat', $data);
    }

    public function update_nomor_surat($tka_id) {
        $this->require_post();
        $tka = $this->Tka_model->get_by_id((int) $tka_id);
        if (!$tka) {
            $this->session->set_flashdata('error', $this->lang->line('common_data_not_found'));
            redirect('operator/semua_tka');
        }
        if ($tka->status != 'SELESAI') {
            $this->session->set_flashdata('error', $this->lang->line('operator_flash_letter_edit_status'));
            redirect('operator/edit_nomor_surat/' . $tka_id);
        }
        $this->form_validation->set_rules('nomor_surat_keluar', 'Nomor Surat Keluar', 'required|trim|max_length[100]');
        $this->form_validation->set_rules('nomor_surat_permohonan', 'Nomor Surat Permohonan', 'required|trim|max_length[100]');
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('operator/edit_nomor_surat/' . $tka->id);
        }

        $update = $this->Tka_model->update($tka->id, [
            'nomor_surat_keluar'     => $this->input->post('nomor_surat_keluar', TRUE),
            'nomor_surat_permohonan' => $this->input->post('nomor_surat_permohonan', TRUE),
            'surat_teks_approved'    => 1,
        ]);
        if ($update) {
            $this->audit('UPDATE_NOMOR_SURAT', 'tka', $tka->id, 'Nomor surat: ' . audit_diff($tka, [
                'nomor_surat_keluar'     => $this->input->post('nomor_surat_keluar', TRUE),
                'nomor_surat_permohonan' => $this->input->post('nomor_surat_permohonan', TRUE),
            ]));
            $this->load->library('pemberitahuan');
            $this->pemberitahuan->ke_user($tka->user_id, 'Nomor Surat Telah Ditentukan',
                "Nomor surat untuk TKA {$tka->nama_tka} telah siap. Silakan download surat.",
                'user/detail/' . $tka->id, 'approval', ['wa' => TRUE]);
            $this->session->set_flashdata('success', $this->lang->line('admin_flash_letter_updated'));
        } else {
            $this->session->set_flashdata('error', $this->lang->line('common_operation_failed'));
        }
        redirect('operator/semua_tka');
    }

    public function download_surat_pdf($id) {
        $tka = $this->Tka_model->get_by_id((int) $id);
        if ( ! $tka) show_404();

        $this->load->library('surat_service');
        $error_key = $this->surat_service->cek_siap_unduh($tka);
        if ($error_key !== NULL) {
            $this->session->set_flashdata('error', $this->lang->line($error_key));
            redirect('operator/semua_tka');
        }
        $this->audit('DOWNLOAD_SURAT', 'tka', $tka->id, 'Mengunduh surat keterangan (PDF)');
        $this->surat_service->download_pdf($tka);
    }

    public function download_surat_word($id) {
        $tka = $this->Tka_model->get_by_id((int) $id);
        if ( ! $tka) show_404();

        $this->load->library('surat_service');
        $error_key = $this->surat_service->cek_siap_unduh($tka);
        if ($error_key !== NULL) {
            $this->session->set_flashdata('error', $this->lang->line($error_key));
            redirect('operator/semua_tka');
        }
        $this->audit('DOWNLOAD_SURAT', 'tka', $tka->id, 'Mengunduh surat keterangan (Word)');
        $this->surat_service->download_word($tka);
    }

    public function kirim_notifikasi() {
        $data['perusahaan'] = $this->db->where('role', 'user')->get('users')->result();
        $this->load->view('operator/kirim_notifikasi', $data);
    }

    public function kirim_notifikasi_action() {
        $this->handle_send_notification_form('operator/kirim_notifikasi');
    }

    // =====================================================================
    // CHAT dengan perusahaan
    // =====================================================================

    /**
     * Halaman chat operator. Pengiriman & polling pesan memakai endpoint
     * AJAX di controller Chat (chat/send, chat/get_new, dst.).
     */
    public function chat() {
        $data['users'] = $this->Chat_model->get_company_threads($this->current_user_id());

        $company = $this->get_company_or_null($this->input->get('user_id'));
        if ($company) {
            $data['selected_user'] = $company;
            $data['messages']      = $this->Chat_model->get_thread($company->id, 100);
            $this->Chat_model->mark_read_by_staff($company->id);
        }
        $this->load->view('operator/chat', $data);
    }

    /** Ambil akun perusahaan (role user) berdasarkan ID; NULL bila tidak valid. */
    private function get_company_or_null($id) {
        $id = (int) $id;
        if ($id <= 0) {
            return NULL;
        }
        $user = $this->User_model->get_by_id($id);
        return ($user && $user->role === 'user') ? $user : NULL;
    }
}
