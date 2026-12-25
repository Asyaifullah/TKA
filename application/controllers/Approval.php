<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Approval — halaman pejabat penyetuju berjenjang:
 *   kasi (level 1) → kabid (2) → sekdis (3) → kadis (4) → SELESAI
 *
 * Setiap pejabat hanya bisa melihat & memproses pengajuan yang sedang berada
 * di tahapnya sendiri (STATUS_BY_ROLE di config/constants.php).
 */
class Approval extends MY_Controller {

    /** @var string Role pejabat yang login: kasi|kabid|sekdis|kadis */
    protected $role;

    /** @var string Status antrian milik role ini, mis. MENUNGGU_KASI */
    protected $my_status;

    /** @var int Level 1-4 */
    protected $my_level;

    public function __construct() {
        parent::__construct();
        $this->require_role(array_keys(STATUS_BY_ROLE));

        $this->role      = $this->session->userdata('role');
        $this->my_status = STATUS_BY_ROLE[$this->role];
        $this->my_level  = (int) array_search($this->role, ROLE_BY_LEVEL, TRUE);

        $this->load->model(['Tka_model', 'Berkas_model', 'Approval_log_model', 'User_model', 'Admin_log_model', 'Notification_model']);
    }

    // =====================================================================
    // DAFTAR ANTRIAN & DETAIL
    // =====================================================================

    public function index() {
        $list = $this->db->select('tka.*, users.perusahaan')
                         ->from('tka')
                         ->join('users', 'users.id = tka.user_id')
                         ->where('tka.status', $this->my_status)
                         ->order_by('tka.created_at', 'DESC')
                         ->get()->result();

        // Ambil deadline SLA semua baris sekaligus (sebelumnya 1 query per baris)
        $logs = $this->Approval_log_model->get_latest_sla_logs(array_column($list, 'id'), $this->my_level, $this->my_status);
        foreach ($list as $t) {
            if (isset($logs[(int) $t->id])) {
                $t->sla_deadline = $logs[(int) $t->id]->sla_deadline;
                $t->warned_at    = $logs[(int) $t->id]->warned_at;
            } else {
                // Data lama tanpa penanda SLA: buatkan sekali
                $this->Approval_log_model->insert_with_sla($t->id, $this->my_level, $this->my_status, NULL, 'Penanda SLA otomatis');
                $t->sla_deadline = NULL;
                $t->warned_at    = NULL;
            }
        }

        $this->load->view('approval/list', $this->view_data(['list' => $list]));
    }

    public function detail($id) {
        $tka = $this->Tka_model->get_by_id((int) $id);
        if ( ! $tka) {
            show_404();
        }
        if ($tka->status !== $this->my_status) {
            show_error($this->lang->line('approval_status_invalid'), 403);
        }

        $user = $this->User_model->get_by_id($tka->user_id);
        $this->load->view('approval/detail', $this->view_data([
            'tka'    => $tka,
            'perusahaan_nama' => $user ? $user->perusahaan : '-',
            'berkas' => $this->Berkas_model->get_by_tka($tka->id),
            'logs'   => $this->Approval_log_model->get_by_tka($tka->id),
        ]));
    }

    // =====================================================================
    // PROSES SETUJU / TOLAK
    // =====================================================================

    public function process($id) {
        $this->require_post();

        $action  = $this->input->post('action');
        $catatan = trim((string) $this->input->post('catatan', TRUE));
        if ( ! in_array($action, ['approve', 'reject'], TRUE)) {
            show_error($this->lang->line('approval_action_invalid'), 400);
        }
        if (mb_strlen($catatan) > 2000) {
            $catatan = mb_substr($catatan, 0, 2000);
        }

        $tka = $this->Tka_model->get_by_id((int) $id);
        if ( ! $tka) {
            show_404();
        }

        if ($action === 'reject' && $catatan === '') {
            $this->session->set_flashdata('error', $this->lang->line('approval_flash_reject_note_empty'));
            redirect('approval/detail/' . $tka->id);
        }

        $next_status = ($action === 'approve') ? NEXT_STATUS_BY_ROLE[$this->role] : 'DITOLAK';

        // Ubah status secara atomik: gagal bila status sudah diubah orang lain
        // (mencegah double approve / race condition).
        if ( ! $this->Tka_model->transition_status($tka->id, $this->my_status, $next_status)) {
            $this->session->set_flashdata('error', $this->lang->line('approval_flash_status_changed'));
            redirect('approval/index');
        }

        $this->Approval_log_model->insert([
            'tka_id'  => $tka->id,
            'role'    => $this->role,
            'level'   => $this->my_level,
            'user_id' => $this->current_user_id(),
            'status'  => $action,
            'catatan' => $catatan !== '' ? $catatan : '-',
        ]);

        if ($action === 'approve') {
            $this->after_approve($tka, $next_status);
            $msg = $this->lang->line('approval_flash_approve_success');
        } else {
            $this->after_reject($tka, $catatan);
            $msg = $this->lang->line('approval_flash_reject_success');
        }

        $this->Admin_log_model->add_log([
            'admin_id'    => $this->current_user_id(),
            'admin_name'  => $this->session->userdata('nama'),
            'action'      => strtoupper($action),
            'target_type' => 'tka',
            'target_id'   => $tka->id,
            'description' => ucfirst($action) . ' pengajuan TKA ' . $tka->nama_tka . ' oleh ' . $this->role,
            'ip_address'  => $this->input->ip_address(),
        ]);

        $this->session->set_flashdata('success', $msg);
        redirect('approval/index');
    }

    // =====================================================================
    // LOG & DASHBOARD
    // =====================================================================

