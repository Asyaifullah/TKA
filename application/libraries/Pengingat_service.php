<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pengingat_service — pengingat masa berlaku paspor, KITAS, dan notifikasi
 * TKA yang sudah SELESAI dan masih AKTIF bekerja.
 *
 * Pengingat dikirim ke perusahaan pada saat sisa masa berlaku <= 60, 30,
 * dan 7 hari, serta saat sudah habis. Setiap tahap hanya dikirim SEKALI
 * per dokumen (dicatat di tabel pengingat_log). Bila tanggal habis diubah
 * (diperpanjang), hitungan mulai lagi dari awal untuk tanggal baru.
 *
 * kirim() dipanggil terjadwal sekali sehari dari:
 *   - Cron server: php index.php cron run
 *   - Vercel Cron: GET /tugas/harian (lihat vercel.json, butuh CRON_SECRET)
 * akan_habis() dipakai dashboard admin & perusahaan untuk menampilkan
 * daftar peringatan, sehingga peringatan tetap terlihat walau cron belum
 * terpasang.
 */
class Pengingat_service {

    /** Tahap pengingat (hari sebelum habis), dari yang paling longgar. */
    const TAHAP = [60, 30, 7, 0];

    /** Kolom tanggal => label dokumen. */
    const DOKUMEN = [
        'PASPOR'     => ['passport_expiry',   'Paspor'],
        'KITAS'      => ['kitas_expiry',      'KITAS'],
        'NOTIFIKASI' => ['notifikasi_expiry', 'Notifikasi penggunaan TKA'],
    ];

    /** @var CI_Controller */
    private $CI;

    public function __construct() {
        $this->CI =& get_instance();
    }

    /**
     * Daftar dokumen TKA yang akan/sudah habis dalam $hari ke depan.
     *
     * @param  int|null $user_id NULL = semua perusahaan
     * @param  int      $hari
     * @return array<object> tiap item: tka_id, nama_tka, user_id, perusahaan,
     *                       jenis, label, tanggal_habis, sisa_hari
     */
    public function akan_habis($user_id = NULL, $hari = 60) {
        if ( ! fitur_aktif('pengingat')) {
            return [];
        }
        $batas = date('Y-m-d', strtotime('+' . (int) $hari . ' days'));
        $kondisi = [];
        foreach (self::DOKUMEN as $d) {
            $kondisi[] = "(t.{$d[0]} IS NOT NULL AND t.{$d[0]} > '1900-01-01' AND t.{$d[0]} <= " . $this->CI->db->escape($batas) . ')';
        }

        $q = $this->CI->db->select('t.id, t.user_id, t.nama_tka, t.passport_expiry, t.kitas_expiry, t.notifikasi_expiry, u.perusahaan')
            ->from('tka t')
            ->join('users u', 'u.id = t.user_id', 'left')
            ->where('t.status', 'SELESAI')
            ->where('(' . implode(' OR ', $kondisi) . ')', NULL, FALSE);
        if (fitur_aktif('siklus')) {
            $q->where('t.status_kerja', 'AKTIF');
        }
        if ($user_id !== NULL) {
            $q->where('t.user_id', (int) $user_id);
        }

        $out = [];
        foreach ($q->get()->result() as $t) {
            foreach (self::DOKUMEN as $jenis => list($kolom, $label)) {
                $sisa = sisa_hari($t->$kolom);
                if ($sisa === NULL || $sisa > $hari) {
                    continue;
                }
                $out[] = (object) [
                    'tka_id'        => (int) $t->id,
                    'user_id'       => (int) $t->user_id,
                    'nama_tka'      => $t->nama_tka,
                    'perusahaan'    => $t->perusahaan,
                    'jenis'         => $jenis,
                    'label'         => $label,
                    'tanggal_habis' => substr($t->$kolom, 0, 10),
                    'sisa_hari'     => $sisa,
                ];
            }
        }
        usort($out, function ($a, $b) { return $a->sisa_hari <=> $b->sisa_hari; });
        return $out;
    }

    /**
     * Kirim pengingat yang jatuh tempo dan belum pernah dikirim.
     *
     * @param  int|null $user_id   NULL = semua perusahaan
     * @param  bool     $luar_app  TRUE = juga email & WhatsApp
     * @return int Jumlah pengingat yang dikirim
     */
    public function kirim($user_id = NULL, $luar_app = FALSE) {
        if ( ! fitur_aktif('pengingat')) {
            return 0;
        }
        $this->CI->load->library('pemberitahuan');
        $terkirim = 0;

        foreach ($this->akan_habis($user_id, max(self::TAHAP)) as $item) {
            $tahap = $this->tahap_untuk($item->sisa_hari);
            if ($tahap === NULL) {
                continue;
            }

            // Klaim tahap ini lebih dulu: INSERT IGNORE gagal diam-diam bila
            // sudah pernah dikirim (indeks unik), jadi tidak ada pengingat dobel
            // walau cron dan dashboard berjalan bersamaan.
            $this->CI->db->query(
                'INSERT IGNORE INTO pengingat_log (tka_id, jenis, tanggal_habis, batas_hari, created_at) VALUES (?, ?, ?, ?, ?)',
                [$item->tka_id, $item->jenis, $item->tanggal_habis, $tahap, date('Y-m-d H:i:s')]
            );
            if ($this->CI->db->affected_rows() < 1) {
                continue;
            }

            list($judul, $pesan) = $this->susun_pesan($item);
            $this->CI->pemberitahuan->ke_user(
                $item->user_id, $judul, $pesan, 'user/detail/' . $item->tka_id,
                $item->sisa_hari < 0 ? 'overdue' : 'reminder',
                ['email' => $luar_app, 'wa' => $luar_app]
            );
            $terkirim++;
        }
        return $terkirim;
    }

    /**
     * Tahap terketat yang sudah tercapai, mis. sisa 25 hari -> 30.
     * Tahap yang lebih longgar (60) tidak dikirim lagi bila terlewat.
     *
     * @return int|null
     */
    private function tahap_untuk($sisa) {
        $tahap = NULL;
        foreach (self::TAHAP as $t) {
            if ($sisa <= $t) {
                $tahap = $t;
            }
        }
        return $tahap;
    }

    private function susun_pesan($item) {
        $tgl = date('d-m-Y', strtotime($item->tanggal_habis));
        if ($item->sisa_hari < 0) {
            $judul = "{$item->label} {$item->nama_tka} sudah habis";
            $pesan = "{$item->label} atas nama {$item->nama_tka} sudah habis masa berlakunya sejak {$tgl}. "
                   . 'Segera lakukan perpanjangan, lalu laporkan data barunya lewat menu Detail TKA > Lapor Perubahan.';
        } elseif ($item->sisa_hari === 0) {
            $judul = "{$item->label} {$item->nama_tka} habis hari ini";
            $pesan = "{$item->label} atas nama {$item->nama_tka} habis masa berlakunya hari ini ({$tgl}). "
                   . 'Segera lakukan perpanjangan, lalu laporkan data barunya lewat menu Detail TKA > Lapor Perubahan.';
        } else {
            $judul = "{$item->label} {$item->nama_tka} habis dalam {$item->sisa_hari} hari";
            $pesan = "{$item->label} atas nama {$item->nama_tka} akan habis pada {$tgl} ({$item->sisa_hari} hari lagi). "
                   . 'Siapkan perpanjangan, lalu laporkan data barunya lewat menu Detail TKA > Lapor Perubahan.';
        }
        return [$judul, $pesan];
    }
}
