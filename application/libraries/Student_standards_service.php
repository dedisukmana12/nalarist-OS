<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Authoritative NOS Student Data Standards Service.
 *
 * Single source of truth for mapping, validating, transforming, importing, and exporting
 * NOS internal Master Data Peserta Didik (`master_siswa` + `buku_induk` + `master_siswa_profil_standar`)
 * against BOTH:
 *   1. Dapodik Kemendikdasmen — Formulir Peserta Didik (F-PD), Ditjen PAUD, Dikdas dan Dikmen.
 *   2. EMIS 4.0 Kementerian Agama — Standar Pendataan Peserta Didik Madrasah (Direktorat KSKK Madrasah).
 *
 * Architectural principle:
 * - NOS keeps ONE internal master model (`master_siswa` + `buku_induk` + `master_siswa_profil_standar`).
 * - Neither EMIS nor Dapodik dictates the internal database schema.
 * - Unmapped/standard-specific columns are preserved in `extra_attributes_json` for zero data loss.
 */
class Student_standards_service
{
    public const STANDARDS_META = [
        'dapodik' => [
            'name' => 'Dapodik Kemendikdasmen',
            'version' => 'Formulir Peserta Didik (F-PD) / Dapodik 2024-2026',
            'reference' => 'Formulir Peserta Didik (F-PD), Direktorat Jenderal PAUD, Pendidikan Dasar dan Pendidikan Menengah',
        ],
        'emis' => [
            'name' => 'EMIS 4.0 Kementerian Agama',
            'version' => 'EMIS 4.0 Pendataan Peserta Didik Madrasah',
            'reference' => 'Panduan & Template Import/Export Peserta Didik EMIS 4.0, Ditjen Pendidikan Islam Kemenag RI',
        ],
    ];

    /** Official Dapodik F-PD & EMIS 4.0 codebooks (normalized code => label). */
    public const CODEBOOKS = [
        'agama' => [
            '01' => 'Islam', '02' => 'Kristen', '03' => 'Katolik', '04' => 'Hindu',
            '05' => 'Buddha', '06' => 'Khonghucu', '07' => 'Kepercayaan Kepada Tuhan YME', '99' => 'Lainnya',
        ],
        'jenis_tinggal' => [
            '01' => 'Bersama orang tua', '02' => 'Wali', '03' => 'Kos', '04' => 'Asrama',
            '05' => 'Panti Asuhan', '06' => 'Pesantren', '99' => 'Lainnya',
        ],
        'moda_transportasi' => [
            '01' => 'Jalan kaki', '02' => 'Kendaraan pribadi', '03' => 'Kendaraan Umum/angkot',
            '04' => 'Jemputan Sekolah', '05' => 'Kereta Api', '06' => 'Ojek',
            '07' => 'Andong/Bendi/Sado/Dokar/Delman/Beca', '08' => 'Perahu penyebrangan/Rakit/Getek', '99' => 'Lainnya',
        ],
        'pendidikan' => [
            '01' => 'Tidak sekolah', '02' => 'Putus SD', '03' => 'SD Sederajat', '04' => 'SMP Sederajat',
            '05' => 'SMA Sederajat', '06' => 'D1', '07' => 'D2', '08' => 'D3', '09' => 'D4/S1', '10' => 'S2', '11' => 'S3',
        ],
        'pekerjaan' => [
            '01' => 'Tidak bekerja', '02' => 'Nelayan', '03' => 'Petani', '04' => 'Peternak',
            '05' => 'PNS/TNI/POLRI', '06' => 'Karyawan Swasta', '07' => 'Pedagang Kecil', '08' => 'Pedagang Besar',
            '09' => 'Wiraswasta', '10' => 'Wirausaha', '11' => 'Buruh', '12' => 'Pensiunan', '98' => 'Sudah Meninggal', '99' => 'Lainnya',
        ],
        'penghasilan' => [
            '01' => '< Rp. 500.000', '02' => 'Rp. 500.000 - Rp. 999.999', '03' => 'Rp. 1.000.000 - Rp. 1.999.999',
            '04' => 'Rp. 2.000.000 - Rp. 4.999.999', '05' => 'Rp. 5.000.000 - Rp. 20.000.000',
            '06' => '> Rp. 20.000.000', '07' => 'Tidak Berpenghasilan',
        ],
        'jenis_pendaftaran' => [
            '01' => 'Siswa Baru', '02' => 'Pindahan', '03' => 'Kembali Bersekolah',
        ],
        'alasan_keluar' => [
            '01' => 'Mutasi', '02' => 'Dikeluarkan', '03' => 'Mengundurkan Diri',
            '04' => 'Putus Sekolah', '05' => 'Wafat', '06' => 'Hilang', '07' => 'Lulus',
        ],
    ];

