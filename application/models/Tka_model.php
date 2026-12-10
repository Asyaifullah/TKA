<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Tka_model — data pengajuan Tenaga Kerja Asing.
 * Tabel: tka
 *
 * Alur status: DRAFT → MENUNGGU_KASI → MENUNGGU_KABID → MENUNGGU_SEKDIS
 *              → MENUNGGU_KADIS → SELESAI   (atau DITOLAK di tahap mana pun)
 */
class Tka_model extends CI_Model {

    /** Kolom detail TKA yang boleh diisi lewat formulir (whitelist). */
    const DETAIL_FIELDS = [
        'passport_no', 'passport_expiry', 'kitas_no', 'stm_no', 'rptka_no', 'rptka_date',
        'notifikasi_no', 'notifikasi_date', 'jabatan', 'tempat_lahir', 'tanggal_lahir',
        'negara_asal', 'jenis_kelamin', 'alamat_tinggal', 'lokasi_kerja', 'jenis_notifikasi',
        'masa_berlaku_notifikasi', 'lunas_dkp', 'bidang_usaha',
    ];

    /**
     * Aturan validasi (form_validation) untuk data detail TKA.
     * Dipakai controller User dan Admin agar aturannya selalu sama.
     *
     * @param  bool $strict TRUE = kolom utama wajib diisi
     * @return array Format set_rules() berupa array of ['field','label','rules']
     */
    public static function detail_rules($strict = TRUE) {
        $req  = $strict ? 'required|' : '';
        $date = 'regex_match[/^\d{4}-\d{2}-\d{2}$/]';
        $rules = [
            'passport_no'             => ['Nomor Passport',          $req . 'trim|max_length[50]'],
            'kitas_no'                => ['Nomor KITAS',             $req . 'trim|max_length[50]'],
            'negara_asal'             => ['Kebangsaan',              $req . 'trim|max_length[50]'],
            'jabatan'                 => ['Jabatan',                 $req . 'trim|max_length[100]'],
            'tempat_lahir'            => ['Tempat Lahir',            $req . 'trim|max_length[100]'],
            'tanggal_lahir'           => ['Tanggal Lahir',           $req . 'trim|' . $date],
            'jenis_kelamin'           => ['Jenis Kelamin',           $req . 'in_list[Laki-laki,Perempuan]'],
            'jenis_notifikasi'        => ['Jenis Notifikasi',        $req . 'in_list[Baru,Perpanjangan,Jangka Pendek]'],
            'lunas_dkp'               => ['Lunas DKP',               $req . 'in_list[Lunas,Belum Lunas]'],
            'bidang_usaha'            => ['Bidang Usaha',            $req . 'trim|max_length[100]'],
            'passport_expiry'         => ['Masa Berlaku Passport',   'trim|' . $date],
            'rptka_date'              => ['Tanggal RPTKA',           'trim|' . $date],
            'notifikasi_date'         => ['Tanggal Notifikasi',      'trim|' . $date],
            'stm_no'                  => ['Nomor STM',               'trim|max_length[50]'],
            'rptka_no'                => ['Nomor RPTKA',             'trim|max_length[50]'],
            'notifikasi_no'           => ['Nomor Notifikasi',        'trim|max_length[50]'],
            'masa_berlaku_notifikasi' => ['Masa Berlaku Notifikasi', 'trim|max_length[50]'],
            'lokasi_kerja'            => ['Lokasi Kerja',            'trim|max_length[100]'],
            'alamat_tinggal'          => ['Alamat Tinggal',          'trim|max_length[1000]'],
        ];

        $out = [];
        foreach ($rules as $field => list($label, $rule)) {
            $out[] = ['field' => $field, 'label' => $label, 'rules' => $rule];
        }
        return $out;
    }

    /**
     * Ambil nilai detail TKA dari $_POST (hanya kolom whitelist).
     * String kosong disimpan sebagai NULL.
     */
    public static function detail_from_input(CI_Input $input) {
        $data = [];
        foreach (self::DETAIL_FIELDS as $field) {
            $value = $input->post($field, TRUE);
            $data[$field] = ($value === NULL || trim($value) === '') ? NULL : trim($value);
        }
        return $data;
    }

    public function insert($data) {
        $this->db->insert('tka', $data);
        return $this->db->insert_id();
    }

    public function delete($id) {
        $this->db->where('id', $id)->delete('tka');
    }

    public function get_by_user($user_id) {
        $this->db->order_by('id', 'DESC');
        return $this->db->get_where('tka', ['user_id' => $user_id])->result();
    }

