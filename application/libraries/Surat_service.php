<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Surat_service — membuat & mengunduh Surat Keterangan TKA (format Word).
 *
 * Sebelumnya logika ini disalin tiga kali (User, Admin, Operator). Sekarang
 * cukup satu tempat:
 *
 *     $this->load->library('surat_service');
 *     $error = $this->surat_service->cek_siap_unduh($tka);
 *     if ($error === NULL) $this->surat_service->download_word($tka);
 *
 * Template: application/template/template_surat.docx
 * Placeholder teks di template memakai format ${nama_placeholder}.
 */
class Surat_service {

    /** @var CI_Controller */
    private $CI;

    const TEMPLATE_PATH = APPPATH . 'template/template_surat.docx';
    const DEFAULT_NOMOR_FORMAT = '503/{id}/DISNAKER/{tahun}';

    public function __construct() {
        $this->CI =& get_instance();
        $this->CI->load->model(['User_model', 'Berkas_model', 'Surat_template_model']);
        $this->CI->load->library('supabase_storage');
    }

    /**
     * Cek apakah surat boleh diunduh.
     *
     * @param  object $tka
     * @return string|null Kunci pesan bahasa bila belum siap, NULL bila siap
     */
    public function cek_siap_unduh($tka) {
        if ($tka->status !== 'SELESAI') {
            return 'user_flash_letter_status';
        }
        if ((int) $tka->surat_teks_approved !== 1) {
            return 'user_flash_letter_not_approved';
        }
        return NULL;
    }

    /**
     * Kirim file .docx surat ke browser lalu hentikan eksekusi.
     *
     * @param object $tka Baris tabel tka
     */
    public function download_word($tka) {
        $user   = $this->CI->User_model->get_by_id($tka->user_id);
        $berkas = $this->CI->Berkas_model->get_by_tka($tka->id);
        $tmpl   = $this->CI->Surat_template_model->get();

        $images    = [];
        $temp_files = [];

        // Tanda tangan Kepala Dinas
        $ttd_path = $tmpl->ttd_path ?? NULL;
        if ($ttd_path && ($local = $this->local_file($ttd_path, $temp_files))) {
            $images[] = ['placeholder' => 'ttd_kepala_dinas', 'path' => $local, 'width' => 160, 'height' => 110, 'ratio' => TRUE];
        }

        // Pas foto TKA
        if ($berkas && ! empty($berkas->foto)) {
            $foto_rel = 'uploads/' . (int) $tka->id . '/' . basename($berkas->foto);
            if ($local = $this->local_file($foto_rel, $temp_files)) {
                $images[] = ['placeholder' => 'foto_path', 'path' => $local, 'width' => 170, 'height' => 200, 'ratio' => FALSE];
            }
        }

        $this->CI->load->library('Word_generator');
        try {
            $this->CI->word_generator->generate(
                self::TEMPLATE_PATH,
                $this->build_text_data($tka, $user, $tmpl),
                $images,
                'Surat_TKA_' . safe_download_name($tka->nama_tka) . '.docx'
            );
        } finally {
            foreach ($temp_files as $f) {
                @unlink($f);
            }
        }
        exit;
    }

    /**
     * Susun nilai untuk setiap placeholder di template surat.
     *
     * @return array<string,string>
     */
    public function build_text_data($tka, $user, $tmpl) {
        $tgl = function ($value) {
            return $value ? date('d-m-Y', strtotime($value)) : '-';
        };

        $nomor_surat = ! empty($tka->nomor_surat_manual)
            ? $tka->nomor_surat_manual
            : str_replace(['{id}', '{tahun}'], [$tka->id, date('Y')], $tmpl->nomor_surat_format ?? self::DEFAULT_NOMOR_FORMAT);

        return [
            'perusahaan'               => $user->perusahaan ?? '-',
            'nomor_surat'              => $nomor_surat,
            'nama_pic'                 => $user->nama ?? '-',
            'tanggal_surat_permohonan' => $tgl($tka->created_at),
            'nama_tka'                 => $tka->nama_tka,
            'jenis_kelamin'            => $tka->jenis_kelamin ?? '-',
            'tempat_lahir'             => $tka->tempat_lahir ?? '-',
            'tanggal_lahir'            => $tgl($tka->tanggal_lahir),
            'kebangsaan'               => $tka->negara_asal ?? '-',
            'jabatan'                  => $tka->jabatan ?? '-',
            'passport_no'              => $tka->passport_no ?? '-',
            'passport_expiry'          => $tgl($tka->passport_expiry),
            'kitas_no'                 => $tka->kitas_no ?? '-',
            'rptka_no'                 => $tka->rptka_no ?? '-',
            'rptka_date'               => $tgl($tka->rptka_date),
            'notifikasi_no'            => $tka->notifikasi_no ?? '-',
            'notifikasi_date'          => $tgl($tka->notifikasi_date),
            'jenis_notifikasi'         => $tka->jenis_notifikasi ?? '-',
            'masa_berlaku_notifikasi'  => $tka->masa_berlaku_notifikasi ?? '-',
            'lunas_dkp'                => $tka->lunas_dkp ?? '-',
            'lokasi_kerja'             => $tka->lokasi_kerja ?? '-',
            'alamat_tinggal'           => $tka->alamat_tinggal ?? '-',
            'bidang_usaha'             => $tka->bidang_usaha ?? '-',
            'alamat_perusahaan'        => $user->alamat ?? '-',
            'tanggal_surat'            => ! empty($tka->tanggal_surat_manual) ? $tgl($tka->tanggal_surat_manual) : date('d-m-Y'),
            'kepala_dinas'             => $tmpl->kepala_dinas ?? 'Kepala Dinas',
            'nip_kepala_dinas'         => $tmpl->nip_kepala_dinas ?? '-',
            'nomor_surat_keluar'       => $tka->nomor_surat_keluar ?? '',
            'nomor_surat_permohonan'   => $tka->nomor_surat_permohonan ?? '',
        ];
    }

    /**
     * Dapatkan path file lokal untuk berkas relatif (mis. "uploads/12/foto.jpg").
     * Bila tidak ada di disk dan Supabase aktif, berkas diunduh ke folder temp.
     *
     * @param  string   $relative
     * @param  string[] $temp_files Daftar file temp (diisi) untuk dihapus nanti
     * @return string|null
     */
    private function local_file($relative, array &$temp_files) {
        $relative = ltrim(str_replace('\\', '/', $relative), '/');
        if (strpos($relative, '..') !== FALSE) {
            return NULL;
        }

        $local = FCPATH . $relative;
        if (is_file($local)) {
            return $local;
        }

        if ($this->CI->supabase_storage->enabled()) {
            $ext = pathinfo($relative, PATHINFO_EXTENSION);
            $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tka_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if ($this->CI->supabase_storage->download($relative, $tmp)) {
                $temp_files[] = $tmp;
                return $tmp;
            }
        }
        return NULL;
    }
}
