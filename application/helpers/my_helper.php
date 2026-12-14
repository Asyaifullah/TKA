<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Helper umum SITLAKEB TKA (dimuat otomatis lewat config/autoload.php).
 *
 * Isi:
 *  - e()                    : escape teks sebelum ditampilkan di HTML (cegah XSS)
 *  - action_url()           : URL aksi berbahaya (hapus/reset) + token anti-CSRF
 *  - safe_internal_url()    : cegah open redirect ke domain lain
 *  - password_policy_error(): cek kekuatan password
 *  - safe_download_name()   : nama file aman untuk header unduhan
 *  - label_status_tka(), progress_persen(), sisa_waktu_label()
 */

if ( ! function_exists('e'))
{
    /**
     * Escape teks untuk ditampilkan di HTML. WAJIB dipakai untuk semua data
     * yang berasal dari pengguna/database: <?= e($tka->nama_tka) ?>
     *
     * @param  mixed  $value
     * @param  string $fallback Teks bila nilai kosong/NULL
     * @return string
     */
    function e($value, $fallback = '')
    {
        if ($value === NULL || $value === '') {
            return htmlspecialchars((string) $fallback, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if ( ! function_exists('action_token'))
{
    /**
     * Token rahasia per-sesi untuk aksi lewat link (GET) seperti hapus/reset.
     * Mencegah serangan CSRF: situs lain tidak bisa memicu aksi karena
     * tidak tahu nilai token ini.
     *
     * @return string
     */
    function action_token()
    {
        $CI =& get_instance();
        $token = $CI->session->userdata('action_token');
        if (empty($token)) {
            $token = bin2hex(random_bytes(32));
            $CI->session->set_userdata('action_token', $token);
        }
        return $token;
    }
}

if ( ! function_exists('action_url'))
{
    /**
     * Buat URL untuk aksi yang mengubah data, lengkap dengan token anti-CSRF.
     * Contoh di view: <a href="<?= action_url('admin/delete_user/'.$u->id) ?>">
     * Controller tujuan wajib memanggil $this->require_action_token().
     *
     * @param  string $uri
     * @return string
     */
    function action_url($uri)
    {
        return base_url($uri) . '?_t=' . rawurlencode(action_token());
    }
}

if ( ! function_exists('safe_internal_url'))
{
    /**
     * Kembalikan URL hanya bila menuju aplikasi ini sendiri; selain itu $fallback.
     * Mencegah "open redirect" (pengguna diarahkan ke situs penipuan).
     *
     * @param  string|null $url
     * @param  string      $fallback URI internal, mis. 'dashboard'
     * @return string
     */
    function safe_internal_url($url, $fallback = 'dashboard')
    {
        $url = trim((string) $url);
        if ($url === '') {
            return base_url($fallback);
        }

        // URL absolut: harus diawali base_url aplikasi
        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url) || strpos($url, '//') === 0) {
            return (strpos($url, base_url()) === 0) ? $url : base_url($fallback);
        }

        // URI relatif (mis. "user/detail/5"); tolak karakter berbahaya
        if (preg_match('#^[a-zA-Z0-9_\-/]+$#', ltrim($url, '/'))) {
            return base_url(ltrim($url, '/'));
        }
        return base_url($fallback);
    }
}

if ( ! function_exists('password_policy_error'))
{
    /**
     * Cek kekuatan password. Mengembalikan pesan error, atau NULL bila lolos.
     * Aturan: minimal PASSWORD_MIN_LENGTH karakter, ada huruf besar,
     * huruf kecil, dan angka (mengikuti OWASP ASVS V2.1).
     *
     * @param  string $password
     * @return string|null
     */
    function password_policy_error($password)
    {
        $password = (string) $password;
        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            return 'Password minimal ' . PASSWORD_MIN_LENGTH . ' karakter.';
        }
        if (strlen($password) > 72) {
            return 'Password maksimal 72 karakter.';
        }
        if ( ! preg_match('/[A-Z]/', $password) || ! preg_match('/[a-z]/', $password) || ! preg_match('/[0-9]/', $password)) {
            return 'Password harus mengandung huruf besar, huruf kecil, dan angka.';
        }
        return NULL;
    }
}

if ( ! function_exists('generate_temp_password'))
{
    /**
     * Buat password sementara acak yang memenuhi kebijakan password.
     * Dipakai saat admin me-reset password pengguna.
     *
     * @return string contoh: "Tka-7fK2mQ9x"
     */
    function generate_temp_password()
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $random = '';
        for ($i = 0; $i < 8; $i++) {
            $random .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        // Prefix menjamin ada huruf besar, huruf kecil, dan angka
        return 'Tka' . random_int(2, 9) . '-' . $random;
    }
}

if ( ! function_exists('safe_download_name'))
{
    /**
     * Ubah teks bebas menjadi nama file yang aman untuk header Content-Disposition.
     *
     * @param  string $name
     * @return string
     */
    function safe_download_name($name)
    {
        $name = preg_replace('/[^A-Za-z0-9._\-]+/', '_', (string) $name);
        $name = trim($name, '._');
        return $name !== '' ? substr($name, 0, 150) : 'dokumen';
    }
}

if ( ! function_exists('label_status_tka'))
{
    /**
     * Label status TKA yang mudah dipahami.
     *
     * @param  string $status
     * @return string
     */
    function label_status_tka($status)
    {
        $labels = STATUS_LABEL;
        return isset($labels[$status]) ? $labels[$status] : $status;
    }
}

if ( ! function_exists('progress_persen'))
{
    /**
     * Progress approval dalam persen (0-100).
     *
     * @param  object|array $tka_row
     * @return int
     */
    function progress_persen($tka_row)
    {
        $status = is_object($tka_row) ? $tka_row->status : $tka_row['status'];
        $map = [
            'SELESAI'         => 100,
            'MENUNGGU_KABID'  => 25,
            'MENUNGGU_SEKDIS' => 50,
            'MENUNGGU_KADIS'  => 75,
        ];
        return isset($map[$status]) ? $map[$status] : 0;
    }
}

if ( ! function_exists('sisa_waktu_label'))
{
    /**
     * String sisa waktu menuju deadline, mis. "2 hari 3 jam lagi".
     *
     * @param  string $deadline DateTime string
     * @return string
     */
    function sisa_waktu_label($deadline)
    {
        if (empty($deadline)) return '';

        $now  = new DateTime();
        $dead = new DateTime($deadline);
        if ($now > $dead) {
            return 'Melewati batas waktu';
        }

        $diff = $now->diff($dead);
        if ($diff->days > 0) {
            return $diff->days . ' hari ' . $diff->h . ' jam lagi';
        }
        if ($diff->h > 0) {
            return $diff->h . ' jam ' . $diff->i . ' menit lagi';
        }
        return $diff->i . ' menit lagi';
    }
}

if ( ! function_exists('nama_bulan'))
{
    /** Nama bulan Indonesia, 1 → "Januari". */
    function nama_bulan($bulan)
    {
        $nama = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
                 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return $nama[(int) $bulan] ?? '';
    }
}

if ( ! function_exists('tanggal_indo'))
{
    /** Tanggal format Indonesia, mis. "10 Desember 2026". Default: hari ini. */
    function tanggal_indo($timestamp = NULL)
    {
        $ts = $timestamp ?? time();
        return date('j', $ts) . ' ' . nama_bulan(date('n', $ts)) . ' ' . date('Y', $ts);
    }
}

if ( ! function_exists('audit_diff'))
{
    /**
     * Ringkas perubahan data untuk audit log: "kolom: lama -> baru; ...".
     * Hanya kolom yang nilainya benar-benar berubah. Kolom rahasia tidak dicatat.
     *
     * @param  array|object $old
     * @param  array        $new
     * @return string
     */
    function audit_diff($old, array $new)
    {
        $old    = (array) $old;
        $secret = ['password', 'security_answer'];
        $parts  = [];
        foreach ($new as $key => $value) {
            if (in_array($key, $secret, TRUE)) {
                if (array_key_exists($key, $old) && (string) $old[$key] !== (string) $value) {
                    $parts[] = "{$key}: (diubah)";
                }
                continue;
            }
            $before = array_key_exists($key, $old) ? (string) $old[$key] : '';
            $after  = (string) $value;
            if ($before !== $after) {
                $short = function ($v) { return $v === '' ? '(kosong)' : mb_strimwidth($v, 0, 80, '...'); };
                $parts[] = "{$key}: {$short($before)} -> {$short($after)}";
            }
        }
        return $parts ? implode('; ', $parts) : '(tidak ada perubahan)';
    }
}

if ( ! function_exists('fitur_aktif'))
{
    /**
     * Apakah fitur yang butuh migrasi 2026_12_14 sudah bisa dipakai?
     * Kode tetap jalan di database yang belum dimigrasi (fitur disembunyikan),
     * agar deploy tidak memicu error 500 seperti kasus session_token.
     *
     * @param  string $fitur 'verifikasi' | 'pengingat' | 'siklus'
     * @return bool
     */
    function fitur_aktif($fitur)
    {
        static $cache = [];
        if (array_key_exists($fitur, $cache)) {
            return $cache[$fitur];
        }
        $db = get_instance()->db;
        switch ($fitur) {
            case 'verifikasi':
                $ok = $db->field_exists('kode_verifikasi', 'tka');
                break;
            case 'pengingat':
                $ok = $db->field_exists('kitas_expiry', 'tka') && $db->table_exists('pengingat_log');
                break;
            case 'siklus':
                $ok = $db->field_exists('status_kerja', 'tka') && $db->table_exists('tka_mutasi');
                break;
            default:
                $ok = FALSE;
        }
        return $cache[$fitur] = (bool) $ok;
    }
}

if ( ! function_exists('sisa_hari'))
{
    /**
     * Selisih hari dari hari ini ke tanggal (Y-m-d). Negatif = sudah lewat.
     *
     * @param  string|null $date
     * @return int|null NULL bila tanggal kosong/tidak valid
     */
    function sisa_hari($date)
    {
        if (empty($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}/', $date)) {
            return NULL;
        }
        $target = DateTime::createFromFormat('!Y-m-d', substr($date, 0, 10));
        if ( ! $target || (int) $target->format('Y') < 1900) {
            return NULL;
        }
        $today = new DateTime('today');
        return (int) $today->diff($target)->format('%r%a');
    }
}
