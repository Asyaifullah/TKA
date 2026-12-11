<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * MY_Controller — Base controller untuk seluruh halaman SITLAKEB TKA.
 *
 * Tanggung jawab:
 *  1. Mengirim header keamanan HTTP di setiap respons.
 *  2. Mengatur bahasa (Indonesia / English) dari session.
 *  3. Menyediakan fungsi bantu keamanan yang dipakai controller turunan:
 *       - require_login(), require_role()  → kontrol akses (OWASP A01)
 *       - require_post(), require_action_token() → anti-CSRF untuk aksi
 *       - json_response()
 *       - delete_tka_files() → hapus berkas unggahan (lokal & Supabase)
 *
 * Semua controller halaman WAJIB extends MY_Controller, bukan CI_Controller.
 */
class MY_Controller extends CI_Controller {

    /** @var string Bahasa aktif: 'indonesian' | 'english' */
    protected $current_lang;

    /** @var string[] */
    protected $available_languages = ['indonesian', 'english'];

    /** @var string[] File bahasa yang dimuat untuk semua halaman */
    private $lang_files = [
        'common', 'auth', 'dashboard', 'sidebar', 'tka', 'admin',
        'approval', 'notification', 'chat', 'user', 'validation', 'layout', 'home',
    ];

    public function __construct() {
        parent::__construct();

        $this->send_security_headers();
        $this->db->query("SET time_zone = '+07:00'");
        $this->init_language();
    }

    // =====================================================================
    // HEADER KEAMANAN
    // =====================================================================

