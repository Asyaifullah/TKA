<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cron — pemeriksa SLA approval. HANYA bisa dijalankan lewat command line:
 *
 *     php index.php cron run
 *
 * Jadwalkan tiap 15-60 menit (Task Scheduler Windows / crontab Linux).
 * Proses: (1) kirim pengingat mendekati deadline, (2) tandai yang lewat
 * deadline, (3) eskalasi ke atasan, (4) bersihkan data rate-limit kedaluwarsa,
 * (5) pengingat masa berlaku dokumen TKA.
 */
class Cron extends CI_Controller {

    public function __construct() {
        parent::__construct();
        // Pastikan akses hanya melalui CLI
        if (!is_cli()) {
            show_404();
        }
        $this->db->query("SET time_zone = '+07:00'");
        $this->load->model(['Approval_log_model', 'Tka_model', 'Notification_model']);
    }

    /**
     * Endpoint utama yang dipanggil oleh cron: php index.php cron run
     */
    public function run() {
        echo "[CRON] Mulai SLA checker " . date('Y-m-d H:i:s') . "\n";
        
        // 1. Kirim reminder
        $this->kirim_reminder();
        
        // 2. Tandai overdue
        $this->tandai_overdue();
        
        // 3. Eskalasi
        $this->eskalasi();

        // 4. Bersihkan data rate-limit & sesi kedaluwarsa
        if ($this->db->table_exists('rate_limits')) {
            $this->db->where('expires_at <', time())->delete('rate_limits');
        }
        $this->db->where('timestamp <', time() - 86400)->delete('ci_sessions');

        // 5. Pengingat masa berlaku paspor/KITAS/notifikasi (aplikasi, email, WA)
        $this->load->library('pengingat_service');
        echo '[PENGINGAT] Terkirim: ' . $this->pengingat_service->kirim(NULL, TRUE) . "\n";

        echo "[CRON] Selesai.\n";
    }

    /**
     * Proses 1: Kirim notifikasi reminder ke approver yang mendekati deadline
     */
    private function kirim_reminder() {
        $logs = $this->Approval_log_model->get_approaching_deadline();
        
        foreach ($logs as $log) {
            $sla = $this->Approval_log_model->get_sla_by_level($log->level);
            if (!$sla || !$sla->reminder_jam) continue;
            
            // Hitung sisa jam
            $deadline = new DateTime($log->sla_deadline);
            $now = new DateTime();
            $diff_hours = ($deadline->getTimestamp() - $now->getTimestamp()) / 3600;
            
            // Kirim jika sisa waktu <= reminder_jam dan belum di-warned
            if ($diff_hours <= $sla->reminder_jam && empty($log->warned_at)) {
                $message = "Pengingat: Pengajuan TKA #{$log->tka_id} menunggu persetujuan Anda. "
                         . "Batas waktu: " . sisa_waktu_label($log->sla_deadline);
                $this->notify_level($log->level, 'Pengingat Batas Waktu', $message, 'approval/detail/' . $log->tka_id, 'reminder');
                
                // Tandai sudah di-warned
                $this->Approval_log_model->set_warned($log->id);
                echo "[REMINDER] Level {$log->level} TKA#{$log->tka_id} - sisa " . round($diff_hours,1) . " jam\n";
            }
        }
    }

    /**
     * Proses 2: Tandai overdue dan notifikasi ke approver & user
     */
    private function tandai_overdue() {
        $logs = $this->Approval_log_model->get_new_overdue();
        
        foreach ($logs as $log) {
            // Tandai overdue
            $this->Approval_log_model->set_overdue($log->id);
            $this->Tka_model->set_overdue_flag($log->tka_id, 1);
            
            // Notifikasi ke approver
            $msg = "Peringatan: Pengajuan TKA #{$log->tka_id} telah melewati batas waktu persetujuan!";
            $this->notify_level($log->level, 'Melewati Batas Waktu', $msg, 'approval/detail/' . $log->tka_id, 'overdue');
            
            // Notifikasi ke user pemohon
            $tka = $this->Tka_model->get_detail_tka($log->tka_id);
            if ($tka && $tka->user_id) {
                $nama_level = APPROVAL_LEVELS[$log->level] ?? '';
                $msg_user = "Pengajuan TKA Anda (#{$log->tka_id}) mengalami keterlambatan pada tahap "
                          . label_status_tka($nama_level) . ". Kami sedang menindaklanjuti.";
                $this->Notification_model->add($tka->user_id, 'Keterlambatan Proses', $msg_user, 'user/detail/' . $log->tka_id, 'overdue');
            }
            
            echo "[OVERDUE] Level {$log->level} TKA#{$log->tka_id} - deadline " . $log->sla_deadline . "\n";
        }
    }

    /**
     * Proses 3: Eskalasi ke level di atasnya
     */
    private function eskalasi() {
        $logs = $this->Approval_log_model->get_not_escalated_overdue();
        
        foreach ($logs as $log) {
            $level_asal = $log->level;
            $level_atas = $level_asal + 1;
            
            // Penerima: role di atasnya (Kadis overdue -> admin). Hanya akun aktif.
            $role_atas = ($level_atas <= 4) ? ROLE_BY_LEVEL[$level_atas] : 'admin';
            $penerima  = $this->db->where('role', $role_atas)->where('is_active', 1)
                                  ->order_by('id', 'ASC')->get('users')->row();

            if ($penerima) {
                $level_nama = isset(APPROVAL_LEVELS[$level_asal]) ? label_status_tka(APPROVAL_LEVELS[$level_asal]) : '';
                $msg = "Eskalasi: Pengajuan TKA #{$log->tka_id} pada tahap {$level_nama} telah melewati batas waktu. "
                     . "Mohon segera ditindaklanjuti.";
                $this->Notification_model->add_to_role($role_atas, 'Eskalasi Pengajuan', $msg, NULL, 'eskalasi');

                // ke_user_id = salah satu penerima aktif (kolom hanya menampung satu id)
                // Catat eskalasi
                $this->db->insert('escalation_log', [
                    'tka_id' => $log->tka_id,
                    'dari_user_id' => null,
                    'ke_user_id' => $penerima->id,
                    'level_asal' => $level_asal,
                    'jenis' => 'eskalasi',
                    'catatan' => 'Sistem otomatis',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                
                echo "[ESKALASI] Level {$level_asal} TKA#{$log->tka_id} ke {$penerima->role}\n";
            }
            
            // Tandai sudah dieskalasi
            $this->Approval_log_model->set_escalated($log->id);
        }
    }

    /**
     * Kirim notifikasi ke SEMUA pejabat AKTIF pada level approval tertentu
     * (add_to_role sudah menyaring is_active = 1).
     */
    private function notify_level($level, $title, $message, $link, $type) {
        $role = ROLE_BY_LEVEL[$level] ?? null;
        if ($role) {
            $this->Notification_model->add_to_role($role, $title, $message, $link, $type);
        }
    }
}
