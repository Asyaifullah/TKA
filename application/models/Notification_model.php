<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Notification_model — notifikasi di dalam aplikasi (ikon lonceng).
 * Tabel: notifications
 *
 * Gunakan add() untuk SEMUA pengiriman notifikasi agar format datanya seragam.
 */
class Notification_model extends CI_Model {

    /**
     * Kirim notifikasi ke satu pengguna.
     *
     * @param int         $user_id
     * @param string      $title
     * @param string      $message
     * @param string|null $link    URI/URL internal (divalidasi saat diklik)
     * @param string      $type    info | approval | reject | reminder | overdue | eskalasi
     * @return int ID notifikasi
     */
    public function add($user_id, $title, $message, $link = NULL, $type = 'info') {
        $this->db->insert('notifications', [
            'user_id'    => (int) $user_id,
            'title'      => mb_substr((string) $title, 0, 255),
            'message'    => (string) $message,
            'link'       => $link !== NULL && $link !== '' ? mb_substr($link, 0, 255) : NULL,
            'type'       => $type,
            'is_read'    => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    /**
     * Kirim notifikasi yang sama ke semua pengguna dengan role tertentu.
     *
     * @return int Jumlah penerima
     */
    public function add_to_role($role, $title, $message, $link = NULL, $type = 'info') {
        $users = $this->db->select('id')->where('role', $role)->where('is_active', 1)->get('users')->result();
        foreach ($users as $u) {
            $this->add($u->id, $title, $message, $link, $type);
        }
        return count($users);
    }

    public function get_unread_count($user_id) {
        return $this->db->where('user_id', (int) $user_id)->where('is_read', 0)->count_all_results('notifications');
    }

    public function get_recent($user_id, $limit = 10) {
        return $this->db->where('user_id', (int) $user_id)
                        ->order_by('created_at', 'DESC')
                        ->limit((int) $limit)
                        ->get('notifications')
                        ->result();
    }

    /** Ambil satu notifikasi milik pengguna tertentu (NULL bila bukan miliknya). */
    public function get_for_user($id, $user_id) {
        return $this->db->where('id', (int) $id)->where('user_id', (int) $user_id)->get('notifications')->row();
    }

    public function mark_as_read($id, $user_id) {
        $this->db->where('id', (int) $id)->where('user_id', (int) $user_id)->update('notifications', ['is_read' => 1]);
    }

    public function mark_all_read($user_id) {
        $this->db->where('user_id', (int) $user_id)->where('is_read', 0)->update('notifications', ['is_read' => 1]);
    }
}
