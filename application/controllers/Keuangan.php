<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Keuangan — NOS Finance Controller (Fase A: Master Item, Metode Bayar, Keringanan & Kebijakan Sekolah)
 * Roles: Admin & Bendahara Sekolah
 */
class Keuangan extends CI_Controller
{
    private $isAdmin = false;
    private $isBendahara = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->library(['ion_auth']);
        $this->load->helper(['url', 'form']);
        $this->load->model('Keuangan_model', 'keu');
        $this->load->model('Dashboard_model', 'dashboard');

        if (!$this->ion_auth->logged_in()) {
            if ($this->input->is_ajax_request()) {
                $this->outputJson(['status' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
                exit;
            }
            redirect('auth');
            exit;
        }

        $this->isAdmin     = (bool)$this->ion_auth->in_group('admin');
        $this->isBendahara = (bool)$this->ion_auth->in_group('bendahara');

        if (!$this->isAdmin && !$this->isBendahara) {
            if ($this->input->is_ajax_request()) {
                $this->outputJson(['status' => false, 'message' => 'Akses ditolak. Khusus Admin & Bendahara.'], 403);
                exit;
            }
            redirect('dashboard');
            exit;
        }
    }

    private function outputJson($payload, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }

    private function renderAdminView($view, $data)
    {
        $user = $this->ion_auth->user()->row();
        $data['user']       = $user;
        $data['setting']    = $this->dashboard->getSetting();
        $data['tp']         = $this->dashboard->getTahun();
        $data['tp_active']  = $this->dashboard->getTahunActive();
        $data['smt']        = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        if ($this->isAdmin) {
            $data['profile'] = $this->dashboard->getProfileAdmin($user->id);
            $this->load->view('_templates/dashboard/_header.php', $data);
            $this->load->view($view, $data);
            $this->load->view('_templates/dashboard/_footer.php');
        } else {
            $idTp  = $data['tp_active'] ? (int)$data['tp_active']->id_tp : 0;
            $idSmt = $data['smt_active'] ? (int)$data['smt_active']->id_smt : 0;
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $idTp, $idSmt);
            $this->load->view('members/guru/templates/header.php', $data);
            $this->load->view($view, $data);
            $this->load->view('members/guru/templates/footer.php');
        }
    }

    /**
     * Default entry -> Loket Kasir Pembayaran (Fase B)
     */
    public function index()
    {
        $this->kasir();
    }

    /* ---------------- FASE B: Tagihan Massal, Loket Kasir, Void & Kwitansi ---------------- */
    public function tagihan()
    {
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $filters = [
            'id_kelas' => (int)$this->input->get('id_kelas'),
            'item_id'  => (int)$this->input->get('item_id'),
            'status'   => trim((string)$this->input->get('status', true)),
        ];

        $data = [
            'judul'    => 'Tagihan Siswa',
            'subjudul' => 'Generate Tagihan Massal & Pantauan Status Pembayaran',
            'items'    => $this->keu->getItems(true),
            'classes'  => $this->keu->getActiveClasses($idTp, $idSmt),
            'tagihan'  => $this->keu->getTagihanList($idTp, $idSmt, $filters, 200),
            'filters'  => $filters,
        ];

        $this->renderAdminView('keuangan/tagihan.php', $data);
    }

    public function generate_tagihan()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $itemId       = (int)$this->input->post('item_id');
        $idKelas      = (int)$this->input->post('id_kelas') ?: null;
        $periodeLabel = trim((string)$this->input->post('periode_label', true));
        $jatuhTempo   = trim((string)$this->input->post('jatuh_tempo', true)) ?: null;

        if ($itemId <= 0 || $periodeLabel === '') {
            $this->outputJson(['status' => false, 'message' => 'Item pembayaran dan label periode wajib diisi (mis. November 2026 / Event Perpisahan).']);
            return;
        }