    /**
     * Header standar OWASP Secure Headers Project. Dikirim dari PHP agar
     * tetap berlaku di Apache maupun Vercel.
     */
    private function send_security_headers() {
        if (is_cli() || headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        // CSP: skrip/style/font hanya dari aplikasi ini + CDN yang memang dipakai.
        // Skrip yang disisipkan penyerang dari domain lain tidak akan dijalankan,
        // data tidak bisa dikirim (connect/form) ke domain lain.
        // 'unsafe-inline' masih diperlukan karena view memakai <script> & onclick inline.
        $cdn = 'https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://code.jquery.com';
        header('Content-Security-Policy: '
            . "default-src 'self'; "
            . "script-src 'self' 'unsafe-inline' {$cdn}; "
            . "style-src 'self' 'unsafe-inline' {$cdn} https://fonts.googleapis.com; "
            . "font-src 'self' data: {$cdn} https://fonts.gstatic.com; "
            . "img-src 'self' data: blob:; "
            . "connect-src 'self'; "
            . "frame-src 'self'; "
            . "frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self'");
        header_remove('X-Powered-By');

        if ($this->config->item('cookie_secure')) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        // Halaman berisi data pribadi tidak boleh disimpan di cache browser/proxy
        if ($this->session->userdata('logged_in')) {
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
            header('Pragma: no-cache');
        }
    }

    // =====================================================================
    // BAHASA
    // =====================================================================

    private function init_language() {
        $this->current_lang = $this->session->userdata('site_lang');

        if (empty($this->current_lang) || ! in_array($this->current_lang, $this->available_languages, TRUE)) {
            $this->current_lang = 'indonesian';
            $this->session->set_userdata('site_lang', 'indonesian');
        }

        $this->config->set_item('language', $this->current_lang);
        foreach ($this->lang_files as $file) {
            $this->lang->load($file, $this->current_lang);
        }
    }

    // =====================================================================
    // KONTROL AKSES
    // =====================================================================

    /**
     * Pastikan pengguna sudah login; jika belum, arahkan ke halaman login.
     */
    protected function require_login() {
        if ( ! $this->session->userdata('logged_in')) {
            redirect('auth/login');
        }

        // Batas umur sesi (absolut), walau pengguna terus aktif
        $login_at = (int) $this->session->userdata('login_at');
        if ($login_at === 0 || time() - $login_at > SESSION_ABSOLUTE_SECONDS) {
            $this->force_logout('Sesi Anda sudah berakhir. Silakan login kembali.');
        }

        // Status & role dicek ulang ke database di setiap request: akun yang
        // dinonaktifkan / diubah role-nya oleh admin langsung kehilangan akses.
        $query = $this->db->select('is_active, role, session_token')
                          ->where('id', $this->current_user_id())
                          ->get('users');
        $single_session = TRUE;
        if ($query === FALSE) {
            // Kolom users.session_token belum ada (migrasi 2026_12_12 belum
            // dijalankan). Jangan sampai seluruh halaman error 500: tetap cek
            // status & role, lewati pembatasan satu perangkat.
            log_message('error', 'users.session_token tidak ada: jalankan database/migrations/2026_12_12_single_session.sql');
            $single_session = FALSE;
            $query = $this->db->select('is_active, role')
                              ->where('id', $this->current_user_id())
                              ->get('users');
        }
        $row = $query ? $query->row() : NULL;
        if ( ! $row || (int) $row->is_active !== 1 || $row->role !== $this->session->userdata('role')) {
            $this->audit('SESSION_REVOKED', 'user', $this->current_user_id(), 'Sesi dihentikan: akun nonaktif / role berubah / dihapus');
            $this->force_logout('Akses akun Anda telah berubah. Silakan login kembali atau hubungi admin.');
        }

        // Satu akun = satu perangkat. Penanda sesi berubah bila akun login di
        // perangkat lain, atau dikosongkan bila password diganti/direset.
        if ( ! $single_session) {
            return;
        }
        $mine = (string) $this->session->userdata('session_token');
        if ($mine === '' || $row->session_token === NULL
            || ! hash_equals((string) $row->session_token, hash('sha256', $mine))) {
            $reason = $row->session_token === NULL ? 'password diganti/direset atau sudah logout' : 'akun login di perangkat lain';
            $this->audit('SESSION_REPLACED', 'user', $this->current_user_id(), "Sesi dihentikan: {$reason}");
            $this->force_logout($row->session_token === NULL
                ? 'Sesi Anda berakhir karena password akun diganti. Silakan login kembali.'
                : 'Akun Anda baru saja login di perangkat lain, sehingga sesi di perangkat ini diakhiri. Bila itu bukan Anda, segera ganti password.');
        }
    }

    /** Hancurkan sesi lalu kembali ke halaman login dengan pesan. */
    protected function force_logout($message) {
        // Kosongkan semua data sesi + ganti ID (data sesi lama dihapus dari DB),
        // lalu bawa pesan lewat flashdata di sesi baru yang kosong.
        $this->session->unset_userdata(array_keys($this->session->userdata()));
        $this->session->sess_regenerate(TRUE);
        $this->session->set_flashdata('error', $message);
        redirect('auth/login');
    }

    /**
     * Pastikan pengguna login DAN memiliki salah satu role yang diizinkan.
     *
     * @param string|string[] $roles
     */
    protected function require_role($roles) {
        $this->require_login();
        if ( ! in_array($this->session->userdata('role'), (array) $roles, TRUE)) {
            redirect('auth/login');
        }
    }

    /** ID pengguna yang sedang login. */
    protected function current_user_id() {
        return (int) $this->session->userdata('user_id');
    }

    // =====================================================================
    // ANTI-CSRF UNTUK AKSI
    // =====================================================================

    /**
     * Aksi yang mengubah data hanya boleh lewat POST (token CSRF dicek
     * otomatis oleh CodeIgniter).
     */
    protected function require_post() {
        if ($this->input->method() !== 'post') {
            show_error('Metode tidak diizinkan.', 405);
        }
    }

    /**
     * Untuk aksi lewat link (GET) seperti hapus/reset/aktifkan:
     * link wajib dibuat dengan action_url() sehingga membawa token sesi.
     * Request POST sudah dilindungi CSRF bawaan CodeIgniter.
     */
    protected function require_action_token() {
        if ($this->input->method() === 'post') {
            return;
        }
        $given    = (string) $this->input->get('_t');
        $expected = (string) $this->session->userdata('action_token');
        if ($expected === '' || ! hash_equals($expected, $given)) {
            show_error('Permintaan tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.', 403);
        }
    }

    // =====================================================================
    // AUDIT LOG
    // =====================================================================

    /**
     * Catat aktivitas ke tabel admin_logs (jejak audit seluruh pengguna).
     *
     * @param string      $action      Kode aksi, mis. LOGIN_SUCCESS, UPLOAD_BERKAS
     * @param string|null $target_type user | tka | berkas | system
     * @param int|null    $target_id
     * @param string      $description Keterangan singkat (JANGAN berisi password/OTP)
     * @param string|null $actor_name  Nama pelaku bila belum login (mis. email yang dicoba)
     */
    protected function audit($action, $target_type = NULL, $target_id = NULL, $description = '', $actor_name = NULL) {
        $this->load->model('Admin_log_model');
        $uid  = $this->current_user_id();
        $role = (string) $this->session->userdata('role');
        $name = $actor_name !== NULL ? $actor_name : (string) $this->session->userdata('nama');

        $this->Admin_log_model->add_log([
            'admin_id'    => $uid > 0 ? $uid : NULL,
            'admin_name'  => mb_substr(($name !== '' ? $name : 'tamu') . ($role !== '' && $actor_name === NULL ? " ({$role})" : ''), 0, 100),
            'action'      => mb_substr($action, 0, 100),
            'target_type' => $target_type,
            'target_id'   => $target_id !== NULL ? (int) $target_id : NULL,
            'description' => mb_substr((string) $description, 0, 2000),
            'ip_address'  => $this->input->ip_address(),
        ]);
    }

    // =====================================================================
    // UTILITAS
    // =====================================================================

    /**
     * Kirim respons JSON (untuk endpoint AJAX).
     *
     * @param mixed $data
     * @param int   $status Kode HTTP
     */
    protected function json_response($data, $status = 200) {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json')
            ->set_header('X-CSRF-Token: ' . $this->security->get_csrf_hash())
            ->set_output(json_encode($data));
    }

    /**
     * Proses formulir "Kirim Notifikasi" (dipakai Admin dan Operator).
     * Field POST: send_mode (all|single), user_id, title, message, link.
     *
     * @param string $redirect_to URI kembali setelah selesai
     */
    protected function handle_send_notification_form($redirect_to) {
        $this->require_post();
        $this->load->model('Notification_model');

        $this->form_validation->set_rules('send_mode', 'Mode', 'required|in_list[all,single]');
        $this->form_validation->set_rules('title', 'Judul', 'required|trim|max_length[255]');
        $this->form_validation->set_rules('message', 'Pesan', 'required|trim|max_length[5000]');
        $this->form_validation->set_rules('link', 'Link', 'trim|max_length[255]');
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect($redirect_to);
        }

        $title   = $this->input->post('title', TRUE);
        $message = $this->input->post('message', TRUE);
        $link    = trim((string) $this->input->post('link', TRUE));
        // Link hanya boleh ke halaman aplikasi ini (cegah phishing via notifikasi)
        $link    = ($link !== '') ? safe_internal_url($link) : NULL;

        if ($this->input->post('send_mode') === 'all') {
            $count = $this->Notification_model->add_to_role('user', $title, $message, $link);
            if ($count === 0) {
                $this->session->set_flashdata('error', $this->lang->line('admin_flash_no_company'));
            } else {
                $this->session->set_flashdata('success', sprintf($this->lang->line('admin_flash_notif_sent_count'), $count));
            }
            redirect($redirect_to);
        }

        $user_id = (int) $this->input->post('user_id', TRUE);
        $target  = $user_id ? $this->db->where('id', $user_id)->where('role', 'user')->get('users')->row() : NULL;
        if ( ! $target) {
            $this->session->set_flashdata('error', $this->lang->line('admin_flash_select_company'));
            redirect($redirect_to);
        }

        $this->Notification_model->add($target->id, $title, $message, $link);
        $this->session->set_flashdata('success', $this->lang->line('admin_flash_notif_sent_selected'));
        redirect($redirect_to);
    }

    /**
     * Hapus semua berkas unggahan milik satu pengajuan TKA,
     * baik di folder uploads/ lokal maupun di Supabase Storage.
     *
     * @param int         $tka_id
     * @param object|null $berkas Baris tabel berkas (opsional)
     */
    protected function delete_tka_files($tka_id, $berkas = NULL) {
        $tka_id = (int) $tka_id;
        if ($tka_id <= 0) {
            return;
        }

        $this->load->library('supabase_storage');
        if ($berkas && $this->supabase_storage->enabled()) {
            foreach ((array) $berkas as $column => $file) {
                if (in_array($column, ['id', 'tka_id'], TRUE) || empty($file)) {
                    continue;
                }
                $this->supabase_storage->delete('uploads/' . $tka_id . '/' . basename($file));
            }
        }

        $dir = FCPATH . 'uploads/' . $tka_id;
        if ( ! is_dir($dir)) {
            return;
        }
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getRealPath()) : @unlink($item->getRealPath());
        }
        @rmdir($dir);
    }
}