    /**
     * Authoritative mapping matrix across NOS, Dapodik F-PD, and EMIS 4.0.
     * @return array<int, array<string, mixed>>
     */
    public function matrix(): array
    {
        return [
            // === DATA PRIBADI ===
            $this->m('nama', 'master_siswa', 'Nama Lengkap', 'Nama Lengkap', 'string(150)', true, true, 'required|max:150', 'trim_spaces', 'Wajib di kedua standar', ['nama', 'nama siswa', 'nama peserta didik', 'nama pd', 'nama lengkap']),
            $this->m('jenis_kelamin', 'master_siswa', 'Jenis Kelamin', 'Jenis Kelamin', 'enum(L,P)', true, true, 'in:L,P', 'gender_lp', 'Wajib di kedua standar', ['jk', 'jenis kelamin', 'gender', 'l/p']),
            $this->m('nisn', 'master_siswa', 'NISN', 'NISN', 'string(10)', false, false, 'digits:10', 'digits_pad10', 'Opsional jika belum terbit (F-PD #3)', ['nisn', 'nomor induk siswa nasional', 'nomor induk sekolah nasional']),
            $this->m('nis', 'master_siswa', 'NIS/Nomor Induk PD', 'NIS Lokal', 'string(20)', true, true, 'max:20', 'trim_id', 'Di Dapodik disebut NIPD/NIS; di EMIS disebut NIS Lokal', ['nipd', 'nis', 'nis lokal', 'nis/nomor induk pd', 'nomor induk peserta didik', 'nomor induk siswa']),
            $this->m('nik', 'master_siswa', 'NIK/No. KITAS', 'NIK', 'string(16)', true, true, 'digits:16_wni', 'digits_only', 'WNA diisi nomor KITAS pada F-PD #4', ['nik', 'nik/no kitas', 'nik no kitas', 'no ktp', 'nomor induk kependudukan']),
            $this->m('no_kk', 'profil_standar', 'No KK', 'No. Kartu Keluarga', 'string(16)', true, true, 'digits:16', 'digits_only', 'Tersimpan di master_siswa_profil_standar', ['no kk', 'nomor kk', 'no kartu keluarga', 'nomor kartu keluarga', 'kk']),
            $this->m('tempat_lahir', 'master_siswa', 'Tempat Lahir', 'Tempat Lahir', 'string(100)', true, true, 'max:100', 'trim_spaces', 'Sesuai akta kelahiran', ['tempat lahir', 'tmp lahir']),
            $this->m('tanggal_lahir', 'master_siswa', 'Tanggal Lahir', 'Tanggal Lahir', 'date', true, true, 'date:Y-m-d', 'date_iso', 'Format ISO Y-m-d internal; export dd/mm/yyyy atau Y-m-d', ['tanggal lahir', 'tgl lahir', 'tanggal_lahir']),
            $this->m('no_akta_lahir', 'profil_standar', 'No Registrasi Akta Lahir', 'No. Akta Kelahiran', 'string(60)', false, false, 'max:60', 'trim_spaces', 'F-PD #8 & EMIS', ['no registrasi akta lahir', 'no registasi akta lahir', 'no akta lahir', 'no akta kelahiran', 'nomor akta kelahiran']),
            $this->m('agama', 'master_siswa', 'Agama & Kepercayaan', 'Agama', 'string(40)', true, true, 'codebook:agama', 'agama_label', 'EMIS madrasah default Islam, NOS mendukung seluruh agama resmi', ['agama', 'agama & kepercayaan', 'agama dan kepercayaan']),
            $this->m('warga_negara', 'master_siswa', 'Kewarganegaraan', 'Kewarganegaraan', 'string(20)', true, true, 'in:WNI,WNA,Indonesia', 'wn_norm', 'Default WNI/Indonesia', ['warga negara', 'kewarganegaraan']),
            $this->m('kewarganegaraan_negara', 'profil_standar', 'Nama Negara (WNA)', 'Negara Asal (WNA)', 'string(60)', false, false, 'max:60', 'trim_spaces', 'Diisi hanya jika WNA (F-PD #10)', ['nama negara', 'nama negara wna', 'negara asal', 'negara asal wna']),
            $this->m('kebutuhan_khusus', 'profil_standar', 'Berkebutuhan Khusus', 'Kebutuhan Khusus / Disabilitas', 'string(120)', false, false, 'max:120', 'trim_spaces', 'F-PD #11 & EMIS Disabilitas (bisa lebih dari satu)', ['berkebutuhan khusus', 'kebutuhan khusus', 'kebutuhan khusus disabilitas', 'disabilitas']),
            $this->m('anak_ke', 'master_siswa', 'Anak keberapa', 'Anak Ke-', 'int', false, false, 'int:1..30', 'int_nullable', 'F-PD #23 & EMIS', ['anak ke', 'anak keberapa', 'anak ke-']),
            $this->m('jml_saudara_kandung', 'buku_induk', 'Jumlah Saudara Kandung', 'Jumlah Saudara', 'int', false, false, 'int:0..30', 'int_zero', 'F-PD Data Periodik #7 & EMIS', ['jumlah saudara kandung', 'jml saudara kandung', 'jumlah saudara']),
            $this->m('hobi', 'profil_standar', null, 'Hobi', 'string(100)', false, false, 'max:100', 'trim_spaces', 'EMIS-only; tidak ada di F-PD Dapodik (diabaikan saat export Dapodik)', ['hobi', 'kegemaran']),
            $this->m('cita_cita', 'profil_standar', null, 'Cita-cita', 'string(100)', false, false, 'max:100', 'trim_spaces', 'EMIS-only; disimpan utuh di profil standar NOS', ['cita cita', 'cita-cita']),
            $this->m('yang_membiayai', 'profil_standar', null, 'Yang Membiayai Sekolah', 'string(60)', false, false, 'max:60', 'trim_spaces', 'EMIS-only; disimpan utuh di profil standar NOS', ['yang membiayai', 'yang membiayai sekolah', 'pembiaya']),

            // === ALAMAT & KONTAK ===
            $this->m('alamat', 'master_siswa', 'Alamat Jalan', 'Alamat Lengkap', 'text', true, true, 'max:500', 'trim_spaces', 'F-PD #12 & EMIS', ['alamat', 'alamat jalan', 'alamat lengkap']),
            $this->m('rt', 'master_siswa', 'RT', 'RT', 'string(5)', false, false, 'max:5', 'trim_spaces', 'F-PD #13 & EMIS', ['rt', 'no rt']),
            $this->m('rw', 'master_siswa', 'RW', 'RW', 'string(5)', false, false, 'max:5', 'trim_spaces', 'F-PD #14 & EMIS', ['rw', 'no rw']),
            $this->m('dusun', 'profil_standar', 'Nama Dusun', 'Dusun', 'string(100)', false, false, 'max:100', 'trim_spaces', 'F-PD #15 & EMIS', ['dusun', 'nama dusun']),
            $this->m('kelurahan', 'master_siswa', 'Nama Kelurahan/Desa', 'Desa/Kelurahan', 'string(100)', true, true, 'max:100', 'trim_spaces', 'F-PD #16 & EMIS', ['kelurahan', 'desa', 'desa/kelurahan', 'nama kelurahan/desa', 'nama kelurahan desa']),
            $this->m('kecamatan', 'master_siswa', 'Kecamatan', 'Kecamatan', 'string(100)', true, true, 'max:100', 'trim_spaces', 'F-PD #17 & EMIS', ['kecamatan']),
            $this->m('kabupaten', 'master_siswa', 'Kabupaten/Kota', 'Kabupaten/Kota', 'string(100)', false, true, 'max:100', 'trim_spaces', 'EMIS wajib; di Dapodik diturunkan dari kode wilayah kecamatan', ['kabupaten', 'kabupaten/kota', 'kota/kabupaten', 'kota']),
            $this->m('provinsi', 'master_siswa', 'Provinsi', 'Provinsi', 'string(100)', false, true, 'max:100', 'trim_spaces', 'EMIS wajib; di Dapodik diturunkan dari wilayah', ['provinsi', 'propinsi']),
            $this->m('kode_pos', 'master_siswa', 'Kode Pos', 'Kode Pos', 'string(10)', false, false, 'digits:5', 'int_nullable', 'F-PD #18 & EMIS', ['kode pos', 'kodepos']),
            $this->m('lintang', 'profil_standar', 'Lintang', 'Lintang (Latitude)', 'decimal(11,7)', false, false, 'lat', 'decimal_nullable', 'F-PD #19 & EMIS', ['lintang', 'latitude', 'lintang latitude']),
            $this->m('bujur', 'profil_standar', 'Bujur', 'Bujur (Longitude)', 'decimal(11,7)', false, false, 'lng', 'decimal_nullable', 'F-PD #20 & EMIS', ['bujur', 'longitude', 'bujur longitude']),
            $this->m('jenis_tinggal', 'profil_standar', 'Tempat Tinggal', 'Status Tempat Tinggal', 'string(40)', false, false, 'codebook:jenis_tinggal', 'trim_spaces', 'F-PD #21 & EMIS', ['tempat tinggal', 'jenis tinggal', 'status tempat tinggal', 'tinggal bersama']),
            $this->m('moda_transportasi', 'profil_standar', 'Moda Transportasi', 'Transportasi ke Madrasah', 'string(60)', false, false, 'codebook:moda_transportasi', 'trim_spaces', 'F-PD #22 & EMIS', ['moda transportasi', 'alat transportasi', 'transportasi', 'transportasi ke madrasah']),
            $this->m('telepon_rumah', 'profil_standar', 'Nomor Telepon Rumah', 'Telepon Rumah', 'string(25)', false, false, 'phone', 'phone_norm', 'F-PD #55', ['nomor telepon rumah', 'telepon rumah', 'telepon', 'telp rumah']),
            $this->m('hp', 'master_siswa', 'Nomor HP', 'No. HP Siswa', 'string(25)', false, false, 'phone', 'phone_norm', 'F-PD #56 & EMIS', ['hp', 'no hp', 'nomor hp', 'nohp', 'no hp siswa', 'no telepon']),
            $this->m('email', 'master_siswa', 'Email', 'Email', 'string(254)', false, false, 'email', 'trim_spaces', 'F-PD #57 & EMIS', ['email', 'e-mail', 'alamat email']),

            // === KESEJAHTERAAN / KIP / PIP / PKH / KKS ===
            $this->m('kip_status', 'profil_standar', 'Penerima KIP', 'Status KIP', 'bool', false, false, 'bool', 'bool_nullable', 'F-PD #24 & EMIS', ['penerima kip', 'apakah punya kip', 'punya kip', 'status kip']),
            $this->m('kip_terima_fisik', 'profil_standar', 'Terima Fisik KIP', null, 'bool', false, false, 'bool', 'bool_nullable', 'Dapodik-only (F-PD #25)', ['terima fisik kip', 'apakah peserta didik tersebut tetap akan menerima kip']),
            $this->m('no_kip', 'profil_standar', 'Nomor KIP', 'No. KIP', 'string(40)', false, false, 'max:40', 'trim_id', 'F-PD Kesejahteraan & EMIS', ['nomor kip', 'no kip']),
            $this->m('nama_kip', 'profil_standar', 'Nama di KIP', 'Nama di KIP', 'string(120)', false, false, 'max:120', 'trim_spaces', 'F-PD Kesejahteraan & EMIS', ['nama di kip', 'nama kip']),
            $this->m('penerima_kps_pkh', 'profil_standar', 'Penerima KPS/PKH', 'Status PKH', 'bool', false, false, 'bool', 'bool_nullable', 'F-PD Kesejahteraan & EMIS', ['penerima kps', 'penerima kps/pkh', 'penerima pkh', 'status pkh']),
            $this->m('no_kps_pkh', 'profil_standar', 'No. KPS/PKH', 'No. PKH', 'string(40)', false, false, 'max:40', 'trim_id', 'F-PD Kesejahteraan & EMIS', ['no kps', 'no kps/pkh', 'no pkh', 'nomor pkh']),
            $this->m('no_kks', 'profil_standar', 'Nomor KKS', 'No. KKS', 'string(40)', false, false, 'max:40', 'trim_id', 'F-PD Kesejahteraan & EMIS', ['nomor kks', 'no kks']),
            $this->m('layak_pip', 'profil_standar', 'Layak PIP (usulan dari sekolah)', 'Status PIP', 'bool', false, false, 'bool', 'bool_nullable', 'F-PD & EMIS PIP', ['layak pip', 'layak pip usulan dari sekolah', 'status pip']),
            $this->m('alasan_pip', 'profil_standar', 'Alasan Layak PIP', null, 'string(120)', false, false, 'max:120', 'trim_spaces', 'Dapodik-only', ['alasan layak pip']),
            $this->m('alasan_tolak_pip', 'profil_standar', 'Alasan Menolak PIP', null, 'string(120)', false, false, 'max:120', 'trim_spaces', 'Dapodik-only (F-PD #26)', ['alasan menolak pip', 'alasan tolak pip']),

            // === DATA AYAH KANDUNG ===
            $this->m('nama_ayah', 'master_siswa', 'Nama Ayah Kandung', 'Nama Ayah', 'string(150)', true, true, 'max:150', 'trim_spaces', 'F-PD #27 & EMIS (tanpa gelar)', ['nama ayah', 'nama ayah kandung', 'nama bapak']),
            $this->m('nik_ayah', 'profil_standar', 'NIK Ayah', 'NIK Ayah', 'string(16)', false, true, 'digits:16', 'digits_only', 'F-PD #28 & EMIS', ['nik ayah', 'no ktp ayah']),
            $this->m('tgl_lahir_ayah', 'master_siswa', 'Tahun Lahir Ayah', 'Tanggal/Tahun Lahir Ayah', 'string(50)', false, false, 'year_or_date', 'trim_spaces', 'Dapodik 4 digit tahun; EMIS menerima tanggal/tahun', ['tahun lahir ayah', 'tgl lahir ayah', 'tanggal lahir ayah', 'tanggal/tahun lahir ayah']),
            $this->m('pendidikan_ayah', 'master_siswa', 'Pendidikan Ayah', 'Pendidikan Terakhir Ayah', 'string(50)', false, false, 'codebook:pendidikan', 'trim_spaces', 'F-PD #30 & EMIS', ['pendidikan ayah', 'pendidikan terakhir ayah']),
            $this->m('pekerjaan_ayah', 'master_siswa', 'Pekerjaan Ayah', 'Pekerjaan Utama Ayah', 'string(100)', false, false, 'codebook:pekerjaan', 'trim_spaces', 'F-PD #31 & EMIS', ['pekerjaan ayah', 'pekerjaan utama ayah']),
            $this->m('penghasilan_ayah', 'buku_induk', 'Penghasilan Bulanan Ayah', 'Penghasilan Ayah', 'string(50)', false, false, 'codebook:penghasilan', 'trim_spaces', 'F-PD #32 & EMIS', ['penghasilan ayah', 'penghasilan bulanan ayah']),
            $this->m('kebutuhan_khusus_ayah', 'profil_standar', 'Berkebutuhan Khusus Ayah', null, 'string(120)', false, false, 'max:120', 'trim_spaces', 'Dapodik-only (F-PD #33)', ['berkebutuhan khusus ayah', 'kebutuhan khusus ayah']),
            $this->m('hidup_meninggal_ayah', 'buku_induk', null, 'Status Ayah (Hidup/Meninggal)', 'string(50)', false, false, 'max:50', 'trim_spaces', 'EMIS eksplisit; di Dapodik dicatat di pekerjaan', ['status ayah', 'status ayah hidup meninggal', 'hidup meninggal ayah']),
            $this->m('nohp_ayah', 'master_siswa', null, 'No. HP Ayah', 'string(20)', false, false, 'phone', 'phone_norm', 'EMIS & NOS internal', ['no hp ayah', 'nohp ayah', 'nomor hp ayah', 'hp ayah']),

            // === DATA IBU KANDUNG ===
            $this->m('nama_ibu', 'master_siswa', 'Nama Ibu Kandung', 'Nama Ibu Kandung', 'string(150)', true, true, 'required|max:150', 'trim_spaces', 'Wajib vervalpd & EMIS (F-PD #34)', ['nama ibu', 'nama ibu kandung']),
            $this->m('nik_ibu', 'profil_standar', 'NIK Ibu', 'NIK Ibu', 'string(16)', false, true, 'digits:16', 'digits_only', 'F-PD #35 & EMIS', ['nik ibu', 'no ktp ibu']),
            $this->m('tgl_lahir_ibu', 'master_siswa', 'Tahun Lahir Ibu', 'Tanggal/Tahun Lahir Ibu', 'string(50)', false, false, 'year_or_date', 'trim_spaces', 'Dapodik 4 digit tahun; EMIS tanggal/tahun', ['tahun lahir ibu', 'tgl lahir ibu', 'tanggal lahir ibu', 'tanggal/tahun lahir ibu']),
            $this->m('pendidikan_ibu', 'master_siswa', 'Pendidikan Ibu', 'Pendidikan Terakhir Ibu', 'string(50)', false, false, 'codebook:pendidikan', 'trim_spaces', 'F-PD #37 & EMIS', ['pendidikan ibu', 'pendidikan terakhir ibu']),
            $this->m('pekerjaan_ibu', 'master_siswa', 'Pekerjaan Ibu', 'Pekerjaan Utama Ibu', 'string(100)', false, false, 'codebook:pekerjaan', 'trim_spaces', 'F-PD #38 & EMIS', ['pekerjaan ibu', 'pekerjaan utama ibu']),
            $this->m('penghasilan_ibu', 'buku_induk', 'Penghasilan Bulanan Ibu', 'Penghasilan Ibu', 'string(50)', false, false, 'codebook:penghasilan', 'trim_spaces', 'F-PD #39 & EMIS', ['penghasilan ibu', 'penghasilan bulanan ibu']),
            $this->m('kebutuhan_khusus_ibu', 'profil_standar', 'Berkebutuhan Khusus Ibu', null, 'string(120)', false, false, 'max:120', 'trim_spaces', 'Dapodik-only (F-PD #40)', ['berkebutuhan khusus ibu', 'kebutuhan khusus ibu']),
            $this->m('hidup_meninggal_ibu', 'buku_induk', null, 'Status Ibu (Hidup/Meninggal)', 'string(50)', false, false, 'max:50', 'trim_spaces', 'EMIS eksplisit; di Dapodik dicatat di pekerjaan', ['status ibu', 'status ibu hidup meninggal', 'hidup meninggal ibu']),
            $this->m('nohp_ibu', 'master_siswa', null, 'No. HP Ibu', 'string(20)', false, false, 'phone', 'phone_norm', 'EMIS & NOS internal', ['no hp ibu', 'nohp ibu', 'nomor hp ibu', 'hp ibu']),
            $this->m('penghasilan_ortu_gabungan', 'profil_standar', null, 'Rata-rata Penghasilan Orang Tua', 'string(60)', false, false, 'max:60', 'trim_spaces', 'EMIS 4.0 specific', ['rata rata penghasilan orang tua', 'penghasilan orang tua', 'penghasilan ortu gabungan']),

            // === DATA WALI ===
            $this->m('nama_wali', 'master_siswa', 'Nama Wali', 'Nama Wali', 'string(150)', false, false, 'max:150', 'trim_spaces', 'Opsional jika tinggal bersama wali (F-PD #41)', ['nama wali']),
            $this->m('nik_wali', 'profil_standar', 'NIK Wali', 'NIK Wali', 'string(16)', false, false, 'digits:16', 'digits_only', 'F-PD #42 & EMIS', ['nik wali']),
            $this->m('tgl_lahir_wali', 'master_siswa', 'Tahun Lahir Wali', 'Tanggal/Tahun Lahir Wali', 'string(50)', false, false, 'year_or_date', 'trim_spaces', 'F-PD #43 & EMIS', ['tahun lahir wali', 'tgl lahir wali', 'tanggal lahir wali']),
            $this->m('pendidikan_wali', 'master_siswa', 'Pendidikan Wali', 'Pendidikan Wali', 'string(50)', false, false, 'codebook:pendidikan', 'trim_spaces', 'F-PD #44 & EMIS', ['pendidikan wali']),
            $this->m('pekerjaan_wali', 'master_siswa', 'Pekerjaan Wali', 'Pekerjaan Wali', 'string(100)', false, false, 'codebook:pekerjaan', 'trim_spaces', 'F-PD #45 & EMIS', ['pekerjaan wali']),
            $this->m('penghasilan_wali', 'buku_induk', 'Penghasilan Bulanan Wali', 'Penghasilan Wali', 'string(50)', false, false, 'codebook:penghasilan', 'trim_spaces', 'F-PD #46 & EMIS', ['penghasilan wali', 'penghasilan bulanan wali']),
            $this->m('nohp_wali', 'master_siswa', null, 'No. HP Wali', 'string(20)', false, false, 'phone', 'phone_norm', 'EMIS & NOS internal', ['no hp wali', 'nohp wali', 'nomor hp wali', 'hp wali']),

            // === DATA PERIODIK ===
            $this->m('tinggi_badan', 'profil_standar', 'Tinggi Badan (cm)', 'Tinggi Badan (cm)', 'int', false, false, 'int:30..250', 'int_nullable', 'F-PD Data Periodik #1', ['tinggi badan', 'tinggi badan cm']),
            $this->m('berat_badan', 'profil_standar', 'Berat Badan (kg)', 'Berat Badan (kg)', 'int', false, false, 'int:5..200', 'int_nullable', 'F-PD Data Periodik #2', ['berat badan', 'berat badan kg']),
            $this->m('lingkar_kepala', 'profil_standar', 'Lingkar Kepala (cm)', null, 'int', false, false, 'int:20..80', 'int_nullable', 'Dapodik-only (F-PD Data Periodik #3)', ['lingkar kepala', 'lingkar kepala cm']),
            $this->m('jarak_km', 'profil_standar', 'Jarak Rumah ke Sekolah (km)', 'Jarak Tempat Tinggal (km)', 'decimal(6,2)', false, false, 'decimal:0..200', 'decimal_nullable', 'F-PD Data Periodik #4-5 & EMIS', ['jarak rumah ke sekolah', 'jarak rumah ke sekolah km', 'jarak tempat tinggal', 'jarak tempat tinggal km', 'jarak']),
            $this->m('waktu_tempuh_jam', 'profil_standar', 'Waktu Tempuh (Jam)', null, 'int', false, false, 'int:0..24', 'int_nullable', 'F-PD Data Periodik #6', ['waktu tempuh jam']),
            $this->m('waktu_tempuh_menit', 'profil_standar', 'Waktu Tempuh (Menit)', 'Waktu Tempuh (Menit)', 'int', false, false, 'int:0..600', 'int_nullable', 'F-PD Data Periodik #6 & EMIS', ['waktu tempuh menit', 'waktu tempuh']),

            // === REGISTRASI & SEKOLAH ASAL ===
            $this->m('rombel', 'kelas_siswa', 'Rombel Saat Ini', 'Rombel / Kelas', 'string(50)', false, false, 'max:50', 'trim_spaces', 'Diambil dari kelas_siswa aktif saat export', ['rombel saat ini', 'rombel', 'kelas', 'nama rombel', 'nama kelas', 'rombel / kelas']),
            $this->m('jenis_pendaftaran', 'profil_standar', 'Jenis Pendaftaran', 'Status Siswa Masuk', 'string(30)', false, false, 'codebook:jenis_pendaftaran', 'trim_spaces', 'F-PD Registrasi #2 & EMIS', ['jenis pendaftaran', 'status siswa masuk']),
            $this->m('tanggal_masuk_sekolah', 'profil_standar', 'Tanggal Masuk Sekolah', 'Tanggal Masuk', 'date', false, false, 'date:Y-m-d', 'date_iso', 'F-PD Registrasi #4 & EMIS', ['tanggal masuk sekolah', 'tanggal masuk', 'tgl masuk']),
            $this->m('sekolah_asal', 'master_siswa', 'Sekolah Asal', 'Nama Sekolah Asal', 'string(100)', false, false, 'max:100', 'trim_spaces', 'F-PD Registrasi #5 & EMIS', ['sekolah asal', 'nama sekolah asal']),
            $this->m('npsn_sekolah_asal', 'profil_standar', 'NPSN Sekolah Asal', 'NPSN Sekolah Asal', 'string(16)', false, false, 'digits:8', 'digits_only', 'Wajib di EMIS 4.0 jika sekolah asal dalam negeri', ['npsn sekolah asal', 'npsn asal']),
            $this->m('jenis_sekolah_asal', 'profil_standar', null, 'Jenis Sekolah Asal', 'string(40)', false, false, 'max:40', 'trim_spaces', 'EMIS-only (RA/TK/MI/SD/MTs/SMP)', ['jenis sekolah asal']),
            $this->m('status_sekolah_asal', 'profil_standar', null, 'Status Sekolah Asal', 'string(20)', false, false, 'in:Negeri,Swasta', 'trim_spaces', 'EMIS-only (Negeri/Swasta)', ['status sekolah asal']),
            $this->m('no_peserta_un', 'profil_standar', 'No Peserta Ujian Nasional', 'No. Peserta UN', 'string(30)', false, false, 'max:30', 'trim_spaces', 'F-PD Registrasi #6 (20 digit)', ['no peserta ujian nasional', 'nomor peserta un', 'no peserta un']),
            $this->m('no_ijazah_sebelumnya', 'buku_induk', 'No Seri Ijazah', 'No. Seri Ijazah Sebelumnya', 'string(50)', false, false, 'max:50', 'trim_spaces', 'F-PD Registrasi #7 & EMIS', ['no seri ijazah', 'no seri ijazah sebelumnya', 'no ijazah sebelumnya']),
            $this->m('no_skhun', 'profil_standar', 'SKHUN', 'No. SKHUN', 'string(40)', false, false, 'max:40', 'trim_spaces', 'F-PD Registrasi #8', ['skhun', 'no skhun', 'no seri skhun']),
            $this->m('kompetensi_keahlian', 'profil_standar', 'Kompetensi Keahlian', 'Jurusan / Peminatan', 'string(120)', false, false, 'max:120', 'trim_spaces', 'F-PD Registrasi #1 (SMK/MAK/MA)', ['kompetensi keahlian', 'jurusan', 'jurusan peminatan']),
            $this->m('alasan_keluar', 'profil_standar', 'Keluar Karena', 'Alasan Mutasi Keluar', 'string(40)', false, false, 'codebook:alasan_keluar', 'trim_spaces', 'F-PD Pendaftaran Keluar #1 & EMIS', ['keluar karena', 'alasan keluar', 'alasan mutasi keluar']),
            $this->m('tanggal_keluar', 'profil_standar', 'Tanggal Keluar', 'Tanggal Mutasi Keluar', 'date', false, false, 'date:Y-m-d', 'date_iso', 'F-PD Pendaftaran Keluar #2 & EMIS', ['tanggal keluar', 'tanggal mutasi keluar']),
        ];
    }

