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
        $bkuColumns = [
            'approved_at' => 'DATETIME NULL',
            'alasan_penolakan' => 'VARCHAR(255) NULL',
            'is_siplah' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'jenis_belanja' => "VARCHAR(30) NOT NULL DEFAULT 'barang'",
            'punya_npwp' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'pajak_ppn' => 'INT NOT NULL DEFAULT 0',
            'pajak_pph21' => 'INT NOT NULL DEFAULT 0',
            'pajak_pph22' => 'INT NOT NULL DEFAULT 0',
            'pajak_pph23' => 'INT NOT NULL DEFAULT 0',
            'bea_meterai' => 'INT NOT NULL DEFAULT 0',
            'total_pajak' => 'INT NOT NULL DEFAULT 0',
            'nominal_bersih' => 'INT NOT NULL DEFAULT 0',
        ];
        foreach ($bkuColumns as $column => $definition) {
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

    public function coaProfile(): array
    {
        $mode = 'arkas';
        if ($this->ci->db->table_exists('school_settings_meta')) {
            $meta = $this->ci->db->order_by('id_setting')->limit(1)->get('school_settings_meta')->row();
            $naungan = strtolower(trim((string)($meta->naungan ?? '')));
            $jenjangCode = strtolower(trim((string)($meta->jenjang_code ?? '')));
            if (strpos($naungan, 'kemenag') !== false || in_array($jenjangCode, ['ra', 'mi', 'mts', 'ma', 'mak'], true)) {
                $mode = 'erkam';
            }
        }
        $arkas = [
            ['kode' => '5.1.02.01.01.0024', 'nama' => 'Belanja Alat Tulis Kantor (ATK)', 'standar' => 'Standar Proses'],
            ['kode' => '5.1.02.01.01.0026', 'nama' => 'Belanja Bahan Cetak / Penggandaan Soal & Modul', 'standar' => 'Standar Penilaian'],
            ['kode' => '5.1.02.01.01.0052', 'nama' => 'Belanja Makanan dan Minuman Rapat / Kegiatan', 'standar' => 'Standar Pengelolaan'],
            ['kode' => '5.1.02.02.01.0013', 'nama' => 'Belanja Jasa Tenaga Pendidikan / Honor GTK Non-ASN', 'standar' => 'Standar PTK'],
            ['kode' => '5.1.02.02.01.0061', 'nama' => 'Belanja Tagihan Listrik, Air & Internet Sekolah', 'standar' => 'Standar Pembiayaan'],
            ['kode' => '5.1.02.03.02.0001', 'nama' => 'Belanja Pemeliharaan Gedung & Sarpras Ringan', 'standar' => 'Standar Sarpras'],
            ['kode' => '5.2.02.05.01.0005', 'nama' => 'Belanja Modal Peralatan TIK / Komputer / Proyektor', 'standar' => 'Standar Sarpras'],
            ['kode' => '5.2.05.01.01.0001', 'nama' => 'Belanja Modal Buku Teks & Perpustakaan', 'standar' => 'Standar Isi'],
        ];
        $erkam = [
            ['kode' => '521211', 'nama' => 'Belanja Bahan (ATK, Praktikum, Konsumsi Kegiatan)', 'standar' => 'Standar Proses'],
            ['kode' => '521213', 'nama' => 'Belanja Honor Output Kegiatan / Honor GTK Non-ASN', 'standar' => 'Standar PTK'],
            ['kode' => '521219', 'nama' => 'Belanja Barang Non Operasional Lainnya (PPDB/Ujian/Ekskul)', 'standar' => 'Standar Pengelolaan'],
            ['kode' => '522111', 'nama' => 'Belanja Langganan Listrik, Air & Internet Madrasah', 'standar' => 'Standar Pembiayaan'],
            ['kode' => '523111', 'nama' => 'Belanja Pemeliharaan Gedung & Bangunan Madrasah', 'standar' => 'Standar Sarpras'],
            ['kode' => '523121', 'nama' => 'Belanja Pemeliharaan Peralatan & Mesin', 'standar' => 'Standar Sarpras'],
            ['kode' => '532111', 'nama' => 'Belanja Modal Peralatan dan Mesin (TIK / Lab)', 'standar' => 'Standar Sarpras'],
            ['kode' => '536111', 'nama' => 'Belanja Modal Buku & Koleksi Perpustakaan', 'standar' => 'Standar Isi'],
        ];
        return [
            'mode' => $mode,
            'label' => $mode === 'erkam' ? 'eRKAM (Kemenag / BOS Madrasah)' : 'ARKAS (Kemendikdasmen / BOS Sekolah)',
            'catalog' => $mode === 'erkam' ? $erkam : $arkas,
            'catalog_all' => ['arkas' => $arkas, 'erkam' => $erkam],
        ];
    }

    public function calculateSpjTax(int $nominal, array $opts = []): array
    {
        if ($nominal < 0) throw new Keuangan_exception('Nominal transaksi tidak boleh negatif.', 422, 'INVALID_AMOUNT');
        $isSiplah = !empty($opts['is_siplah']);
        $jenis = strtolower(trim((string)($opts['jenis_belanja'] ?? 'barang')));
        if (!in_array($jenis, ['barang', 'jasa', 'honor', 'makan_minum', 'utilitas'], true)) $jenis = 'barang';
        $punyaNpwp = !array_key_exists('punya_npwp', $opts) || !empty($opts['punya_npwp']);

        $ppn = 0; $pph21 = 0; $pph22 = 0; $pph23 = 0;
        $beaMeterai = $nominal > 5000000 ? 10000 : 0;
        $dpp = $nominal;
        $notes = [];

        if ($isSiplah) {
            $notes[] = 'Belanja SIPLah: PPN & PPh dipungut otomatis oleh penyedia marketplace (PMK 58/2022).';
        } else {
            if (in_array($jenis, ['barang', 'jasa'], true) && $nominal > 2000000) {
                $dpp = (int)round($nominal / 1.11);
                $ppn = $nominal - $dpp;
                $notes[] = 'PPN 11% dikenakan karena transaksi Non-SIPLah > Rp 2.000.000.';
            }
            if ($jenis === 'barang' && $nominal > 2000000) {
                $rate = $punyaNpwp ? 0.015 : 0.03;
                $pph22 = (int)round($dpp * $rate);
                $notes[] = 'PPh 22 (' . ($punyaNpwp ? '1,5% NPWP' : '3% Non-NPWP') . ') untuk belanja barang > Rp 2.000.000.';
            } elseif (in_array($jenis, ['jasa', 'makan_minum'], true)) {
                $rate = $punyaNpwp ? 0.02 : 0.04;
                $pph23 = (int)round($dpp * $rate);
                $notes[] = 'PPh 23 (' . ($punyaNpwp ? '2% NPWP' : '4% Non-NPWP') . ') untuk belanja jasa/katering.';
            } elseif ($jenis === 'honor') {
                $rate = $punyaNpwp ? 0.05 : 0.06;
                $pph21 = (int)round($nominal * $rate);
                $notes[] = 'PPh 21 (' . ($punyaNpwp ? '5% NPWP' : '6% Non-NPWP') . ') untuk honorarium kegiatan.';
            } else {
                $notes[] = 'Bebas pemungutan PPN/PPh bendahara (utilitas / di bawah ambang Rp 2.000.000).';
            }
        }
        if ($beaMeterai > 0) $notes[] = 'Bea Meterai Rp 10.000 (dokumen transaksi > Rp 5.000.000).';

        $totalPajak = $ppn + $pph21 + $pph22 + $pph23;
        $nominalBersih = max(0, $nominal - $totalPajak);
        return [
            'nominal_bruto' => $nominal, 'dpp' => $dpp,
            'is_siplah' => $isSiplah ? 1 : 0, 'jenis_belanja' => $jenis, 'punya_npwp' => $punyaNpwp ? 1 : 0,
            'pajak_ppn' => $ppn, 'pajak_pph21' => $pph21, 'pajak_pph22' => $pph22, 'pajak_pph23' => $pph23,
            'bea_meterai' => $beaMeterai, 'total_pajak' => $totalPajak, 'nominal_bersih' => $nominalBersih,
            'catatan_pajak' => implode(' ', $notes),
        ];
    }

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
            'coa' => $this->coaProfile(),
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
            $sumberDana = in_array($input['sumber_dana'] ?? '', $sources, true) ? $input['sumber_dana'] : 'BOS';
            $rkasId = (int)($input['id_rkas'] ?? 0) ?: null;
            if ($type === 'masuk' && $rkasId) throw new Keuangan_exception('Transaksi masuk tidak perlu dirujuk ke RKAS pengeluaran.');
            if ($rkasId) {
                $rkas = $this->lock('keu_rkas_anggaran', $rkasId, 'RKAS');
                if ((int)$rkas->tahun_anggaran !== $year) throw new Keuangan_exception('Tahun RKAS tidak sesuai dengan tanggal BKU.');
                // PMA No. 16/2020 & Permendikbud 75/2016: Anti Double Funding BOSP vs Kas Komite
                if ($sumberDana === 'Komite' && in_array(strtoupper((string)$rkas->sumber_dana), ['BOS', 'BOSP', 'BOP'], true)) {
                    throw new Keuangan_exception('Anti Double Funding (PMA 16/2020): pos kegiatan yang sudah didanai BOSP/BOS tidak boleh dibebankan ke Kas Komite.', 422, 'DOUBLE_FUNDING_BLOCKED');
                }
                $used = (int)($this->ci->db->select_sum('nominal', 'total')->from('keu_bku_transaksi')
                    ->where('id_rkas', $rkasId)->where('jenis', 'keluar')->where_in('status_approval', ['menunggu', 'disetujui'])->get()->row()->total ?? 0);
                if ($used + $amount > (int)$rkas->pagu_anggaran) throw new Keuangan_exception('Pagu RKAS tidak mencukupi untuk transaksi ini.', 422, 'BUDGET_EXCEEDED');
            }
            if ($type === 'keluar' && $sumberDana === 'Komite') {
                $bospDuplicate = $this->ci->db->from('keu_bku_transaksi')
                    ->where('tahun_anggaran', $year)
                    ->where('jenis', 'keluar')
                    ->where_in('sumber_dana', ['BOS', 'BOSP', 'BOP'])
                    ->where('LOWER(uraian)', mb_strtolower($description))
                    ->where_in('status_approval', ['menunggu', 'disetujui'])
                    ->get()->row();
                if ($bospDuplicate) {
                    throw new Keuangan_exception('Anti Double Funding (PMA 16/2020): kegiatan "' . $description . '" sudah didanai BOSP/BOS pada tahun anggaran berjalan dan dilarang dibebankan ganda ke Kas Komite.', 422, 'DOUBLE_FUNDING_BLOCKED');
                }
            }
            $tax = ($type === 'keluar' && !empty($input['hitung_pajak']))
                ? $this->calculateSpjTax($amount, [
                    'is_siplah' => !empty($input['is_siplah']),
                    'jenis_belanja' => $input['jenis_belanja'] ?? 'barang',
                    'punya_npwp' => !array_key_exists('punya_npwp', $input) || !empty($input['punya_npwp']),
                ])
                : [
                    'is_siplah' => !empty($input['is_siplah']) ? 1 : 0,
                    'jenis_belanja' => 'barang',
                    'punya_npwp' => 1,
                    'pajak_ppn' => 0, 'pajak_pph21' => 0, 'pajak_pph22' => 0, 'pajak_pph23' => 0,
                    'bea_meterai' => ($type === 'keluar' && $amount > 5000000) ? 10000 : 0,
                    'total_pajak' => 0, 'nominal_bersih' => $amount,
                ];
            $payload = [
                'tahun_anggaran' => $year, 'tanggal' => $date, 'jenis' => $type, 'id_rkas' => $rkasId,
                'sumber_dana' => $sumberDana,
                'kategori_beban' => trim((string)($input['kategori_beban'] ?? 'Operasional')),
                'nomor_bukti' => trim((string)($input['nomor_bukti'] ?? '')) ?: ('BKU-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(2)))),
                'uraian' => $description, 'nominal' => $amount,
                'is_siplah' => $tax['is_siplah'], 'jenis_belanja' => $tax['jenis_belanja'], 'punya_npwp' => $tax['punya_npwp'],
                'pajak_ppn' => $tax['pajak_ppn'], 'pajak_pph21' => $tax['pajak_pph21'], 'pajak_pph22' => $tax['pajak_pph22'],
                'pajak_pph23' => $tax['pajak_pph23'], 'bea_meterai' => $tax['bea_meterai'],
                'total_pajak' => $tax['total_pajak'], 'nominal_bersih' => $tax['nominal_bersih'],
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
