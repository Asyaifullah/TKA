<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Auth — login, registrasi perusahaan (dengan OTP email), lupa password, logout.
 *
 * Kontrol keamanan (OWASP ASVS V2 & V3):
 *  - Pesan error login seragam → tidak membocorkan email mana yang terdaftar.
 *  - Rate limit per IP dan per akun → mencegah brute force.
 *  - Session ID diganti setelah login (cegah session fixation).
 *  - OTP dibuat dengan random_int (kriptografis), berlaku 3 menit, maks 5 kali salah.
 *  - Jawaban pertanyaan keamanan disimpan sebagai hash.
 *  - Kredensial SMTP dibaca dari .env, tidak ditulis di kode.
 */
class Auth extends MY_Controller {

    const OTP_TTL_SECONDS      = 180;  // masa berlaku OTP: 3 menit
    const OTP_MAX_ATTEMPTS     = 5;    // salah OTP maksimal sebelum harus kirim ulang
    const RESET_TTL_SECONDS    = 600;  // waktu mengisi password baru setelah verifikasi: 10 menit
    const LOGIN_LIMIT_PER_IP   = 10;   // per 15 menit
    const LOGIN_LIMIT_PER_USER = 5;    // per 15 menit
    const LOGIN_LOCK_MINUTES   = 15;

    /** Pertanyaan palsu untuk email yang tidak terdaftar (anti user enumeration). */
    const DECOY_QUESTION = 'Apa nama hewan peliharaan pertama Anda?';

    public function __construct() {
        parent::__construct();
        $this->load->model(['User_model', 'Security_attempts_model']);
        $this->load->library(['rate_limit', 'email']);
    }

    // =====================================================================
    // LOGIN / LOGOUT
    // =====================================================================

    public function login() {
        if ($this->session->userdata('logged_in')) {
            redirect('dashboard');
        }
        $this->load->view('auth/login');
    }

    public function do_login() {
        $this->require_post();

        $email    = strtolower(trim((string) $this->input->post('email', TRUE)));
        $password = (string) $this->input->post('password');
        $generic_error = 'Email atau password salah.';

        if ($this->rate_limit->is_limited('login_ip', self::LOGIN_LIMIT_PER_IP)
            || $this->rate_limit->is_limited('login_user', self::LOGIN_LIMIT_PER_USER, self::LOGIN_LOCK_MINUTES, $email)) {
            $this->session->set_flashdata('error', 'Terlalu banyak percobaan login. Coba lagi setelah ' . self::LOGIN_LOCK_MINUTES . ' menit.');
            redirect('auth/login');
        }

        $user = ($email !== '') ? $this->User_model->get_by_email($email) : NULL;

        // password_verify tetap dijalankan walau user tidak ada, agar waktu respons
        // sama (cegah tebak email lewat perbedaan waktu / timing attack).
        $hash  = $user ? $user->password : '$2y$12$FJd27iiochLW5xCaSCYnXOY0rlbdJ5U01nMjQgSGGt2rfnMbFXEDe';
        $valid = password_verify($password, $hash) && $user;

        if ( ! $valid) {
            $this->rate_limit->add_attempt('login_ip', self::LOGIN_LOCK_MINUTES);
            $this->rate_limit->add_attempt('login_user', self::LOGIN_LOCK_MINUTES, $email);
            $this->session->set_flashdata('error', $generic_error);
            redirect('auth/login');
        }

        if ((int) $user->is_active === 0) {
            $this->session->set_flashdata('error', 'Akun Anda telah dinonaktifkan. Hubungi admin.');
            redirect('auth/login');
        }

        // Upgrade hash otomatis bila algoritma/biaya default PHP berubah
        if (password_needs_rehash($user->password, PASSWORD_DEFAULT)) {
            $this->User_model->update_password($user->id, password_hash($password, PASSWORD_DEFAULT));
        }

        $this->rate_limit->reset_attempts('login_user', $email);

        // Ganti session ID SEBELUM menyimpan identitas (cegah session fixation)
        $this->session->sess_regenerate(TRUE);
        $this->session->set_userdata([
            'logged_in'  => TRUE,
            'user_id'    => (int) $user->id,
            'nama'       => $user->nama,
            'role'       => $user->role,
            'perusahaan' => $user->perusahaan,
        ]);
        redirect('dashboard');
    }

    public function logout() {
        $this->session->sess_destroy();
        redirect('auth/login');
    }

    // =====================================================================
    // REGISTRASI PERUSAHAAN + OTP
    // =====================================================================

    public function register() {
        $this->load->view('auth/register');
    }

