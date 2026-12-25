<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin Controller
 *
 * Mengelola seluruh fungsi administrasi SITLAKEB TKA:
 * perusahaan, petugas, data TKA, surat, laporan, SLA, dan notifikasi.
 *
 * Semua aksi yang mengubah data lewat link (hapus, reset, aktif/nonaktif)
 * wajib memanggil require_action_token(); link-nya dibuat dengan action_url().
 * Semua aksi penting dicatat ke admin_logs lewat _log().
 *
 * @package    SITLAKEB TKA
 */
class Admin extends MY_Controller
{
    // =========================================================================
    // CONSTRUCTOR
    // =========================================================================

    public function __construct()
    {
        parent::__construct();
        $this->require_role('admin');

        $this->load->model([
            'Tka_model', 'User_model', 'Berkas_model', 'Approval_log_model',
            'Admin_log_model', 'Notification_model', 'Surat_template_model', 'Sla_model',
        ]);
    }

    // =========================================================================
    // HELPER — PRIVATE
    // =========================================================================

    private function _log(string $action, ?string $target_type, ?int $target_id, string $description): void
    {
        $this->Admin_log_model->add_log([
            'admin_id'    => $this->session->userdata('user_id'),
            'admin_name'  => $this->session->userdata('nama'),
            'action'      => $action,
            'target_type' => $target_type,
            'target_id'   => $target_id,
            'description' => $description,
            'ip_address'  => $this->input->ip_address(),
        ]);
    }

    /**
     * Data TKA yang sudah disetujui penuh (SELESAI) dikunci: isi surat izin
     * tidak boleh berubah lagi setelah ditandatangani Kadis.
     */
    private function _deny_if_final(object $tka): void
    {
        if ($tka->status === 'SELESAI') {
            $this->_log('CHANGE_TKA_DENIED', 'tka', (int) $tka->id, 'Percobaan mengubah/menghapus TKA yang sudah SELESAI ditolak');
            $this->session->set_flashdata('error', 'Data TKA yang sudah disetujui (SELESAI) tidak dapat diubah atau dihapus.');
            redirect('admin/detail_tka/' . (int) $tka->id);
        }
    }

    private function _get_tka_or_404(int $id): object
    {
        $tka = $this->Tka_model->get_by_id($id);
        if ( ! $tka) show_404();
        return $tka;
    }

    private function _get_user_or_404(int $id, string $role): object
    {
        $user = $this->User_model->get_by_id($id);
        if ( ! $user || $user->role !== $role) show_404();
        return $user;
    }

    private function _get_officer_or_404(int $id): object
    {
        $user = $this->User_model->get_by_id($id);
        if ( ! $user || ! in_array($user->role, OFFICER_ROLES, true)) show_404();
        return $user;
    }

