<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Files — menyajikan berkas unggahan (/uploads/...) setelah cek hak akses.
 *
 * URL: /berkas/{folder}/{nama_file}  (lihat routes.php & .htaccess)
 *   - folder angka = ID pengajuan TKA (dokumen pribadi TKA)
 *   - folder "ttd" = tanda tangan Kepala Dinas
 *
 * Aturan akses (OWASP A01 Broken Access Control):
 *   - Wajib login.
 *   - Perusahaan HANYA boleh membuka berkas pengajuan miliknya sendiri.
 *   - Pegawai Disnaker boleh membuka semua berkas pengajuan.
 *   - Setiap akses berkas TKA dicatat di audit log.
 *
 * Sumber berkas: Supabase Storage (bila aktif), lalu folder uploads/ lokal.
 */
class Files extends MY_Controller {

    const ALLOWED_EXT = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

    public function __construct() {
        parent::__construct();
        // Tanpa login: 404 (tidak membocorkan bahwa berkas ada)
        if ( ! $this->session->userdata('logged_in')) {
            show_404();
        }
        // Akun yang dinonaktifkan / berubah role langsung kehilangan akses berkas
        $this->require_login();
    }

    public function serve() {
        // Contoh segmen: [uploads, 49, 49_foto_123.jpg]
        $segments = array_map('rawurldecode', $this->uri->segment_array());
        if (count($segments) !== 3) {
            show_404();
        }

        list(, $folder, $filename) = array_values($segments);
        if ( ! preg_match('/^[A-Za-z0-9_\-]+$/', $folder) || ! preg_match('/^[A-Za-z0-9_\-]+\.[A-Za-z0-9]+$/', $filename)) {
            show_404();
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if ( ! isset(self::ALLOWED_EXT[$ext])) {
            show_404();
        }

        if ( ! $this->can_access_folder($folder)) {
            show_404();
        }

        $path = 'uploads/' . $folder . '/' . $filename;
        $body = NULL;

        $this->load->library('supabase_storage');
        $file = $this->supabase_storage->get($path);
        if ($file !== FALSE) {
            $body = $file['body'];
        } elseif (is_file(FCPATH . $path)) {
            $body = file_get_contents(FCPATH . $path);
        }
        if ($body === NULL) {
            show_404();
        }

        // Jejak akses dokumen pribadi TKA (siapa membuka berkas apa, kapan)
        if (ctype_digit($folder)) {
            $this->audit('VIEW_BERKAS', 'tka', (int) $folder, 'Membuka/mengunduh berkas ' . $filename);
        }

        $this->output
            ->set_content_type(self::ALLOWED_EXT[$ext])
            ->set_header('Content-Disposition: inline; filename="' . $filename . '"')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_header('Cache-Control: private, no-store, max-age=0')
            ->set_output($body);
    }

    /**
     * Cek apakah pengguna yang login boleh membuka berkas di folder ini.
     */
    private function can_access_folder($folder) {
        $role = $this->session->userdata('role');

        // Pegawai Disnaker: semua folder
        if (in_array($role, OFFICER_ROLES, TRUE)) {
            return TRUE;
        }

        // Perusahaan: hanya folder pengajuan miliknya sendiri (tidak termasuk ttd)
        if ($role === 'user' && ctype_digit($folder)) {
            $this->load->model('Tka_model');
            $tka = $this->Tka_model->get_by_id((int) $folder);
            return $tka && (int) $tka->user_id === $this->current_user_id();
        }
        return FALSE;
    }
}
