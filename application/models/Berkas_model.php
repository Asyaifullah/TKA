<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Berkas_model — nama file dokumen unggahan per pengajuan TKA.
 * Tabel: berkas (satu baris per TKA, satu kolom per jenis dokumen)
 * File fisik: uploads/{tka_id}/{nama_file} (lokal) atau Supabase Storage.
 */
class Berkas_model extends CI_Model {

    /** Jenis dokumen PDF (nama kolom di tabel berkas). */
    const PDF_FIELDS = ['surat_permohonan', 'passport', 'kitas', 'stm', 'rptka', 'notifikasi',
                        'bukti_bayar', 'surat_kuasa', 'surat_wajib_lapor'];

    /** Jenis dokumen gambar. */
    const IMAGE_FIELDS = ['ktp', 'foto'];

    /** Semua kolom dokumen yang sah (whitelist, mencegah nama kolom sembarang). */
    public static function all_fields() {
        return array_merge(self::PDF_FIELDS, self::IMAGE_FIELDS);
    }

    public function insert($data) {
        $this->db->insert('berkas', $data);
        return (int) $this->db->insert_id();
    }

    public function get_by_tka($tka_id) {
        return $this->db->get_where('berkas', ['tka_id' => (int) $tka_id])->row();
    }

    public function get_field($tka_id, $field) {
        if ( ! in_array($field, self::all_fields(), TRUE)) {
            return NULL;
        }
        $row = $this->get_by_tka($tka_id);
        return $row->$field ?? NULL;
    }

    public function update_field($tka_id, $field, $value) {
        if ( ! in_array($field, self::all_fields(), TRUE)) {
            return FALSE;
        }
        return $this->db->where('tka_id', (int) $tka_id)->update('berkas', [$field => $value]);
    }
}
