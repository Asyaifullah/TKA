<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * User — halaman untuk PERUSAHAAN (role 'user').
 *
 * Alur pengajuan:
 *   1. upload()/do_upload()        : isi nama TKA + unggah dokumen  → status DRAFT
 *   2. detail_form()/save_detail() : lengkapi data diri TKA          → MENUNGGU_KASI
 *   3. Disetujui berjenjang (controller Approval)                    → SELESAI
 *   4. download_surat_word()       : unduh surat keterangan
 *   Bila DITOLAK: perbaiki_tka() → edit_tka()/update_tka() → MENUNGGU_KASI lagi.
 *   Setelah SELESAI: lapor_perubahan() untuk pindah lokasi, perpanjangan
 *   dokumen, atau berhenti bekerja (tabel tka_mutasi).
 *
 * Keamanan: setiap aksi atas satu TKA WAJIB lewat get_own_tka_or_404(),
 * sehingga perusahaan hanya bisa mengakses data miliknya sendiri (cegah IDOR).
 */
class User extends MY_Controller {

    const MAX_UPLOAD_KB = 2048;   // PDF
    const MAX_IMAGE_KB  = 200;    // foto & KTP (JPG/PNG)

    /** Dokumen PDF yang wajib diunggah saat pengajuan baru. */
    const REQUIRED_PDF = ['surat_permohonan', 'passport', 'rptka', 'notifikasi', 'bukti_bayar', 'surat_kuasa', 'surat_wajib_lapor'];

    /** Dokumen PDF opsional saat pengajuan baru. */
    const OPTIONAL_PDF = ['kitas'];

    public function __construct() {
        parent::__construct();
        $this->require_role('user');
        $this->load->model(['Tka_model', 'Berkas_model', 'Approval_log_model', 'User_model', 'Notification_model']);
    }

    // =====================================================================
    // PENGAJUAN BARU
    // =====================================================================

    public function upload() {
        $this->load->view('user/upload_tka');
    }

    public function do_upload() {
        $this->require_post();

        $this->form_validation->set_rules('nama_tka', $this->lang->line('val_field_nama_tka'), 'required|trim|max_length[150]');
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('user/upload');
        }

        $tka_id = $this->Tka_model->insert([
            'user_id'  => $this->current_user_id(),
            'nama_tka' => $this->input->post('nama_tka', TRUE),
            'status'   => 'DRAFT',
        ]);
        if ( ! $tka_id) {
            $this->session->set_flashdata('error', $this->lang->line('common_operation_failed'));
            redirect('user/upload');
        }

        $upload_data = ['tka_id' => $tka_id];
        $plan = [];
        foreach (self::REQUIRED_PDF as $f)              { $plan[$f] = ['pdf', TRUE]; }
        foreach (self::OPTIONAL_PDF as $f)              { $plan[$f] = ['pdf', FALSE]; }
        foreach (Berkas_model::IMAGE_FIELDS as $f)      { $plan[$f] = ['img', TRUE]; }

        foreach ($plan as $field => list($type, $required)) {
            $has_file = isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK;

            if ( ! $has_file) {
                if ($required) {
                    $this->abort_new_submission($tka_id, $upload_data, sprintf($this->lang->line('user_flash_file_required'), $field));
                }
                continue;
            }

            $stored = $this->store_upload($tka_id, $field, $type);
            if ($stored === FALSE) {
                $message = sprintf($this->lang->line('user_flash_upload_failed_msg'), $field, $this->upload->display_errors('', ''));
                if ($required) {
                    $this->abort_new_submission($tka_id, $upload_data, $message);
                }
                $this->session->set_flashdata('warning', $message);
                continue;
            }
            $upload_data[$field] = $stored;
        }

