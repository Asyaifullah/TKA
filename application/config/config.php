<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// ------------------------------------------------------------------------
// BASE URL
// ------------------------------------------------------------------------
// Di server produksi WAJIB isi APP_URL di .env / environment hosting,
// contoh: APP_URL=https://sitlakeb.bekasikota.go.id/
// Tanpa APP_URL, base URL dibentuk dari header Host (hanya untuk lokal);
// header Host dibersihkan agar tidak bisa disisipi domain/karakter aneh
// (mencegah Host Header Injection).
$is_https = (isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) === 'on')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

if (env('APP_URL')) {
    $config['base_url'] = rtrim(env('APP_URL'), '/') . '/';
} else {
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : 'localhost';
    if ( ! preg_match('/^[a-z0-9.\-]+(:[0-9]{1,5})?$/', $host)) {
        $host = 'localhost';
    }
    $script_dir = isset($_SERVER['SCRIPT_NAME']) ? dirname($_SERVER['SCRIPT_NAME']) : '/';
    $path = env('VERCEL') ? '/' : rtrim(str_replace('\\', '/', $script_dir), '/') . '/';
    $config['base_url'] = ($is_https ? 'https' : 'http') . '://' . $host . $path;
}
// ------------------------------------------------------------------------
// INDEX PAGE
// ------------------------------------------------------------------------
$config['index_page'] = '';

// ------------------------------------------------------------------------
// URI PROTOCOL
// ------------------------------------------------------------------------
$config['uri_protocol'] = 'REQUEST_URI';

// ------------------------------------------------------------------------
// URL SUFFIX
// ------------------------------------------------------------------------
$config['url_suffix'] = '';

// ------------------------------------------------------------------------
// LANGUAGE
// ------------------------------------------------------------------------
$config['language'] = 'english';

// ------------------------------------------------------------------------
// CHARACTER SET
// ------------------------------------------------------------------------
$config['charset'] = 'UTF-8';

// ------------------------------------------------------------------------
// HOOKS
// ------------------------------------------------------------------------
$config['enable_hooks'] = TRUE;

// ------------------------------------------------------------------------
// CLASS PREFIX
// ------------------------------------------------------------------------
$config['subclass_prefix'] = 'MY_';

// ------------------------------------------------------------------------
// COMPOSER AUTOLOAD
// ------------------------------------------------------------------------
// Memuat library dari folder vendor/ (PhpWord, PhpSpreadsheet, Dompdf)
$config['composer_autoload'] = FCPATH . 'vendor/autoload.php';

// ------------------------------------------------------------------------
// ALLOWED URI CHARACTERS
// ------------------------------------------------------------------------
$config['permitted_uri_chars'] = 'a-z 0-9~%.:_\-';

// ------------------------------------------------------------------------
// ENABLE QUERY STRINGS
// ------------------------------------------------------------------------
$config['enable_query_strings'] = FALSE;
$config['controller_trigger'] = 'c';
$config['function_trigger'] = 'm';
$config['directory_trigger'] = 'd';

// ------------------------------------------------------------------------
// ALLOW GET ARRAY
// ------------------------------------------------------------------------
$config['allow_get_array'] = TRUE;

// ------------------------------------------------------------------------
// LOGGING
// ------------------------------------------------------------------------
// 1 = hanya catat error. Log tersimpan di application/logs/ (lokal)
$config['log_threshold'] = 1;
$config['log_path'] = '';
$config['log_file_extension'] = '';
$config['log_file_permissions'] = 0644;
$config['log_date_format'] = 'Y-m-d H:i:s';

// ------------------------------------------------------------------------
// ERROR VIEWS
// ------------------------------------------------------------------------
$config['error_views_path'] = '';

// ------------------------------------------------------------------------
// CACHE
// ------------------------------------------------------------------------
$config['cache_path'] = '';
$config['cache_query_string'] = FALSE;

// ------------------------------------------------------------------------
// ENCRYPTION KEY
// ------------------------------------------------------------------------
// Kunci rahasia, diisi lewat .env (ENCRYPTION_KEY). Jangan tulis kunci di kode.
$config['encryption_key'] = (string) env('ENCRYPTION_KEY', '');

// ------------------------------------------------------------------------
// SESSION CONFIGURATION (Database)
// ------------------------------------------------------------------------
$config['sess_driver'] = 'database';
$config['sess_cookie_name'] = 'ci_session';
$config['sess_samesite'] = 'Lax';
$config['sess_expiration'] = 7200;        // 2 jam
$config['sess_save_path'] = 'ci_sessions'; // nama tabel sessions
$config['sess_match_ip'] = FALSE;          // FALSE agar tidak logout saat IP berubah (jaringan seluler)
$config['sess_time_to_update'] = 300;      // 5 menit
$config['sess_regenerate_destroy'] = TRUE;

// ------------------------------------------------------------------------
// COOKIE SETTINGS
// ------------------------------------------------------------------------
$config['cookie_prefix'] = '';
$config['cookie_domain'] = '';
$config['cookie_path'] = '/';
$config['cookie_secure'] = $is_https; // Otomatis TRUE bila diakses lewat HTTPS
$config['cookie_httponly'] = TRUE;  // Keamanan: cookie tidak bisa diakses JS
$config['cookie_samesite'] = 'Lax';

// ------------------------------------------------------------------------
// OTHER SECURITY & STANDARDIZATION
// ------------------------------------------------------------------------
$config['standardize_newlines'] = FALSE;
$config['global_xss_filtering'] = TRUE;
$config['csrf_protection'] = TRUE;
$config['csrf_token_name'] = 'csrf_token_name';
$config['csrf_cookie_name'] = 'csrf_cookie_name';
$config['csrf_expire'] = 7200;
// Token CSRF per-sesi (pola synchronizer token, sesuai OWASP). Regenerasi per
// request dimatikan karena memutus request AJAX (chat polling, multi-tab).
$config['csrf_regenerate'] = FALSE;
$config['compress_output'] = FALSE;
$config['time_reference'] = 'local';
$config['rewrite_short_tags'] = FALSE;
// IP reverse proxy tepercaya (dipisah koma) agar IP asli pengunjung terbaca benar
$config['proxy_ips'] = (string) env('PROXY_IPS', '');