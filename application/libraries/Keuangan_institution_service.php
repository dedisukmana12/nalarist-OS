<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Keuangan_exception.php';
require_once __DIR__ . '/Keuangan_money_service.php';

/** Transactional RKAS, BKU approval and payroll operations for the modular API. */
class Keuangan_institution_service
{
    protected $ci;
    protected $auth;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->keu_auth;
        $this->ensureSchema();
    }

    protected function ensureSchema(): void
    {
        foreach (['approved_at' => 'DATETIME NULL', 'alasan_penolakan' => 'VARCHAR(255) NULL'] as $column => $definition) {
            $exists = $this->ci->db->query("SHOW COLUMNS FROM `keu_bku_transaksi` LIKE ?", [$column])->row();
            if (!$exists) $this->ci->db->query("ALTER TABLE `keu_bku_transaksi` ADD COLUMN `{$column}` {$definition}");
        }
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `keu_bku_audit` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `bku_id` INT NOT NULL,
            `aksi` VARCHAR(30) NOT NULL,
            `status` VARCHAR(30) NULL,
            `snapshot_json` TEXT NULL,
            `alasan` VARCHAR(255) NULL,
            `created_by` INT NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_bka_bku` (`bku_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `keu_payroll_audit` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `slip_id` INT NOT NULL,
            `aksi` VARCHAR(30) NOT NULL,
            `snapshot_json` TEXT NULL,
            `alasan` VARCHAR(255) NULL,
            `created_by` INT NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_kpa_slip` (`slip_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    protected function amount($raw, string $field = 'nominal'): int
    {
        $value = (int)round(Keuangan_money_service::amount($raw, $field));
        if ($value <= 0) throw new Keuangan_exception('Nominal harus lebih dari 0.', 422, 'INVALID_AMOUNT');
        return $value;
    }

    protected function component($raw, string $field): int
    {
        if ($raw === '' || $raw === null) return 0;
        if (is_int($raw) || is_float($raw)) {
            $value = (float)$raw;
        } else {
            $text = strtoupper(trim((string)$raw));
            $text = preg_replace('/\s+/', '', str_replace(['RP', 'RUPIAH'], '', $text));
            if (!preg_match('/^[0-9]+(?:[.,][0-9]{1,2})?$/', $text)) throw new Keuangan_exception($field . ' tidak boleh negatif atau tidak valid.');
            $value = (float)str_replace(',', '.', $text);
        }
        if (!is_finite($value) || $value < 0) throw new Keuangan_exception($field . ' tidak boleh negatif.');
        return (int)round($value);
    }

    protected function dateValue($raw): string
    {
        $value = trim((string)$raw) ?: date('Y-m-d');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) throw new Keuangan_exception('Format tanggal tidak valid (YYYY-MM-DD).');
        return $value;
    }

    protected function monthValue($raw): string
    {
        $value = trim((string)$raw);
        $date = DateTimeImmutable::createFromFormat('!Y-m', $value);
        if (!$date || $date->format('Y-m') !== $value) throw new Keuangan_exception('Format bulan tidak valid (YYYY-MM).');
        return $value;
    }

    protected function yearValue($raw): int
    {
        $year = (int)$raw;
        if ($year < 2000 || $year > 2200) throw new Keuangan_exception('Tahun anggaran tidak valid.');
        return $year;
    }

    protected function lock(string $table, int $id, string $label)
    {
        if (!preg_match('/^[a-z0-9_]+$/', $table)) throw new Keuangan_exception('Tabel tidak valid.', 500, 'TRANSACTION_FAILED');
        $row = $this->ci->db->query('SELECT * FROM `' . $table . '` WHERE id = ? LIMIT 1 FOR UPDATE', [$id])->row();
        if (!$row) throw new Keuangan_exception($label . ' tidak ditemukan.', 404, 'NOT_FOUND');
        return $row;
    }

    protected function assertDb(bool $ok, string $message): void
    {
        if (!$ok) throw new Keuangan_exception($message, 500, 'TRANSACTION_FAILED');
    }

    protected function transactional(callable $callback)
    {
        $this->ci->db->trans_begin();
        try {
            $result = $callback();
            if (!$this->ci->db->trans_status()) throw new Keuangan_exception('Transaksi institusi gagal dibukukan.', 500, 'TRANSACTION_FAILED');
            $this->ci->db->trans_commit();
            return $result;
        } catch (Throwable $e) {
            $this->ci->db->trans_rollback();
            if ($e instanceof Keuangan_exception) throw $e;
            log_message('error', 'Keuangan institusi transaction: ' . $e->getMessage());
            throw new Keuangan_exception('Transaksi institusi gagal dibukukan.', 500, 'TRANSACTION_FAILED');
        }
    }

    protected function auditBku(int $id, string $action, int $userId, ?string $status = null, $snapshot = null, string $reason = ''): void
    {
        $this->assertDb((bool)$this->ci->db->insert('keu_bku_audit', [
            'bku_id' => $id, 'aksi' => $action, 'status' => $status, 'snapshot_json' => $snapshot ? json_encode($snapshot, JSON_UNESCAPED_UNICODE) : null,
            'alasan' => $reason !== '' ? substr($reason, 0, 255) : null, 'created_by' => $userId,
        ]), 'Audit BKU gagal disimpan.');
    }

    protected function auditPayroll(int $id, string $action, int $userId, $snapshot = null, string $reason = ''): void
    {
        $this->assertDb((bool)$this->ci->db->insert('keu_payroll_audit', [
            'slip_id' => $id, 'aksi' => $action, 'snapshot_json' => $snapshot ? json_encode($snapshot, JSON_UNESCAPED_UNICODE) : null,
            'alasan' => $reason !== '' ? substr($reason, 0, 255) : null, 'created_by' => $userId,
        ]), 'Audit payroll gagal disimpan.');
    }

    /* ---------------- Overview / reports ---------------- */

    public function overview(int $year, string $month, $user): array
    {
        return [
            'tahun' => $year, 'bulan' => $month,
            'summary' => $this->ci->keu_institusi->getSummary($year),
            'rkas' => $this->ci->keu_institusi->getRkasList($year),
            'bku' => $this->ci->keu_institusi->getBkuList($year),
            'payroll' => $this->ci->keu_institusi->getPayrollList($month),
            'can_input' => $this->auth->institutionInput($user),
            'can_approve' => $this->auth->institutionApprover($user),
        ];
    }

    public function bkuPrint(int $year): array
    {
        $rows = $this->ci->db->select('b.*, r.uraian_kegiatan AS rkas_uraian')->from('keu_bku_transaksi b')
            ->join('keu_rkas_anggaran r', 'r.id = b.id_rkas', 'left')
            ->where('b.tahun_anggaran', $year)->where('b.status_approval', 'disetujui')
            ->order_by('b.tanggal', 'ASC')->order_by('b.id', 'ASC')->get()->result();
        return ['tahun' => $year, 'summary' => $this->ci->keu_institusi->getSummary($year), 'rows' => $rows];
    }

    /* ---------------- RKAS ---------------- */

    public function saveRkas(array $input, int $userId): array
    {
        return $this->transactional(function () use ($input, $userId) {
            $id = (int)($input['id'] ?? 0);
            $description = trim((string)($input['uraian_kegiatan'] ?? ''));
            $budget = $this->amount($input['pagu_anggaran'] ?? 0, 'pagu anggaran');
            if ($description === '') throw new Keuangan_exception('Uraian kegiatan RKAS wajib diisi.');
            $sources = ['BOS', 'BOP', 'Komite', 'Yayasan', 'Hibah', 'Lainnya'];
            $payload = [
                'tahun_anggaran' => $this->yearValue($input['tahun_anggaran'] ?? date('Y')),
                'standar_snp' => trim((string)($input['standar_snp'] ?? 'Standar Proses')),
                'kode_rekening' => trim((string)($input['kode_rekening'] ?? '')),
                'uraian_kegiatan' => $description,
                'sumber_dana' => in_array($input['sumber_dana'] ?? '', $sources, true) ? $input['sumber_dana'] : 'BOS',
                'pagu_anggaran' => $budget,
                'status' => ($input['status'] ?? 'disahkan') === 'draft' ? 'draft' : 'disahkan',
            ];
            if ($id > 0) {
                $this->lock('keu_rkas_anggaran', $id, 'RKAS');
                $this->assertDb((bool)$this->ci->db->where('id', $id)->update('keu_rkas_anggaran', $payload), 'RKAS gagal diperbarui.');
            } else {
                $payload['created_by'] = $userId;
                $this->assertDb((bool)$this->ci->db->insert('keu_rkas_anggaran', $payload), 'RKAS gagal disimpan.');
                $id = (int)$this->ci->db->insert_id();
            }
            return ['id' => $id];
        });
    }

    public function deleteRkas(int $id, int $userId): void
    {
        $this->transactional(function () use ($id, $userId) {
            $row = $this->lock('keu_rkas_anggaran', $id, 'RKAS');
            $references = (int)$this->ci->db->from('keu_bku_transaksi')->where('id_rkas', $id)->count_all_results();
            if ($references > 0) throw new Keuangan_exception('RKAS sudah memiliki transaksi BKU dan tidak dapat dihapus.', 409, 'REFERENCED');
            $this->assertDb((bool)$this->ci->db->where('id', $id)->delete('keu_rkas_anggaran'), 'RKAS gagal dihapus.');
        });
    }

    /* ---------------- BKU ---------------- */

    public function saveBku(array $input, ?string $proofPath, int $userId, bool $autoApprove): array
    {
        return $this->transactional(function () use ($input, $proofPath, $userId, $autoApprove) {
            $date = $this->dateValue($input['tanggal'] ?? date('Y-m-d'));
            $year = (int)date('Y', strtotime($date));
            $type = ($input['jenis'] ?? 'keluar') === 'masuk' ? 'masuk' : 'keluar';
            $amount = $this->amount($input['nominal'] ?? 0);
            $description = trim((string)($input['uraian'] ?? ''));
            if ($description === '') throw new Keuangan_exception('Uraian transaksi BKU wajib diisi.');
            $sources = ['BOS', 'BOP', 'Komite', 'Yayasan', 'Hibah', 'Lainnya'];
            $rkasId = (int)($input['id_rkas'] ?? 0) ?: null;
            if ($type === 'masuk' && $rkasId) throw new Keuangan_exception('Transaksi masuk tidak perlu dirujuk ke RKAS pengeluaran.');
            if ($rkasId) {
                $rkas = $this->lock('keu_rkas_anggaran', $rkasId, 'RKAS');
                if ((int)$rkas->tahun_anggaran !== $year) throw new Keuangan_exception('Tahun RKAS tidak sesuai dengan tanggal BKU.');
                $used = (int)($this->ci->db->select_sum('nominal', 'total')->from('keu_bku_transaksi')
                    ->where('id_rkas', $rkasId)->where('jenis', 'keluar')->where_in('status_approval', ['menunggu', 'disetujui'])->get()->row()->total ?? 0);
                if ($used + $amount > (int)$rkas->pagu_anggaran) throw new Keuangan_exception('Pagu RKAS tidak mencukupi untuk transaksi ini.', 422, 'BUDGET_EXCEEDED');
            }
            $payload = [
                'tahun_anggaran' => $year, 'tanggal' => $date, 'jenis' => $type, 'id_rkas' => $rkasId,
                'sumber_dana' => in_array($input['sumber_dana'] ?? '', $sources, true) ? $input['sumber_dana'] : 'BOS',
                'kategori_beban' => trim((string)($input['kategori_beban'] ?? 'Operasional')),
                'nomor_bukti' => trim((string)($input['nomor_bukti'] ?? '')) ?: ('BKU-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(2)))),
                'uraian' => $description, 'nominal' => $amount,
                'status_approval' => $autoApprove ? 'disetujui' : 'menunggu',
                'approved_by' => $autoApprove ? $userId : null, 'approved_at' => $autoApprove ? date('Y-m-d H:i:s') : null,
                'bukti_url' => $proofPath, 'created_by' => $userId,
            ];
            $this->assertDb((bool)$this->ci->db->insert('keu_bku_transaksi', $payload), 'BKU gagal disimpan.');
            $id = (int)$this->ci->db->insert_id();
            $this->auditBku($id, 'create', $userId, $payload['status_approval'], $payload);
            return ['id' => $id, 'status_approval' => $payload['status_approval']];
        });
    }

    public function approveBku(int $id, string $status, string $reason, int $userId): array
    {
        return $this->transactional(function () use ($id, $status, $reason, $userId) {
            if (!in_array($status, ['disetujui', 'ditolak'], true)) throw new Keuangan_exception('Status approval BKU tidak valid.');
            if ($status === 'ditolak' && trim($reason) === '') throw new Keuangan_exception('Alasan penolakan BKU wajib diisi.');
            $row = $this->lock('keu_bku_transaksi', $id, 'BKU');
            if ($row->status_approval !== 'menunggu') throw new Keuangan_exception('BKU sudah memiliki keputusan approval.', 409, 'FINAL_STATE');
            if ($status === 'disetujui' && $row->jenis === 'keluar' && $row->id_rkas) {
                $rkas = $this->lock('keu_rkas_anggaran', (int)$row->id_rkas, 'RKAS');
                $approved = (int)($this->ci->db->select_sum('nominal', 'total')->from('keu_bku_transaksi')
                    ->where('id_rkas', (int)$row->id_rkas)->where('jenis', 'keluar')->where('status_approval', 'disetujui')->get()->row()->total ?? 0);
                if ($approved + (int)$row->nominal > (int)$rkas->pagu_anggaran) throw new Keuangan_exception('Approval melebihi pagu RKAS.', 422, 'BUDGET_EXCEEDED');
            }
            $this->assertDb((bool)$this->ci->db->where('id', $id)->update('keu_bku_transaksi', [
                'status_approval' => $status, 'approved_by' => $userId, 'approved_at' => date('Y-m-d H:i:s'),
                'alasan_penolakan' => $status === 'ditolak' ? substr(trim($reason), 0, 255) : null,
            ]), 'Status approval BKU gagal diperbarui.');
            $this->auditBku($id, $status, $userId, $status, $row, $reason);
            return ['id' => $id, 'status_approval' => $status];
        });
    }

    public function deleteBku(int $id, string $reason, int $userId): void
    {
        $this->transactional(function () use ($id, $reason, $userId) {
            $row = $this->lock('keu_bku_transaksi', $id, 'BKU');
            if ($row->status_approval === 'disetujui') throw new Keuangan_exception('BKU yang sudah disetujui tidak dapat dihapus.', 409, 'FINAL_STATE');
            if (trim($reason) === '') throw new Keuangan_exception('Alasan penghapusan BKU wajib diisi.');
            $this->auditBku($id, 'delete', $userId, (string)$row->status_approval, $row, $reason);
            $this->assertDb((bool)$this->ci->db->where('id', $id)->delete('keu_bku_transaksi'), 'BKU gagal dihapus.');
        });
    }

    /* ---------------- Payroll ---------------- */

    public function generatePayroll(string $month, int $userId): array
    {
        $month = $this->monthValue($month);
        return $this->transactional(function () use ($month, $userId) {
            $this->ci->db->query('SELECT id FROM keu_payroll_slip WHERE bulan = ? FOR UPDATE', [$month])->result();
            $employees = [];
            $employees = $this->ci->db->select('id, nama_lengkap, jabatan')->from('sdm_pegawai_profil')->where('status_aktif', 1)->order_by('nama_lengkap')->get()->result();
            if (!$employees) {
                $employees = $this->ci->db->select("id_guru AS id, nama_guru AS nama_lengkap, 'GTK' AS jabatan", false)->from('master_guru')->order_by('nama_guru')->get()->result();
                foreach ($employees as $employee) $employee->jabatan = $employee->jabatan ?: 'GTK';
            }
            $created = 0;
            foreach ($employees as $employee) {
                $this->assertDb((bool)$this->ci->db->query("INSERT IGNORE INTO keu_payroll_slip
                    (bulan, id_pegawai, nama_pegawai, jabatan, gaji_pokok, tunjangan_jabatan, honor_mengajar, potongan, total_bersih, status_bayar, created_by)
                    VALUES (?, ?, ?, ?, 0, 0, 0, 0, 0, 'draft', ?)", [
                    $month, (int)$employee->id, (string)$employee->nama_lengkap, (string)($employee->jabatan ?? 'GTK'), $userId,
                ]), 'Draft payroll gagal dibuat.');
                if ($this->ci->db->affected_rows() > 0) {
                    $created++;
                    $slipId = (int)$this->ci->db->insert_id();
                    if ($slipId > 0) $this->auditPayroll($slipId, 'generate', $userId);
                }
            }
            return ['bulan' => $month, 'created' => $created];
        });
    }

    protected function employee(int $id)
    {
        $row = $this->ci->db->select('id, nama_lengkap, jabatan')->from('sdm_pegawai_profil')->where('id', $id)->get()->row();
        if ($row) return $row;
        $row = $this->ci->db->select("id_guru AS id, nama_guru AS nama_lengkap, 'GTK' AS jabatan", false)->from('master_guru')->where('id_guru', $id)->get()->row();
        if ($row) $row->jabatan = $row->jabatan ?: 'GTK';
        return $row;
    }

    public function savePayroll(array $input, int $userId): array
    {
        return $this->transactional(function () use ($input, $userId) {
            $id = (int)($input['id'] ?? 0);
            $salary = $this->component($input['gaji_pokok'] ?? 0, 'Gaji pokok');
            $position = $this->component($input['tunjangan_jabatan'] ?? 0, 'Tunjangan jabatan');
            $teaching = $this->component($input['honor_mengajar'] ?? 0, 'Honor mengajar');
            $deduction = $this->component($input['potongan'] ?? 0, 'Potongan');
            $gross = $salary + $position + $teaching;
            if ($deduction > $gross) throw new Keuangan_exception('Potongan tidak boleh melebihi total penerimaan.');
            $net = $gross - $deduction;
            $payload = [
                'gaji_pokok' => $salary, 'tunjangan_jabatan' => $position, 'honor_mengajar' => $teaching,
                'potongan' => $deduction, 'total_bersih' => $net, 'catatan' => substr(trim((string)($input['catatan'] ?? '')), 0, 255),
            ];
            if ($id > 0) {
                $row = $this->lock('keu_payroll_slip', $id, 'Slip payroll');
                if ($row->status_bayar !== 'draft') throw new Keuangan_exception('Slip yang sudah dibayar tidak dapat diubah.', 409, 'FINAL_STATE');
                $this->assertDb((bool)$this->ci->db->where('id', $id)->update('keu_payroll_slip', $payload), 'Slip payroll gagal diperbarui.');
            } else {
                $month = $this->monthValue($input['bulan'] ?? '');
                $employeeId = (int)($input['id_pegawai'] ?? 0);
                $employee = $this->employee($employeeId);
                if (!$employee) throw new Keuangan_exception('Pegawai tidak ditemukan.', 404, 'NOT_FOUND');
                $exists = $this->ci->db->query('SELECT id FROM keu_payroll_slip WHERE bulan = ? AND id_pegawai = ? LIMIT 1 FOR UPDATE', [$month, $employeeId])->row();
                if ($exists) throw new Keuangan_exception('Slip pegawai pada bulan ini sudah ada.', 409, 'DUPLICATE');
                $payload = array_merge($payload, [
                    'bulan' => $month, 'id_pegawai' => $employeeId, 'nama_pegawai' => (string)$employee->nama_lengkap,
                    'jabatan' => (string)($employee->jabatan ?? 'GTK'), 'status_bayar' => 'draft', 'created_by' => $userId,
                ]);
                $this->assertDb((bool)$this->ci->db->insert('keu_payroll_slip', $payload), 'Slip payroll gagal dibuat.');
                $id = (int)$this->ci->db->insert_id();
            }
            $this->auditPayroll($id, 'save', $userId, $payload);
            return ['id' => $id, 'total_bersih' => $net];
        });
    }

    public function payPayroll(int $id, int $userId): array
    {
        return $this->transactional(function () use ($id, $userId) {
            $slip = $this->lock('keu_payroll_slip', $id, 'Slip payroll');
            if ($slip->status_bayar !== 'draft') throw new Keuangan_exception('Slip sudah ditandai dibayar.', 409, 'FINAL_STATE');
            if ((int)$slip->total_bersih <= 0) throw new Keuangan_exception('Nominal gaji bersih harus lebih dari 0.', 422, 'INVALID_AMOUNT');
            $today = date('Y-m-d');
            $this->assertDb((bool)$this->ci->db->where('id', $id)->update('keu_payroll_slip', [
                'status_bayar' => 'dibayar', 'tanggal_bayar' => $today,
            ]), 'Status pembayaran payroll gagal diperbarui.');
            $bkuPayload = [
                'tahun_anggaran' => (int)date('Y', strtotime($today)), 'tanggal' => $today, 'jenis' => 'keluar',
                'id_rkas' => null, 'sumber_dana' => 'Yayasan', 'kategori_beban' => 'Payroll & Honorarium GTK',
                'nomor_bukti' => 'PAY-' . str_replace('-', '', $slip->bulan) . '-' . $id,
                'uraian' => 'Pembayaran Gaji/Honor ' . $slip->nama_pegawai . ' (' . $slip->bulan . ')',
                'nominal' => (int)$slip->total_bersih, 'status_approval' => 'disetujui', 'approved_by' => $userId,
                'approved_at' => date('Y-m-d H:i:s'), 'created_by' => $userId,
            ];
            $this->assertDb((bool)$this->ci->db->insert('keu_bku_transaksi', $bkuPayload), 'BKU payroll gagal dibuat.');
            $bkuId = (int)$this->ci->db->insert_id();
            $this->auditBku($bkuId, 'payroll', $userId, 'disetujui', $bkuPayload);
            $this->auditPayroll($id, 'pay', $userId, $slip);
            return ['id' => $id, 'status_bayar' => 'dibayar', 'bku_id' => $bkuId];
        });
    }

    public function deletePayroll(int $id, string $reason, int $userId): void
    {
        $this->transactional(function () use ($id, $reason, $userId) {
            $row = $this->lock('keu_payroll_slip', $id, 'Slip payroll');
            if ($row->status_bayar !== 'draft') throw new Keuangan_exception('Slip yang sudah dibayar tidak dapat dihapus.', 409, 'FINAL_STATE');
            if (trim($reason) === '') throw new Keuangan_exception('Alasan penghapusan slip wajib diisi.');
            $this->auditPayroll($id, 'delete', $userId, $row, $reason);
            $this->assertDb((bool)$this->ci->db->where('id', $id)->delete('keu_payroll_slip'), 'Slip payroll gagal dihapus.');
        });
    }

    public function payslip(int $id)
    {
        $row = $this->ci->db->get_where('keu_payroll_slip', ['id' => $id])->row();
        if (!$row) throw new Keuangan_exception('Slip payroll tidak ditemukan.', 404, 'NOT_FOUND');
        return $row;
    }
}
