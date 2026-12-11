<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * File_scanner — pemeriksaan isi berkas unggahan SETELAH lolos library Upload
 * (ekstensi, MIME, ukuran sudah dicek di sana).
 *
 *  1. Magic bytes: isi file harus benar-benar PDF / JPEG / PNG, bukan hanya namanya.
 *  2. PDF: tolak yang berisi JavaScript / aksi otomatis / file tersemat.
 *  3. Gambar: harus bisa dibaca sebagai gambar dan tidak menyisipkan kode PHP.
 *  4. Antivirus ClamAV (opsional): aktif bila CLAMAV_BIN di .env diisi, mis.
 *       CLAMAV_BIN=/usr/bin/clamdscan          (Linux, cepat, butuh daemon clamd)
 *       CLAMAV_BIN="C:\Program Files\ClamAV\clamscan.exe"   (Windows)
 *     Bila CLAMAV_REQUIRED=true dan pemindai gagal dijalankan, unggahan ditolak.
 *
 * Pemakaian:
 *     $this->load->library('file_scanner');
 *     $error = $this->file_scanner->scan($full_path, 'pdf');   // NULL = aman
 */
class File_scanner {

    /**
     * @param  string $path Path file di disk
     * @param  string $type 'pdf' | 'img'
     * @return string|null  Pesan penolakan, atau NULL bila aman
     */
    public function scan($path, $type) {
        if ( ! is_file($path) || ! is_readable($path)) {
            return 'Berkas tidak dapat dibaca.';
        }

        $head = (string) file_get_contents($path, FALSE, NULL, 0, 8);
        if ($type === 'pdf') {
            if (strncmp($head, '%PDF-', 5) !== 0) {
                return 'Isi berkas bukan PDF yang valid.';
            }
            $error = $this->check_pdf($path);
        } else {
            $is_jpeg = strncmp($head, "\xFF\xD8\xFF", 3) === 0;
            $is_png  = strncmp($head, "\x89PNG\r\n\x1A\n", 8) === 0;
            if ( ! $is_jpeg && ! $is_png) {
                return 'Isi berkas bukan gambar JPG/PNG yang valid.';
            }
            $error = $this->check_image($path);
        }

        return $error !== NULL ? $error : $this->antivirus($path);
    }

    private function check_pdf($path) {
        $content = (string) file_get_contents($path);

        // Yang diperiksa hanya struktur objek PDF. Isi "stream" (gambar, font,
        // teks halaman) berupa data biner terkompresi yang bisa kebetulan memuat
        // "/JS" sehingga diabaikan, KECUALI object stream (/ObjStm) yang memang
        // berisi objek PDF: itu di-dekompresi dulu lalu ikut diperiksa.
        $objects = '';
        $offset  = 0;
        while (preg_match('/stream\r?\n/', $content, $m, PREG_OFFSET_CAPTURE, $offset)) {
            $start = $m[0][1];
            $end   = strpos($content, 'endstream', $start);
            if ($end === FALSE) {
                break;
            }
            $dict     = substr($content, max($offset, $start - 400), $start - max($offset, $start - 400));
            $objects .= substr($content, $offset, $start - $offset);
            if (strpos($dict, '/ObjStm') !== FALSE) {
                $raw  = substr($content, $start + strlen($m[0][0]), $end - $start - strlen($m[0][0]));
                $data = @gzuncompress(rtrim($raw, "\r\n"));
                if ($data !== FALSE) {
                    $objects .= "\n" . $data . "\n";
                }
            }
            $offset = $end + 9;
        }
        $objects .= substr($content, $offset);

        // Nama PDF diakhiri spasi atau pembatas: / [ ] < > ( )
        // /JavaScript, /JS, /Launch (jalankan program), /EmbeddedFile, /RichMedia, /XFA
        if (preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|RichMedia|XFA)(?=[\s/\[\]<>()]|$)#', $objects)) {
            return 'PDF berisi skrip/aksi otomatis atau file tersemat. Simpan ulang sebagai PDF biasa (Print to PDF) lalu unggah kembali.';
        }
        return NULL;
    }

    private function check_image($path) {
        if (@getimagesize($path) === FALSE) {
            return 'Gambar rusak atau tidak valid.';
        }
        $content = (string) file_get_contents($path);
        if (preg_match('/<\?php|<\?=|<script/i', $content)) {
            return 'Gambar berisi kode yang tidak diizinkan.';
        }
        return NULL;
    }

    /** Pindai dengan ClamAV bila dikonfigurasi. */
    private function antivirus($path) {
        $bin = trim((string) env('CLAMAV_BIN', ''));
        $required = filter_var(env('CLAMAV_REQUIRED', FALSE), FILTER_VALIDATE_BOOLEAN);

        if ($bin === '') {
            return $required ? 'Pemindai antivirus belum dikonfigurasi. Hubungi admin.' : NULL;
        }

        $cmd = escapeshellarg($bin) . ' --no-summary ' . escapeshellarg($path) . ' 2>&1';
        $output = [];
        $code = 1;
        @exec($cmd, $output, $code);

        // Kode keluar ClamAV: 0 = bersih, 1 = virus ditemukan, lainnya = error
        if ($code === 0) {
            return NULL;
        }
        if ($code === 1) {
            log_message('error', 'ClamAV: virus terdeteksi pada unggahan: ' . implode(' ', $output));
            return 'Berkas terdeteksi mengandung virus/malware dan ditolak.';
        }

        log_message('error', 'ClamAV gagal dijalankan (kode ' . $code . '): ' . implode(' ', $output));
        return $required ? 'Pemindaian antivirus gagal. Coba lagi nanti atau hubungi admin.' : NULL;
    }
}
