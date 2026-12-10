<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Chat — pesan antara perusahaan dan staf Disnaker (admin & operator).
 * Lihat penjelasan "kotak masuk bersama" di Chat_model.
 *
 * Halaman:
 *   - perusahaan : chat/index            → view user/chat
 *   - admin      : chat/index?user_id=ID → view admin/chat
 *   - operator   : operator/chat?user_id=ID (memakai endpoint AJAX di sini)
 *
 * Endpoint AJAX (POST, ber-token CSRF): send, get_new, mark_read;
 * (GET) get_user_list, unread_count.
 */
class Chat extends MY_Controller {

    /** Role staf yang boleh membalas chat perusahaan. */
    const STAFF_ROLES = ['admin', 'operator'];

    /** Batas panjang satu pesan. */
    const MAX_MESSAGE_LENGTH = 5000;

    public function __construct() {
        parent::__construct();
        $this->require_role(array_merge(['user'], self::STAFF_ROLES));
        $this->load->model(['Chat_model', 'User_model']);
    }

    public function index() {
        $role = $this->session->userdata('role');

        if ($role === 'user') {
            $company_id = $this->current_user_id();
            $this->Chat_model->mark_read_by_company($company_id);
            $this->load->view('user/chat', [
                'partner'  => $this->default_staff(),
                'messages' => $this->Chat_model->get_thread($company_id),
            ]);
            return;
        }

        if ($role === 'operator') {
            redirect('operator/chat' . ($this->input->get('user_id') ? '?user_id=' . (int) $this->input->get('user_id') : ''));
        }

        $data['users'] = $this->Chat_model->get_company_threads($this->current_user_id());
        $company = $this->get_company_or_null($this->input->get('user_id'));
        if ($company) {
            $data['selected_user'] = $company;
            $data['messages']      = $this->Chat_model->get_thread($company->id);
            $this->Chat_model->mark_read_by_staff($company->id);
        }
        $this->load->view('admin/chat', $data);
    }

    /** Kirim pesan (AJAX, POST). */
    public function send() {
        $this->require_post();

        $message = trim((string) $this->input->post('message'));
        if ($message === '') {
            $this->json_response(['status' => 'error', 'message' => $this->lang->line('chat_error_empty_short')]);
            return;
        }
        if (mb_strlen($message) > self::MAX_MESSAGE_LENGTH) {
            $this->json_response(['status' => 'error', 'message' => 'Pesan terlalu panjang (maks. ' . self::MAX_MESSAGE_LENGTH . ' karakter).']);
            return;
        }

        if ($this->is_staff()) {
            // Staf hanya boleh mengirim ke akun perusahaan
            $company = $this->get_company_or_null($this->input->post('to'));
            if ( ! $company) {
                $this->json_response(['status' => 'error', 'message' => $this->lang->line('chat_error_recipient')]);
                return;
            }
            $to = $company->id;
        } else {
            // Perusahaan selalu mengirim ke staf (kotak masuk bersama)
            $staff = $this->default_staff();
            if ( ! $staff) {
                $this->json_response(['status' => 'error', 'message' => $this->lang->line('chat_error_recipient')]);
                return;
            }
            $to = $staff->id;
        }

        $this->Chat_model->send_message($this->current_user_id(), $to, $message);
        $this->json_response(['status' => 'success']);
    }

    /** Ambil pesan baru sejak last_id (AJAX polling, POST). */
    public function get_new() {
        $this->require_post();
        $last_id = (int) $this->input->post('last_id');

        if ($this->is_staff()) {
            $company = $this->get_company_or_null($this->input->post('partner_id'));
            if ( ! $company) {
                $this->json_response([]);
                return;
            }
            $messages = $this->Chat_model->get_thread($company->id, 200, $last_id);
            $this->Chat_model->mark_read_by_staff($company->id);
        } else {
            $messages = $this->Chat_model->get_thread($this->current_user_id(), 200, $last_id);
            $this->Chat_model->mark_read_by_company($this->current_user_id());
        }
        $this->json_response($messages);
    }

    /** Daftar perusahaan untuk sidebar chat staf (AJAX). */
    public function get_user_list() {
        if ( ! $this->is_staff()) {
            $this->json_response([], 403);
            return;
        }

        $users = $this->Chat_model->get_company_threads($this->current_user_id());
        foreach ($users as $u) {
            $words = preg_split('/\s+/', trim((string) $u->perusahaan));
            // Data mentah; view WAJIB meng-escape sebelum dimasukkan ke HTML
            $u->initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
        }
        $this->json_response($users);
    }

    /** Tandai pesan perusahaan sudah dibaca staf (AJAX, POST). */
    public function mark_read() {
        $this->require_post();
        if ($this->is_staff()) {
            $company = $this->get_company_or_null($this->input->post('partner_id'));
            if ($company) {
                $this->Chat_model->mark_read_by_staff($company->id);
            }
        } else {
            $this->Chat_model->mark_read_by_company($this->current_user_id());
        }
        $this->json_response(['status' => 'ok']);
    }

    /** Jumlah pesan belum dibaca untuk badge (AJAX). */
    public function unread_count() {
        $count = $this->is_staff()
            ? $this->Chat_model->count_unread_for_staff()
            : $this->Chat_model->count_unread_for_company($this->current_user_id());
        $this->json_response(['unread' => (int) $count]);
    }

    // =====================================================================
    // PRIVATE HELPERS
    // =====================================================================

    private function is_staff() {
        return in_array($this->session->userdata('role'), self::STAFF_ROLES, TRUE);
    }

    /** Akun perusahaan aktif berdasarkan ID; NULL bila tidak valid. */
    private function get_company_or_null($id) {
        $id = (int) $id;
        if ($id <= 0) {
            return NULL;
        }
        $user = $this->User_model->get_by_id($id);
        return ($user && $user->role === 'user') ? $user : NULL;
    }

    /** Akun staf penerima pesan dari perusahaan (admin pertama yang aktif). */
    private function default_staff() {
        return $this->db->where('role', 'admin')->where('is_active', 1)->order_by('id', 'ASC')->get('users')->row();
    }
}
