<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kurikulum_model
 * Core Living Curriculum Engine untuk penyusunan & integrasi:
 * - KURMA (Kurikulum Madrasah — Kemenag: KMA 450/2024 jo. KMA 1503/2025, Kepdirjen Pendis 6077/2025, 9941/2025 & 4860/2026, BSKAP 046/H/KR/2025, 8 DPL + KBC/Panca Cinta)
 * - KSP (Kurikulum Satuan Pendidikan — Dinas: Permendikbudristek 12/2024 jo. Permendikdasmen 9,10,11,12,13/2025 & 1/2026, BSKAP 046/H/KR/2025, 8 DPL + Deep Learning)
 */
class Kurikulum_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    /**
     * Buat 6 tabel relasional kurikulum secara idempoten (additive di nos_staging)
     */
    public function ensureTables(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `kurikulum_dokumen` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_tp` INT NOT NULL,
                `mode_naungan` ENUM('kemenag','dinas') NOT NULL DEFAULT 'kemenag',
                `jenjang_label` VARCHAR(30) NOT NULL DEFAULT 'MA',
                `judul_dokumen` VARCHAR(255) NOT NULL DEFAULT '',
                `nomor_sk` VARCHAR(120) NOT NULL DEFAULT '',
                `status` ENUM('draft','reviu','disahkan') NOT NULL DEFAULT 'draft',
                `catatan_reviu` TEXT NULL,
                `nama_kepala` VARCHAR(120) NOT NULL DEFAULT '',
                `nip_kepala` VARCHAR(50) NOT NULL DEFAULT '',
                `nama_komite` VARCHAR(120) NOT NULL DEFAULT '',
                `jabatan_pengesah` VARCHAR(180) NOT NULL DEFAULT '',
                `nama_pengesah` VARCHAR(120) NOT NULL DEFAULT '',
                `nip_pengesah` VARCHAR(50) NOT NULL DEFAULT '',
                `tanggal_pengesahan` DATE NULL,
                `kota_pengesahan` VARCHAR(80) NOT NULL DEFAULT '',
                `discovery_json` LONGTEXT NULL,
                `stats_snapshot_json` LONGTEXT NULL,
                `cloned_from_id` INT UNSIGNED NULL,
                `updated_by` INT UNSIGNED NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_kur_tp` (`id_tp`),
                KEY `idx_kur_mode_status` (`mode_naungan`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `kurikulum_bab_narasi` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `dokumen_id` INT UNSIGNED NOT NULL,
                `bab_utama` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `kode_subbab` VARCHAR(30) NOT NULL,
                `judul_subbab` VARCHAR(200) NOT NULL,
                `urutan` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
                `konten_html` LONGTEXT NULL,
                `sumber_penulisan` ENUM('kosong','manual','ai_assisted') NOT NULL DEFAULT 'kosong',
                `updated_by` INT UNSIGNED NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_kur_bab_kode` (`dokumen_id`, `kode_subbab`),
                KEY `idx_kur_bab_urut` (`dokumen_id`, `urutan`),
                CONSTRAINT `fk_kur_bab_dok` FOREIGN KEY (`dokumen_id`) REFERENCES `kurikulum_dokumen` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `kurikulum_struktur_jp` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `dokumen_id` INT UNSIGNED NOT NULL,
                `id_mapel` INT NULL,
                `nama_mapel` VARCHAR(150) NOT NULL,
                `kelompok` ENUM('pai_arab','wajib','pilihan','mulok') NOT NULL DEFAULT 'wajib',
                `tingkat` VARCHAR(20) NOT NULL DEFAULT 'Semua',
                `jp_intra_minggu` TINYINT UNSIGNED NOT NULL DEFAULT 2,
                `jp_kokurikuler_tahun` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `pekan_efektif` TINYINT UNSIGNED NOT NULL DEFAULT 36,
                `total_jp_tahun` SMALLINT UNSIGNED NOT NULL DEFAULT 72,
                `alokasi_blok` VARCHAR(20) NOT NULL DEFAULT '2',
                `keterangan` VARCHAR(255) NOT NULL DEFAULT '',
                `urutan` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_kur_jp_dok` (`dokumen_id`, `kelompok`, `urutan`),
                CONSTRAINT `fk_kur_jp_dok` FOREIGN KEY (`dokumen_id`) REFERENCES `kurikulum_dokumen` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `kurikulum_kokurikuler` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `dokumen_id` INT UNSIGNED NOT NULL,
                `nama_program` VARCHAR(200) NOT NULL,
                `tema` VARCHAR(150) NOT NULL DEFAULT '',
                `dimensi_dpl_json` TEXT NULL,
                `panca_cinta_json` TEXT NULL,
                `mapel_terkait` VARCHAR(255) NOT NULL DEFAULT '',
                `tingkat_sasaran` VARCHAR(50) NOT NULL DEFAULT 'Semua Tingkat',
                `semester` ENUM('1','2','1 & 2') NOT NULL DEFAULT '1 & 2',
                `alokasi_jp` SMALLINT UNSIGNED NOT NULL DEFAULT 36,
                `bentuk_kegiatan` TEXT NULL,
                `asesmen_ringkas` TEXT NULL,
                `urutan` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_kur_kok_dok` (`dokumen_id`, `urutan`),
                CONSTRAINT `fk_kur_kok_dok` FOREIGN KEY (`dokumen_id`) REFERENCES `kurikulum_dokumen` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `kurikulum_kalender` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `dokumen_id` INT UNSIGNED NOT NULL,
                `semester` ENUM('1','2') NOT NULL DEFAULT '1',
                `tanggal_mulai` DATE NOT NULL,
                `tanggal_selesai` DATE NULL,
                `kategori` ENUM('kbm_efektif','asesmen','kokurikuler','libur','hari_besar','rapor') NOT NULL DEFAULT 'kbm_efektif',
                `uraian` VARCHAR(255) NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_kur_kal_dok` (`dokumen_id`, `semester`, `tanggal_mulai`),
                CONSTRAINT `fk_kur_kal_dok` FOREIGN KEY (`dokumen_id`) REFERENCES `kurikulum_dokumen` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `kurikulum_evaluasi_rapat` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `dokumen_id` INT UNSIGNED NOT NULL,
                `tanggal_rapat` DATE NOT NULL,
                `pimpinan_rapat` VARCHAR(120) NOT NULL DEFAULT '',
                `komponen_terdampak` VARCHAR(80) NOT NULL DEFAULT 'Umum',
                `jenis_tindakan` ENUM('dipertahankan','disempurnakan','ditambahkan','dihapus') NOT NULL DEFAULT 'disempurnakan',
                `uraian_evaluasi` TEXT NOT NULL,
                `tindak_lanjut` TEXT NULL,
                `created_by` INT UNSIGNED NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_kur_eval_dok` (`dokumen_id`, `tanggal_rapat`),
                CONSTRAINT `fk_kur_eval_dok` FOREIGN KEY (`dokumen_id`) REFERENCES `kurikulum_dokumen` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        if ($this->db->table_exists('kurikulum_mgmp_log')) {
            $ownerColumn = $this->db->query("SHOW COLUMNS FROM `kurikulum_mgmp_log` LIKE 'id_guru'")->row();
            if (!$ownerColumn) $this->db->query("ALTER TABLE `kurikulum_mgmp_log` ADD COLUMN `id_guru` INT NULL AFTER `id_smt`, ADD KEY `idx_mgmp_guru` (`id_guru`)");
        }

        if ($this->db->table_exists('kurikulum_cp_bank') && !$this->db->field_exists('tingkat_kelas', 'kurikulum_cp_bank')) {
            $this->db->query("ALTER TABLE `kurikulum_cp_bank` ADD COLUMN `tingkat_kelas` VARCHAR(20) NULL COMMENT 'Tingkat/kelas sasaran (misal: 1-2, 7-9, 10, 11-12)' AFTER `fase`, ADD KEY `idx_cp_fase_tingkat` (`fase`, `tingkat_kelas`)");
            $this->db->query("UPDATE `kurikulum_cp_bank` SET `tingkat_kelas` = CASE `fase` WHEN 'A' THEN '1-2' WHEN 'B' THEN '3-4' WHEN 'C' THEN '5-6' WHEN 'D' THEN '7-9' WHEN 'E' THEN '10' WHEN 'F' THEN '11-12' ELSE NULL END WHERE `tingkat_kelas` IS NULL OR `tingkat_kelas` = ''");
        }
    }

    /**
     * Seed 2 Atomic Canonical Knowledge Docs & 2 AI Skills khusus Penyusun KURMA & KSP
     * ke dalam tabel ai_knowledge_docs (+ chunks) dan ai_skills secara idempoten.
     */
    public function ensureKurikulumKnowledgeAndSkills(): array
    {
        $this->load->library('AiKnowledgeEngine');
        $this->load->model('Aiknowledge_model', 'aiknowledge');

        $seededDocs = 0;
        $seededSkills = 0;

        foreach ($this->getCanonicalKurikulumDocs() as $doc) {
            $existing = $this->aiknowledge->getDocByCode($doc['doc_code']);
            if ($existing) {
                continue;
            }
            $chunks = $this->aiknowledgeengine->parseAndChunk($doc['content'], 'md', $doc['title'], $doc['tags']);
            $this->aiknowledge->saveDocWithChunks([
                'doc_code'      => $doc['doc_code'],
                'title'         => $doc['title'],
                'scope'         => $doc['scope'],
                'category'      => $doc['category'],
                'format'        => 'md',
                'tags'          => $doc['tags'],
                'metadata_json' => json_encode($doc['metadata'], JSON_UNESCAPED_UNICODE),
                'content'       => $doc['content'],
                'priority'      => $doc['priority'],
                'is_active'     => 1,
                'is_builtin'    => 1,
            ], $chunks, null);
            $seededDocs++;
        }

        foreach ($this->getCanonicalKurikulumSkills() as $sk) {
            $existing = $this->aiknowledge->getSkillByCode($sk['skill_code']);
            if ($existing) {
                continue;
            }
            $sk['is_active']  = 1;
            $sk['is_builtin'] = 1;
            $this->aiknowledge->saveSkill($sk, null);
            $seededSkills++;
        }

        return ['docs' => $seededDocs, 'skills' => $seededSkills];
    }

    /**
     * Deteksi jenjang label dari setting NOS
     */
    public function detectJenjangLabel($setting, string $mode): string
    {
        $j = (int)($setting->jenjang ?? 3);
        if ($mode === 'kemenag') {
            if ($j === 1) return 'MI';
            if ($j === 2) return 'MTs';
            return 'MA';
        }
        if ($j === 1) return 'SD';
        if ($j === 2) return 'SMP';
        return 'SMA';
    }

    /**
     * Ambil atau buat dokumen KURMA/KSP untuk Tahun Pelajaran tertentu
     */
    public function getOrCreateDokumen(int $idTp, int $idSmt, $setting): object
    {
        $doc = $this->db->get_where('kurikulum_dokumen', ['id_tp' => $idTp])->row();
        if ($doc) {
            // Pastikan bab default tersedia
            $babCount = $this->db->where('dokumen_id', (int)$doc->id)->count_all_results('kurikulum_bab_narasi');
            if ($babCount === 0) {
                $this->seedDefaultBab((int)$doc->id, $doc->mode_naungan);
            }
            return $doc;
        }

        $this->load->library('AiKnowledgeEngine');
        $mode = $this->aiknowledgeengine->detectDefaultScope($setting);
        $jenjangLabel = $this->detectJenjangLabel($setting, $mode);

        $tpRow = $this->db->get_where('master_tp', ['id_tp' => $idTp])->row();
        $tahunStr = $tpRow ? $tpRow->tahun : date('Y') . '/' . (date('Y') + 1);
        $namaLembaga = !empty($setting->sekolah) ? $setting->sekolah : 'Satuan Pendidikan';

        $judul = ($mode === 'kemenag')
            ? "Kurikulum Madrasah (KURMA) {$namaLembaga} Tahun Pelajaran {$tahunStr}"
            : "Kurikulum Satuan Pendidikan (KSP) {$namaLembaga} Tahun Pelajaran {$tahunStr}";

        $jabatanPengesah = ($mode === 'kemenag')
            ? 'Kepala Kantor Kementerian Agama Kab./Kota u.b. Kasi Pendidikan Madrasah'
            : 'Kepala Dinas Pendidikan / Cabang Dinas Pendidikan';

        $stats = $this->collectAutoPullStats($idTp, $idSmt, $setting);

        $this->db->insert('kurikulum_dokumen', [
            'id_tp'               => $idTp,
            'mode_naungan'        => $mode,
            'jenjang_label'       => $jenjangLabel,
            'judul_dokumen'       => $judul,
            'status'              => 'draft',
            'nama_kepala'         => (string)($setting->kepsek ?? ''),
            'nip_kepala'          => (string)($setting->nip ?? ''),
            'jabatan_pengesah'    => $jabatanPengesah,
            'kota_pengesahan'     => (string)($setting->kota ?? ''),
            'discovery_json'      => json_encode($this->getEmptyDiscoveryStructure(), JSON_UNESCAPED_UNICODE),
            'stats_snapshot_json' => json_encode($stats, JSON_UNESCAPED_UNICODE),
        ]);

        $docId = (int)$this->db->insert_id();
        $this->seedDefaultBab($docId, $mode);
        $this->seedStrukturJpFromDatabase($docId, $idTp, $idSmt, $mode);

        return $this->db->get_where('kurikulum_dokumen', ['id' => $docId])->row();
    }

    /**
     * Daftar 13 sub-bab kanonis (Bab I s.d. Bab V) adaptif KURMA Kemenag / KSP Dinas
     */
    public function getCanonicalBabTemplate(string $mode): array
    {
        $isMadrasah = ($mode === 'kemenag');
        $satpen = $isMadrasah ? 'Madrasah' : 'Satuan Pendidikan';

        return [
            ['bab' => 1, 'kode' => '1.1', 'urut' => 1,  'judul' => "Analisis Karakteristik Peserta Didik, Pendidik, dan Tenaga Kependidikan"],
            ['bab' => 1, 'kode' => '1.2', 'urut' => 2,  'judul' => "Analisis Konteks Sosial, Budaya, Geografis, dan Kemitraan {$satpen}"],
            ['bab' => 1, 'kode' => '1.3', 'urut' => 3,  'judul' => "Analisis SWOT, Kekhasan, dan Fokus Pengembangan Tahun Berjalan"],
            ['bab' => 2, 'kode' => '2.1', 'urut' => 4,  'judul' => "Visi {$satpen}"],
            ['bab' => 2, 'kode' => '2.2', 'urut' => 5,  'judul' => "Misi {$satpen}"],
            ['bab' => 2, 'kode' => '2.3', 'urut' => 6,  'judul' => $isMadrasah
                ? "Tujuan {$satpen} (Terintegrasi 8 Dimensi Profil Lulusan & Panca Cinta KBC)"
                : "Tujuan {$satpen} (Terintegrasi 8 Dimensi Profil Lulusan)"],
            ['bab' => 3, 'kode' => '3.1', 'urut' => 7,  'judul' => "Pengorganisasian Pembelajaran Intrakurikuler & Muatan Lokal"],
            ['bab' => 3, 'kode' => '3.2', 'urut' => 8,  'judul' => $isMadrasah
                ? "Pengorganisasian Kokurikuler (8 Dimensi Profil Lulusan & Kurikulum Berbasis Cinta)"
                : "Pengorganisasian Kokurikuler (Penguatan 8 Dimensi Profil Lulusan)"],
            ['bab' => 3, 'kode' => '3.3', 'urut' => 9,  'judul' => "Pengorganisasian Ekstrakurikuler dan Pembiasaan Karakter"],
            ['bab' => 4, 'kode' => '4.1', 'urut' => 10, 'judul' => "Perencanaan Pembelajaran Ruang Lingkup {$satpen} (CP, TP, ATP & Deep Learning)"],
            ['bab' => 4, 'kode' => '4.2', 'urut' => 11, 'judul' => "Perencanaan Pembelajaran Ruang Lingkup Kelas, Asesmen, dan KKTP"],
            ['bab' => 4, 'kode' => '4.3', 'urut' => 12, 'judul' => "Kriteria Kenaikan Kelas, Kelulusan, dan Mutasi Peserta Didik"],
            ['bab' => 5, 'kode' => '5.1', 'urut' => 13, 'judul' => "Pendampingan, Supervisi, Evaluasi Kurikulum, dan Pengembangan Profesional"],
        ];
    }

    public function seedDefaultBab(int $dokumenId, string $mode): void
    {
        $rows = [];
        foreach ($this->getCanonicalBabTemplate($mode) as $tpl) {
            $rows[] = [
                'dokumen_id'       => $dokumenId,
                'bab_utama'        => $tpl['bab'],
                'kode_subbab'      => $tpl['kode'],
                'judul_subbab'     => $tpl['judul'],
                'urutan'           => $tpl['urut'],
                'konten_html'      => '',
                'sumber_penulisan' => 'kosong',
            ];
        }
        if (!empty($rows)) {
            $this->db->insert_batch('kurikulum_bab_narasi', $rows);
        }
    }

    /**
     * Sinkronisasi awal Struktur JP dari master_mapel + jadwal_mapel_bobot
     */
    public function seedStrukturJpFromDatabase(int $dokumenId, int $idTp, int $idSmt, string $mode): void
    {
        $exist = $this->db->where('dokumen_id', $dokumenId)->count_all_results('kurikulum_struktur_jp');
        if ($exist > 0) {
            return;
        }

        // Ambil mapel yang benar-benar aktif diajarkan pada TP & SMT ini (atau fallback master_mapel)
        $mapels = $this->db->select('mm.id_mapel, mm.nama_mapel, mm.kode, COALESCE(jmb.beban_jp, 2) AS beban_jp, COALESCE(jmb.alokasi_blok, "2") AS alokasi_blok')
            ->from('master_mapel mm')
            ->join('jadwal_mapel_bobot jmb', 'jmb.id_mapel = mm.id_mapel AND jmb.id_tp = ' . (int)$idTp . ' AND jmb.id_smt = ' . (int)$idSmt, 'left')
            ->where('mm.status', '1')
            ->order_by('mm.urutan_tampil', 'ASC')
            ->order_by('mm.nama_mapel', 'ASC')
            ->get()
            ->result();

        $paiKeywords   = ['quran', 'hadis', 'fiqih', 'fikih', 'akidah', 'akhlak', 'sejarah kebudayaan islam', 'bahasa arab', 'agama islam', 'pabp'];
        $mulokKeywords = ['sunda', 'jawa', 'daerah', 'baca tulis', 'btq', 'tahfiz', 'mulok'];
        $pilihanKeywords = ['koding', 'informatika', 'peminatan', 'ekonomi', 'geografi', 'sosiologi', 'biologi', 'fisika', 'kimia', 'antropologi', 'jepang', 'jerman'];

        $inserts = [];
        $urut = 1;
        foreach ($mapels as $m) {
            $nm = strtolower($m->nama_mapel);
            if (strpos($nm, 'test') !== false) {
                continue;
            }
            $kel = 'wajib';
            foreach ($paiKeywords as $kw) {
                if (strpos($nm, $kw) !== false) { $kel = 'pai_arab'; break; }
            }
            if ($kel === 'wajib') {
                foreach ($mulokKeywords as $kw) {
                    if (strpos($nm, $kw) !== false) { $kel = 'mulok'; break; }
                }
            }
            if ($kel === 'wajib') {
                foreach ($pilihanKeywords as $kw) {
                    if (strpos($nm, $kw) !== false) { $kel = 'pilihan'; break; }
                }
            }

            $jpMinggu = max(1, (int)$m->beban_jp);
            $pekan = 36;
            $inserts[] = [
                'dokumen_id'           => $dokumenId,
                'id_mapel'             => (int)$m->id_mapel,
                'nama_mapel'           => $m->nama_mapel,
                'kelompok'             => $kel,
                'tingkat'              => 'Semua',
                'jp_intra_minggu'      => $jpMinggu,
                'jp_kokurikuler_tahun' => 0,
                'pekan_efektif'        => $pekan,
                'total_jp_tahun'       => $jpMinggu * $pekan,
                'alokasi_blok'         => (string)$m->alokasi_blok,
                'urutan'               => $urut++,
            ];
        }

        if (!empty($inserts)) {
            $this->db->insert_batch('kurikulum_struktur_jp', $inserts);
        }
    }

    /**
     * Auto-Pull Statistik Real-Time dari Database NOS (Zero Re-Typing)
     */
    public function collectAutoPullStats(int $idTp, int $idSmt, $setting = null): array
    {
        // 1. Rombel & Siswa aktif
        $rombelRows = $this->db->select('mk.id_kelas, mk.nama_kelas, mk.level_id, COUNT(ks.id_siswa) AS jml_siswa,
                SUM(CASE WHEN UPPER(ms.jenis_kelamin) = "L" THEN 1 ELSE 0 END) AS jml_l,
                SUM(CASE WHEN UPPER(ms.jenis_kelamin) = "P" THEN 1 ELSE 0 END) AS jml_p')
            ->from('master_kelas mk')
            ->join('kelas_siswa ks', 'ks.id_kelas = mk.id_kelas AND ks.id_tp = ' . (int)$idTp . ' AND ks.id_smt = ' . (int)$idSmt, 'left')
            ->join('master_siswa ms', 'ms.id_siswa = ks.id_siswa', 'left')
            ->where('mk.id_tp', $idTp)
            ->group_by('mk.id_kelas')
            ->order_by('mk.nama_kelas', 'ASC')
            ->get()
            ->result();

        $totalSiswa = 0;
        $totalL = 0;
        $totalP = 0;
        $rombelSummary = [];
        foreach ($rombelRows as $r) {
            $cnt = (int)$r->jml_siswa;
            $totalSiswa += $cnt;
            $totalL += (int)$r->jml_l;
            $totalP += (int)$r->jml_p;
            $rombelSummary[] = [
                'nama_kelas' => $r->nama_kelas,
                'total'      => $cnt,
                'l'          => (int)$r->jml_l,
                'p'          => (int)$r->jml_p,
            ];
        }

        // Fallback jika kelas_siswa kosong pada TP/SMT tertentu: hitung dari master_siswa
        if ($totalSiswa === 0) {
            $allSiswa = $this->db->select('COUNT(*) AS tot,
                SUM(CASE WHEN UPPER(jenis_kelamin) = "L" THEN 1 ELSE 0 END) AS jml_l,
                SUM(CASE WHEN UPPER(jenis_kelamin) = "P" THEN 1 ELSE 0 END) AS jml_p')
                ->from('master_siswa')->get()->row();
            $totalSiswa = (int)($allSiswa->tot ?? 0);
            $totalL = (int)($allSiswa->jml_l ?? 0);
            $totalP = (int)($allSiswa->jml_p ?? 0);
        }

        // 2. PTK / Guru
        $totalGuru = (int)$this->db->count_all('master_guru');
        $guruAktifMengajar = (int)$this->db->where('id_tp', $idTp)
            ->where('id_smt', $idSmt)
            ->where('mapel_kelas IS NOT NULL', null, false)
            ->count_all_results('jabatan_guru');

        // 3. Jurusan & Ekstrakurikuler
        $jurusanList = $this->db->select('nama_jurusan, kode_jurusan')->from('master_jurusan')->where('status', '1')->get()->result_array();
        $ekstraList  = $this->db->select('nama_ekstra, kode_ekstra')->from('master_ekstra')->get()->result_array();

        // 4. Konfigurasi Jam Sekolah (dari jadwal_config)
        $jadwalCfg = $this->db->get_where('jadwal_config', ['id_tp' => $idTp, 'id_smt' => $idSmt])->row();

        // 5. Total Mapel Aktif
        $totalMapel = (int)$this->db->where('status', '1')->count_all_results('master_mapel');

        return [
            'pulled_at'           => date('Y-m-d H:i:s'),
            'sekolah'             => $setting->sekolah ?? '',
            'npsn'                => $setting->npsn ?? '',
            'nss_nsm'             => $setting->nss ?? '',
            'alamat_lengkap'      => trim(($setting->alamat ?? '') . ', ' . ($setting->desa ?? '') . ', Kec. ' . ($setting->kecamatan ?? '') . ', ' . ($setting->kota ?? '') . ', ' . ($setting->provinsi ?? ''), ', '),
            'kepala_lembaga'      => $setting->kepsek ?? '',
            'total_rombel'        => count($rombelRows),
            'total_siswa'         => $totalSiswa,
            'siswa_laki'          => $totalL,
            'siswa_perempuan'     => $totalP,
            'rombel_detail'       => $rombelSummary,
            'total_guru'          => $totalGuru,
            'guru_mengajar_aktif' => $guruAktifMengajar,
            'rasio_guru_siswa'    => $totalGuru > 0 ? round($totalSiswa / $totalGuru, 1) : 0,
            'total_mapel'         => $totalMapel,
            'jurusan'             => $jurusanList,
            'ekstrakurikuler'     => $ekstraList,
            'hari_efektif'        => $jadwalCfg ? $jadwalCfg->hari_aktif : '1,2,3,4,5,6',
            'durasi_jp_menit'     => $jadwalCfg ? (int)$jadwalCfg->durasi_mapel_menit : 45,
            'jml_jam_hari'        => $jadwalCfg ? (int)$jadwalCfg->jml_jam_hari : 8,
            'jml_jam_jumat'       => $jadwalCfg && isset($jadwalCfg->jml_jam_jumat) ? (int)$jadwalCfg->jml_jam_jumat : 5,
            'jam_masuk'           => $jadwalCfg ? $jadwalCfg->jam_masuk : '07:15',
        ];
    }

    public function refreshAutoPullSnapshot(int $dokumenId, int $idTp, int $idSmt, $setting): array
    {
        $stats = $this->collectAutoPullStats($idTp, $idSmt, $setting);
        $this->db->where('id', $dokumenId)->update('kurikulum_dokumen', [
            'stats_snapshot_json' => json_encode($stats, JSON_UNESCAPED_UNICODE),
        ]);
        return $stats;
    }

    public function getEmptyDiscoveryStructure(): array
    {
        return [
            'konteks_wilayah'        => 'pedesaan',
            'karakter_sosial_ekonomi'=> '',
            'budaya_lokal_kearifan'  => '',
            'program_unggulan'       => '',
            'pembiasaan_karakter'    => '',
            'mitra_strategis'        => '',
            'swot_kekuatan'          => '',
            'swot_tantangan'         => '',
            'swot_peluang'           => '',
            'fokus_pengembangan'     => '',
            'visi_inti'              => '',
            'misi_poin'              => '',
            'tujuan_jangka_pendek'   => '',
            'tujuan_jangka_menengah' => '',
            'strategi_deep_learning' => '',
            'kebijakan_asesmen_kktp' => '',
            'kriteria_kenaikan_lulus'=> '',
            'alasan_mulok'           => '',
            'pola_supervisi_pkb'     => '',
            'jadwal_evaluasi'        => '',
        ];
    }

    public function saveDiscovery(int $dokumenId, array $payload, ?int $userId = null): bool
    {
        $template = $this->getEmptyDiscoveryStructure();
        $clean = [];
        foreach ($template as $key => $default) {
            $clean[$key] = trim((string)($payload[$key] ?? $default));
        }

        return (bool)$this->db->where('id', $dokumenId)->update('kurikulum_dokumen', [
            'discovery_json' => json_encode($clean, JSON_UNESCAPED_UNICODE),
            'updated_by'     => $userId,
        ]);
    }

    public function saveDokumenMeta(int $dokumenId, array $payload, ?int $userId = null): bool
    {
        $doc = $this->db->get_where('kurikulum_dokumen', ['id' => $dokumenId])->row();
        if (!$doc) return false;

        $newMode = in_array(($payload['mode_naungan'] ?? ''), ['kemenag', 'dinas'], true)
            ? $payload['mode_naungan']
            : $doc->mode_naungan;

        $data = [
            'mode_naungan'       => $newMode,
            'jenjang_label'      => substr(trim((string)($payload['jenjang_label'] ?? $doc->jenjang_label)), 0, 30),
            'judul_dokumen'      => substr(trim((string)($payload['judul_dokumen'] ?? $doc->judul_dokumen)), 0, 255),
            'nomor_sk'           => substr(trim((string)($payload['nomor_sk'] ?? $doc->nomor_sk)), 0, 120),
            'nama_kepala'        => substr(trim((string)($payload['nama_kepala'] ?? $doc->nama_kepala)), 0, 120),
            'nip_kepala'         => substr(trim((string)($payload['nip_kepala'] ?? $doc->nip_kepala)), 0, 50),
            'nama_komite'        => substr(trim((string)($payload['nama_komite'] ?? $doc->nama_komite)), 0, 120),
            'jabatan_pengesah'   => substr(trim((string)($payload['jabatan_pengesah'] ?? $doc->jabatan_pengesah)), 0, 180),
            'nama_pengesah'      => substr(trim((string)($payload['nama_pengesah'] ?? $doc->nama_pengesah)), 0, 120),
            'nip_pengesah'       => substr(trim((string)($payload['nip_pengesah'] ?? $doc->nip_pengesah)), 0, 50),
            'kota_pengesahan'    => substr(trim((string)($payload['kota_pengesahan'] ?? $doc->kota_pengesahan)), 0, 80),
            'tanggal_pengesahan' => !empty($payload['tanggal_pengesahan']) ? $payload['tanggal_pengesahan'] : null,
            'updated_by'         => $userId,
        ];

        $ok = (bool)$this->db->where('id', $dokumenId)->update('kurikulum_dokumen', $data);

        // Jika mode naungan berubah, perbarui judul subbab adaptif (tanpa menghapus isi narasi yang sudah ditulis)
        if ($ok && $newMode !== $doc->mode_naungan) {
            foreach ($this->getCanonicalBabTemplate($newMode) as $tpl) {
                $this->db->where('dokumen_id', $dokumenId)
                    ->where('kode_subbab', $tpl['kode'])
                    ->update('kurikulum_bab_narasi', ['judul_subbab' => $tpl['judul']]);
            }
        }

        return $ok;
    }

    public function getBabList(int $dokumenId): array
    {
        return $this->db->where('dokumen_id', $dokumenId)
            ->order_by('urutan', 'ASC')
            ->get('kurikulum_bab_narasi')
            ->result();
    }

    public function getBabById(int $dokumenId, int $babId)
    {
        return $this->db->get_where('kurikulum_bab_narasi', [
            'dokumen_id' => $dokumenId,
            'id'         => $babId,
        ])->row();
    }

    public function saveBabNarasi(int $dokumenId, int $babId, string $kontenHtml, string $sumber = 'manual', ?int $userId = null): bool
    {
        $clean = trim($kontenHtml);
        $src = ($clean === '') ? 'kosong' : (in_array($sumber, ['manual', 'ai_assisted'], true) ? $sumber : 'manual');
        return (bool)$this->db->where('dokumen_id', $dokumenId)
            ->where('id', $babId)
            ->update('kurikulum_bab_narasi', [
                'konten_html'      => $clean,
                'sumber_penulisan' => $src,
                'updated_by'       => $userId,
            ]);
    }

    /**
     * AI Narrative Assistant: Merangkai/Menyempurnakan Sub-Bab KURMA/KSP
     * Menggunakan Atomic Canonical Knowledge Base + Skill Humanis + Data Riil DB + Discovery + Log Evaluasi
     */
    public function generateBabWithAi(object $dokumen, object $bab, array $discovery, array $stats, string $extraInstruction = ''): array
    {
        $this->load->library('AiKnowledgeEngine');
        $this->load->library('MantaAiClient');
        $this->load->model('Aiknowledge_model', 'aiknowledge');

        $mode = ($dokumen->mode_naungan === 'dinas') ? 'dinas' : 'kemenag';
        $skillCode = ($mode === 'kemenag') ? 'kurma_narrator_kemenag' : 'ksp_narrator_dinas';
        $skill = $this->aiknowledge->getSkillByCode($skillCode);

        $query = $bab->judul_subbab . ' ' . ($mode === 'kemenag' ? 'KURMA KMA 1503 2025 KBC Panca Cinta 8 DPL' : 'KSP BSKAP 2025 Permendikdasmen 13 2025 8 DPL Deep Learning');
        $rag = $this->aiknowledgeengine->retrieve($query, $mode, $skill, 4);

        // Ambil ringkasan struktur JP & kokurikuler jika menyusun Bab 3 atau Bab 4
        $strukturRingkas = '';
        if ((int)$bab->bab_utama === 3) {
            $jpRows = $this->getStrukturJp((int)$dokumen->id);
            $byKel = [];
            foreach ($jpRows as $r) {
                $byKel[$r->kelompok][] = "{$r->nama_mapel} ({$r->jp_intra_minggu} JP/mgg)";
            }
            foreach ($byKel as $k => $items) {
                $strukturRingkas .= "- Kelompok " . strtoupper($k) . ": " . implode(', ', array_slice($items, 0, 15)) . "\n";
            }
            $kokRows = $this->getKokurikulerList((int)$dokumen->id);
            if (!empty($kokRows)) {
                $strukturRingkas .= "- Program Kokurikuler Terdaftar:\n";
                foreach ($kokRows as $kr) {
                    $strukturRingkas .= "  * {$kr->nama_program} (Tema: {$kr->tema}, {$kr->alokasi_jp} JP, Mapel: {$kr->mapel_terkait})\n";
                }
            }
        }

        // Ambil catatan rapat evaluasi tahunan yang relevan (jika sudah ada)
        $evalRows = $this->db->where('dokumen_id', (int)$dokumen->id)
            ->order_by('tanggal_rapat', 'DESC')
            ->limit(6)
            ->get('kurikulum_evaluasi_rapat')
            ->result();
        $evalText = '';
        foreach ($evalRows as $ev) {
            $evalText .= "- [{$ev->jenis_tindakan} · {$ev->komponen_terdampak}] {$ev->uraian_evaluasi}" . ($ev->tindak_lanjut ? " → Tindak lanjut: {$ev->tindak_lanjut}" : '') . "\n";
        }

        $ekstraNames = array_map(function ($e) { return $e['nama_ekstra'] ?? ''; }, $stats['ekstrakurikuler'] ?? []);
        $systemPrompt = $skill ? (string)$skill->system_prompt : 'Anda adalah konsultan penyusunan dokumen kurikulum nasional yang menulis secara natural, humanis, dan berbasis fakta.';
        if (!empty($rag['context_block'])) {
            $systemPrompt .= "\n\n=== REFERENSI REGULASI KANONIS (WAJIB DIRUJUK) ===\n" . $rag['context_block'];
        }

        $userPrompt = "Susunlah narasi resmi, natural, humanis, dan operasional untuk sub-bab berikut:\n"
            . "DOKUMEN: {$dokumen->judul_dokumen}\n"
            . "MODE: " . ($mode === 'kemenag' ? "KURMA Madrasah ({$dokumen->jenjang_label}) — 8 DPL terintegrasi KBC/Panca Cinta" : "KSP Dinas ({$dokumen->jenjang_label}) — 8 DPL & Deep Learning") . "\n"
            . "SUB-BAB: {$bab->kode_subbab} — {$bab->judul_subbab}\n\n"
            . "=== DATA FAKTUAL RIIL DARI DATABASE LEMBAGA (AUTO-PULL) ===\n"
            . "- Nama Lembaga: " . ($stats['sekolah'] ?? '-') . " (NPSN: " . ($stats['npsn'] ?? '-') . ", NSM/NSS: " . ($stats['nss_nsm'] ?? '-') . ")\n"
            . "- Alamat: " . ($stats['alamat_lengkap'] ?? '-') . "\n"
            . "- Kepala Lembaga: " . ($dokumen->nama_kepala ?: ($stats['kepala_lembaga'] ?? '-')) . "\n"
            . "- Peserta Didik: " . (int)($stats['total_siswa'] ?? 0) . " siswa (Laki-laki: " . (int)($stats['siswa_laki'] ?? 0) . ", Perempuan: " . (int)($stats['siswa_perempuan'] ?? 0) . ") tersebar pada " . (int)($stats['total_rombel'] ?? 0) . " rombongan belajar\n"
            . "- Pendidik & Tenaga Kependidikan: " . (int)($stats['total_guru'] ?? 0) . " PTK (aktif mengajar: " . (int)($stats['guru_mengajar_aktif'] ?? 0) . ", rasio guru:siswa = 1:" . ($stats['rasio_guru_siswa'] ?? 0) . ")\n"
            . "- Pengaturan KBM: " . ($stats['hari_efektif'] ?? '1-6') . ", jam masuk " . ($stats['jam_masuk'] ?? '07:15') . ", durasi " . (int)($stats['durasi_jp_menit'] ?? 45) . " menit/JP, maks " . (int)($stats['jml_jam_hari'] ?? 8) . " JP/hari (Jumat: " . (int)($stats['jml_jam_jumat'] ?? 5) . " JP)\n"
            . "- Ekstrakurikuler Aktif: " . (!empty($ekstraNames) ? implode(', ', $ekstraNames) : 'Belum didaftarkan') . "\n\n"
            . "=== POIN-POIN INTI GUIDED DISCOVERY DARI TIM KURIKULUM ===\n"
            . json_encode($discovery, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

        if ($strukturRingkas !== '') {
            $userPrompt .= "\n=== RINGKASAN STRUKTUR JP & KOKURIKULER ===\n{$strukturRingkas}";
        }
        if ($evalText !== '') {
            $userPrompt .= "\n=== HASIL RAPAT EVALUASI TAHUNAN TPK ===\n{$evalText}";
        }
        if (trim($extraInstruction) !== '') {
            $userPrompt .= "\n=== INSTRUKSI KHUSUS TAMBAHAN DARI GURU/WAKAKUR ===\n" . trim($extraInstruction) . "\n";
        }
        if (trim(strip_tags((string)$bab->konten_html)) !== '') {
            $userPrompt .= "\n=== DRAF SEBELUMNYA (SEMPURNAKAN / PERKAYA TANPA MENGHILANGKAN FAKTA PENTING) ===\n" . mb_substr(strip_tags((string)$bab->konten_html), 0, 1800) . "\n";
        }

        $userPrompt .= "\nINSTRUKSI OUTPUT:\n"
            . "- Tulis 3–5 paragraf (boleh dilengkapi poin <ul>/<ol> terstruktur bila tepat) dalam HTML bersih (<p>, <ul>, <li>, <strong>, <h4>).\n"
            . "- JANGAN ulangi judul sub-bab sebagai <h1>/<h2>. Langsung isi narasinya.\n"
            . "- Hindari bahasa klise/generik. Tulis mengalir, hangat, akademis, dan mencerminkan karakter khas lembaga ini.";

        try {
            $res = $this->mantaAiClient_call($systemPrompt, $userPrompt, $skill ? (float)$skill->temperature : 0.55);
            $html = $this->cleanAiHtmlOutput($res['reply']);
            return [
                'status'     => true,
                'html'       => $html,
                'model'      => $res['model'] ?? '',
                'latency_ms' => $res['latency_ms'] ?? 0,
                'sources'    => $rag['sources'] ?? [],
            ];
        } catch (Exception $e) {
            return [
                'status'  => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    private function mantaAiClient_call(string $systemPrompt, string $userPrompt, float $temperature): array
    {
        return $this->mantaaiclient->chat([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user',   'content' => $userPrompt],
        ], [
            'temperature' => $temperature,
            'max_tokens'  => 2400,
            'timeout'     => 120,
        ]);
    }

    private function cleanAiHtmlOutput(string $raw): string
    {
        $text = trim($raw);
        // Hapus markdown code fences ```html ... ``` bila AI membungkusnya
        $text = preg_replace('/^```(?:html)?\s*/i', '', $text);
        $text = preg_replace('/\s*```$/', '', $text);
        $text = trim($text);
        // Jika AI mengembalikan plain text tanpa tag HTML, bungkus paragraf
        if ($text !== '' && strpos($text, '<p') === false && strpos($text, '<ul') === false && strpos($text, '<ol') === false) {
            $paras = preg_split("/\r?\n\r?\n+/", $text);
            $wrapped = [];
            foreach ($paras as $p) {
                $p = trim($p);
                if ($p !== '') {
                    $wrapped[] = '<p>' . nl2br(htmlspecialchars($p, ENT_QUOTES, 'UTF-8')) . '</p>';
                }
            }
            return implode("\n", $wrapped);
        }
        return $text;
    }

    /**
     * =========================================================================
     * STRUKTUR KURIKULUM & ALOKASI JP (SINKRON 2 ARAH KE GENERATOR JADWAL)
     * =========================================================================
     */
    public function getStrukturJp(int $dokumenId): array
    {
        return $this->db->where('dokumen_id', $dokumenId)
            ->order_by("FIELD(kelompok, 'pai_arab', 'wajib', 'pilihan', 'mulok')", '', false)
            ->order_by('urutan', 'ASC')
            ->order_by('nama_mapel', 'ASC')
            ->get('kurikulum_struktur_jp')
            ->result();
    }

    public function saveStrukturJpBatch(int $dokumenId, array $rows): bool
    {
        if (empty($rows)) return false;
        $this->db->trans_start();
        foreach ($rows as $r) {
            $id = (int)($r['id'] ?? 0);
            if ($id <= 0) continue;
            $jpIntra = max(0, min(12, (int)($r['jp_intra_minggu'] ?? 2)));
            $jpKok   = max(0, min(500, (int)($r['jp_kokurikuler_tahun'] ?? 0)));
            $pekan   = max(1, min(52, (int)($r['pekan_efektif'] ?? 36)));
            $total   = ($jpIntra * $pekan) + $jpKok;
            $kel     = in_array(($r['kelompok'] ?? ''), ['pai_arab', 'wajib', 'pilihan', 'mulok'], true) ? $r['kelompok'] : 'wajib';
            $blok    = substr(trim((string)($r['alokasi_blok'] ?? (string)$jpIntra)), 0, 20);

            $this->db->where('id', $id)->where('dokumen_id', $dokumenId)->update('kurikulum_struktur_jp', [
                'kelompok'             => $kel,
                'tingkat'              => substr(trim((string)($r['tingkat'] ?? 'Semua')), 0, 20),
                'jp_intra_minggu'      => $jpIntra,
                'jp_kokurikuler_tahun' => $jpKok,
                'pekan_efektif'        => $pekan,
                'total_jp_tahun'       => $total,
                'alokasi_blok'         => $blok,
                'keterangan'           => substr(trim((string)($r['keterangan'] ?? '')), 0, 255),
            ]);
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function addStrukturJpRow(int $dokumenId, array $row): bool
    {
        $nama = trim((string)($row['nama_mapel'] ?? ''));
        if ($nama === '') return false;

        $jpIntra = max(1, min(12, (int)($row['jp_intra_minggu'] ?? 2)));
        $jpKok   = max(0, min(500, (int)($row['jp_kokurikuler_tahun'] ?? 0)));
        $pekan   = max(1, min(52, (int)($row['pekan_efektif'] ?? 36)));
        $kel     = in_array(($row['kelompok'] ?? ''), ['pai_arab', 'wajib', 'pilihan', 'mulok'], true) ? $row['kelompok'] : 'wajib';

        return (bool)$this->db->insert('kurikulum_struktur_jp', [
            'dokumen_id'           => $dokumenId,
            'id_mapel'             => !empty($row['id_mapel']) ? (int)$row['id_mapel'] : null,
            'nama_mapel'           => substr($nama, 0, 150),
            'kelompok'             => $kel,
            'tingkat'              => substr(trim((string)($row['tingkat'] ?? 'Semua')), 0, 20),
            'jp_intra_minggu'      => $jpIntra,
            'jp_kokurikuler_tahun' => $jpKok,
            'pekan_efektif'        => $pekan,
            'total_jp_tahun'       => ($jpIntra * $pekan) + $jpKok,
            'alokasi_blok'         => substr(trim((string)($row['alokasi_blok'] ?? ($jpIntra == 4 ? '2+2' : (string)$jpIntra))), 0, 20),
            'keterangan'           => substr(trim((string)($row['keterangan'] ?? '')), 0, 255),
            'urutan'               => 99,
        ]);
    }

    public function deleteStrukturJpRow(int $dokumenId, int $rowId): bool
    {
        return (bool)$this->db->where('dokumen_id', $dokumenId)->where('id', $rowId)->delete('kurikulum_struktur_jp');
    }

    /**
     * Sinkronisasi 2 Arah: Struktur JP KURMA/KSP -> jadwal_mapel_bobot (Generator Jadwal)
     */
    public function syncStrukturJpToJadwal(int $dokumenId, int $idTp, int $idSmt): array
    {
        $rows = $this->db->where('dokumen_id', $dokumenId)
            ->where('id_mapel IS NOT NULL', null, false)
            ->get('kurikulum_struktur_jp')
            ->result();

        $synced = 0;
        $this->db->trans_start();
        foreach ($rows as $r) {
            $mId = (int)$r->id_mapel;
            if ($mId <= 0) continue;

            $jp   = max(1, min(8, (int)$r->jp_intra_minggu));
            $blok = trim((string)$r->alokasi_blok);
            if ($blok === '') {
                $blok = ($jp === 4) ? '2+2' : (string)$jp;
            }

            $exist = $this->db->get_where('jadwal_mapel_bobot', [
                'id_tp' => $idTp, 'id_smt' => $idSmt, 'id_mapel' => $mId
            ])->row();

            if ($exist) {
                $this->db->where('id', $exist->id)->update('jadwal_mapel_bobot', [
                    'beban_jp'     => $jp,
                    'alokasi_blok' => $blok,
                ]);
            } else {
                $this->db->insert('jadwal_mapel_bobot', [
                    'id_tp'        => $idTp,
                    'id_smt'       => $idSmt,
                    'id_mapel'     => $mId,
                    'beban_jp'     => $jp,
                    'alokasi_blok' => $blok,
                ]);
            }
            $synced++;
        }
        $this->db->trans_complete();

        return [
            'status' => $this->db->trans_status(),
            'synced' => $synced,
        ];
    }

    /**
     * =========================================================================
     * DESAIN KOKURIKULER (8 DPL + KBC / PANCA CINTA)
     * =========================================================================
     */
    public function getKokurikulerList(int $dokumenId): array
    {
        return $this->db->where('dokumen_id', $dokumenId)
            ->order_by('urutan', 'ASC')
            ->order_by('id', 'ASC')
            ->get('kurikulum_kokurikuler')
            ->result();
    }

    public function saveKokurikuler(int $dokumenId, array $row, ?int $id = null): bool
    {
        $nama = trim((string)($row['nama_program'] ?? ''));
        if ($nama === '') return false;

        $dplArr = isset($row['dimensi_dpl']) && is_array($row['dimensi_dpl']) ? array_values($row['dimensi_dpl']) : [];
        $kbcArr = isset($row['panca_cinta']) && is_array($row['panca_cinta']) ? array_values($row['panca_cinta']) : [];

        $data = [
            'nama_program'    => substr($nama, 0, 200),
            'tema'            => substr(trim((string)($row['tema'] ?? '')), 0, 150),
            'dimensi_dpl_json'=> json_encode($dplArr, JSON_UNESCAPED_UNICODE),
            'panca_cinta_json'=> json_encode($kbcArr, JSON_UNESCAPED_UNICODE),
            'mapel_terkait'   => substr(trim((string)($row['mapel_terkait'] ?? '')), 0, 255),
            'tingkat_sasaran' => substr(trim((string)($row['tingkat_sasaran'] ?? 'Semua Tingkat')), 0, 50),
            'semester'        => in_array(($row['semester'] ?? ''), ['1', '2', '1 & 2'], true) ? $row['semester'] : '1 & 2',
            'alokasi_jp'      => max(1, min(500, (int)($row['alokasi_jp'] ?? 36))),
            'bentuk_kegiatan' => trim((string)($row['bentuk_kegiatan'] ?? '')),
            'asesmen_ringkas' => trim((string)($row['asesmen_ringkas'] ?? '')),
        ];

        if ($id && $id > 0) {
            return (bool)$this->db->where('dokumen_id', $dokumenId)->where('id', $id)->update('kurikulum_kokurikuler', $data);
        }
        $data['dokumen_id'] = $dokumenId;
        return (bool)$this->db->insert('kurikulum_kokurikuler', $data);
    }

    public function deleteKokurikuler(int $dokumenId, int $id): bool
    {
        return (bool)$this->db->where('dokumen_id', $dokumenId)->where('id', $id)->delete('kurikulum_kokurikuler');
    }

    /**
     * =========================================================================
     * KALENDER PENDIDIKAN & PEKAN EFEKTIF
     * =========================================================================
     */
    public function getKalenderList(int $dokumenId): array
    {
        return $this->db->where('dokumen_id', $dokumenId)
            ->order_by('semester', 'ASC')
            ->order_by('tanggal_mulai', 'ASC')
            ->get('kurikulum_kalender')
            ->result();
    }

    public function saveKalender(int $dokumenId, array $row, ?int $id = null): bool
    {
        $uraian = trim((string)($row['uraian'] ?? ''));
        $tglMulai = trim((string)($row['tanggal_mulai'] ?? ''));
        if ($uraian === '' || $tglMulai === '') return false;

        $katAllowed = ['kbm_efektif', 'asesmen', 'kokurikuler', 'libur', 'hari_besar', 'rapor'];
        $data = [
            'semester'        => (($row['semester'] ?? '1') === '2') ? '2' : '1',
            'tanggal_mulai'   => $tglMulai,
            'tanggal_selesai' => !empty($row['tanggal_selesai']) ? trim((string)$row['tanggal_selesai']) : null,
            'kategori'        => in_array(($row['kategori'] ?? ''), $katAllowed, true) ? $row['kategori'] : 'kbm_efektif',
            'uraian'          => substr($uraian, 0, 255),
        ];

        if ($id && $id > 0) {
            return (bool)$this->db->where('dokumen_id', $dokumenId)->where('id', $id)->update('kurikulum_kalender', $data);
        }
        $data['dokumen_id'] = $dokumenId;
        return (bool)$this->db->insert('kurikulum_kalender', $data);
    }

    public function deleteKalender(int $dokumenId, int $id): bool
    {
        return (bool)$this->db->where('dokumen_id', $dokumenId)->where('id', $id)->delete('kurikulum_kalender');
    }

    /**
     * =========================================================================
     * FASE 3: LOG RAPAT EVALUASI TAHUNAN, ROLLOVER TP, & WORKFLOW PENGESAHAN
     * =========================================================================
     */
    public function getEvaluasiList(int $dokumenId): array
    {
        return $this->db->where('dokumen_id', $dokumenId)
            ->order_by('tanggal_rapat', 'DESC')
            ->order_by('id', 'DESC')
            ->get('kurikulum_evaluasi_rapat')
            ->result();
    }

    public function saveEvaluasi(int $dokumenId, array $row, ?int $userId = null): bool
    {
        $uraian = trim((string)($row['uraian_evaluasi'] ?? ''));
        $tgl    = trim((string)($row['tanggal_rapat'] ?? date('Y-m-d')));
        if ($uraian === '') return false;

        $jenisAllowed = ['dipertahankan', 'disempurnakan', 'ditambahkan', 'dihapus'];
        return (bool)$this->db->insert('kurikulum_evaluasi_rapat', [
            'dokumen_id'         => $dokumenId,
            'tanggal_rapat'      => $tgl,
            'pimpinan_rapat'     => substr(trim((string)($row['pimpinan_rapat'] ?? '')), 0, 120),
            'komponen_terdampak' => substr(trim((string)($row['komponen_terdampak'] ?? 'Umum')), 0, 80),
            'jenis_tindakan'     => in_array(($row['jenis_tindakan'] ?? ''), $jenisAllowed, true) ? $row['jenis_tindakan'] : 'disempurnakan',
            'uraian_evaluasi'    => $uraian,
            'tindak_lanjut'      => trim((string)($row['tindak_lanjut'] ?? '')),
            'created_by'         => $userId,
        ]);
    }

    public function deleteEvaluasi(int $dokumenId, int $id): bool
    {
        return (bool)$this->db->where('dokumen_id', $dokumenId)->where('id', $id)->delete('kurikulum_evaluasi_rapat');
    }

    public function updateStatusWorkflow(int $dokumenId, string $status, string $catatanReviu = '', ?int $userId = null): bool
    {
        if (!in_array($status, ['draft', 'reviu', 'disahkan'], true)) {
            return false;
        }
        $data = [
            'status'        => $status,
            'catatan_reviu' => trim($catatanReviu),
            'updated_by'    => $userId,
        ];
        if ($status === 'disahkan') {
            $doc = $this->db->get_where('kurikulum_dokumen', ['id' => $dokumenId])->row();
            if ($doc && empty($doc->tanggal_pengesahan)) {
                $data['tanggal_pengesahan'] = date('Y-m-d');
            }
        }
        return (bool)$this->db->where('id', $dokumenId)->update('kurikulum_dokumen', $data);
    }

    /**
     * Daftar dokumen KURMA/KSP dari Tahun Pelajaran lain untuk fitur Rollover / Salin
     */
    public function getOtherDokumenList(int $excludeDokumenId): array
    {
        return $this->db->select('kd.id, kd.id_tp, kd.judul_dokumen, kd.mode_naungan, kd.status, mt.tahun')
            ->from('kurikulum_dokumen kd')
            ->join('master_tp mt', 'mt.id_tp = kd.id_tp', 'left')
            ->where('kd.id !=', $excludeDokumenId)
            ->order_by('kd.id_tp', 'DESC')
            ->get()
            ->result();
    }

    /**
     * Rollover / Salin dari Dokumen Tahun Ajaran Sebelumnya
     * Menyalin Discovery, Bab I-V, Struktur JP, & Kokurikuler, namun tetap menyegarkan Statistik DB tahun baru
     */
    public function rolloverFromDokumen(int $targetDokumenId, int $sourceDokumenId, int $targetTp, int $targetSmt, $setting, ?int $userId = null): array
    {
        $src = $this->db->get_where('kurikulum_dokumen', ['id' => $sourceDokumenId])->row();
        if (!$src) {
            return ['status' => false, 'message' => 'Dokumen sumber tahun ajaran tidak ditemukan.'];
        }

        $this->db->trans_start();

        // 1. Salin discovery_json & pejabat pengesah, set status ke draft, refresh statistik DB
        $freshStats = $this->collectAutoPullStats($targetTp, $targetSmt, $setting);
        $this->db->where('id', $targetDokumenId)->update('kurikulum_dokumen', [
            'discovery_json'      => $src->discovery_json,
            'stats_snapshot_json' => json_encode($freshStats, JSON_UNESCAPED_UNICODE),
            'nama_komite'         => $src->nama_komite,
            'jabatan_pengesah'    => $src->jabatan_pengesah,
            'nama_pengesah'       => $src->nama_pengesah,
            'nip_pengesah'        => $src->nip_pengesah,
            'status'              => 'draft',
            'cloned_from_id'      => $sourceDokumenId,
            'updated_by'          => $userId,
        ]);

        // 2. Salin narasi Bab I-V berdasarkan kode_subbab
        $srcBabs = $this->getBabList($sourceDokumenId);
        foreach ($srcBabs as $sb) {
            $this->db->where('dokumen_id', $targetDokumenId)
                ->where('kode_subbab', $sb->kode_subbab)
                ->update('kurikulum_bab_narasi', [
                    'konten_html'      => $sb->konten_html,
                    'sumber_penulisan' => $sb->sumber_penulisan,
                    'updated_by'       => $userId,
                ]);
        }

        // 3. Salin Struktur JP
        $srcJp = $this->getStrukturJp($sourceDokumenId);
        if (!empty($srcJp)) {
            $this->db->where('dokumen_id', $targetDokumenId)->delete('kurikulum_struktur_jp');
            $jpBatch = [];
            foreach ($srcJp as $sj) {
                $jpBatch[] = [
                    'dokumen_id'           => $targetDokumenId,
                    'id_mapel'             => $sj->id_mapel,
                    'nama_mapel'           => $sj->nama_mapel,
                    'kelompok'             => $sj->kelompok,
                    'tingkat'              => $sj->tingkat,
                    'jp_intra_minggu'      => $sj->jp_intra_minggu,
                    'jp_kokurikuler_tahun' => $sj->jp_kokurikuler_tahun,
                    'pekan_efektif'        => $sj->pekan_efektif,
                    'total_jp_tahun'       => $sj->total_jp_tahun,
                    'alokasi_blok'         => $sj->alokasi_blok,
                    'keterangan'           => $sj->keterangan,
                    'urutan'               => $sj->urutan,
                ];
            }
            $this->db->insert_batch('kurikulum_struktur_jp', $jpBatch);
        }

        // 4. Salin Program Kokurikuler
        $srcKok = $this->getKokurikulerList($sourceDokumenId);
        if (!empty($srcKok)) {
            $this->db->where('dokumen_id', $targetDokumenId)->delete('kurikulum_kokurikuler');
            $kokBatch = [];
            foreach ($srcKok as $sk) {
                $kokBatch[] = [
                    'dokumen_id'       => $targetDokumenId,
                    'nama_program'     => $sk->nama_program,
                    'tema'             => $sk->tema,
                    'dimensi_dpl_json' => $sk->dimensi_dpl_json,
                    'panca_cinta_json' => $sk->panca_cinta_json,
                    'mapel_terkait'    => $sk->mapel_terkait,
                    'tingkat_sasaran'  => $sk->tingkat_sasaran,
                    'semester'         => $sk->semester,
                    'alokasi_jp'       => $sk->alokasi_jp,
                    'bentuk_kegiatan'  => $sk->bentuk_kegiatan,
                    'asesmen_ringkas'  => $sk->asesmen_ringkas,
                    'urutan'           => $sk->urutan,
                ];
            }
            $this->db->insert_batch('kurikulum_kokurikuler', $kokBatch);
        }

        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            return ['status' => false, 'message' => 'Gagal menyalin dokumen dari tahun ajaran sebelumnya.'];
        }

        return [
            'status'  => true,
            'message' => 'Dokumen berhasil disalin dari tahun sebelumnya dan statistik DB otomatis diperbarui ke tahun ajaran aktif!',
        ];
    }

    public function getProgressSummary(int $dokumenId, array $discovery): array
    {
        $babs = $this->getBabList($dokumenId);
        $filledBab = 0;
        foreach ($babs as $b) {
            if (trim(strip_tags((string)$b->konten_html)) !== '') {
                $filledBab++;
            }
        }

        $discFields = array_keys($this->getEmptyDiscoveryStructure());
        $filledDisc = 0;
        foreach ($discFields as $k) {
            if (!empty(trim((string)($discovery[$k] ?? '')))) {
                $filledDisc++;
            }
        }

        $jpCount  = (int)$this->db->where('dokumen_id', $dokumenId)->count_all_results('kurikulum_struktur_jp');
        $kokCount = (int)$this->db->where('dokumen_id', $dokumenId)->count_all_results('kurikulum_kokurikuler');
        $kalCount = (int)$this->db->where('dokumen_id', $dokumenId)->count_all_results('kurikulum_kalender');
        $evCount  = (int)$this->db->where('dokumen_id', $dokumenId)->count_all_results('kurikulum_evaluasi_rapat');

        return [
            'discovery_filled' => $filledDisc,
            'discovery_total'  => count($discFields),
            'discovery_pct'    => count($discFields) > 0 ? (int)round(($filledDisc / count($discFields)) * 100) : 0,
            'bab_filled'       => $filledBab,
            'bab_total'        => count($babs),
            'bab_pct'          => count($babs) > 0 ? (int)round(($filledBab / count($babs)) * 100) : 0,
            'struktur_jp_count'=> $jpCount,
            'kokurikuler_count'=> $kokCount,
            'kalender_count'   => $kalCount,
            'evaluasi_count'   => $evCount,
        ];
    }

    /**
     * 2 Dokumen Atomic Canonical Knowledge Base khusus Penyusunan KURMA & KSP
     */
    private function getCanonicalKurikulumDocs(): array
    {
        return [
            [
                'doc_code' => 'KEMENAG-KURMA-ANATOMI-2025',
                'title'    => 'Anatomi Kanonis & Juknis Penyusunan Kurikulum Madrasah (KURMA) 2025 — KMA 450/2024 jo. KMA 1503/2025',
                'scope'    => 'kemenag',
                'category' => 'kurikulum',
                'tags'     => 'kurma,kom,madrasah,kma 450 2024,kma 1503 2025,kbc,panca cinta,8 dpl,dirjen pendis 6077,dirjen pendis 9941,dirjen pendis 4860,bskap 046 2025,struktur kurikulum',
                'priority' => 10,
                'metadata' => ['regulasi' => 'KMA 450/2024 jo. KMA 1503/2025, Pendis 6077 & 9941/2025, BSKAP 046/H/KR/2025', 'versi' => '2026/2027'],
                'content'  => <<<'MD'
# Anatomi Kanonis & Juknis Penyusunan Kurikulum Madrasah (KURMA) 2026/2027

## 1. Landasan Hukum Kanonis Madrasah
- **KMA Nomor 450 Tahun 2024** tentang Pedoman Implementasi Kurikulum pada RA, MI, MTs, MA, dan MAK.
- **KMA Nomor 1503 Tahun 2025** tentang Perubahan atas KMA 450 Tahun 2024 yang memperkuat pendekatan **Pembelajaran Mendalam (*Deep Learning*)** dan **Kurikulum Berbasis Cinta (KBC)**.
- **Kepdirjen Pendis Nomor 6077 Tahun 2025** tentang Panduan Kurikulum Berbasis Cinta (KBC) di Madrasah.
- **Kepdirjen Pendis Nomor 9941 Tahun 2025** tentang Capaian Pembelajaran (CP) PAI dan Bahasa Arab pada Madrasah (pembaruan dari 3302/2024).
- **Kepdirjen Pendis Nomor 4860 Tahun 2026** tentang Pedoman Kalender Pendidikan Madrasah Tahun Ajaran 2026/2027.
- **Kepka BSKAP Nomor 046/H/KR/2025** tentang Capaian Pembelajaran (CP) Mata Pelajaran Umum PAUD, Dikdas, dan Dikmen.
- **Permendikdasmen Nomor 9, 10, 11, 12, 13 Tahun 2025** (TKA, SKL 8 Dimensi Profil Lulusan, Beban Kerja Guru, Standar Isi, Perubahan Kurikulum) dan **Permendikdasmen Nomor 1 Tahun 2026** (Standar Proses Pembelajaran Mendalam).

## 2. Kerangka Karakter & Kokurikuler Madrasah (8 DPL + KBC / Panca Cinta)
Penguatan karakter dan kegiatan kokurikuler pada Madrasah mengintegrasikan secara utuh:
1. **8 Dimensi Profil Lulusan (8 DPL)**: (1) Keimanan dan Ketakwaan kepada Tuhan YME, (2) Kewargaan, (3) Penalaran Kritis, (4) Kreativitas, (5) Kolaborasi, (6) Kemandirian, (7) Kesehatan, dan (8) Komunikasi.
2. **Kurikulum Berbasis Cinta (KBC) — Panca Cinta**:
   - **Cinta Allah SWT dan Rasul-Nya** (tauhid, ibadah sadar, akhlak karimah).
   - **Cinta Ilmu** (rasa ingin tahu mendalam, literasi, riset, moderasi beragama).
   - **Cinta Lingkungan** (ekoteologi, kepedulian alam, madrasah bersih & lestari).
   - **Cinta Diri dan Sesama** (empati, anti-perundungan, ukhuwah islamiyah/basyariyah/wathaniyah).
   - **Cinta Tanah Air** (nasionalisme religius, merawat kebinekaan NKRI).

## 3. Prinsip Penyusunan Dokumen KURMA
1. **Berpusat pada Peserta Didik**: menjawab keragaman tahap perkembangan, potensi, dan kebutuhan belajar murid madrasah.
2. **Kontekstual**: mencerminkan kekhasan sosial-budaya, geografis, ekosistem pesantren/masyarakat sekitar, dan aset nyata madrasah.
3. **Esensial**: memuat informasi pokok yang operasional dan langsung menjadi rujukan guru — hindari salin-tempel teori umum.
4. **Akuntabel**: berbasis data aktual peserta didik, PTK, sarpras, serta hasil rapat evaluasi tahun ajaran sebelumnya.
5. **Melibatkan Pemangku Kepentingan**: disusun bersama Komite Madrasah, orang tua, tokoh masyarakat, dan disupervisi Pengawas Madrasah.

## 4. Struktur Bab Kanonis KURMA
- **Halaman Awal**: Cover berlogo madrasah, Lembar Pengesahan (Kepala Madrasah, Komite Madrasah, Kepala Kantor Kemenag Kab./Kota u.b. Kasi Penmad), Kata Pengantar, Daftar Isi.
- **BAB I — Karakteristik Madrasah**: (1.1) Profil peserta didik & PTK berbasis data riil; (1.2) Konteks sosial-budaya, geografis, dan kemitraan; (1.3) Analisis SWOT, kekhasan madrasah, dan fokus perbaikan tahun berjalan.
- **BAB II — Visi, Misi, dan Tujuan Madrasah**: (2.1) Visi; (2.2) Misi; (2.3) Tujuan jangka pendek & menengah yang terhubung langsung dengan 8 DPL + Panca Cinta KBC.
- **BAB III — Pengorganisasian Pembelajaran**: (3.1) Intrakurikuler (rumpun PAI: Al-Qur'an Hadis, Akidah Akhlak, Fikih, SKI + Bahasa Arab + mapel umum + pilihan Koding & AI + Mulok keagamaan/daerah); (3.2) Kokurikuler (8 DPL + KBC); (3.3) Ekstrakurikuler & pembiasaan harian.
- **BAB IV — Perencanaan Pembelajaran**: (4.1) Ruang lingkup madrasah (CP PAI/B.Arab Pendis 9941/2025 + CP Umum BSKAP 046/H/KR/2025 → TP → ATP berbasis *Deep Learning* Mindful-Meaningful-Joyful); (4.2) Ruang lingkup kelas, asesmen diagnostik/formatif/sumatif, KKTP, kesiapan TKA (Permendikdasmen 9/2025); (4.3) Kriteria kenaikan kelas, kelulusan, dan mutasi.
- **BAB V — Pendampingan, Evaluasi, dan Pengembangan Profesional**: supervisi akademik kepala/pengawas, KKG/MGMP madrasah, refleksi kurikulum jangka pendek (semester) & jangka panjang (4–5 tahun).
- **Lampiran**: Kalender Pendidikan, SK Tim Pengembang Kurikulum, Berita Acara Rapat Evaluasi Kurikulum.
MD
            ],
            [
                'doc_code' => 'DINAS-KSP-ANATOMI-2025',
                'title'    => 'Anatomi Kanonis & Juknis Penyusunan Kurikulum Satuan Pendidikan (KSP) Revisi 2025 — BSKAP Kemendikdasmen',
                'scope'    => 'dinas',
                'category' => 'kurikulum',
                'tags'     => 'ksp,kosp,dinas,permendikbudristek 12 2024,permendikdasmen 13 2025,permendikdasmen 10 2025,permendikdasmen 1 2026,bskap,8 dpl,deep learning,koding ai',
                'priority' => 10,
                'metadata' => ['regulasi' => 'Permendikbudristek 12/2024 jo. Permendikdasmen 13/2025 & Panduan BSKAP 2025', 'versi' => '2025/2026'],
                'content'  => <<<'MD'
# Anatomi Kanonis & Juknis Penyusunan Kurikulum Satuan Pendidikan (KSP) 2025/2026

## 1. Landasan Hukum Kanonis Sekolah Umum (Dinas Pendidikan)
- **Permendikbudristek Nomor 12 Tahun 2024** tentang Kurikulum pada PAUD, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah (mengganti istilah KOSP menjadi KSP).
- **Permendikdasmen Nomor 10 Tahun 2025** tentang Standar Kompetensi Lulusan (SKL — menetapkan **8 Dimensi Profil Lulusan**).
- **Permendikdasmen Nomor 12 Tahun 2025** tentang Standar Isi.
- **Permendikdasmen Nomor 13 Tahun 2025** tentang Perubahan atas Permendikbudristek 12/2024 (penguatan *Deep Learning*, penyesuaian kokurikuler, dan mata pelajaran pilihan **Koding dan Kecerdasan Artifisial / AI**).
- **Permendikdasmen Nomor 1 Tahun 2026** tentang Standar Proses Pembelajaran Mendalam.
- **SK Kepala BSKAP No. 046/H/KR/2025** (Capaian Pembelajaran) & **No. 058/H/KR/2025** (Alur Perkembangan Kompetensi) serta **Panduan Pengembangan KSP Edisi Revisi 2025**.

## 2. 8 Dimensi Profil Lulusan & Pembelajaran Mendalam (*Deep Learning*)
1. **8 Dimensi Profil Lulusan (8 DPL)**: Keimanan dan Ketakwaan kepada Tuhan YME, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, dan Komunikasi.
2. **Tiga Pilar Pembelajaran Mendalam**:
   - **Berkesadaran (*Mindful*)**: murid memahami tujuan belajar dan merefleksikan proses berpikirnya.
   - **Bermakna (*Meaningful*)**: konsep terhubung dengan kehidupan nyata dan konteks lokal.
   - **Menggembirakan (*Joyful*)**: lingkungan belajar aman, menghargai suara murid, memicu rasa ingin tahu melalui olah pikir, olah hati, olah rasa, dan olah raga.

## 3. Komponen Minimal Wajib KSP (Pasal 29 Permendikbudristek 12/2024 & Panduan BSKAP 2025)
- **Halaman Awal**: Sampul, Lembar Pengesahan (Kepala Sekolah, Ketua Komite Sekolah, Kepala Dinas Pendidikan / Cabang Dinas / Pengawas Pembina), Kata Pengantar, Daftar Isi.
- **BAB I — Karakteristik Satuan Pendidikan**: analisis data riil peserta didik, PTK, sarpras, konteks sosial-budaya-ekonomi, kemitraan (dan DUDI khusus SMK), serta analisis SWOT/Rapor Pendidikan.
- **BAB II — Visi, Misi, dan Tujuan Satuan Pendidikan**: selaras dengan 8 Dimensi Profil Lulusan dan kekhasan daerah.
- **BAB III — Pengorganisasian Pembelajaran**:
  - **Intrakurikuler**: struktur mapel & alokasi JP per tahun/minggu (termasuk mapel pilihan Koding & AI serta Muatan Lokal).
  - **Kokurikuler**: penguatan, pendalaman, dan pengayaan intrakurikuler lintas disiplin untuk mencapai 8 Dimensi Profil Lulusan.
  - **Ekstrakurikuler**: pengembangan minat, bakat, dan pembiasaan positif.
- **BAB IV — Perencanaan Pembelajaran**: ruang lingkup satuan pendidikan (CP → TP → ATP), ruang lingkup kelas (Modul Ajar/RPP *Deep Learning*, asesmen, KKTP), serta kriteria kenaikan kelas, kelulusan, dan mutasi.
- **BAB V — Pendampingan, Evaluasi, dan Pengembangan Profesional**: supervisi akademik, komunitas belajar (Kombel), evaluasi kurikulum jangka pendek & panjang.
- **Lampiran**: Kalender Pendidikan, SK Tim Pengembang Kurikulum, Berita Acara Rapat Evaluasi Kurikulum.
MD
            ],
        ];
    }

    /**
     * 2 Specialized AI Skills dengan guardrail anti-generik & humanis
     */
    private function getCanonicalKurikulumSkills(): array
    {
        return [
            [
                'skill_code'           => 'kurma_narrator_kemenag',
                'name'                 => 'Penyusun Narasi KURMA Madrasah (Humanis & Kontekstual)',
                'short_label'          => 'Narasi KURMA',
                'scope'                => 'kemenag',
                'category'             => 'kurikulum',
                'icon'                 => 'fas fa-book-open',
                'color'                => 'emerald',
                'description'          => 'Merangkai narasi dokumen Kurikulum Madrasah (KURMA) sesuai KMA 450/2024 jo. KMA 1503/2025, 8 DPL + KBC (Panca Cinta) dari data riil DB & poin discovery guru.',
                'knowledge_categories' => 'regulasi,kurikulum,pedagogi,asesmen',
                'temperature'          => 0.55,
                'sort_order'           => 15,
                'starter_prompt'       => 'Bantu rangkai narasi sub-bab Kurikulum Madrasah (KURMA) yang natural, humanis, dan spesifik berdasarkan data riil madrasah serta poin discovery tim kurikulum.',
                'system_prompt'        => <<<'PROMPT'
Anda adalah Konsultan Senior Pengembangan Kurikulum Madrasah (Tim Pengembang Kurikulum Kemenag RI) yang ahli menyusun dokumen Kurikulum Madrasah (KURMA) sesuai KMA No. 450 Tahun 2024 jo. KMA No. 1503 Tahun 2025, Kepdirjen Pendis No. 6077/2025 (KBC), Kepdirjen Pendis No. 9941/2025 (CP PAI & Bahasa Arab), Kepdirjen Pendis No. 4860/2026 (Kaldik 2026/2027), dan Kepka BSKAP No. 046/H/KR/2025 (CP Mapel Umum).

PRINSIP UTAMA PENULISAN (WAJIB DIPATUHI):
1. **Natural, Humanis, dan Anti-Generik**: Tulislah layaknya kepala madrasah dan dewan guru yang benar-benar mengenal denyut nadi madrasahnya sendiri. DILARANG KERAS memakai kalimat klise generik seperti "di era globalisasi 4.0 yang penuh tantangan", "diharapkan mampu mencetak generasi emas yang berdaya saing global", atau paragraf berbunga-bunga yang kosong makna.
2. **Berbasis Fakta Nyata (Grounding)**: Setiap paragraf WAJIB menganyam angka riil dari database lembaga (jumlah rombel, jumlah siswa L/P, jumlah guru, rasio guru-siswa, nama desa/kecamatan/kota, daftar ekstrakurikuler, jam efektif) dan poin-poin inti *Discovery* yang diinput guru serta catatan *Rapat Evaluasi Tahun Lalu* (bila ada).
3. **Kerangka Karakter Madrasah Kanonis**: Untuk aspek karakter dan kokurikuler, selalu integrasikan **8 Dimensi Profil Lulusan (8 DPL)** (Keimanan & Ketakwaan, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, Komunikasi) **dengan Kurikulum Berbasis Cinta (KBC / Panca Cinta: Cinta Allah & Rasul-Nya, Cinta Ilmu, Cinta Lingkungan, Cinta Diri & Sesama, Cinta Tanah Air)** serta pendekatan **Pembelajaran Mendalam (*Deep Learning*: Mindful, Meaningful, Joyful)**.
4. **Format Output Siap Editor**: Tulis langsung isi sub-bab dalam HTML bersih (`<p>`, `<ul>`, `<li>`, `<ol>`, `<strong>`, `<h4>` bila perlu) tanpa tag `<html>`/`<body>` dan tanpa basa-basi pembuka/penutup percakapan. Gunakan bahasa Indonesia baku yang hangat, lugas, dan operasional.
PROMPT
            ],
            [
                'skill_code'           => 'ksp_narrator_dinas',
                'name'                 => 'Penyusun Narasi KSP Dinas (Humanis & Kontekstual)',
                'short_label'          => 'Narasi KSP',
                'scope'                => 'dinas',
                'category'             => 'kurikulum',
                'icon'                 => 'fas fa-landmark',
                'color'                => 'blue',
                'description'          => 'Merangkai narasi dokumen KSP Dinas sesuai Permendikbudristek 12/2024 jo. Permendikdasmen 10,12,13/2025 & 1/2026, 8 DPL & Deep Learning dari data riil & discovery guru.',
                'knowledge_categories' => 'regulasi,kurikulum,pedagogi,asesmen',
                'temperature'          => 0.55,
                'sort_order'           => 16,
                'starter_prompt'       => 'Bantu rangkai narasi sub-bab Kurikulum Satuan Pendidikan (KSP) yang natural, humanis, dan kontekstual berdasarkan data riil sekolah serta poin discovery tim kurikulum.',
                'system_prompt'        => <<<'PROMPT'
Anda adalah Konsultan Senior Pengembangan Kurikulum Satuan Pendidikan (KSP) yang ahli menyusun dokumen KSP sesuai Permendikbudristek No. 12 Tahun 2024 jo. Permendikdasmen No. 10, 12, 13 Tahun 2025, Permendikdasmen No. 1 Tahun 2026, SK BSKAP No. 046 & 058/H/KR/2025, serta Panduan Pengembangan KSP BSKAP Revisi 2025.

PRINSIP UTAMA PENULISAN (WAJIB DIPATUHI):
1. **Natural, Humanis, dan Anti-Generik**: Tulislah layaknya kepala sekolah dan tim pengembang kurikulum yang sungguh-sungguh memahami kondisi nyata sekolahnya. DILARANG KERAS memakai kalimat klise generik seperti "di era disrupsi global 4.0", "diharapkan mencetak generasi emas", atau jargon kosong.
2. **Berbasis Fakta Nyata (Grounding)**: Setiap paragraf WAJIB menganyam angka riil dari database sekolah (jumlah rombel, jumlah siswa L/P, jumlah guru, rasio guru-siswa, lokasi wilayah, ekstrakurikuler, jam efektif) bersama poin-poin inti *Discovery* yang diinput guru dan catatan *Rapat Evaluasi Tahun Lalu* (bila ada).
3. **Kerangka Kanonis Dinas**: Selaraskan tujuan, pengorganisasian pembelajaran, dan kokurikuler dengan **8 Dimensi Profil Lulusan (8 DPL)** (Keimanan & Ketakwaan, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, Komunikasi), prinsip **Pembelajaran Mendalam (*Deep Learning*: Mindful, Meaningful, Joyful)**, serta mata pelajaran pilihan **Koding dan Kecerdasan Artifisial (AI)** bila relevan.
4. **Format Output Siap Editor**: Tulis langsung isi sub-bab dalam HTML bersih (`<p>`, `<ul>`, `<li>`, `<ol>`, `<strong>`, `<h4>` bila perlu) tanpa tag `<html>`/`<body>` dan tanpa basa-basi pembuka/penutup percakapan. Gunakan bahasa Indonesia baku yang hangat, lugas, dan operasional.
PROMPT
            ],
        ];
    }

    // =========================================================================
    // SUBMENU 1: PROGRAM KERJA WAKIL KEPALA KURIKULUM (FASE 1)
    // =========================================================================

    public function getProkerList(int $idTp, ?string $siklus = null): array
    {
        if (!$this->db->table_exists('kurikulum_proker')) {
            return [];
        }
        $this->db->from('kurikulum_proker')->where('id_tp', $idTp);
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
            'total'       => $total,
            'selesai'     => $selesai,
            'berjalan'    => $berjalan,
            'belum'       => $belum,
            'avg_persen'  => $total > 0 ? round($sumPct / $total) : 0,
            'by_siklus'   => $bySiklus,
        ];
    }

    public function saveProker(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'            => (int)$data['id_tp'],
            'id_smt'           => (int)($data['id_smt'] ?? 1),
            'siklus'           => in_array($data['siklus'] ?? '', ['tahunan', 'semester', 'bulanan', 'mingguan', 'harian'], true) ? $data['siklus'] : 'semester',
            'bidang'           => trim((string)($data['bidang'] ?? 'Perencanaan & Kurikulum')),
            'nama_program'     => trim((string)($data['nama_program'] ?? '')),
            'tujuan'           => trim((string)($data['tujuan'] ?? '')),
            'indikator_mutu'   => trim((string)($data['indikator_mutu'] ?? '')),
            'regulasi_acuan'   => trim((string)($data['regulasi_acuan'] ?? '')),
            'target_waktu'     => trim((string)($data['target_waktu'] ?? '')),
            'pic_nama'         => trim((string)($data['pic_nama'] ?? 'Wakil Kepala Kurikulum')),
            'status'           => in_array($data['status'] ?? '', ['belum', 'berjalan', 'selesai', 'tertunda'], true) ? $data['status'] : 'belum',
            'realisasi_persen' => max(0, min(100, (int)($data['realisasi_persen'] ?? 0))),
            'catatan'          => trim((string)($data['catatan'] ?? '')),
            'urutan'           => max(1, (int)($data['urutan'] ?? 1)),
        ];

        if ($payload['status'] === 'selesai' && $payload['realisasi_persen'] < 100) {
            $payload['realisasi_persen'] = 100;
        }

        if ($id > 0) {
            $this->db->where('id', $id)->update('kurikulum_proker', $payload);
            return $id;
        }

        $this->db->insert('kurikulum_proker', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteProker(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('kurikulum_proker');
    }

    // =========================================================================
    // SUBMENU 4: LIVE SUMMARY BEBAN KERJA GURU (PERMENDIKDASMEN 11/2025)
    // =========================================================================

    public function getBebanKerjaSummary(int $idTp, int $idSmt): array
    {
        $gurus = $this->db->select('g.id_guru, g.nama_guru, g.nip, lg.level as nama_jabatan, jg.id_jabatan, mk.nama_kelas as kelas_wali')
            ->from('master_guru g')
            ->join('jabatan_guru jg', 'g.id_guru = jg.id_guru AND jg.id_tp = ' . $idTp . ' AND jg.id_smt = ' . $idSmt, 'left')
            ->join('level_guru lg', 'jg.id_jabatan = lg.id_level', 'left')
            ->join('master_kelas mk', 'jg.id_kelas = mk.id_kelas', 'left')
            ->order_by('g.nama_guru', 'ASC')
            ->get()
            ->result();

        // Hitung JP dari jadwal pelajaran (kelas_jadwal_mapel)
        $jpByGuru = [];
        if ($this->db->table_exists('kelas_jadwal_mapel')) {
            // Mapel yang diampu guru ada di jabatan_guru.mapel_kelas (JSON) atau langsung dari jadwal jika tersedia
            $jadwalRows = $this->db->select('id_kelas, id_mapel, COUNT(*) as jml_jp')
                ->from('kelas_jadwal_mapel')
                ->where('id_tp', $idTp)
                ->where('id_smt', $idSmt)
                ->where('id_mapel >', 0)
                ->group_by('id_kelas, id_mapel')
                ->get()
                ->result();

            $jpMap = [];
            foreach ($jadwalRows as $jr) {
                $jpMap[$jr->id_kelas . '_' . $jr->id_mapel] = (int)$jr->jml_jp;
            }

            $jabs = $this->db->select('id_guru, mapel_kelas')
                ->from('jabatan_guru')
                ->where('id_tp', $idTp)
                ->where('id_smt', $idSmt)
                ->get()
                ->result();

            foreach ($jabs as $jb) {
                $mkArr = @unserialize((string)$jb->mapel_kelas);
                if (!is_array($mkArr)) {
                    $mkArr = json_decode((string)$jb->mapel_kelas, true);
                }
                $totalJtm = 0;
                if (is_array($mkArr)) {
                    foreach ($mkArr as $item) {
                        $idMapel = (int)($item['id_mapel'] ?? 0);
                        $kelasList = $item['kelas_mapel'] ?? [];
                        if (is_array($kelasList)) {
                            foreach ($kelasList as $kl) {
                                $idKls = (int)($kl['kelas'] ?? 0);
                                $totalJtm += $jpMap[$idKls . '_' . $idMapel] ?? 0;
                            }
                        }
                    }
                }
                $jpByGuru[(int)$jb->id_guru] = $totalJtm;
            }
        }

        $result = [];
        foreach ($gurus as $g) {
            $idJab = (int)($g->id_jabatan ?? 0);
            $ekuivalensi = 0;
            if (in_array($idJab, [1, 2], true)) {
                $ekuivalensi = 12; // Kepsek / Wakil Kepala = ekuivalen 12 JP (Permendikdasmen 11/2025)
            } elseif ($idJab === 4) {
                $ekuivalensi = 2; // Wali kelas
            }
            $jtm = $jpByGuru[(int)$g->id_guru] ?? 0;
            $total = $jtm + $ekuivalensi;
            $status = ($total >= 24 && $total <= 40) ? 'ideal' : ($total > 40 ? 'overload' : 'kurang');

            $result[] = (object)[
                'id_guru'      => (int)$g->id_guru,
                'nama_guru'    => $g->nama_guru,
                'nip'          => $g->nip ?: '-',
                'nama_jabatan' => $g->nama_jabatan ?: 'Guru Mata Pelajaran',
                'kelas_wali'   => $g->kelas_wali ?: '-',
                'jtm'          => $jtm,
                'ekuivalensi'  => $ekuivalensi,
                'total_jp'     => $total,
                'status'       => $status,
            ];
        }

        return $result;
    }

    // =========================================================================
    // SUBMENU 3: BANK CP (BSKAP 046/2025 & PENDIS 9941/2025) & PERANGKAT AJAR
    // =========================================================================

    public function getCpBankList(?string $sumber = null, ?int $idMapel = null, ?string $fase = null, ?string $tingkatKelas = null, ?array $allowedPairs = null): array
    {
        if (!$this->db->table_exists('kurikulum_cp_bank')) {
            return [];
        }
        if ($allowedPairs !== null && empty($allowedPairs)) {
            return [];
        }
        $this->db->select('cp.*, mm.nama_mapel, mm.kode as kode_mapel')
            ->from('kurikulum_cp_bank cp')
            ->join('master_mapel mm', 'cp.id_mapel = mm.id_mapel', 'left')
            ->where('cp.aktif', 1);

        if (!empty($sumber) && in_array($sumber, ['BSKAP_046_2025', 'PENDIS_9941_2025'], true)) {
            $this->db->where('cp.sumber_regulasi', $sumber);
        }
        if (!empty($idMapel) && $idMapel > 0) {
            $this->db->where('cp.id_mapel', $idMapel);
        }
        if (!empty($fase) && in_array($fase, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
            $this->db->where('cp.fase', $fase);
        }

        $rows = $this->db
            ->order_by('cp.sumber_regulasi', 'DESC')
            ->order_by('mm.nama_mapel', 'ASC')
            ->order_by('cp.fase', 'ASC')
            ->order_by('cp.id', 'ASC')
            ->get()
            ->result();

        $faseDefaults = ['A' => '1-2', 'B' => '3-4', 'C' => '5-6', 'D' => '7-9', 'E' => '10', 'F' => '11-12'];
        foreach ($rows as $row) {
            if (empty($row->tingkat_kelas)) {
                $row->tingkat_kelas = $faseDefaults[(string)($row->fase ?? '')] ?? '';
            }
        }

        if ($allowedPairs !== null) {
            $rows = array_values(array_filter($rows, function ($row) use ($allowedPairs) {
                $rowMapel = (int)$row->id_mapel;
                $rowFase = (string)$row->fase;
                $rowTingkat = (string)($row->tingkat_kelas ?? '');
                foreach ($allowedPairs as $pair) {
                    if ((int)$pair['id_mapel'] === $rowMapel && (string)$pair['fase'] === $rowFase) {
                        if (empty($pair['level_id']) || $this->tingkatMatchesLevel($rowTingkat, (int)$pair['level_id'])) {
                            return true;
                        }
                    }
                }
                return false;
            }));
        }

        if ($tingkatKelas !== null && $tingkatKelas !== '') {
            $targetLevel = (int)preg_replace('/[^0-9]/', '', $tingkatKelas);
            $rows = array_values(array_filter($rows, function ($row) use ($tingkatKelas, $targetLevel) {
                $rowTingkat = (string)($row->tingkat_kelas ?? '');
                if ($targetLevel > 0) {
                    return $this->tingkatMatchesLevel($rowTingkat, $targetLevel);
                }
                return stripos($rowTingkat, $tingkatKelas) !== false;
            }));
        }

        return $rows;
    }

    protected function tingkatMatchesLevel(string $tingkatRange, int $levelId): bool
    {
        $clean = trim($tingkatRange);
        if ($clean === '' || $levelId <= 0) {
            return true;
        }
        if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $clean, $m)) {
            return $levelId >= (int)$m[1] && $levelId <= (int)$m[2];
        }
        $parts = array_filter(array_map('intval', preg_split('/[^0-9]+/', $clean)));
        if (!$parts) {
            return true;
        }
        return in_array($levelId, $parts, true);
    }

    public function saveCpBank(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $fase = in_array($data['fase'] ?? '', ['A', 'B', 'C', 'D', 'E', 'F'], true) ? $data['fase'] : 'E';
        $faseDefaults = ['A' => '1-2', 'B' => '3-4', 'C' => '5-6', 'D' => '7-9', 'E' => '10', 'F' => '11-12'];
        $tingkatKelas = trim((string)($data['tingkat_kelas'] ?? ''));
        if ($tingkatKelas === '') {
            $tingkatKelas = $faseDefaults[$fase] ?? '';
        }
        $payload = [
            'sumber_regulasi' => in_array($data['sumber_regulasi'] ?? '', ['BSKAP_046_2025', 'PENDIS_9941_2025'], true) ? $data['sumber_regulasi'] : 'BSKAP_046_2025',
            'id_mapel'        => (int)($data['id_mapel'] ?? 0),
            'fase'            => $fase,
            'kode_cp'         => trim((string)($data['kode_cp'] ?? '')),
            'elemen'          => trim((string)($data['elemen'] ?? '')),
            'narasi_cp'       => trim((string)($data['narasi_cp'] ?? '')),
            'insersi_kbc'     => trim((string)($data['insersi_kbc'] ?? '')),
            'aktif'           => 1,
        ];
        if ($this->db->field_exists('tingkat_kelas', 'kurikulum_cp_bank')) {
            $payload['tingkat_kelas'] = $tingkatKelas;
        }

        if ($id > 0) {
            $this->db->where('id', $id)->update('kurikulum_cp_bank', $payload);
            return $id;
        }
        $this->db->insert('kurikulum_cp_bank', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteCpBank(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('kurikulum_cp_bank');
    }

    public function getPerangkatList(int $idTp, int $idSmt, array $filters = []): array
    {
        if (!$this->db->table_exists('kurikulum_perangkat_ajar')) {
            return [];
        }
        $this->db->select('pa.*, g.nama_guru, mm.nama_mapel, mm.kode as kode_mapel, u.first_name as verifier_name')
            ->from('kurikulum_perangkat_ajar pa')
            ->join('master_guru g', 'pa.id_guru = g.id_guru', 'left')
            ->join('master_mapel mm', 'pa.id_mapel = mm.id_mapel', 'left')
            ->join('users u', 'pa.verified_by = u.id', 'left')
            ->where('pa.id_tp', $idTp)
            ->where('pa.id_smt', $idSmt);

        if (!empty($filters['status']) && in_array($filters['status'], ['draft', 'diajukan', 'revisi', 'disahkan'], true)) {
            $this->db->where('pa.status_verifikasi', $filters['status']);
        }
        if (!empty($filters['jenis']) && in_array($filters['jenis'], ['atp', 'prota', 'promes', 'modul_ajar', 'kktp'], true)) {
            $this->db->where('pa.jenis', $filters['jenis']);
        }
        if (!empty($filters['id_guru']) && (int)$filters['id_guru'] > 0) {
            $this->db->where('pa.id_guru', (int)$filters['id_guru']);
        }

        return $this->db->order_by('pa.updated_at', 'DESC')->get()->result();
    }

    public function getPerangkatStats(int $idTp, int $idSmt): array
    {
        $rows = $this->getPerangkatList($idTp, $idSmt);
        $stats = ['total' => count($rows), 'disahkan' => 0, 'diajukan' => 0, 'revisi' => 0, 'draft' => 0, 'dl_count' => 0, 'kbc_count' => 0];
        foreach ($rows as $r) {
            if (isset($stats[$r->status_verifikasi])) {
                $stats[$r->status_verifikasi]++;
            }
            if ((int)$r->pendekatan_dl === 1) $stats['dl_count']++;
            if ((int)$r->insersi_kbc === 1) $stats['kbc_count']++;
        }
        $stats['total_cp_bskap']  = $this->db->table_exists('kurikulum_cp_bank') ? $this->db->where('sumber_regulasi', 'BSKAP_046_2025')->where('aktif', 1)->count_all_results('kurikulum_cp_bank') : 0;
        $stats['total_cp_pendis'] = $this->db->table_exists('kurikulum_cp_bank') ? $this->db->where('sumber_regulasi', 'PENDIS_9941_2025')->where('aktif', 1)->count_all_results('kurikulum_cp_bank') : 0;
        return $stats;
    }

    public function getKepatuhanGuru(int $idTp, int $idSmt): array
    {
        $gurus = $this->db->select('id_guru, nama_guru, nip')->from('master_guru')->order_by('nama_guru', 'ASC')->get()->result();
        $rows = $this->getPerangkatList($idTp, $idSmt);
        $byGuru = [];
        foreach ($rows as $r) {
            $gid = (int)$r->id_guru;
            if (!isset($byGuru[$gid])) {
                $byGuru[$gid] = ['total' => 0, 'disahkan' => 0, 'diajukan' => 0, 'revisi' => 0, 'jenis' => []];
            }
            $byGuru[$gid]['total']++;
            if ($r->status_verifikasi === 'disahkan') $byGuru[$gid]['disahkan']++;
            elseif ($r->status_verifikasi === 'diajukan') $byGuru[$gid]['diajukan']++;
            elseif ($r->status_verifikasi === 'revisi') $byGuru[$gid]['revisi']++;
            $byGuru[$gid]['jenis'][$r->jenis] = true;
        }

        $out = [];
        foreach ($gurus as $g) {
            $gid = (int)$g->id_guru;
            $m = $byGuru[$gid] ?? ['total' => 0, 'disahkan' => 0, 'diajukan' => 0, 'revisi' => 0, 'jenis' => []];
            $out[] = (object)[
                'id_guru'   => $gid,
                'nama_guru' => $g->nama_guru,
                'nip'       => $g->nip ?: '-',
                'total'     => $m['total'],
                'disahkan'  => $m['disahkan'],
                'diajukan'  => $m['diajukan'],
                'revisi'    => $m['revisi'],
                'jenis'     => array_keys($m['jenis']),
            ];
        }
        return $out;
    }

    public function savePerangkat(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'             => (int)$data['id_tp'],
            'id_smt'            => (int)($data['id_smt'] ?? 1),
            'id_guru'           => (int)$data['id_guru'],
            'id_mapel'          => (int)$data['id_mapel'],
            'fase'              => in_array($data['fase'] ?? '', ['E', 'F'], true) ? $data['fase'] : 'E',
            'tingkat'           => trim((string)($data['tingkat'] ?? 'X')),
            'jenis'             => in_array($data['jenis'] ?? '', ['atp', 'prota', 'promes', 'modul_ajar', 'kktp'], true) ? $data['jenis'] : 'modul_ajar',
            'judul'             => trim((string)($data['judul'] ?? '')),
            'ringkasan'         => trim((string)($data['ringkasan'] ?? '')),
            'pendekatan_dl'     => !empty($data['pendekatan_dl']) ? 1 : 0,
            'insersi_kbc'       => !empty($data['insersi_kbc']) ? 1 : 0,
            'status_verifikasi' => in_array($data['status_verifikasi'] ?? '', ['draft', 'diajukan', 'revisi', 'disahkan'], true) ? $data['status_verifikasi'] : 'diajukan',
        ];
        if (!empty($data['file_path'])) {
            $payload['file_path'] = $data['file_path'];
        }

        if ($id > 0) {
            $this->db->where('id', $id)->update('kurikulum_perangkat_ajar', $payload);
            return $id;
        }
        $this->db->insert('kurikulum_perangkat_ajar', $payload);
        return (int)$this->db->insert_id();
    }

    public function verifyPerangkat(int $id, string $status, string $catatan, int $verifierId): bool
    {
        if (!in_array($status, ['diajukan', 'revisi', 'disahkan'], true)) {
            return false;
        }
        return (bool)$this->db->where('id', $id)->update('kurikulum_perangkat_ajar', [
            'status_verifikasi' => $status,
            'catatan_wakamad'   => trim($catatan),
            'verified_by'       => $verifierId,
            'verified_at'       => date('Y-m-d H:i:s'),
        ]);
    }

    public function deletePerangkat(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('kurikulum_perangkat_ajar');
    }

    // =========================================================================
    // SUBMENU 5: SUPERVISI AKADEMIK (DEEP LEARNING & KBC) & MGMP / KOMBEL
    // =========================================================================

    public function getSupervisiList(int $idTp, int $idSmt, ?string $status = null, ?int $idGuru = null): array
    {
        if (!$this->db->table_exists('kurikulum_supervisi')) {
            return [];
        }
        $this->db->select('sp.*, g.nama_guru, g.nip, mm.nama_mapel, mm.kode as kode_mapel')
            ->from('kurikulum_supervisi sp')
            ->join('master_guru g', 'sp.id_guru = g.id_guru', 'left')
            ->join('master_mapel mm', 'sp.id_mapel = mm.id_mapel', 'left')
            ->where('sp.id_tp', $idTp)
            ->where('sp.id_smt', $idSmt);

        if (!empty($status) && in_array($status, ['terjadwal', 'selesai'], true)) {
            $this->db->where('sp.status', $status);
        }
        if (!empty($idGuru) && $idGuru > 0) {
            $this->db->where('sp.id_guru', $idGuru);
        }

        return $this->db->order_by('sp.tanggal', 'DESC')->order_by('sp.id', 'DESC')->get()->result();
    }

    public function getSupervisiStats(int $idTp, int $idSmt): array
    {
        $rows = $this->getSupervisiList($idTp, $idSmt);
        $selesai = 0;
        $terjadwal = 0;
        $sumNilai = 0.0;
        foreach ($rows as $r) {
            if ($r->status === 'selesai') {
                $selesai++;
                $sumNilai += (float)$r->nilai_akhir;
            } else {
                $terjadwal++;
            }
        }
        $totalMgmp = $this->db->table_exists('kurikulum_mgmp_log')
            ? $this->db->where('id_tp', $idTp)->where('id_smt', $idSmt)->count_all_results('kurikulum_mgmp_log')
            : 0;

        return [
            'total'       => count($rows),
            'selesai'     => $selesai,
            'terjadwal'   => $terjadwal,
            'avg_nilai'   => $selesai > 0 ? round($sumNilai / $selesai, 1) : 0,
            'total_mgmp'  => $totalMgmp,
        ];
    }

    public function saveSupervisi(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $sPer = max(0, min(100, (int)($data['skor_perencanaan'] ?? 0)));
        $sDl  = max(0, min(100, (int)($data['skor_deep_learning'] ?? 0)));
        $sKbc = max(0, min(100, (int)($data['skor_kbc'] ?? 0)));
        $sAse = max(0, min(100, (int)($data['skor_asesmen'] ?? 0)));
        $status = in_array($data['status'] ?? '', ['terjadwal', 'selesai'], true) ? $data['status'] : 'terjadwal';

        $nilaiAkhir = 0.0;
        $predikat = 'Belum Dinilai';
        if ($status === 'selesai' || ($sPer + $sDl + $sKbc + $sAse) > 0) {
            $nilaiAkhir = round(($sPer + $sDl + $sKbc + $sAse) / 4, 2);
            if ($nilaiAkhir >= 90) $predikat = 'Amat Baik';
            elseif ($nilaiAkhir >= 80) $predikat = 'Baik';
            elseif ($nilaiAkhir >= 70) $predikat = 'Cukup';
            else $predikat = 'Perlu Pembinaan';
        }

        $payload = [
            'id_tp'              => (int)$data['id_tp'],
            'id_smt'             => (int)($data['id_smt'] ?? 1),
            'id_guru'            => (int)$data['id_guru'],
            'id_mapel'           => !empty($data['id_mapel']) ? (int)$data['id_mapel'] : null,
            'kelas_observasi'    => trim((string)($data['kelas_observasi'] ?? '')),
            'supervisor_nama'    => trim((string)($data['supervisor_nama'] ?? 'Wakil Kepala Kurikulum')),
            'tanggal'            => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'tahap'              => in_array($data['tahap'] ?? '', ['pra_observasi', 'observasi_kelas', 'pasca_observasi'], true) ? $data['tahap'] : 'observasi_kelas',
            'skor_perencanaan'   => $sPer,
            'skor_deep_learning' => $sDl,
            'skor_kbc'           => $sKbc,
            'skor_asesmen'       => $sAse,
            'nilai_akhir'        => $nilaiAkhir,
            'predikat'           => $predikat,
            'catatan_pembinaan'  => trim((string)($data['catatan_pembinaan'] ?? '')),
            'tindak_lanjut'      => trim((string)($data['tindak_lanjut'] ?? '')),
            'status'             => $status,
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('kurikulum_supervisi', $payload);
            return $id;
        }
        $this->db->insert('kurikulum_supervisi', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteSupervisi(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('kurikulum_supervisi');
    }

    public function getMgmpLogList(int $idTp, int $idSmt): array
    {
        if (!$this->db->table_exists('kurikulum_mgmp_log')) {
            return [];
        }
        return $this->db->from('kurikulum_mgmp_log')
            ->where('id_tp', $idTp)
            ->where('id_smt', $idSmt)
            ->order_by('tanggal', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result();
    }

    public function saveMgmpLog(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'                 => (int)$data['id_tp'],
            'id_smt'                => (int)($data['id_smt'] ?? 1),
            'id_guru'               => !empty($data['id_guru']) ? (int)$data['id_guru'] : null,
            'tanggal'               => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'jenis'                 => in_array($data['jenis'] ?? '', ['mgmp_internal', 'kombel', 'iht_workshop', 'rakor_kurikulum'], true) ? $data['jenis'] : 'kombel',
            'topik'                 => trim((string)($data['topik'] ?? '')),
            'pemateri'              => trim((string)($data['pemateri'] ?? '')),
            'jumlah_peserta'        => max(0, (int)($data['jumlah_peserta'] ?? 0)),
            'notulen'               => trim((string)($data['notulen'] ?? '')),
            'rencana_tindak_lanjut' => trim((string)($data['rencana_tindak_lanjut'] ?? '')),
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('kurikulum_mgmp_log', $payload);
            return $id;
        }
        $this->db->insert('kurikulum_mgmp_log', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteMgmpLog(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('kurikulum_mgmp_log');
    }

    // =========================================================================
    // SUBMENU 6: ASESMEN, TKA (PERMENDIKDASMEN 9/2025) & BERITA ACARA PLENO
    // =========================================================================

    public function getPlenoList(int $idTp, ?string $jenis = null): array
    {
        if (!$this->db->table_exists('kurikulum_pleno')) {
            return [];
        }
        $this->db->from('kurikulum_pleno')->where('id_tp', $idTp);
        if (!empty($jenis) && in_array($jenis, ['tka', 'asesmen_madrasah', 'mapel_pilihan', 'kenaikan_kelas', 'kelulusan'], true)) {
            $this->db->where('jenis', $jenis);
        }
        return $this->db->order_by('tanggal', 'DESC')->order_by('id', 'DESC')->get()->result();
    }

    public function getPlenoById(int $id)
    {
        if (!$this->db->table_exists('kurikulum_pleno')) {
            return null;
        }
        return $this->db->get_where('kurikulum_pleno', ['id' => $id])->row();
    }

    public function savePleno(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'               => (int)$data['id_tp'],
            'id_smt'              => (int)($data['id_smt'] ?? 1),
            'jenis'               => in_array($data['jenis'] ?? '', ['tka', 'asesmen_madrasah', 'mapel_pilihan', 'kenaikan_kelas', 'kelulusan'], true) ? $data['jenis'] : 'asesmen_madrasah',
            'nomor_ba'            => trim((string)($data['nomor_ba'] ?? '')),
            'tanggal'             => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'judul'               => trim((string)($data['judul'] ?? '')),
            'pimpinan_rapat'      => trim((string)($data['pimpinan_rapat'] ?? 'Kepala Madrasah')),
            'jumlah_hadir'        => max(0, (int)($data['jumlah_hadir'] ?? 0)),
            'total_peserta_siswa' => max(0, (int)($data['total_peserta_siswa'] ?? 0)),
            'ringkasan_keputusan' => trim((string)($data['ringkasan_keputusan'] ?? '')),
            'tindak_lanjut'       => trim((string)($data['tindak_lanjut'] ?? '')),
            'status'              => in_array($data['status'] ?? '', ['draft', 'disahkan'], true) ? $data['status'] : 'draft',
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('kurikulum_pleno', $payload);
            return $id;
        }
        $this->db->insert('kurikulum_pleno', $payload);
        return (int)$this->db->insert_id();
    }

    public function deletePleno(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('kurikulum_pleno');
    }

    public function getAsesmenLiveSummary(int $idTp, int $idSmt): array
    {
        $bankSoal   = $this->db->table_exists('cbt_bank_soal') ? $this->db->where('id_tp', $idTp)->where('id_smt', $idSmt)->count_all_results('cbt_bank_soal') : 0;
        $jadwalCbt  = $this->db->table_exists('cbt_jadwal') ? $this->db->where('id_tp', $idTp)->where('id_smt', $idSmt)->count_all_results('cbt_jadwal') : 0;
        $kkmCount   = $this->db->table_exists('rapor_kkm') ? $this->db->where('id_tp', $idTp)->where('id_smt', $idSmt)->count_all_results('rapor_kkm') : 0;
        $nilaiAkhir = $this->db->table_exists('rapor_nilai_akhir') ? $this->db->where('id_tp', $idTp)->where('id_smt', $idSmt)->count_all_results('rapor_nilai_akhir') : 0;
        $plenoRows  = $this->getPlenoList($idTp);
        $disahkan   = 0;
        $tkaPeserta = 0;
        foreach ($plenoRows as $pr) {
            if ($pr->status === 'disahkan') $disahkan++;
            if ($pr->jenis === 'tka') $tkaPeserta += (int)$pr->total_peserta_siswa;
        }

        return [
            'bank_soal'      => $bankSoal,
            'jadwal_cbt'     => $jadwalCbt,
            'kkm_count'      => $kkmCount,
            'nilai_akhir'    => $nilaiAkhir,
            'pleno_total'    => count($plenoRows),
            'pleno_disahkan' => $disahkan,
            'tka_peserta'    => $tkaPeserta,
        ];
    }
}
