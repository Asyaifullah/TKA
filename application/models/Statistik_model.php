<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Statistik_model — angka agregat TKA untuk pimpinan (tanpa data pribadi).
 *
 * Yang dihitung: TKA dengan pengajuan SELESAI (sudah tercatat resmi).
 * Filter:
 *   $tahun    : tahun pengajuan (NULL = semua tahun)
 *   $cakupan  : 'aktif' = hanya yang masih bekerja, 'semua' = termasuk berhenti
 *
 * Kolom isian bebas (kebangsaan, lokasi, bidang usaha) dikelompokkan tanpa
 * membedakan huruf besar/kecil dan spasi di tepi, agar "Japan" dan "JAPAN "
 * terhitung sama.
 */
class Statistik_model extends CI_Model {

    private $tahun   = NULL;
    private $cakupan = 'aktif';

    public function filter($tahun, $cakupan) {
        $this->tahun   = $tahun ? (int) $tahun : NULL;
        $this->cakupan = $cakupan === 'semua' ? 'semua' : 'aktif';
        return $this;
    }

    /** Kondisi dasar sebagai string SQL (nilai sudah aman: int / konstanta). */
    private function where_dasar($alias = 't') {
        $w = ["{$alias}.status = 'SELESAI'"];
        if ($this->tahun) {
            $w[] = "YEAR({$alias}.created_at) = " . (int) $this->tahun;
        }
        if ($this->cakupan === 'aktif' && fitur_aktif('siklus')) {
            $w[] = "{$alias}.status_kerja = 'AKTIF'";
        }
        return implode(' AND ', $w);
    }

    /**
     * @return array{total:int, aktif:int, berhenti:int, perusahaan:int, negara:int}
     */
    public function ringkasan() {
        $siklus = fitur_aktif('siklus');
        $row = $this->db->query(
            'SELECT COUNT(*) AS total,
                    COUNT(DISTINCT t.user_id) AS perusahaan,
                    COUNT(DISTINCT NULLIF(UPPER(TRIM(t.negara_asal)), \'\')) AS negara'
            . ($siklus ? ", SUM(t.status_kerja = 'AKTIF') AS aktif, SUM(t.status_kerja = 'BERHENTI') AS berhenti" : '')
            . ' FROM tka t WHERE ' . $this->where_dasar()
        )->row();

        return [
            'total'      => (int) $row->total,
            'aktif'      => $siklus ? (int) $row->aktif : (int) $row->total,
            'berhenti'   => $siklus ? (int) $row->berhenti : 0,
            'perusahaan' => (int) $row->perusahaan,
            'negara'     => (int) $row->negara,
        ];
    }

    /**
     * Jumlah per nilai kolom, terbanyak dulu.
     *
     * @param  string $kolom negara_asal | bidang_usaha | lokasi_kerja | jabatan | jenis_kelamin | jenis_notifikasi
     * @return array<array{label:string, total:int}>
     */
    public function per_kolom($kolom, $limit = 10) {
        $boleh = ['negara_asal', 'bidang_usaha', 'lokasi_kerja', 'jabatan', 'jenis_kelamin', 'jenis_notifikasi'];
        if ( ! in_array($kolom, $boleh, TRUE)) {
            return [];
        }
        $rows = $this->db->query(
            "SELECT UPPER(TRIM(COALESCE(t.{$kolom}, ''))) AS kunci, MIN(TRIM(t.{$kolom})) AS contoh, COUNT(*) AS total
             FROM tka t WHERE " . $this->where_dasar() . '
             GROUP BY kunci ORDER BY total DESC, kunci ASC'
        )->result();
        return $this->potong($rows, $limit);
    }

    /** 10 perusahaan dengan TKA terbanyak. */
    public function per_perusahaan($limit = 10) {
        $rows = $this->db->query(
            'SELECT UPPER(TRIM(COALESCE(u.perusahaan, \'\'))) AS kunci, MIN(TRIM(u.perusahaan)) AS contoh, COUNT(*) AS total
             FROM tka t LEFT JOIN users u ON u.id = t.user_id
             WHERE ' . $this->where_dasar() . '
             GROUP BY kunci ORDER BY total DESC, kunci ASC'
        )->result();
        return $this->potong($rows, $limit, FALSE);
    }

    /**
     * Pengajuan SELESAI per tahun (abaikan filter tahun) — untuk tren.
     *
     * @return array<int,int> tahun => jumlah
     */
    public function per_tahun() {
        $simpan = $this->tahun;
        $this->tahun = NULL;
        $rows = $this->db->query(
            'SELECT YEAR(t.created_at) AS tahun, COUNT(*) AS total FROM tka t
             WHERE ' . $this->where_dasar() . ' GROUP BY tahun ORDER BY tahun'
        )->result();
        $this->tahun = $simpan;
        $out = [];
        foreach ($rows as $r) {
            if ($r->tahun) $out[(int) $r->tahun] = (int) $r->total;
        }
        return $out;
    }

    /** Daftar tahun yang punya data, untuk pilihan filter. */
    public function daftar_tahun() {
        $rows = $this->db->query("SELECT DISTINCT YEAR(created_at) AS tahun FROM tka WHERE status = 'SELESAI' ORDER BY tahun DESC")->result();
        return array_values(array_filter(array_map(function ($r) { return (int) $r->tahun; }, $rows)));
    }

    /**
     * Rapikan label, gabungkan sisa ke "Lainnya".
     */
    private function potong(array $rows, $limit, $rapikan = TRUE) {
        $out = [];
        $lain = 0;
        foreach ($rows as $i => $r) {
            if ($i >= $limit) {
                $lain += (int) $r->total;
                continue;
            }
            $label = trim((string) $r->contoh);
            if ($label === '') {
                $label = '(tidak diisi)';
            } elseif ($rapikan && $label === mb_strtoupper($label)) {
                // "JAPAN" -> "Japan"; teks campuran dibiarkan apa adanya
                $label = mb_convert_case(mb_strtolower($label), MB_CASE_TITLE);
            }
            $out[] = ['label' => $label, 'total' => (int) $r->total];
        }
        if ($lain > 0) {
            $out[] = ['label' => 'Lainnya', 'total' => $lain];
        }
        return $out;
    }
}
