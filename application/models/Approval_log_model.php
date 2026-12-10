<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Approval_log_model — riwayat persetujuan & penanda SLA.
 * Tabel: approval_log
 *
 * Nilai kolom status:
 *   'approve' / 'reject'  → keputusan pejabat
 *   'MENUNGGU_*'          → penanda mulai antrian di level tsb + deadline SLA
 */
class Approval_log_model extends CI_Model {

    public function insert($data) {
        return $this->db->insert('approval_log', $data);
    }

    public function get_by_tka($tka_id) {
        $this->db->order_by('created_at', 'DESC');
        return $this->db->get_where('approval_log', ['tka_id' => $tka_id])->result();
    }

    public function get_last_reject($tka_id) {
        $this->db->where('tka_id', $tka_id);
        $this->db->where('status', 'reject');
        $this->db->order_by('created_at', 'DESC');
        $this->db->limit(1);
        return $this->db->get('approval_log')->row();
    }

    /**
     * Ambil SLA untuk level tertentu
     */
    public function get_sla_by_level($level) {
        $this->db->where('level', $level);
        return $this->db->get('approval_sla')->row();
    }

    /**
     * Catat approval baru dengan deadline SLA
     * @param int $tka_id
     * @param int $level
     * @param string $status
     * @param int|null $user_id approver (NULL jika sistem)
     * @param string|null $catatan
     * @return int inserted id
     */
    public function insert_with_sla($tka_id, $level, $status, $user_id = null, $catatan = null) {
        $sla = $this->get_sla_by_level($level);
        $deadline = null;
        if ($sla && $sla->sla_jam > 0) {
            $deadline = date('Y-m-d H:i:s', strtotime("+{$sla->sla_jam} hours"));
        }
        
        $data = [
            'tka_id'      => $tka_id,
            'role'        => ROLE_BY_LEVEL[$level] ?? '',
            'level'       => $level,
            'status'      => $status,
            'user_id'     => $user_id,
            'catatan'     => $catatan,
            'sla_deadline'=> $deadline,
            'created_at'  => date('Y-m-d H:i:s')
        ];
        $this->db->insert('approval_log', $data);
        return $this->db->insert_id();
    }

    /**
     * Log SLA terbaru untuk beberapa TKA sekaligus pada satu level
     * (dipakai daftar antrian approval; menggantikan 1 query per baris).
     *
     * @param  int[] $tka_ids
     * @return array<int,object> [tka_id => log]
     */
    public function get_latest_sla_logs(array $tka_ids, $level, $status) {
        if (empty($tka_ids)) {
            return [];
        }
        $rows = $this->db->where_in('tka_id', array_map('intval', $tka_ids))
                         ->where('level', (int) $level)
                         ->where('status', $status)
                         ->order_by('id', 'ASC')
                         ->get('approval_log')->result();
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r->tka_id] = $r; // baris terakhir (id terbesar) menang
        }
        return $map;
    }

    /**
     * Ambil log approval yang masih aktif (belum di-approve/reject pada level tsb)
     */
    public function get_active_log($tka_id, $level) {
        $this->db->where('tka_id', $tka_id);
        $this->db->where('level', $level);
        $this->db->where_in('status', ['MENUNGGU_KASI','MENUNGGU_KABID','MENUNGGU_SEKDIS','MENUNGGU_KADIS']);
        $this->db->order_by('created_at', 'DESC');
        return $this->db->get('approval_log')->row();
    }

    public function set_warned($log_id) {
        $this->db->where('id', $log_id);
        $this->db->update('approval_log', ['warned_at' => date('Y-m-d H:i:s')]);
    }

    public function set_overdue($log_id) {
        $this->db->where('id', $log_id);
        $this->db->update('approval_log', ['is_overdue' => 1]);
    }

    public function set_escalated($log_id) {
        $this->db->where('id', $log_id);
        $this->db->update('approval_log', ['escalated_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Penanda SLA yang MASIH AKTIF: TKA-nya masih berada di tahap yang sama.
     * (Penanda tahap yang sudah lewat diabaikan agar tidak ada pengingat palsu.)
     */
    private function active_sla_logs() {
        return $this->db->select('approval_log.*')
                        ->from('approval_log')
                        ->join('tka', 'tka.id = approval_log.tka_id AND tka.status = approval_log.status', 'inner', FALSE)
                        ->where_in('approval_log.status', PENDING_STATUSES)
                        ->where('approval_log.sla_deadline IS NOT NULL', NULL, FALSE);
    }

    public function get_approaching_deadline() {
        return $this->active_sla_logs()
                    ->where('approval_log.warned_at IS NULL', NULL, FALSE)
                    ->where('approval_log.sla_deadline >', date('Y-m-d H:i:s'))
                    ->get()->result();
    }

    public function get_new_overdue() {
        return $this->active_sla_logs()
                    ->where('approval_log.is_overdue', 0)
                    ->where('approval_log.sla_deadline <', date('Y-m-d H:i:s'))
                    ->get()->result();
    }

    public function get_not_escalated_overdue() {
        return $this->active_sla_logs()
                    ->where('approval_log.is_overdue', 1)
                    ->where('approval_log.escalated_at IS NULL', NULL, FALSE)
                    ->get()->result();
    }
}