    protected function m(
        string $nosField,
        string $nosTable,
        ?string $dapodikField,
        ?string $emisField,
        string $type,
        bool $reqDapodik,
        bool $reqEmis,
        string $validation,
        string $transform,
        string $unmatched,
        array $aliases
    ): array {
        return [
            'nos_field' => $nosField,
            'nos_table' => $nosTable,
            'dapodik_field' => $dapodikField,
            'emis_field' => $emisField,
            'data_type' => $type,
            'required_dapodik' => $reqDapodik,
            'required_emis' => $reqEmis,
            'validation' => $validation,
            'transform' => $transform,
            'unmatched_handling' => $unmatched,
            'aliases' => $aliases,
        ];
    }

    /**
     * Return alias map for Master_smart_import_service (siswa).
     * @return array<string, string[]>
     */
    public function studentImportAliases(): array
    {
        $out = [];
        foreach ($this->matrix() as $row) {
            $out[$row['nos_field']] = $row['aliases'];
        }
        return $out;
    }

    /**
     * List of fields stored in `master_siswa_profil_standar`.
     */
    public function profilStandarFields(): array
    {
        $fields = [];
        foreach ($this->matrix() as $row) {
            if ($row['nos_table'] === 'profil_standar') {
                $fields[] = $row['nos_field'];
            }
        }
        return array_values(array_unique(array_merge($fields, ['jarak_kategori', 'pernah_paud', 'pernah_tk_ra', 'keterangan_keluar'])));
    }