    public function do_register() {
        $this->require_post();

        if ($this->rate_limit->is_limited('register', 3, 60)) {
            $this->session->set_flashdata('error', 'Terlalu banyak pendaftaran. Coba lagi nanti.');
            redirect('auth/register');
        }

        $this->form_validation->set_rules('nama', 'Nama', 'required|trim|max_length[100]');
        $this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|max_length[100]|is_unique[users.email]');
        $this->form_validation->set_rules('password', 'Password', 'required|callback__password_strength');
        $this->form_validation->set_rules('perusahaan', 'Perusahaan', 'required|trim|max_length[150]');
        $this->form_validation->set_rules('alamat', 'Alamat', 'required|trim|max_length[500]');
        $this->form_validation->set_rules('no_hp', 'No HP', 'required|trim|numeric|min_length[8]|max_length[20]');
        $this->form_validation->set_rules('security_question', 'Pertanyaan Keamanan', 'required|trim|max_length[255]');
        $this->form_validation->set_rules('security_answer', 'Jawaban Keamanan', 'required|trim|min_length[2]|max_length[100]');

        $this->form_validation->set_message('numeric', 'Nomor Handphone harus berupa angka.');
        $this->form_validation->set_message('is_unique', 'Email sudah terdaftar.');

        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('auth/register');
        }

        $temp_data = [
            'nama'              => $this->input->post('nama', TRUE),
            'email'             => strtolower($this->input->post('email', TRUE)),
            'password'          => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
            'perusahaan'        => $this->input->post('perusahaan', TRUE),
            'alamat'            => $this->input->post('alamat', TRUE),
            'no_hp'             => $this->input->post('no_hp', TRUE),
            'security_question' => $this->input->post('security_question', TRUE),
            'security_answer'   => User_model::hash_answer($this->input->post('security_answer', TRUE)),
        ];

        $otp = $this->generate_otp();
        if ( ! $this->send_otp_email($temp_data['email'], $otp)) {
            $this->session->set_flashdata('error', 'Gagal mengirim kode OTP ke email. Silakan coba lagi beberapa saat lagi.');
            redirect('auth/register');
        }

        $this->rate_limit->add_attempt('register', 60);
        $this->session->set_userdata('temp_registration', $temp_data);
        $this->store_otp($otp);

