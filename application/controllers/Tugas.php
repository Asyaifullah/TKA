<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Tugas — tugas terjadwal lewat HTTP, untuk hosting tanpa crontab (Vercel).
 *
 *     GET /tugas/harian
 *     Header: Authorization: Bearer <CRON_SECRET>
 *
 * Vercel Cron mengirim header itu otomatis bila environment variable
 * CRON_SECRET diisi (jadwal ada di vercel.json). Tanpa CRON_SECRET, atau
 * dengan token salah, jawabannya 404 agar endpoint tidak terlihat.
 * Di server biasa tetap pakai: php index.php cron run
 */
class Tugas extends CI_Controller {

    public function harian() {
        $secret = (string) env('CRON_SECRET', '');
        $header = (string) $this->input->get_request_header('Authorization', TRUE);
        if (strlen($secret) < 16 || ! hash_equals('Bearer ' . $secret, $header)) {
            show_404();
        }

        $this->db->query("SET time_zone = '+07:00'");
        $this->load->library('pengingat_service');
        $terkirim = $this->pengingat_service->kirim(NULL, TRUE);

        $this->output
            ->set_header('Cache-Control: no-store')
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => 'ok', 'pengingat' => $terkirim]));
    }
}
