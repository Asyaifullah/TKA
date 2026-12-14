<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Surat_service — membuat & mengunduh Surat Keterangan TKA (PDF dan Word).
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
     * Kirim surat sebagai PDF (isi sama dengan template Word) lalu hentikan
     * eksekusi. Gambar diperkecil agar file tetap kecil (umumnya < 300 KB).
     *
     * @param object $tka Baris tabel tka
     */
    public function download_pdf($tka) {
        $user   = $this->CI->User_model->get_by_id($tka->user_id);
        $berkas = $this->CI->Berkas_model->get_by_tka($tka->id);
        $tmpl   = $this->CI->Surat_template_model->get();
        $temp_files = [];

        try {
            $ttd = NULL;
            if ( ! empty($tmpl->ttd_path) && ($local = $this->local_file($tmpl->ttd_path, $temp_files))) {
                $ttd = $this->image_data_uri($local, 500, 'png');
            }
            $foto = NULL;
            if ($berkas && ! empty($berkas->foto)) {
                $foto_rel = 'uploads/' . (int) $tka->id . '/' . basename($berkas->foto);
                if ($local = $this->local_file($foto_rel, $temp_files)) {
                    $foto = $this->image_data_uri($local, 340, 'jpeg');
                }
            }
            $kode = $this->pastikan_kode_verifikasi($tka);
            $url_verifikasi = $kode ? base_url('verifikasi/' . $kode) : NULL;
            $html = $this->CI->load->view('surat/surat_pdf', [
                'd'    => $this->build_text_data($tka, $user, $tmpl),
                'logo' => $this->image_data_uri(FCPATH . 'assets/images/logo_kota_bekasi.png', 240, 'png'),
                'ttd'  => $ttd,
                'foto' => $foto,
                'qr'   => $url_verifikasi ? $this->qr_data_uri($url_verifikasi) : NULL,
                'url_verifikasi' => $url_verifikasi,
            ], TRUE);
        } finally {
            foreach ($temp_files as $f) {
                @unlink($f);
            }
        }

        $this->CI->load->library('pdf_generator');
        // Ukuran kertas sama dengan template Word: 8,5 x 14 inci (612 x 1008 pt)
        $this->CI->pdf_generator->generate_from_html(
            $html,
            'Surat_TKA_' . safe_download_name($tka->nama_tka) . '.pdf',
            'portrait',
            [0, 0, 612, 1008]
        );
    }

    /**
     * Kode verifikasi surat (32 karakter heksadesimal, acak). Dibuat sekali
     * saat surat pertama kali diunduh, lalu tetap sama untuk unduhan
     * berikutnya agar QR di surat yang sudah dicetak tetap berlaku.
     *
     * @param  object $tka Baris tabel tka (diperbarui di tempat)
     * @return string|null NULL bila migrasi 2026_12_14 belum dijalankan
     */
    public function pastikan_kode_verifikasi($tka) {
        if ( ! fitur_aktif('verifikasi')) {
            return NULL;
        }
        if ( ! empty($tka->kode_verifikasi)) {
            return $tka->kode_verifikasi;
        }
        $kode = bin2hex(random_bytes(16));
        // Hanya isi bila masih kosong (aman bila dua unduhan berjalan bersamaan)
        $this->CI->db->where('id', (int) $tka->id)
                     ->group_start()->where('kode_verifikasi IS NULL', NULL, FALSE)->or_where('kode_verifikasi', '')->group_end()
                     ->update('tka', ['kode_verifikasi' => $kode]);
        $row = $this->CI->db->select('kode_verifikasi')->where('id', (int) $tka->id)->get('tka')->row();
        $tka->kode_verifikasi = $row ? $row->kode_verifikasi : NULL;
        return $tka->kode_verifikasi;
    }

    /**
     * QR code (PNG, data URI) untuk dicetak di surat.
     *
     * @return string|null NULL bila library/GD tidak tersedia
     */
    private function qr_data_uri($text) {
        if ( ! class_exists('chillerlan\\QRCode\\QRCode') || ! function_exists('imagecreatetruecolor')) {
            log_message('error', 'QR verifikasi tidak dibuat: chillerlan/php-qrcode atau ekstensi GD tidak tersedia.');
            return NULL;
        }
        try {
            $options = new \chillerlan\QRCode\QROptions([
                'outputType'   => \chillerlan\QRCode\Output\QROutputInterface::GDIMAGE_PNG,
                'eccLevel'     => \chillerlan\QRCode\Common\EccLevel::M,
                'scale'        => 5,
                'addQuietzone' => TRUE,
                'quietzoneSize'=> 1,
                'outputBase64' => TRUE,
            ]);
            return (new \chillerlan\QRCode\QRCode($options))->render($text);
        } catch (Throwable $e) {
            log_message('error', 'QR verifikasi gagal dibuat: ' . $e->getMessage());
            return NULL;
        }
    }

    /**
     * Gambar -> data URI, diperkecil ke lebar maksimum. PNG tetap transparan
     * (untuk TTD), JPEG untuk foto. Tanpa ekstensi GD: kirim apa adanya.
     *
     * @return string|null
     */
    private function image_data_uri($path, $max_width, $format) {
        if ( ! is_file($path)) {
            return NULL;
        }
        $raw = file_get_contents($path);
        if ( ! function_exists('imagecreatefromstring') || ! ($img = @imagecreatefromstring($raw))) {
            $mime = function_exists('mime_content_type') ? mime_content_type($path) : 'image/png';
            return 'data:' . $mime . ';base64,' . base64_encode($raw);
        }

        $w = imagesx($img);
        $h = imagesy($img);
        if ($w > $max_width) {
            $nw = $max_width;
            $nh = max(1, (int) round($h * $max_width / $w));
            $dst = imagecreatetruecolor($nw, $nh);
            if ($format === 'png') {
                imagealphablending($dst, FALSE);
                imagesavealpha($dst, TRUE);
                imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            } else {
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            }
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $dst;
        } elseif ($format === 'png') {
            imagesavealpha($img, TRUE);
        }

        ob_start();
        if ($format === 'png') {
            imagepng($img, NULL, 9);
            $mime = 'image/png';
        } else {
            imagejpeg($img, NULL, 82);
            $mime = 'image/jpeg';
        }
        imagedestroy($img);
        return 'data:' . $mime . ';base64,' . base64_encode(ob_get_clean());
    }

    /**
     * Susun nilai untuk setiap placeholder di template surat.
     *
     * @return array<string,string>
     */
    public function build_text_data($tka, $user, $tmpl) {
        $tgl = function ($value) {
            // Kosong / 0000-00-00 / tidak valid -> '-' (bukan 01-01-1970)
            $ts = $value ? strtotime($value) : FALSE;
            return ($ts !== FALSE && $ts > 0) ? date('d-m-Y', $ts) : '-';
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
            'tanggal_surat'            => $this->tanggal_surat($tka, $tgl),
            'kepala_dinas'             => $tmpl->kepala_dinas ?? 'Kepala Dinas',
            'nip_kepala_dinas'         => $tmpl->nip_kepala_dinas ?? '-',
            'nomor_surat_keluar'       => $tka->nomor_surat_keluar ?? '',
            'nomor_surat_permohonan'   => $tka->nomor_surat_permohonan ?? '',
        ];
    }

    /**
     * Tanggal surat: tanggal manual dari petugas bila ada; selain itu tanggal
     * persetujuan Kepala Dinas, agar tanggal di surat tetap sama setiap kali
     * diunduh dan cocok dengan halaman verifikasi. Hari ini hanya cadangan.
     */
    private function tanggal_surat($tka, callable $tgl) {
        $manual = $tgl($tka->tanggal_surat_manual ?? NULL);
        if ($manual !== '-') {
            return $manual;
        }
        if ( ! empty($tka->id)) {
            $log = $this->CI->db->select('created_at')
                ->where(['tka_id' => (int) $tka->id, 'role' => 'kadis', 'status' => 'approve'])
                ->order_by('id', 'DESC')->limit(1)->get('approval_log');
            $row = $log ? $log->row() : NULL;
            if ($row && $tgl($row->created_at) !== '-') {
                return $tgl($row->created_at);
            }
        }
        return date('d-m-Y');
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
