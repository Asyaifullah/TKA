<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Mutasi_model — laporan perubahan atas TKA yang sudah SELESAI.
 * Tabel: tka_mutasi (migrasi 2026_12_14)
 *
 * Jenis:
 *   PINDAH_LOKASI : lokasi kerja / alamat tinggal berubah
 *   PERPANJANGAN  : paspor, KITAS, atau notifikasi diperpanjang
 *   BERHENTI      : TKA berhenti bekerja / pulang (status_kerja → BERHENTI)
 *
 * Setiap laporan menyimpan data lama & baru (JSON) sebagai jejak audit.
 */
class Mutasi_model extends CI_Model {

    const JENIS = [
        'PINDAH_LOKASI' => 'Pindah lokasi kerja / alamat',
        'PERPANJANGAN'  => 'Perpanjangan dokumen',
        'BERHENTI'      => 'Berhenti bekerja / pulang',
    ];

    /** Kolom tka yang boleh diubah per jenis laporan. */
    const KOLOM = [
        'PINDAH_LOKASI' => ['lokasi_kerja', 'alamat_tinggal'],
        'PERPANJANGAN'  => ['passport_no', 'passport_expiry', 'kitas_no', 'kitas_expiry',
                            'notifikasi_no', 'notifikasi_date', 'notifikasi_expiry'],
        'BERHENTI'      => ['tanggal_berhenti', 'alasan_berhenti'],
    ];

    const ALASAN_BERHENTI = [
        'Kontrak kerja selesai',
        'Kembali ke negara asal',
        'Pindah tugas ke luar Kota Bekasi',
        'Mengundurkan diri',
        'Pemutusan hubungan kerja',
        'Meninggal dunia',
        'Lainnya',
    ];

    public function aktif() {
        return fitur_aktif('siklus');
    }

    /**
     * Simpan laporan + perbarui data TKA dalam satu transaksi.
     *
     * @param object $tka      Baris tka sebelum diubah
     * @param string $jenis    Kunci JENIS
     * @param array  $baru     Kolom => nilai baru (hanya kolom KOLOM[$jenis])
     * @param string $keterangan
     * @param int    $user_id  Pelapor
     * @return bool
     */
    public function catat($tka, $jenis, array $baru, $keterangan, $user_id) {
        if ( ! $this->aktif() || ! isset(self::KOLOM[$jenis])) {
            return FALSE;
        }
        $baru = array_intersect_key($baru, array_flip(self::KOLOM[$jenis]));
        $lama = [];
        foreach ($baru as $k => $v) {
            $lama[$k] = $tka->$k ?? NULL;
        }

        $update = $baru;
        if ($jenis === 'BERHENTI') {
            $update['status_kerja'] = 'BERHENTI';
            $lama['status_kerja']   = $tka->status_kerja ?? 'AKTIF';
        }

        $this->db->trans_start();
        // Hanya TKA yang masih SELESAI & AKTIF yang boleh diubah lewat laporan
        $this->db->where('id', (int) $tka->id)->where('status', 'SELESAI')->where('status_kerja', 'AKTIF')
                 ->update('tka', $update);
        $berubah = $this->db->affected_rows() > 0 || $update === [];
        if ($berubah) {
            $this->db->insert('tka_mutasi', [
                'tka_id'     => (int) $tka->id,
                'user_id'    => (int) $user_id,
                'jenis'      => $jenis,
                'data_lama'  => json_encode($lama, JSON_UNESCAPED_UNICODE),
                'data_baru'  => json_encode($update, JSON_UNESCAPED_UNICODE),
                'keterangan' => $keterangan !== '' ? $keterangan : NULL,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        $this->db->trans_complete();
        return $berubah && $this->db->trans_status();
    }

    /**
     * Riwayat laporan satu TKA, terbaru dulu, dengan nama pelapor.
     *
     * @return array<object>
     */
    public function riwayat($tka_id) {
        if ( ! $this->aktif()) {
            return [];
        }
        $rows = $this->db->select('m.*, u.nama AS pelapor, u.role AS pelapor_role')
                         ->from('tka_mutasi m')
                         ->join('users u', 'u.id = m.user_id', 'left')
                         ->where('m.tka_id', (int) $tka_id)
                         ->order_by('m.created_at', 'DESC')->order_by('m.id', 'DESC')
                         ->get()->result();
        foreach ($rows as $r) {
            $r->lama  = json_decode((string) $r->data_lama, TRUE) ?: [];
            $r->baru  = json_decode((string) $r->data_baru, TRUE) ?: [];
            $r->label = self::JENIS[$r->jenis] ?? $r->jenis;
        }
        return $rows;
    }

    /** Tanggal laporan perubahan terakhir, atau NULL. */
    public function terakhir($tka_id) {
        if ( ! $this->aktif()) {
            return NULL;
        }
        $row = $this->db->select_max('created_at', 'terakhir')->where('tka_id', (int) $tka_id)->get('tka_mutasi')->row();
        return $row ? $row->terakhir : NULL;
    }

    /** Label kolom untuk ditampilkan di riwayat. */
    public static function label_kolom($kolom) {
        $map = [
            'lokasi_kerja' => 'Lokasi kerja', 'alamat_tinggal' => 'Alamat tinggal',
            'passport_no' => 'Nomor paspor', 'passport_expiry' => 'Masa berlaku paspor',
            'kitas_no' => 'Nomor KITAS', 'kitas_expiry' => 'Masa berlaku KITAS',
            'notifikasi_no' => 'Nomor notifikasi', 'notifikasi_date' => 'Tanggal notifikasi',
            'notifikasi_expiry' => 'Notifikasi berlaku s/d',
            'tanggal_berhenti' => 'Tanggal berhenti', 'alasan_berhenti' => 'Alasan',
            'status_kerja' => 'Status kerja',
        ];
        return $map[$kolom] ?? $kolom;
    }
}
