<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Cbt_exception.php';
require_once __DIR__ . '/Cbt_authorization.php';
require_once __DIR__ . '/Cbt_files.php';
require_once __DIR__ . '/Elearning_html_sanitizer.php';
require_once __DIR__ . '/Master_siswa_spreadsheet.php';
require_once __DIR__ . '/SimpleXlsxWriter.php';

/** CBT setup, question banks, schedules, token and pre-generated participant packages. */
class Cbt_service
{
    protected $ci;
    protected $auth;
    protected $files;
    protected $sanitizer;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->cbt_auth;
        $this->files = $this->ci->cbt_files;
        $this->ci->load->library('Elearning_html_sanitizer', null, 'html_sanitizer');
        $this->sanitizer = $this->ci->html_sanitizer;
        $this->ensureSchema();
    }

    protected function ensureColumn(string $table, string $column, string $definition): void
    {
        $exists = $this->ci->db->query("SHOW COLUMNS FROM `{$table}` LIKE ?", [$column])->row();
        if (!$exists) $this->ci->db->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
    }

    protected function ensureIndex(string $table, string $name, string $columns, bool $unique = false): void
    {
        $exists = $this->ci->db->query("SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1", [$table, $name])->row();
        if (!$exists) $this->ci->db->query("ALTER TABLE `{$table}` ADD " . ($unique ? 'UNIQUE ' : '') . "KEY `{$name}` ({$columns})");
    }

    protected function ensureSchema(): void
    {
        $this->ensureColumn('cbt_durasi_siswa', 'tambahan_waktu_menit', 'INT NOT NULL DEFAULT 0');
        $this->ensureColumn('cbt_jadwal', 'exam_browser_required', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->ensureColumn('cbt_durasi_siswa', 'proktor_locked', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->ensureColumn('cbt_durasi_siswa', 'exam_browser_verified', 'TINYINT(1) NOT NULL DEFAULT 0');
        $indexes = [
            ['cbt_soal_siswa', 'idx_cbt_paket_jadwal_siswa', '`id_jadwal`,`id_siswa`'],
            ['cbt_soal_siswa', 'idx_cbt_paket_bank_soal', '`id_bank`,`id_soal`'],
            ['cbt_soal_siswa', 'idx_cbt_paket_siswa_soal', '`id_siswa`,`id_soal`'],
            ['log_ujian', 'idx_log_ujian_jadwal_siswa', '`id_jadwal`,`id_siswa`,`log_time`'],
            ['log_ujian', 'idx_log_ujian_jadwal_type', '`id_jadwal`,`log_type`'],
            ['cbt_nilai', 'idx_cbt_nilai_jadwal_siswa', '`id_jadwal`,`id_siswa`'],
            ['cbt_durasi_siswa', 'idx_cbt_durasi_jadwal_siswa', '`id_jadwal`,`id_siswa`'],
            ['cbt_soal', 'idx_cbt_soal_bank_jenis_no', '`bank_id`,`jenis`,`nomor_soal`'],
            ['cbt_pengawas', 'idx_cbt_pengawas_guru_jadwal', '`id_guru`,`id_jadwal`,`id_ruang`,`id_sesi`'],
            ['cbt_nomor_peserta', 'idx_cbt_nomor_periode_siswa', '`id_tp`,`id_smt`,`id_siswa`'],
            ['cbt_sesi_siswa', 'idx_cbt_sesi_siswa_ruang', '`tp_id`,`smt_id`,`ruang_id`,`sesi_id`'],
            ['cbt_jadwal', 'idx_cbt_jadwal_periode_status', '`id_tp`,`id_smt`,`status`'],
        ];
        foreach ($indexes as [$table, $name, $columns]) $this->ensureIndex($table, $name, $columns);
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `cbt_proktor_audit` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `id_jadwal` INT NOT NULL, `id_siswa` INT NOT NULL,
            `aksi` VARCHAR(30) NOT NULL, `alasan` VARCHAR(255) NULL, `detail_json` TEXT NULL,
            `created_by` INT NOT NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_cpa_jadwal_siswa` (`id_jadwal`,`id_siswa`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `cbt_koreksi_audit` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `id_jadwal` INT NOT NULL, `id_siswa` INT NOT NULL,
            `id_soal_siswa` VARCHAR(15) NOT NULL, `nilai_lama` VARCHAR(10) NULL, `nilai_baru` VARCHAR(10) NOT NULL,
            `created_by` INT NOT NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_cka_jadwal_siswa` (`id_jadwal`,`id_siswa`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    protected function assertDb(bool $ok, string $message): void
    {
        if (!$ok) throw new Cbt_exception($message, 500, 'TRANSACTION_FAILED');
    }

    protected function transactional(callable $callback)
    {
        $this->ci->db->trans_begin();
        try {
            $result = $callback();
            if (!$this->ci->db->trans_status()) throw new Cbt_exception('Transaksi CBT gagal dibukukan.', 500, 'TRANSACTION_FAILED');
            $this->ci->db->trans_commit();
            return $result;
        } catch (Throwable $e) {
            $this->ci->db->trans_rollback();
            if ($e instanceof Cbt_exception) throw $e;
            log_message('error', 'CBT transaction: ' . $e->getMessage());
            throw new Cbt_exception('Transaksi CBT gagal dibukukan.', 500, 'TRANSACTION_FAILED');
        }
    }

    protected function cleanHtml($value): string
    {
        return $this->sanitizer->clean((string)$value);
    }

    protected function positiveInt($raw, string $label, int $min = 1): int
    {
        $value = (int)$raw;
        if ($value < $min) throw new Cbt_exception($label . ' tidak valid.');
        return $value;
    }

    protected function dateValue($raw, string $label): string
    {
        $value = trim((string)$raw);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}(?: \d{2}:\d{2}(?::\d{2})?)?$/', $value) || strlen($value) > 20) {
            throw new Cbt_exception('Format ' . $label . ' tidak valid.');
        }
        return $value;
    }

    protected function parseClasses($raw): array
    {
        if (is_array($raw)) $data = $raw;
        else {
            $data = @unserialize((string)$raw);
            if (!is_array($data)) $data = json_decode((string)$raw, true);
        }
        if (!is_array($data)) return [];
        $ids = [];
        foreach ($data as $item) {
            $id = is_array($item) ? (int)($item['kelas_id'] ?? $item['id_kelas'] ?? 0) : (int)$item;
            if ($id > 0) $ids[] = $id;
        }
        return array_values(array_unique($ids));
    }

    protected function storeClasses(array $classIds): string
    {
        $rows = [];
        foreach ($classIds as $id) {
            $class = $this->ci->db->select('id_kelas, nama_kelas')->from('master_kelas')->where('id_kelas', (int)$id)->get()->row();
            if ($class) $rows[] = ['kelas_id' => (int)$class->id_kelas, 'nama_kelas' => $class->nama_kelas];
        }
        return serialize($rows);
    }

    protected function visibleBankIds($user): ?array
    {
        if ($this->auth->globalManager($user)) return null;
        $guruId = $this->auth->guruId($user);
        if ($guruId <= 0) return [0];
        $rows = $this->ci->db->select('id_bank')->from('cbt_bank_soal')->where('bank_guru_id', $guruId)->get()->result();
        return array_map(static function ($row) { return (int)$row->id_bank; }, $rows);
    }

    protected function visibleScheduleIds($user): array
    {
        if ($this->auth->globalManager($user)) return [];
        $ids = [];
        $bankIds = $this->visibleBankIds($user) ?? [];
        if ($bankIds) {
            foreach ($this->ci->db->select('id_jadwal')->from('cbt_jadwal')->where_in('id_bank', $bankIds)->get()->result() as $row) $ids[] = (int)$row->id_jadwal;
        }
        $guruId = $this->auth->guruId($user);
        if ($guruId > 0) {
            foreach ($this->ci->db->select('id_jadwal')->from('cbt_pengawas')->where('id_guru', (string)$guruId)->get()->result() as $row) $ids[] = (int)$row->id_jadwal;
        }
        return array_values(array_unique($ids));
    }

    public function ownedScheduleIds($user): array
    {
        if ($this->auth->globalManager($user)) return [];
        $bankIds = $this->visibleBankIds($user) ?? [];
        if (!$bankIds) return [];
        return array_map(static function ($row) { return (int)$row->id_jadwal; },
            $this->ci->db->select('id_jadwal')->from('cbt_jadwal')->where_in('id_bank', $bankIds)->get()->result());
    }

    /* ---------------- Overview / options / token ---------------- */

    public function overview($user, int $page, int $perPage, string $search): array
    {
        $period = $this->auth->period();
        $bankIds = $this->visibleBankIds($user);
        $this->ci->db->from('cbt_bank_soal b')->join('master_mapel mm', 'mm.id_mapel = b.bank_mapel_id', 'left')->join('master_guru mg', 'mg.id_guru = b.bank_guru_id', 'left');
        if ($bankIds !== null) $this->ci->db->where_in('b.id_bank', $bankIds ?: [0]);
        if ($search !== '') $this->ci->db->group_start()->like('b.bank_kode', $search)->or_like('b.bank_nama', $search)->or_like('mm.nama_mapel', $search)->group_end();
        $totalBank = (int)$this->ci->db->count_all_results();
        $this->ci->db->select('b.id_bank, b.bank_kode, b.bank_nama, b.bank_level, b.jml_soal, b.jml_esai, b.status, b.status_soal, b.bank_guru_id, mm.nama_mapel, mg.nama_guru')->from('cbt_bank_soal b')->join('master_mapel mm', 'mm.id_mapel = b.bank_mapel_id', 'left')->join('master_guru mg', 'mg.id_guru = b.bank_guru_id', 'left');
        if ($bankIds !== null) $this->ci->db->where_in('b.id_bank', $bankIds ?: [0]);
        if ($search !== '') $this->ci->db->group_start()->like('b.bank_kode', $search)->or_like('b.bank_nama', $search)->or_like('mm.nama_mapel', $search)->group_end();
        $banks = $this->ci->db->order_by('b.id_bank', 'DESC')->limit($perPage, ($page - 1) * $perPage)->get()->result();
        $totalSoal = 0;
        if ($bankIds === null) $totalSoal = (int)$this->ci->db->count_all('cbt_soal');
        elseif ($bankIds) $totalSoal = (int)$this->ci->db->where_in('bank_id', $bankIds)->count_all_results('cbt_soal');
        $scheduleIds = $this->visibleScheduleIds($user);
        $this->ci->db->select('j.*, b.bank_kode, b.bank_nama, mm.nama_mapel')->from('cbt_jadwal j')->join('cbt_bank_soal b', 'b.id_bank = j.id_bank', 'left')->join('master_mapel mm', 'mm.id_mapel = b.bank_mapel_id', 'left')->order_by('j.id_jadwal', 'DESC')->limit(100);
        if (!$this->auth->globalManager($user)) $this->ci->db->where_in('j.id_jadwal', $scheduleIds ?: [0]);
        $schedules = $this->ci->db->get()->result();
        $token = $this->ci->db->order_by('id_token', 'DESC')->limit(1)->get('cbt_token')->row();
        $tokenVisible = $this->auth->globalManager($user);
        if (!$tokenVisible && ($guruId = $this->auth->guruId($user)) > 0) {
            $tokenVisible = (int)$this->ci->db->from('cbt_pengawas')->where('id_guru', (string)$guruId)->count_all_results() > 0;
        }
        return [
            'period' => $period,
            'stats' => [
                'total_bank' => $totalBank, 'total_soal' => $totalSoal,
                'jadwal_aktif' => count(array_filter($schedules, static function ($row) { return (int)$row->status === 1; })),
                'token_aktif' => $tokenVisible && $token ? $token->token : '-', 'token_updated' => $tokenVisible && $token ? $token->updated : null,
                'token_visible' => $tokenVisible,
            ],
            'bank_list' => $banks, 'jadwal_list' => $schedules,
            'can_manage' => $this->auth->globalManager($user), 'can_teach' => $this->ci->api_policy->can('cbt', 'teach', $user),
            'can_proktor' => $this->ci->api_policy->can('cbt', 'proktor', $user),
        ];
    }

    public function options($user): array
    {
        $period = $this->auth->period();
        $mapel = $this->ci->db->select('id_mapel, nama_mapel, kode')->from('master_mapel')->where('status', 1)->order_by('nama_mapel')->get()->result();
        $classes = $this->ci->db->select('id_kelas, nama_kelas, kode_kelas')->from('master_kelas')->where('id_tp', $period['id_tp'])->where('id_smt', $period['id_smt'])->order_by('nama_kelas')->get()->result();
        if (!$this->auth->globalManager($user)) {
            $allowedMapel = $this->auth->allowedMapelIds($user);
            $allowedClass = [];
            foreach ($this->auth->assignments($user) as $row) $allowedClass[] = (int)$row['id_kelas'];
            $mapel = array_values(array_filter($mapel, static function ($row) use ($allowedMapel) { return in_array((int)$row->id_mapel, $allowedMapel, true); }));
            $classes = array_values(array_filter($classes, static function ($row) use ($allowedClass) { return in_array((int)$row->id_kelas, $allowedClass, true); }));
        }
        return [
            'period' => $period, 'mapel' => $mapel, 'kelas' => $classes,
            'guru' => $this->ci->db->select('id_guru, nama_guru')->from('master_guru')->where('status_aktif', '1')->order_by('nama_guru')->get()->result(),
            'jenis' => $this->ci->db->order_by('id_jenis')->get('cbt_jenis')->result(),
            'ruang' => $this->ci->db->order_by('nama_ruang')->get('cbt_ruang')->result(),
            'sesi' => $this->ci->db->order_by('waktu_mulai')->get('cbt_sesi')->result(),
        ];
    }

    public function token(): array
    {
        $row = $this->ci->db->order_by('id_token', 'DESC')->limit(1)->get('cbt_token')->row();
        return $row ? (array)$row : ['token' => '-', 'auto' => 0, 'jarak' => 1, 'updated' => null];
    }

    public function refreshToken(): array
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $token = '';
        for ($i = 0; $i < 6; $i++) $token .= $chars[random_int(0, strlen($chars) - 1)];
        $now = date('Y-m-d H:i:s'); $row = $this->ci->db->order_by('id_token', 'DESC')->limit(1)->get('cbt_token')->row();
        if ($row) $this->assertDb((bool)$this->ci->db->where('id_token', $row->id_token)->update('cbt_token', ['token' => $token, 'updated' => $now]), 'Token gagal diperbarui.');
        else $this->assertDb((bool)$this->ci->db->insert('cbt_token', ['token' => $token, 'auto' => 0, 'jarak' => 1, 'updated' => $now]), 'Token gagal dibuat.');
        return ['token' => $token, 'updated' => $now];
    }

    public function saveTokenSettings(array $input): array
    {
        $row = $this->ci->db->order_by('id_token', 'DESC')->limit(1)->get('cbt_token')->row();
        $payload = ['auto' => !empty($input['auto']) ? 1 : 0, 'jarak' => max(1, min(1440, (int)($input['jarak'] ?? 1)))];
        if ($row) $this->assertDb((bool)$this->ci->db->where('id_token', $row->id_token)->update('cbt_token', $payload), 'Pengaturan token gagal disimpan.');
        else $this->assertDb((bool)$this->ci->db->insert('cbt_token', array_merge($payload, ['token' => '------', 'updated' => date('Y-m-d H:i:s')])), 'Pengaturan token gagal disimpan.');
        return $this->token();
    }

    /* ---------------- Global master CRUD ---------------- */

    public function saveMaster(string $type, array $input): array
    {
        $definitions = [
            'jenis' => ['table' => 'cbt_jenis', 'id' => 'id_jenis', 'fields' => ['nama_jenis', 'kode_jenis'], 'required' => ['nama_jenis', 'kode_jenis']],
            'ruang' => ['table' => 'cbt_ruang', 'id' => 'id_ruang', 'fields' => ['nama_ruang', 'kode_ruang'], 'required' => ['nama_ruang', 'kode_ruang']],
            'sesi' => ['table' => 'cbt_sesi', 'id' => 'id_sesi', 'fields' => ['nama_sesi', 'kode_sesi', 'waktu_mulai', 'waktu_akhir', 'aktif'], 'required' => ['nama_sesi', 'kode_sesi', 'waktu_mulai', 'waktu_akhir']],
        ];
        if (!isset($definitions[$type])) throw new Cbt_exception('Master CBT tidak valid.');
        $d = $definitions[$type]; $id = (int)($input['id'] ?? 0); $payload = [];
        foreach ($d['fields'] as $field) {
            $value = $field === 'aktif' ? (!empty($input[$field]) ? 1 : 0) : trim((string)($input[$field] ?? ''));
            if (in_array($field, $d['required'], true) && $value === '') throw new Cbt_exception(ucfirst(str_replace('_', ' ', $field)) . ' wajib diisi.');
            $maxLength = $field === 'nama_jenis' || $field === 'nama_ruang' || $field === 'nama_sesi' ? 50 : ($field === 'waktu_mulai' || $field === 'waktu_akhir' ? 8 : 10);
            if (strlen((string)$value) > $maxLength) throw new Cbt_exception(ucfirst(str_replace('_', ' ', $field)) . ' terlalu panjang.');
            $payload[$field] = $value;
        }
        if ($type === 'sesi') {
            foreach (['waktu_mulai', 'waktu_akhir'] as $field) if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $payload[$field])) throw new Cbt_exception('Format waktu sesi tidak valid.');
            if ($payload['waktu_akhir'] <= $payload['waktu_mulai']) throw new Cbt_exception('Waktu akhir harus setelah waktu mulai.');
        }
        $codeField = 'kode_' . $type;
        if (isset($payload[$codeField])) {
            $duplicate = $this->ci->db->from($d['table'])->where($codeField, $payload[$codeField]);
            if ($id > 0) $duplicate->where($d['id'] . ' !=', $id);
            if ($duplicate->get()->row()) throw new Cbt_exception('Kode ' . $type . ' sudah digunakan.', 409, 'DUPLICATE');
        }
        return $this->transactional(function () use ($d, $id, $payload) {
            if ($id > 0) {
                if (!$this->ci->db->get_where($d['table'], [$d['id'] => $id])->row()) throw new Cbt_exception('Data master tidak ditemukan.', 404, 'NOT_FOUND');
                $this->assertDb((bool)$this->ci->db->where($d['id'], $id)->update($d['table'], $payload), 'Data master gagal diperbarui.');
            } else {
                $this->assertDb((bool)$this->ci->db->insert($d['table'], $payload), 'Data master gagal disimpan.');
                $id = (int)$this->ci->db->insert_id();
            }
            return ['id' => $id];
        });
    }

    public function deleteMaster(string $type, int $id): void
    {
        $tables = ['jenis' => ['cbt_jenis', 'id_jenis'], 'ruang' => ['cbt_ruang', 'id_ruang'], 'sesi' => ['cbt_sesi', 'id_sesi']];
        if (!isset($tables[$type])) throw new Cbt_exception('Master CBT tidak valid.');
        [$table, $key] = $tables[$type];
        $this->transactional(function () use ($table, $key, $id, $type) {
            if (!$this->ci->db->get_where($table, [$key => $id])->row()) throw new Cbt_exception('Data master tidak ditemukan.', 404, 'NOT_FOUND');
            $column = $type === 'jenis' ? 'id_jenis' : ($type === 'ruang' ? 'ruang_id' : 'sesi_id');
            $referenceTables = $type === 'jenis' ? ['cbt_jadwal' => $column] : ['cbt_sesi_siswa' => $column, 'cbt_pengawas' => ($type === 'ruang' ? 'id_ruang' : 'id_sesi'), 'cbt_kelas_ruang' => ($type === 'ruang' ? 'id_ruang' : 'id_sesi')];
            foreach ($referenceTables as $referenceTable => $referenceColumn) {
                if ((int)$this->ci->db->from($referenceTable)->where($referenceColumn, $id)->count_all_results() > 0) throw new Cbt_exception('Data master masih digunakan.', 409, 'REFERENCED');
            }
            $this->assertDb((bool)$this->ci->db->where($key, $id)->delete($table), 'Data master gagal dihapus.');
        });
    }

    /* ---------------- Participant numbers, room/session and proctors ---------------- */

    public function participants(array $filters): array
    {
        $period = $this->auth->period();
        $this->ci->db->select('ms.id_siswa, ms.nis, ms.nama, mk.id_kelas, mk.nama_kelas, np.id_nomor, np.nomor_peserta, ss.ruang_id, ss.sesi_id, r.nama_ruang, s.nama_sesi')
            ->from('master_siswa ms')->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . (int)$period['id_tp'] . ' AND ks.id_smt = ' . (int)$period['id_smt'], 'left')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->join('cbt_nomor_peserta np', 'np.id_siswa = ms.id_siswa AND np.id_tp = ' . (int)$period['id_tp'] . ' AND np.id_smt = ' . (int)$period['id_smt'], 'left')
            ->join('cbt_sesi_siswa ss', 'ss.siswa_id = ms.id_siswa AND ss.tp_id = ' . (int)$period['id_tp'] . ' AND ss.smt_id = ' . (int)$period['id_smt'], 'left')
            ->join('cbt_ruang r', 'r.id_ruang = ss.ruang_id', 'left')->join('cbt_sesi s', 's.id_sesi = ss.sesi_id', 'left');
        foreach (['id_kelas', 'ruang_id', 'sesi_id'] as $key) if (!empty($filters[$key])) $this->ci->db->where($key === 'id_kelas' ? 'ks.id_kelas' : 'ss.' . $key, (int)$filters[$key]);
        if (!empty($filters['q'])) { $q = trim((string)$filters['q']); $this->ci->db->group_start()->like('ms.nama', $q)->or_like('ms.nis', $q)->or_like('np.nomor_peserta', $q)->group_end(); }
        return $this->ci->db->order_by('mk.nama_kelas')->order_by('ms.nama')->limit(1000)->get()->result();
    }

    public function saveParticipantNumber(array $input): array
    {
        $period = $this->auth->period(); $studentId = $this->positiveInt($input['id_siswa'] ?? 0, 'Siswa'); $number = trim((string)($input['nomor_peserta'] ?? ''));
        if ($number === '' || strlen($number) > 20) throw new Cbt_exception('Nomor peserta wajib diisi, maksimal 20 karakter.');
        if (!$this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row()) throw new Cbt_exception('Siswa tidak ditemukan.', 404, 'NOT_FOUND');
        $duplicate = $this->ci->db->from('cbt_nomor_peserta')->where('nomor_peserta', $number)->where('id_tp', $period['id_tp'])->where('id_smt', $period['id_smt'])->where('id_siswa !=', $studentId)->get()->row();
        if ($duplicate) throw new Cbt_exception('Nomor peserta sudah digunakan.', 409, 'DUPLICATE');
        return $this->transactional(function () use ($studentId, $number, $period) {
            $row = $this->ci->db->get_where('cbt_nomor_peserta', ['id_siswa' => $studentId, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
            if ($row) $this->assertDb((bool)$this->ci->db->where('id_nomor', $row->id_nomor)->update('cbt_nomor_peserta', ['nomor_peserta' => $number]), 'Nomor peserta gagal diperbarui.');
            else {
                $nextId = (int)$this->ci->db->select_max('id_nomor')->get('cbt_nomor_peserta')->row()->id_nomor + 1;
                $this->assertDb((bool)$this->ci->db->insert('cbt_nomor_peserta', ['id_nomor' => $nextId, 'id_siswa' => $studentId, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'nomor_peserta' => $number]), 'Nomor peserta gagal disimpan.');
            }
            return ['id_siswa' => $studentId, 'nomor_peserta' => $number];
        });
    }

    public function generateParticipantNumbers(array $input): array
    {
        $period = $this->auth->period(); $classId = (int)($input['id_kelas'] ?? 0); $prefix = strtoupper(trim((string)($input['prefix'] ?? 'P'))) ?: 'P';
        $prefix = preg_replace('/[^A-Z0-9]/', '', $prefix) ?: 'P';
        return $this->transactional(function () use ($period, $classId, $prefix) {
            $this->ci->db->select('ms.id_siswa')->from('master_siswa ms')->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . (int)$period['id_tp'] . ' AND ks.id_smt = ' . (int)$period['id_smt'], 'inner');
            if ($classId > 0) $this->ci->db->where('ks.id_kelas', $classId);
            $students = $this->ci->db->order_by('ms.id_siswa')->get()->result(); $created = 0; $skipped = 0; $sequence = 1;
            $nextId = (int)$this->ci->db->select_max('id_nomor')->get('cbt_nomor_peserta')->row()->id_nomor + 1;
            foreach ($students as $student) {
                $exists = $this->ci->db->get_where('cbt_nomor_peserta', ['id_siswa' => (int)$student->id_siswa, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
                if ($exists) { $skipped++; continue; }
                do { $number = $prefix . str_pad((string)$sequence++, 4, '0', STR_PAD_LEFT); $used = $this->ci->db->from('cbt_nomor_peserta')->where('nomor_peserta', $number)->where('id_tp', $period['id_tp'])->where('id_smt', $period['id_smt'])->count_all_results(); } while ($used > 0);
                $this->assertDb((bool)$this->ci->db->insert('cbt_nomor_peserta', ['id_nomor' => $nextId++, 'id_siswa' => (int)$student->id_siswa, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'nomor_peserta' => $number]), 'Nomor peserta gagal dibuat.');
                $created++;
            }
            return ['created' => $created, 'skipped' => $skipped];
        });
    }

    public function saveSessionStudent(array $input): array
    {
        $period = $this->auth->period(); $studentId = $this->positiveInt($input['siswa_id'] ?? 0, 'Siswa'); $roomId = $this->positiveInt($input['ruang_id'] ?? 0, 'Ruang'); $sessionId = $this->positiveInt($input['sesi_id'] ?? 0, 'Sesi'); $classId = (int)($input['kelas_id'] ?? 0);
        $member = $this->ci->db->get_where('kelas_siswa', ['id_siswa' => $studentId, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
        if (!$member) throw new Cbt_exception('Siswa tidak aktif pada periode ini.', 404, 'NOT_FOUND');
        if (!$this->ci->db->get_where('cbt_ruang', ['id_ruang' => $roomId])->row() || !$this->ci->db->get_where('cbt_sesi', ['id_sesi' => $sessionId])->row()) throw new Cbt_exception('Ruang/sesi tidak valid.', 404, 'NOT_FOUND');
        $payload = ['siswa_id' => $studentId, 'kelas_id' => $classId ?: (int)$member->id_kelas, 'ruang_id' => $roomId, 'sesi_id' => $sessionId, 'tp_id' => $period['id_tp'], 'smt_id' => $period['id_smt']];
        return $this->transactional(function () use ($studentId, $payload) {
            $exists = $this->ci->db->get_where('cbt_sesi_siswa', ['siswa_id' => $studentId])->row();
            if ($exists) $this->assertDb((bool)$this->ci->db->where('siswa_id', $studentId)->update('cbt_sesi_siswa', $payload), 'Penempatan siswa gagal diperbarui.');
            else $this->assertDb((bool)$this->ci->db->insert('cbt_sesi_siswa', $payload), 'Penempatan siswa gagal disimpan.');
            return $payload;
        });
    }

    public function generateSessionStudents(array $input): array
    {
        $period = $this->auth->period(); $classId = $this->positiveInt($input['id_kelas'] ?? 0, 'Kelas'); $roomId = $this->positiveInt($input['ruang_id'] ?? 0, 'Ruang'); $sessionId = $this->positiveInt($input['sesi_id'] ?? 0, 'Sesi');
        if (!$this->ci->db->get_where('cbt_ruang', ['id_ruang' => $roomId])->row() || !$this->ci->db->get_where('cbt_sesi', ['id_sesi' => $sessionId])->row()) throw new Cbt_exception('Ruang/sesi tidak valid.', 404, 'NOT_FOUND');
        return $this->transactional(function () use ($period, $classId, $roomId, $sessionId) {
            $students = $this->ci->db->select('id_siswa')->from('kelas_siswa')->where('id_kelas', $classId)->where('id_tp', $period['id_tp'])->where('id_smt', $period['id_smt'])->order_by('id_siswa')->get()->result(); $count = 0;
            foreach ($students as $student) {
                $payload = ['siswa_id' => (int)$student->id_siswa, 'kelas_id' => $classId, 'ruang_id' => $roomId, 'sesi_id' => $sessionId, 'tp_id' => $period['id_tp'], 'smt_id' => $period['id_smt']];
                $this->assertDb((bool)$this->ci->db->query('INSERT INTO cbt_sesi_siswa (siswa_id,kelas_id,ruang_id,sesi_id,tp_id,smt_id) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE kelas_id=VALUES(kelas_id),ruang_id=VALUES(ruang_id),sesi_id=VALUES(sesi_id),tp_id=VALUES(tp_id),smt_id=VALUES(smt_id)', array_values($payload)), 'Penempatan massal gagal.');
                $count++;
            }
            return ['processed' => $count];
        });
    }

    public function saveProctor(array $input): array
    {
        $period = $this->auth->period(); $scheduleId = $this->positiveInt($input['id_jadwal'] ?? 0, 'Jadwal'); $roomId = $this->positiveInt($input['id_ruang'] ?? 0, 'Ruang'); $sessionId = $this->positiveInt($input['id_sesi'] ?? 0, 'Sesi'); $guruId = $this->positiveInt($input['id_guru'] ?? 0, 'Guru');
        $this->auth->schedule($scheduleId);
        if (!$this->ci->db->get_where('cbt_ruang', ['id_ruang' => $roomId])->row() || !$this->ci->db->get_where('cbt_sesi', ['id_sesi' => $sessionId])->row() || !$this->ci->db->get_where('master_guru', ['id_guru' => $guruId])->row()) throw new Cbt_exception('Data pengawas/ruang/sesi tidak valid.', 404, 'NOT_FOUND');
        $id = trim((string)($input['id_pengawas'] ?? ''));
        if (strlen($id) > 50) throw new Cbt_exception('ID pengawas terlalu panjang.');
        $id = $id ?: ('PGW-' . strtoupper(bin2hex(random_bytes(8))));
        $payload = ['id_pengawas' => $id, 'id_jadwal' => (string)$scheduleId, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_ruang' => (string)$roomId, 'id_sesi' => (string)$sessionId, 'id_guru' => (string)$guruId];
        return $this->transactional(function () use ($id, $payload) {
            $exists = $this->ci->db->get_where('cbt_pengawas', ['id_pengawas' => $id])->row();
            if ($exists) $this->assertDb((bool)$this->ci->db->where('id_pengawas', $id)->update('cbt_pengawas', $payload), 'Pengawas gagal diperbarui.');
            else $this->assertDb((bool)$this->ci->db->insert('cbt_pengawas', $payload), 'Pengawas gagal disimpan.');
            return $payload;
        });
    }

    public function deleteProctor(string $id): void
    {
        $this->transactional(function () use ($id) {
            if (!$this->ci->db->get_where('cbt_pengawas', ['id_pengawas' => $id])->row()) throw new Cbt_exception('Pengawas tidak ditemukan.', 404, 'NOT_FOUND');
            $this->assertDb((bool)$this->ci->db->where('id_pengawas', $id)->delete('cbt_pengawas'), 'Pengawas gagal dihapus.');
        });
    }

    /* ---------------- Banks and questions ---------------- */

    public function bankCount($user, string $search = ''): int
    {
        $bankIds = $this->visibleBankIds($user);
        $this->ci->db->from('cbt_bank_soal b')->join('master_mapel mm', 'mm.id_mapel = b.bank_mapel_id', 'left');
        if ($bankIds !== null) $this->ci->db->where_in('b.id_bank', $bankIds ?: [0]);
        if ($search !== '') $this->ci->db->group_start()->like('b.bank_kode', $search)->or_like('b.bank_nama', $search)->or_like('mm.nama_mapel', $search)->group_end();
        return (int)$this->ci->db->count_all_results();
    }

    public function proctors($user, int $scheduleId): array
    {
        if (!$this->auth->canViewSchedule($user, $scheduleId)) throw new Cbt_exception('Anda tidak memiliki akses ke pengawas jadwal ini.', 403, 'FORBIDDEN');
        $this->ci->db->select('p.*, g.nama_guru, r.nama_ruang, s.nama_sesi')->from('cbt_pengawas p')
            ->join('master_guru g', 'g.id_guru = p.id_guru', 'left')->join('cbt_ruang r', 'r.id_ruang = p.id_ruang', 'left')
            ->join('cbt_sesi s', 's.id_sesi = p.id_sesi', 'left')->where('p.id_jadwal', (string)$scheduleId)->order_by('r.nama_ruang')->order_by('s.waktu_mulai');
        $rows = $this->ci->db->get()->result();
        if (!$this->auth->globalManager($user) && !$this->auth->ownsSchedule($user, $scheduleId)) {
            $allowed = [];
            foreach ($this->auth->proctorAssignments($scheduleId, $this->auth->guruId($user)) as $assignment) $allowed[(int)$assignment->id_ruang . ':' . (int)$assignment->id_sesi] = true;
            $rows = array_values(array_filter($rows, static function ($row) use ($allowed) { return !empty($allowed[(int)$row->id_ruang . ':' . (int)$row->id_sesi]); }));
        }
        return $rows;
    }

    public function banks($user, string $search = ''): array
    {
        $bankIds = $this->visibleBankIds($user);
        $hasTpLink = $this->ci->db->field_exists('id_rm_tp', 'cbt_bank_soal') && $this->ci->db->table_exists('rm_tp');
        $select = 'b.*, mm.nama_mapel, mg.nama_guru' . ($hasTpLink ? ', tp.kode_tp, tp.deskripsi_tp' : '');
        $this->ci->db->select($select)->from('cbt_bank_soal b')
            ->join('master_mapel mm', 'mm.id_mapel = b.bank_mapel_id', 'left')
            ->join('master_guru mg', 'mg.id_guru = b.bank_guru_id', 'left');
        if ($hasTpLink) {
            $this->ci->db->join('rm_tp tp', 'tp.id = b.id_rm_tp', 'left');
        }
        if ($bankIds !== null) $this->ci->db->where_in('b.id_bank', $bankIds ?: [0]);
        if ($search !== '') $this->ci->db->group_start()->like('b.bank_kode', $search)->or_like('b.bank_nama', $search)->or_like('mm.nama_mapel', $search)->group_end();
        $rows = $this->ci->db->order_by('b.id_bank', 'DESC')->limit(500)->get()->result();
        foreach ($rows as $row) {
            $row->class_ids = $this->parseClasses($row->bank_kelas);
            $classes = @unserialize((string)$row->bank_kelas);
            $row->class_names = is_array($classes) ? array_values(array_filter(array_map(static function ($item) { return is_array($item) ? (string)($item['nama_kelas'] ?? '') : ''; }, $classes))) : [];
            if (!property_exists($row, 'id_rm_tp')) $row->id_rm_tp = null;
            if (!property_exists($row, 'kode_tp')) $row->kode_tp = null;
            if (!property_exists($row, 'deskripsi_tp')) $row->deskripsi_tp = null;
        }
        return $rows;
    }

    public function saveBank($user, array $input): array
    {
        $period = $this->auth->period(); $id = (int)($input['id'] ?? 0); $code = strtoupper(trim((string)($input['bank_kode'] ?? ''))); $name = trim((string)($input['bank_nama'] ?? '')); $mapelId = $this->positiveInt($input['bank_mapel_id'] ?? 0, 'Mapel');
        $classIds = array_values(array_filter(array_map('intval', (array)($input['bank_kelas'] ?? [])), static function ($value) { return $value > 0; }));
        if ($code === '' || strlen($code) > 255 || $name === '' || strlen($name) > 250 || !$classIds) throw new Cbt_exception('Kode, nama, mapel, dan kelas bank soal wajib diisi dan tidak melebihi batas kolom.');
        if (!$this->ci->db->get_where('master_mapel', ['id_mapel' => $mapelId])->row()) throw new Cbt_exception('Mapel tidak ditemukan.', 404, 'NOT_FOUND');
        foreach ($classIds as $classId) if (!$this->ci->db->get_where('master_kelas', ['id_kelas' => $classId, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row()) throw new Cbt_exception('Kelas tidak ditemukan pada periode aktif.', 404, 'NOT_FOUND');
        $idRmTp = null;
        if (array_key_exists('id_rm_tp', $input) && $input['id_rm_tp'] !== null && $input['id_rm_tp'] !== '') {
            $parsedTp = (int)$input['id_rm_tp'];
            if ($parsedTp > 0) {
                $tpRow = $this->ci->db->table_exists('rm_tp')
                    ? $this->ci->db->get_where('rm_tp', [
                        'id' => $parsedTp,
                        'id_tp' => $period['id_tp'],
                        'id_smt' => $period['id_smt'],
                        'id_mapel' => $mapelId,
                    ])->row()
                    : null;
                if (!$tpRow) {
                    throw new Cbt_exception('Tujuan Pembelajaran (TP) tidak ditemukan untuk periode dan mapel ini.', 422, 'INVALID_TP');
                }
                $idRmTp = $parsedTp;
            }
        }
        if ($id > 0) {
            $this->auth->assertBankWrite($user, $id);
            $this->auth->assertMapelClass($user, $mapelId, $classIds);
            $oldBank = $this->auth->bank($id);
            $oldClasses = $this->parseClasses($oldBank->bank_kelas);
            $changed = (int)$oldBank->bank_mapel_id !== $mapelId || $oldClasses !== $classIds || (int)$oldBank->opsi !== max(3, min(5, (int)($input['opsi'] ?? $oldBank->opsi)));
            foreach (['pg', 'kompleks', 'jodohkan', 'isian', 'esai'] as $type) {
                $changed = $changed || (int)$oldBank->{'tampil_' . $type} !== max(0, (int)($input['tampil_' . $type] ?? $oldBank->{'tampil_' . $type}));
                $changed = $changed || (int)$oldBank->{'bobot_' . $type} !== max(0, (int)($input['bobot_' . $type] ?? $oldBank->{'bobot_' . $type}));
            }
            if ($changed && $this->ci->db->from('cbt_soal_siswa')->where('id_bank', $id)->count_all_results() > 0) throw new Cbt_exception('Struktur bank yang sudah digunakan peserta tidak dapat diubah.', 409, 'IN_USE');
        } else $this->auth->assertMapelClass($user, $mapelId, $classIds);
        $ownerId = $id > 0 ? (int)$this->auth->bank($id)->bank_guru_id : ($this->auth->globalManager($user) ? (int)($input['bank_guru_id'] ?? 0) : $this->auth->guruId($user));
        if ($ownerId > 0 && !$this->ci->db->get_where('master_guru', ['id_guru' => $ownerId])->row()) throw new Cbt_exception('Guru pemilik bank tidak valid.', 404, 'NOT_FOUND');
        $duplicate = $this->ci->db->from('cbt_bank_soal')->where('bank_kode', $code); if ($id > 0) $duplicate->where('id_bank !=', $id);
        if ($duplicate->get()->row()) throw new Cbt_exception('Kode bank sudah digunakan.', 409, 'DUPLICATE');
        $weights = [];
        foreach (['pg', 'kompleks', 'jodohkan', 'isian', 'esai'] as $type) {
            $target = max(0, min(500, (int)($input['tampil_' . $type] ?? 0))); $weight = max(0, min(99999, (int)($input['bobot_' . $type] ?? 0)));
            if ($target > 0 && $weight <= 0) throw new Cbt_exception('Bobot untuk jenis soal yang ditampilkan harus lebih dari 0.');
            $weights[$type] = [$target, $weight];
        }
        if (array_sum(array_column($weights, 0)) <= 0) throw new Cbt_exception('Minimal satu jenis soal harus ditampilkan.');
        $payload = [
            'bank_jenis_id' => max(0, (int)($input['bank_jenis_id'] ?? 0)), 'bank_kode' => $code, 'bank_level' => trim((string)($input['bank_level'] ?? '')),
            'bank_kelas' => $this->storeClasses($classIds), 'bank_mapel_id' => $mapelId, 'bank_jurusan_id' => max(0, (int)($input['bank_jurusan_id'] ?? 0)),
            'bank_guru_id' => $ownerId ?: null, 'bank_nama' => $name, 'kkm' => max(0, (int)($input['kkm'] ?? 0)),
            'opsi' => max(3, min(5, (int)($input['opsi'] ?? 5))), 'status' => !empty($input['status']) ? 1 : 0,
            'soal_agama' => trim((string)($input['soal_agama'] ?? '')), 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'],
            'deskripsi' => $this->cleanHtml($input['deskripsi'] ?? ''), 'status_soal' => !empty($input['status_soal']) ? 1 : 0,
        ];
        if ($this->ci->db->field_exists('id_rm_tp', 'cbt_bank_soal')) {
            $payload['id_rm_tp'] = $idRmTp;
        }
        foreach ($weights as $type => [$target, $weight]) { $payload['tampil_' . $type] = $target; $payload['bobot_' . $type] = $weight; }
        return $this->transactional(function () use ($id, $payload) {
            if ($id > 0) $this->assertDb((bool)$this->ci->db->where('id_bank', $id)->update('cbt_bank_soal', $payload), 'Bank soal gagal diperbarui.');
            else { $this->assertDb((bool)$this->ci->db->insert('cbt_bank_soal', $payload), 'Bank soal gagal disimpan.'); $id = (int)$this->ci->db->insert_id(); }
            $this->refreshBankCounts($id);
            return ['id' => $id];
        });
    }

    protected function refreshBankCounts(int $bankId): void
    {
        $counts = [];
        foreach ([1, 2, 3, 4, 5] as $type) $counts[$type] = (int)$this->ci->db->from('cbt_soal')->where('bank_id', $bankId)->where('jenis', $type)->count_all_results();
        $payload = ['jml_soal' => $counts[1], 'jml_kompleks' => $counts[2], 'jml_jodohkan' => $counts[3], 'jml_isian' => $counts[4], 'jml_esai' => $counts[5]];
        $bank = $this->auth->bank($bankId);
        $complete = true;
        foreach ([1 => 'pg', 2 => 'kompleks', 3 => 'jodohkan', 4 => 'isian', 5 => 'esai'] as $type => $key) if ((int)$bank->{'tampil_' . $key} > $counts[$type]) $complete = false;
        $payload['status_soal'] = $complete ? 1 : 0;
        $this->ci->db->where('id_bank', $bankId)->update('cbt_bank_soal', $payload);
    }

    public function deleteBank($user, int $bankId): void
    {
        $this->auth->assertBankWrite($user, $bankId);
        $this->transactional(function () use ($bankId) { $this->assertDb((bool)$this->ci->db->where('id_bank', $bankId)->update('cbt_bank_soal', ['status' => 0]), 'Bank soal gagal dinonaktifkan.'); });
    }

    public function questions(int $bankId): array
    {
        $rows = $this->ci->db->where('bank_id', $bankId)->order_by('jenis')->order_by('nomor_soal')->get('cbt_soal')->result();
        foreach ($rows as $row) { $row->soal = $this->cleanHtml($row->soal); foreach (['a', 'b', 'c', 'd', 'e'] as $letter) $row->{'opsi_' . $letter} = $this->cleanHtml($row->{'opsi_' . $letter}); }
        return $rows;
    }

    protected function normalizeAnswerForType($type, $answer)
    {
        if (in_array((int)$type, [2, 3], true)) {
            if (is_string($answer)) {
                $decoded = json_decode($answer, true);
                if (!is_array($decoded)) { $unserialized = @unserialize($answer); $decoded = is_array($unserialized) ? $unserialized : preg_split('/\s*,\s*/', trim($answer)); }
                $answer = $decoded;
            }
            if (!is_array($answer)) $answer = [$answer];
            $this->sortRecursive($answer);
            return json_encode($answer, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return trim((string)$answer);
    }

    protected function sortRecursive(&$value): void
    {
        if (!is_array($value)) return;
        foreach ($value as &$item) $this->sortRecursive($item); unset($item);
        if (array_keys($value) !== range(0, count($value) - 1)) ksort($value); else usort($value, static function ($a, $b) { return strcmp((string)json_encode($a), (string)json_encode($b)); });
    }

    public function saveQuestion($user, array $input, ?string $mediaPath, bool $insideTransaction = false): array
    {
        $persist = function () use ($user, $input, $mediaPath) {
            $bankId = $this->positiveInt($input['bank_id'] ?? 0, 'Bank'); $this->auth->assertBankWrite($user, $bankId); $bank = $this->auth->bank($bankId);
            $id = (int)($input['id'] ?? 0); $type = $this->positiveInt($input['jenis'] ?? 0, 'Jenis soal');
            if ($type < 1 || $type > 5) throw new Cbt_exception('Jenis soal harus 1-5.');
            $number = $this->positiveInt($input['nomor_soal'] ?? 0, 'Nomor soal'); $text = $this->cleanHtml($input['soal'] ?? '');
            if ($text === '') throw new Cbt_exception('Teks soal wajib diisi.');
            $tpId = trim((string)($input['tujuan_pembelajaran_id'] ?? ($input['tp_kode'] ?? '')));
            if ($tpId === '') {
                throw new Cbt_exception('Tujuan Pembelajaran (tujuan_pembelajaran_id) wajib diisi — dilarang membuat soal yatim tanpa ikatan TP.', 422, 'MISSING_TUJUAN_PEMBELAJARAN');
            }
            if (!$this->ci->db->query("SHOW COLUMNS FROM `cbt_soal` LIKE 'tujuan_pembelajaran_id'")->row()) {
                $this->ci->db->query("ALTER TABLE `cbt_soal` ADD COLUMN `tujuan_pembelajaran_id` VARCHAR(64) NULL");
            }
            $duplicate = $this->ci->db->from('cbt_soal')->where('bank_id', $bankId)->where('jenis', $type)->where('nomor_soal', $number); if ($id > 0) $duplicate->where('id_soal !=', $id);
            if ($duplicate->get()->row()) throw new Cbt_exception('Nomor soal sudah digunakan pada jenis ini.', 409, 'DUPLICATE');
            $payload = ['bank_id' => $bankId, 'mapel_id' => (int)$bank->bank_mapel_id, 'tujuan_pembelajaran_id' => mb_substr($tpId, 0, 64), 'jenis' => $type, 'nomor_soal' => $number, 'soal' => $text, 'jawaban' => $this->normalizeAnswerForType($type, $input['jawaban'] ?? ''), 'created_on' => time(), 'updated_on' => time(), 'tampilkan' => !empty($input['tampilkan']) ? 1 : 0, 'deskripsi' => $this->cleanHtml($input['deskripsi'] ?? ''), 'kesulitan' => max(1, min(10, (int)($input['kesulitan'] ?? 1))), 'timer' => !empty($input['timer']) ? 1 : 0, 'timer_menit' => max(0, (int)($input['timer_menit'] ?? 0))];
            foreach (['a', 'b', 'c', 'd', 'e'] as $letter) $payload['opsi_' . $letter] = $this->cleanHtml($input['opsi_' . $letter] ?? '');
            if (in_array($type, [1, 2], true)) {
                if ($payload['opsi_a'] === '' || $payload['opsi_b'] === '' || $payload['jawaban'] === '') throw new Cbt_exception('Opsi A/B dan jawaban benar wajib diisi.');
                if ($type === 1 && !in_array(strtoupper($payload['jawaban']), ['A', 'B', 'C', 'D', 'E'], true)) throw new Cbt_exception('Jawaban PG harus A-E.');
                if ($type === 2) {
                    $answers = $this->normalizeAnswerForType(2, $payload['jawaban']);
                    foreach (json_decode($answers, true) ?: [] as $answer) if (!in_array(strtoupper((string)$answer), ['A', 'B', 'C', 'D', 'E'], true)) throw new Cbt_exception('Jawaban PG kompleks harus berisi opsi A-E.');
                }
            }
            if ($type === 3) {
                $decoded = json_decode($payload['jawaban'], true);
                if (!is_array($decoded) || !$decoded) throw new Cbt_exception('Jawaban menjodohkan harus berupa pasangan yang valid.');
            }
            if ($type === 4 && $payload['jawaban'] === '') throw new Cbt_exception('Jawaban isian wajib diisi.');
            if ($mediaPath) { $payload['file'] = $mediaPath; $payload['tipe_file'] = $this->files->mimeType($this->files->resolve($mediaPath)); }
            if ($id > 0) {
                $old = $this->ci->db->get_where('cbt_soal', ['id_soal' => $id])->row();
                if (!$old || (int)$old->bank_id !== $bankId) throw new Cbt_exception('Soal tidak ditemukan pada bank ini.', 404, 'NOT_FOUND');
                if ($this->ci->db->from('cbt_soal_siswa')->where('id_soal', $id)->count_all_results() > 0 && ($old->jenis != $payload['jenis'] || $old->jawaban !== $payload['jawaban'])) throw new Cbt_exception('Soal yang sudah digunakan peserta tidak dapat mengubah jenis/jawaban.', 409, 'IN_USE');
                $this->assertDb((bool)$this->ci->db->where('id_soal', $id)->update('cbt_soal', $payload), 'Soal gagal diperbarui.');
            } else { $this->assertDb((bool)$this->ci->db->insert('cbt_soal', $payload), 'Soal gagal disimpan.'); $id = (int)$this->ci->db->insert_id(); }
            $this->refreshBankCounts($bankId);
            return ['id' => $id];
        };
        return $insideTransaction ? $persist() : $this->transactional($persist);
    }

    public function deleteQuestion($user, int $questionId): void
    {
        $question = $this->ci->db->get_where('cbt_soal', ['id_soal' => $questionId])->row();
        if (!$question) throw new Cbt_exception('Soal tidak ditemukan.', 404, 'NOT_FOUND');
        $this->auth->assertBankWrite($user, (int)$question->bank_id);
        if ($this->ci->db->from('cbt_soal_siswa')->where('id_soal', $questionId)->count_all_results() > 0) throw new Cbt_exception('Soal sudah digunakan peserta dan tidak dapat dihapus.', 409, 'IN_USE');
        $this->transactional(function () use ($questionId, $question) {
            $this->assertDb((bool)$this->ci->db->where('id_soal', $questionId)->delete('cbt_soal'), 'Soal gagal dihapus.');
            foreach (['file', 'file_a', 'file_b', 'file_c', 'file_d', 'file_e'] as $field) if (!empty($question->$field)) $this->files->remove($question->$field);
            $this->refreshBankCounts((int)$question->bank_id);
        });
    }

    public function importQuestions($user, int $bankId, string $path, string $extension, bool $dryRun): array
    {
        $this->auth->assertBankWrite($user, $bankId); $reader = new Master_siswa_spreadsheet(); $rows = $reader->readRows($path, $extension);
        if (!$rows) throw new Cbt_exception('Berkas import kosong atau tidak valid.');
        $headers = array_map(static function ($value) { return strtolower(trim((string)$value)); }, array_shift($rows)); $imported = 0; $errors = [];
        $this->ci->db->trans_begin();
        try {
            foreach ($rows as $index => $row) {
                $data = []; foreach ($headers as $column => $header) $data[$header] = $row[$column] ?? '';
                $input = ['bank_id' => $bankId, 'jenis' => $data['jenis'] ?? 1, 'nomor_soal' => $data['nomor_soal'] ?? ($index + 1), 'soal' => $data['soal'] ?? '', 'jawaban' => $data['jawaban'] ?? '', 'kesulitan' => $data['kesulitan'] ?? 1, 'tampilkan' => 1];
                foreach (['a', 'b', 'c', 'd', 'e'] as $letter) $input['opsi_' . $letter] = $data['opsi_' . $letter] ?? '';
                try { $this->saveQuestion($user, $input, null, true); $imported++; } catch (Cbt_exception $e) { $errors[] = ['row' => $index + 2, 'message' => $e->getMessage()]; if (!$dryRun) throw $e; }
            }
            if ($dryRun) $this->ci->db->trans_rollback(); else $this->ci->db->trans_commit();
        } catch (Throwable $e) { $this->ci->db->trans_rollback(); if ($e instanceof Cbt_exception) throw $e; throw $e; }
        return ['imported' => $imported, 'errors' => $errors, 'dry_run' => $dryRun];
    }

    public function exportQuestions(int $bankId, string $format): array
    {
        $rows = $this->questions($bankId); $headers = ['jenis', 'nomor_soal', 'soal', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'jawaban', 'kesulitan'];
        $data = []; foreach ($rows as $row) { $data[] = [$row->jenis, $row->nomor_soal, $row->soal, $row->opsi_a, $row->opsi_b, $row->opsi_c, $row->opsi_d, $row->opsi_e, $row->jawaban, $row->kesulitan]; }
        if ($format === 'xlsx') { $writer = new SimpleXlsxWriter(); return ['bytes' => $writer->buildXlsx('Soal', [], $headers, $data), 'filename' => 'soal_' . $bankId . '.xlsx', 'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']; }
        $stream = fopen('php://temp', 'w+'); fputcsv($stream, $headers); foreach ($data as $row) fputcsv($stream, $row); rewind($stream); $bytes = stream_get_contents($stream); fclose($stream);
        return ['bytes' => $bytes, 'filename' => 'soal_' . $bankId . '.csv', 'mime' => 'text/csv; charset=utf-8'];
    }

    /* ---------------- Schedules and package pre-generation ---------------- */

    public function schedules($user, array $filters): array
    {
        $ids = $this->visibleScheduleIds($user);
        $this->ci->db->select('j.*, b.bank_kode, b.bank_nama, b.bank_guru_id, mm.nama_mapel, jn.nama_jenis')->from('cbt_jadwal j')->join('cbt_bank_soal b', 'b.id_bank = j.id_bank', 'left')->join('master_mapel mm', 'mm.id_mapel = b.bank_mapel_id', 'left')->join('cbt_jenis jn', 'jn.id_jenis = j.id_jenis', 'left');
        if (!$this->auth->globalManager($user)) $this->ci->db->where_in('j.id_jadwal', $ids ?: [0]);
        foreach (['status', 'id_bank', 'id_jenis'] as $key) if (isset($filters[$key]) && $filters[$key] !== '') $this->ci->db->where('j.' . $key, (int)$filters[$key]);
        return $this->ci->db->order_by('j.id_jadwal', 'DESC')->limit(500)->get()->result();
    }

    public function saveSchedule(array $input): array
    {
        $period = $this->auth->period(); $id = (int)($input['id'] ?? 0); $bankId = $this->positiveInt($input['id_bank'] ?? 0, 'Bank'); $typeId = $this->positiveInt($input['id_jenis'] ?? 0, 'Jenis'); $start = $this->dateValue($input['tgl_mulai'] ?? '', 'tanggal mulai'); $end = $this->dateValue($input['tgl_selesai'] ?? '', 'tanggal selesai'); $duration = $this->positiveInt($input['durasi_ujian'] ?? 0, 'Durasi');
        if ($start > $end) throw new Cbt_exception('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        $bank = $this->auth->bank($bankId); if ((int)$bank->status !== 1 || (int)$bank->status_soal !== 1) throw new Cbt_exception('Bank soal harus aktif dan soal lengkap.');
        if (!$this->ci->db->get_where('cbt_jenis', ['id_jenis' => $typeId])->row()) throw new Cbt_exception('Jenis ujian tidak ditemukan.', 404, 'NOT_FOUND');
        if ($id > 0) {
            $old = $this->auth->schedule($id); $used = $this->ci->db->from('log_ujian')->where('id_jadwal', $id)->count_all_results();
            if ($used > 0 && ((int)$old->id_bank !== $bankId || (int)$old->acak_soal !== (int)(!empty($input['acak_soal'])))) throw new Cbt_exception('Struktur jadwal yang sudah berjalan tidak dapat diubah.', 409, 'IN_USE');
        }
        $payload = ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_bank' => $bankId, 'id_jenis' => $typeId, 'tgl_mulai' => $start, 'tgl_selesai' => $end, 'durasi_ujian' => $duration, 'pengawas' => (string)($input['pengawas'] ?? ''), 'acak_soal' => !empty($input['acak_soal']) ? 1 : 0, 'acak_opsi' => !empty($input['acak_opsi']) ? 1 : 0, 'hasil_tampil' => !empty($input['hasil_tampil']) ? 1 : 0, 'token' => !empty($input['token']) ? 1 : 0, 'status' => !empty($input['status']) ? 1 : 0, 'ulang' => !empty($input['ulang']) ? 1 : 0, 'reset_login' => !empty($input['reset_login']) ? 1 : 0, 'rekap' => !empty($input['rekap']) ? 1 : 0, 'jam_ke' => max(0, (int)($input['jam_ke'] ?? 0)), 'jarak' => max(0, (int)($input['jarak'] ?? 0)), 'exam_browser_required' => !empty($input['exam_browser_required']) ? 1 : 0];
        return $this->transactional(function () use ($id, $payload) {
            if ($id > 0) $this->assertDb((bool)$this->ci->db->where('id_jadwal', $id)->update('cbt_jadwal', $payload), 'Jadwal gagal diperbarui.');
            else { $this->assertDb((bool)$this->ci->db->insert('cbt_jadwal', $payload), 'Jadwal gagal disimpan.'); $id = (int)$this->ci->db->insert_id(); }
            return ['id' => $id];
        });
    }

    public function setScheduleStatus(int $id, bool $active): void
    {
        $this->auth->schedule($id); $this->transactional(function () use ($id, $active) { $this->assertDb((bool)$this->ci->db->where('id_jadwal', $id)->update('cbt_jadwal', ['status' => $active ? 1 : 0]), 'Status jadwal gagal diperbarui.'); });
    }

    public function deleteSchedule(int $id): void
    {
        $this->auth->schedule($id);
        $used = $this->ci->db->from('log_ujian')->where('id_jadwal', $id)->count_all_results() + $this->ci->db->from('cbt_soal_siswa')->where('id_jadwal', $id)->count_all_results();
        if ($used > 0) throw new Cbt_exception('Jadwal sudah memiliki paket/log ujian dan tidak dapat dihapus.', 409, 'IN_USE');
        $this->transactional(function () use ($id) { $this->ci->db->where('id_jadwal', (string)$id)->delete('cbt_pengawas'); $this->assertDb((bool)$this->ci->db->where('id_jadwal', $id)->delete('cbt_jadwal'), 'Jadwal gagal dihapus.'); });
    }

    public function scheduleDetail($user, int $id): array
    {
        $schedule = $this->auth->schedule($id); if (!$this->auth->canViewSchedule($user, $id)) throw new Cbt_exception('Anda tidak memiliki akses ke jadwal ini.', 403, 'FORBIDDEN');
        $bank = $this->auth->bank((int)$schedule->id_bank);
        return ['jadwal' => $schedule, 'bank' => $bank, 'progress' => $this->packageProgress($id)];
    }

    public function eligibleStudents(int $scheduleId): array
    {
        $schedule = $this->auth->schedule($scheduleId); $bank = $this->auth->bank((int)$schedule->id_bank); $classIds = $this->parseClasses($bank->bank_kelas);
        $this->ci->db->distinct()->select('ms.id_siswa, ms.nis, ms.nama, ks.id_kelas, mk.nama_kelas')->from('master_siswa ms')->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . (int)$schedule->id_tp . ' AND ks.id_smt = ' . (int)$schedule->id_smt, 'inner')->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
        if ($classIds) $this->ci->db->where_in('ks.id_kelas', $classIds);
        return $this->ci->db->order_by('ms.id_siswa')->get()->result();
    }

    protected function packagePlan(int $scheduleId): array
    {
        $schedule = $this->auth->schedule($scheduleId); $bank = $this->auth->bank((int)$schedule->id_bank); $plan = []; $expected = 0;
        foreach ([1 => 'pg', 2 => 'kompleks', 3 => 'jodohkan', 4 => 'isian', 5 => 'esai'] as $type => $key) {
            $target = (int)$bank->{'tampil_' . $key};
            if ($target <= 0) continue;
            $questions = $this->ci->db->from('cbt_soal')->where('bank_id', (int)$bank->id_bank)->where('jenis', $type)->order_by('nomor_soal')->get()->result();
            if (count($questions) < $target) throw new Cbt_exception('Jumlah soal ' . $key . ' kurang dari target paket.', 422, 'INSUFFICIENT_QUESTIONS');
            $plan[$type] = ['questions' => $questions, 'target' => $target, 'weight' => max(0, (int)$bank->{'bobot_' . $key})]; $expected += $target;
        }
        if ($expected <= 0) throw new Cbt_exception('Bank soal belum memiliki target paket.');
        return ['plan' => $plan, 'expected' => $expected, 'schedule' => $schedule, 'bank' => $bank];
    }

    public function packageProgress(int $scheduleId): array
    {
        $plan = $this->packagePlan($scheduleId); $students = $this->eligibleStudents($scheduleId); $expected = $plan['expected'];
        $counts = [];
        foreach ($this->ci->db->select('id_siswa, COUNT(DISTINCT id_soal) AS cnt')->from('cbt_soal_siswa')->where('id_jadwal', $scheduleId)->group_by('id_siswa')->get()->result() as $row) $counts[(int)$row->id_siswa] = (int)$row->cnt;
        $prepared = 0; foreach ($students as $student) if (($counts[(int)$student->id_siswa] ?? 0) >= $expected) $prepared++;
        return ['total_peserta' => count($students), 'expected_per_peserta' => $expected, 'prepared' => $prepared, 'remaining' => max(0, count($students) - $prepared), 'persen' => count($students) ? (int)round($prepared / count($students) * 100) : 0];
    }

    public function preGenerate(int $scheduleId, int $offset, int $limit): array
    {
        $offset = max(0, $offset); $limit = max(1, min(100, $limit));
        return $this->transactional(function () use ($scheduleId, $offset, $limit) {
            $schedule = $this->ci->db->query('SELECT * FROM cbt_jadwal WHERE id_jadwal = ? LIMIT 1 FOR UPDATE', [$scheduleId])->row();
            if (!$schedule) throw new Cbt_exception('Jadwal ujian tidak ditemukan.', 404, 'NOT_FOUND');
            $plan = $this->packagePlan($scheduleId); $students = $this->eligibleStudents($scheduleId); $slice = array_slice($students, $offset, $limit); $created = 0; $skipped = 0;
            foreach ($slice as $student) {
                $studentId = (int)$student->id_siswa;
                $durasi = $this->ci->db->get_where('cbt_durasi_siswa', ['id_jadwal' => $scheduleId, 'id_siswa' => $studentId])->row();
                if ($durasi && in_array((int)$durasi->status, [1, 2], true)) { $skipped++; continue; }
                $existingRows = $this->ci->db->select('id_soal, no_soal_alias')->from('cbt_soal_siswa')->where('id_jadwal', $scheduleId)->where('id_siswa', $studentId)->get()->result();
                $existing = []; $maxAlias = 0; foreach ($existingRows as $row) { $existing[(int)$row->id_soal] = true; $maxAlias = max($maxAlias, (int)$row->no_soal_alias); }
                if (count($existing) >= $plan['expected']) { $skipped++; continue; }
                foreach ($plan['plan'] as $type => $group) {
                    $questions = $group['questions'];
                    if (!empty($schedule->acak_soal)) {
                        $seed = $scheduleId . ':' . $studentId . ':' . $type;
                        usort($questions, static function ($a, $b) use ($seed) {
                            return strcmp(hash('sha256', $seed . ':' . $a->id_soal), hash('sha256', $seed . ':' . $b->id_soal));
                        });
                    }
                    $questions = array_slice($questions, 0, $group['target']);
                    foreach ($questions as $question) {
                        if (isset($existing[(int)$question->id_soal])) continue;
                        $alias = ['A', 'B', 'C', 'D', 'E']; if (!empty($schedule->acak_opsi)) shuffle($alias); $map = array_combine(['A', 'B', 'C', 'D', 'E'], $alias);
                        $correct = strtoupper(trim((string)$question->jawaban)); $answerAlias = $correct;
                        if (in_array($type, [1, 2], true)) {
                            $originalAnswers = $this->normalizeAnswerForType($type, $question->jawaban);
                            if ($type === 1) $answerAlias = $map[$correct] ?? $correct;
                            else {
                                $aliases = [];
                                foreach (json_decode($originalAnswers, true) ?: [] as $answer) $aliases[] = $map[strtoupper((string)$answer)] ?? strtoupper((string)$answer);
                                $this->sortRecursive($aliases);
                                $answerAlias = json_encode($aliases, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            }
                        }
                        $id = strtoupper(substr(bin2hex(random_bytes(8)), 0, 15));
                        $this->assertDb((bool)$this->ci->db->insert('cbt_soal_siswa', [
                            'id_soal_siswa' => $id, 'id_bank' => (int)$plan['bank']->id_bank, 'id_jadwal' => $scheduleId, 'id_soal' => (int)$question->id_soal,
                            'id_siswa' => $studentId, 'jenis_soal' => (int)$type, 'no_soal_alias' => ++$maxAlias,
                            'opsi_alias_a' => $map['A'], 'opsi_alias_b' => $map['B'], 'opsi_alias_c' => $map['C'], 'opsi_alias_d' => $map['D'], 'opsi_alias_e' => $map['E'],
                            'jawaban_alias' => $answerAlias, 'jawaban_siswa' => null, 'jawaban_benar' => (string)$question->jawaban,
                            'point_essai' => 0, 'soal_end' => 0, 'point_soal' => (string)$group['weight'], 'nilai_koreksi' => '0', 'nilai_otomatis' => 0,
                        ]), 'Paket soal gagal dibuat.'); $existing[(int)$question->id_soal] = true; $created++;
                    }
                }
            }
            return array_merge($this->packageProgress($scheduleId), ['processed' => count($slice), 'created' => $created, 'skipped_aktif' => $skipped, 'next_offset' => $offset + count($slice)]);
        });
    }
}