    /**
     * List of fields stored in `buku_induk` from the standards matrix.
     */
    public function bukuIndukStandardFields(): array
    {
        $fields = [];
        foreach ($this->matrix() as $row) {
            if ($row['nos_table'] === 'buku_induk') {
                $fields[] = $row['nos_field'];
            }
        }
        return array_values(array_unique($fields));
    }

    /**
     * Export headers and field order for a given standard (`dapodik` | `emis` | `nos`).
     * @return array{headers:string[], fields:string[]}
     */
    public function exportColumns(string $standard): array
    {
        $standard = strtolower(trim($standard));
        if (!in_array($standard, ['dapodik', 'emis'], true)) {
            $nosFields = [
                'nisn', 'nis', 'nama', 'jenis_kelamin', 'username', 'kelas_awal', 'tahun_masuk',
                'tempat_lahir', 'tanggal_lahir', 'agama', 'hp', 'email', 'alamat', 'rt', 'rw',
                'kelurahan', 'kecamatan', 'kabupaten', 'provinsi', 'kode_pos',
                'nama_ayah', 'nohp_ayah', 'nama_ibu', 'nohp_ibu', 'nama_wali', 'nohp_wali',
                'nik', 'warga_negara',
            ];
            return ['headers' => $nosFields, 'fields' => $nosFields];
        }

        $key = $standard === 'dapodik' ? 'dapodik_field' : 'emis_field';
        $headers = [];
        $fields = [];
        foreach ($this->matrix() as $row) {
            if ($row[$key] !== null) {
                $headers[] = $row[$key];
                $fields[] = $row['nos_field'];
            }
        }
        return ['headers' => $headers, 'fields' => $fields];
    }

