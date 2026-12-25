<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/** Menu perusahaan. Kerangka dan gayanya di partials/rangka.php. */
$this->load->view('partials/rangka', [
    'id'      => 'userSidebar',
    'beranda' => 'dashboard',
    'nama'    => $this->session->userdata('nama') ?? 'Pengguna',
    'peran'   => $this->session->userdata('perusahaan') ?? 'Perusahaan',
    'aktif'   => ['user/dashboard' => 'dashboard'],
    'menu'    => [
        ['judul' => NULL, 'isi' => [
            ['dashboard', lang_line('sidebar_dashboard'), 'fa-table-columns'],
        ]],
        ['judul' => lang_line('sidebar_tka_submission'), 'isi' => [
            ['user/data_tka', lang_line('sidebar_data_tka'),   'fa-id-badge'],
            ['user/upload',   lang_line('sidebar_new_upload'), 'fa-square-plus'],
        ]],
        ['judul' => lang_line('sidebar_communication'), 'isi' => [
            ['chat',               lang_line('sidebar_chat_admin'),   'fa-comment-dots'],
            ['user/notifications', lang_line('sidebar_notification'), 'fa-bell', 'notifBadgeSidebar'],
        ]],
        ['judul' => lang_line('sidebar_account'), 'isi' => [
            ['user/profile', lang_line('sidebar_my_profile'), 'fa-circle-user'],
        ]],
    ],
]);
?>

<script>
// Jumlah notifikasi belum dibaca di menu, diperbarui tiap 10 detik
(function polling() {
    $.getJSON(<?= json_encode(base_url('user/get_notifications')) ?>).done(function (d) {
        var n = +(d.unread_count || 0);
        $('#notifBadgeSidebar').text(n).toggle(n > 0);
    }).always(function () { setTimeout(polling, 10000); });
})();
</script>
