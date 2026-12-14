<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Verifikasi — halaman PUBLIK untuk memeriksa keaslian surat keterangan.
 *
 *     GET /verifikasi/{kode}   (kode = 32 karakter heksadesimal dari QR surat)
 *
 * Siapa pun yang memegang surat (imigrasi, kepolisian, perusahaan lain)
 * cukup memindai QR. Halaman hanya menampilkan data yang memang tercetak di
 * surat dan dibutuhkan untuk mencocokkan; nomor paspor, KITAS, alamat
 * tinggal, dan dokumen TIDAK ditampilkan.
 *
 * Kode berisi 128 bit acak sehingga tidak bisa ditebak. Pembatasan laju
 * tetap dipasang agar halaman tidak dipakai untuk menebak kode secara massal.
 */
class Verifikasi extends MY_Controller {

    /** Maksimum kode salah per IP sebelum diblokir sementara. */
    const MAX_GAGAL = 20;

    public function index($kode = '') {
        $this->load->library('rate_limit');
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');

        $ip = $this->input->ip_address();
        if ($this->rate_limit->is_limited('verifikasi', self::MAX_GAGAL, 15, $ip)) {
            $this->output->set_status_header(429);
            $this->load->view('verifikasi/index', ['hasil' => 'terbatas']);
            return;
        }

        $kode = strtolower(trim((string) $kode));
        $row  = NULL;
        if (preg_match('/^[a-f0-9]{32}$/', $kode) && fitur_aktif('verifikasi')) {
            $row = $this->db->select('t.*, u.perusahaan, u.nama AS nama_pic, u.alamat')
                            ->from('tka t')
                            ->join('users u', 'u.id = t.user_id', 'left')
                            ->where('t.kode_verifikasi', $kode)
                            ->get()->row();
        }

        if ( ! $row || $row->status !== 'SELESAI') {
            $this->rate_limit->add_attempt('verifikasi', 15, $ip);
            $this->output->set_status_header(404);
            $this->load->view('verifikasi/index', ['hasil' => 'tidak_ditemukan']);
            return;
        }

        $this->load->model(['Surat_template_model']);
        $this->load->library('surat_service');
        $d = $this->surat_service->build_text_data($row, $row, $this->Surat_template_model->get());

        $berhenti = fitur_aktif('siklus') && ($row->status_kerja ?? 'AKTIF') === 'BERHENTI';
        $this->load->model('Mutasi_model');
        $perubahan = $this->Mutasi_model->terakhir($row->id);
        $this->load->view('verifikasi/index', [
            'hasil'    => $berhenti ? 'tidak_berlaku' : 'sah',
            'surat'    => [
                'nomor'       => $d['nomor_surat_keluar'] !== '' ? $d['nomor_surat_keluar'] : $d['nomor_surat'],
                'tanggal'     => $d['tanggal_surat'],
                'nama_tka'    => $row->nama_tka,
                'kebangsaan'  => $row->negara_asal ?: '-',
                'jabatan'     => $row->jabatan ?: '-',
                'perusahaan'  => $row->perusahaan ?: '-',
                'lokasi'      => $row->lokasi_kerja ?: '-',
            ],
            'perubahan' => $perubahan ? date('d-m-Y', strtotime($perubahan)) : NULL,
            'berhenti' => $berhenti ? [
                'tanggal' => ! empty($row->tanggal_berhenti) ? date('d-m-Y', strtotime($row->tanggal_berhenti)) : '-',
                'alasan'  => $row->alasan_berhenti ?: '-',
            ] : NULL,
        ]);
    }

}