    public function logs() {
        // Pejabat hanya melihat riwayat persetujuan. Audit lengkap (login, IP,
        // akses berkas) hanya untuk Admin di menu Log Aktivitas.
        $this->load->view('approval/logs', $this->view_data([
            'logs' => $this->Admin_log_model->get_logs_by_actions(['APPROVE', 'REJECT']),
        ]));
    }

    public function dashboard() {
        $stats = $this->stats();
        $recent_pending = $this->db->select('tka.*, users.perusahaan')
                                   ->from('tka')
                                   ->join('users', 'users.id = tka.user_id')
                                   ->where('tka.status', $this->my_status)
                                   ->order_by('tka.created_at', 'DESC')
                                   ->limit(5)->get()->result();

        $labels = [];
        foreach (['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'] as $m) {
            $labels[] = $this->lang->line('month_' . $m);
        }

        $this->load->view('approval/dashboard', $this->view_data([
            'total_pending'  => $stats['total_pending'],
            'total_approved' => $stats['total_approved'],
            'total_rejected' => $stats['total_rejected'],
            'chart_labels'   => json_encode($labels),
            'chart_data'     => json_encode($stats['chart_data']),
            'pie_data'       => json_encode([$stats['total_approved'], $stats['total_rejected']]),
            'recent_pending' => $recent_pending,
        ]));
    }

    /** Data dashboard untuk refresh via AJAX. */
    public function dashboard_data() {
        $this->json_response($this->stats());
    }

    // =====================================================================
    // NOTIFIKASI
    // =====================================================================

    public function get_notifications() {
        $user_id = $this->current_user_id();
        $this->json_response([
            'unread_count'  => $this->Notification_model->get_unread_count($user_id),
            'notifications' => $this->Notification_model->get_recent($user_id, 10),
        ]);
    }

    public function mark_notification_read($id) {
        $user_id = $this->current_user_id();
        $notif   = $this->Notification_model->get_for_user($id, $user_id);
        $this->Notification_model->mark_as_read($id, $user_id);

        $referer = (string) $this->input->server('HTTP_REFERER');
        if (strpos($referer, 'approval/notifications') !== FALSE) {
            redirect('approval/notifications');
        }
        redirect(($notif && $notif->link) ? safe_internal_url($notif->link, 'approval/index') : 'approval/index');
    }

    public function notifications() {
        $user_id = $this->current_user_id();
        $this->load->view('approval/notifications', $this->view_data([
            'notifications' => $this->Notification_model->get_recent($user_id, 100),
            'unread_count'  => $this->Notification_model->get_unread_count($user_id),
        ]));
    }

    public function mark_all_read() {
        $this->Notification_model->mark_all_read($this->current_user_id());
        $this->session->set_flashdata('success', $this->lang->line('approval_flash_notif_read'));
        redirect('approval/notifications');
    }

    // =====================================================================
    // PRIVATE HELPERS
    // =====================================================================

    private function after_approve($tka, $next_status) {
        $role_name = $this->role_display();

        if ($next_status === 'SELESAI') {
            $this->Tka_model->reset_estimasi($tka->id);
            // Kabar penting: juga lewat WhatsApp bila WA_TOKEN diisi
            $this->load->library('pemberitahuan');
            $this->pemberitahuan->ke_user($tka->user_id, 'Pengajuan Disetujui',
                "Pengajuan TKA Anda (ID: {$tka->id}, {$tka->nama_tka}) sudah disetujui {$role_name}, tahap terakhir persetujuan. "
                . 'Surat keterangan bisa diunduh setelah petugas mengisi nomor surat.',
                'user/detail/' . $tka->id, 'approval', ['wa' => TRUE]);
            return;
        }

        $next_level = $this->my_level + 1;
        $this->Approval_log_model->insert_with_sla($tka->id, $next_level, $next_status, NULL, 'Diteruskan dari ' . $role_name);

        $this->Notification_model->add($tka->user_id, 'Pengajuan Diteruskan',
            "Pengajuan TKA Anda (ID: {$tka->id}) sudah disetujui {$role_name} dan diteruskan ke tahap berikutnya.",
            'user/detail/' . $tka->id, 'approval');

        $this->Notification_model->add_to_role(ROLE_BY_LEVEL[$next_level], 'Pengajuan Menunggu Persetujuan',
            "Pengajuan TKA (ID: {$tka->id}) menunggu persetujuan Anda.", 'approval/detail/' . $tka->id);
    }

    private function after_reject($tka, $catatan) {
        $this->Tka_model->reset_estimasi($tka->id);
        $this->load->library('pemberitahuan');
        $this->pemberitahuan->ke_user($tka->user_id, 'Pengajuan Ditolak',
            "Pengajuan TKA Anda (ID: {$tka->id}, {$tka->nama_tka}) ditolak oleh {$this->role_display()}.\n"
            . "Alasan: {$catatan}\nPerbaiki sesuai alasan di atas, lalu ajukan ulang.",
            'user/detail/' . $tka->id, 'reject', ['wa' => TRUE]);
    }

    /** Statistik ringkas untuk dashboard pejabat. */
    private function stats() {
        return [
            'total_pending'  => $this->db->where('status', $this->my_status)->count_all_results('tka'),
            'total_approved' => $this->db->where('role', $this->role)->where('status', 'approve')->count_all_results('approval_log'),
            'total_rejected' => $this->db->where('role', $this->role)->where('status', 'reject')->count_all_results('approval_log'),
            'chart_data'     => $this->Tka_model->count_per_month(),
        ];
    }

    private function role_display() {
        return $this->lang->line('role_' . $this->role) ?: ucfirst($this->role);
    }

    /** Variabel yang dibutuhkan semua view approval (sidebar, judul). */
    private function view_data(array $data) {
        return array_merge($data, [
            'role'         => $this->role,
            'role_display' => $this->role_display(),
        ]);
    }
}