        $this->Berkas_model->insert($upload_data);
        $this->audit('CREATE_TKA', 'tka', $tka_id, 'Pengajuan baru "' . $this->input->post('nama_tka', TRUE) . '", berkas: '
            . implode(', ', array_keys(array_diff_key($upload_data, ['tka_id' => 1]))));
        $this->session->set_flashdata('success', $this->lang->line('user_flash_upload_success'));
        redirect('user/detail_form/' . $tka_id);
    }

    // =====================================================================
    // DAFTAR & DETAIL
    // =====================================================================

    public function data_tka() {
        $list = $this->Tka_model->get_by_user($this->current_user_id());
        foreach ($list as $t) {
            if ($t->status === 'DRAFT') {
                $t->stage_label = $this->lang->line('tka_data_incomplete') ?: 'Data Belum Lengkap';
                $t->stage_color = 'secondary';
            } else {
                $stage = $this->Tka_model->get_approval_stage($t->status);
                $t->stage_label = $stage['label'];
                $t->stage_color = $stage['color'];
            }
        }
        $this->load->view('user/data_tka', ['tka' => $list]);
    }

    public function detail($id) {
        $tka   = $this->get_own_tka_or_404($id);
        $stage = $this->Tka_model->get_approval_stage($tka->status);
        $tka->stage_label = $stage['label'];
        $tka->stage_color = $stage['color'];

        $this->load->model('Mutasi_model');
        $this->load->view('user/detail_tka', [
            'tka'     => $tka,
            'berkas'  => $this->Berkas_model->get_by_tka($tka->id),
            'logs'    => $this->Approval_log_model->get_by_tka($tka->id),
            'riwayat' => $this->Mutasi_model->riwayat($tka->id),
        ]);
    }

    // =====================================================================
    // LENGKAPI DATA DETAIL (DRAFT → MENUNGGU_KASI)
    // =====================================================================

    public function detail_form($id) {
        $tka = $this->get_own_tka_or_404($id);
        if ($tka->status !== 'DRAFT') {
            $this->session->set_flashdata('error', $this->lang->line('user_flash_detail_filled'));
            redirect('user/data_tka');
        }
        $this->load->view('user/detail_form', ['tka' => $tka]);
    }

    public function save_detail($id) {
        $this->require_post();
        $tka = $this->get_own_tka_or_404($id);
        if ($tka->status !== 'DRAFT') {
            $this->session->set_flashdata('error', $this->lang->line('user_flash_detail_filled'));
            redirect('user/data_tka');
        }

        $this->form_validation->set_rules(Tka_model::detail_rules(TRUE));
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('user/detail_form/' . $tka->id);
        }

        $detail = Tka_model::detail_from_input($this->input);
        if ($this->Tka_model->update_detail($tka->id, $detail)
            && $this->Tka_model->transition_status($tka->id, 'DRAFT', 'MENUNGGU_KASI')) {
            $this->audit('SUBMIT_TKA', 'tka', $tka->id, 'Data TKA dilengkapi & diajukan ke Kasi. ' . audit_diff($tka, $detail));
            $this->Approval_log_model->insert_with_sla(
                $tka->id, 1, 'MENUNGGU_KASI', NULL,
                $this->lang->line('tka_log_new_submission') ?: 'Pengajuan baru oleh perusahaan'
            );
            $this->Notification_model->add_to_role('kasi', 'Pengajuan TKA Baru',
                "Pengajuan TKA baru (ID: {$tka->id}) menunggu persetujuan Anda.", 'approval/detail/' . $tka->id);
            $this->session->set_flashdata('success', $this->lang->line('user_flash_detail_saved'));
        } else {
            $this->session->set_flashdata('error', $this->lang->line('common_operation_failed'));
        }
        redirect('user/data_tka');
    }

    // =====================================================================
    // PERBAIKAN SETELAH DITOLAK
    // =====================================================================

    public function perbaiki_tka($id) {
        $this->require_action_token();
        $tka = $this->get_own_tka_or_404($id);

        if ( ! $this->Tka_model->transition_status($tka->id, 'DITOLAK', 'DRAFT')) {
            $this->session->set_flashdata('error', $this->lang->line('user_flash_not_rejected'));
            redirect('user/data_tka');
        }
        $this->audit('REOPEN_TKA', 'tka', $tka->id, 'Pengajuan ditolak dibuka kembali untuk diperbaiki (DITOLAK -> DRAFT)');
        $this->session->set_flashdata('info', $this->lang->line('user_flash_fix_rejected'));
        redirect('user/edit_tka/' . $tka->id);
    }

    public function edit_tka($id) {
        $tka = $this->get_own_tka_or_404($id);
        $this->load->view('user/edit_tka', [
            'tka'    => $tka,
            'berkas' => $this->Berkas_model->get_by_tka($tka->id),
        ]);
    }

    public function update_tka($id) {
        $this->require_post();
        $tka = $this->get_own_tka_or_404($id);
        if ( ! in_array($tka->status, ['DRAFT', 'MENUNGGU_KASI'], TRUE)) {
            $this->session->set_flashdata('error', $this->lang->line('user_flash_cannot_edit'));
            redirect('user/data_tka');
        }

        $this->form_validation->set_rules('nama_tka', $this->lang->line('val_field_nama_tka'), 'required|trim|max_length[150]');
        // Wajib sama ketatnya dengan save_detail(): revisi tidak boleh mengosongkan kolom wajib
        $this->form_validation->set_rules(Tka_model::detail_rules(TRUE));
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('user/edit_tka/' . $tka->id);
        }

        $data = Tka_model::detail_from_input($this->input);
        $data['nama_tka'] = $this->input->post('nama_tka', TRUE);
        $this->Tka_model->update_detail($tka->id, $data);
        $this->audit('EDIT_TKA', 'tka', $tka->id, audit_diff($tka, $data));

        // Bila sebelumnya ditolak, kirim ulang ke Kasi
        $last_reject = $this->Approval_log_model->get_last_reject($tka->id);
        if ($last_reject && $tka->status === 'DRAFT'
            && $this->Tka_model->transition_status($tka->id, 'DRAFT', 'MENUNGGU_KASI')) {
            $this->Approval_log_model->insert_with_sla(
                $tka->id, 1, 'MENUNGGU_KASI', NULL,
                ($this->lang->line('tka_log_revision') ?: 'Perbaikan setelah penolakan oleh ') . $last_reject->role
            );
            $this->session->set_flashdata('success', $this->lang->line('user_flash_repaired'));
        } else {
            $this->session->set_flashdata('success', $this->lang->line('user_flash_tka_updated'));
        }
        redirect('user/data_tka');
    }

    // =====================================================================
    // HAPUS (hanya DRAFT milik sendiri)
    // =====================================================================

    public function delete_tka($id) {
        $this->require_action_token();
        $tka = $this->get_own_tka_or_404($id);
        if ($tka->status !== 'DRAFT') {
            $this->session->set_flashdata('error', $this->lang->line('user_flash_cannot_delete'));
            redirect('user/data_tka');
        }

        $this->delete_tka_files($tka->id, $this->Berkas_model->get_by_tka($tka->id));
        $this->Tka_model->delete($tka->id);
        $this->audit('DELETE_TKA', 'tka', $tka->id, 'Menghapus draft TKA "' . $tka->nama_tka . '" beserta berkasnya');
        $this->session->set_flashdata('success', $this->lang->line('user_flash_tka_deleted'));
        redirect('user/data_tka');
    }

    // =====================================================================
    // GANTI BERKAS
    // =====================================================================

    public function update_berkas($id) {
        $this->require_post();
        $tka = $this->get_own_tka_or_404($id);
        if ( ! in_array($tka->status, ['DRAFT', 'MENUNGGU_KASI'], TRUE)) {
            $this->session->set_flashdata('error', $this->lang->line('user_flash_cannot_replace_file'));
            redirect('user/edit_tka/' . $tka->id);
        }

        $updated = FALSE;
        foreach (Berkas_model::all_fields() as $field) {
            if ( ! isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                continue;
            }

            $type   = in_array($field, Berkas_model::IMAGE_FIELDS, TRUE) ? 'img' : 'pdf';
            $stored = $this->store_upload($tka->id, $field, $type);
            if ($stored === FALSE) {
                $this->session->set_flashdata('error', sprintf($this->lang->line('user_flash_upload_failed_msg'), $field, $this->upload->display_errors('', '')));
                redirect('user/edit_tka/' . $tka->id);
            }

            $old_file = $this->Berkas_model->get_field($tka->id, $field);
            if ($this->Berkas_model->get_by_tka($tka->id)) {
                $this->Berkas_model->update_field($tka->id, $field, $stored);
            } else {
                $this->Berkas_model->insert(['tka_id' => $tka->id, $field => $stored]);
            }
            $this->remove_stored_file($tka->id, $old_file);
            $this->audit('REPLACE_BERKAS', 'tka', $tka->id, "Mengganti berkas {$field}: " . ($old_file ?: '(kosong)') . " -> {$stored}");
            $updated = TRUE;
        }

        $this->session->set_flashdata(
            $updated ? 'success' : 'info',
            $this->lang->line($updated ? 'user_flash_file_replaced' : 'user_flash_no_file_selected')
        );
        redirect('user/edit_tka/' . $tka->id);
    }

    // =====================================================================
    // NOTIFIKASI
    // =====================================================================

    public function get_notifications() {
        $user_id = $this->current_user_id();
        $this->json_response([
            'unread_count'  => $this->Notification_model->get_unread_count($user_id),
            'notifications' => $this->Notification_model->get_recent($user_id, 10),
        ]);
    }

    public function mark_notification_read($id) {
        $user_id = $this->current_user_id();
        $notif   = $this->Notification_model->get_for_user($id, $user_id);
        $this->Notification_model->mark_as_read($id, $user_id);

        $referer = (string) $this->input->server('HTTP_REFERER');
        if (strpos($referer, 'user/notifications') !== FALSE) {
            redirect('user/notifications');
        }
        // Link notifikasi hanya boleh menuju aplikasi ini (cegah open redirect)
        redirect(($notif && $notif->link) ? safe_internal_url($notif->link) : 'dashboard');
    }

    public function notifications() {
        $user_id = $this->current_user_id();
        $this->load->view('user/notifications', [
            'notifications' => $this->Notification_model->get_recent($user_id, 100),
            'unread_count'  => $this->Notification_model->get_unread_count($user_id),
        ]);
    }

    public function mark_all_read() {
        $this->Notification_model->mark_all_read($this->current_user_id());
        $this->session->set_flashdata('success', $this->lang->line('user_flash_notif_read'));
        redirect('user/notifications');
    }

    // =====================================================================
    // UNDUH SURAT
    // =====================================================================

    public function download_surat_pdf($id) {
        $tka = $this->get_own_tka_or_404($id);

        $this->load->library('surat_service');
        $error_key = $this->surat_service->cek_siap_unduh($tka);
        if ($error_key !== NULL) {
            $this->session->set_flashdata('error', $this->lang->line($error_key));
            redirect('user/data_tka');
        }
        $this->audit('DOWNLOAD_SURAT', 'tka', $tka->id, 'Mengunduh surat keterangan (PDF)');
        $this->surat_service->download_pdf($tka);
    }

    public function download_surat_word($id) {
        $tka = $this->get_own_tka_or_404($id);

        $this->load->library('surat_service');
        $error_key = $this->surat_service->cek_siap_unduh($tka);
        if ($error_key !== NULL) {
            $this->session->set_flashdata('error', $this->lang->line($error_key));
            redirect('user/data_tka');
        }
        $this->audit('DOWNLOAD_SURAT', 'tka', $tka->id, 'Mengunduh surat keterangan (Word)');
        $this->surat_service->download_word($tka);
    }

    // =====================================================================
    // LAPOR PERUBAHAN SETELAH SELESAI (pindah lokasi, perpanjangan, berhenti)
    // =====================================================================

    public function lapor_perubahan($id) {
        $tka = $this->get_tka_bisa_dilapor_or_redirect($id);
        $this->load->view('user/lapor_perubahan', [
            'tka'     => $tka,
            'riwayat' => $this->Mutasi_model->riwayat($tka->id),
        ]);
    }

    public function simpan_perubahan($id) {
        $this->require_post();
        $tka   = $this->get_tka_bisa_dilapor_or_redirect($id);
        $jenis = (string) $this->input->post('jenis', TRUE);
        $back  = 'user/lapor_perubahan/' . $tka->id;
        $date  = 'regex_match[/^\d{4}-\d{2}-\d{2}$/]';

        switch ($jenis) {
            case 'PINDAH_LOKASI':
                $this->form_validation->set_rules('lokasi_kerja', 'Lokasi kerja baru', 'required|trim|max_length[100]');
                $this->form_validation->set_rules('alamat_tinggal', 'Alamat tinggal', 'trim|max_length[1000]');
                break;
            case 'PERPANJANGAN':
                foreach (['passport_no' => 'Nomor paspor', 'kitas_no' => 'Nomor KITAS', 'notifikasi_no' => 'Nomor notifikasi'] as $f => $l) {
                    $this->form_validation->set_rules($f, $l, 'trim|max_length[50]');
                }
                foreach (['passport_expiry' => 'Masa berlaku paspor', 'kitas_expiry' => 'Masa berlaku KITAS',
                          'notifikasi_date' => 'Tanggal notifikasi', 'notifikasi_expiry' => 'Notifikasi berlaku s/d'] as $f => $l) {
                    $this->form_validation->set_rules($f, $l, 'trim|' . $date);
                }
                break;
            case 'BERHENTI':
                $this->form_validation->set_rules('tanggal_berhenti', 'Tanggal berhenti', 'required|trim|' . $date);
                $this->form_validation->set_rules('alasan_berhenti', 'Alasan', 'required|in_list[' . implode(',', Mutasi_model::ALASAN_BERHENTI) . ']');
                $this->form_validation->set_rules('konfirmasi', 'Konfirmasi', 'required');
                break;
            default:
                $this->session->set_flashdata('error', 'Jenis laporan tidak dikenal.');
                redirect($back);
        }
        $this->form_validation->set_rules('keterangan', 'Keterangan', 'trim|max_length[1000]');
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect($back);
        }

        // Ambil hanya kolom yang diisi DAN berbeda dari data sekarang
        $baru = [];
        foreach (Mutasi_model::KOLOM[$jenis] as $f) {
            $v = trim((string) $this->input->post($f, TRUE));
            if ($v !== '' && $v !== (string) ($tka->$f ?? '')) {
                $baru[$f] = $v;
            }
        }
        if ($jenis === 'BERHENTI' && strtotime($baru['tanggal_berhenti'] ?? $tka->tanggal_berhenti ?? 'now') > strtotime('+31 days')) {
            $this->session->set_flashdata('error', 'Tanggal berhenti paling lambat 31 hari dari hari ini.');
            redirect($back);
        }
        if ($baru === []) {
            $this->session->set_flashdata('info', 'Tidak ada data yang berubah, laporan tidak disimpan.');
            redirect($back);
        }

        $keterangan = (string) $this->input->post('keterangan', TRUE);
        if ( ! $this->Mutasi_model->catat($tka, $jenis, $baru, $keterangan, $this->current_user_id())) {
            $this->session->set_flashdata('error', $this->lang->line('common_operation_failed'));
            redirect($back);
        }

        $label = Mutasi_model::JENIS[$jenis];
        $this->audit('LAPOR_' . $jenis, 'tka', $tka->id, $label . '. ' . audit_diff($tka, $baru));
        $pesan = "{$label} dilaporkan untuk TKA {$tka->nama_tka} (ID {$tka->id})"
               . ($jenis === 'BERHENTI' ? ', alasan: ' . $baru['alasan_berhenti'] : '') . '.';
        foreach (['admin' => 'admin/detail_tka/', 'operator' => 'operator/detail_tka/'] as $role => $link) {
            $this->Notification_model->add_to_role($role, 'Laporan Perubahan TKA', $pesan, $link . $tka->id, 'info');
        }

        $this->session->set_flashdata('success', $jenis === 'BERHENTI'
            ? 'Laporan berhenti bekerja tersimpan. Surat keterangan TKA ini kini berstatus tidak berlaku.'
            : 'Laporan perubahan tersimpan dan sudah diteruskan ke Disnaker.');
        redirect('user/detail/' . $tka->id);
    }

    /**
     * TKA milik sendiri yang sudah SELESAI dan masih AKTIF. Selain itu
     * kembali ke detail dengan pesan.
     */
    private function get_tka_bisa_dilapor_or_redirect($id) {
        $tka = $this->get_own_tka_or_404($id);
        $this->load->model('Mutasi_model');
        if ( ! $this->Mutasi_model->aktif()) {
            show_404();
        }
        if ($tka->status !== 'SELESAI' || ($tka->status_kerja ?? 'AKTIF') !== 'AKTIF') {
            $this->session->set_flashdata('error', $tka->status !== 'SELESAI'
                ? 'Laporan perubahan hanya untuk pengajuan yang sudah selesai.'
                : 'TKA ini sudah dilaporkan berhenti bekerja.');
            redirect('user/detail/' . $tka->id);
        }
        return $tka;
    }

    // =====================================================================
    // PROFIL & PASSWORD
    // =====================================================================

    public function profile() {
        $this->load->view('user/profile', ['user' => $this->User_model->get_by_id($this->current_user_id())]);
    }

    public function change_password() {
        $this->require_post();

        $this->form_validation->set_rules('current_password', $this->lang->line('user_current_pw') ?: 'Password Saat Ini', 'required');
        $this->form_validation->set_rules('new_password', $this->lang->line('user_new_pw') ?: 'Password Baru', 'required|callback__password_strength');
        $this->form_validation->set_rules('confirm_password', $this->lang->line('user_confirm_pw') ?: 'Konfirmasi Password', 'required|matches[new_password]');
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('user/profile');
        }

        $user = $this->User_model->get_by_id($this->current_user_id());
        if ( ! password_verify($this->input->post('current_password'), $user->password)) {
            $this->audit('CHANGE_PASSWORD_FAILED', 'user', $user->id, 'Ganti password gagal: password lama salah');
            $this->session->set_flashdata('error', $this->lang->line('user_flash_password_wrong'));
            redirect('user/profile');
        }

        $this->User_model->update_password($user->id, password_hash($this->input->post('new_password'), PASSWORD_DEFAULT));
        $this->session->sess_regenerate(TRUE);
        // Perangkat lain dikeluarkan (token dikosongkan di update_password),
        // perangkat ini tetap login dengan penanda baru.
        $token = bin2hex(random_bytes(32));
        $this->User_model->set_session_token($user->id, $token);
        $this->session->set_userdata('session_token', $token);
        $this->audit('CHANGE_PASSWORD', 'user', $user->id, 'Password diganti oleh pemilik akun');
        $this->session->set_flashdata('success', $this->lang->line('user_flash_password_changed'));
        redirect('user/profile');
    }

    public function update_profile() {
        $this->require_post();

        $this->form_validation->set_rules('nama', 'Nama', 'required|trim|max_length[100]');
        $this->form_validation->set_rules('perusahaan', 'Perusahaan', 'required|trim|max_length[150]');
        $this->form_validation->set_rules('no_hp', 'No HP', 'required|trim|numeric|min_length[8]|max_length[20]');
        $this->form_validation->set_rules('alamat', 'Alamat', 'required|trim|max_length[500]');
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('user/profile');
        }

        $data = [
            'nama'       => $this->input->post('nama', TRUE),
            'perusahaan' => $this->input->post('perusahaan', TRUE),
            'no_hp'      => $this->input->post('no_hp', TRUE),
            'alamat'     => $this->input->post('alamat', TRUE),
        ];
        $before = $this->User_model->get_by_id($this->current_user_id());
        $this->User_model->update($this->current_user_id(), $data);
        $this->audit('UPDATE_PROFILE', 'user', $this->current_user_id(), 'Data perusahaan diubah: ' . audit_diff($before, $data));
        $this->session->set_userdata(['nama' => $data['nama'], 'perusahaan' => $data['perusahaan']]);
        $this->session->set_flashdata('success', $this->lang->line('user_flash_profile_updated'));
        redirect('user/profile');
    }

    /** Callback form_validation: kebijakan kekuatan password. */
    public function _password_strength($password) {
        $error = password_policy_error($password);
        if ($error !== NULL) {
            $this->form_validation->set_message('_password_strength', $error);
            return FALSE;
        }
        return TRUE;
    }

    // =====================================================================
    // PRIVATE HELPERS
    // =====================================================================

    /**
     * Ambil TKA milik perusahaan yang sedang login. Bila tidak ada / milik
     * perusahaan lain → 404 (tidak membocorkan bahwa datanya ada).
     */
    private function get_own_tka_or_404($id) {
        $tka = $this->Tka_model->get_by_id((int) $id);
        if ( ! $tka || (int) $tka->user_id !== $this->current_user_id()) {
            show_404();
        }
        return $tka;
    }

    /**
     * Simpan satu file unggahan ke uploads/{tka_id}/ lalu (di Vercel) ke Supabase.
     *
     * @param  string $type 'pdf' | 'img'
     * @return string|false Nama file tersimpan, atau FALSE (pesan di $this->upload)
     */
    private function store_upload($tka_id, $field, $type) {
        $dir = (env('VERCEL') ? sys_get_temp_dir() . '/uploads/' : FCPATH . 'uploads/') . (int) $tka_id . '/';
        if ( ! is_dir($dir)) {
            mkdir($dir, 0755, TRUE);
        }

        $this->load->library('upload');
        $this->upload->initialize([
            'upload_path'      => $dir,
            'allowed_types'    => $type === 'img' ? 'jpg|jpeg|png' : 'pdf',
            'max_size'         => $type === 'img' ? self::MAX_IMAGE_KB : self::MAX_UPLOAD_KB,
            'file_ext_tolower' => TRUE,
            'detect_mime'      => TRUE,  // cek isi file, bukan hanya ekstensi
            'mod_mime_fix'     => TRUE,
            'overwrite'        => FALSE,
            // Nama acak: tidak bisa ditebak dari luar
            'file_name'        => (int) $tka_id . '_' . $field . '_' . time() . '_' . bin2hex(random_bytes(4)),
        ], TRUE);

        if ( ! $this->upload->do_upload($field)) {
            return FALSE;
        }

        $file = $this->upload->data();

        // Periksa isi file (magic bytes, skrip tersembunyi, antivirus)
        $this->load->library('file_scanner');
        $scan_error = $this->file_scanner->scan($file['full_path'], $type);
        if ($scan_error !== NULL) {
            @unlink($file['full_path']);
            $this->audit('UPLOAD_REJECTED', 'tka', (int) $tka_id, "Berkas {$field} ditolak pemindai: {$scan_error}");
            $this->upload->set_error($scan_error, 'error');
            return FALSE;
        }

        $this->load->library('supabase_storage');
        if ($this->supabase_storage->enabled()) {
            $ok = $this->supabase_storage->upload($file['full_path'], 'uploads/' . (int) $tka_id . '/' . $file['file_name'], $file['file_type']);
            @unlink($file['full_path']);
            if ( ! $ok) {
                $this->upload->set_error('Gagal menyimpan berkas ke penyimpanan.', 'error');
                return FALSE;
            }
        }
        return $file['file_name'];
    }

    /** Hapus satu file lama (lokal & Supabase). */
    private function remove_stored_file($tka_id, $file_name) {
        if (empty($file_name)) {
            return;
        }
        $relative = 'uploads/' . (int) $tka_id . '/' . basename($file_name);
        if (is_file(FCPATH . $relative)) {
            @unlink(FCPATH . $relative);
        }
        $this->load->library('supabase_storage');
        if ($this->supabase_storage->enabled()) {
            $this->supabase_storage->delete($relative);
        }
    }

    /** Batalkan pengajuan baru yang gagal diunggah: hapus file & baris TKA. */
    private function abort_new_submission($tka_id, array $uploaded, $message) {
        foreach ($uploaded as $field => $file) {
            if ($field !== 'tka_id') {
                $this->remove_stored_file($tka_id, $file);
            }
        }
        $this->delete_tka_files($tka_id);
        $this->Tka_model->delete($tka_id);
        $this->session->set_flashdata('error', $message);
        redirect('user/upload');
    }
}
