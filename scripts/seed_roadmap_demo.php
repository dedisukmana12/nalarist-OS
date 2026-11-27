<?php
/**
 * NOS (Nalarist Operating System) — Seeder Data Demo Roadmap Tahap 1–3
 * Mengisi data demo realistis & idempoten untuk 9 modul baru:
 *   1. Rapor Kurikulum Merdeka & P5/P5RA (rm_*)
 *   2. Tata Usaha & Persuratan Digital (tu_*)
 *   3. Presensi & Manajemen SDM/GTK (sdm_*)
 *   4. Keuangan Institusi: RKAS/BOS/BKU & Payroll (keu_rkas_*, keu_bku_*, keu_payroll_*)
 *   5. Executive Dashboard & EWS (ews_*)
 *   6. Diagnostik, Remedial & Pengayaan (ib_*)
 *   7. Tahfidz & Pembiasaan Karakter (thf_*)
 *   8. UKS Rekam Medis & POS Kantin Cashless (uks_*, pos_kantin_*, keu_saldo_deposit)
 *   9. Repositori Akreditasi BAN-PDM & PBD (akr_*)
 *
 * Cara pakai: php scripts/seed_roadmap_demo.php [nama_db_opsional]
 */

if (PHP_SAPI !== 'cli') {
    exit("Script ini hanya dapat dijalankan melalui CLI.\n");
}

set_time_limit(180);
$rootDir = dirname(__DIR__);

// Baca konfigurasi database dari .env atau application/config/database.php
$env = [];
if (is_file($rootDir . '/.env')) {
    foreach (file($rootDir . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

$dbHost = $env['NOS_DB_HOST'] ?? $env['DB_HOST'] ?? 'localhost';
$dbUser = $env['NOS_DB_USER'] ?? $env['DB_USER'] ?? $env['DB_USERNAME'] ?? 'nos_app';
$dbPass = $env['NOS_DB_PASS'] ?? $env['DB_PASS'] ?? $env['DB_PASSWORD'] ?? '';
$dbName = $argv[1] ?? ($env['NOS_DEFAULT_DB'] ?? $env['DB_NAME'] ?? $env['DB_DATABASE'] ?? 'nos_staging');

if ($dbName === '' && is_file($rootDir . '/application/config/database.php')) {
    $cfgText = file_get_contents($rootDir . '/application/config/database.php');
    if (preg_match("/'hostname'\s*=>\s*'([^']+)'/", $cfgText, $m)) $dbHost = $m[1];
    if (preg_match("/'username'\s*=>\s*'([^']+)'/", $cfgText, $m)) $dbUser = $m[1];
    if (preg_match("/'password'\s*=>\s*'([^']*)'/", $cfgText, $m)) $dbPass = $m[1];
    if (preg_match("/'database'\s*=>\s*'([^']+)'/", $cfgText, $m)) $dbName = $m[1];
}

try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
    ]);
} catch (Exception $e) {
    fwrite(STDERR, "Gagal koneksi database ({$dbName}): " . $e->getMessage() . "\n");
    exit(1);
}

echo "=== NOS (Nalarist Operating System) — SEEDER DEMO ROADMAP TAHAP 1-3 ===\n";
echo "Database aktif: {$dbName}\n";

// Pastikan semua tabel terbentuk dengan memanggil DDL dari setiap model
$modelFiles = [
    'Rapormerdeka_model.php',
    'Persuratan_model.php',
    'Sdmgtk_model.php',
    'Keuanganinstitusi_model.php',
    'Eksekutif_model.php',
    'Intervensibelajar_model.php',
    'Tahfidz_model.php',
    'Layananpenunjang_model.php',
    'Akreditasi_model.php',
];

foreach ($modelFiles as $mf) {
    $src = file_get_contents($rootDir . '/application/models/' . $mf);
    if (preg_match_all('/CREATE TABLE IF NOT EXISTS.*?ENGINE=InnoDB DEFAULT CHARSET=utf8mb4/s', $src, $matches)) {
        foreach ($matches[0] as $ddl) {
            $pdo->exec($ddl);
        }
    }
}
echo "[OK] Seluruh skema tabel Roadmap Tahap 1-3 dipastikan tersedia.\n";

// Ambil konteks TP, Semester, Kelas, Siswa, Guru, Mapel
$tp = $pdo->query("SELECT * FROM master_tp WHERE active = 1 LIMIT 1")->fetch();
$smt = $pdo->query("SELECT * FROM master_smt WHERE active = 1 LIMIT 1")->fetch();
$idTp = $tp ? (int)$tp->id_tp : 1;
$idSmt = $smt ? (int)$smt->id_smt : 1;
$tahunNow = (int)date('Y');
$bulanNow = date('Y-m');
$today = date('Y-m-d');

