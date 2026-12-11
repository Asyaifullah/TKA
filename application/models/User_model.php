<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * User_model — akun perusahaan (role 'user') dan pegawai Disnaker.
 * Tabel: users
 *
 * Password & jawaban pertanyaan keamanan disimpan sebagai hash (bcrypt),
 * tidak pernah sebagai teks biasa.
 */
class User_model extends CI_Model {

    public function get_by_email($email) {
        return $this->db->get_where('users', ['email' => $email])->row();
    }

    public function insert($data) {
        $this->db->insert('users', $data);
        return $this->db->insert_id();
    }

    public function get_by_id($id) {
        return $this->db->get_where('users', ['id' => (int)$id])->row();
    }

    /**
     * Simpan penanda sesi aktif (hash SHA-256). Satu akun = satu sesi:
     * sesi lain yang penandanya tidak cocok akan dikeluarkan (MY_Controller).
     * NULL = semua sesi akun ini dikeluarkan.
     *
     * @param int         $id
     * @param string|null $token Token mentah yang disimpan di sesi, atau NULL
     */
    public function set_session_token($id, $token) {
        return $this->db->where('id', (int) $id)
                        ->update('users', ['session_token' => $token === NULL ? NULL : hash('sha256', $token)]);
    }

    public function update_password($id, $new_password) {
        // Password berubah -> semua sesi lama akun ini dikeluarkan
        $this->db->where('id', $id);
        return $this->db->update('users', ['password' => $new_password, 'session_token' => NULL]);
    }

    public function count_users_by_role($role) {
        return $this->db->where('role', $role)->count_all_results('users');
    }

    public function get_all_users_by_role($role) {
        return $this->db->where('role', $role)->order_by('id', 'DESC')->get('users')->result();
    }

    public function update_user($id, $data) {
        $this->db->where('id', $id);
        return $this->db->update('users', $data);
    }

    /**
     * Hapus pengguna. Data TKA, berkas (baris DB), notifikasi, dan chat terhapus
     * otomatis lewat FOREIGN KEY ... ON DELETE CASCADE.
     * File fisik dihapus oleh controller (MY_Controller::delete_tka_files) SEBELUM memanggil ini.
     */
    public function delete_user($id) {
        return $this->db->where('id', (int) $id)->delete('users');
    }

    /** Daftar TKA milik pengguna beserta berkasnya (untuk menghapus file). */
    public function get_tka_with_berkas($user_id) {
        return $this->db->select('tka.id AS tka_id, berkas.*')
                        ->from('tka')
                        ->join('berkas', 'berkas.tka_id = tka.id', 'left')
                        ->where('tka.user_id', (int) $user_id)
                        ->get()->result();
    }

    public function get_all_officers_and_admins() {
        $this->db->where_in('role', ['kasi', 'kabid', 'sekdis', 'kadis', 'admin', 'operator']);
        $this->db->order_by('role', 'ASC');
        return $this->db->get('users')->result();
    }

    /**
     * Cek jawaban pertanyaan keamanan.
     * Mendukung data lama (teks biasa): bila cocok, otomatis diubah menjadi hash.
     *
     * @param object $user   Baris dari get_security_question()
     * @param string $answer Jawaban yang diketik pengguna
     */
    public function verify_security_answer($user, $answer) {
        $answer = self::normalize_answer($answer);
        $stored = (string) ($user->security_answer ?? '');
        if ($stored === '' || $answer === '') {
            return FALSE;
        }

        if (password_get_info($stored)['algoName'] !== 'unknown') {
            return password_verify($answer, $stored);
        }

        // Data lama: teks biasa → bandingkan aman, lalu upgrade ke hash
        if (hash_equals(self::normalize_answer($stored), $answer)) {
            $this->db->where('id', (int) $user->id)->update('users', ['security_answer' => self::hash_answer($answer)]);
            return TRUE;
        }
        return FALSE;
    }

    /** Normalisasi jawaban: huruf kecil, spasi dirapikan. */
    public static function normalize_answer($answer) {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $answer)));
    }

    /** Hash jawaban keamanan sebelum disimpan. */
    public static function hash_answer($answer) {
        return password_hash(self::normalize_answer($answer), PASSWORD_DEFAULT);
    }

    /**
     * Hanya akun perusahaan (role 'user') yang boleh reset password lewat
     * pertanyaan keamanan. Akun pejabat/admin diperlakukan seperti email tak
     * terdaftar (pertanyaan palsu, jawaban tak pernah benar); password mereka
     * direset oleh admin lewat Admin::reset_officer_password.
     */
    public function get_security_question($email) {
        $this->db->select('id, security_question, security_answer');
        $this->db->where('email', $email);
        $this->db->where('role', 'user');
        return $this->db->get('users')->row();
    }

    public function update_password_by_email($email, $new_password) {
        // Password berubah -> semua sesi lama akun ini dikeluarkan
        $this->db->where('email', $email);
        return $this->db->update('users', ['password' => $new_password, 'session_token' => NULL]);
    }

    // =========================================================================
    // METHOD TAMBAHAN UNTUK ADMIN CONTROLLER
    // =========================================================================

    /**
     * Alias dari count_users_by_role untuk konsistensi
     */
    public function count_by_role(string $role): int {
        return $this->count_users_by_role($role);
    }

    /**
     * Menghitung jumlah petugas berdasarkan beberapa role
     */
    public function count_officers(array $roles): int {
        return $this->db->where_in('role', $roles)->count_all_results('users');
    }

    /**
     * Mengambil semua perusahaan (role user)
     */
    public function get_all_companies(): array {
        return $this->get_all_users_by_role('user');
    }

    /**
     * Update profil oleh pengguna sendiri. Hanya kolom yang diizinkan
     * yang bisa diubah (mencegah mass assignment, mis. mengubah role).
     */
    public function update($user_id, $data) {
        if (empty($user_id) || empty($data)) {
            return FALSE;
        }

        $allowed  = ['nama', 'perusahaan', 'no_hp', 'alamat', 'password'];
        $filtered = array_intersect_key($data, array_flip($allowed));
        if (empty($filtered)) {
            return FALSE;
        }

        $filtered['updated_at'] = date('Y-m-d H:i:s');
        return $this->db->where('id', (int) $user_id)->update('users', $filtered);
    }
}
