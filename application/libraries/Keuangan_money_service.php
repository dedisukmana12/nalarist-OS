<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Transactional student-finance, deposit and class-cash operations.
 * Legacy controllers/views remain untouched; this service is used only by /api/v1.
 */
class Keuangan_money_service
{
    protected $ci;
    protected $auth;
    protected $notifications;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->keu_auth;
        $this->notifications = $this->ci->keu_notifications;
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `keu_kas_kelas_audit` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `mutasi_id` INT UNSIGNED NOT NULL,
            `aksi` VARCHAR(20) NOT NULL,
            `snapshot_json` TEXT NOT NULL,
            `alasan` VARCHAR(255) NULL,
            `created_by` INT UNSIGNED NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_kka_mutasi` (`mutasi_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public static function amount($raw, string $field = 'nominal'): float
    {
        if (is_int($raw) || is_float($raw)) {
            $value = (float)$raw;
        } else {
            $text = strtoupper(trim((string)$raw));
            $text = str_replace(['RP', 'RUPIAH'], '', $text);
            $text = preg_replace('/\s+/', '', $text);
            if (!preg_match('/^[0-9]+(?:[.,][0-9]{1,2})?$/', $text)) {
                throw new Keuangan_exception('Nominal harus berupa angka lebih dari 0.');
            }
            $value = (float)str_replace(',', '.', $text);
        }
        if (!is_finite($value)) {
            throw new Keuangan_exception('Nominal harus lebih dari 0.', 422, 'INVALID_AMOUNT');
        }
        $value = round($value, 2);
        if ($value <= 0) {
            throw new Keuangan_exception('Nominal harus lebih dari 0.', 422, 'INVALID_AMOUNT');
        }
        return $value;
    }

    protected function nonNegative($raw, string $field): float
    {
        if ($raw === '' || $raw === null) return 0.0;
        $value = self::amount($raw, $field);
        return $value;
    }

