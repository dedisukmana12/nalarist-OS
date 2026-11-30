<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Portal_exception.php';

/** School identity settings and five-step onboarding evaluation. */
class Settings_service
{
    protected $ci;
    protected $security;

    protected $jenjang = [
        'PAUD/TK/RA' => 1,
        'SD/MI' => 2,
        'SMP/MTs' => 3,
        'SMA/MA' => 4,
        'SMK/MAK' => 5,
        'Bimbel' => 6,
    ];

    protected $naungan = ['Kemendikdasmen', 'Kemenag', 'Yayasan/Mandiri'];

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('Portal_security', null, 'portal_security');
        $this->security = $this->ci->portal_security;
        $this->ensureSchema();
    }

    protected function ensureSchema(): void
    {
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `school_settings_meta` (
            `id_setting` INT(11) NOT NULL,
            `jenjang_label` VARCHAR(50) NULL,
            `naungan` VARCHAR(50) NULL,
            `kabupaten` VARCHAR(100) NULL,
            `kota_rapor` VARCHAR(100) NULL,
            `tanggal_rapor` DATE NULL,
            `kop_surat` LONGTEXT NULL,
            `stempel` LONGTEXT NULL,
            PRIMARY KEY (`id_setting`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    protected function settingRow(): object
    {
        $row = $this->ci->db->order_by('id_setting')->limit(1)->get('setting')->row();
        if ($row) return $row;
        $this->ci->db->insert('setting', ['sekolah' => '', 'nama_aplikasi' => 'NOS']);
        return $this->ci->db->get_where('setting', ['id_setting' => (int)$this->ci->db->insert_id()])->row();
    }

    protected function metaRow(int $idSetting): object
    {
        $row = $this->ci->db->get_where('school_settings_meta', ['id_setting' => $idSetting])->row();
        return $row ?: (object)[
            'jenjang_label' => null,
            'naungan' => null,
            'kabupaten' => null,
            'kota_rapor' => null,
            'tanggal_rapor' => null,
            'kop_surat' => null,
            'stempel' => null,
        ];
    }

    public function profile(): array
    {
        $row = $this->settingRow();
        $meta = $this->metaRow((int)$row->id_setting);
        return [
            'id_setting' => (int)$row->id_setting,
            'kode_sekolah' => (string)($row->kode_sekolah ?? ''),
            'sekolah' => (string)($row->sekolah ?? ''),
            'nama_aplikasi' => (string)($row->nama_aplikasi ?? 'NOS'),
            'jenjang' => (int)($row->jenjang ?? 0),
            'jenjang_label' => (string)($meta->jenjang_label ?? $row->jenjang_label ?? ''),
            'naungan' => (string)($meta->naungan ?? $row->naungan ?? ''),
            'npsn' => (string)($row->npsn ?? ''),
            'nss' => (string)($row->nss ?? ''),
            'alamat' => (string)($row->alamat ?? ''),
            'desa' => (string)($row->desa ?? ''),
            'kecamatan' => (string)($row->kecamatan ?? ''),
            'kabupaten' => (string)($meta->kabupaten ?? $row->kabupaten ?? ''),
            'kota' => (string)($row->kota ?? ''),
            'provinsi' => (string)($row->provinsi ?? ''),
            'kode_pos' => (string)($row->kode_pos ?? ''),
            'telp' => (string)($row->telp ?? ''),
            'email' => (string)($row->email ?? ''),
            'web' => (string)($row->web ?? ''),
            'kepsek' => (string)($row->kepsek ?? ''),
            'nip' => (string)($row->nip ?? ''),
            'kota_rapor' => (string)($meta->kota_rapor ?? $row->kota_rapor ?? $row->kota ?? ''),
            'tanggal_rapor' => $meta->tanggal_rapor ?? null,
            'logo_url' => $this->fileUrl($row->logo_kiri ?? null),
            'logo_kanan_url' => $this->fileUrl($row->logo_kanan ?? null),
            'kop_url' => $this->fileUrl($meta->kop_surat ?? null),
            'stempel_url' => $this->fileUrl($meta->stempel ?? null),
            'jenjang_options' => array_keys($this->jenjang),
            'naungan_options' => $this->naungan,
        ];
    }

    public function saveProfile(array $input): array
    {
        $row = $this->settingRow();
        $metaBefore = $this->metaRow((int)$row->id_setting);
        $jenjangLabel = $this->security->enumValue($input['jenjang_label'] ?? '', array_keys($this->jenjang), 'Jenjang');
        $naungan = $this->security->enumValue($input['naungan'] ?? '', $this->naungan, 'Naungan');
        $email = trim((string)($input['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Portal_exception('Email sekolah tidak valid.');
        if (mb_strlen($email) > 50) throw new Portal_exception('Email sekolah maksimal 50 karakter.');
        $webInput = trim((string)($input['web'] ?? ''));
        $web = $this->security->safeUrl($webInput);
        if ($webInput !== '' && !in_array(strtolower((string)parse_url($webInput, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            throw new Portal_exception('Website sekolah harus menggunakan URL http/https yang valid.');
        }
        if (mb_strlen($web) > 50) throw new Portal_exception('Website sekolah maksimal 50 karakter.');
        $kodePos = trim((string)($input['kode_pos'] ?? ''));
        if ($kodePos !== '' && (!ctype_digit($kodePos) || strlen($kodePos) > 5)) throw new Portal_exception('Kode pos harus terdiri dari 5 digit angka.');
        $tanggal = $this->security->dateValue($input['tanggal_rapor'] ?? '', 'Tanggal rapor', false);

        $payload = [
            'kode_sekolah' => $this->security->optionalText($input['kode_sekolah'] ?? '', 10),
            'sekolah' => $this->security->text($input['sekolah'] ?? '', 'Nama sekolah', 50),
            'nama_aplikasi' => $this->security->text($input['nama_aplikasi'] ?? 'NOS', 'Nama aplikasi', 100),
            'jenjang' => $this->jenjang[$jenjangLabel],
            'npsn' => $this->security->optionalText($input['npsn'] ?? '', 10),
            'nss' => $this->security->optionalText($input['nss'] ?? '', 20),
            'alamat' => $this->security->optionalText($input['alamat'] ?? '', 2000),
            'desa' => $this->security->optionalText($input['desa'] ?? '', 100),
            'kecamatan' => $this->security->optionalText($input['kecamatan'] ?? '', 50),
            'kota' => $this->security->optionalText($input['kota'] ?? '', 30),
            'provinsi' => $this->security->optionalText($input['provinsi'] ?? '', 100),
            'kode_pos' => $kodePos !== '' ? (int)$kodePos : null,
            'telp' => $this->security->optionalText($input['telp'] ?? '', 20),
            'email' => $email,
            'web' => $web,
            'kepsek' => $this->security->text($input['kepsek'] ?? '', 'Nama kepala sekolah', 50),
            'nip' => $this->security->optionalText($input['nip'] ?? '', 30),
        ];
        $metaPayload = [
            'jenjang_label' => $jenjangLabel,
            'naungan' => $naungan,
            'kabupaten' => $this->security->optionalText($input['kabupaten'] ?? '', 100),
            'kota_rapor' => $this->security->optionalText($input['kota_rapor'] ?? '', 100),
            'tanggal_rapor' => $tanggal !== '' ? $tanggal : null,
            'kop_surat' => $metaBefore->kop_surat ?? null,
            'stempel' => $metaBefore->stempel ?? null,
        ];

        $uploads = [];
        $uploadConfigs = [
            'logo' => ['column' => 'logo_kiri', 'extensions' => ['png', 'jpg', 'jpeg', 'webp'], 'max_mb' => 2, 'target' => 'base'],
            'kop' => ['column' => 'kop_surat', 'extensions' => ['png', 'jpg', 'jpeg', 'webp', 'pdf'], 'max_mb' => 3, 'target' => 'meta'],
            'stempel' => ['column' => 'stempel', 'extensions' => ['png', 'jpg', 'jpeg', 'webp'], 'max_mb' => 2, 'target' => 'meta'],
        ];
        try {
            foreach ($uploadConfigs as $field => $config) {
                if (!isset($_FILES[$field]) || (int)($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $uploads[$field] = $this->security->upload($field, 'settings/school', $config['extensions'], $config['max_mb']);
                if ($config['target'] === 'meta') $metaPayload[$config['column']] = $uploads[$field]['path_file'];
                else $payload[$config['column']] = $uploads[$field]['path_file'];
            }
        } catch (Throwable $e) {
            foreach ($uploads as $upload) @unlink(FCPATH . $upload['path_file']);
            throw $e;
        }

        $this->ci->db->trans_begin();
        $ok = $this->ci->db->where('id_setting', (int)$row->id_setting)->update('setting', $payload);
        if ($ok) {
            $this->ci->db->replace('school_settings_meta', array_merge(['id_setting' => (int)$row->id_setting], $metaPayload));
        }
        if (!$ok || !$this->ci->db->trans_status()) {
            $this->ci->db->trans_rollback();
            foreach ($uploads as $upload) @unlink(FCPATH . $upload['path_file']);
            throw new Portal_exception('Profil sekolah gagal disimpan.', 500, 'SAVE_FAILED');
        }
        $this->ci->db->trans_commit();

        foreach ($uploads as $field => $upload) {
            $oldPath = $field === 'logo' ? ($row->logo_kiri ?? null) : ($field === 'kop' ? ($metaBefore->kop_surat ?? null) : ($metaBefore->stempel ?? null));
            $this->removeStoredFile($oldPath);
        }
        return $this->profile();
    }

    public function onboardingStatus(): array
    {
        $setting = $this->settingRow();
        $meta = $this->metaRow((int)$setting->id_setting);
        $jenjangLabel = trim((string)($meta->jenjang_label ?? $setting->jenjang_label ?? ''));
        $profileReady = trim((string)($setting->sekolah ?? '')) !== ''
            && ($jenjangLabel !== '' || (int)($setting->jenjang ?? 0) > 0)
            && trim((string)($setting->kepsek ?? '')) !== '';

        $tp = $this->ci->dashboard->getTahunActive();
        $smt = $this->ci->dashboard->getSemesterActive();
        $mapelCount = (int)$this->ci->db->count_all('master_mapel');
        $periodReady = $tp && $smt && $mapelCount > 0;

        $guruCount = (int)$this->ci->db->count_all('master_guru');
        $kelasCount = (int)$this->ci->db->count_all('master_kelas');
        $siswaCount = (int)$this->ci->db->count_all('master_siswa');
        $dataReady = $guruCount > 0 && $kelasCount > 0 && $siswaCount > 0;

        $presensiCount = $this->ci->db->table_exists('presensi_config') ? (int)$this->ci->db->count_all('presensi_config') : 0;
        $tarifCount = $this->ci->db->table_exists('keu_pos_item') ? (int)$this->ci->db->where('aktif', 1)->count_all_results('keu_pos_item') : 0;
        $operationsReady = $presensiCount > 0 && $tarifCount > 0;

        $aiReady = false;
        if (isset($this->ci->ai_client)) {
            $ai = $this->ci->ai_client->getActiveConfig();
            $aiReady = $ai['provider'] === 'custom' || !MantaAiClient::isPlaceholderKey($ai['api_key']);
        }
        $webReady = $this->ci->db->table_exists('web_profile_config') && (int)$this->ci->db->count_all('web_profile_config') > 0;
        $activationReady = $aiReady && $webReady;

        $steps = [
            ['key' => 'profile', 'title' => 'Profil & Identitas Sekolah', 'completed' => $profileReady, 'description' => $profileReady ? 'Identitas sekolah dan kepala sekolah sudah lengkap.' : 'Lengkapi nama sekolah, jenjang, dan kepala sekolah.', 'action_path' => '/pengaturan?tab=profile', 'action_label' => 'Lengkapi Profil'],
            ['key' => 'period', 'title' => 'Periode Aktif & Struktur Akademik', 'completed' => (bool)$periodReady, 'description' => $periodReady ? 'TP, semester aktif, dan mata pelajaran sudah tersedia.' : 'Aktifkan TP/semester dan tambahkan minimal satu mata pelajaran.', 'action_path' => '/master', 'action_label' => 'Buka Data Master'],
            ['key' => 'data', 'title' => 'Data Guru, Kelas & Siswa', 'completed' => $dataReady, 'description' => $dataReady ? 'Data guru, rombel, dan siswa sudah tersedia.' : 'Tambahkan minimal satu guru, satu rombel, dan satu siswa.', 'action_path' => '/master', 'action_label' => 'Kelola Data Sekolah'],
            ['key' => 'operations', 'title' => 'Aturan Presensi, WA & Keuangan', 'completed' => $operationsReady, 'description' => $operationsReady ? 'Aturan presensi dan pos tarif keuangan sudah tersedia.' : 'Atur jam presensi/WA dan tambahkan minimal satu pos tarif.', 'action_path' => '/presensi', 'action_label' => 'Atur Operasional'],
            ['key' => 'activation', 'title' => 'Aktivasi AI & Website Profil', 'completed' => $activationReady, 'description' => $activationReady ? 'NOS AI Engine dan website profil sudah aktif.' : 'Aktifkan konfigurasi AI dan lengkapi website profil.', 'action_path' => '/ai-studio', 'action_label' => 'Aktifkan Layanan Digital'],
        ];
        $completed = count(array_filter($steps, static function ($step) { return $step['completed']; }));
        return [
            'completed' => $completed,
            'total' => 5,
            'percent' => (int)round($completed / 5 * 100),
            'is_complete' => $completed === 5,
            'steps' => $steps,
            'counts' => ['mapel' => $mapelCount, 'guru' => $guruCount, 'kelas' => $kelasCount, 'siswa' => $siswaCount, 'presensi_config' => $presensiCount, 'pos_tarif' => $tarifCount],
        ];
    }

    protected function fileUrl($path): ?string
    {
        return $path ? base_url($path) : null;
    }

    protected function removeStoredFile($path): void
    {
        if (!$path || strpos($path, '..') !== false || strpos($path, 'uploads/') !== 0) return;
        $full = FCPATH . $path;
        if (is_file($full)) @unlink($full);
    }
}
