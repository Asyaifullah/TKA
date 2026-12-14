<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pemberitahuan — satu pintu untuk mengirim kabar ke pengguna lewat:
 *   1. notifikasi di aplikasi (tabel notifications)   — selalu
 *   2. email (SMTP dari .env)                         — bila diminta & SMTP terisi
 *   3. WhatsApp (gateway Fonnte atau yang kompatibel)  — bila WA_TOKEN terisi
 *
 *     $this->load->library('pemberitahuan');
 *     $this->pemberitahuan->ke_user($user_id, 'Judul', 'Isi pesan', 'user/detail/12',
 *                                   'info', ['email' => TRUE, 'wa' => TRUE]);
 *
 * Kegagalan email/WA hanya dicatat di log server dan tidak pernah
 * menggagalkan proses utama (persetujuan, cron, dsb.).
 *
 * Pengaturan .env:
 *   WA_TOKEN    token API gateway (kosong = WhatsApp nonaktif)
 *   WA_API_URL  default https://api.fonnte.com/send
 */
class Pemberitahuan {

    /** @var CI_Controller */
    private $CI;

    public function __construct() {
        $this->CI =& get_instance();
        $this->CI->load->model(['Notification_model', 'User_model']);
    }

    /**
     * @param int    $user_id
     * @param string $judul
     * @param string $pesan   Teks biasa (bukan HTML)
     * @param string $link    URI di aplikasi, mis. 'user/detail/12'
     * @param string $type    Jenis notifikasi (info, success, warning, reminder, ...)
     * @param array  $kanal   ['email' => bool, 'wa' => bool]
     * @return array{app:bool, email:bool, wa:bool}
     */
    public function ke_user($user_id, $judul, $pesan, $link = NULL, $type = 'info', array $kanal = []) {
        $hasil = ['app' => FALSE, 'email' => FALSE, 'wa' => FALSE];
        $hasil['app'] = (bool) $this->CI->Notification_model->add($user_id, $judul, $pesan, $link, $type);

        if (empty($kanal['email']) && empty($kanal['wa'])) {
            return $hasil;
        }
        $user = $this->CI->User_model->get_by_id($user_id);
        if ( ! $user || (isset($user->is_active) && (int) $user->is_active !== 1)) {
            return $hasil;
        }
        $url = $link ? base_url($link) : base_url();

        if ( ! empty($kanal['email']) && ! empty($user->email)) {
            $hasil['email'] = $this->email($user->email, $judul, $pesan, $url);
        }
        if ( ! empty($kanal['wa']) && ! empty($user->no_hp)) {
            $hasil['wa'] = $this->whatsapp($user->no_hp, "*{$judul}*\n\n{$pesan}\n\n{$url}");
        }
        return $hasil;
    }

    /** Apakah pengiriman WhatsApp sudah dikonfigurasi? */
    public function wa_aktif() {
        return trim((string) env('WA_TOKEN', '')) !== '';
    }

    /**
     * Kirim email HTML sederhana berisi pesan + tombol ke aplikasi.
     *
     * @return bool
     */
    public function email($to, $judul, $pesan, $url = NULL) {
        $smtp_user = (string) env('SMTP_USER', '');
        $smtp_pass = (string) env('SMTP_PASS', '');
        if ($smtp_user === '' || $smtp_pass === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return FALSE;
        }

        $this->CI->load->library('email');
        $this->CI->email->initialize([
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
        $this->CI->email->clear(TRUE);
        $this->CI->email->from($smtp_user, env('SMTP_FROM_NAME', 'SITLAKEB TKA'));
        $this->CI->email->to($to);
        $this->CI->email->subject($judul);
        $tombol = $url
            ? '<p style="margin-top:24px;"><a href="' . e($url) . '" style="background:#087456;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;">Buka SITLAKEB TKA</a></p>'
            : '';
        $this->CI->email->message(
            '<div style="font-family:Arial,sans-serif;background:#f4f7f6;padding:30px;">'
            . '<div style="max-width:560px;margin:auto;background:#fff;border-radius:16px;padding:28px;">'
            . '<h2 style="color:#087456;margin-top:0;">' . e($judul) . '</h2>'
            . '<p style="line-height:1.6;">' . nl2br(e($pesan)) . '</p>'
            . $tombol
            . '<p style="color:#888;font-size:12px;margin-top:28px;">Email otomatis dari SITLAKEB TKA — Dinas Tenaga Kerja Kota Bekasi.</p>'
            . '</div></div>'
        );
        if ( ! $this->CI->email->send(FALSE)) {
            log_message('error', 'Pemberitahuan email gagal: ' . $this->CI->email->print_debugger(['headers']));
            return FALSE;
        }
        return TRUE;
    }

    /**
     * Kirim pesan WhatsApp lewat gateway (format API Fonnte).
     *
     * @return bool
     */
    public function whatsapp($no_hp, $pesan) {
        $token  = trim((string) env('WA_TOKEN', ''));
        $target = self::normalisasi_nomor($no_hp);
        if ($token === '' || $target === NULL || ! function_exists('curl_init')) {
            return FALSE;
        }

        $ch = curl_init((string) env('WA_API_URL', 'https://api.fonnte.com/send'));
        curl_setopt_array($ch, [
            CURLOPT_POST           => TRUE,
            CURLOPT_POSTFIELDS     => ['target' => $target, 'message' => $pesan, 'countryCode' => '62'],
            CURLOPT_HTTPHEADER     => ['Authorization: ' . $token],
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        $json = is_string($body) ? json_decode($body, TRUE) : NULL;
        $ok   = $code >= 200 && $code < 300 && (! is_array($json) || ! empty($json['status']));
        if ( ! $ok) {
            // Nomor tujuan tidak dicatat utuh di log
            log_message('error', 'Pemberitahuan WA gagal (HTTP ' . $code . ') ke ****' . substr($target, -4) . ': '
                . ($err ?: mb_strimwidth((string) $body, 0, 200)));
        }
        return $ok;
    }

    /**
     * 0812-3456-789 / +62 812... / 812... -> 628123456789. NULL bila tidak valid.
     *
     * @return string|null
     */
    public static function normalisasi_nomor($no_hp) {
        $digit = preg_replace('/\D+/', '', (string) $no_hp);
        if ($digit === '') {
            return NULL;
        }
        if (strpos($digit, '62') === 0) {
            // sudah format internasional
        } elseif ($digit[0] === '0') {
            $digit = '62' . substr($digit, 1);
        } elseif ($digit[0] === '8') {
            $digit = '62' . $digit;
        } else {
            return NULL;
        }
        $len = strlen($digit);
        return ($len >= 10 && $len <= 15) ? $digit : NULL;
    }
}