    protected function dateValue($raw, string $field = 'tanggal'): string
    {
        $value = trim((string)$raw) ?: date('Y-m-d');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new Keuangan_exception('Format ' . $field . ' tidak valid (YYYY-MM-DD).');
        }
        return $value;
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
            if (!$this->ci->db->trans_status()) throw new Keuangan_exception('Transaksi keuangan gagal dibukukan.', 500, 'TRANSACTION_FAILED');
            $this->ci->db->trans_commit();
            return $result;
        } catch (Throwable $e) {
            $this->ci->db->trans_rollback();
            if ($e instanceof Keuangan_exception) throw $e;
            log_message('error', 'Keuangan transaction: ' . $e->getMessage());
            throw new Keuangan_exception('Transaksi keuangan gagal dibukukan.', 500, 'TRANSACTION_FAILED');
        }
    }

    protected function lockRow(string $table, int $id, string $notFound = 'Data tidak ditemukan.')
    {
        if (!preg_match('/^[a-z0-9_]+$/', $table)) throw new Keuangan_exception('Tabel tidak valid.', 500, 'TRANSACTION_FAILED');
        $row = $this->ci->db->query('SELECT * FROM `' . $table . '` WHERE `id` = ? LIMIT 1 FOR UPDATE', [$id])->row();
        if (!$row) throw new Keuangan_exception($notFound, 404, 'NOT_FOUND');
        return $row;
    }

    protected function ensureDepositLocked(int $studentId)
    {
        $this->ci->db->query('INSERT IGNORE INTO keu_saldo_deposit (id_siswa, saldo) VALUES (?, 0)', [$studentId]);
        return $this->ci->db->query('SELECT * FROM keu_saldo_deposit WHERE id_siswa = ? LIMIT 1 FOR UPDATE', [$studentId])->row();
    }

    protected function adjustDeposit(int $studentId, float $delta, string $type, ?int $txId, string $note, int $userId, $locked = null): float
    {
        $row = $locked ?: $this->ensureDepositLocked($studentId);
        $newBalance = round((float)$row->saldo + $delta, 2);
        if ($newBalance < 0) throw new Keuangan_exception('Saldo deposit tidak mencukupi.', 409, 'INSUFFICIENT_DEPOSIT');
        $this->assertDb((bool)$this->ci->db->where('id_siswa', $studentId)->update('keu_saldo_deposit', ['saldo' => $newBalance]), 'Saldo deposit gagal diperbarui.');
        $this->assertDb((bool)$this->ci->db->insert('keu_mutasi_saldo', [
            'id_siswa' => $studentId,
            'transaksi_id' => $txId,
            'tipe' => $type,
            'nominal' => round(abs($delta), 2),
            'keterangan' => substr($note, 0, 255),
            'created_by' => $userId,
        ]), 'Mutasi deposit gagal dicatat.');
        return $newBalance;
    }

    /* ---------------- Read projections ---------------- */

    public function options(array $period): array
    {
        return [
            'period' => $period,
            'students' => $this->ci->keu->getStudentsWithClass($period['id_tp'], $period['id_smt']),
            'classes' => $this->ci->keu->getActiveClasses($period['id_tp'], $period['id_smt']),
            'items' => $this->ci->keu->getItems(true),
            'metodes' => $this->ci->keu->getMetode(true),
            'config' => $this->ci->keu->getConfig(),
        ];
    }

    public function studentCard(int $studentId, array $period): array
    {
        $student = $this->ci->db->select('ms.id_siswa, ms.nis, ms.nama, mk.id_kelas, mk.nama_kelas')
            ->from('master_siswa ms')
            ->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . (int)$period['id_tp'] . ' AND ks.id_smt = ' . (int)$period['id_smt'], 'left')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->where('ms.id_siswa', $studentId)->get()->row();
        if (!$student) throw new Keuangan_exception('Siswa tidak ditemukan.', 404, 'NOT_FOUND');
        $tagihan = $this->ci->keu->getTagihanList($period['id_tp'], $period['id_smt'], ['id_siswa' => $studentId], 100);
        foreach ($tagihan as $row) $this->decorateInvoice($row);
        return [
            'siswa' => $student,
            'deposit' => $this->ci->keu->getStudentDeposit($studentId),
            'tagihan' => $tagihan,
            'transactions' => $this->ci->keu->getStudentTransactions($studentId, 50),
        ];
    }

    protected function decorateInvoice($row): void
    {
        $row->nominal_akhir = (float)$row->nominal_netto;
        $row->terbayar = (float)$row->total_terbayar;
        $row->sisa = round(max(0, (float)$row->nominal_netto - (float)$row->total_terbayar), 2);
    }

    public function pendingVerifications(int $limit = 100): array
    {
        $rows = $this->ci->keu->getPendingVerifications($limit);
        foreach ($rows as $row) {
            unset($row->pengirim_hp);
            $row->nominal = (float)$row->nominal_bayar;
            $row->metode = $row->nama_metode;
        }
        return $rows;
    }

    public function invoices(array $period, array $filters, int $limit = 200): array
    {
        $rows = $this->ci->keu->getTagihanList($period['id_tp'], $period['id_smt'], $filters, $limit);
        foreach ($rows as $row) $this->decorateInvoice($row);
        return $rows;
    }

    public function arrears(array $period, array $filters = []): array
    {
        $this->ci->db->select('kt.id AS tagihan_id, kt.id_siswa, kt.id_kelas, kt.item_id, kt.nominal_netto, kt.total_terbayar, kt.status, kt.periode_label, kt.jatuh_tempo, ms.nama AS nama_siswa, ms.nis, ms.nisn, mk.nama_kelas, kpi.nama AS nama_item')
            ->from('keu_tagihan kt')
            ->join('master_siswa ms', 'ms.id_siswa = kt.id_siswa', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas = kt.id_kelas', 'left')
            ->join('keu_pos_item kpi', 'kpi.id = kt.item_id', 'inner')
            ->where_in('kt.status', ['belum_bayar', 'cicil'])
            ->where('kt.id_tp', (int)$period['id_tp'])
            ->where('kt.id_smt', (int)$period['id_smt']);
        foreach (['id_kelas', 'item_id', 'id_siswa'] as $key) {
            if (!empty($filters[$key])) $this->ci->db->where('kt.' . $key, (int)$filters[$key]);
        }
        if (!empty($filters['q'])) {
            $q = trim((string)$filters['q']);
            $this->ci->db->group_start()->like('ms.nama', $q)->or_like('ms.nis', $q)->group_end();
        }
        $rows = $this->ci->db->order_by('mk.nama_kelas', 'ASC')->order_by('ms.nama', 'ASC')->order_by('kt.id', 'ASC')->get()->result();
        $students = [];
        $total = 0.0;
        $itemCount = 0;
        foreach ($rows as $row) {
            $remaining = round(max(0, (float)$row->nominal_netto - (float)$row->total_terbayar), 2);
            if ($remaining <= 0) continue;
            $studentId = (int)$row->id_siswa;
            if (!isset($students[$studentId])) {
                $parentCount = (int)$this->ci->db->from('parent_siswa')->where('id_siswa', $studentId)->count_all_results();
                $students[$studentId] = [
                    'id_siswa' => $studentId, 'nama_siswa' => $row->nama_siswa, 'nis' => $row->nis, 'nisn' => $row->nisn,
                    'nama_kelas' => $row->nama_kelas ?: '-', 'parent_count' => $parentCount, 'total_sisa' => 0.0, 'items' => [],
                ];
            }
            $students[$studentId]['items'][] = [
                'tagihan_id' => (int)$row->tagihan_id, 'nama_item' => $row->nama_item, 'periode_label' => $row->periode_label,
                'jatuh_tempo' => $row->jatuh_tempo, 'nominal_netto' => (float)$row->nominal_netto,
                'total_terbayar' => (float)$row->total_terbayar, 'sisa' => $remaining, 'status' => $row->status,
            ];
            $students[$studentId]['total_sisa'] = round($students[$studentId]['total_sisa'] + $remaining, 2);
            $total = round($total + $remaining, 2);
            $itemCount++;
        }
        $list = array_values($students);
        $rowsAlias = array_map(static function ($student) {
            $student['total_tunggakan'] = $student['total_sisa'];
            $student['jumlah_tagihan'] = count($student['items']);
            return $student;
        }, $list);
        return ['students' => $list, 'rows' => $rowsAlias, 'total_students' => count($list), 'total_items' => $itemCount, 'total_tunggakan' => $total];
    }

    public function overview(array $period): array
    {
        $filters = ['id_kelas' => (int)$this->ci->input->get('id_kelas'), 'status' => trim((string)$this->ci->input->get('status', true))];
        $bukuKas = $this->ci->keu->getBukuKasSummary();
        $bukuKas['total_masuk'] = $bukuKas['grand_total'];
        $bukuKas['total_transaksi'] = $bukuKas['grand_tx'];
        $bukuKas['hari_ini'] = (float)($this->ci->db->select_sum('nominal_bayar', 'total')->where('status', 'sah')->where('DATE(tanggal_bayar)', date('Y-m-d'))->get('keu_transaksi')->row()->total ?? 0);
        return [
            'period' => $period,
            'buku_kas' => $bukuKas,
            'pending_verifikasi' => $this->pendingVerifications(50),
            'tagihan' => $this->invoices($period, $filters, 100),
            'tunggakan' => $this->arrears($period),
            'items' => $this->ci->keu->getItems(true),
            'classes' => $this->ci->keu->getActiveClasses($period['id_tp'], $period['id_smt']),
        ];
    }

    public function report(array $filters): array
    {
        $transactions = $this->ci->keu->getRekapTransaksi($filters, 5000);
        $daily = [];
        $monthly = [];
        foreach ($transactions as $tx) {
            $day = date('Y-m-d', strtotime((string)$tx->tanggal_bayar));
            $month = date('Y-m', strtotime((string)$tx->tanggal_bayar));
            $daily[$day] = round(($daily[$day] ?? 0) + (float)$tx->nominal_bayar, 2);
            $monthly[$month] = round(($monthly[$month] ?? 0) + (float)$tx->nominal_bayar, 2);
        }
        krsort($daily);
        krsort($monthly);
        return [
            'filters' => $filters,
            'transactions' => $transactions,
            'buku_kas' => $this->ci->keu->getBukuKasSummary($filters['tgl_mulai'] ?? null, $filters['tgl_akhir'] ?? null),
            'deposits' => $this->ci->keu->getLaporanDeposit(200),
            'daily' => array_map(static function ($date, $total) { return ['tanggal' => $date, 'total' => $total]; }, array_keys($daily), array_values($daily)),
            'monthly' => array_map(static function ($month, $total) { return ['bulan' => $month, 'total' => $total]; }, array_keys($monthly), array_values($monthly)),
            'grand_total' => round(array_sum($daily), 2),
        ];
    }

    public function deposits(): array
    {
        $period = $this->auth->period();
        return $this->ci->db->select('kd.*, ms.nama AS nama_siswa, ms.nis, ms.nisn, mk.nama_kelas')
            ->from('keu_saldo_deposit kd')
            ->join('master_siswa ms', 'ms.id_siswa = kd.id_siswa', 'inner')
            ->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . (int)$period['id_tp'] . ' AND ks.id_smt = ' . (int)$period['id_smt'], 'left')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->where('kd.saldo >', 0)->order_by('kd.saldo', 'DESC')->limit(300)->get()->result();
    }

    public function depositMutations(int $studentId): array
    {
        if ($studentId <= 0) throw new Keuangan_exception('Siswa wajib dipilih.');
        return $this->ci->db->select('km.*, u.first_name AS nama_pencatat')->from('keu_mutasi_saldo km')
            ->join('users u', 'u.id = km.created_by', 'left')->where('km.id_siswa', $studentId)
            ->order_by('km.id', 'DESC')->limit(200)->get()->result();
    }

    /* ---------------- Billing and cashier mutations ---------------- */

    public function generateBilling(array $input, int $userId): array
    {
        $period = $this->auth->period();
        return $this->transactional(function () use ($input, $userId, $period) {
            $itemId = (int)($input['item_id'] ?? 0);
            $item = $this->ci->db->select('*')->from('keu_pos_item')->where('id', $itemId)->limit(1)->get()->row();
            if (!$item || (int)$item->aktif !== 1) throw new Keuangan_exception('Item pembayaran tidak ditemukan atau nonaktif.', 404, 'NOT_FOUND');
            if ($item->sifat_tagihan === 'sukarela') throw new Keuangan_exception('Item sukarela tidak dibuatkan tagihan tunggakan.');
            $classId = (int)($input['id_kelas'] ?? 0);
            if ($classId > 0) $this->auth->assertClass($this->ci->ion_auth->user()->row(), $classId, $period);
            $periodType = strtolower(trim((string)($input['periode_type'] ?? '')));
            $periodYm = trim((string)($input['periode_ym'] ?? ''));
            $periodCode = trim((string)($input['periode_code'] ?? ''));
            $label = trim((string)($input['periode_label'] ?? ''));
            $suffix = '_tp' . $period['id_tp'] . '_smt' . $period['id_smt'];

            if ($periodYm !== '') {
                if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $periodYm, $ymMatch)) {
                    throw new Keuangan_exception('Format bulan periode tidak valid (YYYY-MM).', 422, 'VALIDATION_ERROR');
                }
                $periodKey = 'spp_' . str_replace('-', '_', $periodYm) . $suffix;
                if ($label === '') {
                    $months = [
                        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
                    ];
                    $label = ($months[$ymMatch[2]] ?? $ymMatch[2]) . ' ' . $ymMatch[1];
                }
            } elseif ($periodType === 'bulanan') {
                throw new Keuangan_exception('Bulan periode (YYYY-MM) wajib diisi untuk tagihan bulanan.', 422, 'VALIDATION_ERROR');
            } elseif ($periodType === 'tahunan') {
                $periodKey = 'tahunan' . $suffix;
                if ($label === '') {
                    $label = 'Tahunan ' . (!empty($period['tahun']) ? (string)$period['tahun'] : date('Y'));
                }
            } elseif ($periodCode !== '') {
                $slugCode = trim((string)preg_replace('/[^a-zA-Z0-9]+/', '_', strtolower($periodCode)), '_');
                if ($slugCode === '') {
                    throw new Keuangan_exception('Kode periode tidak valid.', 422, 'VALIDATION_ERROR');
                }
                $maxPrefix = max(1, 40 - strlen($suffix));
                $periodKey = substr($slugCode, 0, $maxPrefix) . $suffix;
                if ($label === '') $label = $periodCode;
            } else {
                if ($label === '') throw new Keuangan_exception('Label periode wajib diisi.');
                $slug = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '_', $label));
                $maxPrefix = max(1, 40 - strlen($suffix));
                $periodKey = (strlen($slug . $suffix) > 40 ? substr($slug, 0, $maxPrefix) : $slug) . $suffix;
            }

            $due = !empty($input['jatuh_tempo']) ? $this->dateValue($input['jatuh_tempo'], 'jatuh tempo') : null;
            $this->ci->db->select('ks.id_siswa, ks.id_kelas')->from('kelas_siswa ks')
                ->join('master_siswa ms', 'ms.id_siswa = ks.id_siswa', 'inner')
                ->join('buku_induk bi', 'bi.id_siswa = ks.id_siswa', 'left')
                ->where('ks.id_tp', (int)$period['id_tp'])->where('ks.id_smt', (int)$period['id_smt'])
                ->where('COALESCE(bi.status, 1) =', 1, false);
            if ($classId > 0) $this->ci->db->where('ks.id_kelas', $classId);
            $students = $this->ci->db->order_by('ks.id_siswa')->get()->result();
            if (!$students) throw new Keuangan_exception('Tidak ada siswa pada kelas/periode dipilih.');
            $tariffs = $this->ci->keu->getTarifKelasMap($itemId);
            $created = 0;
            $skipped = 0;
            foreach ($students as $student) {
                $exists = $this->ci->db->query('SELECT id FROM keu_tagihan WHERE id_siswa = ? AND item_id = ? AND periode_key = ? LIMIT 1 FOR UPDATE', [(int)$student->id_siswa, $itemId, $periodKey])->row();
                if ($exists) { $skipped++; continue; }
                $base = isset($tariffs[(int)$student->id_kelas]) ? (float)$tariffs[(int)$student->id_kelas] : (float)$item->nominal_default;
                if ($base <= 0) throw new Keuangan_exception('Tarif item untuk kelas siswa harus lebih dari 0.');
                $discount = $this->ci->keu->calculateStudentDiscount((int)$student->id_siswa, $itemId, $period['id_tp'], $base);
                $net = round(max(0, $base - $discount), 2);
                $code = 'INV-' . date('ym') . '-' . $itemId . '-' . (int)$student->id_siswa . '-' . substr(md5($periodKey), 0, 6);
                $this->assertDb((bool)$this->ci->db->insert('keu_tagihan', [
                    'kode_tagihan' => strtoupper($code), 'id_siswa' => (int)$student->id_siswa, 'id_kelas' => (int)$student->id_kelas,
                    'id_tp' => (int)$period['id_tp'], 'id_smt' => (int)$period['id_smt'], 'item_id' => $itemId,
                    'periode_key' => $periodKey, 'periode_label' => substr($label, 0, 80), 'nominal_awal' => $base,
                    'potongan' => $discount, 'nominal_netto' => $net, 'total_terbayar' => 0, 'jatuh_tempo' => $due,
                    'status' => $net <= 0 ? 'bebas' : 'belum_bayar', 'catatan' => 'Generate API Batch 6',
                ]), 'Tagihan gagal dibuat.');
                $created++;
            }
            return ['created' => $created, 'skipped' => $skipped, 'periode_key' => $periodKey, 'periode_label' => substr($label, 0, 80)];
        });
    }

    public function payCashier(array $input, int $userId): array
    {
        $period = $this->auth->period();
        return $this->transactional(function () use ($input, $userId, $period) {
            $studentId = (int)($input['id_siswa'] ?? 0);
            $invoiceId = (int)($input['tagihan_id'] ?? 0);
            $itemId = (int)($input['item_id'] ?? 0);
            $methodId = (int)($input['metode_id'] ?? 0);
            $amount = self::amount($input['nominal_bayar'] ?? 0);
            if ($studentId <= 0 || $methodId <= 0) throw new Keuangan_exception('Siswa dan metode pembayaran wajib dipilih.');
            if (!$this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row()) throw new Keuangan_exception('Siswa tidak ditemukan.', 404, 'NOT_FOUND');
            $method = $this->ci->db->select('*')->from('keu_metode_bayar')->where('id', $methodId)->where('aktif', 1)->limit(1)->get()->row();
            if (!$method) throw new Keuangan_exception('Metode pembayaran tidak aktif.', 404, 'NOT_FOUND');
            $invoice = null;
            if ($invoiceId > 0) {
                $invoice = $this->lockRow('keu_tagihan', $invoiceId, 'Tagihan tidak ditemukan.');
                if ((int)$invoice->id_siswa !== $studentId) throw new Keuangan_exception('Tagihan tidak ditemukan atau bukan milik siswa ini.', 404, 'NOT_FOUND');
                if (in_array($invoice->status, ['lunas', 'bebas'], true)) throw new Keuangan_exception('Tagihan sudah lunas atau bebas.', 409, 'FINAL_STATE');
                $outstanding = round((float)$invoice->nominal_netto - (float)$invoice->total_terbayar, 2);
                if ($outstanding <= 0) throw new Keuangan_exception('Tagihan tidak memiliki sisa pembayaran.', 409, 'FINAL_STATE');
                if ($amount > $outstanding) throw new Keuangan_exception('Nominal melebihi sisa tagihan.', 422, 'OVERPAYMENT');
                $pending = (int)$this->ci->db->from('keu_transaksi')->where('tagihan_id', $invoiceId)->where('status', 'menunggu_verifikasi')->count_all_results();
                if ($pending > 0) throw new Keuangan_exception('Masih ada bukti pembayaran yang menunggu verifikasi untuk tagihan ini.', 409, 'PENDING_VERIFICATION');
                $itemId = (int)$invoice->item_id;
            } else {
                $item = $this->ci->db->select('*')->from('keu_pos_item')->where('id', $itemId)->where('aktif', 1)->limit(1)->get()->row();
                if (!$item || $item->sifat_tagihan !== 'sukarela') throw new Keuangan_exception('Pembayaran tanpa tagihan hanya untuk item sukarela/event.');
            }
            $useDeposit = !empty($input['pakai_deposit']);
            $depositUsed = 0.0;
            $depositRow = null;
            if ($useDeposit) {
                $depositRow = $this->ensureDepositLocked($studentId);
                $depositUsed = min($amount, max(0, (float)$depositRow->saldo));
            }
            $external = round($amount - $depositUsed, 2);
            $tender = isset($input['uang_diterima']) && $input['uang_diterima'] !== '' ? self::amount($input['uang_diterima']) : null;
            if ($method->tipe === 'tunai' && $tender !== null && $tender + 0.001 < $external) {
                throw new Keuangan_exception('Uang diterima kurang dari nominal pembayaran.', 422, 'INSUFFICIENT_TENDER');
            }
            $change = $tender !== null ? round(max(0, $tender - $external), 2) : 0.0;
            $receipt = $this->ci->keu->generateNoKwitansi();
            $this->assertDb((bool)$this->ci->db->insert('keu_transaksi', [
                'no_kwitansi' => $receipt, 'tagihan_id' => $invoiceId ?: null, 'item_id' => $itemId, 'id_siswa' => $studentId,
                'id_tp' => (int)$period['id_tp'], 'id_smt' => (int)$period['id_smt'], 'metode_id' => $methodId,
                'tanggal_bayar' => date('Y-m-d H:i:s'), 'nominal_bayar' => $external, 'nominal_diterapkan' => $amount,
                'nominal_kelebihan' => 0, 'pakai_deposit' => $depositUsed, 'sumber' => 'loket', 'status' => 'sah',
                'catatan' => substr(trim((string)($input['catatan'] ?? '')), 0, 2000), 'created_by' => $userId,
                'verified_by' => $userId, 'verified_at' => date('Y-m-d H:i:s'),
            ]), 'Pembayaran gagal disimpan.');
            $txId = (int)$this->ci->db->insert_id();
            if ($invoice) {
                $paid = round((float)$invoice->total_terbayar + $amount, 2);
                $this->assertDb((bool)$this->ci->db->where('id', $invoiceId)->update('keu_tagihan', [
                    'total_terbayar' => $paid, 'status' => $paid >= (float)$invoice->nominal_netto ? 'lunas' : 'cicil',
                ]), 'Status tagihan gagal diperbarui.');
            }
            if ($depositUsed > 0) $this->adjustDeposit($studentId, -$depositUsed, 'debit_pakai', $txId, 'Pemotongan deposit untuk ' . $receipt, $userId, $depositRow);
            return [
                'id' => $txId, 'transaksi_id' => $txId, 'no_kwitansi' => $receipt, 'nominal_diterapkan' => $amount,
                'nominal_bayar' => $external, 'pakai_deposit' => $depositUsed, 'kembalian' => $change,
            ];
        });
    }

    /** GAP-009: central audit trail; must never break the financial operation. */
    private function auditSensitive(string $action, string $type, $id, array $meta): void
    {
        try {
            $this->ci->load->library('Audit_logger');
            $this->ci->audit_logger->log($action, $type, $id, $meta);
        } catch (\Throwable $e) {
            log_message('error', 'Audit log failed (' . $action . ' ' . $type . '#' . $id . '): ' . $e->getMessage());
        }
    }

    public function voidTransaction(int $txId, string $reason, int $userId): array
    {
        return $this->transactional(function () use ($txId, $reason, $userId) {
            if (trim($reason) === '') throw new Keuangan_exception('Alasan void wajib diisi untuk jejak audit.');
            $tx = $this->lockRow('keu_transaksi', $txId, 'Transaksi tidak ditemukan.');
            if ($tx->status !== 'sah') throw new Keuangan_exception('Hanya transaksi sah yang dapat di-void.', 409, 'FINAL_STATE');
            $this->assertDb((bool)$this->ci->db->where('id', $txId)->update('keu_transaksi', [
                'status' => 'void', 'void_reason' => substr(trim($reason), 0, 255), 'void_by' => $userId, 'void_at' => date('Y-m-d H:i:s'),
            ]), 'Transaksi gagal di-void.');
            if (!empty($tx->tagihan_id)) {
                $invoice = $this->lockRow('keu_tagihan', (int)$tx->tagihan_id, 'Tagihan tidak ditemukan.');
                if ((int)$invoice->id_siswa !== (int)$tx->id_siswa) throw new Keuangan_exception('Kepemilikan tagihan tidak sesuai.', 409, 'OWNERSHIP_MISMATCH');
                $paid = round(max(0, (float)$invoice->total_terbayar - (float)$tx->nominal_diterapkan), 2);
                $this->assertDb((bool)$this->ci->db->where('id', $invoice->id)->update('keu_tagihan', [
                    'total_terbayar' => $paid, 'status' => $paid <= 0 ? 'belum_bayar' : ($paid >= (float)$invoice->nominal_netto ? 'lunas' : 'cicil'),
                ]), 'Tagihan gagal dikoreksi.');
            }
            if ((float)$tx->pakai_deposit > 0) $this->adjustDeposit((int)$tx->id_siswa, (float)$tx->pakai_deposit, 'koreksi_void', $txId, 'Pengembalian deposit akibat void ' . $tx->no_kwitansi, $userId);
            if ((float)$tx->nominal_kelebihan > 0) $this->adjustDeposit((int)$tx->id_siswa, -(float)$tx->nominal_kelebihan, 'koreksi_void', $txId, 'Pembatalan kelebihan akibat void ' . $tx->no_kwitansi, $userId);
            $this->auditSensitive('void', 'keu_transaksi', $txId, ['before_status' => 'sah', 'nominal' => $tx->nominal_diterapkan, 'no_kwitansi' => $tx->no_kwitansi ?? null, 'reason' => substr(trim($reason), 0, 255), 'by' => $userId]);
            return ['id' => $txId, 'status' => 'void'];
        });
    }

    public function verifyPayment(int $txId, bool $approve, string $reason, int $userId): array
    {
        return $this->transactional(function () use ($txId, $approve, $reason, $userId) {
            $tx = $this->lockRow('keu_transaksi', $txId, 'Transaksi tidak ditemukan.');
            if ($tx->status !== 'menunggu_verifikasi') throw new Keuangan_exception('Transaksi sudah memiliki keputusan akhir.', 409, 'FINAL_STATE');
            if (!$approve && trim($reason) === '') throw new Keuangan_exception('Alasan penolakan wajib diisi.');
            if ($approve) {
                $amount = self::amount($tx->nominal_bayar);
                if (empty($tx->bukti_file)) throw new Keuangan_exception('Bukti pembayaran tidak tersedia.', 409, 'MISSING_PROOF');
                if (!empty($tx->tagihan_id)) {
                    $invoice = $this->lockRow('keu_tagihan', (int)$tx->tagihan_id, 'Tagihan tidak ditemukan.');
                    if ((int)$invoice->id_siswa !== (int)$tx->id_siswa || (int)$invoice->item_id !== (int)$tx->item_id) {
                        throw new Keuangan_exception('Kepemilikan tagihan/item tidak sesuai.', 409, 'OWNERSHIP_MISMATCH');
                    }
                    if (in_array($invoice->status, ['lunas', 'bebas'], true)) throw new Keuangan_exception('Tagihan sudah lunas atau bebas.', 409, 'FINAL_STATE');
                    $outstanding = round((float)$invoice->nominal_netto - (float)$invoice->total_terbayar, 2);
                    if ($amount > $outstanding) throw new Keuangan_exception('Nominal bukti melebihi sisa tagihan.', 422, 'OVERPAYMENT');
                    $paid = round((float)$invoice->total_terbayar + $amount, 2);
                    $this->assertDb((bool)$this->ci->db->where('id', $invoice->id)->update('keu_tagihan', [
                        'total_terbayar' => $paid, 'status' => $paid >= (float)$invoice->nominal_netto ? 'lunas' : 'cicil',
                    ]), 'Tagihan gagal diperbarui.');
                }
                $this->assertDb((bool)$this->ci->db->where('id', $txId)->update('keu_transaksi', [
                    'nominal_diterapkan' => $amount, 'nominal_kelebihan' => 0, 'status' => 'sah',
                    'verified_by' => $userId, 'verified_at' => date('Y-m-d H:i:s'),
                ]), 'Verifikasi gagal disimpan.');
            } else {
                $this->assertDb((bool)$this->ci->db->where('id', $txId)->update('keu_transaksi', [
                    'status' => 'ditolak', 'void_reason' => substr(trim($reason), 0, 255),
                    'verified_by' => $userId, 'verified_at' => date('Y-m-d H:i:s'),
                ]), 'Penolakan gagal disimpan.');
            }
            if ($tx->sumber === 'orangtua') $this->ci->keu_notifications->paymentDecision($tx, $approve, $reason, $userId);
            $this->auditSensitive($approve ? 'verify_approve' : 'verify_reject', 'keu_transaksi', $txId, ['nominal' => $tx->nominal_bayar, 'reason' => substr(trim($reason), 0, 255), 'by' => $userId]);
            return ['id' => $txId, 'approved' => $approve, 'status' => $approve ? 'sah' : 'ditolak'];
        });
    }

    public function receipt(int $txId)
    {
        $tx = $this->ci->keu->getReceiptById($txId);
        if (!$tx) throw new Keuangan_exception('Kwitansi tidak ditemukan.', 404, 'NOT_FOUND');
        return $tx;
    }

    public function mutateDeposit(array $input, int $userId): array
    {
        return $this->transactional(function () use ($input, $userId) {
            $studentId = (int)($input['id_siswa'] ?? 0);
            $type = (string)($input['tipe'] ?? '');
            $amount = self::amount($input['nominal'] ?? 0);
            $reason = trim((string)($input['alasan'] ?? ''));
            if ($studentId <= 0 || !$this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row()) throw new Keuangan_exception('Siswa tidak ditemukan.', 404, 'NOT_FOUND');
            if ($reason === '') throw new Keuangan_exception('Alasan mutasi deposit wajib diisi.');
            $deposit = $this->ensureDepositLocked($studentId);
            if ($type === 'kredit') $delta = $amount;
            elseif ($type === 'debit_refund') $delta = -$amount;
            elseif ($type === 'koreksi') $delta = ((float)($input['delta'] ?? 0) < 0 ? -1 : 1) * $amount;
            else throw new Keuangan_exception('Tipe mutasi deposit tidak valid.');
            $enumType = $type === 'kredit' ? 'kredit_kelebihan' : ($type === 'debit_refund' ? 'debit_refund' : 'koreksi_void');
            $balance = $this->adjustDeposit($studentId, $delta, $enumType, null, $reason, $userId, $deposit);
            return ['id_siswa' => $studentId, 'saldo' => $balance, 'tipe' => $type];
        });
    }

    public function blastArrears(array $filters, int $userId, string $note): array
    {
        $period = $this->auth->period();
        return $this->transactional(function () use ($period, $filters, $userId, $note) {
            $report = $this->arrears($period, $filters);
            if (!$report['students']) throw new Keuangan_exception('Tidak ada tunggakan yang cocok dengan filter.');
            return $this->ci->keu_notifications->arrearsBlast($report, $userId, $note);
        });
    }

    /* ---------------- Master data ---------------- */

    public function master(array $period): array
    {
        return [
            'period' => $period, 'config' => $this->ci->keu->getConfig(), 'items' => $this->ci->keu->getItems(false),
            'metodes' => $this->ci->keu->getMetode(false), 'keringanan' => $this->ci->keu->getKeringananList($period['id_tp']),
            'classes' => $this->ci->keu->getActiveClasses($period['id_tp'], $period['id_smt']),
            'students' => $this->ci->keu->getStudentsWithClass($period['id_tp'], $period['id_smt']),
        ];
    }

    public function saveItem(array $input): array
    {
        return $this->transactional(function () use ($input) {
            $id = (int)($input['id'] ?? 0);
            $code = strtoupper(trim((string)($input['kode'] ?? '')));
            $name = trim((string)($input['nama'] ?? ''));
            $periodType = in_array($input['jenis_periode'] ?? '', ['mingguan', 'bulanan', 'tahunan', 'sekali_bayar', 'bebas'], true) ? $input['jenis_periode'] : 'bulanan';
            $nature = in_array($input['sifat_tagihan'] ?? '', ['wajib', 'sukarela'], true) ? $input['sifat_tagihan'] : 'wajib';
            $amount = self::amount($input['nominal_default'] ?? 0);
            if ($code === '' || $name === '') throw new Keuangan_exception('Kode dan nama item wajib diisi.');
            $duplicate = $this->ci->db->from('keu_pos_item')->where('kode', $code);
            if ($id > 0) $duplicate->where('id !=', $id);
            if ($duplicate->get()->row()) throw new Keuangan_exception('Kode item sudah digunakan.', 409, 'DUPLICATE');
            $payload = [
                'kode' => $code, 'nama' => $name, 'jenis_periode' => $periodType, 'sifat_tagihan' => $nature,
                'nominal_default' => $amount, 'jatuh_tempo_hari' => max(1, min(28, (int)($input['jatuh_tempo_hari'] ?? 10))),
                'boleh_cicil' => !empty($input['boleh_cicil']) ? 1 : 0, 'keterangan' => trim((string)($input['keterangan'] ?? '')),
                'aktif' => isset($input['aktif']) ? (!empty($input['aktif']) ? 1 : 0) : 1,
            ];
            if ($id > 0) {
                $this->assertDb((bool)$this->ci->db->where('id', $id)->update('keu_pos_item', $payload), 'Item gagal diperbarui.');
            } else {
                $this->assertDb((bool)$this->ci->db->insert('keu_pos_item', $payload), 'Item gagal disimpan.');
                $id = (int)$this->ci->db->insert_id();
            }
            return ['id' => $id];
        });
    }

    public function deleteItem(int $id): void
    {
        $this->transactional(function () use ($id) {
            if (!$this->ci->db->get_where('keu_pos_item', ['id' => $id])->row()) throw new Keuangan_exception('Item tidak ditemukan.', 404, 'NOT_FOUND');
            $this->assertDb((bool)$this->ci->db->where('id', $id)->update('keu_pos_item', ['aktif' => 0]), 'Item gagal dinonaktifkan.');
        });
    }

    public function tariffs(int $itemId): array
    {
        if (!$this->ci->db->get_where('keu_pos_item', ['id' => $itemId])->row()) throw new Keuangan_exception('Item tidak ditemukan.', 404, 'NOT_FOUND');
        return $this->ci->keu->getTarifKelasMap($itemId);
    }

    public function saveTariffs(array $input): array
    {
        $period = $this->auth->period();
        return $this->transactional(function () use ($input, $period) {
            $itemId = (int)($input['item_id'] ?? 0);
            if (!$this->ci->db->get_where('keu_pos_item', ['id' => $itemId])->row()) throw new Keuangan_exception('Item tidak ditemukan.', 404, 'NOT_FOUND');
            $tariffs = $input['tarif'] ?? $input['rows'] ?? [];
            if (!is_array($tariffs)) throw new Keuangan_exception('Data tarif tidak valid.');
            $this->assertDb((bool)$this->ci->db->where('item_id', $itemId)->delete('keu_pos_tarif_kelas'), 'Tarif lama gagal dihapus.');
            foreach ($tariffs as $classId => $rawAmount) {
                $classId = (int)$classId;
                $amount = self::amount($rawAmount);
                $this->auth->assertClass($this->ci->ion_auth->user()->row(), $classId, $period);
                $this->assertDb((bool)$this->ci->db->insert('keu_pos_tarif_kelas', ['item_id' => $itemId, 'id_kelas' => $classId, 'nominal' => $amount]), 'Tarif gagal disimpan.');
            }
            return ['item_id' => $itemId];
        });
    }

    public function saveMethod(array $input, ?string $qrisPath): array
    {
        return $this->transactional(function () use ($input, $qrisPath) {
            $id = (int)($input['id'] ?? 0);
            $code = strtoupper(trim((string)($input['kode'] ?? '')));
            $name = trim((string)($input['nama'] ?? ''));
            $type = in_array($input['tipe'] ?? '', ['tunai', 'transfer', 'qris', 'ewallet', 'gateway'], true) ? $input['tipe'] : 'transfer';
            if ($code === '' || $name === '') throw new Keuangan_exception('Kode dan nama metode wajib diisi.');
            $duplicate = $this->ci->db->from('keu_metode_bayar')->where('kode', $code);
            if ($id > 0) $duplicate->where('id !=', $id);
            if ($duplicate->get()->row()) throw new Keuangan_exception('Kode metode sudah digunakan.', 409, 'DUPLICATE');
            $payload = [
                'kode' => $code, 'nama' => $name, 'tipe' => $type, 'nomor_tujuan' => trim((string)($input['nomor_tujuan'] ?? '')),
                'atas_nama' => trim((string)($input['atas_nama'] ?? '')), 'instruksi' => trim((string)($input['instruksi'] ?? '')),
                'tampil_di_ortu' => !empty($input['tampil_di_ortu']) ? 1 : 0, 'aktif' => isset($input['aktif']) ? (!empty($input['aktif']) ? 1 : 0) : 1,
            ];
            if ($qrisPath) $payload['qris_image'] = $qrisPath;
            if ($id > 0) {
                if (!$this->ci->db->get_where('keu_metode_bayar', ['id' => $id])->row()) throw new Keuangan_exception('Metode tidak ditemukan.', 404, 'NOT_FOUND');
                $this->assertDb((bool)$this->ci->db->where('id', $id)->update('keu_metode_bayar', $payload), 'Metode gagal diperbarui.');
            } else {
                $this->assertDb((bool)$this->ci->db->insert('keu_metode_bayar', $payload), 'Metode gagal disimpan.');
                $id = (int)$this->ci->db->insert_id();
            }
            return ['id' => $id];
        });
    }

    public function deleteMethod(int $id): void
    {
        $this->transactional(function () use ($id) {
            if (!$this->ci->db->get_where('keu_metode_bayar', ['id' => $id])->row()) throw new Keuangan_exception('Metode tidak ditemukan.', 404, 'NOT_FOUND');
            $this->assertDb((bool)$this->ci->db->where('id', $id)->update('keu_metode_bayar', ['aktif' => 0]), 'Metode gagal dinonaktifkan.');
        });
    }

    public function saveDiscount(array $input): array
    {
        return $this->transactional(function () use ($input) {
            $id = (int)($input['id'] ?? 0);
            $studentId = (int)($input['id_siswa'] ?? 0);
            $itemId = (int)($input['item_id'] ?? 0) ?: null;
            $type = in_array($input['tipe_potongan'] ?? '', ['persen', 'nominal'], true) ? $input['tipe_potongan'] : 'persen';
            $amount = self::amount($input['nilai'] ?? 0);
            $reason = trim((string)($input['alasan'] ?? ''));
            if ($studentId <= 0 || !$this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row()) throw new Keuangan_exception('Siswa tidak ditemukan.', 404, 'NOT_FOUND');
            if ($itemId && !$this->ci->db->get_where('keu_pos_item', ['id' => $itemId])->row()) throw new Keuangan_exception('Item tidak ditemukan.', 404, 'NOT_FOUND');
            if ($reason === '') throw new Keuangan_exception('Alasan keringanan wajib diisi.');
            if ($type === 'persen' && $amount > 100) throw new Keuangan_exception('Potongan persen maksimal 100.');
            $payload = [
                'id_siswa' => $studentId, 'item_id' => $itemId, 'id_tp' => (int)$input['id_tp'] ?: null,
                'tipe_potongan' => $type, 'nilai' => $amount, 'alasan' => $reason, 'aktif' => isset($input['aktif']) ? (!empty($input['aktif']) ? 1 : 0) : 1,
            ];
            if ($id > 0) {
                if (!$this->ci->db->get_where('keu_keringanan', ['id' => $id])->row()) throw new Keuangan_exception('Keringanan tidak ditemukan.', 404, 'NOT_FOUND');
                $this->assertDb((bool)$this->ci->db->where('id', $id)->update('keu_keringanan', $payload), 'Keringanan gagal diperbarui.');
            } else {
                $this->assertDb((bool)$this->ci->db->insert('keu_keringanan', $payload), 'Keringanan gagal disimpan.');
                $id = (int)$this->ci->db->insert_id();
            }
            return ['id' => $id];
        });
    }

    public function deleteDiscount(int $id): void
    {
        $this->transactional(function () use ($id) {
            if (!$this->ci->db->get_where('keu_keringanan', ['id' => $id])->row()) throw new Keuangan_exception('Keringanan tidak ditemukan.', 404, 'NOT_FOUND');
            $this->assertDb((bool)$this->ci->db->where('id', $id)->update('keu_keringanan', ['aktif' => 0]), 'Keringanan gagal dihapus.');
        });
    }

    public function saveConfig(array $input): array
    {
        return $this->transactional(function () use ($input) {
            $prefix = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', (string)($input['kwitansi_prefix'] ?? ''))) ?: 'KWT-NOS';
            foreach (['walikelas_lihat_tagihan', 'kas_kelas_aktif', 'ortu_lihat_kas_kelas', 'auto_apply_deposit'] as $key) {
                $value = !empty($input[$key]) ? '1' : '0';
                $this->assertDb((bool)$this->ci->db->where('cfg_key', $key)->update('keu_config', ['cfg_val' => $value]), 'Kebijakan gagal disimpan.');
            }
            $this->assertDb((bool)$this->ci->db->where('cfg_key', 'kwitansi_prefix')->update('keu_config', ['cfg_val' => $prefix]), 'Prefix kwitansi gagal disimpan.');
            return $this->ci->keu->getConfig();
        });
    }

    /* ---------------- Ring-fenced class cash ---------------- */

    public function classCash($user, int $requestedClassId): array
    {
        $period = $this->auth->period();
        $classId = $this->auth->resolveClass($user, $requestedClassId, $period);
        $class = $this->ci->db->get_where('master_kelas', [
            'id_kelas' => $classId, 'id_tp' => (int)$period['id_tp'], 'id_smt' => (int)$period['id_smt'],
        ])->row();
        $allClasses = $this->auth->classes($user, $period);
        $recap = [];
        foreach ($allClasses as $item) {
            $summary = $this->ci->keu->getKasKelasSummary((int)$item->id_kelas, $period['id_tp'], $period['id_smt']);
            $recap[] = array_merge((array)$item, $summary);
        }
        return [
            'period' => $period, 'classes' => $allClasses, 'selected_kelas_id' => $classId, 'selected_kelas' => $class,
            'summary' => $this->ci->keu->getKasKelasSummary($classId, $period['id_tp'], $period['id_smt']),
            'mutasi' => $this->ci->keu->getKasKelasMutasi($classId, $period['id_tp'], $period['id_smt'], 200),
            'students' => $this->ci->keu->getStudentsByClass($classId, $period['id_tp'], $period['id_smt']),
            'recap' => $recap, 'config' => $this->ci->keu->getConfig(),
            'can_manage' => $this->auth->studentManager($user),
        ];
    }

    public function saveClassMutation($user, array $input, ?string $proofPath, int $userId): array
    {
        $period = $this->auth->period();
        $config = $this->ci->keu->getConfig();
        if (($config['kas_kelas_aktif'] ?? '1') !== '1') throw new Keuangan_exception('Kas Kelas sedang dinonaktifkan.', 403, 'FEATURE_DISABLED');
        $classId = (int)($input['id_kelas'] ?? 0);
        $this->auth->assertClass($user, $classId, $period);
        $type = (string)($input['tipe'] ?? '');
        if (!in_array($type, ['masuk_iuran', 'masuk_lain', 'keluar'], true)) throw new Keuangan_exception('Tipe mutasi kas kelas tidak valid.');
        $amount = self::amount($input['nominal'] ?? 0);
        $note = trim((string)($input['keterangan'] ?? ''));
        if ($note === '') throw new Keuangan_exception('Keterangan mutasi wajib diisi.');
        $studentId = $type === 'masuk_iuran' ? (int)($input['id_siswa'] ?? 0) : null;
        if ($type === 'masuk_iuran') {
            $member = $this->ci->db->get_where('kelas_siswa', ['id_siswa' => $studentId, 'id_kelas' => $classId, 'id_tp' => (int)$period['id_tp'], 'id_smt' => (int)$period['id_smt']])->row();
            if (!$member) throw new Keuangan_exception('Siswa bukan anggota kelas ini.', 422, 'OWNERSHIP_MISMATCH');
        }
        $date = $this->dateValue($input['tanggal'] ?? date('Y-m-d'));
        return $this->transactional(function () use ($classId, $period, $type, $studentId, $date, $amount, $note, $proofPath, $userId) {
            $this->assertDb((bool)$this->ci->db->insert('keu_kas_kelas_mutasi', [
                'id_kelas' => $classId, 'id_tp' => (int)$period['id_tp'], 'id_smt' => (int)$period['id_smt'],
                'tipe' => $type, 'id_siswa' => $studentId, 'tanggal' => $date, 'nominal' => $amount,
                'keterangan' => substr($note, 0, 255), 'bukti_file' => $proofPath, 'created_by' => $userId,
            ]), 'Mutasi kas kelas gagal disimpan.');
            $id = (int)$this->ci->db->insert_id();
            $this->assertDb((bool)$this->ci->db->insert('keu_kas_kelas_audit', [
                'mutasi_id' => $id, 'aksi' => 'create', 'snapshot_json' => json_encode([
                    'id_kelas' => $classId, 'tipe' => $type, 'id_siswa' => $studentId, 'tanggal' => $date, 'nominal' => $amount, 'keterangan' => $note,
                ], JSON_UNESCAPED_UNICODE), 'created_by' => $userId,
            ]), 'Audit kas kelas gagal disimpan.');
            return ['id' => $id];
        });
    }

    public function deleteClassMutation($user, int $id, string $reason, int $userId): void
    {
        $period = $this->auth->period();
        $this->transactional(function () use ($user, $id, $reason, $userId, $period) {
            $row = $this->lockRow('keu_kas_kelas_mutasi', $id, 'Mutasi kas kelas tidak ditemukan.');
            $this->auth->assertClass($user, (int)$row->id_kelas, $period);
            if ((int)$row->id_tp !== (int)$period['id_tp'] || (int)$row->id_smt !== (int)$period['id_smt']) throw new Keuangan_exception('Mutasi bukan periode aktif.', 409, 'FINAL_STATE');
            if (trim($reason) === '') throw new Keuangan_exception('Alasan penghapusan wajib diisi.');
            $this->assertDb((bool)$this->ci->db->insert('keu_kas_kelas_audit', [
                'mutasi_id' => $id, 'aksi' => 'delete', 'snapshot_json' => json_encode($row, JSON_UNESCAPED_UNICODE),
                'alasan' => substr(trim($reason), 0, 255), 'created_by' => $userId,
            ]), 'Audit penghapusan gagal disimpan.');
            $this->assertDb((bool)$this->ci->db->where('id', $id)->delete('keu_kas_kelas_mutasi'), 'Mutasi gagal dihapus.');
        });
    }
}
