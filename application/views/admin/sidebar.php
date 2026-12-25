<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/** Menu admin. Kerangka dan gayanya di partials/rangka.php. */
$this->load->view('partials/rangka', [
    'id'      => 'adminSidebar',
    'beranda' => 'dashboard',
    'nama'    => $this->session->userdata('nama') ?? 'Admin',
    'peran'   => lang_line('sidebar_admin_label'),
    'aktif'   => ['admin/dashboard' => 'dashboard'],
    'menu'    => [
        ['judul' => NULL, 'isi' => [
            ['dashboard', lang_line('sidebar_dashboard'), 'fa-table-columns'],
        ]],
        ['judul' => lang_line('sidebar_perusahaan'), 'isi' => [
            ['admin/semua_tka',    lang_line('sidebar_all_tka'),      'fa-id-badge'],
            ['admin/perusahaan',   lang_line('sidebar_company_list'), 'fa-building'],
            ['admin/manage_users', lang_line('sidebar_company_mgmt'), 'fa-users-gear'],
        ]],
        ['judul' => lang_line('sidebar_communication'), 'isi' => [
            ['chat',                   lang_line('sidebar_chat_company'), 'fa-comment-dots', 'chatBadge'],
            ['admin/kirim_notifikasi', lang_line('sidebar_send_notif'),   'fa-paper-plane'],
        ]],
        ['judul' => lang_line('sidebar_reports'), 'isi' => [
            ['statistik',     lang_line('sidebar_statistics'),     'fa-chart-pie'],
            ['admin/laporan', lang_line('sidebar_monthly_report'), 'fa-file-lines'],
            ['admin/logs',    lang_line('sidebar_activity_log'),   'fa-clock-rotate-left'],
        ]],
        ['judul' => lang_line('sidebar_instansi'), 'isi' => [
            ['admin/manage_officers', lang_line('sidebar_officer_mgmt'),    'fa-user-shield'],
            ['admin/upload_ttd',      lang_line('sidebar_letter_settings'), 'fa-stamp'],
            ['admin/sla',             lang_line('sidebar_sla_settings'),    'fa-stopwatch'],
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