    /**
     * Transform a merged student row (`master_siswa` + `buku_induk` + `master_siswa_profil_standar` + `rombel`)
     * into ordered export cell values for `dapodik`, `emis`, or `nos`.
     */
    public function formatExportRow(array $merged, string $standard): array
    {
        $spec = $this->exportColumns($standard);
        $line = [];
        foreach ($spec['fields'] as $field) {
            $val = $merged[$field] ?? '';
            if ($field === 'nisn') {
                $rawNisn = trim((string)$val);
                $isSynthetic = ($rawNisn === '' || preg_match('/^(TMP|09\d{8}$)/i', $rawNisn) === 1);
                $isUnverifiedNonStd = (isset($merged['identity_verified']) && (int)$merged['identity_verified'] === 0 && !preg_match('/^\d{10}$/', $rawNisn));
                $val = ($isSynthetic || $isUnverifiedNonStd) ? '' : $rawNisn;
            } elseif (in_array($field, ['kip_status', 'kip_terima_fisik', 'penerima_kps_pkh', 'layak_pip'], true)) {
                $val = ($val === '' || $val === null) ? '' : ((int)$val === 1 ? 'Ya' : 'Tidak');
            } elseif ($field === 'warga_negara' && in_array($standard, ['dapodik', 'emis'], true)) {
                $lower = strtolower(trim((string)$val));
                $val = ($lower === '' || $lower === 'indonesia' || $lower === 'wni') ? 'WNI' : 'WNA';
            } elseif ($field === 'jenis_kelamin' && $standard === 'dapodik') {
                $val = strtoupper((string)$val);
            } elseif (in_array($field, ['tgl_lahir_ayah', 'tgl_lahir_ibu', 'tgl_lahir_wali'], true) && $standard === 'dapodik') {
                // Dapodik F-PD expects 4-digit birth year
                if (preg_match('/^(\d{4})/', (string)$val, $m)) {
                    $val = $m[1];
                }
            }
            $str = (string)$val;
            if (preg_match('/^[=+\-@]/', $str)) {
                $str = "'" . $str;
            }
            $line[] = $str;
        }
        return $line;
    }

