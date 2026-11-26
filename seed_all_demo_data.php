<?php
/**
 * NOS Application - Comprehensive All-Feature Dummy Data Seeder
 * Populates realistic, rich, cohesive Indonesian school demo data across all system features.
 */

set_time_limit(300);
ini_set('memory_limit', '512M');

$dbHost = 'localhost';
$dbUser = 'nos_app';
$dbPass = '0042f34712e03a18e3f394e6668146d765f993d1';
$dbName = 'nos_staging';

try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ
    ]);
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage() . "\n");
}

echo "=== MEMULAI SEEDING DATA DUMMY SEMUA FITUR NOS ===\n";

// 0. Ambil Info Dasar TP & SMT Aktif
$tp = $pdo->query("SELECT * FROM master_tp WHERE active = 1 LIMIT 1")->fetch();
$smt = $pdo->query("SELECT * FROM master_smt WHERE active = 1 LIMIT 1")->fetch();

$id_tp = $tp ? (int)$tp->id_tp : 7;
$id_smt = $smt ? (int)$smt->id_smt : 1;
$tahun_tp = $tp ? $tp->tahun : '2026/2027';

echo "Tahun Pelajaran Aktif: {$tahun_tp} (ID: {$id_tp}), Semester: {$smt->smt} (ID: {$id_smt})\n";

