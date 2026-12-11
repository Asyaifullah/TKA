<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_log_model extends CI_Model {

    public function add_log($data) {
        // Kolom target_type & target_id NOT NULL di DB — beri default kalau kosong
        $data['target_type'] = $data['target_type'] ?? 'system';
        $data['target_id']   = $data['target_id'] ?? 0;

        // Kegagalan menulis log TIDAK boleh menggagalkan proses utama
        // (mis. login): catat ke file log, lanjutkan.
        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $ok = $this->db->insert('admin_logs', $data);
        $this->db->db_debug = $debug;

        if ( ! $ok) {
            $err = $this->db->error();
            log_message('error', 'Gagal menulis audit log [' . ($data['action'] ?? '?') . ']: ' . $err['message']);
            return 0;
        }
        return $this->db->insert_id();
    }

    public function get_all_logs($limit = 200, $offset = 0) {
        $this->db->order_by('created_at', 'DESC');
        $this->db->limit($limit, $offset);
        return $this->db->get('admin_logs')->result();
    }

    /** Log untuk aksi tertentu saja (mis. menu Log Approval milik pejabat). */
    public function get_logs_by_actions(array $actions, $limit = 500) {
        return $this->db->where_in('action', $actions)
                        ->order_by('created_at', 'DESC')
                        ->limit($limit)
                        ->get('admin_logs')->result();
    }

    /** Daftar kode aksi yang pernah tercatat (untuk pilihan filter). */
    public function get_actions() {
        $rows = $this->db->distinct()->select('action')->order_by('action')->get('admin_logs')->result();
        return array_column($rows, 'action');
    }

    public function count_logs() {
        return $this->db->count_all('admin_logs');
    }
}