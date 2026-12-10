<?php
/**
 * Pemuat file .env (konfigurasi rahasia di luar kode).
 *
 * Dipanggil paling awal dari index.php, sebelum CodeIgniter berjalan.
 * - Membaca file ".env" di root proyek (jika ada) dan mengisinya ke getenv()/$_ENV.
 * - Variabel yang SUDAH ada di environment server (mis. di Vercel) TIDAK ditimpa.
 * - Menyediakan fungsi env('NAMA', 'default') yang bisa dipakai di mana saja.
 *
 * File .env TIDAK boleh di-commit ke git. Lihat .env.example untuk daftar variabel.
 */

if ( ! function_exists('load_env_file'))
{
    function load_env_file($path)
    {
        if ( ! is_file($path) || ! is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === FALSE) {
                continue;
            }

            list($name, $value) = array_map('trim', explode('=', $line, 2));
            if ($name === '' || ! preg_match('/^[A-Z0-9_]+$/i', $name)) {
                continue;
            }

            // Buang tanda kutip pembungkus: KEY="nilai" atau KEY='nilai'
            $len = strlen($value);
            if ($len >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[$len - 1] === $value[0]) {
                $value = substr($value, 1, -1);
            }

            // Jangan timpa variabel environment asli dari server/hosting
            if (getenv($name) !== FALSE) {
                continue;
            }

            putenv($name . '=' . $value);
            $_ENV[$name]    = $value;
            $_SERVER[$name] = $value;
        }
    }
}

if ( ! function_exists('env'))
{
    /**
     * Ambil nilai environment variable.
     *
     * @param  string $key
     * @param  mixed  $default Nilai bila variabel tidak ada / kosong
     * @return mixed
     */
    function env($key, $default = NULL)
    {
        $value = getenv($key);
        if ($value === FALSE || $value === '') {
            return $default;
        }

        switch (strtolower($value)) {
            case 'true':  return TRUE;
            case 'false': return FALSE;
            case 'null':  return NULL;
        }
        return $value;
    }
}

load_env_file(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env');
