<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rate_limit — membatasi jumlah percobaan (login, OTP, lupa password)
 * untuk mencegah brute force (OWASP A07: Identification & Authentication Failures).
 *
 * Penyimpanan: tabel `rate_limits` di database (berfungsi juga di Vercel/serverless).
 * Bila tabel belum dibuat (migrasi belum dijalankan), otomatis memakai file cache.
 *
 * Contoh:
 *   if ($this->rate_limit->is_limited('login', 5, 10)) { ...tolak... }
 *   $this->rate_limit->add_attempt('login', 10);   // saat gagal
 *   $this->rate_limit->reset_attempts('login');    // saat berhasil
 *
 * Parameter $subject opsional (mis. email): bila diisi, batas berlaku per akun
 * (dari IP mana pun). Bila kosong, batas berlaku per alamat IP.
 */
class Rate_limit {

    /** @var CI_Controller */
    private $CI;

    /** @var bool|null Cache hasil pengecekan tabel */
    private static $use_db = NULL;

    public function __construct() {
        $this->CI =& get_instance();
        if (self::$use_db === NULL) {
            self::$use_db = $this->CI->db->table_exists('rate_limits');
        }
        if ( ! self::$use_db) {
            $this->CI->load->driver('cache', ['adapter' => 'file']);
        }
    }

    /**
     * @param string $action      Nama aksi, mis. 'login'
     * @param int    $limit       Jumlah percobaan maksimum
     * @param int    $time_window Menit (tidak dipakai saat cek; ada untuk kompatibilitas)
     * @param string $subject     Opsional, mis. email
     */
    public function is_limited($action, $limit = 5, $time_window = 10, $subject = '') {
        return $this->get_attempts($action, $subject) >= $limit;
    }

    /**
     * Catat satu percobaan gagal.
     *
     * @param string $action
     * @param int    $time_window Lama penguncian dalam menit
     * @param string $subject
     */
    public function add_attempt($action, $time_window = 10, $subject = '') {
        $key     = $this->key($action, $subject);
        $expires = time() + (60 * (int) $time_window);

        if ( ! self::$use_db) {
            $attempts = (int) $this->CI->cache->get($key) + 1;
            $this->CI->cache->save($key, $attempts, 60 * (int) $time_window);
            return;
        }

        // Satu query atomik: tambah 1, atau mulai dari 1 bila sudah kedaluwarsa
        $this->CI->db->query(
            'INSERT INTO rate_limits (rl_key, attempts, expires_at) VALUES (?, 1, ?)
             ON DUPLICATE KEY UPDATE
                attempts   = IF(expires_at < UNIX_TIMESTAMP(), 1, attempts + 1),
                expires_at = IF(expires_at < UNIX_TIMESTAMP(), VALUES(expires_at), expires_at)',
            [$key, $expires]
        );
    }

    public function reset_attempts($action, $subject = '') {
        $key = $this->key($action, $subject);
        if ( ! self::$use_db) {
            $this->CI->cache->delete($key);
            return;
        }
        $this->CI->db->where('rl_key', $key)->delete('rate_limits');
    }

    private function get_attempts($action, $subject) {
        $key = $this->key($action, $subject);
        if ( ! self::$use_db) {
            return (int) $this->CI->cache->get($key);
        }

        $row = $this->CI->db->select('attempts, expires_at')->where('rl_key', $key)->get('rate_limits')->row();
        if ( ! $row || (int) $row->expires_at < time()) {
            return 0;
        }
        return (int) $row->attempts;
    }

    /**
     * Kunci unik, di-hash agar panjangnya tetap:
     *  - tanpa $subject → per alamat IP
     *  - dengan $subject → per akun (berlaku dari IP mana pun)
     */
    private function key($action, $subject) {
        $subject = strtolower(trim((string) $subject));
        $basis   = ($subject !== '') ? 'subj:' . $subject : 'ip:' . $this->CI->input->ip_address();
        return substr($action, 0, 40) . '_' . hash('sha256', $basis);
    }
}