    /**
     * Build a realistic example row for template download (`dapodik` | `emis` | `nos`).
     */
    public function templateExampleRow(string $standard): array
    {
        $sample = [
            'nama' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L', 'nisn' => '0012345678', 'nis' => '2026001',
            'nik' => '3201011205120001', 'no_kk' => '3201010101080001', 'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2012-05-12', 'no_akta_lahir' => '3201-LU-15052012-0001', 'agama' => 'Islam',
            'warga_negara' => 'WNI', 'kewarganegaraan_negara' => '', 'kebutuhan_khusus' => 'Tidak',
            'anak_ke' => '1', 'jml_saudara_kandung' => '2', 'hobi' => 'Membaca', 'cita_cita' => 'Dokter',
            'yang_membiayai' => 'Orang Tua', 'alamat' => 'Jl. Merdeka No. 10', 'rt' => '001', 'rw' => '002',
            'dusun' => 'Cempaka', 'kelurahan' => 'Sukamaju', 'kecamatan' => 'Cibeunying',
            'kabupaten' => 'Kota Bandung', 'provinsi' => 'Jawa Barat', 'kode_pos' => '40123',
            'lintang' => '-6.914744', 'bujur' => '107.609810', 'jenis_tinggal' => 'Bersama orang tua',
            'moda_transportasi' => 'Jalan kaki', 'telepon_rumah' => '', 'hp' => '081234567890',
            'email' => 'siswa@example.com', 'kip_status' => 0, 'kip_terima_fisik' => 0, 'no_kip' => '',
            'nama_kip' => '', 'penerima_kps_pkh' => 0, 'no_kps_pkh' => '', 'no_kks' => '', 'layak_pip' => 0,
            'alasan_pip' => '', 'alasan_tolak_pip' => '', 'nama_ayah' => 'Budi Santoso',
            'nik_ayah' => '3201010101800001', 'tgl_lahir_ayah' => '1980', 'pendidikan_ayah' => 'D4/S1',
            'pekerjaan_ayah' => 'Karyawan Swasta', 'penghasilan_ayah' => 'Rp. 2.000.000 - Rp. 4.999.999',
            'kebutuhan_khusus_ayah' => 'Tidak', 'hidup_meninggal_ayah' => 'Masih Hidup', 'nohp_ayah' => '081234567891',
            'nama_ibu' => 'Siti Aminah', 'nik_ibu' => '3201014102820002', 'tgl_lahir_ibu' => '1982',
            'pendidikan_ibu' => 'SMA Sederajat', 'pekerjaan_ibu' => 'Tidak bekerja',
            'penghasilan_ibu' => 'Tidak Berpenghasilan', 'kebutuhan_khusus_ibu' => 'Tidak',
            'hidup_meninggal_ibu' => 'Masih Hidup', 'nohp_ibu' => '081234567892',
            'penghasilan_ortu_gabungan' => 'Rp. 2.000.000 - Rp. 4.999.999',
            'nama_wali' => '', 'nik_wali' => '', 'tgl_lahir_wali' => '', 'pendidikan_wali' => '',
            'pekerjaan_wali' => '', 'penghasilan_wali' => '', 'nohp_wali' => '',
            'tinggi_badan' => '145', 'berat_badan' => '38', 'lingkar_kepala' => '52', 'jarak_km' => '1.5',
            'waktu_tempuh_jam' => '0', 'waktu_tempuh_menit' => '15', 'rombel' => 'VII-A',
            'jenis_pendaftaran' => 'Siswa Baru', 'tanggal_masuk_sekolah' => '2026-07-13',
            'sekolah_asal' => 'MI Al-Hidayah', 'npsn_sekolah_asal' => '60701234',
            'jenis_sekolah_asal' => 'MI', 'status_sekolah_asal' => 'Swasta',
            'no_peserta_un' => '', 'no_ijazah_sebelumnya' => '', 'no_skhun' => '',
            'kompetensi_keahlian' => '', 'alasan_keluar' => '', 'tanggal_keluar' => '',
            'username' => '2026001', 'kelas_awal' => '7', 'tahun_masuk' => '2026/2027',
        ];
        return $this->formatExportRow($sample, $standard);
    }