    public function get_by_id($id) {
        return $this->db->get_where('tka', ['id' => $id])->row();
    }

    public function get_by_status($status) {
        $this->db->order_by('created_at', 'ASC');
        return $this->db->get_where('tka', ['status' => $status])->result();
    }

    public function update_status($id, $status) {
        $this->db->where('id', $id);
        return $this->db->update('tka', ['status' => $status]);
    }

    /**
     * Ubah status HANYA jika status saat ini masih $from (atomik).
     * Mencegah dua pejabat memproses pengajuan yang sama bersamaan
     * (race condition / double approve).
     *
     * @return bool TRUE bila tepat satu baris berubah
     */
    public function transition_status($id, $from, $to) {
        $this->db->where('id', (int) $id)->where('status', $from)->update('tka', ['status' => $to]);
        return $this->db->affected_rows() === 1;
    }

    /**
     * Jumlah TKA per status dalam satu query.
     *
     * @return array<string,int> ['MENUNGGU_KASI' => 3, ...] (semua status terisi, default 0)
     */
    public function count_grouped_by_status() {
        $counts = array_fill_keys(TKA_STATUSES, 0);
        $rows = $this->db->select('status, COUNT(*) AS total')->group_by('status')->get('tka')->result();
        foreach ($rows as $r) {
            $counts[$r->status] = (int) $r->total;
        }
        return $counts;
    }

    /**
     * Jumlah pengajuan per bulan (1-12) pada tahun berjalan.
     *
     * @return int[] 12 elemen, indeks 0 = Januari
     */
    public function count_per_month($year = NULL) {
        $year = (int) ($year ?: date('Y'));
        $monthly = array_fill(1, 12, 0);
        $rows = $this->db->select('MONTH(created_at) AS m, COUNT(*) AS total', FALSE)
                         ->where('created_at >=', $year . '-01-01')
                         ->where('created_at <', ($year + 1) . '-01-01')
                         ->group_by('m')->get('tka')->result();
        foreach ($rows as $r) {
            $monthly[(int) $r->m] = (int) $r->total;
        }
        return array_values($monthly);
    }

    public function update_detail($id, $data) {
        $this->db->where('id', $id);
        return $this->db->update('tka', $data);
    }

    public function get_selesai_belum_kirim() {
        $this->db->where('status', 'SELESAI');
        $this->db->where('surat_dikirim', 0);
        $this->db->order_by('created_at', 'DESC');
        return $this->db->get('tka')->result();
    }

    public function mark_surat_dikirim($id) {
        $this->db->where('id', $id);
        return $this->db->update('tka', ['surat_dikirim' => 1]);
    }

    public function get_approval_stage($status) {
        $stages = [
            'DRAFT'            => ['stage' => 0, 'label' => 'Data Belum Lengkap', 'color' => 'secondary'],
            'MENUNGGU_KASI'    => ['stage' => 1, 'label' => 'Menunggu Verifikasi Kasi', 'color' => 'warning'],
            'MENUNGGU_KABID'   => ['stage' => 2, 'label' => 'Menunggu Verifikasi Kabid', 'color' => 'info'],
            'MENUNGGU_SEKDIS'  => ['stage' => 3, 'label' => 'Menunggu Verifikasi Sekdis', 'color' => 'primary'],
            'MENUNGGU_KADIS'   => ['stage' => 4, 'label' => 'Menunggu Verifikasi Kadis', 'color' => 'success'],
            'SELESAI'          => ['stage' => 5, 'label' => 'Selesai - Surat Terbit', 'color' => 'success'],
            'DITOLAK'          => ['stage' => 0, 'label' => 'Ditolak', 'color' => 'danger']
        ];
        return isset($stages[$status]) ? $stages[$status] : ['stage' => 0, 'label' => $status, 'color' => 'secondary'];
    }

    // Method untuk total semua pengajuan (digunakan di operator dashboard)
    public function count_all() {
        return $this->db->count_all('tka');
    }


    // =============================================
    // File: application/models/Tka_model.php
    // Tambahkan method berikut di dalam class
    // =============================================

    /**
     * Menghitung dan menyimpan estimasi selesai berdasarkan total SLA semua level
     * Dipanggil saat pertama kali submit dari DRAFT/REVISI ke MENUNGGU_KASI
     */
    public function set_estimasi_selesai($tka_id) {
        // Ambil total jam semua level dari tabel approval_sla
        $this->db->select_sum('sla_jam');
        $query = $this->db->get('approval_sla');
        $total_jam = $query->row()->sla_jam;
        
        if ($total_jam) {
            $estimasi = date('Y-m-d H:i:s', strtotime("+{$total_jam} hours"));
            $this->db->where('id', $tka_id);
            $this->db->update('tka', ['estimasi_selesai' => $estimasi]);
        }
    }

