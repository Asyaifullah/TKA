<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Language Controller
 * 
 * Menangani perpindahan bahasa.
 * URL: lang/switch/indonesian atau lang/switch/english
 */
class Language extends MY_Controller {

    /**
     * Switch language
     * 
     * @param string $lang 'indonesian' atau 'english'
     */
    public function switch_lang($lang = 'indonesian') {
        // Validasi bahasa
        if ( ! in_array($lang, $this->available_languages, TRUE)) {
            $lang = 'indonesian';
        }

        // Simpan ke session
        $this->session->set_userdata('site_lang', $lang);

        // Kembali ke halaman sebelumnya, HANYA bila masih di aplikasi ini
        // (versi lama memakai strpos !== false sehingga bisa diakali → open redirect)
        redirect(safe_internal_url((string) $this->input->server('HTTP_REFERER'), ''));
    }
}
