<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;

/**
 * Word_generator — isi template .docx (PhpWord) lalu kirim ke browser.
 * Library PhpWord dimuat otomatis lewat composer_autoload (config.php).
 */
class Word_generator {

    /**
     * @param string $template_path Path absolut file .docx
     * @param array  $data_text     ['placeholder' => 'nilai']
     * @param array  $data_image    [['placeholder','path','width','height','ratio'], ...]
     * @param string $output_filename Nama file unduhan (sudah aman)
     */
    public function generate($template_path, $data_text, $data_image = [], $output_filename = 'surat.docx') {
        if ( ! is_file($template_path)) {
            log_message('error', 'Template surat tidak ditemukan: ' . $template_path);
            show_error('Template surat tidak ditemukan. Hubungi administrator.', 500);
        }

        // Escape karakter XML (&, <, >) dari input pengguna agar dokumen tidak rusak
        // dan tidak bisa disisipi markup Word (XML injection).
        Settings::setOutputEscapingEnabled(TRUE);
        $processor = new TemplateProcessor($template_path);

        foreach ($data_text as $key => $value) {
            $processor->setValue($key, (string) $value);
        }

        foreach ($data_image as $img) {
            if (empty($img['placeholder']) || empty($img['path']) || ! is_file($img['path'])) {
                continue;
            }
            $processor->setImageValue($img['placeholder'], [
                'path'   => $img['path'],
                'width'  => $img['width']  ?? 100,
                'height' => $img['height'] ?? 100,
                'ratio'  => $img['ratio']  ?? FALSE,
            ]);
        }

        $filename = preg_replace('/[^A-Za-z0-9._\-]/', '_', $output_filename);
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, private');
        $processor->saveAs('php://output');
    }
}
