<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use Dompdf\Dompdf;
use Dompdf\Options;

class Pdf_generator {
    protected $CI;

    public function __construct() {
        $this->CI =& get_instance();
    }

    /**
     * Generate PDF dari HTML string.
     *
     * Perbaikan utama vs versi lama:
     *
     * 1. isRemoteEnabled = FALSE — logo di-embed sebagai base64 di dalam HTML
     *    (lihat helper _embed_local_images di bawah), bukan di-fetch via URL.
     *    Fetching base_url() dari dalam server sendiri sering gagal karena
     *    localhost tidak bisa resolve dirinya → logo hilang → kop berantakan.
     *
     * 2. isHtml5ParserEnabled = TRUE — parser HTML5 Dompdf lebih toleran
     *    terhadap CSS modern (display:table, border-collapse, padding pada <hr>).
     *    Parser lama (default) sering salah render tabel dan hr.
     *
     * 3. defaultFont = 'DejaVu Sans' — font ini SELALU tersedia di dompdf
     *    (sudah include di package). 'Arial' TIDAK tersedia kecuali kamu
     *    install sendiri, sehingga dompdf fallback ke Courier yang merusak
     *    spacing dan lebar kolom tabel.
     *
     * 4. chroot = FCPATH — membatasi akses file dompdf hanya ke dalam project,
     *    sekaligus memungkinkan load file lokal (gambar, font) dengan benar.
     *
     * 5. Orientation bisa diatur dari parameter (portrait/landscape).
     *
     * @param  string $html         HTML string yang sudah di-render
     * @param  string $filename     Nama file output, contoh: 'Laporan_April_2026.pdf'
     * @param  string $orientation  'portrait' atau 'landscape'
     * @param  string|array $paper  Nama kertas dompdf ('A4') atau [0, 0, lebar_pt, tinggi_pt]
     */
    public function generate_from_html($html, $filename, $orientation = 'portrait', $paper = 'A4') {

        // ── 1. Embed semua gambar lokal sebagai base64 ──────────────────────
        //    Ganti src="http://..." atau src="/path/..." dengan data URI
        //    supaya dompdf tidak perlu fetch via HTTP sama sekali.
        $html = $this->_embed_local_images($html);

        // ── 2. Konfigurasi Dompdf ──────────────────────────────────────────
        $options = new Options();

        // Font default yang SELALU ada di dompdf — jangan pakai 'Arial'
        $options->set('defaultFont', 'DejaVu Sans');

        // Parser HTML5 = lebih akurat untuk CSS tabel dan layout modern
        $options->set('isHtml5ParserEnabled', true);

        // MATIKAN remote — kita sudah embed gambar sebagai base64 di atas
        $options->set('isRemoteEnabled', false);

        // Batasi akses file ke dalam folder project saja
        $options->set('chroot', FCPATH);

        // ── 3. Render ──────────────────────────────────────────────────────
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        // ── 4. Stream ke browser sebagai download ─────────────────────────
        $dompdf->stream($filename, ['Attachment' => 1]);
        exit;
    }

    /**
     * Ubah semua tag <img src="..."> yang menunjuk ke file lokal
     * menjadi data URI (base64) supaya dompdf tidak perlu koneksi HTTP.
     *
     * Menangani 3 format src:
     *   a) http://localhost/myapp/assets/images/logo.png  (base_url)
     *   b) /myapp/assets/images/logo.png                  (root-relative)
     *   c) /absolute/path/on/disk/logo.png                (path absolut, jarang)
     */
    private function _embed_local_images($html) {
        return preg_replace_callback(
            '/<img([^>]*?)src=["\']([^"\']+)["\']([^>]*?)>/i',
            function ($matches) {
                $before = $matches[1];
                $src    = $matches[2];
                $after  = $matches[3];

                $file_path = $this->_resolve_path($src);

                // Hanya izinkan gambar di dalam folder proyek (cegah path traversal)
                $real = $file_path ? realpath($file_path) : FALSE;
                if ($real && is_file($real) && strpos($real, realpath(FCPATH)) === 0) {
                    $file_path = $real;
                    $mime = $this->_mime_type($file_path);
                    $b64  = base64_encode(file_get_contents($file_path));
                    $data_uri = 'data:' . $mime . ';base64,' . $b64;
                    return '<img' . $before . 'src="' . $data_uri . '"' . $after . '>';
                }

                // Tidak bisa resolve → biarkan apa adanya (dompdf akan skip)
                return $matches[0];
            },
            $html
        );
    }

    /**
     * Resolve src URL/path ke path absolut di filesystem.
     */
    private function _resolve_path($src) {
        // Sudah data URI → skip
        if (strpos($src, 'data:') === 0) {
            return null;
        }

        // URL penuh (http / https) → coba petakan ke FCPATH
        if (preg_match('#^https?://#i', $src)) {
            $base = base_url();
            if (strpos($src, $base) === 0) {
                // http://localhost/myapp/assets/... → assets/...
                $relative = substr($src, strlen($base));
                return rtrim(FCPATH, '/') . '/' . ltrim($relative, '/');
            }
            return null; // domain lain → skip
        }

        // Root-relative path (diawali /)
        if ($src[0] === '/') {
            return rtrim(FCPATH, '/') . $src;
        }

        // Path relatif biasa
        return rtrim(FCPATH, '/') . '/' . ltrim($src, '/');
    }

    /**
     * Deteksi MIME type gambar berdasarkan ekstensi.
     */
    private function _mime_type($path) {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $map = [
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif'  => 'image/gif',
            'svg'  => 'image/svg+xml',
            'webp' => 'image/webp',
        ];
        return $map[$ext] ?? 'image/png';
    }
}