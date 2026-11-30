<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Operasional_exception.php';
require_once __DIR__ . '/Operasional_authorization.php';

/** BAN-PDM accreditation evidence repository and readiness audit. */
class Operasional_akreditasi_service
{
    protected $ci;
    protected $auth;
    public function __construct() { $this->ci =& get_instance(); $this->auth = $this->ci->operasional_auth; $this->ci->load->model('Akreditasi_model', 'akr'); }

    public function overview($user, int $tahun = 0): array
    {
        $this->auth->assertAkreditasi($user);
        return ['tahun' => $tahun > 0 ? $tahun : (int)date('Y'), 'audit' => $this->ci->akr->getAuditKesiapan($tahun > 0 ? $tahun : (int)date('Y'))];
    }

    public function saveBukti($user, array $input): array
    {
        $this->auth->assertAkreditasi($user);
        $id = (int)($input['id'] ?? 0);
        $butir = (int)($input['id_butir'] ?? 0);
        $judul = mb_substr(trim(strip_tags((string)($input['judul_dokumen'] ?? ''))), 0, 200);
        if ($butir <= 0 || $judul === '') throw new Operasional_exception('Butir dan judul dokumen wajib diisi.');
        if (!$this->ci->db->get_where('akr_butir_dokumen', ['id' => $butir])->row()) throw new Operasional_exception('Butir akreditasi tidak ditemukan.', 404, 'NOT_FOUND');
        $url = trim((string)($input['tautan_url'] ?? ''));
        if ($url !== '') {
            $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
            if (!in_array($scheme, ['http', 'https'], true) || preg_match('/[\x00-\x20\x7f]/', $url)) {
                throw new Operasional_exception('Tautan dokumen harus menggunakan URL http/https yang aman.');
            }
        }
        $payload = [
            'id_butir' => $butir, 'tahun' => (int)($input['tahun'] ?? date('Y')),
            'judul_dokumen' => $judul, 'tautan_url' => mb_substr($url, 0, 500),
            'catatan' => mb_substr(trim(strip_tags((string)($input['catatan'] ?? ''))), 0, 255),
        ];
        if ($id > 0) {
            if (!$this->ci->db->get_where('akr_bukti_fisik', ['id' => $id])->row()) throw new Operasional_exception('Bukti tidak ditemukan.', 404, 'NOT_FOUND');
            $this->ci->db->where('id', $id)->update('akr_bukti_fisik', $payload);
        } else {
            $this->ci->akr->saveBukti(array_merge($payload, ['uploaded_by' => (int)$user->id]));
            $id = (int)$this->ci->db->insert_id();
        }
        return ['id' => $id];
    }

    public function verifikasiBukti($user, array $input): array
    {
        $this->auth->assertAkreditasi($user); $id = (int)($input['id'] ?? 0); $status = (string)($input['status_verifikasi'] ?? 'terverifikasi');
        if (!$this->ci->db->get_where('akr_bukti_fisik', ['id' => $id])->row()) throw new Operasional_exception('Bukti tidak ditemukan.', 404, 'NOT_FOUND');
        $this->ci->akr->verifikasiBukti($id, $status); return ['id' => $id, 'status_verifikasi' => $status];
    }

    public function deleteBukti($user, int $id): array
    {
        $this->auth->assertAkreditasi($user); $this->ci->akr->deleteBukti($id); return ['deleted' => true];
    }
}