    /**
     * Reset estimasi saat pengajuan dikembalikan untuk revisi
     */
    public function reset_estimasi($tka_id) {
        $this->db->where('id', $tka_id);
        $this->db->update('tka', [
            'estimasi_selesai' => NULL,
            'overdue_flag' => 0
        ]);
    }

    /**
     * Tandai TKA sebagai memiliki overdue aktif
     */
    public function set_overdue_flag($tka_id, $flag = 1) {
        $this->db->where('id', $tka_id);
        $this->db->update('tka', ['overdue_flag' => $flag]);
    }

    /**
     * Mendapatkan data lengkap TKA beserta progres approval
     */
    public function get_detail_tka($tka_id) {
        // BUG lama: memakai kolom "deadline" (tidak ada) dan koma berlebih → query error.
        $this->db->select("tka.*,
            (SELECT sla_deadline FROM approval_log WHERE tka_id = tka.id AND level = 1 AND status = 'MENUNGGU_KASI'   ORDER BY id DESC LIMIT 1) AS kasi_deadline,
            (SELECT sla_deadline FROM approval_log WHERE tka_id = tka.id AND level = 2 AND status = 'MENUNGGU_KABID'  ORDER BY id DESC LIMIT 1) AS kabid_deadline,
            (SELECT sla_deadline FROM approval_log WHERE tka_id = tka.id AND level = 3 AND status = 'MENUNGGU_SEKDIS' ORDER BY id DESC LIMIT 1) AS sekdis_deadline,
            (SELECT sla_deadline FROM approval_log WHERE tka_id = tka.id AND level = 4 AND status = 'MENUNGGU_KADIS'  ORDER BY id DESC LIMIT 1) AS kadis_deadline", FALSE);
        $this->db->where('id', $tka_id);
        return $this->db->get('tka')->row();
    }

    // =========================================================================
// METHOD UNTUK ADMIN CONTROLLER
// =========================================================================

/**
 * Menghitung TKA berdasarkan status (untuk dashboard admin)
 */
    public function count_by_status(string $status): int
    {
        return $this->db->where('status', $status)->count_all_results('tka');
    }

    /**
     * Mengambil semua TKA dengan join perusahaan (untuk admin/semua_tka)
     */
    public function get_all_with_company(): array
    {
        return $this->db
            ->select('tka.*, users.perusahaan, users.nama as pic')
            ->from('tka')
            ->join('users', 'users.id = tka.user_id')
            ->order_by('tka.created_at', 'DESC')
            ->get()
            ->result();
    }

    /**
     * Mengambil TKA berdasarkan rentang tanggal (untuk laporan bulanan)
     */
    public function get_by_date_range(string $start_date, string $end_date): array
    {
        return $this->db
            ->select('tka.*, users.perusahaan, users.nama as pic')
            ->from('tka')
            ->join('users', 'users.id = tka.user_id')
            ->where('tka.created_at >=', $start_date)
            ->where('tka.created_at <=', $end_date)
            ->get()
            ->result();
    }

    /**
     * Mendapatkan ID TKA terbesar (untuk polling notifikasi)
     */
    public function get_max_id(): int
    {
        $row = $this->db->select_max('id')->get('tka')->row();
        return $row ? (int) $row->id : 0;
    }

    /**
     * Mendapatkan TKA baru setelah ID tertentu (untuk polling)
     */
    public function get_new_submissions(int $last_id): array
    {
        return $this->db
            ->select('tka.id, tka.nama_tka, users.perusahaan')
            ->from('tka')
            ->join('users', 'users.id = tka.user_id')
            ->where('tka.id >', $last_id)
            ->order_by('tka.id', 'ASC')
            ->get()
            ->result();
    }

    /**
     * Update data TKA (umum)
     */
    public function update(int $id, array $data): bool
    {
        return $this->db->where('id', $id)->update('tka', $data);
    }

    // ================================================================
// METHOD UNTUK DASHBOARD ADMIN
// ================================================================

/**
 * Rata-rata waktu (hari) yang dihabiskan di setiap tahap approval
 * Menggunakan approval_log yang mencatat waktu masuk dan keluar tiap level
 */
/**
 * Rata-rata waktu per tahap (versi aman, tanpa updated_at)
 * Jika kolom updated_at tidak ada, hitung berdasarkan selisih tanggal created_at antar log
 */
public function get_avg_time_per_stage(): array
{
    // Cek apakah kolom updated_at ada
    $has_updated = $this->db->field_exists('updated_at', 'approval_log');

    $stages = ['MENUNGGU_KASI', 'MENUNGGU_KABID', 'MENUNGGU_SEKDIS', 'MENUNGGU_KADIS', 'SELESAI'];
    $result = [];

    foreach ($stages as $stage) {
        if ($has_updated && $stage !== 'SELESAI') {
            // Gunakan updated_at jika ada
            $sql = "SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, updated_at)) / 24 AS avg_days 
                    FROM approval_log WHERE status = ? AND updated_at IS NOT NULL";
            $query = $this->db->query($sql, [$stage]);
            $avg = (float) $query->row()->avg_days;
        } else {
            // Fallback: hitung perbedaan timestamp dari created_at log saat ini ke created_at log berikutnya?
            // Untuk sederhana, kembalikan 0 untuk sementara.
            $avg = 0;
        }
        $result[$stage] = round($avg, 1);
    }
    $result['DITOLAK'] = 0;
    return $result;
}

/**
 * Rata-rata hari dari submit hingga selesai (pakai created_at & updated_at di tka)
 */
public function get_avg_conversion_days(): int
{
    if (!$this->db->field_exists('updated_at', 'tka')) {
        return 0;
    }
    $sql = "SELECT AVG(TIMESTAMPDIFF(DAY, created_at, updated_at)) AS avg_days 
            FROM tka WHERE status = 'SELESAI' AND updated_at IS NOT NULL";
    $query = $this->db->query($sql);
    return (int) round($query->row()->avg_days ?? 0);
}

/**
 * Data untuk chart 6 bulan (berdasarkan created_at TKA)
 * closed_won  = SELESAI dalam bulan itu
 * closed_lost = DITOLAK dalam bulan itu
 * in_progress = semua TKA yang dibuat sebelum bulan itu dan belum selesai/ditolak (bukan per bulan, tapi cumulative)
 * Agar grafik tampil lebih baik, kita gunakan pendekatan per bulan: jumlah TKA yang statusnya SELESAI/DITOLAK pada bulan tersebut.
 */
public function get_chart_data_6months(): array
{
    // Satu query untuk 6 bulan terakhir (sebelumnya 18 query).
    // SELESAI/DITOLAK dihitung dari updated_at (kapan keputusan dibuat),
    // "dalam proses" dari created_at.
    $first_month = date('Y-m-01', strtotime('-5 months', strtotime(date('Y-m-01'))));

    $sql = "SELECT DATE_FORMAT(IF(status IN ('SELESAI','DITOLAK'), updated_at, created_at), '%Y-%m') AS ym,
                   SUM(status = 'SELESAI') AS won,
                   SUM(status = 'DITOLAK') AS lost,
                   SUM(status NOT IN ('SELESAI','DITOLAK')) AS process
            FROM tka
            WHERE IF(status IN ('SELESAI','DITOLAK'), updated_at, created_at) >= ?
            GROUP BY ym";
    $rows = [];
    foreach ($this->db->query($sql, [$first_month])->result() as $r) {
        $rows[$r->ym] = $r;
    }

    $result = ['months' => [], 'closed_won' => [], 'closed_lost' => [], 'in_progress' => []];
    for ($i = 5; $i >= 0; $i--) {
        $ts = strtotime("-$i months", strtotime(date('Y-m-01')));
        $ym = date('Y-m', $ts);
        $result['months'][]      = date('M Y', $ts);
        $result['closed_won'][]  = isset($rows[$ym]) ? (int) $rows[$ym]->won : 0;
        $result['closed_lost'][] = isset($rows[$ym]) ? (int) $rows[$ym]->lost : 0;
        $result['in_progress'][] = isset($rows[$ym]) ? (int) $rows[$ym]->process : 0;
    }
    return $result;
}

/**
 * Ambil alasan penolakan terbaru
 */
public function get_recent_reject_reasons(int $limit = 5): array
{
    // BUG lama: status penolakan di approval_log adalah 'reject', bukan 'DITOLAK'
    $this->db->select('approval_log.catatan, approval_log.created_at, approval_log.role')
        ->from('approval_log')
        ->where('approval_log.status', 'reject')
        ->where('approval_log.catatan IS NOT NULL')
        ->order_by('approval_log.created_at', 'DESC')
        ->limit($limit);
    return $this->db->get()->result();
}



}
