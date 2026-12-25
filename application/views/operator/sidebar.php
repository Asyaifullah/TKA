<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/** Menu operator. Kerangka dan gayanya di partials/rangka.php. */
$this->load->view('partials/rangka', [
    'id'      => 'operatorSidebar',
    'beranda' => 'operator/dashboard',
    'nama'    => $this->session->userdata('nama') ?? 'Operator',
    'peran'   => lang_line('sidebar_operator_label'),
    'menu'    => [
        ['judul' => NULL, 'isi' => [
            ['operator/dashboard', lang_line('sidebar_dashboard'), 'fa-table-columns'],
        ]],
        ['judul' => lang_line('sidebar_letters'), 'isi' => [
            ['operator/semua_tka', lang_line('sidebar_all_submissions'), 'fa-id-badge'],
            ['statistik',          lang_line('sidebar_statistics'),      'fa-chart-pie'],
        ]],
        ['judul' => lang_line('sidebar_communication'), 'isi' => [
            ['operator/chat',             lang_line('sidebar_chat_company'), 'fa-comment-dots', 'chatBadge'],
            ['operator/kirim_notifikasi', lang_line('sidebar_send_notif'),   'fa-paper-plane'],
        ]],
    ],
]);
?>

<script>
// Jumlah chat belum dibaca di menu, diperbarui tiap 10 detik
(function polling() {
    $.getJSON(<?= json_encode(base_url('chat/unread_count')) ?>).done(function (d) {
        var n = +(d.unread || 0);
        $('#chatBadge').text(n).toggle(n > 0);
    }).always(function () { setTimeout(polling, 10000); });
})();
</script>