$kelasList = $pdo->query("SELECT DISTINCT k.id_kelas, k.nama_kelas, k.level_id
    FROM master_kelas k
    JOIN kelas_siswa ks ON ks.id_kelas = k.id_kelas
    WHERE ks.id_tp = {$idTp} AND ks.id_smt = {$idSmt}
    ORDER BY k.nama_kelas ASC LIMIT 5")->fetchAll();
if (empty($kelasList)) {
    $kelasList = $pdo->query("SELECT id_kelas, nama_kelas, level_id FROM master_kelas ORDER BY id_kelas ASC LIMIT 3")->fetchAll();
}

$idKelasUtama = !empty($kelasList) ? (int)$kelasList[0]->id_kelas : 1;
$tingkatUtama = !empty($kelasList) ? (string)($kelasList[0]->level_id ?: '10') : '10';

$siswaList = $pdo->query("SELECT s.id_siswa, s.nama, s.nis, ks.id_kelas
    FROM master_siswa s
    JOIN kelas_siswa ks ON ks.id_siswa = s.id_siswa
    WHERE ks.id_tp = {$idTp} AND ks.id_smt = {$idSmt} AND ks.id_kelas = {$idKelasUtama}
    ORDER BY s.nama ASC LIMIT 12")->fetchAll();
if (empty($siswaList)) {
    $siswaList = $pdo->query("SELECT id_siswa, nama, nis, {$idKelasUtama} AS id_kelas FROM master_siswa ORDER BY id_siswa ASC LIMIT 12")->fetchAll();
}

$guruList = $pdo->query("SELECT id_guru, nama_guru, nip, no_hp, email FROM master_guru ORDER BY id_guru ASC LIMIT 15")->fetchAll();
$mapelList = $pdo->query("SELECT id_mapel, nama_mapel FROM master_mapel WHERE status = '1' ORDER BY id_mapel ASC LIMIT 5")->fetchAll();

if (empty($siswaList) || empty($guruList) || empty($mapelList)) {
    echo "[SKIP] Data master (siswa/guru/mapel) masih kosong. Jalankan seed_all_demo_data.php terlebih dahulu.\n";
    exit(0);
}

$guru1 = (int)$guruList[0]->id_guru;
$guru2 = isset($guruList[1]) ? (int)$guruList[1]->id_guru : $guru1;

// -------------------------------------------------------------------------
// 1. RAPOR KURIKULUM MERDEKA & P5/P5RA
// -------------------------------------------------------------------------
if ((int)$pdo->query("SELECT COUNT(*) FROM rm_tp WHERE id_tp = {$idTp} AND id_smt = {$idSmt}")->fetchColumn() === 0) {
    $stmtTp = $pdo->prepare("INSERT INTO rm_tp (id_tp, id_smt, id_mapel, tingkat, fase, kode_tp, deskripsi_tp, kktp_nilai, kktp_deskripsi, urutan, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,1)");
    $tpTemplates = [
        ['TP-1', 'Memahami konsep dasar dan menerapkan kaidah materi secara sistematis dalam pemecahan masalah'],
        ['TP-2', 'Menganalisis studi kasus kontekstual serta menyajikan laporan hasil telaah secara kritis'],
        ['TP-3', 'Merancang karya kolaboratif berbasis proyek yang mencerminkan kemandirian dan kreativitas'],
    ];
    foreach (array_slice($mapelList, 0, 3) as $mp) {
        foreach ($tpTemplates as $idx => $tpl) {
            $stmtTp->execute([$idTp, $idSmt, (int)$mp->id_mapel, $tingkatUtama, 'E', $tpl[0], $tpl[1] . ' (' . $mp->nama_mapel . ')', 75, 'Minimal mencapai kriteria Cakap (75)', $idx + 1]);
        }
    }

    // Nilai TP & Nilai Akhir untuk mapel pertama
    $firstMapelId = (int)$mapelList[0]->id_mapel;
    $rmTps = $pdo->query("SELECT * FROM rm_tp WHERE id_tp = {$idTp} AND id_smt = {$idSmt} AND id_mapel = {$firstMapelId}")->fetchAll();
    $stmtNilaiTp = $pdo->prepare("INSERT IGNORE INTO rm_nilai_tp (id_tp, id_smt, id_kelas, id_mapel, id_siswa, id_rm_tp, nilai_formatif, nilai_sumatif, status_kktp, updated_by) VALUES (?,?,?,?,?,?,?,?,?,1)");
    $stmtNilaiAkhir = $pdo->prepare("INSERT IGNORE INTO rm_nilai_akhir (id_tp, id_smt, id_kelas, id_mapel, id_siswa, nilai_sumatif_lingkup, nilai_sas, nilai_akhir, deskripsi_tertinggi, deskripsi_bimbingan, updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,1)");

    foreach ($siswaList as $i => $sw) {
        $base = ($i % 4 === 0) ? 68 : (78 + ($i % 15));
        $scores = [];
        foreach ($rmTps as $j => $rt) {
            $sc = min(98, max(62, $base + ($j * 3) - ($i % 3)));
            $scores[] = $sc;
            $st = $sc >= 75 ? 'tercapai' : 'perlu_bimbingan';
            $stmtNilaiTp->execute([$idTp, $idSmt, $idKelasUtama, $firstMapelId, (int)$sw->id_siswa, (int)$rt->id, $sc, $sc, $st]);
        }
        $avg = round(array_sum($scores) / max(1, count($scores)), 2);
        $sas = min(96, max(64, $base + 2));
        $akhir = round(($avg * 0.6) + ($sas * 0.4), 2);
        $dTinggi = 'Menunjukkan penguasaan yang sangat baik dalam memahami konsep dasar dan analisis kontekstual.';
        $dBimbing = $akhir < 75 ? 'Perlu bimbingan lebih lanjut dalam merancang karya kolaboratif berbasis proyek.' : 'Pertahankan konsistensi belajar dan lanjutkan ke materi pengayaan.';
        $stmtNilaiAkhir->execute([$idTp, $idSmt, $idKelasUtama, $firstMapelId, (int)$sw->id_siswa, $avg, $sas, $akhir, $dTinggi, $dBimbing]);
    }
    echo "[1/9] Rapor Kurikulum Merdeka (TP/KKTP & Nilai Otomatis) berhasil di-seed.\n";
}

if ((int)$pdo->query("SELECT COUNT(*) FROM rm_p5_projek WHERE id_tp = {$idTp} AND id_smt = {$idSmt}")->fetchColumn() === 0) {
    $dims1 = json_encode(['Beriman, Bertakwa kepada Tuhan YME & Berakhlak Mulia', 'Bergotong Royong', 'Bernalar Kritis'], JSON_UNESCAPED_UNICODE);
    $dims2 = json_encode(['Kreatif', 'Mandiri', 'P5RA: Berkeadaban (Ta\'addub) & Keteladanan (Qudwah)'], JSON_UNESCAPED_UNICODE);
    $stmtPr = $pdo->prepare("INSERT INTO rm_p5_projek (id_tp, id_smt, fase, tingkat, tema, judul_projek, deskripsi_projek, dimensi_json, koordinator_guru_id, status) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmtPr->execute([$idTp, $idSmt, 'E', $tingkatUtama, 'Gaya Hidup Berkelanjutan', 'Ekosistem Hijau & Bank Sampah Sekolah', 'Pengelolaan sampah organik menjadi kompos dan kampanye pengurangan plastik sekali pakai.', $dims1, $guru1, 'berjalan']);
    $projekId = (int)$pdo->lastInsertId();
    $stmtPr->execute([$idTp, $idSmt, 'E', $tingkatUtama, 'Kewirausahaan', 'Wirausaha Muda Produk Lokal Halal', 'Perancangan bisnis mikro siswa mulai dari riset pasar hingga pameran bazar sekolah.', $dims2, $guru2, 'perencanaan']);

    $stmtP5 = $pdo->prepare("INSERT IGNORE INTO rm_p5_nilai (id_projek, id_kelas, id_siswa, dimensi, capaian, catatan_proses, updated_by) VALUES (?,?,?,?,?,?,1)");
    $capOpts = ['BSH', 'SB', 'BSH', 'MB'];
    foreach ($siswaList as $i => $sw) {
        foreach (json_decode($dims1, true) as $dIdx => $dim) {
            $stmtP5->execute([$projekId, $idKelasUtama, (int)$sw->id_siswa, $dim, $capOpts[($i + $dIdx) % 4], 'Aktif berkolaborasi dalam kelompok dan konsisten menyelesaikan target projek.']);
        }
    }
    echo "[1b/9] Projek & Rubrik P5/P5RA berhasil di-seed.\n";
}

// -------------------------------------------------------------------------
// 2. TATA USAHA & PERSURATAN DIGITAL (E-SURAT)
// -------------------------------------------------------------------------
if ((int)$pdo->query("SELECT COUNT(*) FROM tu_klasifikasi_surat")->fetchColumn() === 0) {
    $pdo->exec("INSERT INTO tu_klasifikasi_surat (kode, nama_klasifikasi, keterangan) VALUES
        ('005', 'Undangan Resmi', 'Undangan rapat dinas, wali murid, kegiatan'),
        ('094', 'Surat Tugas & Perjalanan Dinas', 'Penugasan guru/staf, delegasi lomba, diklat'),
        ('421', 'Pendidikan & Kesiswaan', 'Surat keterangan aktif, kelakuan baik, mutasi, SKL'),
        ('422', 'Administrasi Sekolah / Kurikulum', 'SK pembagian tugas, kalender, jadwal ujian'),
        ('800', 'Kepegawaian (GTK)', 'SK pengangkatan, cuti, rekomendasi guru/tendik'),
        ('900', 'Keuangan & Sarpras', 'Permohonan bantuan, berita acara, laporan BOS')");
}
if ((int)$pdo->query("SELECT COUNT(*) FROM tu_surat")->fetchColumn() === 0) {
    $stmtS = $pdo->prepare("INSERT INTO tu_surat (jenis, nomor_surat, kode_klasifikasi, nomor_urut, tahun, tanggal_surat, tanggal_terima, pengirim_tujuan, perihal, ringkasan, sifat, status, isi_surat_html, verify_token, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)");
    $stmtS->execute(['keluar', "001/421/NOS/XI/{$tahunNow}", '421', 1, $tahunNow, $today, null, $siswaList[0]->nama, 'Surat Keterangan Siswa Aktif', 'Keperluan pengajuan beasiswa prestasi', 'biasa', 'selesai', '<p>Menerangkan bahwa peserta didik yang bersangkutan aktif belajar pada tahun pelajaran berjalan.</p>', bin2hex(random_bytes(16))]);
    $stmtS->execute(['keluar', "002/094/NOS/XI/{$tahunNow}", '094', 2, $tahunNow, $today, null, $guruList[0]->nama_guru, 'Surat Tugas Workshop Kurikulum Merdeka', 'Delegasi sekolah pada Bimtek Tingkat Kabupaten', 'penting', 'selesai', '<p>Menugaskan pendidik yang bersangkutan untuk mengikuti Bimtek Kurikulum Merdeka.</p>', bin2hex(random_bytes(16))]);
    $stmtS->execute(['masuk', "B-412/Kk.10/PP.00/XI/{$tahunNow}", '422', null, $tahunNow, $today, $today, 'Kantor Kemenag / Dinas Pendidikan', 'Edaran Pelaksanaan Asesmen Akhir Semester', 'Pedoman teknis asesmen semester ganjil', 'penting', 'disposisi', '', bin2hex(random_bytes(16))]);
    $suratMasukId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO tu_disposisi (id_surat, dari_user_id, kepada_jabatan, kepada_guru_id, instruksi, batas_waktu, status_tindak_lanjut) VALUES (?,1,'Waka Kurikulum',?,'Mohon segera susun jadwal & panitia asesmen akhir semester.',?,'diproses')")
        ->execute([$suratMasukId, $guru1, date('Y-m-d', strtotime('+5 days'))]);
    echo "[2/9] Tata Usaha & Persuratan Digital (E-Surat) berhasil di-seed.\n";
}

// -------------------------------------------------------------------------
// 3. PRESENSI & MANAJEMEN SDM/GTK
// -------------------------------------------------------------------------
$stmtPeg = $pdo->prepare("INSERT IGNORE INTO sdm_pegawai_profil (jenis_ptk, id_guru, nama_lengkap, nip, jabatan, unit_kerja, status_kepegawaian, sertifikasi, no_hp, email, status_aktif) VALUES (?,?,?,?,?,?,?,?,?,?,1)");
foreach ($guruList as $g) {
    $stmtPeg->execute(['guru', (int)$g->id_guru, $g->nama_guru, $g->nip ?? '', 'Guru Mata Pelajaran', 'Pendidik', 'GTY', 'sudah', $g->no_hp ?? '', $g->email ?? '']);
}
if ((int)$pdo->query("SELECT COUNT(*) FROM sdm_pegawai_profil WHERE jenis_ptk = 'tendik'")->fetchColumn() === 0) {
    $tendiks = [
        ['H. Ahmad Fauzi, S.AP', 'Kepala Tata Usaha', 'Tata Usaha', 'PNS'],
        ['Siti Rahmawati, S.IP', 'Pustakawan Sekolah', 'Perpustakaan', 'PTY'],
        ['Budi Santoso, A.Md', 'Laboran Komputer & Sains', 'Laboratorium', 'PTY'],
    ];
    foreach ($tendiks as $td) {
        $stmtPeg->execute(['tendik', null, $td[0], '', $td[1], $td[2], $td[3], 'belum', '08120000000', '']);
    }
}
$pegList = $pdo->query("SELECT id FROM sdm_pegawai_profil WHERE status_aktif = 1 LIMIT 12")->fetchAll();
$stmtPr = $pdo->prepare("INSERT IGNORE INTO sdm_presensi_harian (id_pegawai, tanggal, jam_masuk, jam_pulang, status, keterangan, dicatat_oleh) VALUES (?,?,?,?,?,?,1)");
foreach ($pegList as $i => $pg) {
    $st = ($i === 2) ? 'terlambat' : (($i === 5) ? 'dinas_luar' : 'hadir');
    $jm = $st === 'terlambat' ? '07:24:00' : '06:55:00';
    $stmtPr->execute([(int)$pg->id, $today, $jm, '14:30:00', $st, $st === 'dinas_luar' ? 'Workshop Dinas' : 'Hadir tepat waktu']);
}
if ((int)$pdo->query("SELECT COUNT(*) FROM sdm_substitusi_piket")->fetchColumn() === 0) {
    $pdo->prepare("INSERT INTO sdm_substitusi_piket (id_tp, id_smt, tanggal, id_kelas, id_mapel, jam_ke, id_guru_berhalangan, id_guru_pengganti, alasan, materi_penugasan, status, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,1)")
        ->execute([$idTp, $idSmt, $today, $idKelasUtama, (int)$mapelList[0]->id_mapel, '3-4', $guru1, $guru2, 'Dinas Luar Bimtek', 'Latihan soal LKS Bab 3 halaman 45', 'terjadwal']);
}
if ((int)$pdo->query("SELECT COUNT(*) FROM sdm_pkg_diklat")->fetchColumn() === 0 && !empty($pegList)) {
    $stmtPkg = $pdo->prepare("INSERT INTO sdm_pkg_diklat (id_pegawai, kategori, tahun, judul, penyelenggara, jp_diklat, skor_pkg, predikat) VALUES (?,?,?,?,?,?,?,?)");
    $stmtPkg->execute([(int)$pegList[0]->id, 'pkg_skp', $tahunNow, 'Penilaian Kinerja Guru (PKG) Tahunan', 'Kepala Sekolah', 0, 92.5, 'Amat Baik']);
    $stmtPkg->execute([(int)$pegList[0]->id, 'diklat_pkb', $tahunNow, 'Bimtek Pembelajaran Berdiferensiasi & AI', 'Balai Diklat Keagamaan / PMM', 32, null, 'Lulus']);
}
echo "[3/9] Presensi & Manajemen SDM/GTK berhasil di-seed.\n";

// -------------------------------------------------------------------------
// 4. KEUANGAN INSTITUSI (RKAS / BOS / BKU & PAYROLL)
// -------------------------------------------------------------------------
if ((int)$pdo->query("SELECT COUNT(*) FROM keu_rkas_anggaran WHERE tahun_anggaran = {$tahunNow}")->fetchColumn() === 0) {
    $stmtRkas = $pdo->prepare("INSERT INTO keu_rkas_anggaran (tahun_anggaran, standar_snp, kode_rekening, uraian_kegiatan, sumber_dana, pagu_anggaran, status, created_by) VALUES (?,?,?,?,?,?,'disahkan',1)");
    $rkasItems = [
        ['3. Standar Proses', '5.1.02.01', 'Pengadaan Modul Ajar, Buku Perpustakaan & Bahan Praktikum', 'BOS', 45000000],
        ['5. Standar Pendidik & Tenaga Kependidikan', '5.1.02.02', 'Workshop Peningkatan Mutu Guru & Honorarium KBM', 'Yayasan', 120000000],
        ['6. Standar Sarana & Prasarana', '5.2.02.05', 'Pemeliharaan Lab Komputer, Jaringan Wi-Fi & 7K Sekolah', 'BOS', 35000000],
        ['8. Standar Pembiayaan', '5.1.02.04', 'Langganan Listrik, Internet Fiber & Operasional TU', 'BOP', 28000000],
    ];
    $rkasIds = [];
    foreach ($rkasItems as $ri) {
        $stmtRkas->execute([$tahunNow, $ri[0], $ri[1], $ri[2], $ri[3], $ri[4]]);
        $rkasIds[] = (int)$pdo->lastInsertId();
    }

    $stmtBku = $pdo->prepare("INSERT INTO keu_bku_transaksi (tahun_anggaran, tanggal, jenis, id_rkas, sumber_dana, kategori_beban, nomor_bukti, uraian, nominal, status_approval, approved_by, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,1,1)");
    $stmtBku->execute([$tahunNow, $today, 'masuk', null, 'BOS', 'Penerimaan Dana BOS', "BKU-IN-{$tahunNow}-01", 'Pencairan Dana BOS Reguler Tahap 1', 110000000, 'disetujui']);
    $stmtBku->execute([$tahunNow, $today, 'masuk', null, 'Yayasan', 'Subsidi Yayasan', "BKU-IN-{$tahunNow}-02", 'Dukungan Operasional & SDM Yayasan', 65000000, 'disetujui']);
    $stmtBku->execute([$tahunNow, $today, 'keluar', $rkasIds[0], 'BOS', 'Belanja Buku & Bahan Ajar', "BKU-OUT-{$tahunNow}-01", 'Pembelian Paket Buku Kurikulum Merdeka & Alat Lab', 18500000, 'disetujui']);
    $stmtBku->execute([$tahunNow, $today, 'keluar', $rkasIds[2], 'BOS', 'Pemeliharaan Sarpras', "BKU-OUT-{$tahunNow}-02", 'Perawatan AC Ruang Kelas & Upgrade Switch Lab CBT', 9200000, 'disetujui']);
    $stmtBku->execute([$tahunNow, $today, 'keluar', $rkasIds[3], 'BOP', 'Utilitas & Internet', "BKU-OUT-{$tahunNow}-03", 'Pembayaran Listrik & Internet Dedicated Bulan Ini', 3450000, 'menunggu']);

    $stmtPay = $pdo->prepare("INSERT IGNORE INTO keu_payroll_slip (bulan, id_pegawai, nama_pegawai, jabatan, gaji_pokok, tunjangan_jabatan, honor_mengajar, potongan, total_bersih, status_bayar, tanggal_bayar, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,1)");
    $pegPayroll = $pdo->query("SELECT id, nama_lengkap, jabatan FROM sdm_pegawai_profil LIMIT 5")->fetchAll();
    foreach ($pegPayroll as $idx => $pp) {
        $gp = 2800000 + ($idx * 150000);
        $tj = 500000;
        $hm = 650000;
        $pt = 100000;
        $tot = ($gp + $tj + $hm) - $pt;
        $st = $idx < 2 ? 'dibayar' : 'draft';
        $stmtPay->execute([$bulanNow, (int)$pp->id, $pp->nama_lengkap, $pp->jabatan, $gp, $tj, $hm, $pt, $tot, $st, $st === 'dibayar' ? $today : null]);
    }
    echo "[4/9] Keuangan Institusi (RKAS, BKU & Payroll GTK) berhasil di-seed.\n";
}

// -------------------------------------------------------------------------
// 5. EXECUTIVE DASHBOARD & EWS
// -------------------------------------------------------------------------
if ((int)$pdo->query("SELECT COUNT(*) FROM ews_tindak_lanjut")->fetchColumn() === 0) {
    $pdo->prepare("INSERT INTO ews_tindak_lanjut (id_siswa, level_risiko, ringkasan_sinyal, rencana_intervensi, penanggung_jawab, status, created_by) VALUES (?,?,?,?,?,?,1)")
        ->execute([(int)$siswaList[0]->id_siswa, 'sedang', '2 TP di bawah KKTP', 'Penjadwalan remedial intensif bersama guru mapel dan komunikasi progres ke orang tua.', 'Wali Kelas & Guru BK', 'berjalan']);
    echo "[5/9] Log Intervensi EWS Eksekutif berhasil di-seed.\n";
}

// -------------------------------------------------------------------------
// 6. DIAGNOSTIK, REMEDIAL & PENGAYAAN
// -------------------------------------------------------------------------
if ((int)$pdo->query("SELECT COUNT(*) FROM ib_diagnostik WHERE id_tp = {$idTp} AND id_smt = {$idSmt}")->fetchColumn() === 0) {
    $stmtDg = $pdo->prepare("INSERT IGNORE INTO ib_diagnostik (id_tp, id_smt, id_kelas, id_siswa, gaya_belajar, kesiapan_belajar, minat_bakat, catatan_diferensiasi, updated_by) VALUES (?,?,?,?,?,?,?,?,1)");
    $gayas = ['Visual', 'Auditori', 'Kinestetik', 'Campuran'];
    $siaps = ['Perlu Bimbingan', 'Cukup Siap', 'Sangat Siap'];
    foreach ($siswaList as $i => $sw) {
        $stmtDg->execute([$idTp, $idSmt, $idKelasUtama, (int)$sw->id_siswa, $gayas[$i % 4], $siaps[$i % 3], 'Sains & Literasi Digital', 'Optimalkan media visual/praktik langsung sesuai gaya belajar.']);
    }
    $stmtRem = $pdo->prepare("INSERT INTO ib_remedial_pengayaan (id_tp, id_smt, id_kelas, id_mapel, id_siswa, jenis, sumber_nilai, nilai_awal, kktp_target, bentuk_layanan, jadwal_pelaksanaan, nilai_akhir, status, catatan_guru, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)");
    $stmtRem->execute([$idTp, $idSmt, $idKelasUtama, (int)$mapelList[0]->id_mapel, (int)$siswaList[0]->id_siswa, 'remedial', 'Auto-Deteksi Rapor Merdeka', 68, 75, 'Bimbingan Kelompok Kecil & Tugas Perbaikan TP', $today, null, 'terjadwal', 'Fokus pada analisis studi kasus']);
    if (isset($siswaList[1])) {
        $stmtRem->execute([$idTp, $idSmt, $idKelasUtama, (int)$mapelList[0]->id_mapel, (int)$siswaList[1]->id_siswa, 'pengayaan', 'Sumatif Lingkup 1', 94, 75, 'Proyek Riset Mini & Tutor Sebaya', $today, 96, 'tuntas', 'Sangat antusias membantu teman sekelas']);
    }
    echo "[6/9] Asesmen Diagnostik, Remedial & Pengayaan berhasil di-seed.\n";
}

// -------------------------------------------------------------------------
// 7. TAHFIDZ & PEMBIASAAN KARAKTER
// -------------------------------------------------------------------------
if ((int)$pdo->query("SELECT COUNT(*) FROM thf_setoran WHERE id_tp = {$idTp} AND id_smt = {$idSmt}")->fetchColumn() === 0) {
    $stmtThf = $pdo->prepare("INSERT INTO thf_setoran (id_tp, id_smt, id_siswa, tanggal, jenis, juz, surah, ayat_mulai, ayat_selesai, predikat, catatan_ustadz, id_guru_penguji) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    $surahs = ['An-Naba', 'An-Nazi\'at', 'Abasa', 'At-Takwir', 'Al-Mulk'];
    $preds = ['Mumtaz', 'Jayyid Jiddan', 'Jayyid'];
    foreach (array_slice($siswaList, 0, 6) as $i => $sw) {
        $stmtThf->execute([$idTp, $idSmt, (int)$sw->id_siswa, $today, $i % 2 === 0 ? 'ziyadah' : 'murojaah', $i === 4 ? 29 : 30, $surahs[$i % 5], 1, 20, $preds[$i % 3], 'Makhraj huruf dan panjang pendek sangat baik.', $guru1]);
    }
    $stmtPb = $pdo->prepare("INSERT IGNORE INTO thf_pembiasaan (id_tp, id_smt, id_kelas, id_siswa, tanggal, sholat_dhuha, sholat_berjamaah, tadarus_literasi, infaq_peduli, adab_disiplin, catatan, updated_by) VALUES (?,?,?,?,?,1,1,1,1,1,'Tertib mengikuti pembiasaan pagi',1)");
    foreach ($siswaList as $sw) {
        $stmtPb->execute([$idTp, $idSmt, $idKelasUtama, (int)$sw->id_siswa, $today]);
    }
    echo "[7/9] Tahfidz & Jurnal Pembiasaan Karakter berhasil di-seed.\n";
}

// -------------------------------------------------------------------------
// 8. UKS REKAM MEDIS & POS KANTIN CASHLESS
// -------------------------------------------------------------------------
if ((int)$pdo->query("SELECT COUNT(*) FROM uks_rekam_medis")->fetchColumn() === 0) {
    $stmtRm = $pdo->prepare("INSERT IGNORE INTO uks_rekam_medis (id_siswa, golongan_darah, tinggi_cm, berat_kg, riwayat_alergi, penyakit_kronis, kontak_darurat) VALUES (?,?,?,?,?,?,?)");
    $gols = ['O', 'A', 'B', 'AB'];
    foreach (array_slice($siswaList, 0, 5) as $i => $sw) {
        $stmtRm->execute([(int)$sw->id_siswa, $gols[$i % 4], 158 + $i, 48 + $i, $i === 1 ? 'Alergi Udang' : 'Tidak ada', '-', '0813-0000-111' . $i]);
    }
    $pdo->prepare("INSERT INTO uks_kunjungan (id_siswa, tanggal, keluhan, tindakan_obat, status_pulang, petugas, created_by) VALUES (?,?,?,?,?,?,1)")
        ->execute([(int)$siswaList[0]->id_siswa, $today, 'Pusing ringan setelah upacara', 'Istirahat 20 menit & minum air hangat', 'kembali_kelas', 'Pembina UKS']);
}
if ((int)$pdo->query("SELECT COUNT(*) FROM pos_kantin_produk")->fetchColumn() === 0) {
    $pdo->exec("INSERT INTO pos_kantin_produk (nama_produk, kategori, harga, stok, is_active) VALUES
        ('Nasi Soto / Menu Sehat', 'makanan', 10000, 50, 1),
        ('Roti Gandum / Kudapan', 'makanan', 5000, 50, 1),
        ('Air Mineral 600ml', 'minuman', 3000, 100, 1),
        ('Susu Kotak UHT', 'minuman', 6000, 60, 1),
        ('Buku Tulis Koperasi', 'atk_koperasi', 4500, 100, 1)");
}
$stmtSaldo = $pdo->prepare("INSERT IGNORE INTO keu_saldo_deposit (id_siswa, saldo) VALUES (?, ?)");
foreach (array_slice($siswaList, 0, 6) as $i => $sw) {
    $stmtSaldo->execute([(int)$sw->id_siswa, 75000 + ($i * 15000)]);
}
if ((int)$pdo->query("SELECT COUNT(*) FROM pos_kantin_transaksi")->fetchColumn() === 0) {
    $pdo->prepare("INSERT INTO pos_kantin_transaksi (kode_trx, id_siswa, tanggal, total_belanja, ringkasan_item, metode, kasir_user_id) VALUES (?,?,?,?,?,?,1)")
        ->execute(['POS-DEMO-001', (int)$siswaList[0]->id_siswa, $today, 13000, 'Nasi Soto / Menu Sehat x1, Air Mineral 600ml x1', 'saldo_deposit']);
}
echo "[8/9] UKS Rekam Medis & POS Kantin Cashless berhasil di-seed.\n";

// -------------------------------------------------------------------------
// 9. REPOSITORI AKREDITASI BAN-PDM
// -------------------------------------------------------------------------
if ((int)$pdo->query("SELECT COUNT(*) FROM akr_butir_dokumen")->fetchColumn() === 0) {
    $pdo->exec("INSERT INTO akr_butir_dokumen (kode_butir, komponen, indikator, modul_sumber, tabel_sumber) VALUES
        ('K1.1', '1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran', 'Perencanaan Tujuan Pembelajaran (TP/KKTP) & Perangkat Ajar Kurikulum Merdeka', 'rapormerdeka', 'rm_tp'),
        ('K1.2', '1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran', 'Pelaksanaan Asesmen Diagnostik, Pembelajaran Diferensiasi & Remedial', 'intervensibelajar', 'ib_diagnostik'),
        ('K1.3', '1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran', 'Pelaksanaan Projek Penguatan Profil Pelajar Pancasila (P5 / P5RA)', 'rapormerdeka', 'rm_p5_projek'),
        ('K2.1', '2. Kepemimpinan Kepala Satuan Pendidikan (PBD)', 'Dokumen Kurikulum Satuan Pendidikan (KURMA / KSP) & Kalender Akademik', 'kurikulum', 'kurikulum_dokumen'),
        ('K2.2', '2. Kepemimpinan Kepala Satuan Pendidikan (PBD)', 'Perencanaan Anggaran Berbasis Data (RKAS / e-RKAM) & Transparansi BKU', 'keuanganinstitusi', 'keu_rkas_anggaran'),
        ('K2.3', '2. Kepemimpinan Kepala Satuan Pendidikan (PBD)', 'Pengembangan Kompetensi GTK (PKG/SKP, Diklat PKB, & Disiplin Kehadiran)', 'sdmgtk', 'sdm_pkg_diklat'),
        ('K2.4', '2. Kepemimpinan Kepala Satuan Pendidikan (PBD)', 'Tata Kelola Administrasi Persuratan & Disposisi Digital (E-Office)', 'persuratan', 'tu_surat'),
        ('K3.1', '3. Iklim Lingkungan Belajar & Keamanan Sekolah', 'Layanan Bimbingan Konseling Rahasia, TPPK & Apresiasi Prestasi Siswa', 'bk', 'bk_konseling'),
        ('K3.2', '3. Iklim Lingkungan Belajar & Keamanan Sekolah', 'Ketersediaan Layanan Kesehatan UKS & Rekam Medis Peserta Didik', 'layananpenunjang', 'uks_rekam_medis'),
        ('K3.3', '3. Iklim Lingkungan Belajar & Keamanan Sekolah', 'Pembiasaan Karakter, Ibadah Harian & Budaya Literasi/Tahfidz', 'tahfidz', 'thf_setoran')");
}
if ((int)$pdo->query("SELECT COUNT(*) FROM akr_bukti_fisik")->fetchColumn() === 0) {
    $butirs = $pdo->query("SELECT id, kode_butir FROM akr_butir_dokumen ORDER BY id ASC LIMIT 3")->fetchAll();
    $stmtBk = $pdo->prepare("INSERT INTO akr_bukti_fisik (id_butir, tahun, judul_dokumen, tautan_url, status_verifikasi, catatan, uploaded_by) VALUES (?,?,?,?,?,?,1)");
    foreach ($butirs as $b) {
        $stmtBk->execute([(int)$b->id, $tahunNow, "Dokumen Bukti Fisik Butir {$b->kode_butir} ({$tahunNow})", 'https://drive.google.com', 'terverifikasi', 'Siap diverifikasi asesor BAN-PDM']);
    }
}
echo "[9/9] Repositori Akreditasi BAN-PDM berhasil di-seed.\n";
echo "=== SELESAI! SELURUH DATA DEMO ROADMAP TAHAP 1-3 SIAP DIGUNAKAN ===\n";