        $this->session->set_flashdata('success', 'Kode OTP telah dikirim ke email Anda.');
        redirect('auth/otp_form');
    }

    public function otp_form() {
        if ( ! $this->session->userdata('temp_registration')) {
            redirect('auth/register');
        }
        $remaining = (int) $this->session->userdata('otp_expiry') - time();
        $data['remaining_seconds'] = max(0, $remaining);
        $this->load->view('auth/otp_form', $data);
    }

    public function verify_otp() {
        $this->require_post();

        $temp_data = $this->session->userdata('temp_registration');
        if ( ! $temp_data) {
            redirect('auth/register');
        }

        $otp_hash   = (string) $this->session->userdata('otp_hash');
        $otp_expiry = (int) $this->session->userdata('otp_expiry');
        $attempts   = (int) $this->session->userdata('otp_attempts');

        if ($otp_hash === '' || $otp_expiry === 0) {
            $this->session->set_flashdata('error', 'Sesi OTP tidak valid. Silakan daftar ulang.');
            redirect('auth/register');
        }
        if (time() > $otp_expiry) {
            $this->session->set_flashdata('error', 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang.');
            redirect('auth/otp_form');
        }
        if ($attempts >= self::OTP_MAX_ATTEMPTS) {
            $this->session->set_flashdata('error', 'Terlalu banyak kode salah. Silakan kirim ulang OTP.');
            redirect('auth/otp_form');
        }

        $otp_input = preg_replace('/\D/', '', (string) $this->input->post('otp', TRUE));
        if ( ! hash_equals($otp_hash, hash('sha256', $otp_input))) {
            $this->session->set_userdata('otp_attempts', $attempts + 1);
            $this->session->set_flashdata('error', 'Kode OTP salah.');
            redirect('auth/otp_form');
        }

        // Email bisa saja didaftarkan pihak lain selama menunggu OTP
        if ($this->User_model->get_by_email($temp_data['email'])) {
            $this->clear_registration_session();
            $this->session->set_flashdata('error', 'Email sudah terdaftar. Silakan login.');
            redirect('auth/login');
        }

        $this->User_model->insert(array_merge($temp_data, [
            'role'      => 'user',
            'is_active' => 1,
        ]));

        $this->clear_registration_session();
        $this->session->set_flashdata('success', 'Verifikasi berhasil! Silakan login.');
        redirect('auth/login');
    }

    public function resend_otp() {
        $temp_data = $this->session->userdata('temp_registration');
        if ( ! $temp_data || empty($temp_data['email'])) {
            redirect('auth/register');
        }

        if ($this->rate_limit->is_limited('resend_otp', 3, 10)) {
            $this->session->set_flashdata('error', 'Terlalu banyak permintaan kirim ulang. Coba lagi setelah 10 menit.');
            redirect('auth/otp_form');
        }

        $otp = $this->generate_otp();
        if ( ! $this->send_otp_email($temp_data['email'], $otp)) {
            $this->session->set_flashdata('error', 'Gagal mengirim ulang OTP ke email. Coba lagi beberapa saat lagi.');
            redirect('auth/otp_form');
        }

        $this->store_otp($otp);
        $this->rate_limit->add_attempt('resend_otp', 10);
        $this->session->set_flashdata('success', 'Kode OTP baru telah dikirim ke email Anda.');
        redirect('auth/otp_form');
    }

    // =====================================================================
    // LUPA PASSWORD (pertanyaan keamanan)
    // =====================================================================

    public function forgot_password() {
        $this->load->view('auth/forgot_password');
    }

    /**
     * Langkah 1: tampilkan pertanyaan keamanan untuk email yang dimasukkan.
     * Untuk email yang TIDAK terdaftar ditampilkan pertanyaan palsu, agar
     * penyerang tidak bisa mengetahui email mana yang terdaftar.
     */
    public function verify_security() {
        $email = strtolower(trim((string) $this->input->post('email', TRUE)));
        if ($email === '') {
            $email = (string) $this->session->userdata('reset_email');
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->session->set_flashdata('error', 'Masukkan alamat email yang valid.');
            redirect('auth/forgot_password');
        }

        if ($this->redirect_if_locked($email)) {
            return;
        }

        $user = $this->User_model->get_security_question($email);
        $question = ($user && ! empty($user->security_question)) ? $user->security_question : self::DECOY_QUESTION;

        $this->session->set_userdata('reset_email', $email);
        $this->session->unset_userdata(['reset_verified', 'reset_verified_at']);

        $this->load->view('auth/verify_security', ['question' => $question, 'email' => $email]);
    }

    /** Langkah 2: cek jawaban. */
    public function check_security_answer() {
        $this->require_post();

        $email = (string) $this->session->userdata('reset_email');
        if ($email === '') {
            redirect('auth/forgot_password');
        }
        if ($this->redirect_if_locked($email)) {
            return;
        }
        if ($this->rate_limit->is_limited('security_answer_ip', 20, 60)) {
            $this->session->set_flashdata('error', 'Terlalu banyak percobaan. Coba lagi setelah 1 jam.');
            redirect('auth/forgot_password');
        }

        $user = $this->User_model->get_security_question($email);
        if ( ! $user || ! $this->User_model->verify_security_answer($user, $this->input->post('security_answer', TRUE))) {
            $this->rate_limit->add_attempt('security_answer_ip', 60);
            $this->Security_attempts_model->record_failed_attempt($email);

            $row = $this->Security_attempts_model->get_attempts($email);
            $attempts_left = max(1, 5 - ((int) ($row->attempts ?? 0) % 5));
            $this->session->set_flashdata('error', "Jawaban keamanan salah. Sisa percobaan: {$attempts_left} kali lagi sebelum terkunci.");
            redirect('auth/verify_security');
        }

        $this->Security_attempts_model->reset_attempts($email);
        $this->session->sess_regenerate(TRUE);
        $this->session->set_userdata(['reset_verified' => TRUE, 'reset_verified_at' => time()]);
        redirect('auth/reset_password');
    }

    /** Langkah 3: form password baru. */
    public function reset_password() {
        if ( ! $this->reset_session_valid()) {
            redirect('auth/forgot_password');
        }
        $this->load->view('auth/reset_password');
    }

    public function do_reset_password() {
        $this->require_post();
        if ( ! $this->reset_session_valid()) {
            $this->session->set_flashdata('error', 'Sesi reset password habis. Silakan ulangi.');
            redirect('auth/forgot_password');
        }

        $this->form_validation->set_rules('password', 'Password', 'required|callback__password_strength');
        $this->form_validation->set_rules('confirm_password', 'Konfirmasi Password', 'required|matches[password]');
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('auth/reset_password');
        }

        $email = $this->session->userdata('reset_email');
        $this->User_model->update_password_by_email($email, password_hash($this->input->post('password'), PASSWORD_DEFAULT));

        $this->session->unset_userdata(['reset_email', 'reset_verified', 'reset_verified_at']);
        $this->session->set_flashdata('success', 'Password berhasil direset. Silakan login.');
        redirect('auth/login');
    }

    // =====================================================================
    // VALIDASI (callback form_validation)
    // =====================================================================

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

    /** OTP 6 digit acak yang aman secara kriptografis. */
    private function generate_otp() {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /** Simpan hash OTP (bukan OTP asli) beserta masa berlaku di session. */
    private function store_otp($otp) {
        $this->session->set_userdata([
            'otp_hash'     => hash('sha256', $otp),
            'otp_expiry'   => time() + self::OTP_TTL_SECONDS,
            'otp_attempts' => 0,
        ]);
    }

    private function clear_registration_session() {
        $this->session->unset_userdata(['temp_registration', 'otp_hash', 'otp_expiry', 'otp_attempts']);
    }

    private function reset_session_valid() {
        $verified_at = (int) $this->session->userdata('reset_verified_at');
        return $this->session->userdata('reset_email')
            && $this->session->userdata('reset_verified')
            && (time() - $verified_at) <= self::RESET_TTL_SECONDS;
    }

    /**
     * Bila email sedang terkunci karena terlalu banyak salah jawab,
     * tampilkan pesan & redirect. Mengembalikan TRUE bila terkunci.
     */
    private function redirect_if_locked($email) {
        $remaining = $this->Security_attempts_model->get_lock_remaining($email);
        if ($remaining <= 0) {
            return FALSE;
        }
        $hours   = floor($remaining / 3600);
        $minutes = floor(($remaining % 3600) / 60);
        $this->session->set_flashdata('error', "Terlalu banyak percobaan gagal. Coba lagi setelah {$hours} jam {$minutes} menit.");
        $this->session->unset_userdata('reset_email');
        redirect('auth/forgot_password');
        return TRUE;
    }

    /**
     * Kirim email OTP via SMTP. Konfigurasi dari .env:
     * SMTP_HOST, SMTP_PORT, SMTP_CRYPTO, SMTP_USER, SMTP_PASS, SMTP_FROM_NAME.
     *
     * @return bool
     */
    private function send_otp_email($email, $otp) {
        $smtp_user = (string) env('SMTP_USER', '');
        $smtp_pass = (string) env('SMTP_PASS', '');
        if ($smtp_user === '' || $smtp_pass === '') {
            log_message('error', 'SMTP_USER / SMTP_PASS belum diisi di .env — email OTP tidak terkirim.');
            return FALSE;
        }

        $this->email->initialize([
            'protocol'    => 'smtp',
            'smtp_host'   => env('SMTP_HOST', 'smtp.gmail.com'),
            'smtp_port'   => (int) env('SMTP_PORT', 587),
            'smtp_crypto' => env('SMTP_CRYPTO', 'tls'),
            'smtp_user'   => $smtp_user,
            'smtp_pass'   => $smtp_pass,
            'smtp_timeout'=> 15,
            'mailtype'    => 'html',
            'charset'     => 'utf-8',
            'newline'     => "\r\n",
            'crlf'        => "\r\n",
            'wordwrap'    => TRUE,
        ]);
        $this->email->clear(TRUE);
        $this->email->from($smtp_user, env('SMTP_FROM_NAME', 'SITLAKEB TKA'));
        $this->email->to($email);
        $this->email->subject('Kode OTP Verifikasi Akun SITLAKEB TKA');
        $this->email->message(
            '<div style="font-family:Arial,sans-serif;background:#f4f7f6;padding:30px;">'
            . '<div style="max-width:520px;margin:auto;background:white;border-radius:16px;padding:32px;text-align:center;">'
            . '<h2>Verifikasi OTP SITLAKEB TKA</h2>'
            . '<p>Gunakan kode berikut untuk melanjutkan pendaftaran akun perusahaan.</p>'
            . '<div style="font-size:38px;font-weight:bold;letter-spacing:8px;color:#087456;margin:24px 0;">' . e($otp) . '</div>'
            . '<p>Kode OTP berlaku selama <b>3 menit</b>. Jangan berikan kode ini kepada siapa pun.</p>'
            . '</div></div>'
        );

        if ( ! $this->email->send(FALSE)) {
            // Detail error hanya ke log server, TIDAK ditampilkan ke pengguna
            log_message('error', 'Gagal kirim OTP: ' . $this->email->print_debugger(['headers']));
            return FALSE;
        }
        return TRUE;
    }
}
