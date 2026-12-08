<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Master_siswa_spreadsheet.php';
require_once __DIR__ . '/../libraries/Master_smart_import_service.php';
require_once __DIR__ . '/../libraries/Student_standards_service.php';
require_once __DIR__ . '/../libraries/Account_generation_service.php';
require_once __DIR__ . '/../libraries/Identity_sync_service.php';

/**
 * Api_v1_master — modular academic master data API.
 * Sensitive student/teacher reads and every write operation are Admin-only.
 */
class Api_v1_master extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;
    protected $importClassesCreated = 0;
    protected $idKeys = [
        'tp' => 'id_tp', 'smt' => 'id_smt', 'jurusan' => 'id_jurusan',
        'mapel' => 'id_mapel', 'ekstra' => 'id_ekstra', 'kelas' => 'id_kelas',
    ];
    protected $tables = [
        'tp' => 'master_tp', 'smt' => 'master_smt', 'jurusan' => 'master_jurusan',
        'mapel' => 'master_mapel', 'ekstra' => 'master_ekstra', 'kelas' => 'master_kelas',
    ];
    protected $jabatanLabels = [1 => 'Kepala Sekolah', 2 => 'Wakil Kepala Sekolah', 3 => 'Guru BK', 4 => 'Wali Kelas', 5 => 'Guru Mata Pelajaran', 6 => 'Kepala TU'];
    protected $studentFields = [
        'nisn', 'nis', 'nama', 'jenis_kelamin', 'username', 'kelas_awal', 'tahun_masuk',
        'sekolah_asal', 'tempat_lahir', 'tanggal_lahir', 'agama', 'hp', 'email', 'anak_ke',
        'status_keluarga', 'alamat', 'rt', 'rw', 'kelurahan', 'kecamatan', 'kabupaten',
        'provinsi', 'kode_pos', 'nama_ayah', 'tgl_lahir_ayah', 'pendidikan_ayah',
        'pekerjaan_ayah', 'nohp_ayah', 'alamat_ayah', 'nama_ibu', 'tgl_lahir_ibu',
        'pendidikan_ibu', 'pekerjaan_ibu', 'nohp_ibu', 'alamat_ibu', 'nama_wali',
        'tgl_lahir_wali', 'pendidikan_wali', 'pekerjaan_wali', 'nohp_wali',
        'alamat_wali', 'nik', 'warga_negara',
    ];
    protected $teacherFields = [
        'nip', 'nama_guru', 'email', 'kode_guru', 'username', 'no_ktp', 'tempat_lahir',
        'tgl_lahir', 'jenis_kelamin', 'agama', 'no_hp', 'alamat_jalan', 'rt_rw', 'dusun',
        'kelurahan', 'kecamatan', 'kabupaten', 'provinsi', 'kode_pos', 'kewarganegaraan',
        'nuptk', 'jenis_ptk', 'tgs_tambahan', 'status_pegawai', 'status_nikah', 'tmt',
        'keahlian_isyarat', 'npwp',
    ];
    protected $bookFields = [
        'nama_panggilan', 'bahasa', 'rombel_awal', 'jml_saudara_kandung', 'jml_saudara_tiri',
        'jml_saudara_angkat', 'yatim', 'tinggal_bersama', 'jarak', 'gol_darah', 'penyakit',
        'kelainan_fisik', 'kegemaran', 'beasiswa', 'no_ijazah_sebelumnya',
        'tahun_lulus_sebelumnya', 'pindahan_dari', 'alasan_kepindahan', 'agama_ayah',
        'tempat_lahir_ayah', 'wn_ayah', 'penghasilan_ayah', 'hidup_meninggal_ayah',
        'agama_ibu', 'tempat_lahir_ibu', 'wn_ibu', 'penghasilan_ibu', 'hidup_meninggal_ibu',
        'tempat_lahir_wali', 'agama_wali', 'wn_wali', 'penghasilan_wali', 'status',
        'tahun_lulus', 'no_ijazah', 'kelas_akhir', 'lanjut_ke', 'pindah_ke',
        'alasan_pindah', 'tgl_pindah', 'bekerja_di', 'catatan_penting',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Periode_akademik_model', 'periode_akademik');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('upload', null, 'upload');
        $this->load->library('Master_siswa_spreadsheet', null, 'spreadsheet');
        $this->load->library('Master_smart_import_service', null, 'smart_import');
        $this->load->library('Student_standards_service', null, 'student_standards');
        $this->load->library('Account_generation_service', null, 'account_generation');
        $this->load->library('Identity_sync_service', null, 'identity_sync');
        $this->load->library('Audit_logger', null, 'audit_logger');
    }

    protected function periode(): array
    {
        return $this->periode_akademik->getPeriodeAktif();
    }

    protected function readPermission(bool $sensitive = false): void
    {
        $this->requirePermission('master', $sensitive ? 'view_sensitive' : 'view');
    }

    protected function writePermission()
    {
        return $this->requirePostPermission('master', 'manage');
    }

    protected function paginationMeta(array $pag, int $total): array
    {
        return [
            'page' => $pag['page'], 'per_page' => $pag['per_page'], 'total' => $total,
            'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ];
    }

    public function stats()
    {
        $this->readPermission();
        $p = $this->periode();
        $classes = $this->db->select('id_kelas, nama_kelas, kode_kelas, level_id')
            ->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])
            ->order_by('level_id')->order_by('nama_kelas')->get('master_kelas')->result();
        foreach ($classes as $row) {
            $row->id_kelas = (int)$row->id_kelas;
            $row->level_id = (int)$row->level_id;
        }
        $this->sendSuccess([
            'total_siswa' => (int)$this->db->count_all('master_siswa'),
            'total_guru' => (int)$this->db->count_all('master_guru'),
            'total_kelas' => count($classes),
            'total_mapel' => (int)$this->db->count_all('master_mapel'),
            'kelas_options' => $classes,
            'period' => $p,
        ], 'Ringkasan Data Master berhasil dimuat.');
    }

    public function akademik()
    {
        $this->readPermission();
        $p = $this->periode();
        $data = [
            'period' => $p,
            'tp' => $this->db->order_by('tahun', 'DESC')->get('master_tp')->result(),
            'smt' => $this->db->order_by('id_smt')->get('master_smt')->result(),
            'levels' => $this->db->order_by('id_level')->get('level_kelas')->result(),
            'jurusan' => $this->db->order_by('nama_jurusan')->get('master_jurusan')->result(),
            'ekstra' => $this->db->order_by('nama_ekstra')->get('master_ekstra')->result(),
            'guru_options' => [],
        ];
        if ($this->api_policy->can('master', 'view_sensitive')) {
            $data['guru_options'] = $this->db->select('id_guru, nama_guru, kode_guru')
                ->order_by('nama_guru')->get('master_guru')->result();
        }
        $this->sendSuccess($data, 'Referensi akademik berhasil dimuat.');
    }

    /** Compatible Phase 5 list endpoints plus academic reference lists. */
    public function listRecords($resource)
    {
        $this->readPermission();
        if ($resource === 'kelas') return $this->listKelas();
        if (!isset($this->tables[$resource])) {
            $this->sendError(404, 'NOT_FOUND', 'Data master tidak dikenali.');
        }
        $pag = $this->paginationParams();
        $configs = [
            'tp' => ['select' => 'id_tp, tahun, active', 'search' => ['tahun'], 'order' => 'tahun'],
            'smt' => ['select' => 'id_smt, smt, nama_smt, active', 'search' => ['smt', 'nama_smt'], 'order' => 'id_smt'],
            'jurusan' => ['select' => 'id_jurusan, nama_jurusan, kode_jurusan, mapel_peminatan, status, deletable', 'search' => ['nama_jurusan', 'kode_jurusan'], 'order' => 'nama_jurusan'],
            'mapel' => ['select' => 'id_mapel, nama_mapel, kode, kelompok, bobot_p, bobot_k, jenjang, status, deletable, urutan_tampil', 'search' => ['nama_mapel', 'kode', 'kelompok'], 'order' => 'urutan_tampil'],
            'ekstra' => ['select' => 'id_ekstra, nama_ekstra, kode_ekstra', 'search' => ['nama_ekstra', 'kode_ekstra'], 'order' => 'nama_ekstra'],
        ];
        $config = $configs[$resource];
        $table = $this->tables[$resource];
        $apply = function () use ($pag, $config, $table) {
            $this->db->from($table);
            if ($pag['search'] !== '') {
                $this->db->group_start();
                foreach ($config['search'] as $field) $this->db->or_like($field, $pag['search']);
                $this->db->group_end();
            }
        };
        $apply();
        $total = (int)$this->db->count_all_results();
        $apply();
        $items = $this->db->select($config['select'])->order_by($config['order'], $pag['sort_dir'])
            ->order_by($this->idKeys[$resource], 'ASC')->limit($pag['per_page'], $pag['offset'])->get()->result();
        foreach ($items as $item) {
            $key = $this->idKeys[$resource];
            $item->$key = (int)$item->$key;
            if (in_array($resource, ['tp', 'smt', 'jurusan', 'mapel'], true) && isset($item->active)) {
                $item->active = (int)$item->active;
            }
            if (in_array($resource, ['jurusan', 'mapel'], true) && isset($item->status)) {
                $item->status = (int)$item->status;
            }
        }
        $messages = ['tp' => 'Tahun pelajaran', 'smt' => 'Semester', 'jurusan' => 'Jurusan', 'mapel' => 'Mata pelajaran', 'ekstra' => 'Ekstrakurikuler'];
        $this->sendSuccess(['items' => $items], $messages[$resource] . ' berhasil dimuat.', $this->paginationMeta($pag, $total));
    }

    public function saveRecord($resource)
    {
        $this->writePermission();
        if (!isset($this->tables[$resource])) $this->sendError(404, 'NOT_FOUND', 'Data master tidak dikenali.');
        $in = $this->getJsonInput();
        $id = (int)($in[$this->idKeys[$resource]] ?? 0);
        $existing = $id > 0 ? $this->db->get_where($this->tables[$resource], [$this->idKeys[$resource] => $id])->row() : null;
        if ($id > 0 && !$existing) $this->sendError(404, 'NOT_FOUND', 'Data tidak ditemukan.');
        [$payload, $errors] = $this->resourcePayload($resource, $in, $existing);
        if ($errors) $this->sendError(422, 'VALIDATION_ERROR', 'Data master tidak valid.', $errors);
        $this->db->trans_begin();
        if ($resource === 'kelas') {
            $oldGuru = $existing ? (int)($existing->guru_id ?? 0) : 0;
            if ($id > 0) $this->db->where('id_kelas', $id)->update('master_kelas', $payload);
            else { $this->db->insert('master_kelas', $payload); $id = (int)$this->db->insert_id(); }
            $this->syncWaliAssignment($id, $oldGuru, (int)($payload['guru_id'] ?? 0));
        } else {
            if ($id > 0) $this->db->where($this->idKeys[$resource], $id)->update($this->tables[$resource], $payload);
            else { $this->db->insert($this->tables[$resource], $payload); $id = (int)$this->db->insert_id(); }
        }
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            $this->sendError(500, 'SAVE_FAILED', 'Data master gagal disimpan.');
        }
        $this->db->trans_commit();
        $this->sendSuccess([$this->idKeys[$resource] => $id], 'Data master berhasil disimpan.', [], $existing ? 200 : 201);
    }

    public function deleteRecord($resource)
    {
        $this->writePermission();
        if (!isset($this->tables[$resource])) $this->sendError(404, 'NOT_FOUND', 'Data master tidak dikenali.');
        $in = $this->getJsonInput();
        $key = $this->idKeys[$resource];
        $id = (int)($in[$key] ?? 0);
        if ($id <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID data tidak valid.');
        $row = $this->db->get_where($this->tables[$resource], [$key => $id])->row();
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Data tidak ditemukan.');
        if (in_array($resource, ['tp', 'smt'], true) && (int)($row->active ?? 0) === 1) {
            $this->sendError(409, 'IN_USE', 'Periode aktif tidak dapat dihapus. Pilih periode lain terlebih dahulu.');
        }
        if ($resource === 'jurusan' && ((int)($row->deletable ?? 0) === 0 || $this->db->where('jurusan_id', $id)->count_all_results('master_kelas') > 0)) {
            $this->sendError(409, 'IN_USE', 'Jurusan masih digunakan atau dilindungi sistem.');
        }
        if ($resource === 'mapel' && (int)($row->deletable ?? 0) === 0) {
            $this->sendError(403, 'FORBIDDEN', 'Mata pelajaran bawaan sistem tidak dapat dihapus.');
        }
        if ($resource === 'kelas' && $this->db->where('id_kelas', $id)->count_all_results('kelas_siswa') > 0) {
            $this->sendError(409, 'IN_USE', 'Kelas masih memiliki anggota. Pindahkan siswa terlebih dahulu.');
        }
        if ($resource === 'tp' && $this->db->where('id_tp', $id)->count_all_results('master_kelas') > 0) {
            $this->sendError(409, 'IN_USE', 'Tahun pelajaran masih memiliki riwayat kelas.');
        }
        if ($resource === 'smt' && $this->db->where('id_smt', $id)->count_all_results('master_kelas') > 0) {
            $this->sendError(409, 'IN_USE', 'Semester masih memiliki riwayat kelas.');
        }
        $referenceColumns = [
            'tp' => ['id_tp'], 'smt' => ['id_smt'], 'jurusan' => ['id_jurusan'],
            'mapel' => ['id_mapel', 'mapel_id', 'bank_mapel_id'], 'ekstra' => ['id_ekstra'], 'kelas' => ['id_kelas'],
        ];
        foreach ($referenceColumns[$resource] as $column) {
            $exclude = [$this->tables[$resource]];
            if ($resource === 'kelas') $exclude[] = 'jabatan_guru';
            if ($this->referenceCount($column, $id, $exclude) > 0) {
                $this->sendError(409, 'IN_USE', 'Data masih digunakan oleh riwayat atau modul lain. Nonaktifkan data sebagai gantinya.');
            }
        }
        $this->db->trans_begin();
        if ($resource === 'kelas') {
            $p = $this->periode();
            $this->db->where(['id_kelas' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->update('jabatan_guru', ['id_kelas' => 0]);
        }
        $this->db->where($key, $id)->delete($this->tables[$resource]);
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            $this->sendError(500, 'DELETE_FAILED', 'Data master gagal dihapus.');
        }
        $this->db->trans_commit();
        $this->sendSuccess([$key => $id], 'Data master berhasil dihapus.');
    }

    protected function referenceCount(string $column, int $id, array $exclude = []): int
    {
        $rows = $this->db->query(
            'SELECT TABLE_NAME AS table_name FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND COLUMN_NAME = ?',
            [$this->db->database, $column]
        )->result();
        $total = 0;
        foreach ($rows as $row) {
            $table = (string)$row->table_name;
            if (in_array($table, $exclude, true) || !$this->db->table_exists($table)) continue;
            $total += (int)$this->db->where($column, $id)->count_all_results($table);
        }
        return $total;
    }

    public function setActive($resource)
    {
        $this->writePermission();
        if (!in_array($resource, ['tp', 'smt'], true)) $this->sendError(404, 'NOT_FOUND', 'Periode tidak dikenali.');
        $in = $this->getJsonInput();
        $key = $this->idKeys[$resource];
        $id = (int)($in[$key] ?? 0);
        if ($id <= 0 || !$this->db->where($key, $id)->count_all_results($this->tables[$resource])) {
            $this->sendError(404, 'NOT_FOUND', 'Periode tidak ditemukan.');
        }
        $ok = $resource === 'tp'
            ? $this->periode_akademik->setTahunActive($id)
            : $this->periode_akademik->setSemesterActive($id);
        if (!$ok) $this->sendError(500, 'SAVE_FAILED', 'Periode aktif gagal diperbarui.');
        $this->sendSuccess([$key => $id, 'period' => $this->periode()], 'Periode aktif berhasil diperbarui.');
    }

    protected function resourcePayload(string $resource, array $in, $existing): array
    {
        $errors = [];
        $data = [];
        if ($resource === 'tp') {
            $value = trim((string)($in['tahun'] ?? ''));
            if (!preg_match('/^(\d{4})\/(\d{4})$/', $value, $m) || (int)$m[2] !== (int)$m[1] + 1) $errors['tahun'] = ['Format tahun harus YYYY/YYYY dan berurutan.'];
            if (!$errors && $this->db->where('tahun', $value)->where($existing ? 'id_tp <>' : '1', $existing ? (int)$existing->id_tp : 1)->count_all_results('master_tp')) $errors['tahun'] = ['Tahun pelajaran sudah terdaftar.'];
            $data = ['tahun' => $value, 'active' => $existing ? (int)$existing->active : 0];
        } elseif ($resource === 'smt') {
            $value = trim((string)($in['smt'] ?? ''));
            $nama = trim((string)($in['nama_smt'] ?? ''));
            if (!in_array($value, ['Ganjil', 'Genap'], true)) $errors['smt'] = ['Semester harus Ganjil atau Genap.'];
            if ($nama === '') $errors['nama_smt'] = ['Nama semester wajib diisi.'];
            if (!$errors && $this->db->where('smt', $value)->where($existing ? 'id_smt <>' : '1', $existing ? (int)$existing->id_smt : 1)->count_all_results('master_smt')) $errors['smt'] = ['Semester sudah terdaftar.'];
            $data = ['smt' => $value, 'nama_smt' => substr($nama, 0, 10), 'active' => $existing ? (int)$existing->active : 0];
        } elseif ($resource === 'jurusan') {
            $nama = trim((string)($in['nama_jurusan'] ?? ''));
            $kode = strtoupper(trim((string)($in['kode_jurusan'] ?? '')));
            if (mb_strlen($nama) < 2) $errors['nama_jurusan'] = ['Nama jurusan minimal 2 karakter.'];
            if ($kode !== '' && $this->db->where('kode_jurusan', $kode)->where($existing ? 'id_jurusan <>' : '1', $existing ? (int)$existing->id_jurusan : 1)->count_all_results('master_jurusan')) $errors['kode_jurusan'] = ['Kode jurusan sudah digunakan.'];
            $data = ['nama_jurusan' => mb_substr($nama, 0, 30), 'kode_jurusan' => $kode ?: null, 'mapel_peminatan' => trim((string)($in['mapel_peminatan'] ?? '')), 'status' => (int)($in['status'] ?? 1) ? 1 : 0];
            if (!$existing) $data['deletable'] = 1;
        } elseif ($resource === 'mapel') {
            $nama = trim((string)($in['nama_mapel'] ?? ''));
            $kode = strtoupper(trim((string)($in['kode'] ?? '')));
            $kelompok = strtoupper(trim((string)($in['kelompok'] ?? 'A')));
            if (mb_strlen($nama) < 2) $errors['nama_mapel'] = ['Nama mapel minimal 2 karakter.'];
            if (mb_strlen($kode) < 2) $errors['kode'] = ['Kode mapel minimal 2 karakter.'];
            if ($kode !== '' && $this->db->where('kode', $kode)->where($existing ? 'id_mapel <>' : '1', $existing ? (int)$existing->id_mapel : 1)->count_all_results('master_mapel')) $errors['kode'] = ['Kode mapel sudah digunakan.'];
            $data = [
                'nama_mapel' => mb_substr($nama, 0, 50), 'kode' => mb_substr($kode, 0, 20),
                'kelompok' => mb_substr($kelompok ?: 'A', 0, 5),
                'bobot_p' => max(0, (int)($in['bobot_p'] ?? ($existing->bobot_p ?? 0))),
                'bobot_k' => max(0, (int)($in['bobot_k'] ?? ($existing->bobot_k ?? 0))),
                'jenjang' => max(0, (int)($in['jenjang'] ?? ($existing->jenjang ?? 0))),
                'urutan' => (int)($in['urutan'] ?? ($existing->urutan ?? 99)),
                'status' => (int)($in['status'] ?? 1) ? 1 : 0,
                'urutan_tampil' => (int)($in['urutan_tampil'] ?? ($existing->urutan_tampil ?? 99)),
            ];
            if (!$existing) $data['deletable'] = 1;
        } elseif ($resource === 'ekstra') {
            $nama = trim((string)($in['nama_ekstra'] ?? ''));
            $kode = strtoupper(trim((string)($in['kode_ekstra'] ?? '')));
            if (mb_strlen($nama) < 2) $errors['nama_ekstra'] = ['Nama ekstrakurikuler minimal 2 karakter.'];
            if ($kode === '') $errors['kode_ekstra'] = ['Kode ekstrakurikuler wajib diisi.'];
            if (!$errors && $this->db->where('kode_ekstra', $kode)->where($existing ? 'id_ekstra <>' : '1', $existing ? (int)$existing->id_ekstra : 1)->count_all_results('master_ekstra')) $errors['kode_ekstra'] = ['Kode ekstrakurikuler sudah digunakan.'];
            $data = ['nama_ekstra' => mb_substr($nama, 0, 100), 'kode_ekstra' => mb_substr($kode, 0, 20)];
        } elseif ($resource === 'kelas') {
            $p = $this->periode();
            $nama = trim((string)($in['nama_kelas'] ?? ''));
            $kode = trim((string)($in['kode_kelas'] ?? ''));
            $level = (int)($in['level_id'] ?? 0);
            $jurusan = (int)($in['jurusan_id'] ?? 0);
            $guru = (int)($in['guru_id'] ?? 0);
            if (mb_strlen($nama) < 1) $errors['nama_kelas'] = ['Nama kelas wajib diisi.'];
            if ($p['id_tp'] <= 0 || $p['id_smt'] <= 0) $errors['periode'] = ['Periode aktif belum tersedia.'];
            if ($level <= 0 || !$this->db->where('id_level', $level)->count_all_results('level_kelas')) $errors['level_id'] = ['Tingkat kelas tidak valid.'];
            if ($jurusan > 0 && !$this->db->where('id_jurusan', $jurusan)->count_all_results('master_jurusan')) $errors['jurusan_id'] = ['Jurusan tidak ditemukan.'];
            if ($guru > 0 && !$this->db->where('id_guru', $guru)->count_all_results('master_guru')) $errors['guru_id'] = ['Guru tidak ditemukan.'];
            $this->db->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']]);
            $this->db->where($existing ? 'id_kelas <>' : '1', $existing ? (int)$existing->id_kelas : 1);
            $this->db->group_start()->where('nama_kelas', $nama);
            if ($kode !== '') $this->db->or_where('kode_kelas', $kode);
            $this->db->group_end();
            if (!$errors && $this->db->count_all_results('master_kelas')) $errors['nama_kelas'] = ['Nama atau kode kelas sudah digunakan pada periode aktif.'];
            $data = ['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'nama_kelas' => mb_substr($nama, 0, 30), 'kode_kelas' => $kode ? mb_substr($kode, 0, 20) : null, 'level_id' => $level, 'jurusan_id' => $jurusan ?: null, 'guru_id' => $guru ?: null, 'set_siswa' => '1'];
        }
        return [$data, $errors];
    }

    protected function rombelCapacityRule(): array
    {
        $max = 36;
        $label = 'SMA/MA/SMK';
        if ($this->db->table_exists('school_settings_meta')) {
            $meta = $this->db->order_by('id_setting')->limit(1)->get('school_settings_meta')->row();
            $code = strtolower(trim((string)($meta->jenjang_code ?? '')));
            if (in_array($code, ['paud', 'tk', 'ra'], true)) { $max = 15; $label = 'PAUD/TK/RA'; }
            elseif (in_array($code, ['sd', 'mi'], true)) { $max = 28; $label = 'SD/MI'; }
            elseif (in_array($code, ['smp', 'mts'], true)) { $max = 32; $label = 'SMP/MTs'; }
            elseif (in_array($code, ['sma', 'ma', 'smk', 'mak'], true)) { $max = 36; $label = 'SMA/MA/SMK'; }
        }
        return [
            'max_capacity' => $max,
            'jenjang_label' => $label,
            'regulasi' => 'Permendikdasmen No. 26/2025 (Batas Maksimal Rombel)',
        ];
    }

    protected function listKelas()
    {
        $p = $this->periode();
        $pag = $this->paginationParams();
        $allPeriods = (int)$this->input->get('all_periods') === 1;
        $apply = function () use ($p, $pag, $allPeriods) {
            $this->db->from('master_kelas mk')->join('master_guru mg', 'mg.id_guru = mk.guru_id', 'left')
                ->join('master_jurusan mj', 'mj.id_jurusan = mk.jurusan_id', 'left')
                ->join('master_tp mt', 'mt.id_tp = mk.id_tp', 'left')
                ->join('master_smt ms', 'ms.id_smt = mk.id_smt', 'left');
            if (!$allPeriods) $this->db->where(['mk.id_tp' => $p['id_tp'], 'mk.id_smt' => $p['id_smt']]);
            if ($pag['search'] !== '') $this->db->group_start()->like('mk.nama_kelas', $pag['search'])->or_like('mk.kode_kelas', $pag['search'])->or_like('mg.nama_guru', $pag['search'])->group_end();
        };
        $apply(); $total = (int)$this->db->count_all_results(); $apply();
        $items = $this->db->select('mk.id_kelas, mk.nama_kelas, mk.kode_kelas, mk.level_id, mk.jurusan_id, mk.guru_id, mk.id_tp, mk.id_smt, mt.tahun, ms.nama_smt, mg.nama_guru AS nama_wali, mj.nama_jurusan, (SELECT COUNT(*) FROM kelas_siswa ks WHERE ks.id_kelas = mk.id_kelas AND ks.id_tp = mk.id_tp AND ks.id_smt = mk.id_smt) AS total_siswa', false)
            ->order_by('mk.id_tp', 'DESC')->order_by('mk.level_id')->order_by('mk.nama_kelas', $pag['sort_dir'])->limit($pag['per_page'], $pag['offset'])->get()->result();
        $cap = $this->rombelCapacityRule();
        foreach ($items as $item) {
            $item->id_kelas = (int)$item->id_kelas; $item->level_id = (int)$item->level_id;
            $item->jurusan_id = (int)$item->jurusan_id; $item->guru_id = (int)$item->guru_id;
            $item->id_tp = (int)$item->id_tp; $item->id_smt = (int)$item->id_smt;
            $item->total_siswa = (int)$item->total_siswa;
            $item->max_capacity = $cap['max_capacity'];
            $item->over_capacity = $item->total_siswa > $cap['max_capacity'];
        }
        $this->sendSuccess(['items' => $items, 'rombel_capacity' => $cap], 'Data kelas berhasil dimuat.', $this->paginationMeta($pag, $total));
    }

    public function siswa()
    {
        $this->readPermission(true);
        $this->ensureFaseAMasterSchema();
        $pag = $this->paginationParams(); $p = $this->periode();
        $apply = function () use ($pag, $p) {
            $this->db->from('master_siswa s')->join('kelas_siswa ks', 'ks.id_siswa = s.id_siswa AND ks.id_tp = ' . (int)$p['id_tp'] . ' AND ks.id_smt = ' . (int)$p['id_smt'], 'left')
                ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')->join('buku_induk bi', 'bi.id_siswa = s.id_siswa', 'left');
            if ((int)$this->input->get('id_kelas') > 0) $this->db->where('ks.id_kelas', (int)$this->input->get('id_kelas'));
            if ((int)$this->input->get('status') > 0) $this->db->where('bi.status', (int)$this->input->get('status'));
            if ($this->input->get('unverified') === '1') $this->db->where('s.identity_verified', 0);
            if (trim((string)$this->input->get('angkatan')) !== '') $this->db->where('s.tahun_masuk', trim((string)$this->input->get('angkatan')));
            if ($pag['search'] !== '') $this->db->group_start()->like('s.nama', $pag['search'])->or_like('s.nis', $pag['search'])->or_like('s.nisn', $pag['search'])->or_like('s.username', $pag['search'])->group_end();
        };
        $apply(); $total = (int)$this->db->count_all_results(); $apply();
        $sort = ['nama' => 's.nama', 'nis' => 's.nis', 'nama_kelas' => 'mk.nama_kelas'];
        $sortBy = $sort[strtolower((string)$this->input->get('sort_by'))] ?? 's.nama';
        $items = $this->db->select('s.id_siswa, s.nis, s.nisn, s.nama, s.jenis_kelamin, s.username, s.hp, s.tahun_masuk, s.foto, s.identity_verified, s.identity_note, ks.id_kelas, mk.nama_kelas, bi.status')
            ->order_by($sortBy, $pag['sort_dir'])->limit($pag['per_page'], $pag['offset'])->get()->result();
        foreach ($items as $item) { $item->id_siswa = (int)$item->id_siswa; $item->id_kelas = (int)$item->id_kelas; $item->status = (int)($item->status ?? 1); $item->identity_verified = (int)($item->identity_verified ?? 1); }
        $this->sendSuccess(['items' => $items], 'Data siswa berhasil dimuat.', $this->paginationMeta($pag, $total));
    }

    public function guru()
    {
        $this->readPermission(true);
        $pag = $this->paginationParams();
        $apply = function () use ($pag) {
            $this->db->from('master_guru');
            if ($pag['search'] !== '') $this->db->group_start()->like('nama_guru', $pag['search'])->or_like('nip', $pag['search'])->or_like('nuptk', $pag['search'])->or_like('kode_guru', $pag['search'])->group_end();
        };
        $apply(); $total = (int)$this->db->count_all_results(); $apply();
        $sort = ['nama_guru' => 'nama_guru', 'nip' => 'nip', 'kode_guru' => 'kode_guru'];
        $items = $this->db->select('id_guru, nip, nuptk, nama_guru, kode_guru, username, email, no_hp, jenis_kelamin, status_pegawai, status_aktif, foto')->order_by($sort[strtolower((string)$this->input->get('sort_by'))] ?? 'nama_guru', $pag['sort_dir'])->limit($pag['per_page'], $pag['offset'])->get()->result();
        $p = $this->periode();
        $ids = array_map(static function ($row) { return (int)$row->id_guru; }, $items);
        $assignments = $ids ? $this->db->select('id_guru, id_jabatan')->where_in('id_guru', $ids)->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->get('jabatan_guru')->result() : [];
        foreach ($items as $item) {
            $item->id_guru = (int)$item->id_guru;
            $item->jabatan_ids = array_values(array_map('intval', array_column(array_filter($assignments, static function ($row) use ($item) { return (int)$row->id_guru === (int)$item->id_guru; }), 'id_jabatan')));
            $item->jabatan_labels = array_map(function ($id) { return $this->jabatanLabels[$id] ?? 'Lainnya'; }, $item->jabatan_ids);
        }
        $this->sendSuccess(['items' => $items], 'Data guru berhasil dimuat.', $this->paginationMeta($pag, $total));
    }

    public function detail($resource)
    {
        $this->readPermission(true);
        if ($resource === 'guru') {
            $id = (int)$this->input->get('id_guru');
            $row = $this->db->get_where('master_guru', ['id_guru' => $id])->row();
            if (!$row) $this->sendError(404, 'NOT_FOUND', 'Guru tidak ditemukan.');
            unset($row->password);
            $p = $this->periode();
            $row->jabatan = $this->db->where(['id_guru' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->order_by('id_jabatan')->get('jabatan_guru')->result();
            $row->jabatan_options = $this->jabatanLabels;
            $this->sendSuccess($row, 'Detail guru berhasil dimuat.');
        }
        if ($resource === 'siswa') {
            $id = (int)$this->input->get('id_siswa');
            $row = $this->db->get_where('master_siswa', ['id_siswa' => $id])->row();
            if (!$row) $this->sendError(404, 'NOT_FOUND', 'Siswa tidak ditemukan.');
            unset($row->password);
            $row->buku_induk = $this->db->get_where('buku_induk', ['id_siswa' => $id])->row();
            $row->profil_standar = $this->db->table_exists('master_siswa_profil_standar')
                ? $this->db->get_where('master_siswa_profil_standar', ['id_siswa' => $id])->row()
                : null;
            $this->sendSuccess($row, 'Detail siswa berhasil dimuat.');
        }
        $this->sendError(404, 'NOT_FOUND', 'Detail tidak dikenali.');
    }

    protected function syncWaliAssignment(int $classId, int $oldGuru, int $newGuru): void
    {
        $p = $this->periode();
        if ($oldGuru > 0 && $oldGuru !== $newGuru) {
            $this->db->where(['id_guru' => $oldGuru, 'id_jabatan' => 4, 'id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->delete('jabatan_guru');
        }
        if ($newGuru > 0) {
            $this->db->where(['id_jabatan' => 4, 'id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->where('id_guru <>', $newGuru)->delete('jabatan_guru');
            $exists = $this->db->where(['id_guru' => $newGuru, 'id_jabatan' => 4, 'id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('jabatan_guru');
            if (!$exists) $this->db->insert('jabatan_guru', ['id_jabatan_guru' => bin2hex(random_bytes(16)), 'id_guru' => $newGuru, 'id_jabatan' => 4, 'id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']]);
        }
    }

    public function kelasMembers()
    {
        $this->readPermission(true);
        $pag = $this->paginationParams(); $classId = (int)$this->input->get('id_kelas');
        $class = $classId > 0 ? $this->db->get_where('master_kelas', ['id_kelas' => $classId])->row() : null;
        if (!$class) $this->sendError(404, 'NOT_FOUND', 'Kelas tidak ditemukan.');
        $apply = function () use ($class, $pag) {
            $this->db->from('kelas_siswa ks')->join('master_siswa s', 's.id_siswa = ks.id_siswa', 'inner')->where(['ks.id_kelas' => (int)$class->id_kelas, 'ks.id_tp' => (int)$class->id_tp, 'ks.id_smt' => (int)$class->id_smt]);
            if ($pag['search'] !== '') $this->db->group_start()->like('s.nama', $pag['search'])->or_like('s.nis', $pag['search'])->group_end();
        };
        $apply(); $total = (int)$this->db->count_all_results(); $apply();
        $items = $this->db->select('ks.id_kelas_siswa, s.id_siswa, s.nis, s.nisn, s.nama')->order_by('s.nama')->limit($pag['per_page'], $pag['offset'])->get()->result();
        foreach ($items as $item) { $item->id_kelas_siswa = (int)$item->id_kelas_siswa; $item->id_siswa = (int)$item->id_siswa; }
        $this->sendSuccess(['items' => $items], 'Anggota kelas berhasil dimuat.', $this->paginationMeta($pag, $total));
    }

    public function siswaOptions()
    {
        $this->readPermission(true);
        $p = $this->periode(); $pag = $this->paginationParams(); $classId = (int)$this->input->get('id_kelas');
        $this->db->from('master_siswa s')->join('buku_induk bi', 'bi.id_siswa = s.id_siswa', 'left')
            ->group_start()->where('bi.status IS NULL', null, false)->or_where('bi.status', 1)->group_end();
        if ($classId > 0) $this->db->where('NOT EXISTS (SELECT 1 FROM kelas_siswa ks WHERE ks.id_siswa = s.id_siswa AND ks.id_kelas = ' . $classId . ' AND ks.id_tp = ' . (int)$p['id_tp'] . ' AND ks.id_smt = ' . (int)$p['id_smt'] . ')');
        if ($pag['search'] !== '') $this->db->group_start()->like('s.nama', $pag['search'])->or_like('s.nis', $pag['search'])->group_end();
        $items = $this->db->select('s.id_siswa, s.nis, s.nama')->order_by('s.nama')->limit($pag['per_page'], $pag['offset'])->get()->result();
        foreach ($items as $item) $item->id_siswa = (int)$item->id_siswa;
        $this->sendSuccess(['items' => $items], 'Pilihan siswa berhasil dimuat.', $this->paginationMeta($pag, 0));
    }

    public function kelasAssign()
    {
        $this->writePermission();
        $in = $this->getJsonInput(); $p = $this->periode();
        $classId = (int)($in['id_kelas'] ?? 0); $ids = array_values(array_unique(array_filter(array_map('intval', $in['siswa_ids'] ?? []))));
        if ($classId <= 0 || !$ids) $this->sendError(422, 'VALIDATION_ERROR', 'Kelas dan siswa wajib dipilih.');
        $class = $this->activeClass($classId);
        $found = (int)$this->db->where_in('id_siswa', $ids)->count_all_results('master_siswa');
        if ($found !== count($ids)) $this->sendError(422, 'VALIDATION_ERROR', 'Sebagian siswa tidak ditemukan.');
        $this->db->trans_begin();
        $oldClasses = $this->db->select('id_kelas')->distinct()->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->where_in('id_siswa', $ids)->get('kelas_siswa')->result();
        $this->db->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->where_in('id_siswa', $ids)->delete('kelas_siswa');
        $max = (int)$this->db->query('SELECT COALESCE(MAX(id_kelas_siswa), 0) AS m FROM kelas_siswa')->row()->m;
        foreach ($ids as $index => $studentId) $this->db->insert('kelas_siswa', ['id_kelas_siswa' => $max + $index + 1, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_siswa' => $studentId, 'id_kelas' => $classId]);
        $this->refreshClassCount($classId);
        foreach ($oldClasses as $oldClass) $this->refreshClassCount((int)$oldClass->id_kelas);
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); $this->sendError(500, 'SAVE_FAILED', 'Penempatan siswa gagal disimpan.'); }
        $this->db->trans_commit();
        $this->sendSuccess(['assigned' => count($ids), 'total_siswa' => $this->classCount($classId)], 'Siswa berhasil ditempatkan di kelas.');
    }

    public function kelasRemove()
    {
        $this->writePermission();
        $in = $this->getJsonInput(); $p = $this->periode();
        $classId = (int)($in['id_kelas'] ?? 0); $studentId = (int)($in['id_siswa'] ?? 0);
        if ($classId <= 0 || $studentId <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'Kelas dan siswa wajib dipilih.');
        $this->activeClass($classId);
        $this->db->where(['id_kelas' => $classId, 'id_siswa' => $studentId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->delete('kelas_siswa');
        $this->refreshClassCount($classId);
        $this->sendSuccess(['removed' => $studentId], 'Siswa dikeluarkan dari kelas.');
    }

    public function kelasPromote()
    {
        $this->writePermission();
        $in = $this->getJsonInput();
        $source = (int)($in['source_id_kelas'] ?? 0); $target = (int)($in['target_id_kelas'] ?? 0);
        $ids = array_values(array_unique(array_filter(array_map('intval', $in['siswa_ids'] ?? []))));
        if ($source <= 0 || $target <= 0 || $source === $target || !$ids) $this->sendError(422, 'VALIDATION_ERROR', 'Kelas asal, kelas tujuan, dan siswa wajib dipilih.');
        $sourceClass = $source > 0 ? $this->db->get_where('master_kelas', ['id_kelas' => $source])->row() : null;
        if (!$sourceClass) $this->sendError(404, 'NOT_FOUND', 'Kelas asal tidak ditemukan.');
        $targetClass = $this->activeClass($target);
        $sourcePeriod = ['id_tp' => (int)$sourceClass->id_tp, 'id_smt' => (int)$sourceClass->id_smt];
        $targetPeriod = ['id_tp' => (int)$targetClass->id_tp, 'id_smt' => (int)$targetClass->id_smt];
        $sourceCount = (int)$this->db->where(['id_kelas' => $source, 'id_tp' => $sourcePeriod['id_tp'], 'id_smt' => $sourcePeriod['id_smt']])->where_in('id_siswa', $ids)->count_all_results('kelas_siswa');
        $targetCount = (int)$this->db->where(['id_kelas' => $target, 'id_tp' => $targetPeriod['id_tp'], 'id_smt' => $targetPeriod['id_smt']])->where_in('id_siswa', $ids)->count_all_results('kelas_siswa');
        if ($sourceCount !== count($ids)) $this->sendError(422, 'VALIDATION_ERROR', 'Sebagian siswa bukan anggota kelas asal.');
        if ($targetCount > 0) $this->sendError(409, 'ALREADY_ENROLLED', 'Sebagian siswa sudah berada di kelas tujuan.');
        $this->db->trans_begin();
        if ($sourcePeriod === $targetPeriod) {
            $this->db->where(['id_kelas' => $source, 'id_tp' => $sourcePeriod['id_tp'], 'id_smt' => $sourcePeriod['id_smt']])->where_in('id_siswa', $ids)->update('kelas_siswa', ['id_kelas' => $target]);
        } else {
            $max = (int)$this->db->query('SELECT COALESCE(MAX(id_kelas_siswa), 0) AS m FROM kelas_siswa')->row()->m;
            foreach ($ids as $index => $studentId) $this->db->insert('kelas_siswa', ['id_kelas_siswa' => $max + $index + 1, 'id_tp' => $targetPeriod['id_tp'], 'id_smt' => $targetPeriod['id_smt'], 'id_siswa' => $studentId, 'id_kelas' => $target]);
        }
        $this->refreshClassCount($source); $this->refreshClassCount($target);
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); $this->sendError(500, 'SAVE_FAILED', 'Promosi rombel gagal disimpan.'); }
        $this->db->trans_commit();
        $this->sendSuccess(['moved' => count($ids)], 'Promosi rombel berhasil disimpan.');
    }

    protected function activeClass(int $id)
    {
        $p = $this->periode();
        $row = $this->db->get_where('master_kelas', ['id_kelas' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Kelas tidak ditemukan pada periode aktif.');
        return $row;
    }

    protected function classCount(int $classId): int
    {
        $class = $this->db->get_where('master_kelas', ['id_kelas' => $classId])->row();
        if (!$class) return 0;
        return (int)$this->db->where(['id_kelas' => $classId, 'id_tp' => (int)$class->id_tp, 'id_smt' => (int)$class->id_smt])->count_all_results('kelas_siswa');
    }

    protected function refreshClassCount(int $classId): void
    {
        $count = $this->classCount($classId);
        $this->db->where('id_kelas', $classId)->update('master_kelas', ['jumlah_siswa' => (string)$count]);
    }

    public function guruSave()
    {
        $this->writePermission();
        $in = $this->getJsonInput(); $id = (int)($in['id_guru'] ?? 0);
        $existing = $id > 0 ? $this->db->get_where('master_guru', ['id_guru' => $id])->row() : null;
        if ($id > 0 && !$existing) $this->sendError(404, 'NOT_FOUND', 'Guru tidak ditemukan.');
        [$data, $errors] = $this->profilePayload('guru', $in, $existing);
        if ($errors) $this->sendError(422, 'VALIDATION_ERROR', 'Profil guru tidak valid.', $errors);
        $photo = $this->handlePhoto('guru');
        if ($photo) $data['foto'] = $photo;
        $this->db->trans_begin();
        $saved = $id > 0 ? $this->db->where('id_guru', $id)->update('master_guru', $data) : $this->db->insert('master_guru', $data);
        if (!$saved) {
            $this->db->trans_rollback();
            if ($photo) @unlink(FCPATH . $photo);
            $this->sendError(500, 'SAVE_FAILED', 'Profil guru gagal disimpan.');
        }
        if ($id <= 0) $id = (int)$this->db->insert_id();
        $this->identity_sync->syncAfterTeacherSave($id, $existing);
        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            if ($photo) @unlink(FCPATH . $photo);
            $this->sendError(500, 'SAVE_FAILED', 'Profil guru gagal disinkronkan.');
        }
        $this->db->trans_commit();
        if ($photo && $existing) $this->removeOldPhoto($existing->foto ?? '', 'guru');
        $account = $this->truthy($in['auto_create_account'] ?? false) ? $this->identity_sync->generateTeacher($id) : null;
        $payloadOut = ['id_guru' => $id];
        if ($account !== null) $payloadOut['account'] = $account;
        $this->sendSuccess($payloadOut, 'Profil guru berhasil disimpan.', [], $existing ? 200 : 201);
    }

    public function guruDelete()
    {
        $this->writePermission();
        $in = $this->getJsonInput(); $id = (int)($in['id_guru'] ?? 0);
        $row = $id > 0 ? $this->db->get_where('master_guru', ['id_guru' => $id])->row() : null;
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Guru tidak ditemukan.');
        if ($this->db->where('id_guru', $id)->count_all_results('jabatan_guru') > 0) $this->sendError(409, 'IN_USE', 'Hapus tugas/jabatan guru terlebih dahulu.');
        if ($this->referenceCount('id_guru', $id, ['master_guru', 'jabatan_guru', 'sdm_pegawai_profil']) > 0 || $this->referenceCount('guru_id', $id, ['master_guru']) > 0) $this->sendError(409, 'IN_USE', 'Guru masih memiliki riwayat aktivitas akademik. Nonaktifkan profil sebagai gantinya.');
        $sdmRows = $this->db->table_exists('sdm_pegawai_profil') ? $this->db->select('id')->get_where('sdm_pegawai_profil', ['id_guru' => $id])->result() : [];
        foreach ($sdmRows as $sdmRow) {
            foreach (['sdm_presensi_harian', 'sdm_izin_cuti', 'sdm_pkg_diklat'] as $sdmTable) {
                if ($this->db->table_exists($sdmTable) && $this->db->where('id_pegawai', (int)$sdmRow->id)->count_all_results($sdmTable) > 0) {
                    $this->sendError(409, 'IN_USE', 'Guru masih memiliki riwayat SDM. Nonaktifkan profil sebagai gantinya.');
                }
            }
        }
        $this->db->trans_begin();
        if ($this->db->table_exists('sdm_pegawai_profil')) $this->db->where('id_guru', $id)->delete('sdm_pegawai_profil');
        $this->db->where('id_guru', $id)->delete('master_guru');
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); $this->sendError(500, 'DELETE_FAILED', 'Profil guru gagal dihapus.'); }
        $this->db->trans_commit();
        $this->removeOldPhoto($row->foto ?? '', 'guru');
        $this->sendSuccess(['id_guru' => $id], 'Profil guru berhasil dihapus.');
    }

    public function guruJabatanSave()
    {
        $this->writePermission();
        $in = $this->getJsonInput(); $p = $this->periode();
        $guruId = (int)($in['id_guru'] ?? 0); $position = (int)($in['id_jabatan'] ?? 0); $classId = (int)($in['id_kelas'] ?? 0);
        $assignmentId = trim((string)($in['id_jabatan_guru'] ?? ''));
        if ($guruId <= 0 || !$this->db->where('id_guru', $guruId)->count_all_results('master_guru')) $this->sendError(422, 'VALIDATION_ERROR', 'Guru tidak valid.');
        if (!isset($this->jabatanLabels[$position])) $this->sendError(422, 'VALIDATION_ERROR', 'Jabatan tidak valid.');
        if ($position === 4) {
            if ($classId <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'Wali kelas wajib memilih kelas.');
            $this->activeClass($classId);
        }
        $existing = $assignmentId !== '' ? $this->db->get_where('jabatan_guru', ['id_jabatan_guru' => $assignmentId])->row() : null;
        if ($assignmentId !== '' && (!$existing || (int)$existing->id_guru !== $guruId || (int)$existing->id_tp !== $p['id_tp'] || (int)$existing->id_smt !== $p['id_smt'])) $this->sendError(404, 'NOT_FOUND', 'Tugas guru tidak ditemukan pada periode aktif.');
        if ($position === 4 && $this->db->where(['id_jabatan' => 4, 'id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->where('id_guru <>', $guruId)->count_all_results('jabatan_guru') > 0) {
            $this->sendError(409, 'CLASS_HAS_WALI', 'Kelas sudah memiliki wali kelas lain pada periode aktif.');
        }
        if (!$existing) {
            $duplicate = $this->db->where(['id_guru' => $guruId, 'id_jabatan' => $position, 'id_kelas' => $position === 4 ? $classId : (int)($in['id_kelas'] ?? 0), 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('jabatan_guru');
            if ($duplicate > 0) $this->sendError(409, 'DUPLICATE_ASSIGNMENT', 'Tugas/jabatan yang sama sudah terdaftar pada periode aktif.');
        }
        $data = ['id_jabatan_guru' => $existing ? $assignmentId : bin2hex(random_bytes(16)), 'id_guru' => $guruId, 'id_jabatan' => $position, 'id_kelas' => $position === 4 ? $classId : (int)($in['id_kelas'] ?? 0), 'mapel_kelas' => (string)($in['mapel_kelas'] ?? ($existing->mapel_kelas ?? '')), 'ekstra_kelas' => (string)($in['ekstra_kelas'] ?? ($existing->ekstra_kelas ?? '')), 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']];
        $this->db->trans_begin();
        if ($existing) $this->db->where('id_jabatan_guru', $assignmentId)->update('jabatan_guru', $data);
        else $this->db->insert('jabatan_guru', $data);
        if ($existing && (int)$existing->id_jabatan === 4 && ((int)$existing->id_jabatan !== 4 || (int)$existing->id_kelas !== $classId)) $this->db->where('id_kelas', (int)$existing->id_kelas)->update('master_kelas', ['guru_id' => null]);
        if ($position === 4) $this->db->where('id_kelas', $classId)->update('master_kelas', ['guru_id' => $guruId]);
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); $this->sendError(500, 'SAVE_FAILED', 'Tugas guru gagal disimpan.'); }
        $this->db->trans_commit();
        $this->sendSuccess(['id_jabatan_guru' => $data['id_jabatan_guru']], 'Tugas/jabatan guru berhasil disimpan tanpa menghapus tugas lain.', [], $existing ? 200 : 201);
    }

    public function guruJabatanDelete()
    {
        $this->writePermission();
        $in = $this->getJsonInput(); $p = $this->periode(); $id = trim((string)($in['id_jabatan_guru'] ?? ''));
        $row = $id !== '' ? $this->db->get_where('jabatan_guru', ['id_jabatan_guru' => $id])->row() : null;
        if (!$row || (int)$row->id_tp !== $p['id_tp'] || (int)$row->id_smt !== $p['id_smt']) $this->sendError(404, 'NOT_FOUND', 'Tugas guru tidak ditemukan.');
        $this->db->where('id_jabatan_guru', $id)->delete('jabatan_guru');
        if ((int)$row->id_jabatan === 4) $this->db->where(['id_kelas' => (int)$row->id_kelas, 'guru_id' => (int)$row->id_guru])->update('master_kelas', ['guru_id' => null]);
        $this->sendSuccess(['id_jabatan_guru' => $id], 'Tugas/jabatan guru berhasil dihapus.');
    }

    protected function ensureFaseAMasterSchema(): void
    {
        if ($this->db->table_exists('master_siswa')) {
            if (!$this->db->field_exists('identity_verified', 'master_siswa')) {
                $this->db->query('ALTER TABLE master_siswa ADD COLUMN identity_verified TINYINT(1) NOT NULL DEFAULT 1');
            }
            if (!$this->db->field_exists('identity_note', 'master_siswa')) {
                $this->db->query('ALTER TABLE master_siswa ADD COLUMN identity_note VARCHAR(190) NULL');
            }
        }
        $this->db->query("CREATE TABLE IF NOT EXISTS master_siswa_mutasi_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            id_siswa INT NOT NULL,
            id_tp INT NOT NULL,
            id_smt INT NOT NULL,
            from_kelas_id INT NULL,
            to_kelas_id INT NULL,
            mutasi_type VARCHAR(30) NOT NULL DEFAULT 'pindah_rombel',
            alasan VARCHAR(255) NULL,
            created_by INT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            KEY idx_mutasi_siswa(id_siswa, id_tp, id_smt)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    protected function profilePayload(string $type, array $in, $existing, bool $flexible = false): array
    {
        $errors = [];
        if ($type === 'guru') {
            $nama = trim((string)($in['nama_guru'] ?? ''));
            $nip = trim((string)($in['nip'] ?? ''));
            if ($nama === '') $errors['nama_guru'] = ['Nama guru wajib diisi.'];
            if ($flexible && ($nip === '' || $nip === '-')) {
                $nip = $existing && !empty($existing->nip) ? (string)$existing->nip : ('NONASN-' . strtoupper(bin2hex(random_bytes(3))));
            }
            if ($nip === '') $errors['nip'] = ['NIP wajib diisi (gunakan "-" bila belum ada).'];
            if ($nip !== '' && $this->db->where('nip', $nip)->where($existing ? 'id_guru <>' : '1', $existing ? (int)$existing->id_guru : 1)->count_all_results('master_guru')) $errors['nip'] = ['NIP sudah digunakan.'];
            $guruUsername = array_key_exists('username', $in) ? trim((string)$in['username']) : ($existing ? trim((string)($existing->username ?? '')) : '');
            $linkedGuruUserId = $existing ? (int)($existing->id_user ?? 0) : 0;
            if ($linkedGuruUserId <= 0 && $existing && !empty($existing->username)) {
                $uRow = $this->db->select('id')->get_where('users', ['username' => $existing->username])->row();
                if ($uRow) $linkedGuruUserId = (int)$uRow->id;
            }
            if ($guruUsername !== '' && $this->identity_sync->isUsernameTaken($guruUsername, ['id_guru' => $existing ? (int)$existing->id_guru : 0, 'user_id' => $linkedGuruUserId])) {
                $errors['username'] = ['Username sudah digunakan.'];
            }
            if (!empty($in['email']) && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = ['Email tidak valid.'];
            foreach (['tgl_lahir', 'tmt'] as $dateField) {
                $dateValue = trim((string)($in[$dateField] ?? ''));
                if ($dateValue !== '' && !DateTime::createFromFormat('Y-m-d', $dateValue)) $errors[$dateField] = ['Format tanggal harus YYYY-MM-DD.'];
            }
            $data = [];
            foreach ($this->teacherFields as $field) if (array_key_exists($field, $in)) $data[$field] = trim((string)$in[$field]);
            $data['nama_guru'] = mb_substr($nama, 0, 50); $data['nip'] = mb_substr($nip, 0, 30);
            $data['status_aktif'] = array_key_exists('status_aktif', $in) ? ($this->truthy($in['status_aktif']) ? '1' : '0') : ($existing->status_aktif ?? '1');
            if (array_key_exists('id_user', $in)) {
                $userId = (int)$in['id_user'];
                if ($userId > 0 && !$this->db->where('id', $userId)->count_all_results('users')) $errors['id_user'] = ['Akun pengguna tidak ditemukan.'];
                if ($userId > 0 && $this->db->where('id_user', $userId)->where($existing ? 'id_guru <>' : '1', $existing ? (int)$existing->id_guru : 1)->count_all_results('master_guru')) $errors['id_user'] = ['Akun pengguna sudah terhubung ke profil guru lain.'];
                $data['id_user'] = $userId ?: null;
            }
            return [$data, $errors];
        }
        $nama = trim((string)($in['nama'] ?? '')); $nis = trim((string)($in['nis'] ?? ''));
        $rawNisn = trim((string)($in['nisn'] ?? ''));
        $isSyntheticNisn = ($rawNisn !== '' && (stripos($rawNisn, 'TMP') === 0 || preg_match('/^09\d{8}$/', $rawNisn)));
        $nisn = $isSyntheticNisn ? '' : (preg_replace('/\D/', '', $rawNisn) ?? '');
        $username = trim((string)($in['username'] ?? $nis)); $nik = trim((string)($in['nik'] ?? '')); $negara = trim((string)($in['warga_negara'] ?? 'Indonesia'));
        $nikDigits = preg_replace('/\D/', '', $nik) ?? '';
        if ($nik !== '' && preg_match('/^[\d\s-]+$/', $nik) && strlen($nikDigits) === 16) {
            $nik = $nikDigits;
        }
        $identityVerified = 1;
        $identityNotes = [];
        if ($flexible) {
            if ($nisn === '' || !preg_match('/^\d{1,10}$/', $nisn) || ltrim($nisn, '0') === '') {
                $existingNisn = ($existing && !empty($existing->nisn)) ? trim((string)$existing->nisn) : '';
                $nisn = ($existingNisn !== '' && !preg_match('/^(TMP|09\d{8}$)/i', $existingNisn)) ? $existingNisn : null;
                $identityVerified = 0;
                $identityNotes[] = 'NISN belum terverifikasi (menunggu Dapodik/EMIS)';
            }
            if ($nis === '') {
                $nis = $existing && !empty($existing->nis) ? (string)$existing->nis : ('SIS-' . strtoupper(bin2hex(random_bytes(4))));
            }
            if ($username === '') {
                $username = $nis;
            }
            if ($nik === '') {
                $identityVerified = 0;
                $identityNotes[] = 'NIK belum dilengkapi';
            }
            if ($negara === '') $negara = 'Indonesia';
        }
        if ($nama === '') $errors['nama'] = ['Nama siswa wajib diisi.'];
        if ($nis === '') $errors['nis'] = ['NIS wajib diisi.'];
        if (!$flexible && ($nisn === null || !preg_match('/^\d{1,10}$/', $nisn))) $errors['nisn'] = ['NISN harus 1-10 digit angka.'];
        if ($username === '') $errors['username'] = ['Username wajib diisi.'];
        if (!$flexible && $nik === '') $errors['nik'] = ['NIK wajib diisi.'];
        if ($negara === '') $errors['warga_negara'] = ['Kewarganegaraan wajib diisi.'];
        if ($nisn !== null && $nisn !== '' && !isset($errors['nisn'])) {
            $paddedNisn = preg_match('/^\d{1,10}$/', $nisn) ? str_pad($nisn, 10, '0', STR_PAD_LEFT) : $nisn;
            $this->db->group_start()->where('nisn', $paddedNisn)->or_where('nisn', $nisn)->group_end();
            $this->db->where($existing ? 'id_siswa <>' : '1', $existing ? (int)$existing->id_siswa : 1);
            if ($this->db->count_all_results('master_siswa') > 0) $errors['nisn'] = ['NISN sudah terdaftar.'];
        }
        if ($nik !== '' && !isset($errors['nik'])) {
            if ($this->db->where('nik', $nik)->where($existing ? 'id_siswa <>' : '1', $existing ? (int)$existing->id_siswa : 1)->count_all_results('master_siswa') > 0) {
                $errors['nik'] = ['NIK sudah terdaftar pada siswa lain.'];
            }
        }
        if (!isset($errors['nis']) && $this->db->where('nis', $nis)->where($existing ? 'id_siswa <>' : '1', $existing ? (int)$existing->id_siswa : 1)->count_all_results('master_siswa')) $errors['nis'] = ['NIS sudah terdaftar.'];
        $linkedSiswaUserId = ($existing && $this->identity_sync->hasColumn('master_siswa', 'id_user')) ? (int)($existing->id_user ?? 0) : 0;
        if ($linkedSiswaUserId <= 0 && $existing && !empty($existing->username)) {
            $uRow = $this->db->select('id')->get_where('users', ['username' => $existing->username])->row();
            if ($uRow) $linkedSiswaUserId = (int)$uRow->id;
        }
        if (!isset($errors['username']) && $this->identity_sync->isUsernameTaken($username, ['id_siswa' => $existing ? (int)$existing->id_siswa : 0, 'user_id' => $linkedSiswaUserId])) $errors['username'] = ['Username sudah digunakan.'];
        if (!empty($in['email']) && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = ['Email tidak valid.'];
        $data = [];
        foreach ($this->studentFields as $field) if (array_key_exists($field, $in)) $data[$field] = trim((string)$in[$field]);
        $data['nisn'] = ($nisn !== null && $nisn !== '')
            ? (preg_match('/^\d{1,10}$/', $nisn) ? str_pad($nisn, 10, '0', STR_PAD_LEFT) : mb_substr($nisn, 0, 10))
            : null;
        $data['nis'] = mb_substr($nis, 0, 20); $data['nama'] = mb_substr($nama, 0, 150);
        $data['username'] = mb_substr($username, 0, 50); $data['kelas_awal'] = max(0, (int)($in['kelas_awal'] ?? ($existing->kelas_awal ?? 0)));
        $data['nik'] = mb_substr($nik, 0, 30); $data['warga_negara'] = mb_substr($negara, 0, 20);
        if ($this->db->field_exists('identity_verified', 'master_siswa')) {
            $data['identity_verified'] = $identityVerified;
            $data['identity_note'] = $identityNotes ? mb_substr(implode('; ', $identityNotes), 0, 190) : null;
        }
        foreach (['anak_ke', 'kode_pos'] as $field) if (array_key_exists($field, $in)) $data[$field] = $in[$field] === '' ? null : (int)$in[$field];
        if (!$existing) { $data['password'] = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT); $data['uid'] = 'nos-' . bin2hex(random_bytes(12)); $data['foto'] = 'siswa.png'; }
        return [$data, $errors];
    }

    protected function activeStudentCount(): int
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS cnt FROM `master_siswa` ms LEFT JOIN `buku_induk` bi ON bi.id_siswa = ms.id_siswa WHERE COALESCE(bi.status, 1) = 1'
        )->row();
        return $row ? (int)$row->cnt : (int)$this->db->count_all('master_siswa');
    }

    public function siswaSave()
    {
        $this->writePermission();
        $this->ensureFaseAMasterSchema();
        $in = $this->getJsonInput(); $id = (int)($in['id_siswa'] ?? 0);
        $existing = $id > 0 ? $this->db->get_where('master_siswa', ['id_siswa' => $id])->row() : null;
        if ($id > 0 && !$existing) $this->sendError(404, 'NOT_FOUND', 'Siswa tidak ditemukan.');
        $quotaWarning = null;
        if (!$existing && function_exists('saas_can_add_siswa')) {
            $quota = saas_can_add_siswa($this->activeStudentCount(), 1);
            if (empty($quota['allowed'])) {
                $this->sendError(403, 'TENANT_QUOTA_EXCEEDED', $quota['message'] ?: 'Kuota maksimal siswa paket sekolah telah tercapai.');
            }
            if (!empty($quota['soft_warning'])) {
                $quotaWarning = $quota['message'] ?? null;
            }
        }
        $flexible = $this->truthy($in['allow_unverified_identity'] ?? false);
        [$data, $errors] = $this->profilePayload('siswa', $in, $existing, $flexible);
        $stdVal = $this->student_standards->validateStandardValues($in, 'nos');
        $errors = array_merge($errors, $stdVal['errors']);
        if ($errors) $this->sendError(422, 'VALIDATION_ERROR', 'Profil siswa tidak valid.', $errors);
        $photo = $this->handlePhoto('siswa'); if ($photo) $data['foto'] = $photo;
        $profilPayload = $this->student_standards->extractProfilStandarPayload($in, [], null);
        $bookPayload = $this->student_standards->extractBukuIndukPayload($in);
        $this->db->trans_begin();
        if ($id > 0) $this->db->where('id_siswa', $id)->update('master_siswa', $data);
        else { $this->db->insert('master_siswa', $data); $id = (int)$this->db->insert_id(); }
        $this->syncBookForStudent($id);
        $this->identity_sync->syncAfterStudentSave($id, $existing);
        if (!empty($bookPayload)) $this->db->where('id_siswa', $id)->update('buku_induk', $bookPayload);
        if (!empty($profilPayload)) $this->student_standards->upsertProfilStandar($this->db, $id, $profilPayload);
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); if ($photo) @unlink(FCPATH . $photo); $this->sendError(500, 'SAVE_FAILED', 'Profil siswa gagal disimpan.'); }
        $this->db->trans_commit();
        if ($photo && $existing) $this->removeOldPhoto($existing->foto ?? '', 'siswa');
        $account = $this->truthy($in['auto_create_account'] ?? false) ? $this->identity_sync->generateStudent($id) : null;
        $this->audit_logger->log($existing ? 'student_update' : 'student_create', 'master_siswa', $id, ['nis' => $data['nis'], 'nisn' => $data['nisn']]);
        $payloadOut = ['id_siswa' => $id, 'standard_warnings' => $stdVal['warnings']];
        if ($quotaWarning !== null) $payloadOut['quota_warning'] = $quotaWarning;
        if ($account !== null) $payloadOut['account'] = $account;
        $this->sendSuccess($payloadOut, 'Profil siswa berhasil disimpan.', [], $existing ? 200 : 201);
    }

    public function siswaDelete()
    {
        $this->writePermission();
        $in = $this->getJsonInput(); $id = (int)($in['id_siswa'] ?? 0);
        $row = $id > 0 ? $this->db->get_where('master_siswa', ['id_siswa' => $id])->row() : null;
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Siswa tidak ditemukan.');
        if ($this->db->where('id_siswa', $id)->count_all_results('buku_induk') > 0) $this->sendError(409, 'ARCHIVE_EXISTS', 'Siswa memiliki arsip buku induk. Ubah status menjadi keluar, jangan hapus arsip.');
        if ($this->referenceCount('id_siswa', $id, ['master_siswa', 'kelas_siswa']) > 0) $this->sendError(409, 'IN_USE', 'Siswa masih memiliki riwayat akademik atau layanan. Ubah status buku induk sebagai gantinya.');
        $this->db->trans_begin();
        $this->db->where('id_siswa', $id)->delete('kelas_siswa'); $this->db->where('id_siswa', $id)->delete('master_siswa');
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); $this->sendError(500, 'DELETE_FAILED', 'Siswa gagal dihapus.'); }
        $this->db->trans_commit(); $this->removeOldPhoto($row->foto ?? '', 'siswa');
        $this->sendSuccess(['id_siswa' => $id], 'Siswa berhasil dihapus.');
    }

    public function bukuInduk()
    {
        $this->readPermission(true);
        $pag = $this->paginationParams();
        $apply = function () use ($pag) {
            $this->db->from('master_siswa s')->join('buku_induk bi', 'bi.id_siswa = s.id_siswa', 'left');
            if ((int)$this->input->get('status') > 0) $this->db->where('bi.status', (int)$this->input->get('status'));
            if (trim((string)$this->input->get('angkatan')) !== '') $this->db->where('s.tahun_masuk', trim((string)$this->input->get('angkatan')));
            if ($pag['search'] !== '') $this->db->group_start()->like('s.nama', $pag['search'])->or_like('s.nis', $pag['search'])->or_like('s.nisn', $pag['search'])->or_like('bi.no_ijazah', $pag['search'])->group_end();
        };
        $apply(); $total = (int)$this->db->count_all_results(); $apply();
        $items = $this->db->select('s.id_siswa, s.nis, s.nisn, s.nama, s.tahun_masuk, COALESCE(bi.status, 1) AS status, bi.tahun_lulus, bi.no_ijazah, bi.kelas_akhir, bi.lanjut_ke, bi.pindah_ke, bi.catatan_penting')->order_by('s.nama')->limit($pag['per_page'], $pag['offset'])->get()->result();
        foreach ($items as $item) { $item->id_siswa = (int)$item->id_siswa; $item->status = (int)$item->status; }
        $this->sendSuccess(['items' => $items, 'angkatan_options' => $this->db->select('tahun_masuk AS value')->distinct()->where('tahun_masuk IS NOT NULL')->where('tahun_masuk <>', '')->order_by('tahun_masuk', 'DESC')->get('master_siswa')->result()], 'Arsip buku induk berhasil dimuat.', $this->paginationMeta($pag, $total));
    }

    public function bukuIndukSave()
    {
        $this->writePermission();
        $in = $this->getJsonInput(); $id = (int)($in['id_siswa'] ?? 0);
        $student = $id > 0 ? $this->db->get_where('master_siswa', ['id_siswa' => $id])->row() : null;
        if (!$student) $this->sendError(404, 'NOT_FOUND', 'Siswa tidak ditemukan.');
        $existing = $this->db->get_where('buku_induk', ['id_siswa' => $id])->row();
        $data = ['id_siswa' => $id, 'uid' => $student->uid];
        foreach ($this->bookFields as $field) if (array_key_exists($field, $in)) $data[$field] = trim((string)$in[$field]);
        foreach (['jml_saudara_kandung', 'jml_saudara_tiri', 'jml_saudara_angkat', 'yatim', 'tahun_lulus'] as $field) if (array_key_exists($field, $in)) $data[$field] = $data[$field] === '' ? null : max(0, (int)$data[$field]);
        $status = (int)($in['status'] ?? ($existing->status ?? 1));
        if ($status < 1 || $status > 4) $this->sendError(422, 'VALIDATION_ERROR', 'Status buku induk harus 1-4.');
        $data['status'] = $status;
        if (!array_key_exists('rombel_awal', $in)) {
            $p = $this->periode(); $placement = $this->db->select('mk.nama_kelas')->from('kelas_siswa ks')->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas')->where(['ks.id_siswa' => $id, 'ks.id_tp' => $p['id_tp'], 'ks.id_smt' => $p['id_smt']])->get()->row();
            $data['rombel_awal'] = $existing->rombel_awal ?? ($placement->nama_kelas ?? null);
        }
        if ($existing) $this->db->where('id_siswa', $id)->update('buku_induk', $data);
        else $this->db->insert('buku_induk', $data);
        $this->sendSuccess(['id_siswa' => $id], 'Arsip buku induk berhasil disimpan.', [], $existing ? 200 : 201);
    }

    public function bukuIndukSync()
    {
        $this->writePermission();
        $rows = $this->db->select('s.id_siswa, s.uid')->from('master_siswa s')->join('buku_induk bi', 'bi.id_siswa = s.id_siswa', 'left')->where('bi.id_siswa IS NULL')->get()->result();
        $this->db->trans_begin();
        foreach ($rows as $row) $this->db->insert('buku_induk', ['id_siswa' => (int)$row->id_siswa, 'uid' => $row->uid, 'status' => 1]);
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); $this->sendError(500, 'SYNC_FAILED', 'Sinkronisasi buku induk gagal.'); }
        $this->db->trans_commit();
        $this->sendSuccess(['synced' => count($rows)], 'Buku induk berhasil disinkronkan.');
    }

    protected function syncBookForStudent(int $studentId): void
    {
        if ($this->db->where('id_siswa', $studentId)->count_all_results('buku_induk')) {
            $student = $this->db->get_where('master_siswa', ['id_siswa' => $studentId])->row();
            $this->db->where('id_siswa', $studentId)->update('buku_induk', ['uid' => $student->uid]);
            return;
        }
        $student = $this->db->get_where('master_siswa', ['id_siswa' => $studentId])->row();
        if ($student) $this->db->insert('buku_induk', ['id_siswa' => $studentId, 'uid' => $student->uid, 'status' => 1]);
    }

    protected function truthy($value): bool
    {
        return in_array(strtolower(trim((string)$value)), ['1', 'true', 'aktif', 'ya', 'yes'], true);
    }

    protected function handlePhoto(string $type): ?string
    {
        if (empty($_FILES['foto']) || (int)$_FILES['foto']['error'] !== UPLOAD_ERR_OK) return null;
        $file = $_FILES['foto'];
        if ((int)$file['size'] > 2 * 1024 * 1024) $this->sendError(422, 'VALIDATION_ERROR', 'Ukuran foto maksimal 2 MB.');
        $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE); $mime = finfo_file($finfo, $file['tmp_name']); finfo_close($finfo);
        if (!isset($mimeMap[$mime]) || !@getimagesize($file['tmp_name'])) $this->sendError(422, 'VALIDATION_ERROR', 'Foto harus gambar JPG, PNG, atau WEBP yang valid.');
        $dir = 'uploads/profiles/' . $type;
        if (!is_dir(FCPATH . $dir) && !@mkdir(FCPATH . $dir, 0755, true)) $this->sendError(500, 'UPLOAD_FAILED', 'Folder penyimpanan foto tidak dapat dibuat.');
        $config = ['upload_path' => FCPATH . $dir, 'allowed_types' => 'jpg|jpeg|png|webp', 'max_size' => 2048, 'max_width' => 5000, 'max_height' => 5000, 'encrypt_name' => true, 'file_ext_tolower' => true];
        $this->upload->initialize($config);
        if (!$this->upload->do_upload('foto')) $this->sendError(422, 'UPLOAD_FAILED', trim(strip_tags($this->upload->display_errors())));
        $uploaded = $this->upload->data();
        return $dir . '/' . $uploaded['file_name'];
    }

    protected function removeOldPhoto(?string $path, string $type): void
    {
        if (!$path || $path === 'siswa.png' || $path === 'guru.png') return;
        $prefix = 'uploads/profiles/' . $type . '/';
        if (strncmp($path, $prefix, strlen($prefix)) !== 0 || strpos($path, '..') !== false) return;
        $full = FCPATH . $path;
        if (is_file($full)) @unlink($full);
    }

    public function siswaImport()
    {
        $this->writePermission();
        if (empty($_FILES['file']) || (int)$_FILES['file']['error'] !== UPLOAD_ERR_OK) $this->sendError(422, 'VALIDATION_ERROR', 'Berkas import wajib diunggah.');
        $file = $_FILES['file'];
        if ((int)$file['size'] > 5 * 1024 * 1024) $this->sendError(422, 'VALIDATION_ERROR', 'Ukuran berkas import maksimal 5 MB.');
        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['csv', 'xlsx'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Gunakan berkas CSV atau XLSX.');
        try { $rows = $this->spreadsheet->readRows($file['tmp_name'], $extension); }
        catch (Throwable $e) { $this->sendError(422, 'INVALID_FILE', $e->getMessage()); }
        if (!$rows) $this->sendError(422, 'INVALID_FILE', 'Berkas import kosong.');
        $headers = array_map(static function ($value) { return strtolower(trim((string)$value)); }, array_shift($rows));
        $required = ['nisn', 'nis', 'nama', 'nik', 'warga_negara'];
        foreach ($required as $field) if (!in_array($field, $headers, true)) $this->sendError(422, 'INVALID_FILE', 'Kolom wajib tidak ditemukan: ' . implode(', ', $required));
        if (count($rows) > 1000) $this->sendError(422, 'INVALID_FILE', 'Maksimal 1000 baris per import.');
        $dryRun = $this->truthy($this->input->post('dry_run'));
        $report = ['dry_run' => $dryRun, 'total_rows' => count($rows), 'valid_count' => 0, 'invalid_count' => 0, 'created' => 0, 'updated' => 0, 'errors' => [], 'processed' => []];
        $valid = []; $seenNisn = []; $seenNis = [];
        foreach ($rows as $index => $cells) {
            $rowNo = $index + 2; $record = [];
            foreach ($headers as $column => $header) if ($header !== '') $record[$header] = isset($cells[$column]) ? trim((string)$cells[$column]) : '';
            $nisn = preg_replace('/\D/', '', (string)($record['nisn'] ?? '')); $nis = trim((string)($record['nis'] ?? ''));
            $errors = [];
            if (isset($seenNisn[$nisn])) $errors['nisn'] = ['NISN duplikat dalam berkas.'];
            if (isset($seenNis[$nis])) $errors['nis'] = ['NIS duplikat dalam berkas.'];
            $byNisn = $nisn !== '' ? $this->db->get_where('master_siswa', ['nisn' => $nisn])->row() : null;
            $byNis = $nis !== '' ? $this->db->get_where('master_siswa', ['nis' => $nis])->row() : null;
            if ($byNisn && $byNis && (int)$byNisn->id_siswa !== (int)$byNis->id_siswa) $errors['nis'] = ['NIS dan NISN mengarah ke siswa berbeda.'];
            $existing = $byNisn ?: $byNis;
            [$payload, $validationErrors] = $this->profilePayload('siswa', $record, $existing);
            $errors = array_merge($errors, $validationErrors);
            if ($errors) { $report['invalid_count']++; $report['errors'][] = ['row' => $rowNo, 'nis' => $nis, 'nama' => (string)($record['nama'] ?? ''), 'messages' => $errors]; continue; }
            $seenNisn[$nisn] = true; $seenNis[$nis] = true; $valid[] = [$rowNo, $existing, $payload, $record['nama'] ?? $payload['nama']];
        }
        $report['valid_count'] = count($valid);
        if (!$dryRun && $valid) {
            $this->db->trans_begin();
            try {
                foreach ($valid as [$rowNo, $existing, $payload, $nama]) {
                    if ($existing) { $id = (int)$existing->id_siswa; $this->db->where('id_siswa', $id)->update('master_siswa', $payload); $action = 'updated'; $report['updated']++; }
                    else { $this->db->insert('master_siswa', $payload); $id = (int)$this->db->insert_id(); $action = 'created'; $report['created']++; }
                    $this->syncBookForStudent($id);
                    $this->identity_sync->syncAfterStudentSave($id, $existing);
                    $report['processed'][] = ['row' => $rowNo, 'id_siswa' => $id, 'nama' => $nama, 'action' => $action];
                }
                if ($this->db->trans_status() === FALSE) throw new RuntimeException('Transaksi database gagal.');
                $this->db->trans_commit();
            } catch (Throwable $e) {
                $this->db->trans_rollback();
                $this->sendError(500, 'IMPORT_FAILED', 'Import dibatalkan karena kesalahan database.');
            }
        }
        $this->sendSuccess($report, $dryRun ? 'Pratinjau import selesai. Tidak ada data yang disimpan.' : 'Import siswa selesai dengan laporan validasi per baris.');
    }

    public function smartImportPreview()
    {
        $this->writePermission();
        $entity = strtolower(trim((string)$this->input->post('entity_type', true)) ?: 'siswa');
        $source = strtolower(trim((string)$this->input->post('source_mode', true)) ?: 'dapodik');
        if (!in_array($entity, ['siswa', 'guru'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Tipe import harus siswa atau guru.');
        if (!in_array($source, ['dapodik', 'emis', 'custom', 'nos_template'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Mode sumber tidak valid.');
        try { $preview = $this->smart_import->previewFile($_FILES['file'] ?? [], $entity, $source); }
        catch (Throwable $e) { $this->sendError(422, 'INVALID_FILE', $e->getMessage()); }
        $this->sendSuccess($preview, 'Header berkas dan saran pemetaan kolom berhasil dimuat.');
    }

    public function smartImportRun()
    {
        $this->writePermission();
        $this->ensureFaseAMasterSchema();
        $entity = strtolower(trim((string)$this->input->post('entity_type', true)) ?: 'siswa');
        $source = strtolower(trim((string)$this->input->post('source_mode', true)) ?: 'dapodik');
        if (!in_array($entity, ['siswa', 'guru'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Tipe import harus siswa atau guru.');
        if (!in_array($source, ['dapodik', 'emis', 'custom', 'nos_template'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Mode sumber tidak valid.');
        $mappingInput = $this->input->post('mapping', false);
        $mapping = is_array($mappingInput) ? $mappingInput : (json_decode((string)$mappingInput, true) ?: []);
        try { $prepared = $this->smart_import->prepareFile($_FILES['file'] ?? [], $entity, $source, $mapping); }
        catch (Throwable $e) { $this->sendError(422, 'INVALID_FILE', $e->getMessage()); }
        $dryRun = $this->truthy($this->input->post('dry_run'));
        $autoRombel = $this->truthy($this->input->post('auto_create_rombel'));
        $autoAccounts = $this->truthy($this->input->post('auto_generate_accounts'));
        $allowUnverifiedRaw = $this->input->post('allow_unverified_identity');
        $allowUnverified = $allowUnverifiedRaw === null ? true : $this->truthy($allowUnverifiedRaw);
        $this->importClassesCreated = 0;
        $report = ['dry_run' => $dryRun, 'entity_type' => $entity, 'source_mode' => $source, 'mapping' => $prepared['mapping'], 'total_rows' => count($prepared['records']), 'valid_count' => 0, 'invalid_count' => 0, 'created' => 0, 'updated' => 0, 'classes_created' => 0, 'accounts' => [], 'errors' => [], 'warnings' => [], 'processed' => [], 'normalized_preview' => []];
        $valid = []; $seen = []; $classNames = [];
        foreach ($prepared['records'] as $record) {
            $rowNo = $record['row']; $values = $record['values']; $errors = $record['warnings'];
            if ($entity === 'siswa') {
                $rawNisnVal = trim((string)($values['nisn'] ?? ''));
                $isSyntheticVal = ($rawNisnVal !== '' && (stripos($rawNisnVal, 'TMP') === 0 || preg_match('/^09\d{8}$/', $rawNisnVal)));
                $nisn = $isSyntheticVal ? '' : (preg_replace('/\D/', '', $rawNisnVal) ?? '');
                $nis = trim((string)($values['nis'] ?? ''));
                $nik = trim((string)($values['nik'] ?? ''));
                if ($nisn !== '' && isset($seen['nisn'][$nisn])) $errors['nisn'] = ['NISN duplikat dalam berkas.'];
                if ($nis !== '' && isset($seen['nis'][$nis])) $errors['nis'] = ['NIS duplikat dalam berkas.'];
                if ($nik !== '' && isset($seen['nik'][$nik])) $errors['nik'] = ['NIK duplikat dalam berkas.'];
                $nisnPadded = ($nisn !== '' && preg_match('/^\d{1,10}$/', $nisn)) ? str_pad($nisn, 10, '0', STR_PAD_LEFT) : $nisn;
                $byNisn = $nisn !== ''
                    ? $this->db->group_start()->where('nisn', $nisnPadded)->or_where('nisn', $nisn)->group_end()->get('master_siswa')->row()
                    : null;
                $byNis = $nis !== '' ? $this->db->get_where('master_siswa', ['nis' => $nis])->row() : null;
                if ($byNisn && $byNis && (int)$byNisn->id_siswa !== (int)$byNis->id_siswa) $errors['nis'] = ['NIS dan NISN mengarah ke siswa berbeda.'];
                $existing = $byNisn ?: $byNis;
                if ($nisn !== '') $seen['nisn'][$nisn] = true;
                if ($nis !== '') $seen['nis'][$nis] = true;
                if ($nik !== '') $seen['nik'][$nik] = true;
                $rombel = trim((string)($values['rombel'] ?? ''));
                if ($autoRombel && $rombel !== '') $classNames[strtolower($rombel)] = $rombel;
            } else {
                $nip = trim((string)($values['nip'] ?? '')); $nuptk = trim((string)($values['nuptk'] ?? ''));
                if ($nip !== '' && isset($seen['nip'][$nip])) $errors['nip'] = ['NIP duplikat dalam berkas.'];
                if ($nuptk !== '' && isset($seen['nuptk'][$nuptk])) $errors['nuptk'] = ['NUPTK duplikat dalam berkas.'];
                $existing = $nip !== '' ? $this->db->get_where('master_guru', ['nip' => $nip])->row() : null;
                if (!$existing && $nuptk !== '') $existing = $this->db->get_where('master_guru', ['nuptk' => $nuptk])->row();
                if ($nip !== '') $seen['nip'][$nip] = true;
                if ($nuptk !== '') $seen['nuptk'][$nuptk] = true;
            }
            [$payload, $validationErrors] = $this->profilePayload($entity, $values, $existing ?? null, $allowUnverified);
            if ($entity === 'siswa') {
                $stdVal = $this->student_standards->validateStandardValues($values, $source);
                $validationErrors = array_merge($validationErrors, $stdVal['errors']);
                if (!empty($stdVal['warnings'])) {
                    $report['warnings'][] = ['row' => $rowNo, 'nama' => (string)($values['nama'] ?? ''), 'messages' => $stdVal['warnings']];
                }
            }
            $errors = array_merge($errors, $validationErrors);
            if ($errors) { $report['invalid_count']++; $report['errors'][] = ['row' => $rowNo, 'nama' => (string)($values['nama'] ?? $values['nama_guru'] ?? ''), 'messages' => $errors]; continue; }
            if ($entity === 'siswa' && isset($payload['identity_verified']) && (int)$payload['identity_verified'] === 0) {
                $report['warnings'][] = ['row' => $rowNo, 'nama' => (string)($payload['nama'] ?? ''), 'note' => (string)($payload['identity_note'] ?? 'Identitas belum terverifikasi')];
            }
            $valid[] = ['row' => $rowNo, 'existing' => $existing ?? null, 'payload' => $payload, 'values' => $values, 'unmapped' => $record['unmapped'] ?? []];
            if (count($report['normalized_preview']) < 10) $report['normalized_preview'][] = ['row' => $rowNo, 'values' => $values];
        }
        $report['valid_count'] = count($valid);
        $report['would_create_classes'] = $autoRombel ? array_values($classNames) : [];
        if (!$dryRun && $valid) {
            if ($entity === 'siswa' && function_exists('saas_can_add_siswa')) {
                $newCount = count(array_filter($valid, static function ($entry) { return empty($entry['existing']); }));
                if ($newCount > 0) {
                    $quota = saas_can_add_siswa($this->activeStudentCount(), $newCount);
                    if (empty($quota['allowed'])) {
                        $this->sendError(403, 'TENANT_QUOTA_EXCEEDED', $quota['message'] ?: 'Kuota maksimal siswa paket sekolah telah tercapai.');
                    }
                    if (!empty($quota['soft_warning'])) {
                        $report['warnings'][] = ['row' => 0, 'nama' => 'Kuota Paket', 'note' => (string)$quota['message']];
                    }
                }
            }
            $this->db->trans_begin();
            try {
                foreach ($valid as $entry) {
                    $existing = $entry['existing']; $payload = $entry['payload'];
                    if ($entity === 'siswa') {
                        if ($existing) { $id = (int)$existing->id_siswa; $this->db->where('id_siswa', $id)->update('master_siswa', $payload); $action = 'updated'; $report['updated']++; }
                        else { $this->db->insert('master_siswa', $payload); $id = (int)$this->db->insert_id(); $action = 'created'; $report['created']++; }
                        $this->syncBookForStudent($id);
                        $this->identity_sync->syncAfterStudentSave($id, $existing);
                        $bookPayload = $this->student_standards->extractBukuIndukPayload($entry['values']);
                        if (!empty($bookPayload)) $this->db->where('id_siswa', $id)->update('buku_induk', $bookPayload);
                        $profilPayload = $this->student_standards->extractProfilStandarPayload($entry['values'], $entry['unmapped'] ?? [], $source);
                        if (!empty($profilPayload)) $this->student_standards->upsertProfilStandar($this->db, $id, $profilPayload);
                        $rombel = trim((string)($entry['values']['rombel'] ?? ''));
                        if ($autoRombel && $rombel !== '') { $classId = $this->findOrCreateImportClass($rombel); $this->placeImportedStudent($id, $classId); }
                        $report['processed'][] = ['row' => $entry['row'], 'id_siswa' => $id, 'nama' => $payload['nama'], 'action' => $action];
                    } else {
                        if ($existing) { $id = (int)$existing->id_guru; $this->db->where('id_guru', $id)->update('master_guru', $payload); $action = 'updated'; $report['updated']++; }
                        else { $this->db->insert('master_guru', $payload); $id = (int)$this->db->insert_id(); $action = 'created'; $report['created']++; }
                        $this->identity_sync->syncAfterTeacherSave($id, $existing);
                        $report['processed'][] = ['row' => $entry['row'], 'id_guru' => $id, 'nama' => $payload['nama_guru'], 'action' => $action];
                    }
                }
                if ($this->db->trans_status() === false) throw new RuntimeException('Transaksi import gagal.');
                $this->db->trans_commit();
                $this->audit_logger->log('smart_import_' . $entity, 'master_' . $entity, 'batch', ['source' => $source, 'created' => $report['created'], 'updated' => $report['updated'], 'total_rows' => $report['total_rows']]);
            } catch (Throwable $e) {
                $this->db->trans_rollback();
                $this->sendError(500, 'IMPORT_FAILED', 'Import dibatalkan karena kesalahan database.');
            }
            if ($autoAccounts) {
                foreach ($report['processed'] as $processed) {
                    if ($entity === 'siswa') {
                        $report['accounts'][] = $this->account_generation->generateStudent((int)$processed['id_siswa']);
                        foreach ($this->account_generation->generateParents((int)$processed['id_siswa']) as $account) $report['accounts'][] = $account;
                    } else $report['accounts'][] = $this->account_generation->generateTeacher((int)$processed['id_guru']);
                }
            }
        }
        $report['classes_created'] = $this->importClassesCreated;
        $this->sendSuccess($report, $dryRun ? 'Dry-run selesai. Tidak ada data yang disimpan.' : 'Smart import selesai.');
    }

    protected function findOrCreateImportClass(string $name): int
    {
        $name = mb_substr(trim($name), 0, 30);
        $p = $this->periode();
        $row = $this->db->get_where('master_kelas', ['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'nama_kelas' => $name])->row();
        if ($row) return (int)$row->id_kelas;
        $level = $this->db->select('id_level')->order_by('id_level')->limit(1)->get('level_kelas')->row();
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $name) ?: 'ROMBEL');
        $this->db->insert('master_kelas', ['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'nama_kelas' => $name, 'kode_kelas' => mb_substr($kode, 0, 20), 'level_id' => (int)($level->id_level ?? 1), 'guru_id' => null, 'set_siswa' => '1']);
        $this->importClassesCreated++;
        return (int)$this->db->insert_id();
    }

    protected function placeImportedStudent(int $studentId, int $classId): void
    {
        $p = $this->periode();
        $existing = $this->db->get_where('kelas_siswa', ['id_siswa' => $studentId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
        if ($existing) { $this->db->where('id_kelas_siswa', (int)$existing->id_kelas_siswa)->update('kelas_siswa', ['id_kelas' => $classId]); return; }
        $max = (int)$this->db->select('COALESCE(MAX(id_kelas_siswa),0) AS max_id')->get('kelas_siswa')->row()->max_id;
        $this->db->insert('kelas_siswa', ['id_kelas_siswa' => $max + 1, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_siswa' => $studentId, 'id_kelas' => $classId]);
    }

    public function siswaPindahRombel()
    {
        $user = $this->writePermission();
        $this->ensureFaseAMasterSchema();
        $in = $this->getJsonInput();
        $studentId = (int)($in['id_siswa'] ?? 0);
        $toClassId = (int)($in['to_kelas_id'] ?? 0);
        $alasan = mb_substr(trim((string)($in['alasan'] ?? 'Pindah rombel tengah semester')), 0, 255);
        if ($studentId <= 0 || $toClassId <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Siswa dan rombel tujuan wajib dipilih.');
        }
        $student = $this->db->get_where('master_siswa', ['id_siswa' => $studentId])->row();
        if (!$student) $this->sendError(404, 'NOT_FOUND', 'Siswa tidak ditemukan.');
        $p = $this->periode();
        $toClass = $this->db->get_where('master_kelas', ['id_kelas' => $toClassId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
        if (!$toClass) $this->sendError(404, 'NOT_FOUND', 'Rombel tujuan tidak ditemukan pada periode aktif.');

        $existing = $this->db->get_where('kelas_siswa', ['id_siswa' => $studentId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
        $fromClassId = $existing ? (int)$existing->id_kelas : null;

        $this->db->trans_begin();
        try {
            if ($existing) {
                $this->db->where('id_kelas_siswa', (int)$existing->id_kelas_siswa)->update('kelas_siswa', ['id_kelas' => $toClassId]);
            } else {
                $max = (int)$this->db->select('COALESCE(MAX(id_kelas_siswa),0) AS max_id')->get('kelas_siswa')->row()->max_id;
                $this->db->insert('kelas_siswa', ['id_kelas_siswa' => $max + 1, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_siswa' => $studentId, 'id_kelas' => $toClassId]);
            }
            // Preserve learning history across mid-semester rombel transfer
            foreach (['rm_nilai_tp', 'rm_nilai_akhir', 'rm_catatan_wali'] as $gradeTable) {
                if ($this->db->table_exists($gradeTable)) {
                    $this->db->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_siswa' => $studentId])
                        ->update($gradeTable, ['id_kelas' => $toClassId]);
                }
            }
            $this->db->insert('master_siswa_mutasi_log', [
                'id_siswa' => $studentId,
                'id_tp' => $p['id_tp'],
                'id_smt' => $p['id_smt'],
                'from_kelas_id' => $fromClassId,
                'to_kelas_id' => $toClassId,
                'mutasi_type' => 'pindah_rombel',
                'alasan' => $alasan,
                'created_by' => isset($user->id) ? (int)$user->id : null,
            ]);
            if ($this->db->trans_status() === false) throw new RuntimeException('Mutasi rombel gagal disimpan.');
            $this->db->trans_commit();
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            $this->sendError(500, 'TRANSFER_FAILED', 'Mutasi rombel gagal diproses.');
        }

        $this->sendSuccess([
            'id_siswa' => $studentId,
            'from_kelas_id' => $fromClassId,
            'to_kelas_id' => $toClassId,
            'preserved_grades' => true,
        ], 'Siswa berhasil dipindahkan ke rombel baru dengan riwayat nilai tetap terjaga.');
    }

    public function guruImport()
    {
        $_POST['entity_type'] = 'guru';
        $this->smartImportRun();
    }

    public function importTemplate()
    {
        $this->readPermission(true);
        $entity = strtolower((string)$this->input->get('type', true)) === 'guru' ? 'guru' : 'siswa';
        $format = strtolower((string)$this->input->get('format', true)) === 'csv' ? 'csv' : 'xlsx';
        $standard = strtolower(trim((string)$this->input->get('standard', true)) ?: 'nos');
        if (!in_array($standard, ['nos', 'dapodik', 'emis'], true)) $standard = 'nos';
        if ($entity === 'guru') {
            $headers = ['nama_guru', 'nip', 'nuptk', 'no_ktp', 'jenis_kelamin', 'tempat_lahir', 'tgl_lahir', 'agama', 'email', 'no_hp', 'alamat_jalan'];
            $example = ['Guru Contoh', '198001012010011001', '1234567890123456', '1234567890123456', 'L', 'Kota', '1980-01-01', 'Islam', 'guru@example.com', '081234567890', 'Alamat Guru'];
            $this->downloadSpreadsheet('Template_Smart_Import_Guru', $format, $headers, [$example]);
        }
        $spec = $this->student_standards->exportColumns($standard);
        $example = $this->student_standards->templateExampleRow($standard);
        $suffix = $standard === 'nos' ? 'Siswa' : ('Siswa_' . strtoupper($standard));
        $this->downloadSpreadsheet('Template_Smart_Import_' . $suffix, $format, $spec['headers'], [$example]);
    }

    public function standardsMatrix()
    {
        $this->readPermission(true);
        $this->sendSuccess([
            'standards' => Student_standards_service::STANDARDS_META,
            'codebooks' => Student_standards_service::CODEBOOKS,
            'matrix' => $this->student_standards->matrix(),
        ], 'Matriks pemetaan standar EMIS & Dapodik dimuat.');
    }

    protected function exportHeaders(): array
    {
        return ['nisn', 'nis', 'nama', 'jenis_kelamin', 'username', 'kelas_awal', 'tahun_masuk', 'tempat_lahir', 'tanggal_lahir', 'agama', 'hp', 'email', 'alamat', 'rt', 'rw', 'kelurahan', 'kecamatan', 'kabupaten', 'provinsi', 'kode_pos', 'nama_ayah', 'nohp_ayah', 'nama_ibu', 'nohp_ibu', 'nama_wali', 'nohp_wali', 'nik', 'warga_negara'];
    }

    public function siswaExport()
    {
        $this->readPermission(true);
        $format = strtolower((string)$this->input->get('format')) === 'xlsx' ? 'xlsx' : 'csv';
        $standard = strtolower(trim((string)$this->input->get('standard', true)) ?: 'nos');
        if (!in_array($standard, ['nos', 'dapodik', 'emis'], true)) $standard = 'nos';

        $spec = $this->student_standards->exportColumns($standard);
        $p = $this->periode();
        $hasProfil = $this->db->table_exists('master_siswa_profil_standar');

        $this->db->select('s.*, bi.jml_saudara_kandung, bi.penghasilan_ayah, bi.penghasilan_ibu, bi.penghasilan_wali, bi.hidup_meninggal_ayah, bi.hidup_meninggal_ibu, bi.no_ijazah_sebelumnya, mk.nama_kelas AS rombel')
            ->from('master_siswa s')
            ->join('buku_induk bi', 'bi.id_siswa = s.id_siswa', 'left')
            ->join('kelas_siswa ks', 'ks.id_siswa = s.id_siswa AND ks.id_tp = ' . (int)$p['id_tp'] . ' AND ks.id_smt = ' . (int)$p['id_smt'], 'left')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
        if ($hasProfil) {
            $this->db->select('ps.no_kk, ps.no_akta_lahir, ps.kewarganegaraan_negara, ps.kebutuhan_khusus, ps.dusun, ps.lintang, ps.bujur, ps.jenis_tinggal, ps.moda_transportasi, ps.telepon_rumah, ps.hobi, ps.cita_cita, ps.yang_membiayai, ps.kip_status, ps.kip_terima_fisik, ps.no_kip, ps.nama_kip, ps.penerima_kps_pkh, ps.no_kps_pkh, ps.no_kks, ps.layak_pip, ps.alasan_pip, ps.alasan_tolak_pip, ps.nik_ayah, ps.kebutuhan_khusus_ayah, ps.nik_ibu, ps.kebutuhan_khusus_ibu, ps.nik_wali, ps.penghasilan_ortu_gabungan, ps.tinggi_badan, ps.berat_badan, ps.lingkar_kepala, ps.jarak_km, ps.waktu_tempuh_jam, ps.waktu_tempuh_menit, ps.jenis_pendaftaran, ps.tanggal_masuk_sekolah, ps.kompetensi_keahlian, ps.npsn_sekolah_asal, ps.jenis_sekolah_asal, ps.status_sekolah_asal, ps.no_peserta_un, ps.no_skhun, ps.alasan_keluar, ps.tanggal_keluar');
            $this->db->join('master_siswa_profil_standar ps', 'ps.id_siswa = s.id_siswa', 'left');
        }
        $rows = $this->db->order_by('s.nama')->limit(10000)->get()->result_array();

        $values = [];
        foreach ($rows as $row) {
            $values[] = $this->student_standards->formatExportRow($row, $standard);
        }
        $filename = $standard === 'nos' ? 'Data_Master_Siswa' : ('Data_Master_Siswa_' . strtoupper($standard));
        $this->downloadSpreadsheet($filename, $format, $spec['headers'], $values);
    }

    public function siswaTemplate()
    {
        $this->readPermission(true);
        $standard = strtolower(trim((string)$this->input->get('standard', true)) ?: 'nos');
        if (!in_array($standard, ['nos', 'dapodik', 'emis'], true)) $standard = 'nos';
        $spec = $this->student_standards->exportColumns($standard);
        $example = $this->student_standards->templateExampleRow($standard);
        $filename = $standard === 'nos' ? 'Template_Import_Siswa' : ('Template_Import_Siswa_' . strtoupper($standard));
        $this->downloadSpreadsheet($filename, strtolower((string)$this->input->get('format')) === 'csv' ? 'csv' : 'xlsx', $spec['headers'], [$example]);
    }

    protected function downloadSpreadsheet(string $name, string $format, array $headers, array $rows): void
    {
        $this->output->set_status_header(200)->set_header('Cache-Control: no-store')->set_header('X-Content-Type-Options: nosniff');
        if ($format === 'xlsx') {
            $this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'utf-8')->set_header('Content-Disposition: attachment; filename="' . $name . '.xlsx"')->set_output($this->spreadsheet->xlsxBytes($headers, $rows))->_display();
        } else {
            $handle = fopen('php://temp', 'w+'); fwrite($handle, "\xEF\xBB\xBF"); fputcsv($handle, $headers);
            foreach ($rows as $row) fputcsv($handle, $row);
            rewind($handle); $content = stream_get_contents($handle); fclose($handle);
            $this->output->set_content_type('text/csv', 'utf-8')->set_header('Content-Disposition: attachment; filename="' . $name . '.csv"')->set_output($content)->_display();
        }
        exit;
    }
}