    /**
     * Validate a normalized student payload against standard-specific format rules (non-blocking warnings + hard errors).
     * @return array{errors:array<string,string[]>, warnings:array<string,string[]>}
     */
    public function validateStandardValues(array $values, string $source = 'nos'): array
    {
        $errors = [];
        $warnings = [];

        $nik = preg_replace('/\D/', '', (string)($values['nik'] ?? ''));
        if ($nik !== '' && strlen($nik) !== 16) {
            $warnings['nik'][] = 'NIK idealnya 16 digit sesuai Dukcapil (terbaca ' . strlen($nik) . ' digit).';
        }
        foreach (['no_kk' => 'No. KK', 'nik_ayah' => 'NIK Ayah', 'nik_ibu' => 'NIK Ibu', 'nik_wali' => 'NIK Wali'] as $field => $label) {
            $val = preg_replace('/\D/', '', (string)($values[$field] ?? ''));
            if ($val !== '' && strlen($val) !== 16) {
                $warnings[$field][] = "{$label} idealnya 16 digit sesuai Dukcapil (terbaca " . strlen($val) . " digit).";
            }
        }
        $npsn = preg_replace('/\D/', '', (string)($values['npsn_sekolah_asal'] ?? ''));
        if ($npsn !== '' && strlen($npsn) !== 8) {
            $warnings['npsn_sekolah_asal'][] = 'NPSN sekolah asal standar adalah 8 digit angka.';
        }
        foreach (['lintang' => [-90, 90, 'Lintang'], 'bujur' => [-180, 180, 'Bujur']] as $field => [$min, $max, $label]) {
            $raw = trim((string)($values[$field] ?? ''));
            if ($raw !== '' && (!is_numeric($raw) || (float)$raw < $min || (float)$raw > $max)) {
                $errors[$field][] = "{$label} harus berupa koordinat numerik antara {$min} dan {$max}.";
            }
        }
        foreach (['tinggi_badan' => [30, 250, 'Tinggi badan'], 'berat_badan' => [5, 250, 'Berat badan'], 'lingkar_kepala' => [20, 90, 'Lingkar kepala']] as $field => [$min, $max, $label]) {
            $raw = trim((string)($values[$field] ?? ''));
            if ($raw !== '' && (!is_numeric($raw) || (int)$raw < $min || (int)$raw > $max)) {
                $warnings[$field][] = "{$label} di luar rentang wajar ({$min}-{$max}).";
            }
        }
        foreach (['tanggal_masuk_sekolah', 'tanggal_keluar'] as $dateField) {
            $raw = trim((string)($values[$dateField] ?? ''));
            if ($raw !== '') {
                $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
                if (!$dt || $dt->format('Y-m-d') !== $raw) {
                    $errors[$dateField][] = 'Format tanggal harus YYYY-MM-DD.';
                }
            }
        }

        return ['errors' => $errors, 'warnings' => $warnings];
    }

