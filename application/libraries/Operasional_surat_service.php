<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Operasional_exception.php';
require_once __DIR__ . '/Operasional_authorization.php';

/** E-Surat agenda, disposition workflow and public QR verification. */
class Operasional_surat_service
{
    protected $ci;
    protected $auth;
    public function __construct() { $this->ci =& get_instance(); $this->auth = $this->ci->operasional_auth; $this->ci->load->model('Persuratan_model', 'surat'); }

    protected function text($value, string $label, int $max = 255): string
    {
        $clean = trim(strip_tags((string)$value));
        if ($clean === '') throw new Operasional_exception($label . ' wajib diisi.');
        return mb_substr($clean, 0, $max);
    }

    protected function schoolCode(): string
    {
        $setting = $this->ci->dashboard->getSetting();
        $words = preg_split('/\s+/', trim((string)($setting->sekolah ?? 'NOS')));
        $code = '';
        foreach ($words as $word) if ($word !== '') $code .= strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $word), 0, 1));
        return substr($code ?: 'NOS', 0, 6);
    }

    public function overview($user, string $jenis = '', int $tahun = 0, string $q = ''): array
    {
        $this->auth->assertSuratView($user);
        $tahun = $tahun > 0 ? $tahun : (int)date('Y');
        $isManager = $this->auth->suratManager($user);
        $guruId = $this->auth->guruId($user);
        if ($isManager) {
            $surat = $this->ci->surat->getSuratList($jenis, $tahun, $q);
            $disposisi = $this->ci->surat->getDisposisiList(150);
        } else {
            $surat = []; $disposisi = [];
            if ($guruId > 0) {
                $query = $this->ci->db->select('s.*')->from('tu_surat s')->join('tu_disposisi d', 'd.id_surat=s.id', 'inner')
                    ->where('d.kepada_guru_id', $guruId)->where('s.tahun', $tahun)->group_by('s.id')->order_by('s.tanggal_surat', 'DESC')->order_by('s.id', 'DESC')->limit(150);
                if (in_array($jenis, ['masuk', 'keluar'], true)) $query->where('s.jenis', $jenis);
                if ($q !== '') $query->group_start()->like('s.nomor_surat', $q)->or_like('s.perihal', $q)->or_like('s.pengirim_tujuan', $q)->group_end();
                $surat = $query->get()->result();
                $disposisi = $this->ci->db->select('d.*,s.nomor_surat,s.perihal,g.nama_guru AS nama_penerima')->from('tu_disposisi d')
                    ->join('tu_surat s', 's.id=d.id_surat', 'inner')->join('master_guru g', 'g.id_guru=d.kepada_guru_id', 'left')
                    ->where('d.kepada_guru_id', $guruId)->order_by('d.id', 'DESC')->limit(150)->get()->result();
            }
        }
        $stats = $isManager ? $this->ci->surat->getStats($tahun) : [
            'surat_masuk' => count(array_filter($surat, static function ($row) { return $row->jenis === 'masuk'; })),
            'surat_keluar' => count(array_filter($surat, static function ($row) { return $row->jenis === 'keluar'; })),
            'disposisi_aktif' => count(array_filter($disposisi, static function ($row) { return $row->status_tindak_lanjut !== 'selesai'; })),
            'disposisi_selesai' => count(array_filter($disposisi, static function ($row) { return $row->status_tindak_lanjut === 'selesai'; })),
        ];
        return [
            'stats' => $stats, 'surat_list' => $surat, 'disposisi_list' => $disposisi,
            'klasifikasi_list' => $this->ci->surat->getKlasifikasiList(), 'template_list' => $this->ci->surat->getTemplateList(),
            'can_manage' => $isManager, 'tahun' => $tahun,
        ];
    }

    public function nextNomor($user, string $kode = '421', int $tahun = 0): array
    {
        $this->auth->assertSuratManage($user);
        return $this->ci->surat->generateNextNomor($kode ?: '421', $this->schoolCode(), $tahun > 0 ? $tahun : (int)date('Y'));
    }

    public function saveSurat($user, array $input): array
    {
        $this->auth->assertSuratManage($user);
        $id = (int)($input['id'] ?? 0);
        $perihal = $this->text($input['perihal'] ?? '', 'Perihal');
        $tujuan = $this->text($input['pengirim_tujuan'] ?? '', 'Pengirim/tujuan');
        $jenis = ($input['jenis'] ?? 'keluar') === 'masuk' ? 'masuk' : 'keluar';
        $tanggal = !empty($input['tanggal_surat']) ? $input['tanggal_surat'] : date('Y-m-d');
        $lampiranUrl = trim((string)($input['file_lampiran_url'] ?? ''));
        if ($lampiranUrl !== '' && (mb_strlen($lampiranUrl) > 500
            || !filter_var($lampiranUrl, FILTER_VALIDATE_URL)
            || !preg_match('#^https?://#i', $lampiranUrl))) {
            throw new Operasional_exception('URL lampiran harus berupa tautan http/https yang valid (maksimal 500 karakter).');
        }
        $payload = array_merge($input, [
            'id' => $id, 'jenis' => $jenis, 'perihal' => $perihal, 'pengirim_tujuan' => $tujuan, 'tanggal_surat' => $tanggal,
            'file_lampiran_url' => $lampiranUrl,
            'isi_surat_html' => (string)($input['isi_surat_html'] ?? ''),
            'school_code' => $this->schoolCode(), 'created_by' => (int)$user->id,
        ]);
        if ($id === 0 && $jenis === 'keluar') $payload['nomor_surat'] = '';
        if ($id > 0) {
            $existing = $this->ci->surat->getSuratById($id);
            if (!$existing) throw new Operasional_exception('Surat tidak ditemukan.', 404, 'NOT_FOUND');
            if (trim((string)($payload['nomor_surat'] ?? '')) === '') $payload['nomor_surat'] = $existing->nomor_surat;
            if (!isset($payload['nomor_urut']) || $payload['nomor_urut'] === '') $payload['nomor_urut'] = $existing->nomor_urut;
        }
        $suratId = $this->ci->surat->saveSurat($payload);
        return ['id' => $suratId, 'surat' => $this->ci->surat->getSuratById($suratId), 'created' => $id === 0];
    }

    public function deleteSurat($user, int $id): array
    {
        $this->auth->assertSuratManage($user);
        if (!$this->ci->surat->getSuratById($id)) throw new Operasional_exception('Surat tidak ditemukan.', 404, 'NOT_FOUND');
        $this->ci->surat->deleteSurat($id);
        return ['deleted' => true];
    }

    public function saveDisposisi($user, array $input): array
    {
        $this->auth->assertSuratManage($user);
        $idSurat = (int)($input['id_surat'] ?? 0);
        $instruksi = $this->text($input['instruksi'] ?? '', 'Instruksi disposisi', 2000);
        if (!$this->ci->surat->getSuratById($idSurat)) throw new Operasional_exception('Surat tidak ditemukan.', 404, 'NOT_FOUND');
        $id = $this->ci->surat->saveDisposisi(array_merge($input, ['id_surat' => $idSurat, 'instruksi' => $instruksi, 'dari_user_id' => (int)$user->id]));
        return ['id' => $id];
    }

    public function updateDisposisi($user, array $input): array
    {
        $this->auth->assertSuratView($user);
        $id = (int)($input['id'] ?? 0);
        $row = $this->ci->db->get_where('tu_disposisi', ['id' => $id])->row();
        if (!$row) throw new Operasional_exception('Disposisi tidak ditemukan.', 404, 'NOT_FOUND');
        $guruId = $this->auth->guruId($user);
        if (!$this->auth->suratManager($user) && ($guruId <= 0 || (int)$row->kepada_guru_id !== $guruId)) {
            throw new Operasional_exception('Anda hanya dapat memperbarui disposisi yang ditujukan kepada Anda.', 403, 'FORBIDDEN');
        }
        $status = (string)($input['status_tindak_lanjut'] ?? 'diproses');
        if (!in_array($status, ['diproses', 'selesai', 'tertunda'], true)) {
            throw new Operasional_exception('Status tindak lanjut disposisi tidak valid.');
        }
        $note = mb_substr(trim(strip_tags((string)($input['catatan_pelaksana'] ?? $input['catatan'] ?? ''))), 0, 4000);
        $this->ci->surat->updateDisposisi($id, $status, $note);
        return ['id' => $id, 'status_tindak_lanjut' => $status];
    }

    public function verify(string $token): array
    {
        $token = preg_replace('/[^a-f0-9]/i', '', $token);
        $surat = $token !== '' ? $this->ci->surat->getSuratByToken($token) : null;
        if (!$surat) return ['valid' => false, 'message' => 'Token surat tidak dikenal atau tidak valid.'];
        return [
            'valid' => true,
            'nomor_surat' => $surat->nomor_surat,
            'perihal' => $surat->perihal,
            'tanggal_surat' => $surat->tanggal_surat,
            'pengirim_tujuan' => $surat->pengirim_tujuan,
            'jenis' => $surat->jenis,
            'status' => $surat->status,
            'verify_token' => $surat->verify_token,
        ];
    }
}