    private function _validate(array $rules, string $redirect_to): bool
    {
        $this->form_validation->set_rules($rules);
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect($redirect_to);
            return false;
        }
        return true;
    }

    private function _get_export_tka_data(): array
    {
        return $this->Tka_model->get_all_with_company();
    }

    // =========================================================================
    // DASHBOARD
    // =========================================================================

    /** Dashboard admin dibangun di controller Dashboard (satu sumber data). */
    public function dashboard(): void
    {
        redirect('dashboard');
    }

    // =========================================================================
    // PERUSAHAAN
    // =========================================================================

    public function perusahaan(): void
    {
        $data['perusahaan'] = $this->User_model->get_all_companies();
        $this->load->view('admin/perusahaan', $data);
    }

    public function detail_user(int $id): void
    {
        $user = $this->_get_user_or_404($id, 'user');
        $data['user']     = $user;
        $data['tka_list'] = $this->Tka_model->get_by_user($id);
        $this->load->view('admin/detail_user', $data);
    }

    // =========================================================================
    // MANAJEMEN PERUSAHAAN (CRUD)
    // =========================================================================

    public function manage_users(): void
    {
        $data['users'] = $this->User_model->get_all_users_by_role('user');
        $this->load->view('admin/manage_users', $data);
    }

    public function edit_user(int $id): void
    {
        $data['user'] = $this->_get_user_or_404($id, 'user');
        $this->load->view('admin/edit_user', $data);
    }

    public function update_user(int $id): void
    {
        $this->require_post();
        $before = $this->_get_user_or_404($id, 'user');
        $rules = [
            ['field' => 'nama',       'label' => $this->lang->line('val_field_nama_pic'),   'rules' => 'required'],
            ['field' => 'perusahaan', 'label' => $this->lang->line('val_field_perusahaan'), 'rules' => 'required'],
            ['field' => 'no_hp',      'label' => $this->lang->line('val_field_no_hp'),      'rules' => 'required'],
            ['field' => 'alamat',     'label' => $this->lang->line('val_field_alamat'),     'rules' => 'required'],
        ];
        if ( ! $this->_validate($rules, "admin/edit_user/$id")) return;

        $data = [
            'nama'       => $this->input->post('nama', TRUE),
            'perusahaan' => $this->input->post('perusahaan', TRUE),
            'no_hp'      => $this->input->post('no_hp', TRUE),
            'alamat'     => $this->input->post('alamat', TRUE),
        ];
        $this->User_model->update_user($id, $data);
        $this->_log('EDIT_USER', 'user', $id, "Mengedit data perusahaan ID $id: " . audit_diff($before, $data));
        $this->session->set_flashdata('success', $this->lang->line('admin_flash_company_updated'));
        redirect('admin/manage_users');
    }

    /**
     * Reset password perusahaan ke password sementara ACAK (bukan password
     * tetap yang mudah ditebak). Password ditampilkan sekali ke admin untuk
     * disampaikan ke perusahaan, yang lalu wajib menggantinya di menu Profil.
     */
    public function reset_password(int $id): void
    {
        $this->require_action_token();
        $user = $this->_get_user_or_404($id, 'user');
        $temp = generate_temp_password();
        $this->User_model->update_user($id, ['password' => password_hash($temp, PASSWORD_DEFAULT), 'session_token' => NULL]);
        $this->_log('RESET_PASSWORD', 'user', $id, "Reset password perusahaan {$user->perusahaan}");
        $this->session->set_flashdata('success', 'Password <strong>' . e($user->perusahaan) . '</strong> direset. '
            . 'Password sementara: <code>' . e($temp) . '</code>. Sampaikan langsung ke pemilik akun dan minta segera diganti.');
        redirect('admin/manage_users');
    }

    public function toggle_status(int $id = 0): void
    {
        $this->require_action_token();
        if ( ! $id) show_404();
        $user = $this->_get_user_or_404($id, 'user');
        $new_status = ($user->is_active == 1) ? 0 : 1;
        $label = $new_status ? $this->lang->line('admin_flash_activated') : $this->lang->line('admin_flash_deactivated');
        $this->User_model->update_user($id, ['is_active' => $new_status]);
        $this->_log('TOGGLE_USER_STATUS', 'user', $id, "Perusahaan {$user->perusahaan} (ID {$id}) {$label}");
        $this->session->set_flashdata('success', 'Akun perusahaan <strong>' . e($user->perusahaan) . "</strong> berhasil {$label}.");
        redirect('admin/manage_users');
    }

    public function delete_user(int $id): void
    {
        $this->require_action_token();
        $user = $this->_get_user_or_404($id, 'user');
        foreach ($this->User_model->get_tka_with_berkas($id) as $row) {
            $this->delete_tka_files($row->tka_id, $row);
        }
        $this->User_model->delete_user($id);
        $this->_log('DELETE_USER', 'user', $id, "Menghapus perusahaan {$user->perusahaan}");
        $this->session->set_flashdata('success', $this->lang->line('admin_flash_company_deleted'));
        redirect('admin/manage_users');
    }

    // =========================================================================
    // MANAJEMEN PETUGAS & ADMIN (CRUD)
    // =========================================================================

    public function manage_officers(): void
    {
        $data['users'] = $this->User_model->get_all_officers_and_admins();
        $this->load->view('admin/manage_officers', $data);
    }

    public function add_officer(): void
    {
        $this->require_post();
        $rules = [
            ['field' => 'nama',     'label' => $this->lang->line('val_field_nama'),     'rules' => 'required|trim'],
            ['field' => 'email',    'label' => $this->lang->line('val_field_email'),    'rules' => 'required|trim|valid_email|max_length[100]|is_unique[users.email]'],
            ['field' => 'password', 'label' => $this->lang->line('val_field_password'), 'rules' => 'required|callback__password_strength'],
            ['field' => 'role',     'label' => $this->lang->line('val_field_role'),     'rules' => 'required|in_list[' . implode(',', OFFICER_ROLES) . ']'],
            ['field' => 'nip',      'label' => $this->lang->line('val_field_nip'),      'rules' => 'required|trim'],
            ['field' => 'no_hp',    'label' => $this->lang->line('val_field_no_hp'),    'rules' => 'required|trim'],
        ];
        if ( ! $this->_validate($rules, 'admin/manage_officers')) return;

        $insert_data = [
            'nama'       => $this->input->post('nama', TRUE),
            'email'      => strtolower($this->input->post('email', TRUE)),
            'password'   => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
            'role'       => $this->input->post('role'),
            'nip'        => $this->input->post('nip', TRUE),
            'no_hp'      => $this->input->post('no_hp', TRUE),
            'perusahaan' => '-',
            'alamat'     => '-',
            'is_active'  => 1,
        ];
        $new_id = $this->User_model->insert($insert_data);
        $this->_log('ADD_OFFICER', 'user', $new_id, "Menambahkan petugas baru: {$insert_data['nama']} (role {$insert_data['role']})");
        $this->session->set_flashdata('success', sprintf($this->lang->line('admin_flash_officer_added'), '<strong>' . e($insert_data['nama']) . '</strong>'));
        redirect('admin/manage_officers');
    }

    public function edit_officer(int $id): void
    {
        $data['user'] = $this->_get_officer_or_404($id);
        $this->load->view('admin/edit_officer', $data);
    }

    public function update_officer(int $id): void
    {
        $this->require_post();
        $before = $this->_get_officer_or_404($id);
        $rules = [
            ['field' => 'nama',  'label' => $this->lang->line('val_field_nama'),  'rules' => 'required|trim'],
            ['field' => 'nip',   'label' => $this->lang->line('val_field_nip'),   'rules' => 'required|trim'],
            ['field' => 'no_hp', 'label' => $this->lang->line('val_field_no_hp'), 'rules' => 'required|trim'],
            ['field' => 'role',  'label' => $this->lang->line('val_field_role'),  'rules' => 'required|in_list[' . implode(',', OFFICER_ROLES) . ']'],
        ];
        if ( ! $this->_validate($rules, "admin/edit_officer/$id")) return;

        $data = [
            'nama'      => $this->input->post('nama', TRUE),
            'nip'       => $this->input->post('nip', TRUE),
            'no_hp'     => $this->input->post('no_hp', TRUE),
            'role'      => $this->input->post('role'),
            'is_active' => $this->input->post('is_active') ? 1 : 0,
        ];
        $this->User_model->update_user($id, $data);
        $this->_log('EDIT_OFFICER', 'user', $id, "Mengedit data petugas ID $id: " . audit_diff($before, $data));
        $this->session->set_flashdata('success', $this->lang->line('admin_flash_officer_updated'));
        redirect('admin/manage_officers');
    }

    public function reset_officer_password(int $id): void
    {
        $this->require_action_token();
        $logged_in = (int) $this->session->userdata('user_id');
        if ($id === $logged_in) {
            $this->session->set_flashdata('error', $this->lang->line('admin_flash_use_profile'));
            redirect('admin/manage_officers');
            return;
        }
        $user = $this->_get_officer_or_404($id);
        $temp = generate_temp_password();
        $this->User_model->update_user($id, ['password' => password_hash($temp, PASSWORD_DEFAULT), 'session_token' => NULL]);
        $this->_log('RESET_OFFICER_PASSWORD', 'user', $id, "Reset password petugas {$user->nama}");
        $this->session->set_flashdata('success', 'Password <strong>' . e($user->nama) . '</strong> direset. '
            . 'Password sementara: <code>' . e($temp) . '</code>. Sampaikan langsung ke pemilik akun dan minta segera diganti.');
        redirect('admin/manage_officers');
    }

    public function toggle_officer_status($id = 0): void
    {
        $this->require_action_token();
        $id = (int) ($id ?: $this->uri->segment(3));
        if (empty($id)) show_404();

        $logged_in = (int) $this->session->userdata('user_id');
        if ($id === $logged_in) {
            $this->session->set_flashdata('error', $this->lang->line('admin_flash_cannot_deactivate_self'));
            redirect('admin/manage_officers');
            return;
        }
        $user = $this->_get_officer_or_404($id);
        $new_status = ($user->is_active == 1) ? 0 : 1;
        $label = $new_status ? $this->lang->line('admin_flash_activated') : $this->lang->line('admin_flash_deactivated');
        $this->User_model->update_user($id, ['is_active' => $new_status]);
        $this->_log('TOGGLE_OFFICER_STATUS', 'user', $id, "Petugas {$user->nama} (ID {$id}) {$label}");
        $this->session->set_flashdata('success', 'Akun petugas <strong>' . e($user->nama) . "</strong> berhasil {$label}.");
        redirect('admin/manage_officers');
    }

    public function delete_officer(int $id = 0): void
    {
        $this->require_action_token();
        if ( ! $id) show_404();
        $logged_in = (int) $this->session->userdata('user_id');
        if ($id === $logged_in) {
            $this->session->set_flashdata('error', $this->lang->line('admin_flash_cannot_delete_self'));
            redirect('admin/manage_officers');
            return;
        }
        if ($id === 1) {
            $this->session->set_flashdata('error', $this->lang->line('admin_flash_cannot_delete_main'));
            redirect('admin/manage_officers');
            return;
        }
        $user = $this->_get_officer_or_404($id);
        $this->User_model->delete_user($id);
        $this->_log('DELETE_OFFICER', 'user', $id, "Menghapus petugas {$user->nama}");
        $this->session->set_flashdata('success', 'Akun petugas <strong>' . e($user->nama) . '</strong> berhasil dihapus.');
        redirect('admin/manage_officers');
    }

    // =========================================================================
    // DATA TKA
    // =========================================================================

    public function semua_tka(): void
    {
        $data['all_tka'] = $this->Tka_model->get_all_with_company();
        $this->load->view('admin/semua_tka', $data);
    }

    public function detail_tka(int $id): void
    {
        $tka  = $this->_get_tka_or_404($id);
        $user = $this->User_model->get_by_id($tka->user_id);
        $data = [
            'tka'             => $tka,
            'perusahaan_nama' => $user ? $user->perusahaan : '-',
            'berkas'          => $this->Berkas_model->get_by_tka($id),
            'logs'            => $this->Approval_log_model->get_by_tka($id),
        ];
        $this->load->model('Mutasi_model');
        $data['riwayat'] = $this->Mutasi_model->riwayat($id);
        $this->load->view('admin/detail_tka', $data);
    }

    public function edit_tka(int $id): void
    {
        $data['tka']    = $this->_get_tka_or_404($id);
        $this->_deny_if_final($data['tka']);
        $data['berkas'] = $this->Berkas_model->get_by_tka($id);
        $this->load->view('admin/edit_tka', $data);
    }

    public function delete_tka(int $id): void
    {
        $this->require_action_token();
        $tka = $this->_get_tka_or_404($id);
        // Hapus TKA ikut menghapus riwayat approval (FK CASCADE) -> SELESAI dikunci
        $this->_deny_if_final($tka);
        $this->delete_tka_files($id, $this->Berkas_model->get_by_tka($id));
        $this->Tka_model->delete($id);
        $this->_log('DELETE_TKA', 'tka', $id, "Menghapus TKA {$tka->nama_tka}");
        $this->session->set_flashdata('success', $this->lang->line('admin_flash_tka_deleted'));
        redirect('admin/semua_tka');
    }

    // =========================================================================
    // NOMOR SURAT
    // =========================================================================

    public function edit_nomor_surat(int $tka_id): void
    {
        $data['tka'] = $this->_get_tka_or_404($tka_id);
        $user = $this->User_model->get_by_id($data['tka']->user_id);
        $data['tka']->perusahaan = $user ? $user->perusahaan : '-';
        $this->load->view('admin/edit_nomor_surat', $data);
    }

    public function update_nomor_surat(int $tka_id): void
    {
        $this->require_post();
        $tka = $this->_get_tka_or_404($tka_id);
        // Nomor surat hanya untuk pengajuan yang sudah disetujui penuh (sama dengan Operator)
        if ($tka->status !== 'SELESAI') {
            $this->session->set_flashdata('error', $this->lang->line('operator_flash_letter_edit_status'));
            redirect('admin/semua_tka');
        }
        $rules = [
            ['field' => 'nomor_surat_keluar',     'label' => 'Nomor Surat Keluar',     'rules' => 'required|trim|max_length[100]'],
            ['field' => 'nomor_surat_permohonan', 'label' => 'Nomor Surat Permohonan', 'rules' => 'required|trim|max_length[100]'],
        ];
        if ( ! $this->_validate($rules, "admin/edit_nomor_surat/$tka_id")) return;

        $this->Tka_model->update($tka_id, [
            'nomor_surat_keluar'     => $this->input->post('nomor_surat_keluar', TRUE),
            'nomor_surat_permohonan' => $this->input->post('nomor_surat_permohonan', TRUE),
            'surat_teks_approved'    => 1,
        ]);
        $this->_log('UPDATE_NOMOR_SURAT', 'tka', $tka_id, "Nomor surat TKA ID $tka_id: " . audit_diff($tka, [
            'nomor_surat_keluar'     => $this->input->post('nomor_surat_keluar', TRUE),
            'nomor_surat_permohonan' => $this->input->post('nomor_surat_permohonan', TRUE),
        ]));
        $this->load->library('pemberitahuan');
        $this->pemberitahuan->ke_user($tka->user_id, 'Nomor Surat Telah Ditentukan',
            "Nomor surat untuk TKA {$tka->nama_tka} sudah diisi. Suratnya bisa diunduh sekarang.",
            "user/detail/$tka_id", 'approval', ['wa' => TRUE]);
        $this->session->set_flashdata('success', $this->lang->line('admin_flash_letter_updated'));
        redirect('admin/semua_tka');
    }

    // =========================================================================
    // SURAT & EMAIL
    // =========================================================================

    public function kirim_notifikasi()
    {
        $data['perusahaan'] = $this->db->where('role', 'user')->get('users')->result();
        $this->load->view('admin/kirim_notifikasi', $data);
    }

    public function kirim_notifikasi_action()
    {
        $this->handle_send_notification_form('admin/kirim_notifikasi');
    }

    /** Unggah file tanda tangan, lalu (di Vercel) teruskan ke Supabase Storage. */
    private function store_upload($field)
    {
        if ( ! $this->upload->do_upload($field)) return FALSE;
        $d = $this->upload->data();

        // Periksa isi file (magic bytes, kode tersembunyi, antivirus)
        $this->load->library('file_scanner');
        $scan_error = $this->file_scanner->scan($d['full_path'], 'img');
        if ($scan_error !== NULL) {
            @unlink($d['full_path']);
            $this->_log('UPLOAD_REJECTED', null, null, "Berkas {$field} ditolak pemindai: {$scan_error}");
            $this->upload->set_error($scan_error, 'error');
            return FALSE;
        }

        $this->load->library('supabase_storage');
        if ( ! $this->supabase_storage->enabled()) return TRUE;

        $remote = 'uploads/' . basename(dirname($d['full_path'])) . '/' . $d['file_name'];
        $ok = $this->supabase_storage->upload($d['full_path'], $remote, $d['file_type']);
        @unlink($d['full_path']);
        if ( ! $ok) {
            $this->upload->set_error('Gagal menyimpan berkas ke penyimpanan.', 'error');
        }
        return $ok;
    }

    /** Hapus file tanda tangan lama (lokal & Supabase). */
    private function _remove_ttd_file(?string $path): void
    {
        if (empty($path) || strpos($path, 'uploads/ttd/') !== 0 || strpos($path, '..') !== FALSE) return;
        if (is_file(FCPATH . $path)) @unlink(FCPATH . $path);
        $this->load->library('supabase_storage');
        if ($this->supabase_storage->enabled()) $this->supabase_storage->delete($path);
    }

    // =========================================================================
    // PENGATURAN SURAT & TANDA TANGAN
    // =========================================================================

    public function upload_ttd(): void
    {
        $data['template'] = $this->Surat_template_model->get();
        $data['ttd_path'] = $this->Surat_template_model->get_ttd_path();
        $this->load->view('admin/upload_ttd', $data);
    }

    public function update_kepala_dinas(): void
    {
        $this->require_post();
        $this->Surat_template_model->update_template([
            'kepala_dinas'     => $this->input->post('kepala_dinas', TRUE),
            'nip_kepala_dinas' => $this->input->post('nip_kepala_dinas', TRUE),
        ]);
        $this->_log('UPDATE_KEPALA_DINAS', null, null, 'Memperbarui data Kepala Dinas');
        $this->session->set_flashdata('success', $this->lang->line('admin_flash_head_updated'));
        redirect('admin/upload_ttd');
    }

    public function do_upload_ttd(): void
    {
        $this->require_post();
        $upload_path = (env('VERCEL') ? sys_get_temp_dir() . '/uploads/' : FCPATH . 'uploads/') . 'ttd/';
        if ( ! is_dir($upload_path)) mkdir($upload_path, 0755, TRUE);
        $this->load->library('upload', [
            'upload_path'   => $upload_path,
            'allowed_types' => 'png|jpg|jpeg',
            'max_size'      => 1024,
            'detect_mime'   => TRUE,
            'file_name'     => 'ttd_kepala_dinas_' . time() . '_' . bin2hex(random_bytes(4)),
        ]);
        if ($this->store_upload('ttd_file')) {
            $file_path = 'uploads/ttd/' . $this->upload->data('file_name');
            $this->_remove_ttd_file($this->Surat_template_model->get_ttd_path());
            $this->Surat_template_model->update_ttd($file_path);
            $this->_log('UPLOAD_TTD', null, null, 'Mengunggah tanda tangan Kepala Dinas');
            $this->session->set_flashdata('success', $this->lang->line('admin_flash_ttd_uploaded'));
        } else {
            $this->session->set_flashdata('error', e(strip_tags($this->upload->display_errors('', ''))));
        }
        redirect('admin/upload_ttd');
    }

    public function delete_ttd(): void
    {
        $this->require_action_token();
        $this->_remove_ttd_file($this->Surat_template_model->get_ttd_path());
        $this->Surat_template_model->update_ttd(null);
        $this->_log('DELETE_TTD', null, null, 'Menghapus tanda tangan Kepala Dinas');
        $this->session->set_flashdata('success', $this->lang->line('admin_flash_ttd_deleted'));
        redirect('admin/upload_ttd');
    }

    // =========================================================================
    // DOWNLOAD SURAT (PDF & WORD)
    // =========================================================================

    public function download_surat_pdf(int $id): void
    {
        $tka = $this->_get_tka_or_404($id);
        $this->load->library('surat_service');
        $error_key = $this->surat_service->cek_siap_unduh($tka);
        if ($error_key !== NULL) {
            $this->session->set_flashdata('error', $this->lang->line('admin_flash_letter_error'));
            redirect('admin/semua_tka');
        }
        $this->_log('DOWNLOAD_SURAT', 'tka', $id, "Mengunduh surat TKA ID $id (PDF)");
        $this->surat_service->download_pdf($tka);
    }

    public function download_surat_word(int $id): void
    {
        $tka = $this->_get_tka_or_404($id);
        $this->load->library('surat_service');
        $error_key = $this->surat_service->cek_siap_unduh($tka);
        if ($error_key !== NULL) {
            $this->session->set_flashdata('error', $this->lang->line('admin_flash_letter_error'));
            redirect('admin/semua_tka');
        }
        $this->_log('DOWNLOAD_SURAT', 'tka', $id, "Mengunduh surat TKA ID $id");
        $this->surat_service->download_word($tka);
    }

    // =========================================================================
    // EKSPOR DATA
    // =========================================================================

    public function export_tka_csv(): void
    {
        $this->_log('EXPORT_TKA_CSV', null, null, 'Mengekspor data TKA ke CSV');
        $rows = $this->_get_export_tka_data();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="data_tka_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['No', 'Perusahaan', 'Nama TKA', 'Status', 'Tanggal Pengajuan', 'Passport No', 'KITAS No', 'STM No', 'RPTKA No', 'Jabatan', 'Tempat Lahir', 'Tanggal Lahir', 'Negara Asal', 'Lokasi Kerja']);
        $no = 1;
        // Awali sel yang dimulai = + - @ dengan apostrof agar tidak dieksekusi
        // sebagai rumus oleh Excel (cegah CSV Injection)
        $safe = function ($v) {
            $v = (string) $v;
            return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== FALSE) ? "'" . $v : $v;
        };
        foreach ($rows as $t) {
            fputcsv($out, array_map($safe, [
                $no++, $t->perusahaan, $t->nama_tka, $t->status, date('d-m-Y H:i', strtotime($t->created_at)),
                $t->passport_no ?? '', $t->kitas_no ?? '', $t->stm_no ?? '', $t->rptka_no ?? '', $t->jabatan ?? '',
                $t->tempat_lahir ?? '', $t->tanggal_lahir ? date('d-m-Y', strtotime($t->tanggal_lahir)) : '', $t->negara_asal ?? '', $t->lokasi_kerja ?? ''
            ]));
        }
        fclose($out);
        exit;
    }

    public function export_tka_xlsx(): void
    {
        $this->_log('EXPORT_TKA_XLSX', null, null, 'Mengekspor data TKA ke Excel dengan template');

        // Ambil data dari database
        $rows = $this->_get_export_tka_data();

        // Path file template (pastikan path benar)
        $templatePath = FCPATH . 'application/template/template_tka.xlsx';
        if (!file_exists($templatePath)) {
            log_message('error', 'Template Excel tidak ditemukan: ' . $templatePath);
            show_error('Template Excel tidak ditemukan. Hubungi administrator.', 500);
        }

        $this->load->library('excel_generator'); // untuk Excel_generator::write_cell (anti formula injection)
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($templatePath);
        $sheet = $spreadsheet->getActiveSheet();

        // Hapus semua baris data contoh (mulai baris 6 ke bawah)
        $highestRow = $sheet->getHighestRow();
        $startDataRow = 6;
        if ($highestRow >= $startDataRow) {
            $sheet->removeRow($startDataRow, $highestRow - $startDataRow + 1);
        }

        // Variabel untuk grouping perusahaan
        $currentRow = $startDataRow;
        $globalNo = 1;
        $prevPerusahaan = null;
        $noPerusahaan = 0;
        $noTkaInPerusahaan = 1;

        foreach ($rows as $t) {
            if ($prevPerusahaan !== $t->perusahaan) {
                $noPerusahaan++;
                $noTkaInPerusahaan = 1;
                $prevPerusahaan = $t->perusahaan;
            } else {
                $noTkaInPerusahaan++;
            }

            Excel_generator::write_cell($sheet, 'A' . $currentRow, $globalNo++);
            Excel_generator::write_cell($sheet, 'B' . $currentRow, $noPerusahaan);
            Excel_generator::write_cell($sheet, 'C' . $currentRow, $t->perusahaan);
            Excel_generator::write_cell($sheet, 'D' . $currentRow, $noTkaInPerusahaan);
            Excel_generator::write_cell($sheet, 'E' . $currentRow, $t->nama_tka);
            Excel_generator::write_cell($sheet, 'F' . $currentRow, $t->negara_asal ?? '');
            Excel_generator::write_cell($sheet, 'G' . $currentRow, $t->jabatan ?? '');
            Excel_generator::write_cell($sheet, 'H' . $currentRow, $t->jenis_usaha ?? '');
            Excel_generator::write_cell($sheet, 'I' . $currentRow, date('d-m-Y', strtotime($t->created_at)));
            Excel_generator::write_cell($sheet, 'J' . $currentRow, $this->_getLokasiKerja($t->lokasi_kerja ?? ''));
            Excel_generator::write_cell($sheet, 'K' . $currentRow, '');
            Excel_generator::write_cell($sheet, 'L' . $currentRow, '');
            Excel_generator::write_cell($sheet, 'M' . $currentRow, '');
            Excel_generator::write_cell($sheet, 'N' . $currentRow, '');
            Excel_generator::write_cell($sheet, 'O' . $currentRow, '');
            Excel_generator::write_cell($sheet, 'P' . $currentRow, $this->_getKeteranganTKA($t->status));
            Excel_generator::write_cell($sheet, 'Q' . $currentRow, '');

            $currentRow++;
        }

        // Download file
        $fileName = 'Data_TKA_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    // Helper functions (pastikan ada di dalam class Admin)
    private function _getLokasiKerja($lokasi)
    {
        $map = [
            'Bekasi' => 1,
            'Pusat'  => 2,
            'Prov'   => 3,
        ];
        return $map[$lokasi] ?? $lokasi;
    }

    private function _getKeteranganTKA($status)
    {
        $map = [
            'DRAFT' => 'Draft',
            'MENUNGGU_KASI' => 'Menunggu Kasi',
            'MENUNGGU_KABID' => 'Menunggu Kabid',
            'MENUNGGU_SEKDIS' => 'Menunggu Sekdis',
            'MENUNGGU_KADIS' => 'Menunggu Kadis',
            'SELESAI' => 'Selesai',
            'DITOLAK' => 'Ditolak',
        ];
        return $map[$status] ?? 'Proses';
    }

    public function export_perusahaan_xlsx(): void
    {
        $this->_log('EXPORT_PERUSAHAAN_XLSX', null, null, 'Mengekspor data perusahaan ke Excel');
        $data = $this->User_model->get_all_companies();
        $this->load->library('excel_generator');
        $this->excel_generator->generate_perusahaan($data, 'Data_Perusahaan');
    }

    // =========================================================================
    // LAPORAN BULANAN
    // =========================================================================

    public function laporan(): void
    {
        $data['bulan'] = date('m');
        $data['tahun'] = date('Y');
        $this->load->view('admin/laporan_form', $data);
    }

    public function laporan_bulanan(): void
    {
        // Validasi: bulan 1-12, tahun 2000-2100 (nilai lain diganti bulan/tahun ini)
        $bulan = (int) ($this->input->get('bulan') ?: date('m'));
        $tahun = (int) ($this->input->get('tahun') ?: date('Y'));
        if ($bulan < 1 || $bulan > 12)       $bulan = (int) date('m');
        if ($tahun < 2000 || $tahun > 2100)  $tahun = (int) date('Y');
        $bulan = sprintf('%02d', $bulan);
        $start_date = "$tahun-$bulan-01";
        $end_date = date('Y-m-t 23:59:59', strtotime($start_date));
        $rows = $this->Tka_model->get_by_date_range($start_date, $end_date);
        $data = [
            'tka' => $rows,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'bulan_nama' => nama_bulan($bulan),
            'template'   => $this->Surat_template_model->get(), // nama & NIP Kepala Dinas untuk TTD
        ];
        $this->_log('CETAK_LAPORAN', null, null, "Cetak laporan bulanan $bulan-$tahun");
        $this->load->library('Pdf_generator');
        $html = $this->load->view('admin/laporan_bulanan_pdf', $data, true);
        // Kertas F4 210 × 330 mm (595,28 × 935,43 pt), landscape
        $this->pdf_generator->generate_from_html($html, "Laporan_Bulanan_{$tahun}-{$bulan}.pdf", 'landscape', [0, 0, 595.28, 935.43]);
    }

    // =========================================================================
    // LOG AKTIVITAS
    // =========================================================================

    public function logs(): void
    {
        $data['logs']    = $this->Admin_log_model->get_all_logs(1000);
        $data['actions'] = $this->Admin_log_model->get_actions();
        $this->load->view('admin/logs', $data);
    }

    // =========================================================================
    // PENGATURAN SLA
    // =========================================================================

    public function sla(): void
    {
        $data['sla_list'] = $this->Sla_model->get_all();
        $this->load->view('admin/sla', $data);
    }

    public function update_sla(): void
    {
        $this->require_post();
        foreach ([1, 2, 3, 4] as $level) {
            $sla_jam = (int) $this->input->post("sla_jam_{$level}");
            $reminder_jam = $this->input->post("reminder_jam_{$level}");

            if ($sla_jam <= 0) {
                $this->session->set_flashdata('error', "Jam SLA untuk level {$level} tidak valid.");
                redirect('admin/sla');
                return;
            }

            if ($reminder_jam !== '' && $reminder_jam !== null) {
                $reminder_jam = (int) $reminder_jam;
                if ($reminder_jam < 0 || $reminder_jam > $sla_jam) {
                    $this->session->set_flashdata('error', "Reminder level {$level} tidak valid (harus antara 0 dan SLA).");
                    redirect('admin/sla');
                    return;
                }
            } else {
                $reminder_jam = null;
            }

            // Simpan langsung per level — bukan batch
            $this->Sla_model->update($level, [
                'sla_jam'      => $sla_jam,
                'reminder_jam' => $reminder_jam
            ]);
        }

        $this->_log('UPDATE_SLA', null, null, 'Memperbarui pengaturan SLA approval');
        $this->session->set_flashdata('success', $this->lang->line('admin_flash_sla_saved'));
        redirect('admin/sla');
    }

    // =========================================================================
    // NOTIFIKASI — API ENDPOINT
    // =========================================================================

    public function get_notifications(): void
    {
        $admin_id = (int) $this->session->userdata('user_id');
        $system_notifs = $this->db->select('id, title, message, is_read, created_at, "system" AS type')
            ->where('user_id', $admin_id)->order_by('created_at', 'DESC')->limit(30)->get('notifications')->result();
        $unread_chats = $this->db->select('m.id, CONCAT("Pesan dari ", u.perusahaan) AS title, m.message, m.is_read_admin AS is_read, m.created_at, "chat" AS type')
            ->from('chat_messages m')->join('users u', 'u.id = m.from_user_id')
            ->where('m.is_read_admin', 0)->where('u.role', 'user')
            ->order_by('m.created_at', 'DESC')->limit(20)->get()->result();
        $all = array_merge($system_notifs, $unread_chats);
        usort($all, fn($a, $b) => strtotime($b->created_at) - strtotime($a->created_at));
        $all = array_slice($all, 0, 40);
        $unread_count = count(array_filter($all, fn($n) => (int) $n->is_read === 0));
        $this->json_response(['unread_count' => $unread_count, 'notifications' => $all]);
    }

    public function mark_notif_read(int $id): void
    {
        $this->Notification_model->mark_as_read($id, $this->current_user_id());
        $this->json_response(['status' => 'ok']);
    }

    public function mark_all_notif_read(): void
    {
        $this->Notification_model->mark_all_read($this->current_user_id());
        $this->json_response(['status' => 'ok']);
    }

    // =========================================================================
    // POLLING — Pengajuan Baru
    // =========================================================================

    public function check_new_submissions(): void
    {
        $last_id = $this->session->userdata('last_tka_id');
        if ( ! $last_id) {
            $max_id = $this->Tka_model->get_max_id();
            $this->session->set_userdata('last_tka_id', $max_id);
            $this->json_response(['status' => 'init']);
            return;
        }
        $new_tka = $this->Tka_model->get_new_submissions($last_id);
        if (empty($new_tka)) {
            $this->json_response(['status' => 'no_new']);
            return;
        }
        $this->session->set_userdata('last_tka_id', max(array_column($new_tka, 'id')));
        $count = count($new_tka);
        $first = $new_tka[0];
        $msg = ($count === 1) ? "Pengajuan baru dari {$first->perusahaan}: {$first->nama_tka}" : "Ada {$count} pengajuan TKA baru";
        $this->json_response(['status' => 'new', 'message' => $msg, 'count' => $count]);
    }

    /** Simpan koreksi data detail TKA oleh admin (form admin/edit_tka). */
    public function save_detail(int $id): void
    {
        $this->require_post();
        $tka = $this->_get_tka_or_404($id);
        $this->_deny_if_final($tka);

        if ( ! $this->_validate(Tka_model::detail_rules(TRUE), "admin/edit_tka/$id")) return;

        $detail = Tka_model::detail_from_input($this->input);
        if ($this->Tka_model->update_detail($id, $detail)) {
            $this->_log('EDIT_TKA', 'tka', $id, "Mengedit data TKA ID $id (status {$tka->status}): " . audit_diff($tka, $detail));
            $this->session->set_flashdata('success', $this->lang->line('admin_flash_tka_save_success'));
        } else {
            $this->session->set_flashdata('error', $this->lang->line('admin_flash_tka_save_failed'));
        }
        redirect('admin/semua_tka');
    }

    /** Callback form_validation: kebijakan kekuatan password. */
    public function _password_strength($password): bool
    {
        $error = password_policy_error($password);
        if ($error !== NULL) {
            $this->form_validation->set_message('_password_strength', $error);
            return FALSE;
        }
        return TRUE;
    }
}
