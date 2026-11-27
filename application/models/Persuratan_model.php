<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Persuratan_model — Tata Usaha & Persuratan Digital (E-Surat)
 * Menangani Buku Agenda Surat Masuk/Keluar, Penomoran Otomatis,
 * Lembar Disposisi Kepala Sekolah, Template Surat Cepat, dan QR Verifikasi Keaslian.
 */
class Persuratan_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables(): void
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `tu_klasifikasi_surat` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `kode` VARCHAR(20) NOT NULL,
                `nama_klasifikasi` VARCHAR(120) NOT NULL,
                `keterangan` VARCHAR(255) DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_tu_klasifikasi_kode` (`kode`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `tu_surat` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `jenis` ENUM('masuk','keluar') NOT NULL DEFAULT 'keluar',
                `nomor_surat` VARCHAR(120) NOT NULL,
                `kode_klasifikasi` VARCHAR(20) DEFAULT '421',
                `nomor_urut` INT(11) DEFAULT NULL,
                `tahun` INT(4) NOT NULL,
                `tanggal_surat` DATE NOT NULL,
                `tanggal_terima` DATE DEFAULT NULL,
                `pengirim_tujuan` VARCHAR(200) NOT NULL,
                `perihal` VARCHAR(255) NOT NULL,
                `ringkasan` TEXT DEFAULT NULL,
                `sifat` ENUM('biasa','penting','segera','rahasia') DEFAULT 'biasa',
                `status` ENUM('draft','tercatat','disposisi','selesai','arsip') DEFAULT 'tercatat',
                `file_lampiran_url` VARCHAR(500) DEFAULT NULL,
                `isi_surat_html` MEDIUMTEXT DEFAULT NULL,
                `id_siswa_terkait` INT(11) DEFAULT NULL,
                `id_guru_terkait` INT(11) DEFAULT NULL,
                `verify_token` VARCHAR(64) NOT NULL,
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_tu_verify_token` (`verify_token`),
                KEY `idx_tu_surat_jenis_tahun` (`jenis`, `tahun`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `tu_disposisi` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_surat` INT(11) NOT NULL,
                `dari_user_id` INT(11) DEFAULT NULL,
                `kepada_jabatan` VARCHAR(120) NOT NULL,
                `kepada_guru_id` INT(11) DEFAULT NULL,
                `instruksi` TEXT NOT NULL,
                `batas_waktu` DATE DEFAULT NULL,
                `status_tindak_lanjut` ENUM('menunggu','diproses','selesai') DEFAULT 'menunggu',
                `catatan_pelaksana` TEXT DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_tu_disp_surat` (`id_surat`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `tu_template_surat` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `kode_template` VARCHAR(50) NOT NULL,
                `nama_template` VARCHAR(150) NOT NULL,
                `kode_klasifikasi` VARCHAR(20) NOT NULL DEFAULT '421',
                `perihal_default` VARCHAR(200) NOT NULL,
                `body_html` MEDIUMTEXT NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_tu_tpl_kode` (`kode_template`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Seed klasifikasi standar dinas
        if ($this->db->count_all('tu_klasifikasi_surat') === 0) {
            $this->db->insert_batch('tu_klasifikasi_surat', [
                ['kode' => '005', 'nama_klasifikasi' => 'Undangan Resmi', 'keterangan' => 'Undangan rapat dinas, wali murid, kegiatan'],
                ['kode' => '094', 'nama_klasifikasi' => 'Surat Tugas & Perjalanan Dinas', 'keterangan' => 'Penugasan guru/staf, delegasi lomba, diklat'],
                ['kode' => '421', 'nama_klasifikasi' => 'Pendidikan & Kesiswaan', 'keterangan' => 'Surat keterangan aktif, kelakuan baik, mutasi, SKL'],
                ['kode' => '422', 'nama_klasifikasi' => 'Administrasi Sekolah / Kurikulum', 'keterangan' => 'SK pembagian tugas, kalender, jadwal ujian'],
                ['kode' => '800', 'nama_klasifikasi' => 'Kepegawaian (GTK)', 'keterangan' => 'SK pengangkatan, cuti, rekomendasi guru/tendik'],
                ['kode' => '900', 'nama_klasifikasi' => 'Keuangan & Sarpras', 'keterangan' => 'Permohonan bantuan, berita acara, laporan BOS'],
            ]);
        }

        // Seed template surat siap pakai
        if ($this->db->count_all('tu_template_surat') === 0) {
            $this->db->insert_batch('tu_template_surat', [
                [
                    'kode_template'    => 'sk_aktif_siswa',
                    'nama_template'    => 'Surat Keterangan Aktif Siswa',
                    'kode_klasifikasi' => '421',
                    'perihal_default'  => 'Surat Keterangan Siswa Aktif',
                    'body_html'        => '<p>Yang bertanda tangan di bawah ini Kepala {{SEKOLAH}} menerangkan dengan sesungguhnya bahwa:</p><table style="margin:10px 0 10px 24px;"><tr><td style="width:150px;">Nama Lengkap</td><td>: <strong>{{NAMA_SISWA}}</strong></td></tr><tr><td>NIS / NISN</td><td>: {{NIS}} / {{NISN}}</td></tr><tr><td>Kelas / Rombel</td><td>: {{KELAS}}</td></tr></table><p>Adalah benar-benar peserta didik aktif pada {{SEKOLAH}} Tahun Pelajaran {{TAHUN_PELAJARAN}}. Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>',
                ],
                [
                    'kode_template'    => 'sk_kelakuan_baik',
                    'nama_template'    => 'Surat Keterangan Berkelakuan Baik',
                    'kode_klasifikasi' => '421',
                    'perihal_default'  => 'Surat Keterangan Berkelakuan Baik',
                    'body_html'        => '<p>Yang bertanda tangan di bawah ini Kepala {{SEKOLAH}} menerangkan bahwa:</p><table style="margin:10px 0 10px 24px;"><tr><td style="width:150px;">Nama Lengkap</td><td>: <strong>{{NAMA_SISWA}}</strong></td></tr><tr><td>NIS / NISN</td><td>: {{NIS}} / {{NISN}}</td></tr><tr><td>Kelas</td><td>: {{KELAS}}</td></tr></table><p>Sepanjang pengamatan dan catatan pembinaan kesiswaan selama menempuh pendidikan di {{SEKOLAH}}, yang bersangkutan <strong>berkelakuan baik</strong> serta tidak pernah terlibat pelanggaran tata tertib berat.</p><p>Demikian surat keterangan ini diberikan agar dapat dipergunakan sebagaimana mestinya.</p>',
                ],
                [
                    'kode_template'    => 'surat_tugas_guru',
                    'nama_template'    => 'Surat Tugas Guru / Tendik',
                    'kode_klasifikasi' => '094',
                    'perihal_default'  => 'Surat Tugas Dinas',
                    'body_html'        => '<p>Kepala {{SEKOLAH}} dengan ini menugaskan kepada:</p><table style="margin:10px 0 10px 24px;"><tr><td style="width:150px;">Nama</td><td>: <strong>{{NAMA_GURU}}</strong></td></tr><tr><td>NIP / NUPTK</td><td>: {{NIP_GURU}}</td></tr><tr><td>Jabatan</td><td>: Pendidik / Tenaga Kependidikan</td></tr></table><p>Untuk melaksanakan tugas kedinasan sesuai agenda: <strong>{{KETERANGAN_TAMBAHAN}}</strong>. Setelah melaksanakan tugas agar menyampaikan laporan hasil kegiatan kepada Kepala Sekolah/Madrasah.</p>',
                ],
                [
                    'kode_template'    => 'undangan_wali',
                    'nama_template'    => 'Surat Undangan Rapat Orang Tua / Wali',
                    'kode_klasifikasi' => '005',
                    'perihal_default'  => 'Undangan Pertemuan Orang Tua / Wali Murid',
                    'body_html'        => '<p>Dengan hormat,</p><p>Sehubungan dengan agenda peningkatan mutu pembelajaran dan sinergi sekolah dengan keluarga di {{SEKOLAH}}, kami mengundang Bapak/Ibu Orang Tua/Wali Peserta Didik untuk hadir pada pertemuan yang membahas: <strong>{{KETERANGAN_TAMBAHAN}}</strong>.</p><p>Atas perhatian dan kehadiran Bapak/Ibu tepat waktu, kami ucapkan terima kasih.</p>',
                ],
            ]);
        }
    }

    public function getStats(int $tahun): array
    {
        $masuk = (int)$this->db->where(['jenis' => 'masuk', 'tahun' => $tahun])->count_all_results('tu_surat');
        $keluar = (int)$this->db->where(['jenis' => 'keluar', 'tahun' => $tahun])->count_all_results('tu_surat');
        $dispMenunggu = (int)$this->db->where('status_tindak_lanjut !=', 'selesai')->count_all_results('tu_disposisi');
        $dispSelesai = (int)$this->db->where('status_tindak_lanjut', 'selesai')->count_all_results('tu_disposisi');

        return [
            'surat_masuk'        => $masuk,
            'surat_keluar'       => $keluar,
            'disposisi_aktif'    => $dispMenunggu,
            'disposisi_selesai'  => $dispSelesai,
        ];
    }

    public function getKlasifikasiList(): array
    {
        return $this->db->order_by('kode', 'ASC')->get('tu_klasifikasi_surat')->result();
    }

    public function getTemplateList(): array
    {
        return $this->db->order_by('id', 'ASC')->get('tu_template_surat')->result();
    }

    public function generateNextNomor(string $kodeKlasifikasi, string $schoolCode = 'SEK', ?int $tahun = null): array
    {
        $tahun = $tahun ?: (int)date('Y');
        $row = $this->db->select_max('nomor_urut')
            ->where(['jenis' => 'keluar', 'tahun' => $tahun])
            ->get('tu_surat')->row();
        $nextUrut = ((int)($row->nomor_urut ?? 0)) + 1;
        $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $bln = $romanMonths[(int)date('n')] ?? 'I';
        $kodeClean = preg_replace('/[^A-Za-z0-9.\-]/', '', $kodeKlasifikasi) ?: '421';
        $schoolClean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $schoolCode)) ?: 'NOS';

        $nomor = sprintf('%03d/%s/%s/%s/%d', $nextUrut, $kodeClean, $schoolClean, $bln, $tahun);
        return ['nomor_urut' => $nextUrut, 'nomor_surat' => $nomor];
    }

    public function getSuratList(string $jenis = '', int $tahun = 0, string $q = ''): array
    {
        $this->db->select('s.*, (SELECT COUNT(*) FROM tu_disposisi d WHERE d.id_surat = s.id) AS jumlah_disposisi');
        $this->db->from('tu_surat s');
        if ($jenis !== '' && in_array($jenis, ['masuk', 'keluar'], true)) {
            $this->db->where('s.jenis', $jenis);
        }
        if ($tahun > 0) {
            $this->db->where('s.tahun', $tahun);
        }
        if ($q !== '') {
            $this->db->group_start()
                ->like('s.nomor_surat', $q)
                ->or_like('s.perihal', $q)
                ->or_like('s.pengirim_tujuan', $q)
                ->group_end();
        }
        $this->db->order_by('s.tanggal_surat', 'DESC');
        $this->db->order_by('s.id', 'DESC');
        $this->db->limit(150);
        return $this->db->get()->result();
    }

    public function getSuratById(int $id)
    {
        return $this->db->get_where('tu_surat', ['id' => $id])->row();
    }

    public function getSuratByToken(string $token)
    {
        return $this->db->get_where('tu_surat', ['verify_token' => $token])->row();
    }

    public function saveSurat(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $jenis = ($data['jenis'] ?? 'keluar') === 'masuk' ? 'masuk' : 'keluar';
        $tglSurat = !empty($data['tanggal_surat']) ? $data['tanggal_surat'] : date('Y-m-d');
        $tahun = (int)date('Y', strtotime($tglSurat));
        $kodeKlas = trim((string)($data['kode_klasifikasi'] ?? '421')) ?: '421';

        $nomorSurat = trim((string)($data['nomor_surat'] ?? ''));
        $nomorUrut = isset($data['nomor_urut']) && $data['nomor_urut'] !== '' ? (int)$data['nomor_urut'] : null;

        if ($id === 0 && $jenis === 'keluar' && $nomorSurat === '') {
            $gen = $this->generateNextNomor($kodeKlas, (string)($data['school_code'] ?? 'NOS'), $tahun);
            $nomorSurat = $gen['nomor_surat'];
            $nomorUrut = $gen['nomor_urut'];
        }

        $payload = [
            'jenis'             => $jenis,
            'nomor_surat'       => $nomorSurat,
            'kode_klasifikasi'  => $kodeKlas,
            'nomor_urut'        => $nomorUrut,
            'tahun'             => $tahun,
            'tanggal_surat'     => $tglSurat,
            'tanggal_terima'    => !empty($data['tanggal_terima']) ? $data['tanggal_terima'] : ($jenis === 'masuk' ? date('Y-m-d') : null),
            'pengirim_tujuan'   => trim((string)($data['pengirim_tujuan'] ?? '')),
            'perihal'           => trim((string)($data['perihal'] ?? '')),
            'ringkasan'         => trim((string)($data['ringkasan'] ?? '')),
            'sifat'             => in_array(($data['sifat'] ?? ''), ['biasa', 'penting', 'segera', 'rahasia'], true) ? $data['sifat'] : 'biasa',
            'status'            => in_array(($data['status'] ?? ''), ['draft', 'tercatat', 'disposisi', 'selesai', 'arsip'], true) ? $data['status'] : 'tercatat',
            'file_lampiran_url' => trim((string)($data['file_lampiran_url'] ?? '')),
            'isi_surat_html'    => (string)($data['isi_surat_html'] ?? ''),
            'id_siswa_terkait'  => !empty($data['id_siswa_terkait']) ? (int)$data['id_siswa_terkait'] : null,
            'id_guru_terkait'   => !empty($data['id_guru_terkait']) ? (int)$data['id_guru_terkait'] : null,
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('tu_surat', $payload);
            return $id;
        }

        $payload['verify_token'] = bin2hex(random_bytes(16));
        $payload['created_by'] = isset($data['created_by']) ? (int)$data['created_by'] : null;
        $this->db->insert('tu_surat', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteSurat(int $id): bool
    {
        $this->db->where('id_surat', $id)->delete('tu_disposisi');
        return (bool)$this->db->where('id', $id)->delete('tu_surat');
    }

    public function getDisposisiList(int $limit = 100): array
    {
        $this->db->select('d.*, s.nomor_surat, s.perihal, s.pengirim_tujuan, s.jenis, g.nama_guru AS nama_penerima');
        $this->db->from('tu_disposisi d');
        $this->db->join('tu_surat s', 's.id = d.id_surat', 'inner');
        $this->db->join('master_guru g', 'g.id_guru = d.kepada_guru_id', 'left');
        $this->db->order_by('d.id', 'DESC');
        $this->db->limit($limit);
        return $this->db->get()->result();
    }

    public function saveDisposisi(array $data): int
    {
        $idSurat = (int)($data['id_surat'] ?? 0);
        $payload = [
            'id_surat'             => $idSurat,
            'dari_user_id'         => isset($data['dari_user_id']) ? (int)$data['dari_user_id'] : null,
            'kepada_jabatan'       => trim((string)($data['kepada_jabatan'] ?? 'Waka / TU')),
            'kepada_guru_id'       => !empty($data['kepada_guru_id']) ? (int)$data['kepada_guru_id'] : null,
            'instruksi'            => trim((string)($data['instruksi'] ?? '')),
            'batas_waktu'          => !empty($data['batas_waktu']) ? $data['batas_waktu'] : null,
            'status_tindak_lanjut' => 'menunggu',
        ];
        $this->db->insert('tu_disposisi', $payload);
        $id = (int)$this->db->insert_id();
        if ($idSurat > 0) {
            $this->db->where('id', $idSurat)->update('tu_surat', ['status' => 'disposisi']);
        }
        return $id;
    }

    public function updateDisposisi(int $id, string $status, string $catatan = ''): bool
    {
        if (!in_array($status, ['menunggu', 'diproses', 'selesai'], true)) {
            $status = 'diproses';
        }
        return (bool)$this->db->where('id', $id)->update('tu_disposisi', [
            'status_tindak_lanjut' => $status,
            'catatan_pelaksana'    => trim($catatan),
        ]);
    }
}
