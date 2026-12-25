<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/** Menu pejabat approval. Kerangka dan gayanya di partials/rangka.php. */
$jabatan = ['kasi' => 'Kepala Seksi', 'kabid' => 'Kepala Bidang', 'sekdis' => 'Sekretaris Dinas', 'kadis' => 'Kepala Dinas'];
$peran   = $this->session->userdata('role') ?? '';
$this->load->view('partials/rangka', [
    'id'      => 'approvalSidebar',
    'beranda' => 'approval/dashboard',
    'nama'    => $this->session->userdata('nama') ?? 'Approval',
    'peran'   => $jabatan[$peran] ?? ucfirst($peran),
    'aktif'   => ['approval' => 'approval/index'],
    'menu'    => [
        ['judul' => NULL, 'isi' => [
            ['approval/dashboard', lang_line('sidebar_dashboard'), 'fa-table-columns'],
        ]],
        ['judul' => lang_line('sidebar_approval'), 'isi' => [
            ['approval/index', lang_line('sidebar_pending_list'), 'fa-list-check'],
            ['approval/logs',  lang_line('sidebar_approval_log'), 'fa-clock-rotate-left'],
        ]],
        ['judul' => lang_line('sidebar_reports'), 'isi' => [
            ['statistik', lang_line('sidebar_statistics'), 'fa-chart-pie'],
        ]],
    ],
]);
?>

<script>
// Paginasi dan filter tabel #tbl (halaman Daftar Menunggu)
$(document).ready(function () {
    var tbody = document.querySelector('#tbl tbody');
    if (tbody) {
        var all = Array.from(tbody.querySelectorAll('tr')),
            fil = all,
            pp = 10,
            cp = 1;
        var info = document.getElementById('pgInfo'),
            ctrl = document.getElementById('pgCtrl'),
            sel = document.getElementById('pgSize');

        function render(p) {
            var tot = fil.length,
                pages = Math.max(1, Math.ceil(tot / pp));
            cp = Math.min(Math.max(1, p), pages);
            var s = (cp - 1) * pp,
                e = Math.min(cp * pp, tot);

            all.forEach(function(r) { r.style.display = 'none'; });
            fil.forEach(function(r, i) {
                r.style.display = (i >= s && i < e) ? '' : 'none';
            });

            info.innerHTML = tot > 0
                ? 'Menampilkan <strong>' + (s+1) + '–' + e + '</strong> dari <strong>' + tot + '</strong>'
                : '<strong>0</strong> data ditemukan';

            buildPg(pages);
        }

        function buildPg(pages) {
            ctrl.innerHTML = '';
            if (pages <= 1) return;

            function mk(label, pg, dis, act) {
                var b = document.createElement('button');
                b.className = 'pg-btn' + (act ? ' on' : '');
                b.innerHTML = label;
                b.disabled = dis;
                if (!dis && !act) b.onclick = function() { render(pg); };
                ctrl.appendChild(b);
            }

            mk('<i class="fas fa-chevron-left" style="font-size:9px"></i>', cp-1, cp===1);
            var lo = Math.max(1, cp-2),
                hi = Math.min(pages, lo+4);
            lo = Math.max(1, hi-4);
            if (lo > 1) { mk(1, 1, false, false); if (lo > 2) mk('…', null, true); }
            for (var i = lo; i <= hi; i++) mk(i, i, false, i === cp);
            if (hi < pages) { if (hi < pages-1) mk('…', null, true); mk(pages, pages, false, false); }
            mk('<i class="fas fa-chevron-right" style="font-size:9px"></i>', cp+1, cp===pages);
        }

        document.querySelectorAll('.chip').forEach(function(c) {
            c.addEventListener('click', function() {
                document.querySelectorAll('.chip').forEach(function(x) { x.classList.remove('on'); });
                this.classList.add('on');
                var f = this.dataset.f;
                fil = f === 'all' ? all : all.filter(function(r) { return r.dataset.sla === f; });
                render(1);
            });
        });

        sel.onchange = function() {
            pp = +sel.value;
            render(1);
        };

        render(1);
    }
});
</script>