// Ambil kelas aktif yang ada siswanya
$kelasList = $pdo->query("SELECT DISTINCT k.id_kelas, k.nama_kelas, k.level_id 
                          FROM master_kelas k 
                          JOIN kelas_siswa ks ON k.id_kelas = ks.id_kelas 
                          WHERE ks.id_tp = {$id_tp} AND ks.id_smt = {$id_smt} AND k.id_kelas > 0 
                          ORDER BY k.level_id ASC, k.nama_kelas ASC")->fetchAll();

echo "Jumlah Kelas Rombel Aktif: " . count($kelasList) . "\n";

// Ambil siswa aktif
$siswaList = $pdo->query("SELECT s.id_siswa, s.nis, s.nisn, s.nama, ks.id_kelas, k.nama_kelas 
                          FROM master_siswa s 
                          JOIN kelas_siswa ks ON s.id_siswa = ks.id_siswa 
                          JOIN master_kelas k ON ks.id_kelas = k.id_kelas 
                          WHERE ks.id_tp = {$id_tp} AND ks.id_smt = {$id_smt} 
                          ORDER BY ks.id_kelas ASC, s.nama ASC")->fetchAll();

echo "Jumlah Siswa Aktif: " . count($siswaList) . "\n";

// Ambil Guru
$guruList = $pdo->query("SELECT id_guru, id_user, nama_guru, nip, kode_guru FROM master_guru WHERE nama_guru != ''")->fetchAll();
echo "Jumlah Guru: " . count($guruList) . "\n";

// Ambil Mapel
$mapelList = $pdo->query("SELECT id_mapel, kode, nama_mapel FROM master_mapel WHERE status = '1' ORDER BY urutan_tampil ASC")->fetchAll();
echo "Jumlah Mapel Aktif: " . count($mapelList) . "\n";

$adminUser = $pdo->query("SELECT id FROM users WHERE id IN (SELECT user_id FROM users_groups WHERE group_id = 1) LIMIT 1")->fetch();
$adminId = $adminUser ? (int)$adminUser->id : 1;
$guruUtamaId = !empty($guruList[0]->id_guru) ? (int)$guruList[0]->id_guru : 1;
$guruUtamaUserId = !empty($guruList[0]->id_user) ? (int)$guruList[0]->id_user : $adminId;

// =========================================================================
// 1. FITUR KEUANGAN SISWA (keu_*)
// =========================================================================
echo "\n--- [1/11] Seeding Data Keuangan Siswa --- \n";

// A. keu_pos_item
$items = [
    [
        'kode' => 'SPP-BULANAN',
        'nama' => 'SPP / Iuran Pembinaan Pendidikan Bulanan',
        'jenis_periode' => 'bulanan',
        'sifat_tagihan' => 'wajib',
        'nominal_default' => 250000.00,
        'jatuh_tempo_hari' => 10,
        'boleh_cicil' => 1,
        'keterangan' => 'Iuran rutin bulanan operasional KBM dan fasilitas belajar siswa.'
    ],
    [
        'kode' => 'SARPRAS-01',
        'nama' => 'Infaq Sarana, Prasarana & Pengembangan Gedung',
        'jenis_periode' => 'sekali_bayar',
        'sifat_tagihan' => 'wajib',
        'nominal_default' => 1500000.00,
        'jatuh_tempo_hari' => 20,
        'boleh_cicil' => 1,
        'keterangan' => 'Biaya investasi sarana prasarana, laboratorium multimedia, dan AC kelas.'
    ],
    [
        'kode' => 'SERAGAM-01',
        'nama' => 'Paket Seragam Batik, Olahraga & Atribut Madrasah',
        'jenis_periode' => 'sekali_bayar',
        'sifat_tagihan' => 'wajib',
        'nominal_default' => 650000.00,
        'jatuh_tempo_hari' => 15,
        'boleh_cicil' => 1,
        'keterangan' => '3 stel seragam khas madrasah, kaos olahraga, jas almamater, topi, dasi, ikat pinggang, dan bet logo.'
    ],
    [
        'kode' => 'CBT-RAPOR',
        'nama' => 'Biaya Pelaksanaan Asesmen CBT & Buku Rapor',
        'jenis_periode' => 'tahunan',
        'sifat_tagihan' => 'wajib',
        'nominal_default' => 350000.00,
        'jatuh_tempo_hari' => 15,
        'boleh_cicil' => 1,
        'keterangan' => 'Pengadaan server CBT, modul asesmen, lisensi aplikasi, dan pencetakan buku rapor digital.'
    ],
    [
        'kode' => 'INFAQ-MSJ',
        'nama' => 'Infaq Sukarela Pembangunan Masjid Madrasah',
        'jenis_periode' => 'bulanan',
        'sifat_tagihan' => 'sukarela',
        'nominal_default' => 25000.00,
        'jatuh_tempo_hari' => 25,
        'boleh_cicil' => 1,
        'keterangan' => 'Shadaqah jariyah perluasan masjid dan sarana wudhu madrasah.'
    ]
];

$itemMap = [];
$stmtItem = $pdo->prepare("INSERT INTO keu_pos_item (kode, nama, jenis_periode, sifat_tagihan, nominal_default, jatuh_tempo_hari, boleh_cicil, keterangan, aktif)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
                           ON DUPLICATE KEY UPDATE nama=VALUES(nama), nominal_default=VALUES(nominal_default), keterangan=VALUES(keterangan)");
foreach ($items as $item) {
    $stmtItem->execute([
        $item['kode'], $item['nama'], $item['jenis_periode'], $item['sifat_tagihan'],
        $item['nominal_default'], $item['jatuh_tempo_hari'], $item['boleh_cicil'], $item['keterangan']
    ]);
}

$allItems = $pdo->query("SELECT id, kode, nominal_default FROM keu_pos_item")->fetchAll();
foreach ($allItems as $it) {
    $itemMap[$it->kode] = (int)$it->id;
}

// B. keu_pos_tarif_kelas
$pdo->query("DELETE FROM keu_pos_tarif_kelas");
$stmtTarif = $pdo->prepare("INSERT INTO keu_pos_tarif_kelas (item_id, id_kelas, nominal) VALUES (?, ?, ?)");
foreach ($kelasList as $kls) {
    $sppNominal = ($kls->level_id == 12) ? 275000.00 : 250000.00;
    $stmtTarif->execute([$itemMap['SPP-BULANAN'], $kls->id_kelas, $sppNominal]);

    $sarprasNominal = ($kls->level_id == 10) ? 1500000.00 : 500000.00;
    $stmtTarif->execute([$itemMap['SARPRAS-01'], $kls->id_kelas, $sarprasNominal]);

    $stmtTarif->execute([$itemMap['SERAGAM-01'], $kls->id_kelas, 650000.00]);
    $stmtTarif->execute([$itemMap['CBT-RAPOR'], $kls->id_kelas, 350000.00]);
    $stmtTarif->execute([$itemMap['INFAQ-MSJ'], $kls->id_kelas, 25000.00]);
}

// C. keu_keringanan (Diskon/Beasiswa Siswa)
$pdo->query("DELETE FROM keu_keringanan");
$stmtKeringanan = $pdo->prepare("INSERT INTO keu_keringanan (id_siswa, item_id, id_tp, tipe_potongan, nilai, alasan, aktif) VALUES (?, ?, ?, ?, ?, ?, 1)");

if (count($siswaList) >= 6) {
    $stmtKeringanan->execute([$siswaList[0]->id_siswa, $itemMap['SPP-BULANAN'], $id_tp, 'persen', 50.00, 'Beasiswa Tahfidz Quran Juz 30']);
    $stmtKeringanan->execute([$siswaList[1]->id_siswa, $itemMap['SPP-BULANAN'], $id_tp, 'persen', 50.00, 'Beasiswa Prestasi Juara 1 KSM']);
    $stmtKeringanan->execute([$siswaList[2]->id_siswa, $itemMap['SPP-BULANAN'], $id_tp, 'persen', 100.00, 'Bantuan Afirmasi Program Indonesia Pintar (PIP)']);
    $stmtKeringanan->execute([$siswaList[3]->id_siswa, $itemMap['SPP-BULANAN'], $id_tp, 'persen', 100.00, 'Keringanan Yatim Piatu']);
    $stmtKeringanan->execute([$siswaList[4]->id_siswa, $itemMap['SARPRAS-01'], $id_tp, 'nominal', 500000.00, 'Subsidi Silang Komite Madrasah']);
    $stmtKeringanan->execute([$siswaList[5]->id_siswa, $itemMap['SARPRAS-01'], $id_tp, 'nominal', 500000.00, 'Potongan Saudara Kandung Bersekolah Sama']);
}

// D. keu_tagihan
$pdo->query("DELETE FROM keu_transaksi");
$pdo->query("DELETE FROM keu_tagihan");
$pdo->query("DELETE FROM keu_saldo_deposit");
$pdo->query("DELETE FROM keu_mutasi_saldo");

$stmtTagihan = $pdo->prepare("INSERT INTO keu_tagihan (
    kode_tagihan, id_siswa, id_kelas, id_tp, id_smt, item_id, periode_key, periode_label,
    nominal_awal, potongan, nominal_netto, total_terbayar, jatuh_tempo, status
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$tagihanCreated = [];
$bulanNames = [
    7 => 'Juli 2026',
    8 => 'Agustus 2026',
    9 => 'September 2026',
    10 => 'Oktober 2026',
    11 => 'November 2026',
    12 => 'Desember 2026'
];

$stmtCekDiskon = $pdo->prepare("SELECT tipe_potongan, nilai FROM keu_keringanan WHERE id_siswa = ? AND (item_id = ? OR item_id IS NULL) AND aktif = 1 LIMIT 1");

$tagihanCounter = 1000;
foreach ($siswaList as $sIdx => $s) {
    // 1. Tagihan SPP Juli s/d Des
    foreach ($bulanNames as $bNum => $bLabel) {
        $tagihanCounter++;
        $kodeTagihan = sprintf('INV-SPP-%04d-%02d', $s->id_siswa, $bNum);
        $nominalAwal = 250000.00;
        
        $stmtCekDiskon->execute([$s->id_siswa, $itemMap['SPP-BULANAN']]);
        $diskonRow = $stmtCekDiskon->fetch();
        $potongan = 0.00;
        if ($diskonRow) {
            if ($diskonRow->tipe_potongan === 'persen') {
                $potongan = $nominalAwal * ((float)$diskonRow->nilai / 100);
            } else {
                $potongan = min($nominalAwal, (float)$diskonRow->nilai);
            }
        }
        $nominalNetto = max(0.00, $nominalAwal - $potongan);
        $jatuhTempo = sprintf('2026-%02d-10', $bNum);

        $stmtTagihan->execute([
            $kodeTagihan, $s->id_siswa, $s->id_kelas, $id_tp, $id_smt,
            $itemMap['SPP-BULANAN'], sprintf('2026-%02d', $bNum), "SPP {$bLabel}",
            $nominalAwal, $potongan, $nominalNetto, 0.00, $jatuhTempo, 'belum_bayar'
        ]);
        $tagihanId = (int)$pdo->lastInsertId();

        $tagihanCreated[] = [
            'id' => $tagihanId,
            'id_siswa' => $s->id_siswa,
            'id_kelas' => $s->id_kelas,
            'item_id' => $itemMap['SPP-BULANAN'],
            'item_nama' => "SPP {$bLabel}",
            'bNum' => $bNum,
            'nominal_netto' => $nominalNetto,
            'sIdx' => $sIdx
        ];
    }

    // 2. Tagihan CBT
    $tagihanCounter++;
    $kodeTagihan = sprintf('INV-CBT-%04d', $s->id_siswa);
    $stmtTagihan->execute([
        $kodeTagihan, $s->id_siswa, $s->id_kelas, $id_tp, $id_smt,
        $itemMap['CBT-RAPOR'], '2026-cbt-smt1', 'Asesmen CBT & Rapor Smt Ganjil',
        350000.00, 0.00, 350000.00, 0.00, '2026-10-15', 'belum_bayar'
    ]);
    $tagihanCreated[] = [
        'id' => (int)$pdo->lastInsertId(),
        'id_siswa' => $s->id_siswa,
        'id_kelas' => $s->id_kelas,
        'item_id' => $itemMap['CBT-RAPOR'],
        'item_nama' => 'Asesmen CBT & Rapor Smt Ganjil',
        'bNum' => 10,
        'nominal_netto' => 350000.00,
        'sIdx' => $sIdx
    ];
}
echo "Tagihan berhasil digenerate: " . count($tagihanCreated) . " tagihan.\n";

// E. keu_transaksi (Pembayaran Kasir / Loket)
$metodeRows = $pdo->query("SELECT id, kode, nama FROM keu_metode_bayar WHERE aktif = 1")->fetchAll();
$metodeIds = [];
foreach ($metodeRows as $m) {
    $metodeIds[$m->kode] = (int)$m->id;
}
$defaultMetode = !empty($metodeIds['tunai']) ? $metodeIds['tunai'] : 1;
$transferMetode = !empty($metodeIds['transfer_manual']) ? $metodeIds['transfer_manual'] : $defaultMetode;
$qrisMetode = !empty($metodeIds['midtrans_qris']) ? $metodeIds['midtrans_qris'] : $defaultMetode;

$stmtTrans = $pdo->prepare("INSERT INTO keu_transaksi (
    no_kwitansi, batch_ref, tagihan_id, item_id, id_siswa, id_tp, id_smt, metode_id,
    tanggal_bayar, nominal_bayar, nominal_diterapkan, nominal_kelebihan, pakai_deposit,
    sumber, status, catatan, created_by, verified_by, verified_at
) VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0.00, 0.00, 'loket', 'sah', ?, ?, ?, ?)");

$stmtUpdTagihan = $pdo->prepare("UPDATE keu_tagihan SET total_terbayar = ?, status = ? WHERE id = ?");

$transCounter = 100;
$transCount = 0;

foreach ($tagihanCreated as $t) {
    $sIdx = $t['sIdx'];
    $bNum = $t['bNum'];
    $netto = $t['nominal_netto'];

    if ($netto <= 0) {
        $stmtUpdTagihan->execute([0.00, 'bebas', $t['id']]);
        continue;
    }

    $payFull = false;
    $payPartial = false;
    $partialAmount = 0.00;

    if ($sIdx % 3 == 0) {
        if ($bNum <= 11) { $payFull = true; }
    } elseif ($sIdx % 3 == 1) {
        if ($bNum <= 9) { $payFull = true; }
        elseif ($bNum == 10) { $payPartial = true; $partialAmount = round($netto * 0.5); }
    } else {
        if ($bNum == 7) { $payFull = true; }
    }

    if ($payFull) {
        $transCounter++;
        $noKwitansi = sprintf('KW-2026%02d-%05d', $bNum, $transCounter);
        $tglBayar = sprintf('2026-%02d-%02d %02d:%02d:00', $bNum, rand(2, 9), rand(8, 14), rand(10, 50));
        $metodePakai = ($sIdx % 4 == 0) ? $transferMetode : (($sIdx % 4 == 1) ? $qrisMetode : $defaultMetode);
        $catatan = "Pembayaran lunas {$t['item_nama']}";

        $stmtTrans->execute([
            $noKwitansi, $t['id'], $t['item_id'], $t['id_siswa'], $id_tp, $id_smt,
            $metodePakai, $tglBayar, $netto, $netto, $catatan, $adminId, $adminId, $tglBayar
        ]);
        $stmtUpdTagihan->execute([$netto, 'lunas', $t['id']]);
        $transCount++;
    } elseif ($payPartial) {
        $transCounter++;
        $noKwitansi = sprintf('KW-2026%02d-%05d', $bNum, $transCounter);
        $tglBayar = sprintf('2026-%02d-%02d %02d:%02d:00', $bNum, rand(10, 20), rand(9, 13), rand(10, 50));
        $catatan = "Pembayaran cicilan ke-1 {$t['item_nama']}";

        $stmtTrans->execute([
            $noKwitansi, $t['id'], $t['item_id'], $t['id_siswa'], $id_tp, $id_smt,
            $defaultMetode, $tglBayar, $partialAmount, $partialAmount, $catatan, $adminId, $adminId, $tglBayar
        ]);
        $stmtUpdTagihan->execute([$partialAmount, 'cicil', $t['id']]);
        $transCount++;
    }
}
echo "Transaksi kasir berhasil dicatat: {$transCount} transaksi.\n";

// F. keu_saldo_deposit & keu_mutasi_saldo
$stmtDep = $pdo->prepare("INSERT INTO keu_saldo_deposit (id_siswa, saldo, updated_at) VALUES (?, ?, NOW())");
$stmtMut = $pdo->prepare("INSERT INTO keu_mutasi_saldo (id_siswa, transaksi_id, tipe, nominal, keterangan, created_by, created_at) VALUES (?, NULL, ?, ?, ?, ?, NOW())");

for ($i = 0; $i < min(5, count($siswaList)); $i++) {
    $depSiswa = $siswaList[$i];
    $saldoVal = 100000.00 * ($i + 1);
    $stmtDep->execute([$depSiswa->id_siswa, $saldoVal]);
    $stmtMut->execute([$depSiswa->id_siswa, 'kredit_kelebihan', $saldoVal, "Setoran awal deposit tabungan biaya sekolah siswa", $adminId]);
}

// G. keu_kas_kelas_mutasi
$pdo->query("DELETE FROM keu_kas_kelas_mutasi");
$stmtKas = $pdo->prepare("INSERT INTO keu_kas_kelas_mutasi (id_kelas, id_tp, id_smt, tipe, id_siswa, tanggal, nominal, keterangan, bukti_file, created_by)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL, ?)");

foreach (array_slice($kelasList, 0, 4) as $kls) {
    $stmtKas->execute([$kls->id_kelas, $id_tp, $id_smt, 'masuk_iuran', NULL, '2026-08-08', 120000.00, 'Iuran Kas Kelas Minggu Ke-1 Agustus', $adminId]);
    $stmtKas->execute([$kls->id_kelas, $id_tp, $id_smt, 'masuk_iuran', NULL, '2026-08-15', 135000.00, 'Iuran Kas Kelas Minggu Ke-2 Agustus', $adminId]);
    $stmtKas->execute([$kls->id_kelas, $id_tp, $id_smt, 'keluar', NULL, '2026-08-20', 45000.00, 'Pembelian isi ulang spidol whiteboard & penghapus', $adminId]);
    $stmtKas->execute([$kls->id_kelas, $id_tp, $id_smt, 'masuk_iuran', NULL, '2026-09-05', 140000.00, 'Iuran Kas Kelas Minggu Ke-1 September', $adminId]);
    $stmtKas->execute([$kls->id_kelas, $id_tp, $id_smt, 'keluar', NULL, '2026-09-18', 65000.00, 'Pembelian tempat sampah dan perlengkapan piket kelas', $adminId]);
    $stmtKas->execute([$kls->id_kelas, $id_tp, $id_smt, 'masuk_lain', NULL, '2026-10-10', 100000.00, 'Sumbangan sukarela wali murid untuk pojok baca kelas', $adminId]);
    $stmtKas->execute([$kls->id_kelas, $id_tp, $id_smt, 'keluar', NULL, '2026-10-25', 80000.00, 'Dekorasi mading kelas memperingati Hari Santri', $adminId]);
}
echo "Kas kelas mutasi berhasil dibuat untuk rombel.\n";


// =========================================================================
// 2. FITUR PPDB ONLINE (ppdb_*)
// =========================================================================
echo "\n--- [2/11] Seeding Data PPDB Online --- \n";

// Gelombang
$pdo->query("DELETE FROM ppdb_gelombang");
$stmtGel = $pdo->prepare("INSERT INTO ppdb_gelombang (nama, id_tp, tgl_mulai, tgl_selesai, tgl_pengumuman, kuota, biaya_daftar, keterangan, aktif)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmtGel->execute(['Gelombang 1 - Jalur Unggulan & Reguler', $id_tp, '2026-05-01', '2026-06-30', '2026-07-05', 120, 50000.00, 'Pendaftaran peserta didik baru gelombang utama dengan kuota beasiswa prestasi.', 1]);
$gel1Id = (int)$pdo->lastInsertId();

$stmtGel->execute(['Gelombang 2 - Jalur Reguler Tambahan', $id_tp, '2026-07-06', '2026-07-15', '2026-07-18', 80, 75000.00, 'Pendaftaran gelombang pemenuhan kuota rombel baru.', 0]);

// Ambil jalur PPDB
$jalurList = $pdo->query("SELECT id, kode, nama FROM ppdb_jalur WHERE aktif = 1")->fetchAll();
$jalurIds = [];
foreach ($jalurList as $jl) {
    $jalurIds[$jl->kode] = (int)$jl->id;
}
$jReguler = $jalurIds['REG'] ?? 1;
$jPrestasi = $jalurIds['PRS'] ?? 2;
$jTahfidz = $jalurIds['TFZ'] ?? 3;
$jAfirmasi = $jalurIds['AFR'] ?? 4;

$pdo->query("DELETE FROM ppdb_berkas");
$pdo->query("DELETE FROM ppdb_peserta");

$pendaftarData = [
    ['Muhammad Fadhil Al-Farizi', 'L', 'Cianjur', '2011-04-12', 'SMP Negeri 1 Cijati', '081223344551', $jPrestasi, 'lulus', 'lengkap', 89.50],
    ['Siti Aisyah Rahmadani', 'P', 'Sukabumi', '2011-06-25', 'MTs Negeri 2 Cianjur', '081223344552', $jTahfidz, 'lulus', 'lengkap', 92.00],
    ['Ahmad Fauzan Syaputra', 'L', 'Bandung', '2011-02-18', 'SMP IT Baitul Hikmah', '081223344553', $jReguler, 'lulus', 'lengkap', 84.70],
    ['Nurul Hidayah Putri', 'P', 'Cianjur', '2011-09-03', 'SMP Negeri 2 Cibinong', '081223344554', $jAfirmasi, 'lulus', 'lengkap', 86.20],
    ['Rizky Maulana Sidik', 'L', 'Cianjur', '2011-07-14', 'MTs Al-Ikhlas Cijati', '081223344555', $jReguler, 'lulus', 'lengkap', 82.50],
    ['Zahra Annisa Khumaira', 'P', 'Bogor', '2011-03-30', 'SMP Negeri 1 Kadupandak', '081223344556', $jTahfidz, 'lulus', 'lengkap', 94.50],
    ['Dimas Aditya Nugraha', 'L', 'Cianjur', '2011-11-05', 'SMP PGRI Cijati', '081223344557', $jReguler, 'cadangan', 'lengkap', 79.80],
    ['Dewi Sartika Wulandari', 'P', 'Cianjur', '2011-05-19', 'MTs Nurul Huda', '081223344558', $jPrestasi, 'lulus', 'lengkap', 88.00],
    ['Irfan Hakim Prabowo', 'L', 'Jakarta', '2011-08-22', 'SMP IT Insan Mandiri', '081223344559', $jReguler, 'proses', 'menunggu_verifikasi', 83.00],
    ['Salma Nabilah Azzahra', 'P', 'Cianjur', '2011-10-10', 'SMP Negeri 1 Cijati', '081223344560', $jAfirmasi, 'proses', 'menunggu_verifikasi', 85.50],
    ['Bagus Tri Wicaksono', 'L', 'Cianjur', '2011-01-15', 'MTs Darul Falah', '081223344561', $jReguler, 'proses', 'menunggu_verifikasi', 80.00],
    ['Farhan Al-Ghifari', 'L', 'Sukabumi', '2011-12-01', 'SMP Negeri 3 Cibinong', '081223344562', $jTahfidz, 'proses', 'belum_lengkap', 87.00],
    ['Nabila Syakira Anwar', 'P', 'Cianjur', '2011-04-08', 'MTs Al-Ma\'arif', '081223344563', $jReguler, 'proses', 'belum_lengkap', 81.20],
    ['Gilang Ramadhan', 'L', 'Cianjur', '2011-08-17', 'SMP Negeri 2 Cijati', '081223344564', $jPrestasi, 'cadangan', 'lengkap', 78.50],
    ['Putri Ayu Lestari', 'P', 'Cianjur', '2011-06-11', 'SMP Pasundan', '081223344565', $jReguler, 'proses', 'menunggu_verifikasi', 82.00]
];

$stmtPeserta = $pdo->prepare("INSERT INTO ppdb_peserta (
    no_peserta, gelombang_id, jalur_id, nisn, nik, nama_lengkap, jenis_kelamin, 
    tempat_lahir, tanggal_lahir, agama, sekolah_asal, no_hp, email, alamat_lengkap,
    rt, rw, kelurahan, kecamatan, kabupaten, provinsi,
    nama_ayah, nama_ibu, nohp_ayah, biaya_daftar, status_bayar, tgl_bayar,
    status_berkas, catatan_berkas, nilai_tes, status_kelulusan, status_daftar_ulang, auth_pin
) VALUES (
    ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Islam', ?, ?, ?, ?,
    '002', '001', 'Sukamahi', 'Cijati', 'Cianjur', 'Jawa Barat',
    ?, ?, ?, 50000.00, 'lunas', '2026-06-10 10:00:00',
    ?, ?, ?, ?, 'belum', ?
)");

$stmtBerkas = $pdo->prepare("INSERT INTO ppdb_berkas (peserta_id, jenis_berkas, nama_file, path_file, ukuran_kb, status_verifikasi, catatan)
                             VALUES (?, ?, ?, ?, 245, ?, ?)");

$berkasTypes = ['kartu_keluarga', 'akta_kelahiran', 'ijazah_skhun', 'rapor'];

foreach ($pendaftarData as $idx => $p) {
    $num = $idx + 1;
    $noPeserta = sprintf('PPDB2026%04d', $num);
    $nisn = sprintf('00812345%02d', $num);
    $nik = sprintf('320311200111%04d', $num);
    $email = 'siswa' . $num . '@ppdb.sekolah.id';
    $alamat = 'Kp. Bojong Rawing RT 02/RW 01';
    $ayah = 'Bapak ' . explode(' ', $p[0])[0];
    $ibu = 'Ibu ' . explode(' ', $p[0])[1];
    $pin = sprintf('%06d', 112233 + $num);
    $catatanBerkas = ($p[8] === 'lengkap') ? 'Berkas lengkap dan sesuai fisik.' : 'Menunggu verifikasi panitia.';

    $stmtPeserta->execute([
        $noPeserta, $gel1Id, $p[6], $nisn, $nik, $p[0], $p[1],
        $p[2], $p[3], $p[4], $p[5], $email, $alamat,
        $ayah, $ibu, $p[5],
        $p[8], $catatanBerkas, $p[9], $p[7], $pin
    ]);
    $pesertaId = (int)$pdo->lastInsertId();

    if ($p[8] !== 'belum_lengkap') {
        foreach ($berkasTypes as $bType) {
            $statusBerkas = ($p[8] === 'lengkap') ? 'valid' : 'menunggu';
            $stmtBerkas->execute([
                $pesertaId, $bType, "dokumen_{$bType}_{$noPeserta}.pdf",
                "uploads/ppdb/{$noPeserta}_{$bType}.pdf", $statusBerkas,
                ($statusBerkas === 'valid' ? 'Dokumen jelas dan sesuai cap legalisir.' : 'Dalam antrean verifikasi petugas.')
            ]);
        }
    }
}
echo "Peserta PPDB berhasil didaftarkan: " . count($pendaftarData) . " calon siswa baru.\n";


// =========================================================================
// 3. FITUR KEDISIPLINAN & PEMBINAAN BK (disiplin_*)
// =========================================================================
echo "\n--- [3/11] Seeding Data Kedisiplinan & BK --- \n";

$kategoriList = $pdo->query("SELECT id, kode, nama, jenis, tingkat, poin FROM disiplin_kategori WHERE aktif = 1")->fetchAll();
$katMap = [];
foreach ($kategoriList as $k) {
    $katMap[$k->kode] = $k;
}

$pdo->query("DELETE FROM disiplin_tindak_lanjut");
$pdo->query("DELETE FROM disiplin_catatan");

$disiplinCases = [
    // Pelanggaran ringan / sedang
    ['PLG-01', 0, 'Terlambat hadir ke sekolah 25 menit saat jam pertama', '2026-08-10', 'diproses_wali'],
    ['PLG-02', 1, 'Tidak memakai peci dan ikat pinggang seragam madrasah', '2026-08-12', 'diproses_wali'],
    ['PLG-01', 2, 'Terlambat upacara bendera hari Senin', '2026-08-18', 'diproses_wali'],
    ['PLG-03', 3, 'Belum mengumpulkan tugas mandiri Bahasa Indonesia 3 pekan berturut-turut', '2026-08-25', 'diproses_bk'],
    ['PLG-04', 4, 'Meninggalkan area kelas sebelum jam KBM selesai tanpa izin guru piket', '2026-09-02', 'diproses_bk'],
    ['PLG-05', 5, 'Membuat kegaduhan di perpustakaan madrasah saat jam istirahat', '2026-09-14', 'diproses_wali'],
    ['PLG-01', 6, 'Terlambat 15 menit karena kendala transportasi', '2026-09-22', 'selesai'],
    ['PLG-02', 7, 'Seragam pramuka tidak memasang kacu leher', '2026-10-02', 'selesai'],
    ['PLG-04', 8, 'Izin ke toilet namun tidak kembali ke kelas selama 45 menit', '2026-10-15', 'diproses_bk'],
    ['PLG-06', 9, 'Terlibat perselisihan paham dan saling dorong antarsiswa di kantin', '2026-10-28', 'panggilan_ortu'],
    ['PLG-01', 10, 'Terlambat tiba di madrasah karena hujan lebat', '2026-11-04', 'selesai'],
    ['PLG-03', 11, 'Tidak membawa perlengkapan praktikum biologi', '2026-11-12', 'diproses_wali'],

    // Prestasi
    ['PRS-01', 12, 'Juara 1 Lomba Cerdas Cermat PAI Tingkat Madrasah', '2026-08-20', 'selesai'],
    ['PRS-02', 13, 'Juara 1 Kompetisi Sains Madrasah (KSM) Matematika Terintegrasi Kab. Cianjur', '2026-08-28', 'selesai'],
    ['PRS-02', 14, 'Juara 2 Musabaqah Hifdzil Quran (MHQ) 5 Juz Tingkat Wilayah', '2026-09-10', 'selesai'],
    ['PRS-03', 15, 'Menemukan dompet berisi uang dan kartu identitas lalu menyerahkan ke pos satpam', '2026-09-19', 'selesai'],
    ['PRS-01', 16, 'Juara 1 Lomba Desain Poster Lingkungan Hidup Tingkat Sekolah', '2026-10-05', 'selesai'],
    ['PRS-02', 17, 'Juara 3 Pidato Bahasa Arab Pekan Olahraga dan Seni Madrasah (POSKOT)', '2026-10-22', 'selesai'],
    ['PRS-03', 18, 'Teladan kedisiplinan dan kehadiran 100% tanpa alpha/izin selama 3 bulan', '2026-11-01', 'selesai']
];

$stmtCatatan = $pdo->prepare("INSERT INTO disiplin_catatan (
    id_siswa, id_kelas, id_tp, id_smt, id_kategori, jenis, poin, tanggal, kronologi, pelapor_user_id, status, tampil_ke_ortu, created_at
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)");

$stmtTL = $pdo->prepare("INSERT INTO disiplin_tindak_lanjut (
    catatan_id, id_siswa, petugas_user_id, jenis_tindakan, tanggal, ringkasan, jadwal_pertemuan, tampil_ke_ortu, created_at
) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)");

$catatanCounter = 0;
foreach ($disiplinCases as $dc) {
    $kat = $katMap[$dc[0]] ?? null;
    if (!$kat) continue;

    $sIdx = $dc[1] % count($siswaList);
    $siswaTarget = $siswaList[$sIdx];

    $stmtCatatan->execute([
        $siswaTarget->id_siswa, $siswaTarget->id_kelas, $id_tp, $id_smt,
        $kat->id, $kat->jenis, $kat->poin, $dc[3], $dc[2], $guruUtamaUserId,
        $dc[4], "{$dc[3]} 08:30:00"
    ]);
    $catId = (int)$pdo->lastInsertId();
    $catatanCounter++;

    if (in_array($dc[4], ['diproses_bk', 'panggilan_ortu', 'selesai'])) {
        $jTindakan = ($kat->jenis === 'prestasi') ? 'penghargaan' : (($dc[4] === 'panggilan_ortu') ? 'panggilan_ortu' : 'konseling_bk');
        $ringkasan = ($kat->jenis === 'prestasi') 
            ? 'Penyerahan piagam penghargaan pada apel madrasah dan pendokumentasian nilai prestasi.'
            : 'Konseling individual mengenai kedisiplinan tata tertib madrasah dan pembuatan surat komitmen.';

        $stmtTL->execute([
            $catId, $siswaTarget->id_siswa, $guruUtamaUserId, $jTindakan,
            $dc[3], $ringkasan, ($dc[4] === 'panggilan_ortu' ? 'Jumat, 10.00 WIB' : NULL),
            "{$dc[3]} 13:00:00"
        ]);
    }
}
echo "Catatan disiplin & prestasi berhasil dibuat: {$catatanCounter} catatan.\n";


// =========================================================================
// 4. FITUR KOMUNIKASI ORANG TUA (parent_*)
// =========================================================================
echo "\n--- [4/11] Seeding Data Komunikasi Orang Tua --- \n";

$pdo->query("DELETE FROM parent_blast_reads");
$pdo->query("DELETE FROM parent_blasts");
$pdo->query("DELETE FROM parent_messages");
$pdo->query("DELETE FROM parent_threads");
$pdo->query("DELETE FROM parent_siswa");

$stmtUserOrtu = $pdo->prepare("INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name, phone)
                               VALUES ('127.0.0.1', ?, ?, ?, UNIX_TIMESTAMP(), 1, ?, 'Orang Tua', ?)
                               ON DUPLICATE KEY UPDATE active=1");
$stmtUserGroup = $pdo->prepare("INSERT IGNORE INTO users_groups (user_id, group_id) VALUES (?, 4)");
$stmtParentSiswa = $pdo->prepare("INSERT INTO parent_siswa (user_id, id_siswa, hubungan, is_primary) VALUES (?, ?, ?, 1)");

$ortuUsers = [];
$bcryptPass = password_hash('password123', PASSWORD_BCRYPT);

for ($i = 0; $i < min(12, count($siswaList)); $i++) {
    $s = $siswaList[$i];
    $phone = sprintf('08579804%04d', $i + 1);
    $emailOrtu = "ortu{$i}@sekolah.id";
    $namaOrtu = "Bapak/Ibu " . explode(' ', $s->nama)[0];

    $existing = $pdo->query("SELECT id FROM users WHERE username = '{$phone}'")->fetch();
    if ($existing) {
        $uOrtuId = (int)$existing->id;
    } else {
        $stmtUserOrtu->execute([$phone, $bcryptPass, $emailOrtu, $namaOrtu, $phone]);
        $uOrtuId = (int)$pdo->lastInsertId();
    }
    $stmtUserGroup->execute([$uOrtuId]);
    $stmtParentSiswa->execute([$uOrtuId, $s->id_siswa, ($i % 2 == 0 ? 'ayah' : 'ibu')]);

    $ortuUsers[] = [
        'user_id' => $uOrtuId,
        'siswa' => $s,
        'nama' => $namaOrtu,
        'phone' => $phone
    ];
}

// Threads & Messages
$threadTopics = [
    [
        'tujuan' => 'wali_kelas',
        'kategori' => 'akademik',
        'subjek' => 'Konsultasi Hasil Ujian Tengah Semester & Evaluasi Belajar',
        'status' => 'dibalas',
        'msg1' => 'Assalamu\'alaikum wr. wb. Bapak/Ibu Wali Kelas, saya ingin menanyakan perkembangan hasil nilai ujian matematika dan fiqih ananda di kelas, apakah ada materi yang perlu kami bimbing lebih intensif di rumah?',
        'msg2' => 'Wa\'alaikumussalam wr. wb. Terima kasih atas perhatian Bapak/Ibu. Secara umum ananda sangat aktif dan memahami materi dengan baik, hanya perlu latihan tambahan untuk soal penalaran aljabar. Kami juga menyelenggarakan bimbingan pengayaan di sekolah.',
        'msg3' => 'Alhamdulillah, terima kasih banyak atas bimbingannya Bapak. Kami akan dampingi latihan soal di rumah.'
    ],
    [
        'tujuan' => 'kesiswaan',
        'kategori' => 'izin',
        'subjek' => 'Permohonan Izin Dispensasi Mengikuti Acara Keluarga',
        'status' => 'selesai',
        'msg1' => 'Selamat pagi Bapak/Ibu, mohon izin ananda izin tidak dapat mengikuti KBM selama 2 hari (Kamis-Jumat) dikarenakan menghadiri pernikahan saudara kandung di luar kota. Surat izin resmi kami lampirkan.',
        'msg2' => 'Selamat pagi Bapak/Ibu. Permohonan izin telah kami terima dan dicatat di absensi kelas. Mohon ananda tetap memantau tugas materi di portal E-Learning agar tidak tertinggal pelajaran.',
        'msg3' => 'Baik Bapak, ananda akan tetap membuka modul materi dan mengerjakan tugas yang diberikan. Terima kasih.'
    ],
    [
        'tujuan' => 'admin',
        'kategori' => 'administrasi',
        'subjek' => 'Konfirmasi Pembayaran SPP dan Tagihan Buku Rapor',
        'status' => 'selesai',
        'msg1' => 'Assalamu\'alaikum, kami telah melakukan transfer pembayaran SPP bulan November dan biaya ujian CBT melalui mobile banking BRI. Mohon konfirmasi verifikasi kasir sekolah.',
        'msg2' => 'Wa\'alaikumussalam wr. wb. Pembayaran telah kami verifikasi di loket keuangan madrasah. Kwitansi digital resmi sudah diterbitkan dan dapat diunduh di dashboard.',
        'msg3' => 'Terima kasih atas pelayanannya yang cepat dan transparan.'
    ],
    [
        'tujuan' => 'bk',
        'kategori' => 'akademik',
        'subjek' => 'Konsultasi Pemilihan Jalur Kuliah PTN & SNBP Siswa Kelas XII',
        'status' => 'dibalas',
        'msg1' => 'Assalamu\'alaikum Ibu Guru BK, ananda berminat mendaftar jurusan Agribisnis atau Teknik Informatika lewat jalur SNBP. Bagaimana peluang grafik nilai rapor semester 1-5 ananda?',
        'msg2' => 'Wa\'alaikumussalam Bapak/Ibu. Peluang ananda cukup menjanjikan karena nilai konsisten di atas KKM dan memiliki sertifikat juara KSM. Silakan jadwalkan sesi konsultasi karir tatap muka hari Rabu besok jam 10 pagi di ruang BK.',
        'msg3' => 'Insya Allah kami hadir sesuai jadwal. Terima kasih banyak Bu.'
    ]
];

$stmtThread = $pdo->prepare("INSERT INTO parent_threads (parent_user_id, id_siswa, tujuan, kategori, subjek, ai_summary, status, assigned_user_id, last_message_at, created_at)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)");
$stmtMsg = $pdo->prepare("INSERT INTO parent_messages (thread_id, sender_type, sender_user_id, message, is_read, created_at)
                          VALUES (?, ?, ?, ?, ?, ?)");

$threadCounter = 0;
foreach ($threadTopics as $idx => $t) {
    if (!isset($ortuUsers[$idx])) break;
    $pUser = $ortuUsers[$idx];

    $stmtThread->execute([
        $pUser['user_id'], $pUser['siswa']->id_siswa, $t['tujuan'], $t['kategori'], $t['subjek'],
        "Konsultasi orang tua mengenai {$t['kategori']} untuk siswa {$pUser['siswa']->nama}",
        $t['status'], $guruUtamaUserId, '2026-11-20 09:00:00'
    ]);
    $thId = (int)$pdo->lastInsertId();
    $threadCounter++;

    $stmtMsg->execute([$thId, 'parent', $pUser['user_id'], $t['msg1'], 1, '2026-11-20 09:05:00']);
    $stmtMsg->execute([$thId, 'school', $guruUtamaUserId, $t['msg2'], 1, '2026-11-20 10:30:00']);
    $stmtMsg->execute([$thId, 'parent', $pUser['user_id'], $t['msg3'], 1, '2026-11-20 11:15:00']);
}

// Blasts
$blastsData = [
    [
        'judul' => 'Pemberitahuan Pelaksanaan Asesmen Sumatif Akhir Semester (ASAS / PAS) Ganjil TA 2026/2027',
        'pesan' => "Assalamu'alaikum Wr. Wb.\n\nDisampaikan kepada seluruh Bapak/Ibu Wali Murid bahwa Asesmen Sumatif Akhir Semester (ASAS) Ganjil akan diselenggarakan pada tanggal 30 November s/d 10 Desember 2026 berbasis Computer Based Test (CBT).\n\nMohon kerja sama Bapak/Ibu untuk memastikan putra-putrinya menjaga kesehatan dan belajar dengan giat di rumah.\n\nWassalamu'alaikum Wr. Wb.\nKepala Madrasah",
        'target_type' => 'semua',
        'target_id' => NULL
    ],
    [
        'judul' => 'Undangan Rapat Pleno Paguyuban Orang Tua Murid & Sosialisasi Program Madrasah',
        'pesan' => "Kepada Yth. Bapak/Ibu Orang Tua/Wali Siswa,\n\nKami mengundang Bapak/Ibu untuk hadir pada pertemuan Paguyuban Orang Tua Murid yang akan dilaksanakan pada hari Sabtu, 12 Desember 2026 pukul 08.30 WIB di Aula Madrasah, dengan agenda evaluasi program KBM dan sosialisasi program kemitraan orang tua.\n\nKehadiran Bapak/Ibu sangat kami harapkan.",
        'target_type' => 'semua',
        'target_id' => NULL
    ],
    [
        'judul' => 'Pemberitahuan Penyaluran Bantuan PIP / KIP Madrasah Tahap II',
        'pesan' => "Diberitahukan kepada orang tua siswa penerima bantuan Program Indonesia Pintar (PIP) bahwa dana bantuan tahap 2 telah disalurkan. Bagi siswa yang terdaftar dapat melakukan konfirmasi pencairan di loket tata usaha madrasah dengan membawa fotokopi buku tabungan SimPel dan KTP orang tua.",
        'target_type' => 'semua',
        'target_id' => NULL
    ]
];

$stmtBlast = $pdo->prepare("INSERT INTO parent_blasts (sender_user_id, judul, pesan, target_type, target_id, created_at)
                            VALUES (?, ?, ?, ?, ?, ?)");
$stmtBlastRead = $pdo->prepare("INSERT IGNORE INTO parent_blast_reads (blast_id, parent_user_id, read_at)
                                VALUES (?, ?, NOW())");

foreach ($blastsData as $b) {
    $stmtBlast->execute([$adminId, $b['judul'], $b['pesan'], $b['target_type'], $b['target_id'], '2026-11-18 08:00:00']);
    $blastId = (int)$pdo->lastInsertId();

    foreach ($ortuUsers as $ou) {
        $stmtBlastRead->execute([$blastId, $ou['user_id']]);
    }
}
echo "Komunikasi Ortu berhasil disetting: " . count($ortuUsers) . " akun ortu, {$threadCounter} threads, 3 broadcasts.\n";


// =========================================================================
// 5. FITUR KURIKULUM (Living Curriculum / KSP / KURMA) (kurikulum_*)
// =========================================================================
echo "\n--- [5/11] Seeding Data Kurikulum & Kalender --- \n";

$kurDok = $pdo->query("SELECT id FROM kurikulum_dokumen WHERE id_tp = {$id_tp} LIMIT 1")->fetch();
$kurDokId = $kurDok ? (int)$kurDok->id : 1;

// Evaluasi Rapat
$pdo->query("DELETE FROM kurikulum_evaluasi_rapat WHERE dokumen_id = {$kurDokId}");
$stmtEvaluasi = $pdo->prepare("INSERT INTO kurikulum_evaluasi_rapat (
    dokumen_id, tanggal_rapat, pimpinan_rapat, komponen_terdampak, jenis_tindakan, uraian_evaluasi, tindak_lanjut, created_by, created_at
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

$evaluasiList = [
    [
        '2026-07-10', 'Neneng Habibah HL., S.Pd.I.', 'Struktur Kurikulum', 'dipertahankan',
        'Pengalokasian total JP intrakurikuler dan kokurikuler (P5-PPRA) 8 Dimensi Profil Lulusan dinilai telah seimbang dan selaras dengan juknis Kemenag.',
        'Melanjutkan alokasi beban mengajar guru sesuai SK Pembagian Tugas Semester Ganjil.',
        '2026-07-10 14:00:00'
    ],
    [
        '2026-09-15', 'Waka Kurikulum', 'Pembelajaran Berdiferensiasi', 'disempurnakan',
        'Hasil supervisi akademik menunjukkan sebagian guru mata pelajaran sains membutuhkan pendampingan asesmen diagnostik kognitif.',
        'Menyelenggarakan workshop internal In-House Training (IHT) penyusunan instrumen asesmen formatif berdiferensiasi pada bulan Oktober.',
        '2026-09-15 15:30:00'
    ],
    [
        '2026-10-20', 'Koordinator Projek P5', 'Kokurikuler (P5-PPRA)', 'disempurnakan',
        'Pelaksanaan projek tema Gaya Hidup Berkelanjutan berjalan efektif, namun perlu integrasi lebih erat dengan bank sampah desa sekitar.',
        'Menjalin MoU kemitraan dengan TPS3R Desa Sukamahi untuk penyaluran pupuk kompos hasil karya santri.',
        '2026-10-20 16:00:00'
    ],
    [
        '2026-11-15', 'Neneng Habibah HL., S.Pd.I.', 'Asesmen Sumatif (CBT)', 'disempurnakan',
        'Uji coba simulasi CBT berlangsung lancar dengan kehadiran 98% siswa dan respons server stabil di bawah 200ms.',
        'Menyiapkan cadangan genset dan router WiFi tambahan di laboratorium komputer untuk pelaksanaan ASAS Desember.',
        '2026-11-15 11:00:00'
    ]
];

foreach ($evaluasiList as $ev) {
    $stmtEvaluasi->execute([$kurDokId, $ev[0], $ev[1], $ev[2], $ev[3], $ev[4], $ev[5], $adminId, $ev[6]]);
}

// Kalender Pendidikan
$pdo->query("DELETE FROM kurikulum_kalender WHERE dokumen_id = {$kurDokId}");
$stmtKalender = $pdo->prepare("INSERT INTO kurikulum_kalender (dokumen_id, semester, tanggal_mulai, tanggal_selesai, kategori, uraian)
                               VALUES (?, ?, ?, ?, ?, ?)");

$kalenderEvents = [
    // SMT 1
    ['1', '2026-07-15', '2026-07-17', 'hari_besar', 'Masa Ta\'aruf Siswa Madrasah (MATSAMA) TA 2026/2027'],
    ['1', '2026-07-20', '2026-09-19', 'kbm_efektif', 'KBM Efektif Periode I Semester Ganjil'],
    ['1', '2026-08-17', '2026-08-17', 'hari_besar', 'Peringatan Hari Kemerdekaan Republik Indonesia Ke-81'],
    ['1', '2026-09-21', '2026-09-26', 'asesmen', 'Pelaksanaan Penilaian Tengah Semester (PTS) Ganjil'],
    ['1', '2026-09-28', '2026-10-03', 'kokurikuler', 'Pekan Projek Kokurikuler P5-PPRA Tahap 1'],
    ['1', '2026-10-22', '2026-10-22', 'hari_besar', 'Peringatan Hari Santri Nasional (Upacara & Istighosah)'],
    ['1', '2026-11-25', '2026-11-25', 'hari_besar', 'Peringatan Hari Guru Nasional'],
    ['1', '2026-11-30', '2026-12-10', 'asesmen', 'Asesmen Sumatif Akhir Semester (ASAS/PAS) Ganjil Berbasis CBT'],
    ['1', '2026-12-11', '2026-12-17', 'kokurikuler', 'Pekan Kreativitas Seni & Olahraga Santri (Classmeeting)'],
    ['1', '2026-12-19', '2026-12-19', 'rapor', 'Pembagian Buku Laporan Hasil Belajar (Rapor) Semester Ganjil'],
    ['1', '2026-12-21', '2027-01-02', 'libur', 'Libur Pembelajaran Akhir Semester Ganjil'],

    // SMT 2
    ['2', '2027-01-04', '2027-03-06', 'kbm_efektif', 'Awal Masuk KBM Efektif Semester Genap'],
    ['2', '2027-03-08', '2027-03-13', 'asesmen', 'Penilaian Tengah Semester (PTS) Genap'],
    ['2', '2027-06-07', '2027-06-17', 'asesmen', 'Asesmen Akhir Tahun (AAT/PAT) TA 2026/2027'],
    ['2', '2027-06-25', '2027-06-25', 'rapor', 'Pembagian Rapor Semester Genap & Penentuan Kenaikan Kelas']
];

foreach ($kalenderEvents as $ke) {
    $stmtKalender->execute([$kurDokId, $ke[0], $ke[1], $ke[2], $ke[3], $ke[4]]);
}

// Kokurikuler P5
$pdo->query("DELETE FROM kurikulum_kokurikuler WHERE dokumen_id = {$kurDokId}");
$stmtKoku = $pdo->prepare("INSERT INTO kurikulum_kokurikuler (
    dokumen_id, nama_program, tema, dimensi_dpl_json, panca_cinta_json, mapel_terkait,
    tingkat_sasaran, semester, alokasi_jp, bentuk_kegiatan, asesmen_ringkas, urutan
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$projekData = [
    [
        'Gaya Hidup Berkelanjutan: Bank Sampah & Pengomposan Organik Mandiri',
        'Gaya Hidup Berkelanjutan',
        json_encode(['Beriman, Bertakwa, Berakhlak Mulia', 'Gotong Royong', 'Bernalar Kritis']),
        json_encode(['Cinta Allah & Rasul', 'Cinta Lingkungan', 'Cinta Sesama']),
        'Biologi, Kimia, Fiqih, Bahasa Indonesia',
        'Fase E & F (Kelas X, XI, XII)',
        '1', 72,
        'Pekan Blok September & Oktober: Pemilahan sampah organik dan anorganik, pengolahan pupuk kompos cair dan padat.',
        'Penilaian rubrik portofolio produk pupuk kompos dan presentasi lembar kerja kelompok.',
        1
    ],
    [
        'Kearifan Lokal: Revitalisasi Seni Budaya Sunda & Literasi Manuskrip Cianjur',
        'Kearifan Lokal',
        json_encode(['Berkebinekaan Global', 'Kreatif', 'Mandiri']),
        json_encode(['Cinta Budaya', 'Cinta Tanah Air']),
        'Seni Budaya, Sejarah Kebudayaan Islam, Bahasa Sunda',
        'Fase E & F',
        '1', 48,
        'Pekan Seni & Budaya: Pelatihan memainkan alat musik tradisional degung/angklung dan penulisan antologi budaya Sunda.',
        'Penilaian unjuk kerja pagelaran seni dan rubrik penilaian esai sastra budaya.',
        2
    ],
    [
        'Kewirausahaan: Santripreneur Digital Berbasis Potensi Pertanian Lokal',
        'Kewirausahaan',
        json_encode(['Kreatif', 'Bernalar Kritis', 'Mandiri']),
        json_encode(['Cinta Kebaikan', 'Cinta Ilmu']),
        'Ekonomi, Informatika, Prakarya & Kewirausahaan, Matematika',
        'Fase F (Kelas XI & XII)',
        '2', 60,
        'Workshop branding produk, pengemasan kreatif hasil olahan pertanian warga, serta bazar digital madrasah.',
        'Laporan neraca keuangan sederhana bazar dan penilaian katalog produk digital.',
        3
    ]
];

foreach ($projekData as $pk) {
    $stmtKoku->execute([
        $kurDokId, $pk[0], $pk[1], $pk[2], $pk[3], $pk[4],
        $pk[5], $pk[6], $pk[7], $pk[8], $pk[9], $pk[10]
    ]);
}
echo "Kurikulum berhasil disetting: 4 evaluasi rapat, 15 kalender pendidikan, 3 program kokurikuler P5.\n";


// =========================================================================
// 6. FITUR E-LEARNING (Materi, Tugas, Log, Struktur Kelas, Ekstra)
// =========================================================================
echo "\n--- [6/11] Seeding Data E-Learning & Kelas --- \n";

$pdo->query("DELETE FROM log_materi");
$pdo->query("DELETE FROM kelas_jadwal_materi");
$pdo->query("DELETE FROM kelas_materi");

$materiData = [
    [
        'MTK-X-01', 8, 'Persamaan dan Pertidaksamaan Nilai Mutlak Satu Variabel',
        '<p>Materi ini membahas konsep nilai mutlak, sifat-sifat persamaan nilai mutlak linear satu variabel, serta penerapannya dalam menyelesaikan masalah kontekstual sehari-hari.</p><ul><li>Definisi fungsi nilai mutlak</li><li>Sifat-sifat dasar persamaan nilai mutlak</li><li>Contoh soal dan pembahasan sistematis</li></ul>',
        1, 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
    ],
    [
        'MTK-TGS-01', 8, 'Tugas Mandiri 1: Pemecahan Masalah Pertidaksamaan Nilai Mutlak',
        '<p>Kerjakan soal latihan pada buku paket halaman 45 nomor 1 s/d 5. Tuliskan langkah pengerjaan dengan rapi pada kertas bergaris, lalu foto dan unggah hasil pekerjaan kalian di sini.</p>',
        2, ''
    ],
    [
        'BIND-X-01', 6, 'Menyusun Teks Laporan Hasil Observasi (LHO) yang Objektif',
        '<p>Teks Laporan Hasil Observasi adalah teks yang memberikan informasi secara umum tentang sesuatu berdasarkan fakta dari hasil pengamatan secara langsung.</p><p>Struktur teks LHO meliputi: 1) Pernyataan umum/klasifikasi, 2) Deskripsi bagian, 3) Deskripsi manfaat/kesimpulan.</p>',
        1, ''
    ],
    [
        'BIND-TGS-01', 6, 'Tugas Observasi Lapangan: Mengamati Ekosistem Kebun Madrasah',
        '<p>Amatilah salah satu tanaman atau ekosistem yang ada di halaman madrasah atau lingkungan rumah. Susunlah sebuah teks laporan hasil observasi minimal 3 paragraf sesuai kaidah kebahasaan baku.</p>',
        2, ''
    ],
    [
        'BING-XI-01', 7, 'Analytical Exposition Text: Formulating Arguments and Theses',
        '<p>An analytical exposition is a type of spoken or written text that is intended to persuade the listeners or readers that something is in the case. It evaluates a topic or issue critically.</p><p>Key components: Thesis statement, arguments supported by facts, and reiteration/conclusion.</p>',
        1, ''
    ],
    [
        'FQH-X-01', 2, 'Konsep Fiqih Muamalah: Akad Jual Beli dan Larangan Riba',
        '<p>Pembahasan meliputi rukun dan syarat sah jual beli menurut madzhab Syafi\'i, jenis-jenis khiyar (khiyar majelis, khiyar syarat, khiyar aib), serta bahaya praktik riba dan solusinya dalam transaksi syariah modern.</p>',
        1, ''
    ],
    [
        'QH-X-01', 1, 'Kajian Surah Al-Hujurat Ayat 10-13: Ukhuwah dan Toleransi Antarumat',
        '<p>Penjelasan tafsir tahlili mengenai persaudaraan sesama muslim (ukhuwah islamiyah), larangan mencela atau merendahkan orang lain, serta hikmah diciptakannya manusia berbangsa-bangsa dan bersuku-suku.</p>',
        1, ''
    ],
    [
        'BIO-XI-01', 12, 'Struktur Sel Hewan dan Tumbuhan Serta Transpor Membran',
        '<p>Membedakan organel-organel sel prokariotik dan eukariotik, fungsi mitokondria, kloroplas, ribosom, dan badan golgi, serta mekanisme difusi terfasilitasi dan osmosis larutan hipotonik-hipertonik.</p>',
        1, ''
    ]
];

$stmtMateri = $pdo->prepare("INSERT INTO kelas_materi (
    id_tp, id_smt, kode_materi, id_guru, materi_kelas, id_mapel, kode_mapel,
    judul_materi, isi_materi, file, link_file, tgl_mulai, created_on, status, youtube, jenis
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL, NOW(), NOW(), 1, ?, ?)");

$stmtKJM = $pdo->prepare("INSERT INTO kelas_jadwal_materi (id_kjm, id_tp, id_smt, id_materi, id_mapel, id_kelas, jadwal_materi, jenis)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

$stmtLogMateri = $pdo->prepare("INSERT INTO log_materi (
    id_log, log_time, id_siswa, jam_ke, id_materi, id_mapel, log_type, log_desc,
    text, file, nilai, catatan, address, agent, device, finish_time
) VALUES (?, ?, ?, 1, ?, ?, ?, ?, ?, NULL, ?, ?, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', 'Desktop / Chrome', ?)");

$materiIds = [];
foreach ($materiData as $md) {
    $mapelId = $md[1];
    $mapelObj = $pdo->query("SELECT kode FROM master_mapel WHERE id_mapel = {$mapelId}")->fetch();
    $kodeMapel = $mapelObj ? $mapelObj->kode : 'MAPEL';

    $targetKelas = [];
    foreach ($kelasList as $kls) {
        $targetKelas[] = (string)$kls->id_kelas;
    }
    $materiKelasStr = serialize($targetKelas);

    $stmtMateri->execute([
        $id_tp, $id_smt, $md[0], $guruUtamaId, $materiKelasStr,
        $mapelId, $kodeMapel, $md[2], $md[3], $md[5], $md[4]
    ]);
    $newMateriId = (int)$pdo->lastInsertId();
    $materiIds[] = [
        'id' => $newMateriId,
        'mapel_id' => $mapelId,
        'jenis' => $md[4],
        'judul' => $md[2]
    ];

    foreach (array_slice($kelasList, 0, 4) as $kls) {
        $kjmId = sprintf('%d%d%d%d', $id_tp, $id_smt, $kls->id_kelas, $newMateriId);
        $stmtKJM->execute([$kjmId, $id_tp, $id_smt, $newMateriId, $mapelId, $kls->id_kelas, '2026-08-15', $md[4]]);
    }
}

$logCounter = 0;
foreach ($materiIds as $mItem) {
    for ($si = 0; $si < min(15, count($siswaList)); $si++) {
        $sTarget = $siswaList[$si];
        $logId = sprintf('LOG-%04d-%04d-%02d', $mItem['id'], $sTarget->id_siswa, rand(10, 99));
        $logTime = sprintf('2026-08-%02d %02d:%02d:00', rand(16, 25), rand(8, 16), rand(10, 50));
        $logType = ($mItem['jenis'] == 2) ? 2 : 1;
        $logDesc = ($mItem['jenis'] == 2) ? 'Menyelesaikan dan mengunggah lembar jawaban tugas' : 'Membuka dan membaca modul materi pembelajaran';
        $jawabanText = ($mItem['jenis'] == 2) ? 'Jawaban telah dikerjakan dengan lengkap sesuai instruksi soal buku paket nomor 1 sampai 5.' : '';
        $nilaiVal = ($mItem['jenis'] == 2) ? (string)rand(82, 98) : '100';
        $catatanGuru = ($mItem['jenis'] == 2) ? 'Hasil pengerjaan sangat rapi, langkah kalkulasi runut dan tepat. Pertahankan!' : '';

        $stmtLogMateri->execute([
            $logId, $logTime, $sTarget->id_siswa, (string)$mItem['id'],
            $mItem['mapel_id'], $logType, $logDesc, $jawabanText,
            $nilaiVal, $catatanGuru, $logTime
        ]);
        $logCounter++;
    }
}
echo "E-Learning berhasil disetting: " . count($materiIds) . " materi & tugas, {$logCounter} log aktivitas siswa.\n";

// Catatan Mapel & Wali
$pdo->query("DELETE FROM kelas_catatan_mapel");
$pdo->query("DELETE FROM kelas_catatan_wali");

$stmtCatMapel = $pdo->prepare("INSERT INTO kelas_catatan_mapel (id_tp, id_smt, type, id_mapel, id_kelas, id_guru, level, tgl, text, readed, jml)
                               VALUES (?, ?, 1, ?, ?, ?, '0', NOW(), ?, '1', 1)");
$stmtCatWali = $pdo->prepare("INSERT INTO kelas_catatan_wali (id_tp, id_smt, type, level, tgl, id_siswa, id_kelas, text, readed, jml)
                             VALUES (?, ?, 1, '0', NOW(), ?, ?, ?, '1', 1)");

foreach (array_slice($kelasList, 0, 4) as $kls) {
    $stmtCatMapel->execute([
        $id_tp, $id_smt, 8, $kls->id_kelas, $guruUtamaId,
        "Seluruh siswa kelas {$kls->nama_kelas} dimohon mengulang kembali rumus pertidaksamaan sebelum kuis pekan depan."
    ]);
}

for ($i = 0; $i < min(10, count($siswaList)); $i++) {
    $sTarget = $siswaList[$i];
    $stmtCatWali->execute([
        $id_tp, $id_smt, $sTarget->id_siswa, $sTarget->id_kelas,
        "Ananda {$sTarget->nama} menunjukkan peningkatan motivasi belajar dan kedisiplinan yang sangat baik di semester ini."
    ]);
}

// Struktur Kelas
$pdo->query("DELETE FROM kelas_struktur");
$stmtStruktur = $pdo->prepare("INSERT INTO kelas_struktur (
    id_kelas, ketua, wakil_ketua, sekretaris_1, sekretaris_2, bendahara_1, bendahara_2,
    sie_ekstrakurikuler, sie_upacara, sie_olahraga, sie_keagamaan, sie_keamanan,
    sie_ketertiban, sie_kebersihan, sie_keindahan, sie_kesehatan, sie_kekeluargaan, sie_humas
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

foreach (array_slice($kelasList, 0, 4) as $kls) {
    $siswaInKelas = $pdo->query("SELECT s.id_siswa FROM master_siswa s 
                                 JOIN kelas_siswa ks ON s.id_siswa = ks.id_siswa 
                                 WHERE ks.id_kelas = {$kls->id_kelas} AND ks.id_tp = {$id_tp} AND ks.id_smt = {$id_smt} 
                                 LIMIT 17")->fetchAll();
    if (count($siswaInKelas) >= 6) {
        $sIds = array_map(function($r) { return (int)$r->id_siswa; }, $siswaInKelas);
        while (count($sIds) < 17) {
            $sIds[] = $sIds[0];
        }
        $stmtStruktur->execute([
            $kls->id_kelas,
            $sIds[0], $sIds[1], $sIds[2], $sIds[3], $sIds[4], $sIds[5],
            $sIds[6], $sIds[7], $sIds[8], $sIds[9], $sIds[10],
            $sIds[11], $sIds[12], $sIds[13], $sIds[14], $sIds[15], $sIds[16]
        ]);
    }
}

// Ekstrakurikuler
$pdo->query("DELETE FROM kelas_ekstra");
$stmtKelasEkstra = $pdo->prepare("INSERT INTO kelas_ekstra (id_kelas_ekstra, id_tp, id_smt, id_kelas, ekstra)
                                  VALUES (?, ?, ?, ?, ?)");

$ekstraMaster = $pdo->query("SELECT id_ekstra FROM master_ekstra")->fetchAll();
$ekstraIds = array_map(function($e) { return (string)$e->id_ekstra; }, $ekstraMaster);

foreach ($kelasList as $kls) {
    $idKe = sprintf('%d%d%d', $id_tp, $id_smt, $kls->id_kelas);
    $ekstraSerialized = serialize($ekstraIds);
    $stmtKelasEkstra->execute([$idKe, $id_tp, $id_smt, $kls->id_kelas, $ekstraSerialized]);
}

// Hari Efektif
$pdo->query("DELETE FROM master_hari_efektif");
$stmtHE = $pdo->prepare("INSERT INTO master_hari_efektif (id_hari_efektif, jml_hari_efektif) VALUES (?, ?)");
$stmtHE->execute([1, 14]); // Juli
$stmtHE->execute([2, 21]); // Agustus
$stmtHE->execute([3, 22]); // September
$stmtHE->execute([4, 22]); // Oktober
$stmtHE->execute([5, 21]); // November
$stmtHE->execute([6, 13]); // Desember
echo "Struktur kelas, ekstrakurikuler, dan hari efektif berhasil disetting.\n";


// =========================================================================
// 7. FITUR RAPOR & PENILAIAN (rapor_*)
// =========================================================================
echo "\n--- [7/11] Seeding Data Rapor & Penilaian --- \n";

// Rapor Admin Setting
$pdo->query("DELETE FROM rapor_admin_setting WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$stmtRaporSet = $pdo->prepare("INSERT INTO rapor_admin_setting (
    id_tp, id_smt, kkm_tunggal, kkm, bobot_ph, bobot_pts, bobot_pas, bobot_absen,
    tgl_rapor_akhir, tgl_rapor_kelas_akhir, tgl_rapor_pts, nip_kepsek, nip_walikelas
) VALUES (?, ?, 1, 75, 40, 30, 30, 0, '19 Desember 2026', '19 Desember 2026', '26 September 2026', 1, 1)");
$stmtRaporSet->execute([$id_tp, $id_smt]);

// KKM
$pdo->query("DELETE FROM rapor_kkm WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$stmtKKM = $pdo->prepare("INSERT INTO rapor_kkm (kkm, bobot_ph, bobot_pts, bobot_pas, bobot_absen, beban_jam, id_tp, id_smt, jenis, id_kelas, id_mapel)
                          VALUES (75, 40, 30, 30, 0, 2, ?, ?, 1, ?, ?)");
foreach ($kelasList as $kls) {
    foreach (array_slice($mapelList, 0, 10) as $mpl) {
        $stmtKKM->execute([$id_tp, $id_smt, $kls->id_kelas, $mpl->id_mapel]);
    }
}

// Capaian Pembelajaran (KIKD)
$pdo->query("DELETE FROM rapor_kikd WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$stmtKIKD = $pdo->prepare("INSERT INTO rapor_kikd (id_mapel_kelas, aspek, id_tp, id_smt, materi_kikd)
                           VALUES (?, ?, ?, ?, ?)");

$cpMateri = [
    1 => 'Memahami dan menganalisis makna ayat-ayat tentang toleransi, ukhuwah, dan kemanusiaan',
    2 => 'Menjelaskan ketentuan fikih muamalah kontemporer mengenai akad jual beli dan larangan riba',
    3 => 'Menganalisis prinsip-prinsip asmaul husna dalam pembentukan akhlak karimah di era modern',
    6 => 'Menyusun teks laporan hasil observasi dan teks eksposisi secara kritis dan logis',
    7 => 'Menganalisis fungsi sosial, struktur teks, dan unsur kebahasaan analytical exposition',
    8 => 'Menyelesaikan masalah kontekstual yang berkaitan dengan persamaan kuadrat dan nilai mutlak'
];

foreach ($kelasList as $kls) {
    foreach ($cpMateri as $mplId => $cpText) {
        $idMapelKelas = $mplId . $kls->id_kelas;
        $stmtKIKD->execute([$idMapelKelas, 1, $id_tp, $id_smt, $cpText]);
        $stmtKIKD->execute([$idMapelKelas, 2, $id_tp, $id_smt, "Mempraktikkan dan mengomunikasikan hasil karya terkait {$cpText}"]);
    }
}

// Nilai Harian, PTS, Akhir
$pdo->query("DELETE FROM rapor_nilai_harian WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$pdo->query("DELETE FROM rapor_nilai_pts WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$pdo->query("DELETE FROM rapor_nilai_akhir WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");

$stmtNH = $pdo->prepare("INSERT INTO rapor_nilai_harian (
    id_siswa, id_mapel, id_kelas, id_tp, id_smt,
    p1, p2, p3, p4, p_rata_rata, p_predikat, p_deskripsi,
    k1, k2, k3, k4, k_rata_rata, k_predikat, k_deskripsi
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmtNPTS = $pdo->prepare("INSERT INTO rapor_nilai_pts (id_mapel, id_kelas, id_siswa, id_tp, id_smt, nilai, predikat)
                           VALUES (?, ?, ?, ?, ?, ?, ?)");

$stmtNA = $pdo->prepare("INSERT INTO rapor_nilai_akhir (id_mapel, id_kelas, id_siswa, id_tp, id_smt, nilai, akhir, predikat)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

$sampleStudents = array_slice($siswaList, 0, 50);
$sampleMapels = array_slice($mapelList, 0, 8);

foreach ($sampleStudents as $s) {
    foreach ($sampleMapels as $mpl) {
        $p1 = rand(76, 95);
        $p2 = rand(75, 96);
        $p3 = rand(78, 98);
        $p4 = rand(77, 94);
        $pAvg = round(($p1 + $p2 + $p3 + $p4) / 4);
        $pPred = ($pAvg >= 90) ? 'A' : (($pAvg >= 80) ? 'B' : 'C');
        $pDesk = "Menunjukkan penguasaan materi yang " . ($pPred === 'A' ? 'sangat baik' : 'baik') . " dalam memahami kompetensi dasar mata pelajaran {$mpl->nama_mapel}.";

        $k1 = rand(76, 94);
        $k2 = rand(75, 95);
        $k3 = rand(78, 96);
        $k4 = rand(76, 95);
        $kAvg = round(($k1 + $k2 + $k3 + $k4) / 4);
        $kPred = ($kAvg >= 90) ? 'A' : (($kAvg >= 80) ? 'B' : 'C');
        $kDesk = "Sangat terampil dan aktif dalam menyelesaikan tugas praktik dan unjuk kerja mata pelajaran {$mpl->nama_mapel}.";

        $stmtNH->execute([
            $s->id_siswa, $mpl->id_mapel, $s->id_kelas, $id_tp, $id_smt,
            (string)$p1, (string)$p2, (string)$p3, (string)$p4, (string)$pAvg, $pPred, $pDesk,
            (string)$k1, (string)$k2, (string)$k3, (string)$k4, (string)$kAvg, $kPred, $kDesk
        ]);

        $ptsVal = rand(75, 96);
        $ptsPred = ($ptsVal >= 90) ? 'A' : (($ptsVal >= 80) ? 'B' : 'C');
        $stmtNPTS->execute([$mpl->id_mapel, $s->id_kelas, $s->id_siswa, $id_tp, $id_smt, $ptsVal, $ptsPred]);

        $pasVal = rand(76, 97);
        $naVal = round(($pAvg * 0.4) + ($ptsVal * 0.3) + ($pasVal * 0.3));
        $naPred = ($naVal >= 90) ? 'A' : (($naVal >= 80) ? 'B' : 'C');
        $stmtNA->execute([$mpl->id_mapel, $s->id_kelas, $s->id_siswa, $id_tp, $id_smt, $naVal, $naVal, $naPred]);
    }
}
echo "Nilai Harian, PTS, dan Rapor Akhir berhasil digenerate untuk siswa.\n";

// Sikap, Fisik, Prestasi, Ekstra, Catatan Wali, Kenaikan
$pdo->query("DELETE FROM rapor_nilai_sikap WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$pdo->query("DELETE FROM rapor_fisik WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$pdo->query("DELETE FROM rapor_prestasi WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$pdo->query("DELETE FROM rapor_nilai_ekstra WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$pdo->query("DELETE FROM rapor_catatan_wali WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$pdo->query("DELETE FROM rapor_naik WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");

$stmtNilaiSikap = $pdo->prepare("INSERT INTO rapor_nilai_sikap (id_siswa, id_kelas, id_tp, id_smt, jenis, nilai, deskripsi)
                                 VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmtFisik = $pdo->prepare("INSERT INTO rapor_fisik (id_kelas, id_siswa, id_tp, id_smt, kondisi, tinggi, berat)
                            VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmtPrestasi = $pdo->prepare("INSERT INTO rapor_prestasi (id_kelas, id_siswa, id_tp, id_smt, ranking, deskripsi, p1, p1_desk, p2, p2_desk, p3, p3_desk)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmtNilaiEkstra = $pdo->prepare("INSERT INTO rapor_nilai_ekstra (id_ekstra, id_kelas, id_siswa, id_tp, id_smt, nilai, predikat, deskripsi)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmtCatatanWali = $pdo->prepare("INSERT INTO rapor_catatan_wali (id_tp, id_smt, id_kelas, id_siswa, nilai, deskripsi)
                                  VALUES (?, ?, ?, ?, NULL, ?)");
$stmtNaik = $pdo->prepare("INSERT INTO rapor_naik (id_naik, id_tp, id_smt, id_siswa, naik)
                           VALUES (?, ?, ?, ?, 1)
                           ON DUPLICATE KEY UPDATE naik = 1");

foreach ($sampleStudents as $idx => $s) {
    $stmtNilaiSikap->execute([
        $s->id_siswa, $s->id_kelas, $id_tp, $id_smt, 1,
        serialize(['A']), 'Selalu berdoa sebelum dan sesudah belajar, taat beribadah shalat berjamaah, dan bertoleransi tinggi.'
    ]);
    $stmtNilaiSikap->execute([
        $s->id_siswa, $s->id_kelas, $id_tp, $id_smt, 2,
        serialize(['A']), 'Menunjukkan sikap santun, disiplin, peduli sesama teman, serta bertanggung jawab terhadap tugas.'
    ]);

    $kondisiArr = [
        'pendengaran' => 'Baik / Normal',
        'penglihatan' => 'Baik / Normal',
        'gigi' => 'Bersih & Sehat'
    ];
    $tinggi = rand(155, 175);
    $berat = rand(45, 68);
    $stmtFisik->execute([$s->id_kelas, $s->id_siswa, $id_tp, $id_smt, serialize($kondisiArr), $tinggi, $berat]);

    $rank = ($idx % 25) + 1;
    $p1 = ($rank <= 3) ? "Juara {$rank} Umum Kelas" : "Keaktifan Forum Belajar";
    $p1Desk = ($rank <= 3) ? "Meraih peringkat {$rank} dengan rata-rata nilai unggul" : "Aktif dalam diskusi dan proyek kelas";
    $stmtPrestasi->execute([
        $s->id_kelas, $s->id_siswa, $id_tp, $id_smt, $rank,
        "Peringkat {$rank} di kelas {$s->nama_kelas}",
        $p1, $p1Desk,
        ($rank == 1 ? "Juara 1 KSM Kabupaten" : ""), ($rank == 1 ? "Kompetisi Sains Madrasah Matematika" : ""),
        "", ""
    ]);

    $stmtNilaiEkstra->execute([1, $s->id_kelas, $s->id_siswa, $id_tp, $id_smt, 90, 'A', 'Sangat aktif dalam kegiatan kepramukaan dan kepemimpinan']);
    $stmtNilaiEkstra->execute([3, $s->id_kelas, $s->id_siswa, $id_tp, $id_smt, 92, 'A', 'Mampu melafalkan bacaan Al-Quran secara tartil dan fasih']);

    $stmtCatatanWali->execute([
        $id_tp, $id_smt, $s->id_kelas, $s->id_siswa,
        "Pertahankan motivasi dan ketekunan belajarmu. Teruslah menjadi teladan akhlak mulia dan raih cita-citamu setinggi langit!"
    ]);

    $idNaik = (int)($id_tp . $id_smt . $s->id_siswa);
    $stmtNaik->execute([$idNaik, $id_tp, $id_smt, $s->id_siswa]);
}
echo "Sikap, Fisik, Prestasi, Ekstra, dan Catatan Wali Rapor berhasil digenerate.\n";


// =========================================================================
// 8. FITUR BUKU INDUK & DATA ALUMNI
// =========================================================================
echo "\n--- [8/11] Seeding Data Buku Induk & Alumni --- \n";

$golDarahList = ['A', 'B', 'AB', 'O'];
$kegemaranList = ['Membaca buku sejarah Islam', 'Olahraga futsal dan renang', 'Seni kaligrafi Arab', 'Fotografi & videografi', 'Koding & robotika sederhana'];
$bahasaList = ['Bahasa Indonesia & Sunda', 'Bahasa Indonesia & Sunda', 'Bahasa Indonesia, Sunda & Arab'];
$kampusList = ['UIN Sunan Gunung Djati Bandung', 'Institut Pertanian Bogor (IPB)', 'Universitas Padjadjaran (UNPAD)', 'UIN Syarif Hidayatullah Jakarta', 'Universitas Pendidikan Indonesia (UPI)'];

$stmtBukuInduk = $pdo->prepare("UPDATE buku_induk SET 
    nama_panggilan = ?, bahasa = ?, gol_darah = ?, kegemaran = ?,
    agama_ayah = 'Islam', penghasilan_ayah = 'Rp 2.500.000 - Rp 5.000.000',
    agama_ibu = 'Islam', penghasilan_ibu = 'Ibu Rumah Tangga',
    status = 1
WHERE id_siswa = ?");

foreach ($siswaList as $s) {
    $panggilan = explode(' ', $s->nama)[0];
    $gd = $golDarahList[rand(0, 3)];
    $kg = $kegemaranList[rand(0, count($kegemaranList) - 1)];
    $bh = $bahasaList[rand(0, count($bahasaList) - 1)];

    $stmtBukuInduk->execute([$panggilan, $bh, $gd, $kg, $s->id_siswa]);
}

$stmtAlumni = $pdo->prepare("UPDATE buku_induk SET 
    status = 2,
    tahun_lulus = '2025',
    kelas_akhir = 'XII-A',
    no_ijazah = ?,
    lanjut_ke = ?,
    catatan_penting = 'Alumni berprestasi, telah lulus dengan predikat Memuaskan.'
WHERE id_siswa = ?");

for ($ai = 0; $ai < min(12, count($siswaList)); $ai++) {
    $alumniSiswa = $siswaList[count($siswaList) - 1 - $ai];
    $noIjazah = sprintf('DN-01/M-MA/13/%07d', 1045000 + $ai);
    $lanjutKe = $kampusList[$ai % count($kampusList)];
    $stmtAlumni->execute([$noIjazah, $lanjutKe, $alumniSiswa->id_siswa]);
}
echo "Buku induk dan riwayat alumni berhasil diperbarui.\n";


// =========================================================================
// 9. FITUR JADWAL GENERATOR RULES & CBT RUANG
// =========================================================================
echo "\n--- [9/11] Seeding Aturan Jadwal & CBT Ruang --- \n";

// Jadwal rules
$pdo->query("DELETE FROM jadwal_generator_rules WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$stmtRules = $pdo->prepare("INSERT INTO jadwal_generator_rules (id_tp, id_smt, id_guru, rule_type, target_value, keterangan)
                           VALUES (?, ?, ?, ?, ?, ?)");

if (!empty($guruList[0]->id_guru)) {
    $stmtRules->execute([$id_tp, $id_smt, $guruList[0]->id_guru, 'guru_hari_off', '5', 'Hari Jumat libur mengajar/studi lanjut pascasarjana']);
    $stmtRules->execute([$id_tp, $id_smt, $guruList[0]->id_guru, 'guru_max_jam_hari', '6', 'Maksimal 6 jam pelajaran dalam satu hari']);
}
if (!empty($guruList[1]->id_guru)) {
    $stmtRules->execute([$id_tp, $id_smt, $guruList[1]->id_guru, 'mapel_jam_pagi', '8', 'Mata Pelajaran Matematika diprioritaskan jam 1-4 pagi']);
}

// CBT Ruang
$pdo->query("DELETE FROM cbt_kelas_ruang WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$stmtKelasRuang = $pdo->prepare("INSERT INTO cbt_kelas_ruang (id_kelas_ruang, id_kelas, id_ruang, id_sesi, id_tp, id_smt, set_siswa)
                                 VALUES (?, ?, ?, 1, ?, ?, 1)");

$ruangList = $pdo->query("SELECT id_ruang FROM cbt_ruang LIMIT 4")->fetchAll();
foreach ($kelasList as $idx => $kls) {
    $ruangId = !empty($ruangList[$idx % count($ruangList)]->id_ruang) ? (int)$ruangList[$idx % count($ruangList)]->id_ruang : 1;
    $idKr = sprintf('%d%d%d%d', $id_tp, $id_smt, $kls->id_kelas, $ruangId);
    $stmtKelasRuang->execute([$idKr, $kls->id_kelas, $ruangId, $id_tp, $id_smt]);
}

// CBT Rekap & Rekap Nilai
$pdo->query("DELETE FROM cbt_rekap_nilai WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");
$pdo->query("DELETE FROM cbt_rekap WHERE id_tp = {$id_tp} AND id_smt = {$id_smt}");

$cbtJadwals = $pdo->query("SELECT * FROM cbt_jadwal LIMIT 3")->fetchAll();
$stmtCbtRekap = $pdo->prepare("INSERT INTO cbt_rekap (
    id_tp, tp, id_smt, smt, id_jadwal, id_jenis, kode_jenis, id_bank, bank_kelas, bank_kode, bank_level,
    id_mapel, nama_mapel, kode, tgl_mulai, tgl_selesai, tampil_pg, jawaban_pg, tampil_esai, jawaban_esai,
    bobot_pg, bobot_esai, id_guru, nama_guru, nama_kelas
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 10, ?, ?, ?, ?, ?, 40, '', 5, '', 70, 30, ?, ?, ?)");

$stmtCbtRekapNilai = $pdo->prepare("INSERT INTO cbt_rekap_nilai (
    id_jadwal, id_tp, tp, id_smt, smt, id_jenis, kode_jenis, id_bank, id_mapel, id_siswa, id_kelas, kelas,
    mulai, selesai, durasi, bobot_pg, jawaban_pg, nilai_pg, bobot_esai, jawaban_esai, nilai_esai, id_guru,
    nama_siswa, no_peserta
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '07:30:00', '09:00:00', '90 menit', 70, '', ?, 30, '', ?, ?, ?, ?)");

foreach ($cbtJadwals as $cj) {
    $bankSoal = $pdo->query("SELECT * FROM cbt_bank_soal WHERE id_bank = {$cj->id_bank}")->fetch();
    $namaMapel = 'Mata Pelajaran Ujian';
    $mapelId = 8;
    if ($bankSoal && !empty($bankSoal->id_mapel)) {
        $mapelId = (int)$bankSoal->id_mapel;
        $mObj = $pdo->query("SELECT nama_mapel FROM master_mapel WHERE id_mapel = {$mapelId}")->fetch();
        if ($mObj) $namaMapel = $mObj->nama_mapel;
    }

    $stmtCbtRekap->execute([
        $id_tp, $tahun_tp, $id_smt, $smt->smt, (string)$cj->id_jadwal, (string)$cj->id_jenis, 'ASAS',
        (string)$cj->id_bank, serialize([1, 2, 3]), 'BANK-01', (string)$mapelId, $namaMapel, 'KODE-ASAS',
        $cj->tgl_mulai, $cj->tgl_selesai, (string)$guruUtamaId, (!empty($guruList[0]->nama_guru) ? $guruList[0]->nama_guru : 'Guru'),
        serialize(['X-A', 'X-B'])
    ]);

    for ($si = 0; $si < min(20, count($siswaList)); $si++) {
        $st = $siswaList[$si];
        $nilaiPg = rand(55, 70);
        $nilaiEsai = rand(20, 30);
        $noPeserta = 'P-2026-' . $st->nis;

        $stmtCbtRekapNilai->execute([
            $cj->id_jadwal, $id_tp, $tahun_tp, $id_smt, $smt->smt, $cj->id_jenis, 'ASAS',
            $cj->id_bank, $mapelId, $st->id_siswa, $st->id_kelas, $st->nama_kelas,
            (string)$nilaiPg, (string)$nilaiEsai, $guruUtamaId, $st->nama, $noPeserta
        ]);
    }
}
echo "Jadwal Generator rules, CBT ruang, dan rekap nilai CBT berhasil disetting.\n";


// =========================================================================
// 10. FITUR PENGUMUMAN & POST FEED SOSIAL (post, post_comments, post_reply)
// =========================================================================
echo "\n--- [10/11] Seeding Post Feed & Interaksi Komentar --- \n";

$pdo->query("DELETE FROM post_reply");
$pdo->query("DELETE FROM post_comments");
$pdo->query("DELETE FROM post");

$stmtPost = $pdo->prepare("INSERT INTO post (dari, dari_group, kepada, text, tanggal, updated)
                           VALUES (?, ?, ?, ?, ?, ?)");
$stmtComment = $pdo->prepare("INSERT INTO post_comments (id_post, dari, dari_group, text, tanggal, updated, type)
                              VALUES (?, ?, ?, ?, ?, ?, '1')");
$stmtReply = $pdo->prepare("INSERT INTO post_reply (id_comment, dari, dari_group, text, tanggal, updated, type)
                            VALUES (?, ?, ?, ?, ?, ?, '1')");

$posts = [
    [
        'dari' => $adminId, 'group' => 1,
        'text' => '<p><strong>[PENGUMUMAN RESMI]</strong> Jadwal Ujian Asesmen Sumatif Akhir Semester (ASAS) Ganjil TA 2026/2027 telah dirilis. Ujian akan dimulai serentak pada hari Senin, 30 November 2026 pukul 07.30 WIB. Pastikan seluruh siswa sudah memeriksa ruang dan sesi masing-masing melalui menu <em>Jadwal Ujian</em>.</p>',
        'tgl' => '2026-11-20 08:00:00',
        'comments' => [
            ['dari' => $guruUtamaUserId, 'group' => 2, 'text' => 'Kisi-kisi dan materi pengayaan sudah diunggah di menu E-Learning, silakan anak-anak pelajari dengan seksama.', 'reply' => 'Terima kasih informasinya Bapak Guru!'],
            ['dari' => (!empty($siswaList[0]->id_siswa) ? $siswaList[0]->id_siswa : 10), 'group' => 3, 'text' => 'Bismillah, siap menghadapi ujian. Mohon doanya Bapak/Ibu guru.', 'reply' => 'Aamiin ya rabbal alamin, semoga sukses dan lancar!']
        ]
    ],
    [
        'dari' => $guruUtamaUserId, 'group' => 2,
        'text' => '<p>Selamat atas keberhasilan ananda <strong>Muhammad Fadhil Al-Farizi</strong> dan tim yang telah meraih <em>Juara 1 Lomba Sains & Madrasah Innovation Award 2026</em> tingkat Provinsi Jawa Barat. Prestasi membanggakan untuk almamater tercinta!</p>',
        'tgl' => '2026-11-22 10:15:00',
        'comments' => [
            ['dari' => $adminId, 'group' => 1, 'text' => 'Barakallah, selamat untuk ananda dan para guru pembimbing. Madrasah Hebat Bermartabat!', 'reply' => 'Terima kasih atas dukungan penuh pimpinan madrasah.'],
            ['dari' => (!empty($siswaList[1]->id_siswa) ? $siswaList[1]->id_siswa : 11), 'group' => 3, 'text' => 'Keren banget, selamat untuk teman-teman!', 'reply' => '']
        ]
    ],
    [
        'dari' => $adminId, 'group' => 1,
        'text' => '<p>Pemberitahuan kepada seluruh pengurus kelas (Ketua, Sekretaris, Bendahara): Rapat koordinasi classmeeting dan persiapan pameran karya P5-PPRA akan diselenggarakan besok Rabu jam 14.00 WIB di ruang multimedia.</p>',
        'tgl' => '2026-11-24 13:00:00',
        'comments' => [
            ['dari' => (!empty($siswaList[2]->id_siswa) ? $siswaList[2]->id_siswa : 12), 'group' => 3, 'text' => 'Siap hadir tepat waktu dari perwakilan kelas X-A.', 'reply' => '']
        ]
    ]
];

$allKelasLabels = array_map(function($k) { return $k->nama_kelas; }, $kelasList);
$kepadaSerialized = serialize($allKelasLabels);

foreach ($posts as $p) {
    $stmtPost->execute([$p['dari'], $p['group'], $kepadaSerialized, $p['text'], $p['tgl'], $p['tgl']]);
    $pId = (int)$pdo->lastInsertId();

    foreach ($p['comments'] as $c) {
        $cTgl = date('Y-m-d H:i:s', strtotime($p['tgl'] . ' +1 hour'));
        $stmtComment->execute([$pId, $c['dari'], $c['group'], $c['text'], $cTgl, $cTgl]);
        $cId = (int)$pdo->lastInsertId();

        if (!empty($c['reply'])) {
            $rTgl = date('Y-m-d H:i:s', strtotime($cTgl . ' +20 minutes'));
            $stmtReply->execute([$cId, $adminId, 1, $c['reply'], $rTgl, $rTgl]);
        }
    }
}
echo "Post feed pengumuman sosial dan komentar interaktif berhasil dibuat.\n";

// B. Update running text
$pdo->query("UPDATE running_text SET text = 'SELAMAT DATANG DI SISTEM INFORMASI AKADEMIK & E-LEARNING TERPADU' WHERE id_text = 1");
$pdo->query("UPDATE running_text SET text = 'PENILAIAN AKHIR SEMESTER (ASAS) GANJIL DIMULAI 30 NOVEMBER 2026' WHERE id_text = 2");
$pdo->query("UPDATE running_text SET text = 'PENDAFTARAN PESERTA DIDIK BARU (PPDB) GELOMBANG 1 SUDAH DIBUKA' WHERE id_text = 3");
$pdo->query("UPDATE running_text SET text = 'PERIKSA STATUS PEMBAYARAN SPP DAN ADMINISTRASI DI MENU KEUANGAN' WHERE id_text = 4");
$pdo->query("UPDATE running_text SET text = 'TINGKATKAN KEDISIPLINAN DAN PRESTASI BELAJAR MENUJU MADRASAH UNGGUL' WHERE id_text = 5");

echo "\n=======================================================\n";
echo "SEMUA FITUR BERHASIL DIISI DENGAN DATA DUMMY / DEMO!\n";
echo "=======================================================\n";
