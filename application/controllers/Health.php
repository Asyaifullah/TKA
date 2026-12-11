<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Health — cek "aplikasi hidup" untuk layanan monitoring (UptimeRobot,
 * Better Stack, Uptime Kuma, dll).
 *
 *     GET /health  ->  200 {"status":"ok"}        aplikasi & database normal
 *                  ->  503 {"status":"error"}     database tidak bisa dihubungi
 *
 * Sengaja TIDAK menampilkan versi, nama server, atau pesan error apa pun.
 */
class Health extends CI_Controller {

    public function index() {
        $ok = FALSE;
        try {
            $ok = (bool) $this->db->query('SELECT 1');
        } catch (Throwable $e) {
            log_message('error', 'Health check gagal: ' . $e->getMessage());
        }

        $this->output
            ->set_status_header($ok ? 200 : 503)
            ->set_header('Cache-Control: no-store')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => $ok ? 'ok' : 'error']));
    }
}
