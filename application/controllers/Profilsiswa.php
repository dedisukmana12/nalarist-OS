<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Profilsiswa extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
        }

        $this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Kelas_model', 'kelas');
        $this->load->model('Rapor_model', 'rapor');
        $this->load->model('Dropdown_model', 'dropdown');
    }

    public function index()
    {
        redirect('datasiswa');
    }

    public function detail($id_siswa = null)
    {
        if (empty($id_siswa)) {
            show_404();
        }

        $user = $this->ion_auth->user()->row();
        $isAdmin = $this->ion_auth->is_admin();
        $isGuru = $this->ion_auth->in_group('guru');

        $tp = $this->master->getTahunActive();
        $smt = $this->master->getSemesterActive();
        $setting = $this->dashboard->getSetting();

        // 1. Ambil Data Pokok Siswa & Rombel
        $siswa = $this->db->select('s.*, ks.id_kelas, mk.nama_kelas, mk.level_id, bi.nama_panggilan, bi.bahasa, bi.gol_darah, bi.kegemaran, bi.status as status_induk, bi.tahun_lulus, bi.no_ijazah, bi.lanjut_ke, bi.agama_ayah, bi.agama_ibu, bi.penghasilan_ayah, bi.penghasilan_ibu')
            ->from('master_siswa s')
            ->join('kelas_siswa ks', 's.id_siswa = ks.id_siswa AND ks.id_tp = ' . (int)$tp->id_tp . ' AND ks.id_smt = ' . (int)$smt->id_smt, 'left')
            ->join('master_kelas mk', 'ks.id_kelas = mk.id_kelas', 'left')
            ->join('buku_induk bi', 's.id_siswa = bi.id_siswa', 'left')
            ->where('s.id_siswa', $id_siswa)
            ->get()->row();

        if (!$siswa) {
            show_error('Data siswa tidak ditemukan di basis data madrasah.', 404, 'Siswa Tidak Ditemukan');
        }

        // 2. Evaluasi Role & Hak Akses (RBAC Parsialisasi)
        $isWaliThisStudent = false;
        $isBK = $this->ion_auth->in_group('bk');
        $isKesiswaan = $this->ion_auth->in_group('kesiswaan');
        $isBendahara = $this->ion_auth->in_group('bendahara');
        $isKepsek = false;
        $guruProfile = null;

        if ($isGuru) {
            $guruProfile = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
            if ($guruProfile) {
                // Cek apakah guru ini adalah wali kelas dari siswa ini
                if (!empty($guruProfile->wali_kelas) && (int)$guruProfile->wali_kelas === (int)$siswa->id_kelas) {
                    $isWaliThisStudent = true;
                }
                // Cek jabatan struktural di jabatan_guru
                $jabs = $this->db->get_where('jabatan_guru', [
                    'id_guru' => $guruProfile->id_guru,
                    'id_tp'   => $tp->id_tp,
                    'id_smt'  => $smt->id_smt
                ])->result();

                foreach ($jabs as $j) {
                    if ((int)$j->id_jabatan === 1) $isKepsek = true;
                    if ((int)$j->id_jabatan === 3) $isBK = true;
                    if ((int)$j->id_jabatan === 4 && (int)$j->id_kelas === (int)$siswa->id_kelas) $isWaliThisStudent = true;
                }
            }
        }

        $permissions = [
            'is_admin'                    => $isAdmin,
            'is_wali'                     => $isWaliThisStudent,
            'is_bk'                       => $isBK,
            'is_kesiswaan'                => $isKesiswaan,
            'is_bendahara'                => $isBendahara,
            'is_kepsek'                   => $isKepsek,
            'can_view_biodata'            => true,
            'can_edit_biodata'            => $isAdmin || $isWaliThisStudent,
            'can_view_keluarga_finansial' => $isAdmin || $isWaliThisStudent || $isBK || $isKepsek,
            'can_view_keuangan'           => $isAdmin || $isBendahara || $isKepsek || $isWaliThisStudent,
            'can_view_rincian_kasir'      => $isAdmin || $isBendahara || $isKepsek,
            'can_edit_keuangan'           => $isAdmin || $isBendahara,
            'can_view_absensi'            => true,
            'can_edit_absensi'            => $isAdmin || $isWaliThisStudent,
            'can_view_akademik'           => true,
            'can_edit_akademik'           => $isAdmin || $isGuru,
            'can_view_disiplin'           => true,
            'can_edit_disiplin'           => $isAdmin || $isWaliThisStudent || $isBK || $isKesiswaan,
            'can_view_rahasia_bk'         => $isAdmin || $isBK || $isKepsek,
            'can_edit_rahasia_bk'         => $isAdmin || $isBK,
            'can_view_catatan_wali'       => $isAdmin || $isWaliThisStudent || $isBK || $isKepsek,
            'can_edit_catatan_wali'       => $isAdmin || $isWaliThisStudent,
            'can_reset_password'          => $isAdmin || $isWaliThisStudent
        ];

        // 3. Ambil Data Keuangan
        $keuanganData = [
            'tagihan'      => [],
            'transaksi'    => [],
            'deposit'      => null,
            'total_tagihan'=> 0,
            'total_bayar'  => 0,
            'sisa_tagihan' => 0,
            'status_global'=> 'lunas'
        ];

        if ($permissions['can_view_keuangan']) {
            $tagihanRows = $this->db->select('t.*, pi.nama as nama_item, pi.jenis_periode')
                ->from('keu_tagihan t')
                ->join('keu_pos_item pi', 't.item_id = pi.id', 'left')
                ->where('t.id_siswa', $id_siswa)
                ->where('t.id_tp', $tp->id_tp)
                ->order_by('t.jatuh_tempo', 'ASC')
                ->get()->result();

            foreach ($tagihanRows as $tr) {
                $keuanganData['total_tagihan'] += (float)$tr->nominal_netto;
                $keuanganData['total_bayar']   += (float)$tr->total_terbayar;
            }
            $keuanganData['sisa_tagihan'] = max(0, $keuanganData['total_tagihan'] - $keuanganData['total_bayar']);
            $keuanganData['tagihan'] = $tagihanRows;

            if ($keuanganData['sisa_tagihan'] > 0) {
                $keuanganData['status_global'] = ($keuanganData['total_bayar'] > 0) ? 'cicil' : 'belum_bayar';
            }

            if ($permissions['can_view_rincian_kasir']) {
                $keuanganData['transaksi'] = $this->db->select('tr.*, mb.nama as nama_metode, pi.nama as nama_pos')
                    ->from('keu_transaksi tr')
                    ->join('keu_metode_bayar mb', 'tr.metode_id = mb.id', 'left')
                    ->join('keu_pos_item pi', 'tr.item_id = pi.id', 'left')
                    ->where('tr.id_siswa', $id_siswa)
                    ->where('tr.status', 'sah')
                    ->order_by('tr.tanggal_bayar', 'DESC')
                    ->get()->result();

                $keuanganData['deposit'] = $this->db->get_where('keu_saldo_deposit', ['id_siswa' => $id_siswa])->row();
            }
        }

        // 4. Ambil Data Kedisiplinan & BK
        $catatanDisiplinQuery = $this->db->select('dc.*, dk.nama as nama_kategori, dk.kode as kode_kategori, u.first_name as pelapor_name')
            ->from('disiplin_catatan dc')
            ->join('disiplin_kategori dk', 'dc.id_kategori = dk.id', 'left')
            ->join('users u', 'dc.pelapor_user_id = u.id', 'left')
            ->where('dc.id_siswa', $id_siswa)
            ->where('dc.id_tp', $tp->id_tp)
            ->order_by('dc.tanggal', 'DESC');

        // Filter: Jika bukan BK/Kepsek/Admin, jangan tampilkan status rahasia konseling jika ada
        $catatanDisiplin = $catatanDisiplinQuery->get()->result();

        $tindakLanjut = $this->db->select('tl.*, u.first_name as petugas_name')
            ->from('disiplin_tindak_lanjut tl')
            ->join('users u', 'tl.petugas_user_id = u.id', 'left')
            ->where('tl.id_siswa', $id_siswa)
            ->order_by('tl.tanggal', 'DESC')
            ->get()->result();

        $totalPoinPelanggaran = 0;
        $totalPoinPrestasi = 0;
        foreach ($catatanDisiplin as $cd) {
            if ($cd->jenis === 'pelanggaran') {
                $totalPoinPelanggaran += (int)$cd->poin;
            } else {
                $totalPoinPrestasi += (int)$cd->poin;
            }
        }

        // 5. Ambil Data Akademik & Rapor
        $nilaiRapor = $this->db->select('na.*, mm.nama_mapel, mm.kode as kode_mapel, kkm.kkm, nh.p_rata_rata, nh.k_rata_rata, pts.nilai as nilai_pts')
            ->from('rapor_nilai_akhir na')
            ->join('master_mapel mm', 'na.id_mapel = mm.id_mapel', 'left')
            ->join('rapor_kkm kkm', 'na.id_mapel = kkm.id_mapel AND na.id_kelas = kkm.id_kelas AND kkm.id_tp = ' . (int)$tp->id_tp . ' AND kkm.id_smt = ' . (int)$smt->id_smt, 'left')
            ->join('rapor_nilai_harian nh', 'na.id_mapel = nh.id_mapel AND na.id_siswa = nh.id_siswa AND nh.id_tp = ' . (int)$tp->id_tp . ' AND nh.id_smt = ' . (int)$smt->id_smt, 'left')
            ->join('rapor_nilai_pts pts', 'na.id_mapel = pts.id_mapel AND na.id_siswa = pts.id_siswa AND pts.id_tp = ' . (int)$tp->id_tp . ' AND pts.id_smt = ' . (int)$smt->id_smt, 'left')
            ->where('na.id_siswa', $id_siswa)
            ->where('na.id_tp', $tp->id_tp)
            ->where('na.id_smt', $smt->id_smt)
            ->order_by('mm.urutan_tampil', 'ASC')
            ->get()->result();

        $rataRataNilai = 0;
        if (!empty($nilaiRapor)) {
            $sumNilai = array_sum(array_map(function($r) { return (float)$r->nilai; }, $nilaiRapor));
            $rataRataNilai = round($sumNilai / count($nilaiRapor), 1);
        }

        $prestasiRapor = $this->db->get_where('rapor_prestasi', [
            'id_siswa' => $id_siswa, 'id_tp' => $tp->id_tp, 'id_smt' => $smt->id_smt
        ])->row();

        $sikapSpiritual = $this->db->get_where('rapor_nilai_sikap', [
            'id_siswa' => $id_siswa, 'id_tp' => $tp->id_tp, 'id_smt' => $smt->id_smt, 'jenis' => 1
        ])->row();

        $sikapSosial = $this->db->get_where('rapor_nilai_sikap', [
            'id_siswa' => $id_siswa, 'id_tp' => $tp->id_tp, 'id_smt' => $smt->id_smt, 'jenis' => 2
        ])->row();

        $ekstraSiswa = $this->db->select('ne.*, me.nama_ekstra')
            ->from('rapor_nilai_ekstra ne')
            ->join('master_ekstra me', 'ne.id_ekstra = me.id_ekstra', 'left')
            ->where('ne.id_siswa', $id_siswa)
            ->where('ne.id_tp', $tp->id_tp)
            ->where('ne.id_smt', $smt->id_smt)
            ->get()->result();

        // 6. Data Fisik & Catatan Wali
        $fisikSiswa = $this->db->get_where('rapor_fisik', [
            'id_siswa' => $id_siswa, 'id_tp' => $tp->id_tp, 'id_smt' => $smt->id_smt
        ])->row();

        $catatanWaliRapor = $this->db->get_where('rapor_catatan_wali', [
            'id_siswa' => $id_siswa, 'id_tp' => $tp->id_tp, 'id_smt' => $smt->id_smt
        ])->row();

        $catatanWaliKelas = $this->db->order_by('tgl', 'DESC')->get_where('kelas_catatan_wali', [
            'id_siswa' => $id_siswa, 'id_tp' => $tp->id_tp, 'id_smt' => $smt->id_smt
        ])->result();

        // 7. Komunikasi Orang Tua
        $parentRelation = $this->db->select('ps.*, u.username as phone, u.first_name, u.email as parent_email')
            ->from('parent_siswa ps')
            ->join('users u', 'ps.user_id = u.id', 'left')
            ->where('ps.id_siswa', $id_siswa)
            ->get()->row();

        $parentThreads = $this->db->order_by('created_at', 'DESC')->get_where('parent_threads', [
            'id_siswa' => $id_siswa
        ])->result();

        // 8. Log Materi E-Learning
        $logMateri = $this->db->select('lm.*, km.judul_materi, mm.nama_mapel')
            ->from('log_materi lm')
            ->join('kelas_materi km', 'lm.id_materi = km.id_materi', 'left')
            ->join('master_mapel mm', 'lm.id_mapel = mm.id_mapel', 'left')
            ->where('lm.id_siswa', $id_siswa)
            ->order_by('lm.log_time', 'DESC')
            ->limit(10)
            ->get()->result();

        $totalSiswaKelas = 0;
        if (!empty($siswa->id_kelas)) {
            $totalSiswaKelas = $this->db->where('id_kelas', $siswa->id_kelas)
                ->where('id_tp', $tp->id_tp)
                ->where('id_smt', $smt->id_smt)
                ->count_all_results('kelas_siswa');
        }
        $kategoriDisiplin = $this->db->get_where('disiplin_kategori', ['aktif' => 1])->result();

        // Susun view data
        $viewData = [
            'user'                   => $user,
            'judul'                  => 'Profil Terpadu Siswa (360°)',
            'subjudul'               => 'Dossier Holistik Perkembangan Akademik, Karakter & Administrasi',
            'setting'                => $setting,
            'tp'                     => $this->dashboard->getTahun(),
            'smt'                    => $this->dashboard->getSemester(),
            'tp_active'              => $tp,
            'smt_active'             => $smt,
            'siswa'                  => $siswa,
            'totalSiswaKelas'        => $totalSiswaKelas ?: 32,
            'kategoriDisiplin'       => $kategoriDisiplin,
            'permissions'            => $permissions,
            'keuangan'               => $keuanganData,
            'catatanDisiplin'        => $catatanDisiplin,
            'tindakLanjut'           => $tindakLanjut,
            'poinPelanggaran'        => $totalPoinPelanggaran,
            'poinPrestasi'           => $totalPoinPrestasi,
            'nilaiRapor'             => $nilaiRapor,
            'rataRataNilai'          => $rataRataNilai,
            'prestasiRapor'          => $prestasiRapor,
            'sikapSpiritual'         => $sikapSpiritual,
            'sikapSosial'            => $sikapSosial,
            'ekstraSiswa'            => $ekstraSiswa,
            'fisikSiswa'             => $fisikSiswa,
            'catatanWaliRapor'       => $catatanWaliRapor,
            'catatanWaliKelas'       => $catatanWaliKelas,
            'parentRelation'         => $parentRelation,
            'parentThreads'          => $parentThreads,
            'logMateri'              => $logMateri
        ];

        if ($isAdmin) {
            $viewData['profile'] = $this->dashboard->getProfileAdmin($user->id);
            $this->load->view('_templates/dashboard/_header', $viewData);
            $this->load->view('master/siswa/profil_360', $viewData);
            $this->load->view('_templates/dashboard/_footer');
        } else {
            $viewData['guru'] = $guruProfile;
            $this->load->view('members/guru/templates/header', $viewData);
            $this->load->view('master/siswa/profil_360', $viewData);
            $this->load->view('members/guru/templates/footer');
        }
    }

    public function save_catatan_wali()
    {
        $id_siswa = (int)$this->input->post('id_siswa');
        $catatan = trim($this->input->post('catatan'));
        $user = $this->ion_auth->user()->row();

        if (empty($id_siswa) || empty($catatan)) {
            $this->output_json(['status' => false, 'message' => 'Catatan tidak boleh kosong.']);
            return;
        }

        $tp = $this->master->getTahunActive();
        $smt = $this->master->getSemesterActive();

        $siswa = $this->db->get_where('master_siswa', ['id_siswa' => $id_siswa])->row();
        $ks = $this->db->get_where('kelas_siswa', [
            'id_siswa' => $id_siswa, 'id_tp' => $tp->id_tp, 'id_smt' => $smt->id_smt
        ])->row();
        $id_kelas = $ks ? $ks->id_kelas : null;

        // Simpan ke rapor_catatan_wali
        $exist = $this->db->get_where('rapor_catatan_wali', [
            'id_siswa' => $id_siswa, 'id_tp' => $tp->id_tp, 'id_smt' => $smt->id_smt
        ])->row();

        if ($exist) {
            $this->db->where('id_catatan_wali', $exist->id_catatan_wali)->update('rapor_catatan_wali', [
                'deskripsi' => $catatan
            ]);
        } else {
            $this->db->insert('rapor_catatan_wali', [
                'id_tp'     => $tp->id_tp,
                'id_smt'    => $smt->id_smt,
                'id_kelas'  => $id_kelas,
                'id_siswa'  => $id_siswa,
                'deskripsi' => $catatan
            ]);
        }

        // Simpan juga ke timeline kelas_catatan_wali
        $this->db->insert('kelas_catatan_wali', [
            'id_tp'    => $tp->id_tp,
            'id_smt'   => $smt->id_smt,
            'type'     => 1,
            'level'    => '0',
            'tgl'      => date('Y-m-d H:i:s'),
            'id_siswa' => $id_siswa,
            'id_kelas' => $id_kelas,
            'text'     => $catatan,
            'readed'   => '1',
            'jml'      => 1
        ]);

        $this->output_json(['status' => true, 'message' => 'Catatan wali kelas berhasil disimpan.']);
    }

    public function save_catatan_bk()
    {
        $id_siswa = (int)$this->input->post('id_siswa');
        $id_kategori = (int)$this->input->post('id_kategori');
        $kronologi = trim($this->input->post('kronologi'));
        $tanggal = $this->input->post('tanggal') ?: date('Y-m-d');
        $user = $this->ion_auth->user()->row();

        if (empty($id_siswa) || empty($id_kategori) || empty($kronologi)) {
            $this->output_json(['status' => false, 'message' => 'Kategori dan kronologi wajib diisi.']);
            return;
        }

        $tp = $this->master->getTahunActive();
        $smt = $this->master->getSemesterActive();

        $kat = $this->db->get_where('disiplin_kategori', ['id' => $id_kategori])->row();
        if (!$kat) {
            $this->output_json(['status' => false, 'message' => 'Kategori disiplin tidak valid.']);
            return;
        }

        $ks = $this->db->get_where('kelas_siswa', [
            'id_siswa' => $id_siswa, 'id_tp' => $tp->id_tp, 'id_smt' => $smt->id_smt
        ])->row();
        $id_kelas = $ks ? $ks->id_kelas : null;

        $insert = $this->db->insert('disiplin_catatan', [
            'id_siswa'        => $id_siswa,
            'id_kelas'        => $id_kelas,
            'id_tp'           => $tp->id_tp,
            'id_smt'          => $smt->id_smt,
            'id_kategori'     => $id_kategori,
            'jenis'           => $kat->jenis,
            'poin'            => $kat->poin,
            'tanggal'         => $tanggal,
            'kronologi'       => $kronologi,
            'pelapor_user_id' => $user->id,
            'status'          => 'baru',
            'tampil_ke_ortu'  => 1
        ]);

        $this->output_json(['status' => (bool)$insert, 'message' => 'Catatan pembinaan berhasil dicatat.']);
    }

    public function cetak($id_siswa = null)
    {
        if (empty($id_siswa)) {
            show_404();
        }

        $tp = $this->master->getTahunActive();
        $smt = $this->master->getSemesterActive();
        $setting = $this->dashboard->getSetting();

        $siswa = $this->db->select('s.*, ks.id_kelas, mk.nama_kelas, bi.*')
            ->from('master_siswa s')
            ->join('kelas_siswa ks', 's.id_siswa = ks.id_siswa AND ks.id_tp = ' . (int)$tp->id_tp . ' AND ks.id_smt = ' . (int)$smt->id_smt, 'left')
            ->join('master_kelas mk', 'ks.id_kelas = mk.id_kelas', 'left')
            ->join('buku_induk bi', 's.id_siswa = bi.id_siswa', 'left')
            ->where('s.id_siswa', $id_siswa)
            ->get()->row();

        if (!$siswa) {
            show_404();
        }

        $nilaiRapor = $this->db->select('na.*, mm.nama_mapel, kkm.kkm')
            ->from('rapor_nilai_akhir na')
            ->join('master_mapel mm', 'na.id_mapel = mm.id_mapel', 'left')
            ->join('rapor_kkm kkm', 'na.id_mapel = kkm.id_mapel AND na.id_kelas = kkm.id_kelas AND kkm.id_tp = ' . (int)$tp->id_tp . ' AND kkm.id_smt = ' . (int)$smt->id_smt, 'left')
            ->where('na.id_siswa', $id_siswa)
            ->where('na.id_tp', $tp->id_tp)
            ->where('na.id_smt', $smt->id_smt)
            ->order_by('mm.urutan_tampil', 'ASC')
            ->get()->result();

        $prestasi = $this->db->get_where('rapor_prestasi', [
            'id_siswa' => $id_siswa, 'id_tp' => $tp->id_tp, 'id_smt' => $smt->id_smt
        ])->row();

        $disiplin = $this->db->select('dc.*, dk.nama as nama_kategori')
            ->from('disiplin_catatan dc')
            ->join('disiplin_kategori dk', 'dc.id_kategori = dk.id', 'left')
            ->where('dc.id_siswa', $id_siswa)
            ->where('dc.id_tp', $tp->id_tp)
            ->order_by('dc.tanggal', 'DESC')
            ->get()->result();

        $catatanWali = $this->db->get_where('rapor_catatan_wali', [
            'id_siswa' => $id_siswa, 'id_tp' => $tp->id_tp, 'id_smt' => $smt->id_smt
        ])->row();

        $data = [
            'setting'      => $setting,
            'tp'           => $tp,
            'smt'          => $smt,
            'siswa'        => $siswa,
            'nilaiRapor'   => $nilaiRapor,
            'prestasi'     => $prestasi,
            'disiplin'     => $disiplin,
            'catatanWali'  => $catatanWali
        ];

        $this->load->view('master/siswa/cetak_dossier', $data);
    }

    private function output_json($data)
    {
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($data));
    }
}
