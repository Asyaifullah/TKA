<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dashboard — halaman awal setelah login; isi menyesuaikan role:
 *   user      → dashboard perusahaan
 *   admin     → dashboard admin (statistik & grafik)
 *   operator  → operator/dashboard
 *   kasi/kabid/sekdis/kadis → approval/index
 */
class Dashboard extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->require_login();
        $this->load->model(['Tka_model', 'Approval_log_model']);
    }

    public function index() {
        switch ($this->session->userdata('role')) {
            case 'user':
                $this->load->library('pengingat_service');
                $this->load->view('user/dashboard', [
                    'tka'        => $this->Tka_model->get_by_user($this->current_user_id()),
                    'peringatan' => $this->pengingat_service->akan_habis($this->current_user_id()),
                ]);
                return;

            case 'admin':
                $this->load->view('admin/dashboard', $this->admin_dashboard_data());
                return;

            case 'operator':
                redirect('operator/dashboard');
                return;

            default:
                redirect('approval/index');
        }
    }

    /**
     * Data dashboard admin. Dioptimasi menjadi ±7 query tetap
     * (versi lama menjalankan >100 query karena query di dalam loop).
     */
    private function admin_dashboard_data() {
        $stage_counts = $this->Tka_model->count_grouped_by_status();
        $proses  = array_sum(array_intersect_key($stage_counts, array_flip(PENDING_STATUSES)));
        $selesai = $stage_counts['SELESAI'];
        $ditolak = $stage_counts['DITOLAK'];
        $chart6  = $this->Tka_model->get_chart_data_6months();
        $this->load->library('pengingat_service');

        return [
            'all_tka'          => $this->Tka_model->get_all_with_company(),
            'total_tka'        => array_sum($stage_counts),
            'total_tka_all'    => array_sum($stage_counts),
            'total_perusahaan' => $this->db->where('role', 'user')->count_all_results('users'),
            'proses'           => $proses,
            'selesai'          => $selesai,
            'ditolak'          => $ditolak,
            'inactive_leads'   => $ditolak,
            'stage_counts'     => $stage_counts,
            'avg_time_stage'   => $this->avg_days_per_stage(),
            'avg_convert_days' => $this->avg_days_to_finish(),
            'recent_rejects'   => $this->db->select('role, catatan, created_at')->where('status', 'reject')
                                           ->order_by('created_at', 'DESC')->limit(10)->get('approval_log')->result(),
            'reasons_lost'     => $this->db->select('catatan, COUNT(*) AS total')->where('status', 'reject')
                                           ->group_by('catatan')->order_by('total', 'DESC')->limit(5)->get('approval_log')->result(),
            'chart_labels'     => json_encode($this->month_labels()),
            'chart_data'       => json_encode($this->Tka_model->count_per_month()),
            'status_data'      => json_encode([$proses, $selesai, $ditolak]),
            'months'           => json_encode($chart6['months']),
            'closed_won'       => json_encode($chart6['closed_won']),
            'closed_lost'      => json_encode($chart6['closed_lost']),
            'in_progress'      => json_encode($chart6['in_progress']),
            'peringatan'       => $this->pengingat_service->akan_habis(),
        ];
    }

    /**
     * Rata-rata hari dari pengajuan dibuat sampai disetujui pejabat tiap tahap.
     *
     * @return array<string,float> ['MENUNGGU_KASI' => 1.2, ..., 'SELESAI' => 0, 'DITOLAK' => 0]
     */
    private function avg_days_per_stage() {
        $result = array_fill_keys(TKA_STATUSES, 0);
        unset($result['DRAFT']);

        $rows = $this->db->query(
            "SELECT al.role, AVG(TIMESTAMPDIFF(SECOND, t.created_at, al.created_at)) / 86400 AS avg_days
             FROM approval_log al
             JOIN tka t ON t.id = al.tka_id
             WHERE al.status = 'approve' AND al.created_at > t.created_at
             GROUP BY al.role"
        )->result();

        foreach ($rows as $r) {
            if (isset(STATUS_BY_ROLE[$r->role])) {
                $result[STATUS_BY_ROLE[$r->role]] = round((float) $r->avg_days, 1);
            }
        }
        return $result;
    }

    /** Rata-rata hari dari pengajuan sampai SELESAI (100 pengajuan selesai terakhir). */
    private function avg_days_to_finish() {
        $row = $this->db->query(
            "SELECT AVG(GREATEST(TIMESTAMPDIFF(SECOND, t.created_at, la.last_approve), 0)) / 86400 AS avg_days
             FROM (SELECT id, created_at FROM tka WHERE status = 'SELESAI' ORDER BY id DESC LIMIT 100) t
             JOIN (SELECT tka_id, MAX(created_at) AS last_approve
                   FROM approval_log WHERE status = 'approve' GROUP BY tka_id) la ON la.tka_id = t.id"
        )->row();
        return $row && $row->avg_days !== NULL ? round((float) $row->avg_days, 1) : 0;
    }

    private function month_labels() {
        $keys = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];
        return array_map(function ($k) {
            return $this->lang->line('month_' . $k);
        }, $keys);
    }
}
