<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kesiswaan_model
 * Core Engine untuk Menu Induk Kesiswaan Madrasah:
 * - Program Kerja Wakil Kepala Kesiswaan (5 siklus)
 * - PMBM / PPDB & MATSAMA
 * - Integrasi Kedisiplinan, BK & TPPK (PMA 73/2022 & Permendikbudristek 46/2023)
 * - OSIM, LDKS & Ekstrakurikuler
 * - Talenta & Prestasi (OMI: KSM & MYRES — Kepdirjen Pendis 4657/2025)
 * - Layanan PIP (Kepdirjen Pendis 60/2025), Beasiswa, UKS, Mutasi & Alumni
 */
class Kesiswaan_model extends CI_Model
{
    // =========================================================================
    // SUBMENU 1: PROGRAM KERJA WAKIL KEPALA KESISWAAN
    // =========================================================================

    public function getProkerList(int $idTp, ?string $siklus = null): array
    {
        if (!$this->db->table_exists('kesiswaan_proker')) {
            return [];
        }
        $this->db->from('kesiswaan_proker')->where('id_tp', $idTp);
        if (!empty($siklus) && in_array($siklus, ['tahunan', 'semester', 'bulanan', 'mingguan', 'harian'], true)) {
            $this->db->where('siklus', $siklus);
        }
        return $this->db
            ->order_by("FIELD(siklus, 'tahunan', 'semester', 'bulanan', 'mingguan', 'harian')", '', false)
            ->order_by('urutan', 'ASC')
            ->order_by('id', 'ASC')
            ->get()
            ->result();
    }

    public function getProkerStats(int $idTp): array
    {
        $rows = $this->getProkerList($idTp);
        $total = count($rows);
        $selesai = 0;
        $berjalan = 0;
        $belum = 0;
        $sumPct = 0;
        $bySiklus = ['tahunan' => 0, 'semester' => 0, 'bulanan' => 0, 'mingguan' => 0, 'harian' => 0];

        foreach ($rows as $r) {
            $sumPct += (int)$r->realisasi_persen;
            if ($r->status === 'selesai') $selesai++;
            elseif ($r->status === 'berjalan') $berjalan++;
            else $belum++;
            if (isset($bySiklus[$r->siklus])) {
                $bySiklus[$r->siklus]++;
            }
        }

        return [
            'total'      => $total,
            'selesai'    => $selesai,
            'berjalan'   => $berjalan,
            'belum'      => $belum,
            'avg_persen' => $total > 0 ? round($sumPct / $total) : 0,
            'by_siklus'  => $bySiklus,
        ];
    }

    public function saveProker(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'            => (int)$data['id_tp'],
            'id_smt'           => (int)($data['id_smt'] ?? 1),
            'siklus'           => in_array($data['siklus'] ?? '', ['tahunan', 'semester', 'bulanan', 'mingguan', 'harian'], true) ? $data['siklus'] : 'semester',
            'bidang'           => trim((string)($data['bidang'] ?? 'Pembinaan Kesiswaan')),
            'nama_program'     => trim((string)($data['nama_program'] ?? '')),
            'tujuan'           => trim((string)($data['tujuan'] ?? '')),
            'indikator_mutu'   => trim((string)($data['indikator_mutu'] ?? '')),
            'regulasi_acuan'   => trim((string)($data['regulasi_acuan'] ?? '')),
            'target_waktu'     => trim((string)($data['target_waktu'] ?? '')),
            'pic_nama'         => trim((string)($data['pic_nama'] ?? 'Wakil Kepala Kesiswaan')),
            'status'           => in_array($data['status'] ?? '', ['belum', 'berjalan', 'selesai', 'tertunda'], true) ? $data['status'] : 'belum',
            'realisasi_persen' => max(0, min(100, (int)($data['realisasi_persen'] ?? 0))),
            'catatan'          => trim((string)($data['catatan'] ?? '')),
            'urutan'           => max(1, (int)($data['urutan'] ?? 1)),
        ];

