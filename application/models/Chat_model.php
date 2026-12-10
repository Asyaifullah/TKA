<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Chat_model — percakapan antara PERUSAHAAN dan STAF Disnaker (admin/operator).
 * Tabel: chat_messages
 *
 * Konsep "kotak masuk bersama": setiap perusahaan punya SATU utas percakapan
 * dengan Disnaker. Admin maupun operator melihat dan membalas utas yang sama,
 * sehingga perusahaan selalu melihat semua balasan staf.
 *
 *   - Pesan dari perusahaan → is_read_admin menandai sudah dibaca staf
 *   - Pesan dari staf       → is_read_user menandai sudah dibaca perusahaan
 *
 * Semua query memakai parameter binding / Query Builder (anti SQL injection).
 */
class Chat_model extends CI_Model {

    /** @return int ID pesan (0 bila gagal) */
    public function send_message($from, $to, $message) {
        $this->db->insert('chat_messages', [
            'from_user_id' => (int) $from,
            'to_user_id'   => (int) $to,
            'message'      => $message,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    /**
     * Utas percakapan satu perusahaan, urut kronologis.
     *
     * @param int $company_id ID akun perusahaan
     * @param int $limit      Jumlah pesan terbaru yang diambil
     * @param int $after_id   Hanya pesan dengan id > nilai ini (untuk polling)
     */
    public function get_thread($company_id, $limit = 100, $after_id = 0) {
        $company_id = (int) $company_id;
        $this->db->group_start()
                 ->where('from_user_id', $company_id)
                 ->or_where('to_user_id', $company_id)
                 ->group_end();
        if ($after_id > 0) {
            $this->db->where('id >', (int) $after_id);
        }
        $rows = $this->db->order_by('id', 'DESC')->limit((int) $limit)->get('chat_messages')->result();
        return array_reverse($rows);
    }

    /** Staf membuka utas → semua pesan dari perusahaan tsb ditandai dibaca. */
    public function mark_read_by_staff($company_id) {
        $this->db->where('from_user_id', (int) $company_id)
                 ->where('is_read_admin', 0)
                 ->update('chat_messages', ['is_read_admin' => 1]);
    }

    /** Perusahaan membuka chat → semua balasan staf ditandai dibaca. */
    public function mark_read_by_company($company_id) {
        $this->db->where('to_user_id', (int) $company_id)
                 ->where('is_read_user', 0)
                 ->update('chat_messages', ['is_read_user' => 1]);
    }

    /** Jumlah pesan perusahaan yang belum dibaca staf (semua perusahaan). */
    public function count_unread_for_staff() {
        return $this->db->from('chat_messages m')
                        ->join('users u', 'u.id = m.from_user_id')
                        ->where('u.role', 'user')
                        ->where('m.is_read_admin', 0)
                        ->count_all_results();
    }

    /** Jumlah balasan staf yang belum dibaca perusahaan. */
    public function count_unread_for_company($company_id) {
        return $this->db->where('to_user_id', (int) $company_id)
                        ->where('is_read_user', 0)
                        ->count_all_results('chat_messages');
    }

    /**
     * Daftar semua perusahaan + pesan terakhir, waktu, dan jumlah belum dibaca.
     * Satu query (versi lama: 2 query per perusahaan / N+1). Terbaru di atas.
     *
     * @param int $staff_id ID staf yang melihat (untuk penanda "pesan dari saya")
     */
    public function get_company_threads($staff_id) {
        $sql = "SELECT u.id, u.nama, u.perusahaan,
                       COALESCE(last.message, '') AS last_message,
                       COALESCE(last.created_at, '0000-00-00 00:00:00') AS last_message_time,
                       (last.from_user_id = ?) AS last_message_from_me,
                       COALESCE(unread.cnt, 0) AS unread_count
                FROM users u
                LEFT JOIN (
                    SELECT CASE WHEN cu.role = 'user' THEN m.from_user_id ELSE m.to_user_id END AS company_id,
                           MAX(m.id) AS last_id
                    FROM chat_messages m
                    JOIN users cu ON cu.id = m.from_user_id
                    GROUP BY company_id
                ) lm ON lm.company_id = u.id
                LEFT JOIN chat_messages last ON last.id = lm.last_id
                LEFT JOIN (
                    SELECT from_user_id, COUNT(*) AS cnt
                    FROM chat_messages
                    WHERE is_read_admin = 0
                    GROUP BY from_user_id
                ) unread ON unread.from_user_id = u.id
                WHERE u.role = 'user'
                ORDER BY (lm.last_id IS NULL), lm.last_id DESC, u.perusahaan ASC";

        $users = $this->db->query($sql, [(int) $staff_id])->result();
        foreach ($users as $u) {
            $u->unread_count         = (int) $u->unread_count;
            $u->last_message_from_me = (bool) $u->last_message_from_me;
        }
        return $users;
    }
}