        $periodeKey = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $periodeLabel)) . '_tp' . $idTp;
        $res = $this->keu->generateTagihanBulk($itemId, $idTp, $idSmt, $periodeKey, $periodeLabel, $jatuhTempo, $idKelas);
        $this->outputJson($res);
    }

    public function kasir()
    {
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $data = [
            'judul'        => 'Loket Kasir Pembayaran',
            'subjudul'     => 'Pembayaran Tunai, Cicilan, Sukarela/Event, Saldo Deposit & Kwitansi',
            'config'       => $this->keu->getConfig(),
            'students'     => $this->keu->getStudentsWithClass($idTp, $idSmt),
            'items'        => $this->keu->getItems(true),
            'metodes'      => $this->keu->getMetode(true),
            'recent_tx'    => $this->keu->getRecentTransactions(30),
        ];

        $this->renderAdminView('keuangan/kasir.php', $data);
    }

    public function student_card($idSiswa = 0)
    {
        $idSiswa = (int)$idSiswa;
        $tp      = $this->dashboard->getTahunActive();
        $smt     = $this->dashboard->getSemesterActive();
        $idTp    = $tp ? (int)$tp->id_tp : 0;
        $idSmt   = $smt ? (int)$smt->id_smt : 0;

        $siswa = $this->db->select('ms.id_siswa, ms.nis, ms.nama, mk.nama_kelas')
            ->from('master_siswa ms')
            ->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . $idTp . ' AND ks.id_smt = ' . $idSmt, 'left')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->where('ms.id_siswa', $idSiswa)
            ->get()
            ->row();

        if (!$siswa) {
            $this->outputJson(['status' => false, 'message' => 'Siswa tidak ditemukan.'], 404);
            return;
        }

        $this->outputJson([
            'status'       => true,
            'siswa'        => $siswa,
            'deposit'      => $this->keu->getStudentDeposit($idSiswa),
            'tagihan'      => $this->keu->getTagihanList($idTp, $idSmt, ['id_siswa' => $idSiswa], 100),
            'transactions' => $this->keu->getStudentTransactions($idSiswa, 40),
        ]);
    }

    public function bayar()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $user  = $this->ion_auth->user()->row();
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();

        $res = $this->keu->recordCashierPayment([
            'id_siswa'      => (int)$this->input->post('id_siswa'),
            'tagihan_id'    => (int)$this->input->post('tagihan_id'),
            'item_id'       => (int)$this->input->post('item_id'),
            'metode_id'     => (int)$this->input->post('metode_id'),
            'nominal_bayar' => (float)preg_replace('/[^0-9.]/', '', (string)$this->input->post('nominal_bayar')),
            'pakai_deposit' => (int)$this->input->post('pakai_deposit') === 1,
            'catatan'       => trim((string)$this->input->post('catatan', true)),
            'user_id'       => (int)$user->id,
            'id_tp'         => $tp ? (int)$tp->id_tp : 0,
            'id_smt'        => $smt ? (int)$smt->id_smt : 0,
        ]);

        $this->outputJson($res);
    }

    public function void_transaksi()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $user   = $this->ion_auth->user()->row();
        $txId   = (int)$this->input->post('id');
        $reason = trim((string)$this->input->post('reason', true));
        $res    = $this->keu->voidTransaction($txId, $reason, $user->id);
        $this->outputJson($res);
    }

    public function kwitansi($txId = 0)
    {
        $tx = $this->keu->getReceiptById((int)$txId);
        if (!$tx) {
            show_404();
            return;
        }
        $data = [
            'tx'      => $tx,
            'setting' => $this->dashboard->getSetting(),
        ];
        $this->load->view('keuangan/kwitansi.php', $data);
    }

    /* ---------------- FASE C: Antrean Verifikasi Bukti Bayar Orang Tua ---------------- */
    public function verifikasi()
    {
        $data = [
            'judul'    => 'Verifikasi Bukti Pembayaran',
            'subjudul' => 'Antrean Bukti Transfer, QRIS & E-Wallet dari Portal Orang Tua',
            'pending'  => $this->keu->getPendingVerifications(100),
        ];
        $this->renderAdminView('keuangan/verifikasi.php', $data);
    }

    public function proses_verifikasi()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $user    = $this->ion_auth->user()->row();
        $txId    = (int)$this->input->post('id');
        $approve = ((string)$this->input->post('aksi', true) === 'setuju');
        $note    = trim((string)$this->input->post('catatan', true));

        $batchRef = trim((string)$this->input->post('batch_ref', true));
        if ($batchRef !== '') {
            $res = $this->keu->verifyBatch($batchRef, $approve, $user->id, $note);
        } else {
            $res = $this->keu->verifyAndNotify($txId, $approve, $user->id, $note);
        }
        $this->outputJson($res);
    }

    /* ---------------- FASE D: Laporan Tunggakan, Blast Reminder & Rekapitulasi ---------------- */

    /**
     * Laporan Tunggakan Siswa & 1-Click Reminder
     */
    public function tunggakan()
    {
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $filters = [
            'id_kelas' => (int)$this->input->get('id_kelas'),
            'item_id'  => (int)$this->input->get('item_id'),
            'q'        => trim((string)$this->input->get('q', true)),
        ];

        $report = $this->keu->getLaporanTunggakan($idTp, $idSmt, $filters);

        $data = [
            'judul'    => 'Laporan Tunggakan Siswa',
            'subjudul' => 'Monitoring Siswa yang Memiliki Sisa Tagihan & Pengingat SPP ke Orang Tua',
            'report'   => $report,
            'classes'  => $this->keu->getActiveClasses($idTp, $idSmt),
            'items'    => $this->keu->getItems(true),
            'filters'  => $filters,
        ];
        $this->renderAdminView('keuangan/laporan_tunggakan.php', $data);
    }

    /**
     * Kirim Pengingat Tunggakan (1-Click Blast)
     */
    public function blast_tunggakan()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $user  = $this->ion_auth->user()->row();
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $singleSiswaId = (int)$this->input->post('id_siswa');
        $filters = [
            'id_kelas' => (int)$this->input->post('id_kelas'),
            'item_id'  => (int)$this->input->post('item_id'),
        ];
        if ($singleSiswaId > 0) {
            $filters['q'] = ''; // target directly in model if passed
            // override report logic to single student
        }

        $customNote = trim((string)$this->input->post('catatan_sekolah', true));

        // Delegate to model blast
        $res = $this->keu->blastTunggakanReminder($idTp, $idSmt, $singleSiswaId > 0 ? ['id_siswa' => $singleSiswaId] : $filters, $user->id, $customNote);
        $this->outputJson($res);
    }

    /**
     * Rekapitulasi Pembayaran & Buku Kas Masuk
     */
    public function rekap()
    {
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $tglMulai = $this->input->get('tgl_mulai') ?: date('Y-m-01');
        $tglAkhir = $this->input->get('tgl_akhir') ?: date('Y-m-d');

        $filters = [
            'tgl_mulai' => $tglMulai,
            'tgl_akhir' => $tglAkhir,
            'metode_id' => (int)$this->input->get('metode_id'),
            'item_id'   => (int)$this->input->get('item_id'),
            'id_kelas'  => (int)$this->input->get('id_kelas'),
            'q'         => trim((string)$this->input->get('q', true)),
        ];

        $transactions = $this->keu->getRekapTransaksi($filters, 500);
        $bukuKas      = $this->keu->getBukuKasSummary($tglMulai, $tglAkhir);
        $deposits     = $this->keu->getLaporanDeposit(50);

        $data = [
            'judul'        => 'Rekapitulasi Keuangan & Buku Kas',
            'subjudul'     => 'Laporan Penerimaan Kas Sekolah per Periode, Metode Pembayaran & Deposit Siswa',
            'transactions' => $transactions,
            'buku_kas'     => $bukuKas,
            'deposits'     => $deposits,
            'classes'      => $this->keu->getActiveClasses($idTp, $idSmt),
            'items'        => $this->keu->getItems(false),
            'metodes'      => $this->keu->getMetode(false),
            'filters'      => $filters,
        ];
        $this->renderAdminView('keuangan/rekap.php', $data);
    }

    /**
     * Export CSV Laporan Rekapitulasi / Tunggakan
     */
    public function export_csv()
    {
        $type = $this->input->get('type');
        $tp   = $this->dashboard->getTahunActive();
        $smt  = $this->dashboard->getSemesterActive();
        $idTp = $tp ? (int)$tp->id_tp : 0;
        $idSmt= $smt ? (int)$smt->id_smt : 0;

        if ($type === 'tunggakan') {
            $filters = [
                'id_kelas' => (int)$this->input->get('id_kelas'),
                'item_id'  => (int)$this->input->get('item_id'),
                'q'        => trim((string)$this->input->get('q', true)),
            ];
            $report = $this->keu->getLaporanTunggakan($idTp, $idSmt, $filters);

            $filename = 'Laporan_Tunggakan_Siswa_' . date('Ymd_His') . '.csv';
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=' . $filename);
            $out = fopen('php://output', 'w');
            fputcsv($out, ['NIS', 'Nama Siswa', 'Kelas', 'Nama Item', 'Periode', 'Jatuh Tempo', 'Nominal Tagihan', 'Terbayar', 'Sisa Tunggakan']);

            foreach ($report['students'] as $st) {
                foreach ($st['items'] as $it) {
                    fputcsv($out, [
                        $st['nis'],
                        $st['nama_siswa'],
                        $st['nama_kelas'],
                        $it['nama_item'],
                        $it['periode_label'],
                        $it['jatuh_tempo'],
                        $it['nominal_netto'],
                        $it['total_terbayar'],
                        $it['sisa'],
                    ]);
                }
            }
            fclose($out);
            exit;
        } else {
            // Rekap Transaksi
            $tglMulai = $this->input->get('tgl_mulai') ?: date('Y-m-01');
            $tglAkhir = $this->input->get('tgl_akhir') ?: date('Y-m-d');
            $filters = [
                'tgl_mulai' => $tglMulai,
                'tgl_akhir' => $tglAkhir,
                'metode_id' => (int)$this->input->get('metode_id'),
                'item_id'   => (int)$this->input->get('item_id'),
                'id_kelas'  => (int)$this->input->get('id_kelas'),
                'q'         => trim((string)$this->input->get('q', true)),
            ];
            $rows = $this->keu->getRekapTransaksi($filters, 0);

            $filename = 'Rekap_Penerimaan_Keuangan_' . date('Ymd_His') . '.csv';
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=' . $filename);
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No Kwitansi', 'Tanggal Bayar', 'NIS', 'Nama Siswa', 'Kelas', 'Item Pembayaran', 'Periode', 'Metode Bayar', 'Nominal Masuk', 'Diterapkan', 'Kelebihan', 'Kasir / Pencatat']);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->no_kwitansi,
                    $r->tanggal_bayar,
                    $r->nis,
                    $r->nama_siswa,
                    $r->nama_kelas ?: '-',
                    $r->nama_item,
                    $r->periode_label ?: 'Sukarela',
                    $r->nama_metode,
                    $r->nominal_bayar,
                    $r->nominal_diterapkan,
                    $r->nominal_kelebihan,
                    $r->nama_kasir ?: 'Online Portal',
                ]);
            }
            fclose($out);
            exit;
        }
    }

    public function pengaturan()
    {
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $data = [
            'judul'       => 'Keuangan Siswa',
            'subjudul'    => 'Konfigurasi Item Pembayaran, Metode Bayar, Keringanan & Kebijakan',
            'config'      => $this->keu->getConfig(),
            'items'       => $this->keu->getItems(true),
            'metodes'     => $this->keu->getMetode(false),
            'keringanan'  => $this->keu->getKeringananList($idTp),
            'classes'     => $this->keu->getActiveClasses($idTp, $idSmt),
            'students'    => $this->keu->getStudentsWithClass($idTp, $idSmt),
        ];

        $this->renderAdminView('keuangan/pengaturan.php', $data);
    }

    /* ---------------- 1. Master Item Pembayaran CRUD ---------------- */
    public function store_item()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $kode    = strtoupper(trim((string)$this->input->post('kode', true)));
        $nama    = trim((string)$this->input->post('nama', true));
        $periode = trim((string)$this->input->post('jenis_periode', true));
        $sifat   = trim((string)$this->input->post('sifat_tagihan', true));
        $nominal = (float)preg_replace('/[^0-9.]/', '', (string)$this->input->post('nominal_default'));
        $jtHari  = max(1, min(28, (int)$this->input->post('jatuh_tempo_hari') ?: 10));
        $cicil   = (int)$this->input->post('boleh_cicil') ? 1 : 0;
        $ket     = trim((string)$this->input->post('keterangan', true));

        $allowedPeriode = ['mingguan', 'bulanan', 'tahunan', 'sekali_bayar', 'bebas'];
        if (!in_array($periode, $allowedPeriode, true)) $periode = 'bulanan';
        if (!in_array($sifat, ['wajib', 'sukarela'], true)) $sifat = 'wajib';

        if ($kode === '' || $nama === '') {
            $this->outputJson(['status' => false, 'message' => 'Kode dan nama item pembayaran wajib diisi.']);
            return;
        }
        if ($sifat === 'wajib' && $nominal <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Item bersifat Wajib/Bertarget harus memiliki nominal default lebih dari 0.']);
            return;
        }
        if ($this->db->get_where('keu_pos_item', ['kode' => $kode])->row()) {
            $this->outputJson(['status' => false, 'message' => 'Kode item ' . $kode . ' sudah digunakan.']);
            return;
        }

        $ok = (bool)$this->db->insert('keu_pos_item', [
            'kode'             => $kode,
            'nama'             => $nama,
            'jenis_periode'    => $periode,
            'sifat_tagihan'    => $sifat,
            'nominal_default'  => $nominal,
            'jatuh_tempo_hari' => $jtHari,
            'boleh_cicil'      => $cicil,
            'keterangan'       => $ket,
            'aktif'            => 1,
        ]);

        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Item pembayaran berhasil ditambahkan.' : 'Gagal menyimpan item.']);
    }

    public function update_item()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $id      = (int)$this->input->post('id');
        $kode    = strtoupper(trim((string)$this->input->post('kode', true)));
        $nama    = trim((string)$this->input->post('nama', true));
        $periode = trim((string)$this->input->post('jenis_periode', true));
        $sifat   = trim((string)$this->input->post('sifat_tagihan', true));
        $nominal = (float)preg_replace('/[^0-9.]/', '', (string)$this->input->post('nominal_default'));
        $jtHari  = max(1, min(28, (int)$this->input->post('jatuh_tempo_hari') ?: 10));
        $cicil   = (int)$this->input->post('boleh_cicil') ? 1 : 0;
        $ket     = trim((string)$this->input->post('keterangan', true));

        $allowedPeriode = ['mingguan', 'bulanan', 'tahunan', 'sekali_bayar', 'bebas'];
        if (!in_array($periode, $allowedPeriode, true)) $periode = 'bulanan';
        if (!in_array($sifat, ['wajib', 'sukarela'], true)) $sifat = 'wajib';

        if ($id <= 0 || $kode === '' || $nama === '') {
            $this->outputJson(['status' => false, 'message' => 'Data item tidak lengkap.']);
            return;
        }
        $dup = $this->db->where('kode', $kode)->where('id !=', $id)->get('keu_pos_item')->row();
        if ($dup) {
            $this->outputJson(['status' => false, 'message' => 'Kode item ' . $kode . ' sudah dipakai item lain.']);
            return;
        }

        $ok = (bool)$this->db->where('id', $id)->update('keu_pos_item', [
            'kode'             => $kode,
            'nama'             => $nama,
            'jenis_periode'    => $periode,
            'sifat_tagihan'    => $sifat,
            'nominal_default'  => $nominal,
            'jatuh_tempo_hari' => $jtHari,
            'boleh_cicil'      => $cicil,
            'keterangan'       => $ket,
        ]);

        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Item pembayaran berhasil diperbarui.' : 'Gagal memperbarui item.']);
    }

    public function delete_item()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $id = (int)$this->input->post('id');
        $ok = ($id > 0) && (bool)$this->db->where('id', $id)->update('keu_pos_item', ['aktif' => 0]);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Item pembayaran dinonaktifkan.' : 'Gagal menonaktifkan item.']);
    }

    public function get_tarif_kelas($itemId = 0)
    {
        $this->outputJson([
            'status' => true,
            'tarifs' => $this->keu->getTarifKelasMap((int)$itemId),
        ]);
    }

    public function save_tarif_kelas()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $itemId = (int)$this->input->post('item_id');
        $tarifs = $this->input->post('tarif');
        if ($itemId <= 0 || !is_array($tarifs)) {
            $this->outputJson(['status' => false, 'message' => 'Data tarif kelas tidak valid.']);
            return;
        }
        $this->keu->saveTarifKelas($itemId, $tarifs);
        $this->outputJson(['status' => true, 'message' => 'Tarif khusus per kelas berhasil disimpan.']);
    }

    /* ---------------- 2. Master Metode Pembayaran CRUD + QRIS Upload ---------------- */
    private function handleQrisUpload($fieldName = 'qris_file')
    {
        if (empty($_FILES[$fieldName]['name'])) {
            return null;
        }
        $dir = FCPATH . 'uploads/keuangan/qris/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $ext = strtolower(pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            return ['error' => 'Format gambar QRIS harus PNG/JPG/WEBP.'];
        }
        if ((int)$_FILES[$fieldName]['size'] > 2 * 1024 * 1024) {
            return ['error' => 'Ukuran gambar QRIS maksimal 2 MB.'];
        }

        $fname = 'qris_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $dir . $fname)) {
            return ['error' => 'Gagal menyimpan file gambar QRIS.'];
        }
        return ['path' => 'uploads/keuangan/qris/' . $fname];
    }

    public function store_metode()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $kode      = strtoupper(trim((string)$this->input->post('kode', true)));
        $nama      = trim((string)$this->input->post('nama', true));
        $tipe      = trim((string)$this->input->post('tipe', true));
        $nomor     = trim((string)$this->input->post('nomor_tujuan', true));
        $atasNama  = trim((string)$this->input->post('atas_nama', true));
        $instruksi = trim((string)$this->input->post('instruksi', true));
        $showOrtu  = (int)$this->input->post('tampil_di_ortu') ? 1 : 0;

        if (!in_array($tipe, ['tunai', 'transfer', 'qris', 'ewallet', 'gateway'], true)) $tipe = 'transfer';
        if ($kode === '' || $nama === '') {
            $this->outputJson(['status' => false, 'message' => 'Kode dan nama metode pembayaran wajib diisi.']);
            return;
        }
        if ($this->db->get_where('keu_metode_bayar', ['kode' => $kode])->row()) {
            $this->outputJson(['status' => false, 'message' => 'Kode metode ' . $kode . ' sudah terdaftar.']);
            return;
        }

        $up = $this->handleQrisUpload('qris_file');
        if (is_array($up) && isset($up['error'])) {
            $this->outputJson(['status' => false, 'message' => $up['error']]);
            return;
        }

        $ok = (bool)$this->db->insert('keu_metode_bayar', [
            'kode'           => $kode,
            'nama'           => $nama,
            'tipe'           => $tipe,
            'nomor_tujuan'   => $nomor,
            'atas_nama'      => $atasNama,
            'qris_image'     => is_array($up) ? $up['path'] : null,
            'instruksi'      => $instruksi,
            'tampil_di_ortu' => $showOrtu,
            'aktif'          => 1,
        ]);

        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Metode pembayaran ditambahkan.' : 'Gagal menyimpan metode.']);
    }

    public function update_metode()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $id        = (int)$this->input->post('id');
        $nama      = trim((string)$this->input->post('nama', true));
        $tipe      = trim((string)$this->input->post('tipe', true));
        $nomor     = trim((string)$this->input->post('nomor_tujuan', true));
        $atasNama  = trim((string)$this->input->post('atas_nama', true));
        $instruksi = trim((string)$this->input->post('instruksi', true));
        $showOrtu  = (int)$this->input->post('tampil_di_ortu') ? 1 : 0;
        $aktif     = (int)$this->input->post('aktif') ? 1 : 0;

        if ($id <= 0 || $nama === '') {
            $this->outputJson(['status' => false, 'message' => 'Data metode pembayaran tidak lengkap.']);
            return;
        }
        if (!in_array($tipe, ['tunai', 'transfer', 'qris', 'ewallet', 'gateway'], true)) $tipe = 'transfer';

        $payload = [
            'nama'           => $nama,
            'tipe'           => $tipe,
            'nomor_tujuan'   => $nomor,
            'atas_nama'      => $atasNama,
            'instruksi'      => $instruksi,
            'tampil_di_ortu' => $showOrtu,
            'aktif'          => $aktif,
        ];

        $up = $this->handleQrisUpload('qris_file');
        if (is_array($up) && isset($up['error'])) {
            $this->outputJson(['status' => false, 'message' => $up['error']]);
            return;
        }
        if (is_array($up) && !empty($up['path'])) {
            $payload['qris_image'] = $up['path'];
        }

        $ok = (bool)$this->db->where('id', $id)->update('keu_metode_bayar', $payload);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Metode pembayaran diperbarui.' : 'Gagal memperbarui metode.']);
    }

    public function delete_metode()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $id = (int)$this->input->post('id');
        $ok = ($id > 0) && (bool)$this->db->where('id', $id)->update('keu_metode_bayar', ['aktif' => 0]);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Metode pembayaran dinonaktifkan.' : 'Gagal menonaktifkan.']);
    }

    /* ---------------- 3. Keringanan / Beasiswa CRUD ---------------- */
    public function store_keringanan()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $tp      = $this->dashboard->getTahunActive();
        $idSiswa = (int)$this->input->post('id_siswa');
        $itemId  = (int)$this->input->post('item_id') ?: null;
        $tipe    = trim((string)$this->input->post('tipe_potongan', true));
        $nilai   = (float)preg_replace('/[^0-9.]/', '', (string)$this->input->post('nilai'));
        $alasan  = trim((string)$this->input->post('alasan', true));

        if (!in_array($tipe, ['persen', 'nominal'], true)) $tipe = 'persen';
        if ($tipe === 'persen') $nilai = min(100, max(1, $nilai));

        if ($idSiswa <= 0 || $nilai <= 0 || $alasan === '') {
            $this->outputJson(['status' => false, 'message' => 'Siswa, nilai potongan, dan keterangan wajib diisi.']);
            return;
        }

        $ok = (bool)$this->db->insert('keu_keringanan', [
            'id_siswa'      => $idSiswa,
            'item_id'       => $itemId,
            'id_tp'         => $tp ? (int)$tp->id_tp : null,
            'tipe_potongan' => $tipe,
            'nilai'         => $nilai,
            'alasan'        => $alasan,
            'aktif'         => 1,
        ]);

        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Keringanan / beasiswa disimpan.' : 'Gagal menyimpan.']);
    }

    public function delete_keringanan()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $id = (int)$this->input->post('id');
        $ok = ($id > 0) && (bool)$this->db->where('id', $id)->update('keu_keringanan', ['aktif' => 0]);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Keringanan dihapus.' : 'Gagal menghapus.']);
    }

    /* ---------------- 4. Kebijakan Keuangan Sekolah (Toggles ON/OFF) ---------------- */
    public function save_config()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', (string)$this->input->post('kwitansi_prefix', true))) ?: 'KWT-NOS';
        $this->keu->saveConfig([
            'walikelas_lihat_tagihan' => (int)$this->input->post('walikelas_lihat_tagihan') ? '1' : '0',
            'kas_kelas_aktif'         => (int)$this->input->post('kas_kelas_aktif') ? '1' : '0',
            'ortu_lihat_kas_kelas'    => (int)$this->input->post('ortu_lihat_kas_kelas') ? '1' : '0',
            'auto_apply_deposit'      => (int)$this->input->post('auto_apply_deposit') ? '1' : '0',
            'kwitansi_prefix'         => $prefix,
        ]);

        $this->outputJson(['status' => true, 'message' => 'Kebijakan keuangan sekolah berhasil diperbarui.']);
    }
}