        if ($payload['status'] === 'selesai' && $payload['realisasi_persen'] < 100) {
            $payload['realisasi_persen'] = 100;
        }

        if ($id > 0) {
            $this->db->where('id', $id)->update('kesiswaan_proker', $payload);
            return $id;
        }
        $this->db->insert('kesiswaan_proker', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteProker(int $id): bool
    {
        // Capture before state for audit trail
        $before = $this->db->where('id', $id)->get('kesiswaan_proker')->row_array();
        
        $result = (bool)$this->db->where('id', $id)->delete('kesiswaan_proker');
        
        // Log deletion for compliance and security audit
        if ($result && $before) {
            $CI =& get_instance();
            $CI->load->library('Audit_logger');
            $CI->audit_logger->log(
                'delete',
                'kesiswaan_proker',
                $id,
                [
                    'before' => $before,
                    'table' => 'kesiswaan_proker',
                    'operation' => 'hard_delete'
                ]
            );
        }
        
        return $result;
    }

    // =========================================================================
    // SUBMENU 2: PMBM / PPDB & MATSAMA
    // =========================================================================

    public function getMatsamaList(int $idTp, ?int $hariKe = null): array
    {
        if (!$this->db->table_exists('kesiswaan_matsama')) {
            return [];
        }
        $this->db->from('kesiswaan_matsama')->where('id_tp', $idTp);
        if (!empty($hariKe) && $hariKe > 0) {
            $this->db->where('hari_ke', $hariKe);
        }
        return $this->db->order_by('hari_ke', 'ASC')->order_by('tanggal', 'ASC')->order_by('waktu', 'ASC')->get()->result();
    }

    public function saveMatsama(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $allowedKat = ['moderasi_beragama', 'budaya_madrasah', 'anti_kekerasan', 'kurikulum_kbc', 'osim_ekskul', 'ibadah_karakter'];
        $payload = [
            'id_tp'    => (int)$data['id_tp'],
            'hari_ke'  => max(1, min(7, (int)($data['hari_ke'] ?? 1))),
            'tanggal'  => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'waktu'    => trim((string)($data['waktu'] ?? '07.30 - 09.00')),
            'kategori' => in_array($data['kategori'] ?? '', $allowedKat, true) ? $data['kategori'] : 'budaya_madrasah',
            'materi'   => trim((string)($data['materi'] ?? '')),
            'pemateri' => trim((string)($data['pemateri'] ?? '')),
            'tempat'   => trim((string)($data['tempat'] ?? 'Aula Madrasah')),
            'status'   => in_array($data['status'] ?? '', ['terjadwal', 'selesai'], true) ? $data['status'] : 'terjadwal',
            'catatan'  => trim((string)($data['catatan'] ?? '')),
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('kesiswaan_matsama', $payload);
            return $id;
        }
        $this->db->insert('kesiswaan_matsama', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteMatsama(int $id): bool
    {
        // Capture before state for audit trail
        $before = $this->db->where('id', $id)->get('kesiswaan_matsama')->row_array();
        
        $result = (bool)$this->db->where('id', $id)->delete('kesiswaan_matsama');
        
        // Log deletion for compliance and security audit
        if ($result && $before) {
            $CI =& get_instance();
            $CI->load->library('Audit_logger');
            $CI->audit_logger->log(
                'delete',
                'kesiswaan_matsama',
                $id,
                [
                    'before' => $before,
                    'table' => 'kesiswaan_matsama',
                    'operation' => 'hard_delete'
                ]
            );
        }
        
        return $result;
    }

    // =========================================================================
    // LIVE SUMMARIES DARI MODUL EXISTING NOS
    // =========================================================================

    public function getPpdbLiveSummary(): array
    {
        if (!$this->db->table_exists('ppdb_peserta')) {
            return ['total' => 0, 'diterima' => 0, 'lengkap' => 0, 'gelombang' => 0];
        }
        $total     = $this->db->count_all('ppdb_peserta');
        $diterima  = $this->db->where('status_kelulusan', 'lulus')->count_all_results('ppdb_peserta');
        $lengkap   = $this->db->where('status_berkas', 'lengkap')->count_all_results('ppdb_peserta');
        $gelombang = $this->db->table_exists('ppdb_gelombang') ? $this->db->count_all('ppdb_gelombang') : 0;

        return [
            'total'     => $total,
            'diterima'  => $diterima,
            'lengkap'   => $lengkap,
            'gelombang' => $gelombang,
        ];
    }

    public function getGlobalKesiswaanStats(int $idTp, int $idSmt): array
    {
        $siswaAktif = $this->db->table_exists('kelas_siswa')
            ? $this->db->where('id_tp', $idTp)->where('id_smt', $idSmt)->count_all_results('kelas_siswa')
            : 0;
        $disiplinTotal = $this->db->table_exists('disiplin_catatan')
            ? $this->db->where('id_tp', $idTp)->count_all_results('disiplin_catatan')
            : 0;
        $bkTotal = $this->db->table_exists('disiplin_tindak_lanjut')
            ? $this->db->count_all('disiplin_tindak_lanjut')
            : 0;
        $ekstraTotal = $this->db->table_exists('master_ekstra')
            ? $this->db->count_all('master_ekstra')
            : 0;
        $alumniTotal = $this->db->table_exists('buku_induk')
            ? $this->db->where('status', 2)->count_all_results('buku_induk')
            : 0;
        $matsamaTotal = $this->db->table_exists('kesiswaan_matsama')
            ? $this->db->where('id_tp', $idTp)->count_all_results('kesiswaan_matsama')
            : 0;
        $tppkTotal = $this->db->table_exists('kesiswaan_tppk')
            ? $this->db->where('id_tp', $idTp)->count_all_results('kesiswaan_tppk')
            : 0;
        $tppkSelesai = $this->db->table_exists('kesiswaan_tppk')
            ? $this->db->where('id_tp', $idTp)->where('status', 'selesai')->count_all_results('kesiswaan_tppk')
            : 0;
        $osimPengurus = $this->db->table_exists('kesiswaan_osim')
            ? $this->db->where('id_tp', $idTp)->where('jenis', 'pengurus')->count_all_results('kesiswaan_osim')
            : 0;
        $osimKegiatan = $this->db->table_exists('kesiswaan_osim')
            ? $this->db->where('id_tp', $idTp)->where('jenis', 'kegiatan')->count_all_results('kesiswaan_osim')
            : 0;
        $jurnalEkskul = $this->db->table_exists('kesiswaan_ekskul_jurnal')
            ? $this->db->where('id_tp', $idTp)->count_all_results('kesiswaan_ekskul_jurnal')
            : 0;
        $prestasiTotal = $this->db->table_exists('kesiswaan_prestasi')
            ? $this->db->where('id_tp', $idTp)->count_all_results('kesiswaan_prestasi')
            : 0;
        $prestasiJuara = $this->db->table_exists('kesiswaan_prestasi')
            ? $this->db->where('id_tp', $idTp)->where('status', 'juara')->count_all_results('kesiswaan_prestasi')
            : 0;
        $pipTotal = $this->db->table_exists('kesiswaan_layanan')
            ? $this->db->where('id_tp', $idTp)->where_in('jenis_layanan', ['pip', 'beasiswa'])->count_all_results('kesiswaan_layanan')
            : 0;
        $uksTotal = $this->db->table_exists('kesiswaan_layanan')
            ? $this->db->where('id_tp', $idTp)->where('jenis_layanan', 'uks')->count_all_results('kesiswaan_layanan')
            : 0;
        $mutasiTotal = $this->db->table_exists('kesiswaan_layanan')
            ? $this->db->where('id_tp', $idTp)->where_in('jenis_layanan', ['mutasi_masuk', 'mutasi_keluar'])->count_all_results('kesiswaan_layanan')
            : 0;

        return [
            'siswa_aktif'    => $siswaAktif,
            'disiplin_total' => $disiplinTotal,
            'bk_total'       => $bkTotal,
            'ekstra_total'   => $ekstraTotal,
            'alumni_total'   => $alumniTotal,
            'matsama_total'  => $matsamaTotal,
            'tppk_total'     => $tppkTotal,
            'tppk_selesai'   => $tppkSelesai,
            'osim_pengurus'  => $osimPengurus,
            'osim_kegiatan'  => $osimKegiatan,
            'jurnal_ekskul'  => $jurnalEkskul,
            'prestasi_total' => $prestasiTotal,
            'prestasi_juara' => $prestasiJuara,
            'pip_total'      => $pipTotal,
            'uks_total'      => $uksTotal,
            'mutasi_total'   => $mutasiTotal,
            'ppdb'           => $this->getPpdbLiveSummary(),
        ];
    }

    // =========================================================================
    // SUBMENU 3: TPPK ANTI-KEKERASAN (PMA 73/2022 & PERMENDIKBUDRISTEK 46/2023)
    // =========================================================================

    public function getTppkList(int $idTp, ?string $status = null): array
    {
        if (!$this->db->table_exists('kesiswaan_tppk')) {
            return [];
        }
        $this->db->select('t.*, s.nama as nama_siswa, s.nis')
            ->from('kesiswaan_tppk t')
            ->join('master_siswa s', 't.id_siswa_terlapor = s.id_siswa', 'left')
            ->where('t.id_tp', $idTp);

        if (!empty($status) && in_array($status, ['investigasi', 'pendampingan', 'selesai'], true)) {
            $this->db->where('t.status', $status);
        }
        return $this->db->order_by('t.tanggal_lapor', 'DESC')->order_by('t.id', 'DESC')->get()->result();
    }

    public function saveTppk(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $allowedKat = ['perundungan', 'fisik', 'verbal', 'digital', 'seksual', 'intoleransi'];
        $kode = trim((string)($data['kode_kasus'] ?? ''));
        if ($kode === '') {
            $kode = 'TPPK-' . date('Y') . '-' . str_pad((string)rand(10, 999), 3, '0', STR_PAD_LEFT);
        }
        $payload = [
            'id_tp'              => (int)$data['id_tp'],
            'kode_kasus'         => $kode,
            'tanggal_lapor'      => !empty($data['tanggal_lapor']) ? $data['tanggal_lapor'] : date('Y-m-d'),
            'kategori_kekerasan' => in_array($data['kategori_kekerasan'] ?? '', $allowedKat, true) ? $data['kategori_kekerasan'] : 'perundungan',
            'id_siswa_terlapor'  => !empty($data['id_siswa_terlapor']) ? (int)$data['id_siswa_terlapor'] : null,
            'ringkasan_rahasia'  => trim((string)($data['ringkasan_rahasia'] ?? '')),
            'langkah_penanganan' => trim((string)($data['langkah_penanganan'] ?? '')),
            'status'             => in_array($data['status'] ?? '', ['investigasi', 'pendampingan', 'selesai'], true) ? $data['status'] : 'investigasi',
            'ditangani_oleh'     => trim((string)($data['ditangani_oleh'] ?? 'Tim TPPK & Guru BK')),
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('kesiswaan_tppk', $payload);
            return $id;
        }
        $this->db->insert('kesiswaan_tppk', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteTppk(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('kesiswaan_tppk');
    }

    // =========================================================================
    // SUBMENU 4: OSIM, LDKS & JURNAL EKSTRAKURIKULER
    // =========================================================================

    public function getOsimList(int $idTp, string $jenis = 'pengurus'): array
    {
        if (!$this->db->table_exists('kesiswaan_osim')) {
            return [];
        }
        return $this->db->select('o.*, s.nama as nama_siswa, s.nis')
            ->from('kesiswaan_osim o')
            ->join('master_siswa s', 'o.id_siswa = s.id_siswa', 'left')
            ->where('o.id_tp', $idTp)
            ->where('o.jenis', $jenis)
            ->order_by('o.urutan', 'ASC')
            ->order_by('o.tanggal', 'DESC')
            ->get()
            ->result();
    }

    public function saveOsim(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $jenis = ($data['jenis'] ?? '') === 'kegiatan' ? 'kegiatan' : 'pengurus';
        $payload = [
            'id_tp'          => (int)$data['id_tp'],
            'jenis'          => $jenis,
            'id_siswa'       => !empty($data['id_siswa']) ? (int)$data['id_siswa'] : null,
            'jabatan_sekbid' => trim((string)($data['jabatan_sekbid'] ?? '')),
            'nama_kegiatan'  => trim((string)($data['nama_kegiatan'] ?? '')),
            'tanggal'        => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'status'         => in_array($data['status'] ?? '', ['aktif', 'terjadwal', 'berjalan', 'selesai'], true) ? $data['status'] : 'aktif',
            'catatan'        => trim((string)($data['catatan'] ?? '')),
            'urutan'         => max(1, (int)($data['urutan'] ?? 1)),
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('kesiswaan_osim', $payload);
            return $id;
        }
        $this->db->insert('kesiswaan_osim', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteOsim(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('kesiswaan_osim');
    }

    public function getEkskulJurnalList(int $idTp, ?int $idEkstra = null): array
    {
        if (!$this->db->table_exists('kesiswaan_ekskul_jurnal')) {
            return [];
        }
        $this->db->select('j.*, me.nama_ekstra, me.kode_ekstra')
            ->from('kesiswaan_ekskul_jurnal j')
            ->join('master_ekstra me', 'j.id_ekstra = me.id_ekstra', 'left')
            ->where('j.id_tp', $idTp);

        if (!empty($idEkstra) && $idEkstra > 0) {
            $this->db->where('j.id_ekstra', $idEkstra);
        }
        return $this->db->order_by('j.tanggal', 'DESC')->order_by('j.id', 'DESC')->get()->result();
    }

    public function saveEkskulJurnal(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'          => (int)$data['id_tp'],
            'id_smt'         => (int)($data['id_smt'] ?? 1),
            'id_ekstra'      => (int)$data['id_ekstra'],
            'pembina_nama'   => trim((string)($data['pembina_nama'] ?? '')),
            'tanggal'        => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'materi_latihan' => trim((string)($data['materi_latihan'] ?? '')),
            'jumlah_hadir'   => max(0, (int)($data['jumlah_hadir'] ?? 0)),
            'catatan'        => trim((string)($data['catatan'] ?? '')),
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('kesiswaan_ekskul_jurnal', $payload);
            return $id;
        }
        $this->db->insert('kesiswaan_ekskul_jurnal', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteEkskulJurnal(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('kesiswaan_ekskul_jurnal');
    }

    // =========================================================================
    // SUBMENU 5: TALENTA & PRESTASI (OMI: KSM & MYRES — PENDIS 4657/2025)
    // =========================================================================

    public function getPrestasiList(int $idTp, ?string $ajang = null): array
    {
        if (!$this->db->table_exists('kesiswaan_prestasi')) {
            return [];
        }
        $this->db->select('p.*, s.nama as nama_siswa, s.nis')
            ->from('kesiswaan_prestasi p')
            ->join('master_siswa s', 'p.id_siswa = s.id_siswa', 'left')
            ->where('p.id_tp', $idTp);

        if (!empty($ajang) && in_array($ajang, ['OMI_KSM', 'OMI_MYRES', 'OSN', 'AKSIOMA', 'POSPEDA', 'LAINNYA'], true)) {
            $this->db->where('p.ajang', $ajang);
        }
        return $this->db->order_by('p.tanggal', 'DESC')->order_by('p.id', 'DESC')->get()->result();
    }

    public function savePrestasi(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $allowedAjang = ['OMI_KSM', 'OMI_MYRES', 'OSN', 'AKSIOMA', 'POSPEDA', 'LAINNYA'];
        $allowedTingkat = ['madrasah', 'kabupaten', 'provinsi', 'nasional', 'internasional'];
        $allowedStatus = ['pembinaan', 'berangkat', 'juara', 'partisipasi'];

        $payload = [
            'id_tp'        => (int)$data['id_tp'],
            'id_siswa'     => (int)$data['id_siswa'],
            'ajang'        => in_array($data['ajang'] ?? '', $allowedAjang, true) ? $data['ajang'] : 'OMI_KSM',
            'nama_lomba'   => trim((string)($data['nama_lomba'] ?? '')),
            'bidang'       => trim((string)($data['bidang'] ?? '')),
            'tingkat'      => in_array($data['tingkat'] ?? '', $allowedTingkat, true) ? $data['tingkat'] : 'kabupaten',
            'peringkat'    => trim((string)($data['peringkat'] ?? '')),
            'tanggal'      => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'pembina_nama' => trim((string)($data['pembina_nama'] ?? '')),
            'status'       => in_array($data['status'] ?? '', $allowedStatus, true) ? $data['status'] : 'pembinaan',
            'catatan'      => trim((string)($data['catatan'] ?? '')),
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('kesiswaan_prestasi', $payload);
            return $id;
        }
        $this->db->insert('kesiswaan_prestasi', $payload);
        return (int)$this->db->insert_id();
    }

    public function deletePrestasi(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('kesiswaan_prestasi');
    }

    // =========================================================================
    // SUBMENU 6: LAYANAN PIP (PENDIS 60/2025), BEASISWA, UKS & BUKU MUTASI
    // =========================================================================

    public function getLayananList(int $idTp, array $jenisList = []): array
    {
        if (!$this->db->table_exists('kesiswaan_layanan')) {
            return [];
        }
        $this->db->select('l.*, s.nama as nama_siswa, s.nis, s.nisn, s.tempat_lahir, s.tanggal_lahir, s.jenis_kelamin, s.nama_ayah')
            ->from('kesiswaan_layanan l')
            ->join('master_siswa s', 'l.id_siswa = s.id_siswa', 'left')
            ->where('l.id_tp', $idTp);

        if (!empty($jenisList)) {
            $this->db->where_in('l.jenis_layanan', $jenisList);
        }
        return $this->db->order_by('l.tanggal', 'DESC')->order_by('l.id', 'DESC')->get()->result();
    }

    public function getLayananById(int $id)
    {
        if (!$this->db->table_exists('kesiswaan_layanan')) {
            return null;
        }
        return $this->db->select('l.*, s.nama as nama_siswa, s.nis, s.nisn, s.tempat_lahir, s.tanggal_lahir, s.jenis_kelamin, s.nama_ayah, s.alamat')
            ->from('kesiswaan_layanan l')
            ->join('master_siswa s', 'l.id_siswa = s.id_siswa', 'left')
            ->where('l.id', $id)
            ->get()
            ->row();
    }

    public function saveLayanan(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $allowedJenis = ['pip', 'beasiswa', 'uks', 'mutasi_masuk', 'mutasi_keluar'];
        $payload = [
            'id_tp'               => (int)$data['id_tp'],
            'jenis_layanan'       => in_array($data['jenis_layanan'] ?? '', $allowedJenis, true) ? $data['jenis_layanan'] : 'pip',
            'id_siswa'            => (int)$data['id_siswa'],
            'tanggal'             => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'judul_keterangan'    => trim((string)($data['judul_keterangan'] ?? '')),
            'nominal_atau_tujuan' => trim((string)($data['nominal_atau_tujuan'] ?? '')),
            'nomor_surat'         => trim((string)($data['nomor_surat'] ?? '')),
            'tahap_atau_status'   => trim((string)($data['tahap_atau_status'] ?? '')),
            'catatan'             => trim((string)($data['catatan'] ?? '')),
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('kesiswaan_layanan', $payload);
            return $id;
        }
        $this->db->insert('kesiswaan_layanan', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteLayanan(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('kesiswaan_layanan');
    }
}