    /**
     * Extract clean `master_siswa_profil_standar` payload from input array (handles booleans, numerics, unmapped extras).
     */
    public function extractProfilStandarPayload(array $in, array $unmappedExtras = [], ?string $source = null): array
    {
        $boolFields = ['kip_status', 'kip_terima_fisik', 'penerima_kps_pkh', 'layak_pip', 'pernah_paud', 'pernah_tk_ra'];
        $intFields = ['tinggi_badan', 'berat_badan', 'lingkar_kepala', 'waktu_tempuh_jam', 'waktu_tempuh_menit'];
        $decFields = ['lintang', 'bujur', 'jarak_km'];
        $digitFields = ['no_kk', 'nik_ayah', 'nik_ibu', 'nik_wali', 'npsn_sekolah_asal'];

        $payload = [];
        foreach ($this->profilStandarFields() as $field) {
            if (!array_key_exists($field, $in)) continue;
            $raw = is_string($in[$field]) ? trim($in[$field]) : $in[$field];
            if ($raw === '' || $raw === null) {
                $payload[$field] = null;
                continue;
            }
            if (in_array($field, $boolFields, true)) {
                $lower = strtolower((string)$raw);
                if (in_array($lower, ['1', 'true', 'ya', 'yes', 'y'], true)) $payload[$field] = 1;
                elseif (in_array($lower, ['0', 'false', 'tidak', 'no', 'n'], true)) $payload[$field] = 0;
                else $payload[$field] = null;
            } elseif (in_array($field, $intFields, true)) {
                $payload[$field] = is_numeric($raw) ? max(0, (int)$raw) : null;
            } elseif (in_array($field, $decFields, true)) {
                $norm = str_replace(',', '.', (string)$raw);
                $payload[$field] = is_numeric($norm) ? round((float)$norm, 7) : null;
            } elseif (in_array($field, $digitFields, true)) {
                $payload[$field] = preg_replace('/\D/', '', (string)$raw) ?: null;
            } else {
                $payload[$field] = (string)$raw;
            }
        }

        if ($source !== null && $source !== '') {
            $payload['standard_source'] = substr($source, 0, 20);
        }
        if (!empty($unmappedExtras)) {
            $payload['extra_attributes_json'] = json_encode($unmappedExtras, JSON_UNESCAPED_UNICODE);
        }
        return $payload;
    }

    /**
     * Extract standard `buku_induk` fields present in an import/save payload.
     */
    public function extractBukuIndukPayload(array $in): array
    {
        $payload = [];
        foreach ($this->bukuIndukStandardFields() as $field) {
            if (!array_key_exists($field, $in)) continue;
            $val = trim((string)$in[$field]);
            if ($val === '') continue;
            if ($field === 'jml_saudara_kandung') {
                $payload[$field] = max(0, (int)$val);
            } else {
                $payload[$field] = $val;
            }
        }
        return $payload;
    }

    /**
     * Upsert `master_siswa_profil_standar` safely (no-op if table not migrated yet).
     */
    public function upsertProfilStandar($db, int $studentId, array $payload): void
    {
        if (empty($payload) || !$db->table_exists('master_siswa_profil_standar')) {
            return;
        }
        $existing = $db->get_where('master_siswa_profil_standar', ['id_siswa' => $studentId])->row();
        if ($existing) {
            // Merge extra_attributes_json instead of overwriting previous standard extras
            if (!empty($payload['extra_attributes_json']) && !empty($existing->extra_attributes_json)) {
                $prev = json_decode((string)$existing->extra_attributes_json, true) ?: [];
                $next = json_decode((string)$payload['extra_attributes_json'], true) ?: [];
                $payload['extra_attributes_json'] = json_encode(array_merge($prev, $next), JSON_UNESCAPED_UNICODE);
            }
            $db->where('id_siswa', $studentId)->update('master_siswa_profil_standar', $payload);
        } else {
            $payload['id_siswa'] = $studentId;
            $db->insert('master_siswa_profil_standar', $payload);
        }
    }
}
