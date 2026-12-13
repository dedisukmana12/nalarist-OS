/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.14-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: nos_saas_master
-- ------------------------------------------------------
-- Server version	10.11.14-MariaDB-0ubuntu0.24.04.1

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `nos_saas_master`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `nos_saas_master` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `nos_saas_master`;

--
-- Table structure for table `fcm_device_tokens`
--

DROP TABLE IF EXISTS `fcm_device_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fcm_device_tokens` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_guru` int(11) DEFAULT NULL,
  `device_token` varchar(255) NOT NULL,
  `device_type` varchar(50) DEFAULT NULL,
  `app_role` varchar(50) DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `last_active` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fcm_token` (`device_token`),
  KEY `idx_user` (`user_id`),
  KEY `idx_expiry` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fcm_device_tokens`
--

LOCK TABLES `fcm_device_tokens` WRITE;
/*!40000 ALTER TABLE `fcm_device_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `fcm_device_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jadwal_config`
--

DROP TABLE IF EXISTS `jadwal_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jadwal_config` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `hari_aktif` varchar(50) NOT NULL DEFAULT '1,2,3,4,5,6',
  `jam_masuk` varchar(10) NOT NULL DEFAULT '07:15',
  `durasi_mapel_menit` int(11) NOT NULL DEFAULT 45,
  `jml_jam_hari` int(11) NOT NULL DEFAULT 8,
  `jml_jam_jumat` int(11) NOT NULL DEFAULT 5,
  `istirahat_slots` text DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tpsmt` (`id_tp`,`id_smt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jadwal_config`
--

LOCK TABLES `jadwal_config` WRITE;
/*!40000 ALTER TABLE `jadwal_config` DISABLE KEYS */;
/*!40000 ALTER TABLE `jadwal_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jadwal_generator_rules`
--

DROP TABLE IF EXISTS `jadwal_generator_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jadwal_generator_rules` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_guru` int(11) DEFAULT NULL,
  `rule_type` enum('guru_hari_off','guru_max_jam_hari','mapel_jam_pagi','locked_slot','khusus_ruang') NOT NULL,
  `target_value` varchar(100) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tpsmt` (`id_tp`,`id_smt`),
  KEY `idx_guru` (`id_guru`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jadwal_generator_rules`
--

LOCK TABLES `jadwal_generator_rules` WRITE;
/*!40000 ALTER TABLE `jadwal_generator_rules` DISABLE KEYS */;
/*!40000 ALTER TABLE `jadwal_generator_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jadwal_guru_availability`
--

DROP TABLE IF EXISTS `jadwal_guru_availability`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jadwal_guru_availability` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_guru` int(11) NOT NULL,
  `id_hari` tinyint(2) NOT NULL,
  `jam_ke` tinyint(2) DEFAULT NULL,
  `status` enum('bersedia','tidak_bisa') NOT NULL DEFAULT 'tidak_bisa',
  `alasan` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_guru` (`id_guru`),
  KEY `idx_tpsmt` (`id_tp`,`id_smt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jadwal_guru_availability`
--

LOCK TABLES `jadwal_guru_availability` WRITE;
/*!40000 ALTER TABLE `jadwal_guru_availability` DISABLE KEYS */;
/*!40000 ALTER TABLE `jadwal_guru_availability` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jadwal_mapel_bobot`
--

DROP TABLE IF EXISTS `jadwal_mapel_bobot`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jadwal_mapel_bobot` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_mapel` int(11) NOT NULL,
  `beban_jp` tinyint(2) NOT NULL DEFAULT 2,
  `alokasi_blok` varchar(20) NOT NULL DEFAULT '2',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tp_smt_mapel` (`id_tp`,`id_smt`,`id_mapel`),
  KEY `idx_tp_smt` (`id_tp`,`id_smt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jadwal_mapel_bobot`
--

LOCK TABLES `jadwal_mapel_bobot` WRITE;
/*!40000 ALTER TABLE `jadwal_mapel_bobot` DISABLE KEYS */;
/*!40000 ALTER TABLE `jadwal_mapel_bobot` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_bku_audit`
--

DROP TABLE IF EXISTS `keu_bku_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_bku_audit` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `bku_id` int(11) NOT NULL,
  `aksi` varchar(30) NOT NULL,
  `status` varchar(30) DEFAULT NULL,
  `snapshot_json` text DEFAULT NULL,
  `alasan` varchar(255) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_bka_bku` (`bku_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_bku_audit`
--

LOCK TABLES `keu_bku_audit` WRITE;
/*!40000 ALTER TABLE `keu_bku_audit` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_bku_audit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_bku_transaksi`
--

DROP TABLE IF EXISTS `keu_bku_transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_bku_transaksi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tahun_anggaran` int(4) NOT NULL,
  `tanggal` date NOT NULL,
  `jenis` enum('masuk','keluar') NOT NULL DEFAULT 'keluar',
  `id_rkas` int(11) DEFAULT NULL,
  `sumber_dana` enum('BOS','BOP','Komite','Yayasan','Hibah','Lainnya') NOT NULL DEFAULT 'BOS',
  `kategori_beban` varchar(100) DEFAULT 'Operasional',
  `nomor_bukti` varchar(60) DEFAULT NULL,
  `uraian` varchar(255) NOT NULL,
  `nominal` bigint(20) NOT NULL DEFAULT 0,
  `status_approval` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `approved_by` int(11) DEFAULT NULL,
  `bukti_url` varchar(500) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approved_at` datetime DEFAULT NULL,
  `alasan_penolakan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_bku_tahun_jenis` (`tahun_anggaran`,`jenis`,`status_approval`),
  KEY `idx_bku_rkas` (`id_rkas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_bku_transaksi`
--

LOCK TABLES `keu_bku_transaksi` WRITE;
/*!40000 ALTER TABLE `keu_bku_transaksi` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_bku_transaksi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_payroll_audit`
--

DROP TABLE IF EXISTS `keu_payroll_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_payroll_audit` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slip_id` int(11) NOT NULL,
  `aksi` varchar(30) NOT NULL,
  `snapshot_json` text DEFAULT NULL,
  `alasan` varchar(255) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kpa_slip` (`slip_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_payroll_audit`
--

LOCK TABLES `keu_payroll_audit` WRITE;
/*!40000 ALTER TABLE `keu_payroll_audit` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_payroll_audit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_payroll_slip`
--

DROP TABLE IF EXISTS `keu_payroll_slip`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_payroll_slip` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bulan` varchar(7) NOT NULL,
  `id_pegawai` int(11) NOT NULL,
  `nama_pegawai` varchar(150) NOT NULL,
  `jabatan` varchar(120) DEFAULT NULL,
  `gaji_pokok` bigint(20) NOT NULL DEFAULT 0,
  `tunjangan_jabatan` bigint(20) NOT NULL DEFAULT 0,
  `honor_mengajar` bigint(20) NOT NULL DEFAULT 0,
  `potongan` bigint(20) NOT NULL DEFAULT 0,
  `total_bersih` bigint(20) NOT NULL DEFAULT 0,
  `status_bayar` enum('draft','dibayar') DEFAULT 'draft',
  `tanggal_bayar` date DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_payroll_bulan_peg` (`bulan`,`id_pegawai`),
  KEY `idx_payroll_bulan` (`bulan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_payroll_slip`
--

LOCK TABLES `keu_payroll_slip` WRITE;
/*!40000 ALTER TABLE `keu_payroll_slip` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_payroll_slip` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_rkas_anggaran`
--

DROP TABLE IF EXISTS `keu_rkas_anggaran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_rkas_anggaran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tahun_anggaran` int(4) NOT NULL,
  `standar_snp` varchar(100) NOT NULL,
  `kode_rekening` varchar(40) DEFAULT NULL,
  `uraian_kegiatan` varchar(255) NOT NULL,
  `sumber_dana` enum('BOS','BOP','Komite','Yayasan','Hibah','Lainnya') NOT NULL DEFAULT 'BOS',
  `pagu_anggaran` bigint(20) NOT NULL DEFAULT 0,
  `status` enum('draft','disahkan') DEFAULT 'disahkan',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rkas_tahun` (`tahun_anggaran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_rkas_anggaran`
--

LOCK TABLES `keu_rkas_anggaran` WRITE;
/*!40000 ALTER TABLE `keu_rkas_anggaran` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_rkas_anggaran` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_bab_narasi`
--

DROP TABLE IF EXISTS `kurikulum_bab_narasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_bab_narasi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `dokumen_id` int(10) unsigned NOT NULL,
  `bab_utama` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `kode_subbab` varchar(30) NOT NULL,
  `judul_subbab` varchar(200) NOT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 1,
  `konten_html` longtext DEFAULT NULL,
  `sumber_penulisan` enum('kosong','manual','ai_assisted') NOT NULL DEFAULT 'kosong',
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kur_bab_kode` (`dokumen_id`,`kode_subbab`),
  KEY `idx_kur_bab_urut` (`dokumen_id`,`urutan`),
  CONSTRAINT `fk_kur_bab_dok` FOREIGN KEY (`dokumen_id`) REFERENCES `kurikulum_dokumen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_bab_narasi`
--

LOCK TABLES `kurikulum_bab_narasi` WRITE;
/*!40000 ALTER TABLE `kurikulum_bab_narasi` DISABLE KEYS */;
/*!40000 ALTER TABLE `kurikulum_bab_narasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_dokumen`
--

DROP TABLE IF EXISTS `kurikulum_dokumen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_dokumen` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `mode_naungan` enum('kemenag','dinas') NOT NULL DEFAULT 'kemenag',
  `jenjang_label` varchar(30) NOT NULL DEFAULT 'MA',
  `judul_dokumen` varchar(255) NOT NULL DEFAULT '',
  `nomor_sk` varchar(120) NOT NULL DEFAULT '',
  `status` enum('draft','reviu','disahkan') NOT NULL DEFAULT 'draft',
  `catatan_reviu` text DEFAULT NULL,
  `nama_kepala` varchar(120) NOT NULL DEFAULT '',
  `nip_kepala` varchar(50) NOT NULL DEFAULT '',
  `nama_komite` varchar(120) NOT NULL DEFAULT '',
  `jabatan_pengesah` varchar(180) NOT NULL DEFAULT '',
  `nama_pengesah` varchar(120) NOT NULL DEFAULT '',
  `nip_pengesah` varchar(50) NOT NULL DEFAULT '',
  `tanggal_pengesahan` date DEFAULT NULL,
  `kota_pengesahan` varchar(80) NOT NULL DEFAULT '',
  `discovery_json` longtext DEFAULT NULL,
  `stats_snapshot_json` longtext DEFAULT NULL,
  `cloned_from_id` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kur_tp` (`id_tp`),
  KEY `idx_kur_mode_status` (`mode_naungan`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_dokumen`
--

LOCK TABLES `kurikulum_dokumen` WRITE;
/*!40000 ALTER TABLE `kurikulum_dokumen` DISABLE KEYS */;
/*!40000 ALTER TABLE `kurikulum_dokumen` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_evaluasi_rapat`
--

DROP TABLE IF EXISTS `kurikulum_evaluasi_rapat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_evaluasi_rapat` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `dokumen_id` int(10) unsigned NOT NULL,
  `tanggal_rapat` date NOT NULL,
  `pimpinan_rapat` varchar(120) NOT NULL DEFAULT '',
  `komponen_terdampak` varchar(80) NOT NULL DEFAULT 'Umum',
  `jenis_tindakan` enum('dipertahankan','disempurnakan','ditambahkan','dihapus') NOT NULL DEFAULT 'disempurnakan',
  `uraian_evaluasi` text NOT NULL,
  `tindak_lanjut` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kur_eval_dok` (`dokumen_id`,`tanggal_rapat`),
  CONSTRAINT `fk_kur_eval_dok` FOREIGN KEY (`dokumen_id`) REFERENCES `kurikulum_dokumen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_evaluasi_rapat`
--

LOCK TABLES `kurikulum_evaluasi_rapat` WRITE;
/*!40000 ALTER TABLE `kurikulum_evaluasi_rapat` DISABLE KEYS */;
/*!40000 ALTER TABLE `kurikulum_evaluasi_rapat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_kalender`
--

DROP TABLE IF EXISTS `kurikulum_kalender`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_kalender` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `dokumen_id` int(10) unsigned NOT NULL,
  `semester` enum('1','2') NOT NULL DEFAULT '1',
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `kategori` enum('kbm_efektif','asesmen','kokurikuler','libur','hari_besar','rapor') NOT NULL DEFAULT 'kbm_efektif',
  `uraian` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kur_kal_dok` (`dokumen_id`,`semester`,`tanggal_mulai`),
  CONSTRAINT `fk_kur_kal_dok` FOREIGN KEY (`dokumen_id`) REFERENCES `kurikulum_dokumen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_kalender`
--

LOCK TABLES `kurikulum_kalender` WRITE;
/*!40000 ALTER TABLE `kurikulum_kalender` DISABLE KEYS */;
/*!40000 ALTER TABLE `kurikulum_kalender` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_kokurikuler`
--

DROP TABLE IF EXISTS `kurikulum_kokurikuler`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_kokurikuler` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `dokumen_id` int(10) unsigned NOT NULL,
  `nama_program` varchar(200) NOT NULL,
  `tema` varchar(150) NOT NULL DEFAULT '',
  `dimensi_dpl_json` text DEFAULT NULL,
  `panca_cinta_json` text DEFAULT NULL,
  `mapel_terkait` varchar(255) NOT NULL DEFAULT '',
  `tingkat_sasaran` varchar(50) NOT NULL DEFAULT 'Semua Tingkat',
  `semester` enum('1','2','1 & 2') NOT NULL DEFAULT '1 & 2',
  `alokasi_jp` smallint(5) unsigned NOT NULL DEFAULT 36,
  `bentuk_kegiatan` text DEFAULT NULL,
  `asesmen_ringkas` text DEFAULT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kur_kok_dok` (`dokumen_id`,`urutan`),
  CONSTRAINT `fk_kur_kok_dok` FOREIGN KEY (`dokumen_id`) REFERENCES `kurikulum_dokumen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_kokurikuler`
--

LOCK TABLES `kurikulum_kokurikuler` WRITE;
/*!40000 ALTER TABLE `kurikulum_kokurikuler` DISABLE KEYS */;
/*!40000 ALTER TABLE `kurikulum_kokurikuler` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_struktur_jp`
--

DROP TABLE IF EXISTS `kurikulum_struktur_jp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_struktur_jp` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `dokumen_id` int(10) unsigned NOT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  `nama_mapel` varchar(150) NOT NULL,
  `kelompok` enum('pai_arab','wajib','pilihan','mulok') NOT NULL DEFAULT 'wajib',
  `tingkat` varchar(20) NOT NULL DEFAULT 'Semua',
  `jp_intra_minggu` tinyint(3) unsigned NOT NULL DEFAULT 2,
  `jp_kokurikuler_tahun` smallint(5) unsigned NOT NULL DEFAULT 0,
  `pekan_efektif` tinyint(3) unsigned NOT NULL DEFAULT 36,
  `total_jp_tahun` smallint(5) unsigned NOT NULL DEFAULT 72,
  `alokasi_blok` varchar(20) NOT NULL DEFAULT '2',
  `keterangan` varchar(255) NOT NULL DEFAULT '',
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 10,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kur_jp_dok` (`dokumen_id`,`kelompok`,`urutan`),
  CONSTRAINT `fk_kur_jp_dok` FOREIGN KEY (`dokumen_id`) REFERENCES `kurikulum_dokumen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_struktur_jp`
--

LOCK TABLES `kurikulum_struktur_jp` WRITE;
/*!40000 ALTER TABLE `kurikulum_struktur_jp` DISABLE KEYS */;
/*!40000 ALTER TABLE `kurikulum_struktur_jp` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mobile_guard_logs`
--

DROP TABLE IF EXISTS `mobile_guard_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mobile_guard_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `device_token` varchar(255) DEFAULT NULL,
  `event` varchar(80) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_event` (`user_id`,`event`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mobile_guard_logs`
--

LOCK TABLES `mobile_guard_logs` WRITE;
/*!40000 ALTER TABLE `mobile_guard_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `mobile_guard_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_narasi`
--

DROP TABLE IF EXISTS `rapor_narasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_narasi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `semester` varchar(30) DEFAULT NULL,
  `status` enum('draft','final') NOT NULL DEFAULT 'draft',
  `refleksi_ortu` text DEFAULT NULL,
  `catatan_guru` text DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rapor_narasi` (`id_siswa`,`id_tp`,`id_smt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_narasi`
--

LOCK TABLES `rapor_narasi` WRITE;
/*!40000 ALTER TABLE `rapor_narasi` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_narasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_narasi_item`
--

DROP TABLE IF EXISTS `rapor_narasi_item`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_narasi_item` (
  `rapor_id` int(11) NOT NULL,
  `domain` varchar(80) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `status` enum('mulai','berkembang','sesuai','sangat_baik') NOT NULL DEFAULT 'mulai',
  PRIMARY KEY (`rapor_id`,`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_narasi_item`
--

LOCK TABLES `rapor_narasi_item` WRITE;
/*!40000 ALTER TABLE `rapor_narasi_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_narasi_item` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_narasi_lampiran`
--

DROP TABLE IF EXISTS `rapor_narasi_lampiran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_narasi_lampiran` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rapor_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `nama_file` varchar(255) DEFAULT NULL,
  `mime` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_narasi_lampiran` (`rapor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_narasi_lampiran`
--

LOCK TABLES `rapor_narasi_lampiran` WRITE;
/*!40000 ALTER TABLE `rapor_narasi_lampiran` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_narasi_lampiran` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_ai_config`
--

DROP TABLE IF EXISTS `saas_ai_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_ai_config` (
  `id` tinyint(3) unsigned NOT NULL,
  `provider` varchar(40) NOT NULL DEFAULT 'mantahost',
  `api_url` varchar(255) NOT NULL DEFAULT 'https://api.mantahost.com/v1/chat/completions',
  `api_key` text DEFAULT NULL,
  `model` varchar(120) NOT NULL DEFAULT 'gpt-4o-mini',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_ai_config`
--

LOCK TABLES `saas_ai_config` WRITE;
/*!40000 ALTER TABLE `saas_ai_config` DISABLE KEYS */;
INSERT INTO `saas_ai_config` VALUES
(1,'mantahost','https://api.mantahost.com/v1/chat/completions',NULL,'gpt-4o-mini',1,'2026-11-26 02:24:34');
/*!40000 ALTER TABLE `saas_ai_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_ai_credit_ledger`
--

DROP TABLE IF EXISTS `saas_ai_credit_ledger`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_ai_credit_ledger` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `source_bucket` enum('package_quota','topup_balance') NOT NULL,
  `entry_type` enum('grant','consumption','refund','adjustment') NOT NULL,
  `credits_delta` int(11) NOT NULL,
  `period_ym` char(7) DEFAULT NULL,
  `source_type` varchar(32) NOT NULL,
  `source_ref` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ai_credit_source` (`tenant_id`,`source_bucket`,`entry_type`,`source_type`,`source_ref`),
  KEY `idx_ai_credit_tenant_period` (`tenant_id`,`period_ym`,`source_bucket`,`id`),
  KEY `idx_ai_credit_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_ai_credit_ledger`
--

LOCK TABLES `saas_ai_credit_ledger` WRITE;
/*!40000 ALTER TABLE `saas_ai_credit_ledger` DISABLE KEYS */;
INSERT INTO `saas_ai_credit_ledger` VALUES
(1,3,'topup_balance','grant',200,NULL,'legacy_bonus','tenant-3','Migrasi bonus AI lama',NULL,'2026-12-02 10:48:09'),
(2,3,'package_quota','consumption',-690,'2026-12','legacy_usage','month-2026-12','Pemakaian paket AI sebelum ledger',NULL,'2026-12-02 10:48:09'),
(6,3,'package_quota','grant',150,'2026-12','package_grant','2026-12','Kuota paket AI bulanan',NULL,'2026-12-02 10:50:41'),
(16,3,'topup_balance','consumption',-1,NULL,'ai_usage','349','Pemakaian saldo Top-Up AI',NULL,'2026-12-02 12:37:04'),
(17,3,'topup_balance','refund',1,NULL,'ai_refund','349','Pengembalian reservasi AI',NULL,'2026-12-02 12:37:04'),
(18,3,'topup_balance','consumption',-10,NULL,'ai_usage','350','Pemakaian saldo Top-Up AI',NULL,'2026-12-02 12:37:04'),
(19,3,'topup_balance','consumption',-20,NULL,'ai_usage','351','Pemakaian saldo Top-Up AI',NULL,'2026-12-02 12:37:04');
/*!40000 ALTER TABLE `saas_ai_credit_ledger` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_ai_daily_usage`
--

DROP TABLE IF EXISTS `saas_ai_daily_usage`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_ai_daily_usage` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `usage_date` date NOT NULL,
  `credits_used` int(10) unsigned NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tenant_user_day` (`tenant_id`,`user_id`,`usage_date`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_ai_daily_usage`
--

LOCK TABLES `saas_ai_daily_usage` WRITE;
/*!40000 ALTER TABLE `saas_ai_daily_usage` DISABLE KEYS */;
INSERT INTO `saas_ai_daily_usage` VALUES
(1,3,2584,'2026-12-01',31,'2026-12-01 01:07:08'),
(2,3,2588,'2026-12-01',31,'2026-12-01 01:07:34'),
(3,3,2592,'2026-12-01',31,'2026-12-01 01:08:07'),
(4,3,2596,'2026-12-01',31,'2026-12-01 01:09:13'),
(5,3,2600,'2026-12-01',31,'2026-12-01 01:09:51'),
(6,3,2604,'2026-12-01',31,'2026-12-01 01:10:46'),
(7,3,2608,'2026-12-01',31,'2026-12-01 01:11:58'),
(8,3,2612,'2026-12-01',31,'2026-12-01 01:13:34'),
(9,3,2616,'2026-12-01',31,'2026-12-01 01:14:33'),
(10,3,2620,'2026-12-01',31,'2026-12-01 01:15:02'),
(11,3,2647,'2026-12-01',31,'2026-12-01 01:15:30'),
(12,3,2736,'2026-12-01',31,'2026-12-01 01:18:12'),
(13,3,2825,'2026-12-01',31,'2026-12-01 01:47:56'),
(14,3,3072,'2026-12-01',31,'2026-12-01 02:28:26'),
(15,3,3109,'2026-12-01',31,'2026-12-01 02:29:27'),
(16,3,3200,'2026-12-01',31,'2026-12-01 02:30:40'),
(17,3,3287,'2026-12-01',31,'2026-12-01 02:33:14'),
(18,3,3376,'2026-12-01',31,'2026-12-01 02:36:46'),
(19,3,3465,'2026-12-01',31,'2026-12-01 02:39:30'),
(20,3,3557,'2026-12-01',31,'2026-12-01 16:36:00'),
(21,3,3598,'2026-12-01',31,'2026-12-01 16:40:43'),
(22,3,3625,'2026-12-01',31,'2026-12-01 20:27:42'),
(23,3,3710,'2026-12-01',31,'2026-12-01 20:34:06'),
(24,3,3803,'2026-12-02',31,'2026-12-02 12:37:04');
/*!40000 ALTER TABLE `saas_ai_daily_usage` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_ai_topups`
--

DROP TABLE IF EXISTS `saas_ai_topups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_ai_topups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `credits` int(10) unsigned NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `consumed` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','expired','depleted') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tenant_expiry` (`tenant_id`,`expires_at`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_ai_topups`
--

LOCK TABLES `saas_ai_topups` WRITE;
/*!40000 ALTER TABLE `saas_ai_topups` DISABLE KEYS */;
/*!40000 ALTER TABLE `saas_ai_topups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_ai_usage_logs`
--

DROP TABLE IF EXISTS `saas_ai_usage_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_ai_usage_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `kode_tenant` varchar(40) NOT NULL,
  `ym` varchar(7) NOT NULL,
  `provider` varchar(40) NOT NULL,
  `model` varchar(120) NOT NULL,
  `credits_used` int(10) unsigned NOT NULL DEFAULT 1,
  `package_credits_used` int(10) unsigned NOT NULL DEFAULT 0,
  `topup_credits_used` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tenant_ym` (`tenant_id`,`ym`)
) ENGINE=InnoDB AUTO_INCREMENT=353 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_ai_usage_logs`
--

LOCK TABLES `saas_ai_usage_logs` WRITE;
/*!40000 ALTER TABLE `saas_ai_usage_logs` DISABLE KEYS */;
INSERT INTO `saas_ai_usage_logs` VALUES
(1,3,'demo','2026-11','test','batch9',1,0,0,'2026-11-30 06:13:54'),
(2,3,'demo','2026-11','test','batch9',1,0,0,'2026-11-30 06:13:54'),
(168,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:07:08'),
(169,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:07:08'),
(171,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:07:34'),
(172,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:07:34'),
(174,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:08:07'),
(175,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:08:07'),
(177,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:09:13'),
(178,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:09:13'),
(180,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:09:51'),
(181,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:09:51'),
(183,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:10:46'),
(184,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:10:46'),
(186,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:11:58'),
(187,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:11:58'),
(189,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:13:34'),
(190,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:13:34'),
(192,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:14:33'),
(193,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:14:33'),
(195,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:15:02'),
(196,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:15:02'),
(200,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:15:30'),
(201,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:15:30'),
(212,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:18:12'),
(213,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:18:12'),
(224,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 01:47:55'),
(225,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 01:47:56'),
(248,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 02:28:26'),
(249,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 02:28:26'),
(253,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 02:29:27'),
(254,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 02:29:27'),
(263,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 02:30:40'),
(264,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 02:30:40'),
(273,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 02:33:14'),
(274,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 02:33:14'),
(285,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 02:36:46'),
(286,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 02:36:46'),
(297,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 02:39:30'),
(298,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 02:39:30'),
(307,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 16:36:00'),
(308,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 16:36:00'),
(312,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 16:40:43'),
(313,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 16:40:43'),
(317,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 20:27:42'),
(318,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 20:27:42'),
(337,3,'demo','2026-12','nos_ai','pro',10,0,0,'2026-12-01 20:34:06'),
(338,3,'demo','2026-12','nos_ai','pro',20,0,0,'2026-12-01 20:34:06'),
(349,3,'demo','2026-12','nos_ai','flash',1,0,1,'2026-12-02 12:37:04'),
(350,3,'demo','2026-12','nos_ai','pro',10,0,10,'2026-12-02 12:37:04'),
(351,3,'demo','2026-12','nos_ai','pro',20,0,20,'2026-12-02 12:37:04');
/*!40000 ALTER TABLE `saas_ai_usage_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_coa`
--

DROP TABLE IF EXISTS `saas_coa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_coa` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `name` varchar(160) NOT NULL,
  `account_type` enum('asset','liability','equity','revenue','expense') NOT NULL,
  `normal_balance` enum('debit','credit') NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_coa_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_coa`
--

LOCK TABLES `saas_coa` WRITE;
/*!40000 ALTER TABLE `saas_coa` DISABLE KEYS */;
INSERT INTO `saas_coa` VALUES
(1,'1001','Kas/Bank Perusahaan','asset','debit',1),
(2,'1101','Piutang Usaha Sekolah','asset','debit',1),
(3,'1201','Uang Muka Dinas / Kasbon','asset','debit',1),
(4,'3001','Modal','equity','credit',1),
(5,'4001','Pendapatan Setup & Pelatihan','revenue','credit',1),
(6,'4002','Pendapatan Langganan SaaS','revenue','credit',1),
(7,'4003','Pendapatan Kredit AI','revenue','credit',1),
(8,'5001','HPP Server & Cloud','expense','debit',1),
(9,'5002','HPP Modal API AI','expense','debit',1),
(10,'5003','Beban Komisi Mitra & Asosiasi','expense','debit',1),
(11,'5004','Beban Perjalanan Dinas & Pelatihan','expense','debit',1),
(12,'5005','Beban Gaji / Payroll Internal','expense','debit',1),
(13,'2001','Utang Komisi Mitra','liability','credit',1),
(14,'2002','Utang Pajak PPh Final UMKM','liability','credit',1);
/*!40000 ALTER TABLE `saas_coa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_crm_contacts`
--

DROP TABLE IF EXISTS `saas_crm_contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_crm_contacts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_id` int(10) unsigned DEFAULT NULL,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `role_contact` enum('kepala_sekolah','bendahara','operator','lainnya') NOT NULL,
  `nama` varchar(120) NOT NULL,
  `no_wa` varchar(30) DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lead` (`lead_id`),
  KEY `idx_tenant` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_crm_contacts`
--

LOCK TABLES `saas_crm_contacts` WRITE;
/*!40000 ALTER TABLE `saas_crm_contacts` DISABLE KEYS */;
/*!40000 ALTER TABLE `saas_crm_contacts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_crm_documents`
--

DROP TABLE IF EXISTS `saas_crm_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_crm_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_id` int(10) unsigned NOT NULL,
  `ktp_kepsek` tinyint(1) NOT NULL DEFAULT 0,
  `surat_permohonan` tinyint(1) NOT NULL DEFAULT 0,
  `sk_sekolah` tinyint(1) NOT NULL DEFAULT 0,
  `custom_domain` varchar(190) DEFAULT NULL,
  `cloudflare_saas_ready` tinyint(1) NOT NULL DEFAULT 0,
  `mapping_status` enum('belum','pending','active','error') NOT NULL DEFAULT 'belum',
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lead_documents` (`lead_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_crm_documents`
--

LOCK TABLES `saas_crm_documents` WRITE;
/*!40000 ALTER TABLE `saas_crm_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `saas_crm_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_crm_timeline`
--

DROP TABLE IF EXISTS `saas_crm_timeline`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_crm_timeline` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_id` int(10) unsigned NOT NULL,
  `actor_id` int(10) unsigned DEFAULT NULL,
  `event` varchar(80) NOT NULL,
  `note` text DEFAULT NULL,
  `next_followup` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lead_created` (`lead_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_crm_timeline`
--

LOCK TABLES `saas_crm_timeline` WRITE;
/*!40000 ALTER TABLE `saas_crm_timeline` DISABLE KEYS */;
/*!40000 ALTER TABLE `saas_crm_timeline` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_dbclear_guards`
--

DROP TABLE IF EXISTS `saas_dbclear_guards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_dbclear_guards` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `confirm_token` varchar(80) NOT NULL,
  `snapshot_path` varchar(255) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `requested_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_confirm` (`confirm_token`),
  KEY `idx_tenant_expiry` (`tenant_id`,`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_dbclear_guards`
--

LOCK TABLES `saas_dbclear_guards` WRITE;
/*!40000 ALTER TABLE `saas_dbclear_guards` DISABLE KEYS */;
INSERT INTO `saas_dbclear_guards` VALUES
(14,3,'bf2705e74a73950ddb76f913f297f103025ca28b5d0b73f5','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-180616-c86f40b0.sql','2026-12-01 18:16:17',NULL,90,'2026-12-01 18:06:17'),
(15,3,'9bef00d7ab0834995c01f0f93fa200b5e19848006375913f','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-180657-00103874.sql','2026-12-01 18:16:58',NULL,95,'2026-12-01 18:06:58'),
(16,3,'44af2b555d5c525ce7315136367df3cb881d470a9f1478ca','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-180810-dff3747f.sql','2026-12-01 18:18:10',NULL,100,'2026-12-01 18:08:10'),
(17,3,'ca3a150322078dbcdde7d9df108214351958bf1aef99e44e','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-201337-4be3dded.sql','2026-12-01 20:23:38',NULL,105,'2026-12-01 20:13:38'),
(18,3,'34c2221a52aa1dbe65fc54b9cba73d8201914c27d1cf5e9f','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-201738-9b7ff5fa.sql','2026-12-01 20:27:38',NULL,110,'2026-12-01 20:17:38'),
(19,3,'cd7ad4c17653a1ed1ca653c8b8281608fb0453382d0f5f81','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-201828-68585b3c.sql','2026-12-01 20:28:28',NULL,115,'2026-12-01 20:18:28'),
(20,3,'9b7fa0ffae682192f3456e8a4e6959e35a44a2b32d63376c','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-201925-750033d5.sql','2026-12-01 20:29:25',NULL,117,'2026-12-01 20:19:25'),
(21,3,'20206aeb0db40c34c02a26debcffd0810c2da3b1ea6f8900','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-202056-4080d9d4.sql','2026-12-01 20:30:56',NULL,119,'2026-12-01 20:20:56'),
(22,3,'a828d0246aa0a18c1eae1e9e331537edc1a0d78096469b37','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-202134-eb1cff92.sql','2026-12-01 20:31:34',NULL,121,'2026-12-01 20:21:34'),
(23,3,'58cb7466181043f82874cb9d2543129e02378ed25d4a9b46','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-202257-9aa8564a.sql','2026-12-01 20:32:58',NULL,123,'2026-12-01 20:22:58'),
(24,3,'7f0b10d53baa0a7be640425fcb37b0f0b6732ecd0759d4d2','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-202320-69fe233c.sql','2026-12-01 20:33:20',NULL,128,'2026-12-01 20:23:20'),
(25,3,'48d84ddd5164b237d43a10c933894cf87be067656a5e3b1b','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-202746-b7ef0954.sql','2026-12-01 20:37:46',NULL,133,'2026-12-01 20:27:46'),
(26,3,'9746dbcefd6a810db1ee6ba17b57d4befa7f3a8d7a83c64f','/var/www/nos/storage/dbclear/2026-12-01/demo-pre-clear-20261201-203411-2d6b70f8.sql','2026-12-01 20:44:11',NULL,138,'2026-12-01 20:34:11'),
(27,3,'55064add102e46958b0d794994b2d5df6a262238eadd5336','/var/www/nos/storage/dbclear/2026-12-02/demo-pre-clear-20261202-094224-2714677f.sql','2026-12-02 09:52:24',NULL,155,'2026-12-02 09:42:24'),
(28,3,'a8f9301c195883b0809b6dfea890f4afc6d964ba223e2b61','/var/www/nos/storage/dbclear/2026-12-02/demo-pre-clear-20261202-094919-9cf2dae8.sql','2026-12-02 09:59:19',NULL,157,'2026-12-02 09:49:19');
/*!40000 ALTER TABLE `saas_dbclear_guards` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_domains`
--

DROP TABLE IF EXISTS `saas_domains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_domains` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `domain` varchar(190) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `is_custom_domain` tinyint(1) NOT NULL DEFAULT 0,
  `ssl_status` enum('pending','active','error') NOT NULL DEFAULT 'active',
  `domain_expires_at` date DEFAULT NULL,
  `domain_price_sell` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `domain` (`domain`),
  KEY `idx_tenant` (`tenant_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_domains`
--

LOCK TABLES `saas_domains` WRITE;
/*!40000 ALTER TABLE `saas_domains` DISABLE KEYS */;
INSERT INTO `saas_domains` VALUES
(1,1,'nos.mabojongjati.duckdns.org',1,0,'active',NULL,0,'2026-11-26 00:02:18'),
(2,1,'mabojongjati.duckdns.org',0,0,'active',NULL,0,'2026-11-26 00:02:18'),
(3,1,'127.0.0.1',0,0,'active',NULL,0,'2026-11-26 00:02:18'),
(4,1,'localhost',0,0,'active',NULL,0,'2026-11-26 00:02:18'),
(7,3,'demo.nos.mabojongjati.duckdns.org',0,0,'active',NULL,0,'2026-11-26 00:49:55'),
(8,3,'demo.nalarist-os.duckdns.org',1,0,'active',NULL,0,'2026-12-02 07:52:08');
/*!40000 ALTER TABLE `saas_domains` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_helpdesk_messages`
--

DROP TABLE IF EXISTS `saas_helpdesk_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_helpdesk_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `sender_type` enum('school','support') NOT NULL,
  `sender_name` varchar(120) NOT NULL,
  `message` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ticket_created` (`ticket_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_helpdesk_messages`
--

LOCK TABLES `saas_helpdesk_messages` WRITE;
/*!40000 ALTER TABLE `saas_helpdesk_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `saas_helpdesk_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_helpdesk_tickets`
--

DROP TABLE IF EXISTS `saas_helpdesk_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_helpdesk_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `nama_sekolah` varchar(160) DEFAULT NULL,
  `jenjang` varchar(40) DEFAULT NULL,
  `requester_name` varchar(120) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `level` tinyint(1) NOT NULL,
  `sla_minutes` int(10) unsigned NOT NULL,
  `priority` enum('low','normal','high','critical') NOT NULL DEFAULT 'normal',
  `status` enum('open','triage','assigned','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  `assignee_id` int(10) unsigned DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tenant_status` (`tenant_id`,`status`),
  KEY `idx_level_status` (`level`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_helpdesk_tickets`
--

LOCK TABLES `saas_helpdesk_tickets` WRITE;
/*!40000 ALTER TABLE `saas_helpdesk_tickets` DISABLE KEYS */;
/*!40000 ALTER TABLE `saas_helpdesk_tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_impersonation_handoffs`
--

DROP TABLE IF EXISTS `saas_impersonation_handoffs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_impersonation_handoffs` (
  `token_hash` char(64) NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `db_name` varchar(128) NOT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`token_hash`),
  KEY `idx_handoff_expiry` (`expires_at`),
  KEY `idx_handoff_tenant` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_impersonation_handoffs`
--

LOCK TABLES `saas_impersonation_handoffs` WRITE;
/*!40000 ALTER TABLE `saas_impersonation_handoffs` DISABLE KEYS */;
/*!40000 ALTER TABLE `saas_impersonation_handoffs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_invoices`
--

DROP TABLE IF EXISTS `saas_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_invoices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `nomor_invoice` varchar(60) NOT NULL,
  `jenis` enum('langganan','domain','bundel') NOT NULL DEFAULT 'langganan',
  `nominal` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('unpaid','paid','cancelled') NOT NULL DEFAULT 'unpaid',
  `jatuh_tempo` date NOT NULL,
  `paid_at` datetime DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nomor_invoice` (`nomor_invoice`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_invoices`
--

LOCK TABLES `saas_invoices` WRITE;
/*!40000 ALTER TABLE `saas_invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `saas_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_invoices_b2b`
--

DROP TABLE IF EXISTS `saas_invoices_b2b`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_invoices_b2b` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `lead_id` int(10) unsigned DEFAULT NULL,
  `quotation_id` bigint(20) unsigned DEFAULT NULL,
  `partner_id` bigint(20) unsigned DEFAULT NULL,
  `invoice_number` varchar(60) NOT NULL,
  `termin` enum('monthly','semester_bos','annual','bridge_spk_bos') NOT NULL,
  `setup_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `subscription_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `ai_topup_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(14,2) NOT NULL,
  `status` enum('draft','sent','unpaid','paid','cancelled','bridge_spk_bos') NOT NULL DEFAULT 'unpaid',
  `due_date` date DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `paid_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_reference` varchar(120) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `package_code` varchar(80) DEFAULT NULL,
  `student_capacity` int(10) unsigned DEFAULT NULL,
  `student_count` int(10) unsigned DEFAULT NULL,
  `ai_quota_monthly` smallint(5) unsigned DEFAULT NULL,
  `full_features` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoice_number` (`invoice_number`),
  KEY `idx_tenant_status` (`tenant_id`,`status`),
  KEY `idx_partner` (`partner_id`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_invoices_b2b`
--

LOCK TABLES `saas_invoices_b2b` WRITE;
/*!40000 ALTER TABLE `saas_invoices_b2b` DISABLE KEYS */;
INSERT INTO `saas_invoices_b2b` VALUES
(6,1,NULL,6,6,'INV-261201-4EC8FD1D','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 02:18:16',15500000.00,'B17-PAID','2026-12-01 02:18:16',NULL,NULL,NULL,NULL,1),
(7,1,NULL,7,7,'INV-261201-083513DB','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 02:21:24',15500000.00,'B17-PAID','2026-12-01 02:21:24',NULL,NULL,NULL,NULL,1),
(8,1,NULL,8,8,'INV-261201-C841205E','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 02:29:28',15500000.00,'B17-PAID','2026-12-01 02:29:27',NULL,NULL,NULL,NULL,1),
(9,1,NULL,9,9,'INV-261201-80E90BE1','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 02:30:40',15500000.00,'B17-PAID','2026-12-01 02:30:40',NULL,NULL,NULL,NULL,1),
(10,1,NULL,10,10,'INV-261201-FF825225','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 02:33:15',15500000.00,'B17-PAID','2026-12-01 02:33:15',NULL,NULL,NULL,NULL,1),
(11,1,NULL,11,11,'INV-261201-1417F97B','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 02:36:46',15500000.00,'B17-PAID','2026-12-01 02:36:46',NULL,NULL,NULL,NULL,1),
(12,1,NULL,12,12,'INV-261201-49AC006F','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 02:39:31',15500000.00,'B17-PAID','2026-12-01 02:39:31',NULL,NULL,NULL,NULL,1),
(13,1,NULL,13,13,'INV-261201-E2690B59','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 10:01:39',15500000.00,'B17-PAID','2026-12-01 10:01:39',NULL,NULL,NULL,NULL,1),
(14,1,NULL,14,14,'INV-261201-34E5E8FD','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 10:05:37',15500000.00,'B17-PAID','2026-12-01 10:05:37',NULL,NULL,NULL,NULL,1),
(15,1,NULL,15,15,'INV-261201-0AC3D2F7','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 10:08:19',15500000.00,'B17-PAID','2026-12-01 10:08:19',NULL,NULL,NULL,NULL,1),
(16,1,NULL,16,16,'INV-261201-FFD7AE41','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 18:06:15',15500000.00,'B17-PAID','2026-12-01 18:06:15',NULL,NULL,NULL,NULL,1),
(17,1,NULL,17,17,'INV-261201-5284E682','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 18:06:56',15500000.00,'B17-PAID','2026-12-01 18:06:56',NULL,NULL,NULL,NULL,1),
(18,1,NULL,18,18,'INV-261201-8B5DF0C9','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 18:08:09',15500000.00,'B17-PAID','2026-12-01 18:08:09',NULL,NULL,NULL,NULL,1),
(19,1,NULL,19,19,'INV-261201-DE34C583','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 20:13:36',15500000.00,'B17-PAID','2026-12-01 20:13:36',NULL,NULL,NULL,NULL,1),
(20,1,NULL,20,20,'INV-261201-19C5E0DD','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 20:17:35',15500000.00,'B17-PAID','2026-12-01 20:17:35',NULL,NULL,NULL,NULL,1),
(21,1,NULL,21,21,'INV-261201-C7B4A5C8','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 20:18:24',15500000.00,'B17-PAID','2026-12-01 20:18:24',NULL,NULL,NULL,NULL,1),
(22,1,NULL,22,22,'INV-261201-A139775A','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 20:23:17',15500000.00,'B17-PAID','2026-12-01 20:23:17',NULL,NULL,NULL,NULL,1),
(23,1,NULL,23,23,'INV-261201-771513FD','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 20:27:42',15500000.00,'B17-PAID','2026-12-01 20:27:42',NULL,NULL,NULL,NULL,1),
(24,1,NULL,24,24,'INV-261201-AF6AAF07','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-15','2026-12-01 20:34:07',15500000.00,'B17-PAID','2026-12-01 20:34:07',NULL,NULL,NULL,NULL,1),
(29,3,NULL,29,30,'INV-261202-46051F32','annual',3000000.00,12000000.00,500000.00,15500000.00,'paid','2026-12-16','2026-12-02 09:42:00',15500000.00,'B17-PAID','2026-12-02 09:42:00',NULL,NULL,NULL,NULL,1),
(30,3,NULL,30,31,'INV-261202-7CDD11A1','annual',2500000.00,7500000.00,500000.00,10500000.00,'paid','2026-12-16','2026-12-02 09:55:40',10500000.00,'B17-PAID','2026-12-02 09:55:40','maju',600,400,150,1),
(31,3,NULL,NULL,32,'INV-261202-1AEC5501','annual',2500000.00,12000000.00,0.00,14500000.00,'paid','2026-12-16','2026-12-02 09:55:40',14500000.00,'B17-SAVED-PAID','2026-12-02 09:55:40','unggulan',1200,900,300,1),
(32,3,NULL,31,33,'INV-261202-4BAC4F9A','annual',2500000.00,7500000.00,500000.00,10500000.00,'paid','2026-12-16','2026-12-02 10:01:33',10500000.00,'B17-PAID','2026-12-02 10:01:33','maju',600,400,150,1),
(33,3,NULL,NULL,34,'INV-261202-50E82BD5','annual',2500000.00,12000000.00,0.00,14500000.00,'paid','2026-12-16','2026-12-02 10:01:33',14500000.00,'B17-SAVED-PAID','2026-12-02 10:01:33','unggulan',1200,900,300,1),
(34,3,NULL,32,35,'INV-261202-43EAE3C3','annual',2500000.00,7500000.00,500000.00,10500000.00,'paid','2026-12-16','2026-12-02 10:07:43',10500000.00,'B17-PAID','2026-12-02 10:07:43','maju',600,400,150,1),
(35,3,NULL,NULL,36,'INV-261202-944FD7DC','annual',2500000.00,12000000.00,0.00,14500000.00,'paid','2026-12-16','2026-12-02 10:07:43',14500000.00,'B17-SAVED-PAID','2026-12-02 10:07:43','unggulan',1200,900,300,1),
(36,3,NULL,NULL,37,'INV-261202-6A81FC63','annual',0.00,0.00,500000.00,500000.00,'unpaid','2026-12-16',NULL,0.00,NULL,'2026-12-02 10:23:08',NULL,NULL,NULL,NULL,1);
/*!40000 ALTER TABLE `saas_invoices_b2b` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_journal_lines`
--

DROP TABLE IF EXISTS `saas_journal_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_journal_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `journal_id` bigint(20) unsigned NOT NULL,
  `coa_code` varchar(20) NOT NULL,
  `debit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `memo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_journal` (`journal_id`),
  KEY `idx_coa` (`coa_code`)
) ENGINE=InnoDB AUTO_INCREMENT=541 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_journal_lines`
--

LOCK TABLES `saas_journal_lines` WRITE;
/*!40000 ALTER TABLE `saas_journal_lines` DISABLE KEYS */;
INSERT INTO `saas_journal_lines` VALUES
(55,23,'5005',1000000.00,0.00,''),
(56,23,'1001',0.00,1000000.00,''),
(57,24,'1001',15500000.00,0.00,''),
(58,24,'1101',0.00,15500000.00,''),
(59,25,'1101',15500000.00,0.00,''),
(60,25,'4001',0.00,3000000.00,''),
(61,25,'4002',0.00,12000000.00,''),
(62,25,'4003',0.00,500000.00,''),
(63,26,'1201',1500000.00,0.00,''),
(64,26,'1001',0.00,1500000.00,''),
(65,27,'5004',1700000.00,0.00,''),
(66,27,'1201',0.00,1500000.00,''),
(67,27,'1001',0.00,200000.00,''),
(68,28,'1001',15500000.00,0.00,''),
(69,28,'1101',0.00,15500000.00,''),
(70,29,'1101',15500000.00,0.00,''),
(71,29,'4001',0.00,3000000.00,''),
(72,29,'4002',0.00,12000000.00,''),
(73,29,'4003',0.00,500000.00,''),
(74,30,'1201',1500000.00,0.00,''),
(75,30,'1001',0.00,1500000.00,''),
(76,31,'5004',1700000.00,0.00,''),
(77,31,'1201',0.00,1500000.00,''),
(78,31,'1001',0.00,200000.00,''),
(79,32,'1001',15500000.00,0.00,''),
(80,32,'1101',0.00,15500000.00,''),
(81,33,'1101',15500000.00,0.00,''),
(82,33,'4001',0.00,3000000.00,''),
(83,33,'4002',0.00,12000000.00,''),
(84,33,'4003',0.00,500000.00,''),
(85,34,'1201',1500000.00,0.00,''),
(86,34,'1001',0.00,1500000.00,''),
(87,35,'5004',1700000.00,0.00,''),
(88,35,'1201',0.00,1500000.00,''),
(89,35,'1001',0.00,200000.00,''),
(90,36,'1001',15500000.00,0.00,''),
(91,36,'1101',0.00,15500000.00,''),
(92,37,'1101',15500000.00,0.00,''),
(93,37,'4001',0.00,3000000.00,''),
(94,37,'4002',0.00,12000000.00,''),
(95,37,'4003',0.00,500000.00,''),
(96,38,'1201',1500000.00,0.00,''),
(97,38,'1001',0.00,1500000.00,''),
(98,39,'5004',1700000.00,0.00,''),
(99,39,'1201',0.00,1500000.00,''),
(100,39,'1001',0.00,200000.00,''),
(101,40,'1001',15500000.00,0.00,''),
(102,40,'1101',0.00,15500000.00,''),
(103,41,'1101',15500000.00,0.00,''),
(104,41,'4001',0.00,3000000.00,''),
(105,41,'4002',0.00,12000000.00,''),
(106,41,'4003',0.00,500000.00,''),
(107,42,'1201',1500000.00,0.00,''),
(108,42,'1001',0.00,1500000.00,''),
(109,43,'5004',1700000.00,0.00,''),
(110,43,'1201',0.00,1500000.00,''),
(111,43,'1001',0.00,200000.00,''),
(112,44,'1001',15500000.00,0.00,''),
(113,44,'1101',0.00,15500000.00,''),
(114,45,'1101',15500000.00,0.00,''),
(115,45,'4001',0.00,3000000.00,''),
(116,45,'4002',0.00,12000000.00,''),
(117,45,'4003',0.00,500000.00,''),
(118,46,'1201',1500000.00,0.00,''),
(119,46,'1001',0.00,1500000.00,''),
(120,47,'5004',1700000.00,0.00,''),
(121,47,'1201',0.00,1500000.00,''),
(122,47,'1001',0.00,200000.00,''),
(123,48,'1001',15500000.00,0.00,''),
(124,48,'1101',0.00,15500000.00,''),
(125,49,'1101',15500000.00,0.00,''),
(126,49,'4001',0.00,3000000.00,''),
(127,49,'4002',0.00,12000000.00,''),
(128,49,'4003',0.00,500000.00,''),
(129,50,'1201',1500000.00,0.00,''),
(130,50,'1001',0.00,1500000.00,''),
(131,51,'5004',1700000.00,0.00,''),
(132,51,'1201',0.00,1500000.00,''),
(133,51,'1001',0.00,200000.00,''),
(134,52,'1001',15500000.00,0.00,''),
(135,52,'1101',0.00,15500000.00,''),
(136,53,'1101',15500000.00,0.00,''),
(137,53,'4001',0.00,3000000.00,''),
(138,53,'4002',0.00,12000000.00,''),
(139,53,'4003',0.00,500000.00,''),
(140,54,'1201',1500000.00,0.00,''),
(141,54,'1001',0.00,1500000.00,''),
(142,55,'5004',1700000.00,0.00,''),
(143,55,'1201',0.00,1500000.00,''),
(144,55,'1001',0.00,200000.00,''),
(145,56,'1001',15500000.00,0.00,''),
(146,56,'1101',0.00,15500000.00,''),
(147,57,'1101',15500000.00,0.00,''),
(148,57,'4001',0.00,3000000.00,''),
(149,57,'4002',0.00,12000000.00,''),
(150,57,'4003',0.00,500000.00,''),
(151,58,'1201',1500000.00,0.00,''),
(152,58,'1001',0.00,1500000.00,''),
(153,59,'5004',1700000.00,0.00,''),
(154,59,'1201',0.00,1500000.00,''),
(155,59,'1001',0.00,200000.00,''),
(156,60,'1001',15500000.00,0.00,''),
(157,60,'1101',0.00,15500000.00,''),
(158,61,'1101',15500000.00,0.00,''),
(159,61,'4001',0.00,3000000.00,''),
(160,61,'4002',0.00,12000000.00,''),
(161,61,'4003',0.00,500000.00,''),
(162,62,'1201',1500000.00,0.00,''),
(163,62,'1001',0.00,1500000.00,''),
(164,63,'5004',1700000.00,0.00,''),
(165,63,'1201',0.00,1500000.00,''),
(166,63,'1001',0.00,200000.00,''),
(167,64,'1001',15500000.00,0.00,''),
(168,64,'1101',0.00,15500000.00,''),
(169,65,'1101',15500000.00,0.00,''),
(170,65,'4001',0.00,3000000.00,''),
(171,65,'4002',0.00,12000000.00,''),
(172,65,'4003',0.00,500000.00,''),
(173,66,'1201',1500000.00,0.00,''),
(174,66,'1001',0.00,1500000.00,''),
(175,67,'5004',1700000.00,0.00,''),
(176,67,'1201',0.00,1500000.00,''),
(177,67,'1001',0.00,200000.00,''),
(178,68,'1001',15500000.00,0.00,''),
(179,68,'1101',0.00,15500000.00,''),
(180,69,'1101',15500000.00,0.00,''),
(181,69,'4001',0.00,3000000.00,''),
(182,69,'4002',0.00,12000000.00,''),
(183,69,'4003',0.00,500000.00,''),
(184,70,'1201',1500000.00,0.00,''),
(185,70,'1001',0.00,1500000.00,''),
(186,71,'5004',1700000.00,0.00,''),
(187,71,'1201',0.00,1500000.00,''),
(188,71,'1001',0.00,200000.00,''),
(189,72,'1001',15500000.00,0.00,''),
(190,72,'1101',0.00,15500000.00,''),
(191,73,'1101',15500000.00,0.00,''),
(192,73,'4001',0.00,3000000.00,''),
(193,73,'4002',0.00,12000000.00,''),
(194,73,'4003',0.00,500000.00,''),
(195,74,'1201',1500000.00,0.00,''),
(196,74,'1001',0.00,1500000.00,''),
(197,75,'5004',1700000.00,0.00,''),
(198,75,'1201',0.00,1500000.00,''),
(199,75,'1001',0.00,200000.00,''),
(200,76,'1001',15500000.00,0.00,''),
(201,76,'1101',0.00,15500000.00,''),
(202,77,'1101',15500000.00,0.00,''),
(203,77,'4001',0.00,3000000.00,''),
(204,77,'4002',0.00,12000000.00,''),
(205,77,'4003',0.00,500000.00,''),
(206,78,'1201',1500000.00,0.00,''),
(207,78,'1001',0.00,1500000.00,''),
(208,79,'5004',1700000.00,0.00,''),
(209,79,'1201',0.00,1500000.00,''),
(210,79,'1001',0.00,200000.00,''),
(211,80,'1001',15500000.00,0.00,''),
(212,80,'1101',0.00,15500000.00,''),
(213,81,'1101',15500000.00,0.00,''),
(214,81,'4001',0.00,3000000.00,''),
(215,81,'4002',0.00,12000000.00,''),
(216,81,'4003',0.00,500000.00,''),
(217,82,'1201',1500000.00,0.00,''),
(218,82,'1001',0.00,1500000.00,''),
(219,83,'5004',1700000.00,0.00,''),
(220,83,'1201',0.00,1500000.00,''),
(221,83,'1001',0.00,200000.00,''),
(222,84,'1001',15500000.00,0.00,''),
(223,84,'1101',0.00,15500000.00,''),
(224,85,'1101',15500000.00,0.00,''),
(225,85,'4001',0.00,3000000.00,''),
(226,85,'4002',0.00,12000000.00,''),
(227,85,'4003',0.00,500000.00,''),
(228,86,'1201',1500000.00,0.00,''),
(229,86,'1001',0.00,1500000.00,''),
(230,87,'5004',1700000.00,0.00,''),
(231,87,'1201',0.00,1500000.00,''),
(232,87,'1001',0.00,200000.00,''),
(233,88,'1001',15500000.00,0.00,''),
(234,88,'1101',0.00,15500000.00,''),
(235,89,'1101',15500000.00,0.00,''),
(236,89,'4001',0.00,3000000.00,''),
(237,89,'4002',0.00,12000000.00,''),
(238,89,'4003',0.00,500000.00,''),
(239,90,'1201',1500000.00,0.00,''),
(240,90,'1001',0.00,1500000.00,''),
(241,91,'5004',1700000.00,0.00,''),
(242,91,'1201',0.00,1500000.00,''),
(243,91,'1001',0.00,200000.00,''),
(244,92,'1001',15500000.00,0.00,''),
(245,92,'1101',0.00,15500000.00,''),
(246,93,'1101',15500000.00,0.00,''),
(247,93,'4001',0.00,3000000.00,''),
(248,93,'4002',0.00,12000000.00,''),
(249,93,'4003',0.00,500000.00,''),
(250,94,'1201',1500000.00,0.00,''),
(251,94,'1001',0.00,1500000.00,''),
(252,95,'5004',1700000.00,0.00,''),
(253,95,'1201',0.00,1500000.00,''),
(254,95,'1001',0.00,200000.00,''),
(255,96,'1001',15500000.00,0.00,''),
(256,96,'1101',0.00,15500000.00,''),
(257,97,'1101',15500000.00,0.00,''),
(258,97,'4001',0.00,3000000.00,''),
(259,97,'4002',0.00,12000000.00,''),
(260,97,'4003',0.00,500000.00,''),
(261,98,'1201',1500000.00,0.00,''),
(262,98,'1001',0.00,1500000.00,''),
(263,99,'5004',1700000.00,0.00,''),
(264,99,'1201',0.00,1500000.00,''),
(265,99,'1001',0.00,200000.00,''),
(266,100,'1001',15500000.00,0.00,''),
(267,100,'1101',0.00,15500000.00,''),
(268,101,'1101',15500000.00,0.00,''),
(269,101,'4001',0.00,3000000.00,''),
(270,101,'4002',0.00,12000000.00,''),
(271,101,'4003',0.00,500000.00,''),
(272,102,'1201',1500000.00,0.00,''),
(273,102,'1001',0.00,1500000.00,''),
(274,103,'5004',1700000.00,0.00,''),
(275,103,'1201',0.00,1500000.00,''),
(276,103,'1001',0.00,200000.00,''),
(277,104,'1001',15500000.00,0.00,''),
(278,104,'1101',0.00,15500000.00,''),
(279,105,'1101',15500000.00,0.00,''),
(280,105,'4001',0.00,3000000.00,''),
(281,105,'4002',0.00,12000000.00,''),
(282,105,'4003',0.00,500000.00,''),
(283,106,'1201',1500000.00,0.00,''),
(284,106,'1001',0.00,1500000.00,''),
(285,107,'5004',1700000.00,0.00,''),
(286,107,'1201',0.00,1500000.00,''),
(287,107,'1001',0.00,200000.00,''),
(288,108,'1001',15500000.00,0.00,''),
(289,108,'1101',0.00,15500000.00,''),
(290,109,'1101',15500000.00,0.00,''),
(291,109,'4001',0.00,3000000.00,''),
(292,109,'4002',0.00,12000000.00,''),
(293,109,'4003',0.00,500000.00,''),
(294,110,'1201',1500000.00,0.00,''),
(295,110,'1001',0.00,1500000.00,''),
(296,111,'5004',1700000.00,0.00,''),
(297,111,'1201',0.00,1500000.00,''),
(298,111,'1001',0.00,200000.00,''),
(299,112,'1001',15500000.00,0.00,''),
(300,112,'1101',0.00,15500000.00,''),
(301,113,'1101',15500000.00,0.00,''),
(302,113,'4001',0.00,3000000.00,''),
(303,113,'4002',0.00,12000000.00,''),
(304,113,'4003',0.00,500000.00,''),
(305,114,'1201',1500000.00,0.00,''),
(306,114,'1001',0.00,1500000.00,''),
(307,115,'5004',1700000.00,0.00,''),
(308,115,'1201',0.00,1500000.00,''),
(309,115,'1001',0.00,200000.00,''),
(310,116,'1001',15500000.00,0.00,''),
(311,116,'1101',0.00,15500000.00,''),
(312,117,'1101',15500000.00,0.00,''),
(313,117,'4001',0.00,3000000.00,''),
(314,117,'4002',0.00,12000000.00,''),
(315,117,'4003',0.00,500000.00,''),
(316,118,'1201',1500000.00,0.00,''),
(317,118,'1001',0.00,1500000.00,''),
(318,119,'5004',1700000.00,0.00,''),
(319,119,'1201',0.00,1500000.00,''),
(320,119,'1001',0.00,200000.00,''),
(321,120,'1001',10500000.00,0.00,''),
(322,120,'1101',0.00,10500000.00,''),
(323,121,'1101',10500000.00,0.00,''),
(324,121,'4001',0.00,2500000.00,''),
(325,121,'4002',0.00,7500000.00,''),
(326,121,'4003',0.00,500000.00,''),
(327,122,'5003',200000.00,0.00,'Komisi B17 Implementator'),
(328,122,'1001',0.00,200000.00,'Transfer komisi B17 Implementator'),
(329,123,'5003',450000.00,0.00,'Komisi B17 Implementator'),
(330,123,'1001',0.00,450000.00,'Transfer komisi B17 Implementator'),
(331,124,'1001',14500000.00,0.00,''),
(332,124,'1101',0.00,14500000.00,''),
(333,125,'1101',14500000.00,0.00,''),
(334,125,'4001',0.00,2500000.00,''),
(335,125,'4002',0.00,12000000.00,''),
(336,126,'5003',410000.00,0.00,'Komisi B17 Saved Partner'),
(337,126,'1001',0.00,410000.00,'Transfer komisi B17 Saved Partner'),
(338,127,'1201',1500000.00,0.00,''),
(339,127,'1001',0.00,1500000.00,''),
(340,128,'5004',1700000.00,0.00,''),
(341,128,'1201',0.00,1500000.00,''),
(342,128,'1001',0.00,200000.00,''),
(343,129,'1001',10500000.00,0.00,''),
(344,129,'1101',0.00,10500000.00,''),
(345,130,'1101',10500000.00,0.00,''),
(346,130,'4001',0.00,2500000.00,''),
(347,130,'4002',0.00,7500000.00,''),
(348,130,'4003',0.00,500000.00,''),
(349,131,'5003',200000.00,0.00,'Komisi B17 Implementator'),
(350,131,'1001',0.00,200000.00,'Transfer komisi B17 Implementator'),
(351,132,'5003',450000.00,0.00,'Komisi B17 Implementator'),
(352,132,'1001',0.00,450000.00,'Transfer komisi B17 Implementator'),
(353,133,'1001',14500000.00,0.00,''),
(354,133,'1101',0.00,14500000.00,''),
(355,134,'1101',14500000.00,0.00,''),
(356,134,'4001',0.00,2500000.00,''),
(357,134,'4002',0.00,12000000.00,''),
(358,135,'5003',410000.00,0.00,'Komisi B17 Saved Partner'),
(359,135,'1001',0.00,410000.00,'Transfer komisi B17 Saved Partner'),
(360,136,'1201',1500000.00,0.00,''),
(361,136,'1001',0.00,1500000.00,''),
(362,137,'5004',1700000.00,0.00,''),
(363,137,'1201',0.00,1500000.00,''),
(364,137,'1001',0.00,200000.00,''),
(365,138,'1001',10500000.00,0.00,''),
(366,138,'1101',0.00,10500000.00,''),
(367,139,'1101',10500000.00,0.00,''),
(368,139,'4001',0.00,2500000.00,''),
(369,139,'4002',0.00,7500000.00,''),
(370,139,'4003',0.00,500000.00,''),
(371,140,'5003',200000.00,0.00,'Komisi B17 Implementator'),
(372,140,'1001',0.00,200000.00,'Transfer komisi B17 Implementator'),
(373,141,'5003',450000.00,0.00,'Komisi B17 Implementator'),
(374,141,'1001',0.00,450000.00,'Transfer komisi B17 Implementator'),
(375,142,'1001',14500000.00,0.00,''),
(376,142,'1101',0.00,14500000.00,''),
(377,143,'1101',14500000.00,0.00,''),
(378,143,'4001',0.00,2500000.00,''),
(379,143,'4002',0.00,12000000.00,''),
(380,144,'5003',410000.00,0.00,'Komisi B17 Saved Partner'),
(381,144,'1001',0.00,410000.00,'Transfer komisi B17 Saved Partner'),
(382,145,'1201',1500000.00,0.00,''),
(383,145,'1001',0.00,1500000.00,''),
(384,146,'5004',1700000.00,0.00,''),
(385,146,'1201',0.00,1500000.00,''),
(386,146,'1001',0.00,200000.00,'');
/*!40000 ALTER TABLE `saas_journal_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_journals`
--

DROP TABLE IF EXISTS `saas_journals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_journals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `journal_ref` varchar(80) NOT NULL,
  `journal_date` date NOT NULL,
  `description` varchar(255) NOT NULL,
  `source_type` varchar(40) DEFAULT NULL,
  `source_id` varchar(80) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_journal_ref` (`journal_ref`),
  KEY `idx_journal_date` (`journal_date`)
) ENGINE=InnoDB AUTO_INCREMENT=210 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_journals`
--

LOCK TABLES `saas_journals` WRITE;
/*!40000 ALTER TABLE `saas_journals` DISABLE KEYS */;
INSERT INTO `saas_journals` VALUES
(23,'PAYROLL-2026-12-1','2026-12-28','Payroll Owner 2026-12','payroll','0',25,'2026-12-01 02:18:16'),
(24,'INV-PAID-6','2026-12-01','Pelunasan invoice INV-261201-4EC8FD1D','invoice','6',25,'2026-12-01 02:18:16'),
(25,'INV-REV-6','2026-12-01','Pengakuan pendapatan invoice INV-261201-4EC8FD1D','invoice','6',25,'2026-12-01 02:18:16'),
(26,'TRAVEL-PAY-6','2026-12-01','Pencairan uang muka dinas 6','travel','6',25,'2026-12-01 02:18:16'),
(27,'TRAVEL-SETTLE-6','2026-12-01','Settlement LPJ perjalanan dinas 6','travel','6',25,'2026-12-01 02:18:16'),
(28,'INV-PAID-7','2026-12-01','Pelunasan invoice INV-261201-083513DB','invoice','7',32,'2026-12-01 02:21:24'),
(29,'INV-REV-7','2026-12-01','Pengakuan pendapatan invoice INV-261201-083513DB','invoice','7',32,'2026-12-01 02:21:24'),
(30,'TRAVEL-PAY-7','2026-12-01','Pencairan uang muka dinas 7','travel','7',32,'2026-12-01 02:21:24'),
(31,'TRAVEL-SETTLE-7','2026-12-01','Settlement LPJ perjalanan dinas 7','travel','7',32,'2026-12-01 02:21:24'),
(32,'INV-PAID-8','2026-12-01','Pelunasan invoice INV-261201-C841205E','invoice','8',37,'2026-12-01 02:29:28'),
(33,'INV-REV-8','2026-12-01','Pengakuan pendapatan invoice INV-261201-C841205E','invoice','8',37,'2026-12-01 02:29:28'),
(34,'TRAVEL-PAY-8','2026-12-01','Pencairan uang muka dinas 8','travel','8',37,'2026-12-01 02:29:28'),
(35,'TRAVEL-SETTLE-8','2026-12-01','Settlement LPJ perjalanan dinas 8','travel','8',37,'2026-12-01 02:29:28'),
(36,'INV-PAID-9','2026-12-01','Pelunasan invoice INV-261201-80E90BE1','invoice','9',42,'2026-12-01 02:30:40'),
(37,'INV-REV-9','2026-12-01','Pengakuan pendapatan invoice INV-261201-80E90BE1','invoice','9',42,'2026-12-01 02:30:40'),
(38,'TRAVEL-PAY-9','2026-12-01','Pencairan uang muka dinas 9','travel','9',42,'2026-12-01 02:30:40'),
(39,'TRAVEL-SETTLE-9','2026-12-01','Settlement LPJ perjalanan dinas 9','travel','9',42,'2026-12-01 02:30:40'),
(40,'INV-PAID-10','2026-12-01','Pelunasan invoice INV-261201-FF825225','invoice','10',49,'2026-12-01 02:33:15'),
(41,'INV-REV-10','2026-12-01','Pengakuan pendapatan invoice INV-261201-FF825225','invoice','10',49,'2026-12-01 02:33:15'),
(42,'TRAVEL-PAY-10','2026-12-01','Pencairan uang muka dinas 10','travel','10',49,'2026-12-01 02:33:15'),
(43,'TRAVEL-SETTLE-10','2026-12-01','Settlement LPJ perjalanan dinas 10','travel','10',49,'2026-12-01 02:33:15'),
(44,'INV-PAID-11','2026-12-01','Pelunasan invoice INV-261201-1417F97B','invoice','11',54,'2026-12-01 02:36:46'),
(45,'INV-REV-11','2026-12-01','Pengakuan pendapatan invoice INV-261201-1417F97B','invoice','11',54,'2026-12-01 02:36:46'),
(46,'TRAVEL-PAY-11','2026-12-01','Pencairan uang muka dinas 11','travel','11',54,'2026-12-01 02:36:47'),
(47,'TRAVEL-SETTLE-11','2026-12-01','Settlement LPJ perjalanan dinas 11','travel','11',54,'2026-12-01 02:36:47'),
(48,'INV-PAID-12','2026-12-01','Pelunasan invoice INV-261201-49AC006F','invoice','12',59,'2026-12-01 02:39:31'),
(49,'INV-REV-12','2026-12-01','Pengakuan pendapatan invoice INV-261201-49AC006F','invoice','12',59,'2026-12-01 02:39:31'),
(50,'TRAVEL-PAY-12','2026-12-01','Pencairan uang muka dinas 12','travel','12',59,'2026-12-01 02:39:31'),
(51,'TRAVEL-SETTLE-12','2026-12-01','Settlement LPJ perjalanan dinas 12','travel','12',59,'2026-12-01 02:39:31'),
(52,'INV-PAID-13','2026-12-01','Pelunasan invoice INV-261201-E2690B59','invoice','13',69,'2026-12-01 10:01:39'),
(53,'INV-REV-13','2026-12-01','Pengakuan pendapatan invoice INV-261201-E2690B59','invoice','13',69,'2026-12-01 10:01:39'),
(54,'TRAVEL-PAY-13','2026-12-01','Pencairan uang muka dinas 13','travel','13',69,'2026-12-01 10:01:39'),
(55,'TRAVEL-SETTLE-13','2026-12-01','Settlement LPJ perjalanan dinas 13','travel','13',69,'2026-12-01 10:01:39'),
(56,'INV-PAID-14','2026-12-01','Pelunasan invoice INV-261201-34E5E8FD','invoice','14',72,'2026-12-01 10:05:37'),
(57,'INV-REV-14','2026-12-01','Pengakuan pendapatan invoice INV-261201-34E5E8FD','invoice','14',72,'2026-12-01 10:05:37'),
(58,'TRAVEL-PAY-14','2026-12-01','Pencairan uang muka dinas 14','travel','14',72,'2026-12-01 10:05:37'),
(59,'TRAVEL-SETTLE-14','2026-12-01','Settlement LPJ perjalanan dinas 14','travel','14',72,'2026-12-01 10:05:37'),
(60,'INV-PAID-15','2026-12-01','Pelunasan invoice INV-261201-0AC3D2F7','invoice','15',75,'2026-12-01 10:08:19'),
(61,'INV-REV-15','2026-12-01','Pengakuan pendapatan invoice INV-261201-0AC3D2F7','invoice','15',75,'2026-12-01 10:08:19'),
(62,'TRAVEL-PAY-15','2026-12-01','Pencairan uang muka dinas 15','travel','15',75,'2026-12-01 10:08:19'),
(63,'TRAVEL-SETTLE-15','2026-12-01','Settlement LPJ perjalanan dinas 15','travel','15',75,'2026-12-01 10:08:19'),
(64,'INV-PAID-16','2026-12-01','Pelunasan invoice INV-261201-FFD7AE41','invoice','16',88,'2026-12-01 18:06:15'),
(65,'INV-REV-16','2026-12-01','Pengakuan pendapatan invoice INV-261201-FFD7AE41','invoice','16',88,'2026-12-01 18:06:15'),
(66,'TRAVEL-PAY-17','2026-12-01','Pencairan uang muka dinas 17','travel','17',88,'2026-12-01 18:06:15'),
(67,'TRAVEL-SETTLE-17','2026-12-01','Settlement LPJ perjalanan dinas 17','travel','17',88,'2026-12-01 18:06:15'),
(68,'INV-PAID-17','2026-12-01','Pelunasan invoice INV-261201-5284E682','invoice','17',93,'2026-12-01 18:06:56'),
(69,'INV-REV-17','2026-12-01','Pengakuan pendapatan invoice INV-261201-5284E682','invoice','17',93,'2026-12-01 18:06:56'),
(70,'TRAVEL-PAY-18','2026-12-01','Pencairan uang muka dinas 18','travel','18',93,'2026-12-01 18:06:56'),
(71,'TRAVEL-SETTLE-18','2026-12-01','Settlement LPJ perjalanan dinas 18','travel','18',93,'2026-12-01 18:06:56'),
(72,'INV-PAID-18','2026-12-01','Pelunasan invoice INV-261201-8B5DF0C9','invoice','18',98,'2026-12-01 18:08:09'),
(73,'INV-REV-18','2026-12-01','Pengakuan pendapatan invoice INV-261201-8B5DF0C9','invoice','18',98,'2026-12-01 18:08:09'),
(74,'TRAVEL-PAY-19','2026-12-01','Pencairan uang muka dinas 19','travel','19',98,'2026-12-01 18:08:09'),
(75,'TRAVEL-SETTLE-19','2026-12-01','Settlement LPJ perjalanan dinas 19','travel','19',98,'2026-12-01 18:08:09'),
(76,'INV-PAID-19','2026-12-01','Pelunasan invoice INV-261201-DE34C583','invoice','19',103,'2026-12-01 20:13:36'),
(77,'INV-REV-19','2026-12-01','Pengakuan pendapatan invoice INV-261201-DE34C583','invoice','19',103,'2026-12-01 20:13:36'),
(78,'TRAVEL-PAY-20','2026-12-01','Pencairan uang muka dinas 20','travel','20',103,'2026-12-01 20:13:36'),
(79,'TRAVEL-SETTLE-20','2026-12-01','Settlement LPJ perjalanan dinas 20','travel','20',103,'2026-12-01 20:13:36'),
(80,'INV-PAID-20','2026-12-01','Pelunasan invoice INV-261201-19C5E0DD','invoice','20',108,'2026-12-01 20:17:35'),
(81,'INV-REV-20','2026-12-01','Pengakuan pendapatan invoice INV-261201-19C5E0DD','invoice','20',108,'2026-12-01 20:17:35'),
(82,'TRAVEL-PAY-21','2026-12-01','Pencairan uang muka dinas 21','travel','21',108,'2026-12-01 20:17:35'),
(83,'TRAVEL-SETTLE-21','2026-12-01','Settlement LPJ perjalanan dinas 21','travel','21',108,'2026-12-01 20:17:35'),
(84,'INV-PAID-21','2026-12-01','Pelunasan invoice INV-261201-C7B4A5C8','invoice','21',113,'2026-12-01 20:18:24'),
(85,'INV-REV-21','2026-12-01','Pengakuan pendapatan invoice INV-261201-C7B4A5C8','invoice','21',113,'2026-12-01 20:18:24'),
(86,'TRAVEL-PAY-22','2026-12-01','Pencairan uang muka dinas 22','travel','22',113,'2026-12-01 20:18:25'),
(87,'TRAVEL-SETTLE-22','2026-12-01','Settlement LPJ perjalanan dinas 22','travel','22',113,'2026-12-01 20:18:25'),
(88,'INV-PAID-22','2026-12-01','Pelunasan invoice INV-261201-A139775A','invoice','22',126,'2026-12-01 20:23:17'),
(89,'INV-REV-22','2026-12-01','Pengakuan pendapatan invoice INV-261201-A139775A','invoice','22',126,'2026-12-01 20:23:17'),
(90,'TRAVEL-PAY-23','2026-12-01','Pencairan uang muka dinas 23','travel','23',126,'2026-12-01 20:23:17'),
(91,'TRAVEL-SETTLE-23','2026-12-01','Settlement LPJ perjalanan dinas 23','travel','23',126,'2026-12-01 20:23:17'),
(92,'INV-PAID-23','2026-12-01','Pelunasan invoice INV-261201-771513FD','invoice','23',131,'2026-12-01 20:27:42'),
(93,'INV-REV-23','2026-12-01','Pengakuan pendapatan invoice INV-261201-771513FD','invoice','23',131,'2026-12-01 20:27:42'),
(94,'TRAVEL-PAY-24','2026-12-01','Pencairan uang muka dinas 24','travel','24',131,'2026-12-01 20:27:42'),
(95,'TRAVEL-SETTLE-24','2026-12-01','Settlement LPJ perjalanan dinas 24','travel','24',131,'2026-12-01 20:27:43'),
(96,'INV-PAID-24','2026-12-01','Pelunasan invoice INV-261201-AF6AAF07','invoice','24',136,'2026-12-01 20:34:07'),
(97,'INV-REV-24','2026-12-01','Pengakuan pendapatan invoice INV-261201-AF6AAF07','invoice','24',136,'2026-12-01 20:34:07'),
(98,'TRAVEL-PAY-25','2026-12-01','Pencairan uang muka dinas 25','travel','25',136,'2026-12-01 20:34:07'),
(99,'TRAVEL-SETTLE-25','2026-12-01','Settlement LPJ perjalanan dinas 25','travel','25',136,'2026-12-01 20:34:07'),
(100,'INV-PAID-25','2026-12-02','Pelunasan invoice INV-261202-C339F074','invoice','25',141,'2026-12-02 01:02:59'),
(101,'INV-REV-25','2026-12-02','Pengakuan pendapatan invoice INV-261202-C339F074','invoice','25',141,'2026-12-02 01:02:59'),
(102,'TRAVEL-PAY-26','2026-12-02','Pencairan uang muka dinas 26','travel','26',141,'2026-12-02 01:02:59'),
(103,'TRAVEL-SETTLE-26','2026-12-02','Settlement LPJ perjalanan dinas 26','travel','26',141,'2026-12-02 01:02:59'),
(104,'INV-PAID-26','2026-12-02','Pelunasan invoice INV-261202-6EAE47F0','invoice','26',144,'2026-12-02 08:19:29'),
(105,'INV-REV-26','2026-12-02','Pengakuan pendapatan invoice INV-261202-6EAE47F0','invoice','26',144,'2026-12-02 08:19:29'),
(106,'TRAVEL-PAY-27','2026-12-02','Pencairan uang muka dinas 27','travel','27',144,'2026-12-02 08:19:29'),
(107,'TRAVEL-SETTLE-27','2026-12-02','Settlement LPJ perjalanan dinas 27','travel','27',144,'2026-12-02 08:19:29'),
(108,'INV-PAID-27','2026-12-02','Pelunasan invoice INV-261202-C40FD232','invoice','27',147,'2026-12-02 09:24:07'),
(109,'INV-REV-27','2026-12-02','Pengakuan pendapatan invoice INV-261202-C40FD232','invoice','27',147,'2026-12-02 09:24:07'),
(110,'TRAVEL-PAY-28','2026-12-02','Pencairan uang muka dinas 28','travel','28',147,'2026-12-02 09:24:07'),
(111,'TRAVEL-SETTLE-28','2026-12-02','Settlement LPJ perjalanan dinas 28','travel','28',147,'2026-12-02 09:24:07'),
(112,'INV-PAID-28','2026-12-02','Pelunasan invoice INV-261202-9D344810','invoice','28',150,'2026-12-02 09:25:39'),
(113,'INV-REV-28','2026-12-02','Pengakuan pendapatan invoice INV-261202-9D344810','invoice','28',150,'2026-12-02 09:25:39'),
(114,'TRAVEL-PAY-29','2026-12-02','Pencairan uang muka dinas 29','travel','29',150,'2026-12-02 09:25:40'),
(115,'TRAVEL-SETTLE-29','2026-12-02','Settlement LPJ perjalanan dinas 29','travel','29',150,'2026-12-02 09:25:40'),
(116,'INV-PAID-29','2026-12-02','Pelunasan invoice INV-261202-46051F32','invoice','29',153,'2026-12-02 09:42:00'),
(117,'INV-REV-29','2026-12-02','Pengakuan pendapatan invoice INV-261202-46051F32','invoice','29',153,'2026-12-02 09:42:00'),
(118,'TRAVEL-PAY-30','2026-12-02','Pencairan uang muka dinas 30','travel','30',153,'2026-12-02 09:42:00'),
(119,'TRAVEL-SETTLE-30','2026-12-02','Settlement LPJ perjalanan dinas 30','travel','30',153,'2026-12-02 09:42:00'),
(120,'INV-PAID-30','2026-12-02','Pelunasan invoice INV-261202-7CDD11A1','invoice','30',160,'2026-12-02 09:55:40'),
(121,'INV-REV-30','2026-12-02','Pengakuan pendapatan invoice INV-261202-7CDD11A1','invoice','30',160,'2026-12-02 09:55:40'),
(122,'PAY-COM-31-20261202095540-EA3415','2026-12-02','Pencairan komisi mitra B17 Implementator','commission','31',160,'2026-12-02 09:55:40'),
(123,'PAY-COM-31-20261202095540-99184F','2026-12-02','Pencairan komisi mitra B17 Implementator','commission','31',160,'2026-12-02 09:55:40'),
(124,'INV-PAID-31','2026-12-02','Pelunasan invoice INV-261202-1AEC5501','invoice','31',160,'2026-12-02 09:55:40'),
(125,'INV-REV-31','2026-12-02','Pengakuan pendapatan invoice INV-261202-1AEC5501','invoice','31',160,'2026-12-02 09:55:40'),
(126,'PAY-COM-32-20261202095540-928174','2026-12-02','Pencairan komisi mitra B17 Saved Partner','commission','32',160,'2026-12-02 09:55:40'),
(127,'TRAVEL-PAY-31','2026-12-02','Pencairan uang muka dinas 31','travel','31',160,'2026-12-02 09:55:40'),
(128,'TRAVEL-SETTLE-31','2026-12-02','Settlement LPJ perjalanan dinas 31','travel','31',160,'2026-12-02 09:55:40'),
(129,'INV-PAID-32','2026-12-02','Pelunasan invoice INV-261202-4BAC4F9A','invoice','32',163,'2026-12-02 10:01:33'),
(130,'INV-REV-32','2026-12-02','Pengakuan pendapatan invoice INV-261202-4BAC4F9A','invoice','32',163,'2026-12-02 10:01:33'),
(131,'PAY-COM-33-20261202100133-219557','2026-12-02','Pencairan komisi mitra B17 Implementator','commission','33',163,'2026-12-02 10:01:33'),
(132,'PAY-COM-33-20261202100133-41C4F2','2026-12-02','Pencairan komisi mitra B17 Implementator','commission','33',163,'2026-12-02 10:01:33'),
(133,'INV-PAID-33','2026-12-02','Pelunasan invoice INV-261202-50E82BD5','invoice','33',163,'2026-12-02 10:01:33'),
(134,'INV-REV-33','2026-12-02','Pengakuan pendapatan invoice INV-261202-50E82BD5','invoice','33',163,'2026-12-02 10:01:33'),
(135,'PAY-COM-34-20261202100133-CF2085','2026-12-02','Pencairan komisi mitra B17 Saved Partner','commission','34',163,'2026-12-02 10:01:33'),
(136,'TRAVEL-PAY-32','2026-12-02','Pencairan uang muka dinas 32','travel','32',163,'2026-12-02 10:01:33'),
(137,'TRAVEL-SETTLE-32','2026-12-02','Settlement LPJ perjalanan dinas 32','travel','32',163,'2026-12-02 10:01:33'),
(138,'INV-PAID-34','2026-12-02','Pelunasan invoice INV-261202-43EAE3C3','invoice','34',166,'2026-12-02 10:07:43'),
(139,'INV-REV-34','2026-12-02','Pengakuan pendapatan invoice INV-261202-43EAE3C3','invoice','34',166,'2026-12-02 10:07:43'),
(140,'PAY-COM-35-20261202100743-B70BBD','2026-12-02','Pencairan komisi mitra B17 Implementator','commission','35',166,'2026-12-02 10:07:43'),
(141,'PAY-COM-35-20261202100743-D1F5FB','2026-12-02','Pencairan komisi mitra B17 Implementator','commission','35',166,'2026-12-02 10:07:43'),
(142,'INV-PAID-35','2026-12-02','Pelunasan invoice INV-261202-944FD7DC','invoice','35',166,'2026-12-02 10:07:43'),
(143,'INV-REV-35','2026-12-02','Pengakuan pendapatan invoice INV-261202-944FD7DC','invoice','35',166,'2026-12-02 10:07:43'),
(144,'PAY-COM-36-20261202100743-0AFB57','2026-12-02','Pencairan komisi mitra B17 Saved Partner','commission','36',166,'2026-12-02 10:07:43'),
(145,'TRAVEL-PAY-33','2026-12-02','Pencairan uang muka dinas 33','travel','33',166,'2026-12-02 10:07:43'),
(146,'TRAVEL-SETTLE-33','2026-12-02','Settlement LPJ perjalanan dinas 33','travel','33',166,'2026-12-02 10:07:43');
/*!40000 ALTER TABLE `saas_journals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_leads`
--

DROP TABLE IF EXISTS `saas_leads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_leads` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_sekolah` varchar(160) NOT NULL,
  `jenjang` varchar(40) NOT NULL DEFAULT 'MA/SMA',
  `jumlah_siswa` int(10) unsigned NOT NULL DEFAULT 250,
  `rentang_siswa` varchar(40) DEFAULT NULL,
  `kabupaten_kota` varchar(120) DEFAULT NULL,
  `nama_pic` varchar(120) NOT NULL,
  `jabatan` varchar(80) DEFAULT NULL,
  `no_wa` varchar(30) NOT NULL,
  `kebutuhan_utama` varchar(120) DEFAULT NULL,
  `paket_minat` varchar(80) DEFAULT NULL,
  `butuh_custom_domain` tinyint(1) NOT NULL DEFAULT 0,
  `sumber_lead` varchar(60) NOT NULL DEFAULT 'landing_page',
  `status` enum('lead_baru','dihubungi','jadwal_demo','trial','menunggu_bos','closing','batal') NOT NULL DEFAULT 'lead_baru',
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=172 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_leads`
--

LOCK TABLES `saas_leads` WRITE;
/*!40000 ALTER TABLE `saas_leads` DISABLE KEYS */;
INSERT INTO `saas_leads` VALUES
(40,'Sekolah','SMA / MA',250,'150 - 300 siswa','','No CSRF','','6281234567890','Jadwalkan Demo Produk','konsultasi',0,'landing_page','lead_baru','','2026-12-01 09:30:13');
/*!40000 ALTER TABLE `saas_leads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_legal_documents`
--

DROP TABLE IF EXISTS `saas_legal_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_legal_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `doc_type` varchar(40) NOT NULL,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `partner_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `parties_json` text DEFAULT NULL,
  `content_html` mediumtext DEFAULT NULL,
  `docx_path` varchar(255) DEFAULT NULL,
  `archive_scan_path` varchar(255) DEFAULT NULL,
  `status` enum('draft','sent','signed') NOT NULL DEFAULT 'draft',
  `created_by` int(10) unsigned DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `signed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_type_status` (`doc_type`,`status`),
  KEY `idx_tenant` (`tenant_id`)
) ENGINE=InnoDB AUTO_INCREMENT=201 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_legal_documents`
--

LOCK TABLES `saas_legal_documents` WRITE;
/*!40000 ALTER TABLE `saas_legal_documents` DISABLE KEYS */;
INSERT INTO `saas_legal_documents` VALUES
(141,'pks_spk',3,30,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202094200-37953a.docx',NULL,'draft',153,NULL,NULL,'2026-12-02 09:42:00'),
(142,'mou_moa',3,30,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202094201-b3c95a.docx',NULL,'draft',153,NULL,NULL,'2026-12-02 09:42:01'),
(143,'partner_agreement',3,30,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202094201-8a1b16.docx',NULL,'draft',153,NULL,NULL,'2026-12-02 09:42:01'),
(144,'domain_sch_id',3,30,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202094201-6b5837.docx',NULL,'draft',153,NULL,NULL,'2026-12-02 09:42:01'),
(145,'bast',3,30,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202094201-c0c22a.docx',NULL,'draft',153,NULL,NULL,'2026-12-02 09:42:01'),
(146,'pks_spk',3,31,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202095540-2de24d.docx',NULL,'draft',160,NULL,NULL,'2026-12-02 09:55:40'),
(147,'mou_moa',3,31,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202095540-35aa8e.docx',NULL,'draft',160,NULL,NULL,'2026-12-02 09:55:40'),
(148,'partner_agreement',3,31,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202095540-97f757.docx',NULL,'draft',160,NULL,NULL,'2026-12-02 09:55:40'),
(149,'domain_sch_id',3,31,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202095540-e9a735.docx',NULL,'draft',160,NULL,NULL,'2026-12-02 09:55:40'),
(150,'bast',3,31,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202095540-7a3d2d.docx',NULL,'draft',160,NULL,NULL,'2026-12-02 09:55:40'),
(151,'pks_spk',3,33,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202100133-adc175.docx',NULL,'draft',163,NULL,NULL,'2026-12-02 10:01:33'),
(152,'mou_moa',3,33,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202100133-0452d6.docx',NULL,'draft',163,NULL,NULL,'2026-12-02 10:01:33'),
(153,'partner_agreement',3,33,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202100133-ba2667.docx',NULL,'draft',163,NULL,NULL,'2026-12-02 10:01:33'),
(154,'domain_sch_id',3,33,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202100133-91680c.docx',NULL,'draft',163,NULL,NULL,'2026-12-02 10:01:33'),
(155,'bast',3,33,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202100133-a97c1f.docx',NULL,'draft',163,NULL,NULL,'2026-12-02 10:01:33'),
(156,'pks_spk',3,35,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202100743-397274.docx',NULL,'draft',166,NULL,NULL,'2026-12-02 10:07:43'),
(157,'mou_moa',3,35,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202100743-96975e.docx',NULL,'draft',166,NULL,NULL,'2026-12-02 10:07:43'),
(158,'partner_agreement',3,35,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202100743-d89dad.docx',NULL,'draft',166,NULL,NULL,'2026-12-02 10:07:43'),
(159,'domain_sch_id',3,35,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202100743-a27394.docx',NULL,'draft',166,NULL,NULL,'2026-12-02 10:07:43'),
(160,'bast',3,35,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202100743-1b8c14.docx',NULL,'draft',166,NULL,NULL,'2026-12-02 10:07:43'),
(161,'pks_spk',3,37,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202102308-742b8f.docx',NULL,'draft',169,NULL,NULL,'2026-12-02 10:23:08'),
(162,'mou_moa',3,37,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202102308-bd5d1b.docx',NULL,'draft',169,NULL,NULL,'2026-12-02 10:23:08'),
(163,'partner_agreement',3,37,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202102308-779acf.docx',NULL,'draft',169,NULL,NULL,'2026-12-02 10:23:08'),
(164,'domain_sch_id',3,37,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202102308-3456b2.docx',NULL,'draft',169,NULL,NULL,'2026-12-02 10:23:08'),
(165,'bast',3,37,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202102308-e706c6.docx',NULL,'draft',169,NULL,NULL,'2026-12-02 10:23:08'),
(166,'pks_spk',3,39,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202102918-411647.docx',NULL,'draft',172,NULL,NULL,'2026-12-02 10:29:18'),
(167,'mou_moa',3,39,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202102918-635cd6.docx',NULL,'draft',172,NULL,NULL,'2026-12-02 10:29:18'),
(168,'partner_agreement',3,39,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202102918-094fb8.docx',NULL,'draft',172,NULL,NULL,'2026-12-02 10:29:18'),
(169,'domain_sch_id',3,39,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202102918-770027.docx',NULL,'draft',172,NULL,NULL,'2026-12-02 10:29:18'),
(170,'bast',3,39,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202102918-e77848.docx',NULL,'draft',172,NULL,NULL,'2026-12-02 10:29:18'),
(171,'pks_spk',3,41,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202103745-8b9c41.docx',NULL,'draft',175,NULL,NULL,'2026-12-02 10:37:45'),
(172,'mou_moa',3,41,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202103745-81e788.docx',NULL,'draft',175,NULL,NULL,'2026-12-02 10:37:45'),
(173,'partner_agreement',3,41,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202103745-0bc6ef.docx',NULL,'draft',175,NULL,NULL,'2026-12-02 10:37:45'),
(174,'domain_sch_id',3,41,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202103745-900fff.docx',NULL,'draft',175,NULL,NULL,'2026-12-02 10:37:45'),
(175,'bast',3,41,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202103745-572c1b.docx',NULL,'draft',175,NULL,NULL,'2026-12-02 10:37:45'),
(176,'pks_spk',3,43,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202104810-a38597.docx',NULL,'draft',178,NULL,NULL,'2026-12-02 10:48:10'),
(177,'mou_moa',3,43,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202104810-2ebdd0.docx',NULL,'draft',178,NULL,NULL,'2026-12-02 10:48:10'),
(178,'partner_agreement',3,43,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202104810-3fcc40.docx',NULL,'draft',178,NULL,NULL,'2026-12-02 10:48:10'),
(179,'domain_sch_id',3,43,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202104810-c789f4.docx',NULL,'draft',178,NULL,NULL,'2026-12-02 10:48:10'),
(180,'bast',3,43,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202104810-cfa4d3.docx',NULL,'draft',178,NULL,NULL,'2026-12-02 10:48:10'),
(181,'pks_spk',3,45,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202105041-e52c10.docx',NULL,'draft',181,NULL,NULL,'2026-12-02 10:50:41'),
(182,'mou_moa',3,45,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202105041-7bc0a0.docx',NULL,'draft',181,NULL,NULL,'2026-12-02 10:50:41'),
(183,'partner_agreement',3,45,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202105041-58aa86.docx',NULL,'draft',181,NULL,NULL,'2026-12-02 10:50:41'),
(184,'domain_sch_id',3,45,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202105041-bbb978.docx',NULL,'draft',181,NULL,NULL,'2026-12-02 10:50:41'),
(185,'bast',3,45,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202105041-85b3ea.docx',NULL,'draft',181,NULL,NULL,'2026-12-02 10:50:41'),
(186,'pks_spk',3,47,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202105153-051567.docx',NULL,'draft',184,NULL,NULL,'2026-12-02 10:51:53'),
(187,'mou_moa',3,47,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202105153-fa4ff4.docx',NULL,'draft',184,NULL,NULL,'2026-12-02 10:51:53'),
(188,'partner_agreement',3,47,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202105153-83958d.docx',NULL,'draft',184,NULL,NULL,'2026-12-02 10:51:53'),
(189,'domain_sch_id',3,47,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202105153-e03acc.docx',NULL,'draft',184,NULL,NULL,'2026-12-02 10:51:53'),
(190,'bast',3,47,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202105153-88a6f4.docx',NULL,'draft',184,NULL,NULL,'2026-12-02 10:51:53'),
(191,'pks_spk',3,49,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202110638-a5be1c.docx',NULL,'draft',187,NULL,NULL,'2026-12-02 11:06:38'),
(192,'mou_moa',3,49,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202110638-05e9a9.docx',NULL,'draft',187,NULL,NULL,'2026-12-02 11:06:38'),
(193,'partner_agreement',3,49,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202110638-79e12a.docx',NULL,'draft',187,NULL,NULL,'2026-12-02 11:06:38'),
(194,'domain_sch_id',3,49,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202110638-94ca07.docx',NULL,'draft',187,NULL,NULL,'2026-12-02 11:06:38'),
(195,'bast',3,49,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202110639-880c2c.docx',NULL,'draft',187,NULL,NULL,'2026-12-02 11:06:39'),
(196,'pks_spk',3,51,'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">PKS/SPK Langganan Sekolah &amp; SLA Kepatuhan UU PDP</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk demo. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PKS_SPK-20261202123705-051ec6.docx',NULL,'draft',190,NULL,NULL,'2026-12-02 12:37:05'),
(197,'mou_moa',3,51,'MoU/MoA Aliansi Strategis Asosiasi/Jaringan','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>MoU/MoA Aliansi Strategis Asosiasi/Jaringan</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">MoU/MoA Aliansi Strategis Asosiasi/Jaringan</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Aliansi</h2><p>B17 Implementator dan demo membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-MOU_MOA-20261202123705-c516a5.docx',NULL,'draft',190,NULL,NULL,'2026-12-02 12:37:05'),
(198,'partner_agreement',3,51,'Perjanjian Kemitraan Reseller/Implementator','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Perjanjian Kemitraan Reseller/Implementator</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Perjanjian Kemitraan Reseller/Implementator</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Kemitraan</h2><p>B17 Implementator menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-PARTNER_AGREEMENT-20261202123705-3ce711.docx',NULL,'draft',190,NULL,NULL,'2026-12-02 12:37:05'),
(199,'domain_sch_id',3,51,'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Surat Permohonan &amp; Kuasa Pengelolaan Domain .sch.id</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Permohonan & Kuasa PANDI</h2><p>demo memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-DOMAIN_SCH_ID-20261202123705-789067.docx',NULL,'draft',190,NULL,NULL,'2026-12-02 12:37:05'),
(200,'bast',3,51,'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari','{\"school\":\"demo\",\"partner\":\"B17 Implementator\"}','<html><head><meta charset=\"utf-8\"><title>Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class=\"title\">Berita Acara Serah Terima Sistem &amp; Pelatihan 3 Hari</div><div class=\"meta\"><b>Sekolah:</b> demo &nbsp; <b>Mitra:</b> B17 Implementator<br><b>Tanggal:</b> 02 December 2026</div><h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada demo.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p><div class=\"sign no-break\"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>','uploads/saasowner/legal/202612/B17-BAST-20261202123705-10658b.docx',NULL,'draft',190,NULL,NULL,'2026-12-02 12:37:05');
/*!40000 ALTER TABLE `saas_legal_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_maintenance_jobs`
--

DROP TABLE IF EXISTS `saas_maintenance_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_maintenance_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `job_type` varchar(50) NOT NULL,
  `status` enum('queued','running','ok','failed') NOT NULL DEFAULT 'queued',
  `manifest_json` text DEFAULT NULL,
  `error_text` text DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_type_created` (`job_type`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=115 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_maintenance_jobs`
--

LOCK TABLES `saas_maintenance_jobs` WRITE;
/*!40000 ALTER TABLE `saas_maintenance_jobs` DISABLE KEYS */;
INSERT INTO `saas_maintenance_jobs` VALUES
(53,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 18:06:16\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-180616-d92eadd5.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 643142,\n    \"sha256\": \"37e39e8eda5b15e9ee40091f75c26eac82d8993f4726e170221de6e5acaa24be\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 18:06:16','2026-12-01 18:06:16','2026-12-01 18:06:16'),
(54,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 18:06:16\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-180616-3ec637d5.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 185696,\n    \"sha256\": \"e5a75eb3276f84b25c7df454f26c8da1bf6849df0774bd4aba7099c03b6b4dfb\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 18:06:16','2026-12-01 18:06:16','2026-12-01 18:06:16'),
(55,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 18:06:16','2026-12-01 18:06:16'),
(56,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201180617.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 18:06:17','2026-12-01 18:06:17'),
(57,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 18:06:57\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-180657-b5cf47fc.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 643142,\n    \"sha256\": \"ca8f78e336532c52b76f8f372f6f06917afbc567b4727e972cc9b6eb6d2d63d2\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 18:06:57','2026-12-01 18:06:57','2026-12-01 18:06:57'),
(58,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 18:06:57\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-180657-2c9c0d47.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 198979,\n    \"sha256\": \"77a070f7cb9539d73d8e377c91121c1c5af384c1facdfc96c35e941c6e8246a5\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 18:06:57','2026-12-01 18:06:57','2026-12-01 18:06:57'),
(59,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 18:06:57','2026-12-01 18:06:57'),
(60,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201180658.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 18:06:58','2026-12-01 18:06:58'),
(61,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 18:08:10\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-180809-c6a36368.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 643142,\n    \"sha256\": \"612bab04106df3ec4902773c0e7f3cc8d34fdd22d1f9cb1d47992aa01452a7ee\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 18:08:09','2026-12-01 18:08:10','2026-12-01 18:08:09'),
(62,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 18:08:10\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-180810-9ef48b16.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 212224,\n    \"sha256\": \"e6a6510efd7ebcaa99b1ca2e585975009e5feade3cf73fce20c9e8a4816af8c9\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 18:08:10','2026-12-01 18:08:10','2026-12-01 18:08:10'),
(63,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 18:08:10','2026-12-01 18:08:10'),
(64,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201180810.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 18:08:10','2026-12-01 18:08:10'),
(65,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 20:13:37\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-201337-a21ab3b8.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 643142,\n    \"sha256\": \"13ff8572562483b82daf49219a4c63e50e0fd5171dbf8c8c9acf82974656bb4d\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:13:37','2026-12-01 20:13:37','2026-12-01 20:13:37'),
(66,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 20:13:37\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-201337-cc26f514.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 225497,\n    \"sha256\": \"5f8ee09423e3fdd7572f234e05b35fb5de9bb4a76439eba9370e39726792cb28\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:13:37','2026-12-01 20:13:37','2026-12-01 20:13:37'),
(67,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 20:13:37','2026-12-01 20:13:37'),
(68,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201201338.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 20:13:38','2026-12-01 20:13:38'),
(69,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 20:17:38\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-201738-bbaa63c7.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 643142,\n    \"sha256\": \"6fdad0a7d6ff0039f8c8d77dbde148dc7c1a0a24d269c421ca08d9ac6169cabb\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:17:38','2026-12-01 20:17:38','2026-12-01 20:17:38'),
(70,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 20:17:38\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-201738-f98c4d8a.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 238773,\n    \"sha256\": \"371d09aa18a40e57681a947a16cb387d549749b5fed26ec1a18a9b417d8ed763\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:17:38','2026-12-01 20:17:38','2026-12-01 20:17:38'),
(71,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 20:17:38','2026-12-01 20:17:38'),
(72,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201201738.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 20:17:38','2026-12-01 20:17:38'),
(73,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 20:18:28\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-201828-d64f929f.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 643142,\n    \"sha256\": \"386f33e302af2de287e5a4b8a6903359ef9a3a1680830bc9509a88166df11799\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:18:28','2026-12-01 20:18:28','2026-12-01 20:18:28'),
(74,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 20:18:28\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-201828-1b281856.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 252056,\n    \"sha256\": \"0a983066289d23efcdb73ded6d21aba585f088f607f509813fc9d9583a4265c7\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:18:28','2026-12-01 20:18:28','2026-12-01 20:18:28'),
(75,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 20:18:28','2026-12-01 20:18:28'),
(76,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201201828.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 20:18:28','2026-12-01 20:18:28'),
(77,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 20:19:25\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-201925-ba1f9978.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 643142,\n    \"sha256\": \"73997298102d7120420e3f8136cd14717f1ea4720b7637a9d3c7bbb3045f8fac\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:19:25','2026-12-01 20:19:25','2026-12-01 20:19:25'),
(78,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 20:19:25\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-201925-3eb8f371.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"size_bytes\": 253941,\n    \"sha256\": \"43e6debff4bd463cc5967612e260316bff7ddf88527431d4d32f6f22046cb037\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:19:25','2026-12-01 20:19:25','2026-12-01 20:19:25'),
(79,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 20:19:25','2026-12-01 20:19:25'),
(80,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201201925.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 20:19:25','2026-12-01 20:19:25'),
(81,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 20:20:55\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-202055-3e5c2131.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 643142,\n    \"sha256\": \"ce27eb879294ca307df412941fe04516b080e199be10fdb83e0b8f74fe807394\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:20:55','2026-12-01 20:20:55','2026-12-01 20:20:55'),
(82,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 20:20:56\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-202055-fc52c667.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 255860,\n    \"sha256\": \"aaedef5420b23332a3f7544a4fd6003dab45faef175bf6c5cfbfad7233577beb\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:20:55','2026-12-01 20:20:56','2026-12-01 20:20:55'),
(83,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 20:20:56','2026-12-01 20:20:56'),
(84,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201202056.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 20:20:56','2026-12-01 20:20:56'),
(85,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 20:21:34\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-202134-9345c714.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 643142,\n    \"sha256\": \"b8beb22a3a80fb44cc6796021f45b895379ec6ec624329a04418d2eb4a285b34\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:21:34','2026-12-01 20:21:34','2026-12-01 20:21:34'),
(86,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 20:21:34\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-202134-cb9cc1ce.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 257699,\n    \"sha256\": \"fe87fa98e15e1e70c450304116572e69205c0b8f7694b2f6959ad4f801a59514\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:21:34','2026-12-01 20:21:34','2026-12-01 20:21:34'),
(87,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 20:21:34','2026-12-01 20:21:34'),
(88,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201202134.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 20:21:34','2026-12-01 20:21:34'),
(89,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 20:22:57\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-202257-4c1ea451.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 642759,\n    \"sha256\": \"db4f6ca60ea2f69111142acc7ce78f1df65075aa3950e6e628e5792f9766a556\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:22:57','2026-12-01 20:22:57','2026-12-01 20:22:57'),
(90,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 20:22:57\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-202257-ff433414.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 259538,\n    \"sha256\": \"bf91f719cb9f14919ff1e0fec02981c9a867b83e50acf7f32e8440d4cafa5214\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:22:57','2026-12-01 20:22:57','2026-12-01 20:22:57'),
(91,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 20:22:57','2026-12-01 20:22:57'),
(92,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201202258.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 20:22:58','2026-12-01 20:22:58'),
(93,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 20:23:20\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-202320-a71b3e3d.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 642759,\n    \"sha256\": \"3fe3a7a22808af898078256536dc037b2727463502ae1118626784f070a1b15d\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:23:20','2026-12-01 20:23:20','2026-12-01 20:23:20'),
(94,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 20:23:20\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-202320-ab700753.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 272775,\n    \"sha256\": \"84faae5bbe58f6c0e5fa4f54ab1393076c6b9224025bb71a5328f59313e435a9\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:23:20','2026-12-01 20:23:20','2026-12-01 20:23:20'),
(95,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 20:23:20','2026-12-01 20:23:20'),
(96,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201202320.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 20:23:20','2026-12-01 20:23:20'),
(97,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 20:27:46\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-202746-4403295d.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 644396,\n    \"sha256\": \"26ea73533e08bdc46ea190f74646ec45d8b734fd9d07c769abb26931a6914e3f\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:27:46','2026-12-01 20:27:46','2026-12-01 20:27:46'),
(98,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 20:27:46\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-202746-a3f9148e.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 286195,\n    \"sha256\": \"6d7982214b966bae69c57599f4585f1c9d4c0d40b5899e6097aaab5ee921161c\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:27:46','2026-12-01 20:27:46','2026-12-01 20:27:46'),
(99,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 20:27:46','2026-12-01 20:27:46'),
(100,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201202746.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 20:27:46','2026-12-01 20:27:46'),
(101,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-01 20:34:11\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/demo-20261201-203410-bad426e1.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 651451,\n    \"sha256\": \"f50108b762c8267b3d8ea6ddb7ac2c9a7b6cd79825dabd66455fc837b3f2cdd1\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:34:10','2026-12-01 20:34:11','2026-12-01 20:34:10'),
(102,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-01 20:34:11\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-01\\/nos-saas-master-20261201-203411-47f4943a.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 299734,\n    \"sha256\": \"111ce136ccd0dc00d2771d9461b0fe45d991341a814938c0c976c0ab09f49af3\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false\n}',NULL,'2026-12-01 20:34:11','2026-12-01 20:34:11','2026-12-01 20:34:11'),
(103,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-17\"}',NULL,NULL,'2026-12-01 20:34:11','2026-12-01 20:34:11'),
(104,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-01\\/demo-archive-20261201203411.json\",\"retention_days\":30}',NULL,NULL,'2026-12-01 20:34:11','2026-12-01 20:34:11'),
(105,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-02 09:42:24\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-02\\/demo-20261202-094223-21a64698.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 657462,\n    \"sha256\": \"f0e92aefbb7ebeed6b97adacc965281e50c558f31de00de2f6ff60aa847babc5\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false,\n    \"sensitive_archive\": {\n        \"path\": \"storage\\/maintenance\\/2026-12-02\\/demo-sensitive-20261202-094224-bec73b4f.enc\",\n        \"encrypted\": true,\n        \"cipher\": \"AES-256-GCM\",\n        \"size_bytes\": 630,\n        \"sha256\": \"fa7690c1a2d42f6de84cd1b921a05a8ba274b0a46d730e5cf241db5e67bb4f50\"\n    }\n}',NULL,'2026-12-02 09:42:23','2026-12-02 09:42:24','2026-12-02 09:42:23'),
(106,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-02 09:42:24\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-02\\/nos-saas-master-20261202-094224-c085863e.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 197809,\n    \"sha256\": \"f8c6c1bb3bab81508c29ad29771aa8e1ecbfa3c663c92c0e0a6804a6dcb885ea\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false,\n    \"sensitive_archive\": {\n        \"path\": \"storage\\/maintenance\\/2026-12-02\\/nos-saas-master-sensitive-20261202-094224-a1000108.enc\",\n        \"encrypted\": true,\n        \"cipher\": \"AES-256-GCM\",\n        \"size_bytes\": 630,\n        \"sha256\": \"f229cbd4c76e15532ce9559f8cbffc9a4f17c6dc50168cf0618abf247d026e04\"\n    }\n}',NULL,'2026-12-02 09:42:24','2026-12-02 09:42:24','2026-12-02 09:42:24'),
(107,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-18\"}',NULL,NULL,'2026-12-02 09:42:24','2026-12-02 09:42:24'),
(108,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-02\\/demo-archive-20261202094224.json\",\"retention_days\":30}',NULL,NULL,'2026-12-02 09:42:24','2026-12-02 09:42:24'),
(109,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-02 09:49:19\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-02\\/demo-20261202-094919-0db48d70.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 657478,\n    \"sha256\": \"a97344329e899b5189b79da92a82c56c8b2ba9ff68fe74901e67415ae12b611c\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false,\n    \"sensitive_archive\": {\n        \"path\": \"storage\\/maintenance\\/2026-12-02\\/demo-sensitive-20261202-094919-66f23681.enc\",\n        \"encrypted\": true,\n        \"cipher\": \"AES-256-GCM\",\n        \"plaintext_verified\": true,\n        \"file_mode\": 384,\n        \"size_bytes\": 630,\n        \"sha256\": \"5123f262e9ef0393ef0db5e29f8fbbca772a01920338e15e675a219f0780c052\"\n    }\n}',NULL,'2026-12-02 09:49:19','2026-12-02 09:49:19','2026-12-02 09:49:19'),
(110,NULL,'master_backup','ok','{\n    \"tenant_id\": null,\n    \"db_name\": \"nos_saas_master\",\n    \"created_at\": \"2026-12-02 09:49:19\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-02\\/nos-saas-master-20261202-094919-3cfe7884.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 200507,\n    \"sha256\": \"0f71dac71995b997f54b7170b3fce276d64b4d3e4ff04e14bf37f47e0039d390\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false,\n    \"sensitive_archive\": {\n        \"path\": \"storage\\/maintenance\\/2026-12-02\\/nos-saas-master-sensitive-20261202-094919-766a843d.enc\",\n        \"encrypted\": true,\n        \"cipher\": \"AES-256-GCM\",\n        \"plaintext_verified\": true,\n        \"file_mode\": 384,\n        \"size_bytes\": 630,\n        \"sha256\": \"e22b07214cb42b8446648734c4378cdec53dae6329fca94e5f123c53b057a990\"\n    }\n}',NULL,'2026-12-02 09:49:19','2026-12-02 09:49:19','2026-12-02 09:49:19'),
(111,NULL,'log_cleanup','ok','{\"files_removed\":0,\"cutoff\":\"2026-11-18\"}',NULL,NULL,'2026-12-02 09:49:19','2026-12-02 09:49:19'),
(112,3,'archive_export','ok','{\"path\":\"\\/var\\/www\\/nos\\/storage\\/archives\\/2026-12-02\\/demo-archive-20261202094919.json\",\"retention_days\":30}',NULL,NULL,'2026-12-02 09:49:19','2026-12-02 09:49:19'),
(113,3,'tenant_backup','ok','{\n    \"tenant_id\": 3,\n    \"db_name\": \"nos_t_demo\",\n    \"created_at\": \"2026-12-02 12:37:09\",\n    \"snapshot\": \"storage\\/maintenance\\/2026-12-02\\/demo-20261202-123709-31218649.sql\",\n    \"mode\": \"mysqldump --single-transaction\",\n    \"snapshot_verified\": true,\n    \"size_bytes\": 659022,\n    \"sha256\": \"ba394440415fc1df4e2c1478418f7dcaf2e49afa92ae1b6550211c38a5f0bccf\",\n    \"storage\": \"local_only\",\n    \"retention_applied\": false,\n    \"restore_verified\": false,\n    \"r2_uploaded\": false,\n    \"sensitive_archive\": {\n        \"path\": \"storage\\/maintenance\\/2026-12-02\\/demo-sensitive-20261202-123709-1b6f36fc.enc\",\n        \"encrypted\": true,\n        \"cipher\": \"AES-256-GCM\",\n        \"plaintext_verified\": true,\n        \"file_mode\": 384,\n        \"size_bytes\": 630,\n        \"sha256\": \"eb0d703a5f2bfbdee918dc662019a26b68f206be6415388d6a9f95b37459ac3c\"\n    }\n}',NULL,'2026-12-02 12:37:09','2026-12-02 12:37:09','2026-12-02 12:37:09'),
(114,NULL,'master_backup','running',NULL,NULL,'2026-12-02 12:37:09',NULL,'2026-12-02 12:37:09');
/*!40000 ALTER TABLE `saas_maintenance_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_master_schema_versions`
--

DROP TABLE IF EXISTS `saas_master_schema_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_master_schema_versions` (
  `component` varchar(40) NOT NULL,
  `version` int(10) unsigned NOT NULL,
  `applied_at` datetime NOT NULL,
  PRIMARY KEY (`component`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_master_schema_versions`
--

LOCK TABLES `saas_master_schema_versions` WRITE;
/*!40000 ALTER TABLE `saas_master_schema_versions` DISABLE KEYS */;
INSERT INTO `saas_master_schema_versions` VALUES
('accounting',2,'2026-12-02 10:29:17'),
('ai_credit',1,'2026-12-02 10:50:41'),
('backoffice',3,'2026-12-02 10:48:09');
/*!40000 ALTER TABLE `saas_master_schema_versions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_owner_audit_logs`
--

DROP TABLE IF EXISTS `saas_owner_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_owner_audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` int(10) unsigned DEFAULT NULL,
  `actor_role` varchar(30) DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `target_type` varchar(60) DEFAULT NULL,
  `target_id` varchar(80) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `details_json` text DEFAULT NULL,
  `metadata_json` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_action_created` (`action`,`created_at`),
  KEY `idx_actor` (`actor_id`)
) ENGINE=InnoDB AUTO_INCREMENT=1077 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_owner_audit_logs`
--

LOCK TABLES `saas_owner_audit_logs` WRITE;
/*!40000 ALTER TABLE `saas_owner_audit_logs` DISABLE KEYS */;
INSERT INTO `saas_owner_audit_logs` VALUES
(250,69,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 10:01:39'),
(251,70,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 10:01:39'),
(252,68,'owner','partner_save','partner','13','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:01:39'),
(253,69,'accounting','quotation_create','quotation','13','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:01:39'),
(254,69,'accounting','invoice_create','invoice','13','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:01:39'),
(255,69,'accounting','invoice_paid','invoice','13','',NULL,'127.0.0.1','{\"receipt_id\":13,\"amount\":15500000}',NULL,'2026-12-01 10:01:39'),
(256,70,'staff_ops','travel_advance_request','travel','13','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 10:01:39'),
(257,69,'accounting','travel_advance_paid','travel','13','',NULL,'127.0.0.1','{\"journal\":{\"id\":54,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 10:01:39'),
(258,70,'staff_ops','travel_lpj_submit','travel','13','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 10:01:39'),
(259,69,'accounting','travel_settlement','travel','13','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":55,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 10:01:39'),
(260,69,'accounting','legal_document_generate','legal','61','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 10:01:39'),
(261,69,'accounting','legal_document_generate','legal','62','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 10:01:39'),
(262,69,'accounting','legal_document_generate','legal','63','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 10:01:39'),
(263,69,'accounting','legal_document_generate','legal','64','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 10:01:39'),
(264,69,'accounting','legal_document_generate','legal','65','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 10:01:39'),
(265,68,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:01:39'),
(268,68,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 10:01:39'),
(269,68,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 10:01:39'),
(270,68,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 10:01:39'),
(271,72,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 10:05:37'),
(272,73,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 10:05:37'),
(273,71,'owner','partner_save','partner','14','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:05:37'),
(274,72,'accounting','quotation_create','quotation','14','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:05:37'),
(275,72,'accounting','invoice_create','invoice','14','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:05:37'),
(276,72,'accounting','invoice_paid','invoice','14','',NULL,'127.0.0.1','{\"receipt_id\":14,\"amount\":15500000}',NULL,'2026-12-01 10:05:37'),
(277,73,'staff_ops','travel_advance_request','travel','14','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 10:05:37'),
(278,72,'accounting','travel_advance_paid','travel','14','',NULL,'127.0.0.1','{\"journal\":{\"id\":58,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 10:05:37'),
(279,73,'staff_ops','travel_lpj_submit','travel','14','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 10:05:37'),
(280,72,'accounting','travel_settlement','travel','14','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":59,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 10:05:37'),
(281,72,'accounting','legal_document_generate','legal','66','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 10:05:37'),
(282,72,'accounting','legal_document_generate','legal','67','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 10:05:37'),
(283,72,'accounting','legal_document_generate','legal','68','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 10:05:37'),
(284,72,'accounting','legal_document_generate','legal','69','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 10:05:37'),
(285,72,'accounting','legal_document_generate','legal','70','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 10:05:37'),
(286,71,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:05:37'),
(289,71,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 10:05:37'),
(290,71,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 10:05:37'),
(291,71,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 10:05:37'),
(292,75,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 10:08:19'),
(293,76,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 10:08:19'),
(294,74,'owner','partner_save','partner','15','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:08:19'),
(295,75,'accounting','quotation_create','quotation','15','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:08:19'),
(296,75,'accounting','invoice_create','invoice','15','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:08:19'),
(297,75,'accounting','invoice_paid','invoice','15','',NULL,'127.0.0.1','{\"receipt_id\":15,\"amount\":15500000}',NULL,'2026-12-01 10:08:19'),
(298,76,'staff_ops','travel_advance_request','travel','15','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 10:08:19'),
(299,75,'accounting','travel_advance_paid','travel','15','',NULL,'127.0.0.1','{\"journal\":{\"id\":62,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 10:08:19'),
(300,76,'staff_ops','travel_lpj_submit','travel','15','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 10:08:19'),
(301,75,'accounting','travel_settlement','travel','15','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":63,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 10:08:19'),
(302,75,'accounting','legal_document_generate','legal','71','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 10:08:19'),
(303,75,'accounting','legal_document_generate','legal','72','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 10:08:19'),
(304,75,'accounting','legal_document_generate','legal','73','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 10:08:19'),
(305,75,'accounting','legal_document_generate','legal','74','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 10:08:19'),
(306,75,'accounting','legal_document_generate','legal','75','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 10:08:19'),
(307,74,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 10:08:19'),
(310,74,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 10:08:19'),
(311,74,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 10:08:19'),
(312,74,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 10:08:19'),
(313,84,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 16:47:49'),
(314,84,'staff_ops','travel_advance_request','travel','16','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 16:47:49'),
(315,84,'staff_ops','travel_lpj_submit','travel','16','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 16:47:49'),
(316,88,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 18:06:15'),
(317,89,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 18:06:15'),
(318,87,'owner','partner_save','partner','16','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:06:15'),
(319,88,'accounting','quotation_create','quotation','16','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:06:15'),
(320,88,'accounting','invoice_create','invoice','16','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:06:15'),
(321,88,'accounting','invoice_paid','invoice','16','',NULL,'127.0.0.1','{\"receipt_id\":16,\"amount\":15500000}',NULL,'2026-12-01 18:06:15'),
(322,89,'staff_ops','travel_advance_request','travel','17','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 18:06:15'),
(323,88,'accounting','travel_advance_paid','travel','17','',NULL,'127.0.0.1','{\"journal\":{\"id\":66,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 18:06:15'),
(324,89,'staff_ops','travel_lpj_submit','travel','17','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 18:06:15'),
(325,88,'accounting','travel_settlement','travel','17','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":67,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 18:06:15'),
(326,88,'accounting','legal_document_generate','legal','76','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 18:06:15'),
(327,88,'accounting','legal_document_generate','legal','77','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 18:06:15'),
(328,88,'accounting','legal_document_generate','legal','78','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 18:06:15'),
(329,88,'accounting','legal_document_generate','legal','79','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 18:06:16'),
(330,88,'accounting','legal_document_generate','legal','80','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 18:06:16'),
(331,87,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:06:16'),
(334,87,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 18:06:16'),
(335,87,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 18:06:16'),
(336,87,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 18:06:16'),
(337,93,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 18:06:56'),
(338,94,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 18:06:56'),
(339,92,'owner','partner_save','partner','17','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:06:56'),
(340,93,'accounting','quotation_create','quotation','17','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:06:56'),
(341,93,'accounting','invoice_create','invoice','17','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:06:56'),
(342,93,'accounting','invoice_paid','invoice','17','',NULL,'127.0.0.1','{\"receipt_id\":17,\"amount\":15500000}',NULL,'2026-12-01 18:06:56'),
(343,94,'staff_ops','travel_advance_request','travel','18','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 18:06:56'),
(344,93,'accounting','travel_advance_paid','travel','18','',NULL,'127.0.0.1','{\"journal\":{\"id\":70,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 18:06:56'),
(345,94,'staff_ops','travel_lpj_submit','travel','18','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 18:06:56'),
(346,93,'accounting','travel_settlement','travel','18','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":71,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 18:06:56'),
(347,93,'accounting','legal_document_generate','legal','81','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 18:06:56'),
(348,93,'accounting','legal_document_generate','legal','82','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 18:06:56'),
(349,93,'accounting','legal_document_generate','legal','83','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 18:06:56'),
(350,93,'accounting','legal_document_generate','legal','84','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 18:06:56'),
(351,93,'accounting','legal_document_generate','legal','85','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 18:06:56'),
(352,92,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:06:57'),
(355,92,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 18:06:57'),
(356,92,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 18:06:57'),
(357,92,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 18:06:57'),
(358,98,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 18:08:08'),
(359,99,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 18:08:08'),
(360,97,'owner','partner_save','partner','18','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:08:09'),
(361,98,'accounting','quotation_create','quotation','18','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:08:09'),
(362,98,'accounting','invoice_create','invoice','18','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:08:09'),
(363,98,'accounting','invoice_paid','invoice','18','',NULL,'127.0.0.1','{\"receipt_id\":18,\"amount\":15500000}',NULL,'2026-12-01 18:08:09'),
(364,99,'staff_ops','travel_advance_request','travel','19','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 18:08:09'),
(365,98,'accounting','travel_advance_paid','travel','19','',NULL,'127.0.0.1','{\"journal\":{\"id\":74,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 18:08:09'),
(366,99,'staff_ops','travel_lpj_submit','travel','19','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 18:08:09'),
(367,98,'accounting','travel_settlement','travel','19','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":75,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 18:08:09'),
(368,98,'accounting','legal_document_generate','legal','86','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 18:08:09'),
(369,98,'accounting','legal_document_generate','legal','87','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 18:08:09'),
(370,98,'accounting','legal_document_generate','legal','88','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 18:08:09'),
(371,98,'accounting','legal_document_generate','legal','89','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 18:08:09'),
(372,98,'accounting','legal_document_generate','legal','90','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 18:08:09'),
(373,97,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 18:08:09'),
(376,97,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 18:08:09'),
(377,97,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 18:08:09'),
(378,97,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 18:08:09'),
(379,103,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 20:13:36'),
(380,104,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 20:13:36'),
(381,102,'owner','partner_save','partner','19','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:13:36'),
(382,103,'accounting','quotation_create','quotation','19','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:13:36'),
(383,103,'accounting','invoice_create','invoice','19','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:13:36'),
(384,103,'accounting','invoice_paid','invoice','19','',NULL,'127.0.0.1','{\"receipt_id\":19,\"amount\":15500000}',NULL,'2026-12-01 20:13:36'),
(385,104,'staff_ops','travel_advance_request','travel','20','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 20:13:36'),
(386,103,'accounting','travel_advance_paid','travel','20','',NULL,'127.0.0.1','{\"journal\":{\"id\":78,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:13:36'),
(387,104,'staff_ops','travel_lpj_submit','travel','20','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 20:13:36'),
(388,103,'accounting','travel_settlement','travel','20','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":79,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:13:36'),
(389,103,'accounting','legal_document_generate','legal','91','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 20:13:36'),
(390,103,'accounting','legal_document_generate','legal','92','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 20:13:36'),
(391,103,'accounting','legal_document_generate','legal','93','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 20:13:36'),
(392,103,'accounting','legal_document_generate','legal','94','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 20:13:37'),
(393,103,'accounting','legal_document_generate','legal','95','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 20:13:37'),
(394,102,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:13:37'),
(397,102,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 20:13:37'),
(398,102,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 20:13:37'),
(399,102,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 20:13:37'),
(400,108,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 20:17:34'),
(401,109,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 20:17:34'),
(402,107,'owner','partner_save','partner','20','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:17:34'),
(403,108,'accounting','quotation_create','quotation','20','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:17:35'),
(404,108,'accounting','invoice_create','invoice','20','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:17:35'),
(405,108,'accounting','invoice_paid','invoice','20','',NULL,'127.0.0.1','{\"receipt_id\":20,\"amount\":15500000}',NULL,'2026-12-01 20:17:35'),
(406,109,'staff_ops','travel_advance_request','travel','21','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 20:17:35'),
(407,108,'accounting','travel_advance_paid','travel','21','',NULL,'127.0.0.1','{\"journal\":{\"id\":82,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:17:35'),
(408,109,'staff_ops','travel_lpj_submit','travel','21','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 20:17:35'),
(409,108,'accounting','travel_settlement','travel','21','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":83,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:17:35'),
(410,108,'accounting','legal_document_generate','legal','96','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 20:17:35'),
(411,108,'accounting','legal_document_generate','legal','97','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 20:17:35'),
(412,108,'accounting','legal_document_generate','legal','98','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 20:17:35'),
(413,108,'accounting','legal_document_generate','legal','99','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 20:17:35'),
(414,108,'accounting','legal_document_generate','legal','100','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 20:17:35'),
(415,107,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:17:35'),
(418,107,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 20:17:35'),
(419,107,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 20:17:35'),
(420,107,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 20:17:35'),
(421,113,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 20:18:24'),
(422,114,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 20:18:24'),
(423,112,'owner','partner_save','partner','21','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:18:24'),
(424,113,'accounting','quotation_create','quotation','21','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:18:24'),
(425,113,'accounting','invoice_create','invoice','21','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:18:24'),
(426,113,'accounting','invoice_paid','invoice','21','',NULL,'127.0.0.1','{\"receipt_id\":21,\"amount\":15500000}',NULL,'2026-12-01 20:18:24'),
(427,114,'staff_ops','travel_advance_request','travel','22','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 20:18:24'),
(428,113,'accounting','travel_advance_paid','travel','22','',NULL,'127.0.0.1','{\"journal\":{\"id\":86,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:18:25'),
(429,114,'staff_ops','travel_lpj_submit','travel','22','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 20:18:25'),
(430,113,'accounting','travel_settlement','travel','22','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":87,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:18:25'),
(431,113,'accounting','legal_document_generate','legal','101','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 20:18:25'),
(432,113,'accounting','legal_document_generate','legal','102','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 20:18:25'),
(433,113,'accounting','legal_document_generate','legal','103','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 20:18:25'),
(434,113,'accounting','legal_document_generate','legal','104','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 20:18:25'),
(435,113,'accounting','legal_document_generate','legal','105','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 20:18:25'),
(436,112,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:18:25'),
(439,112,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 20:18:25'),
(440,112,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 20:18:25'),
(441,112,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 20:18:25'),
(442,126,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 20:23:17'),
(443,127,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 20:23:17'),
(444,125,'owner','partner_save','partner','22','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:23:17'),
(445,126,'accounting','quotation_create','quotation','22','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:23:17'),
(446,126,'accounting','invoice_create','invoice','22','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:23:17'),
(447,126,'accounting','invoice_paid','invoice','22','',NULL,'127.0.0.1','{\"receipt_id\":22,\"amount\":15500000}',NULL,'2026-12-01 20:23:17'),
(448,127,'staff_ops','travel_advance_request','travel','23','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 20:23:17'),
(449,126,'accounting','travel_advance_paid','travel','23','',NULL,'127.0.0.1','{\"journal\":{\"id\":90,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:23:17'),
(450,127,'staff_ops','travel_lpj_submit','travel','23','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 20:23:17'),
(451,126,'accounting','travel_settlement','travel','23','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":91,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:23:17'),
(452,126,'accounting','legal_document_generate','legal','106','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 20:23:17'),
(453,126,'accounting','legal_document_generate','legal','107','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 20:23:17'),
(454,126,'accounting','legal_document_generate','legal','108','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 20:23:17'),
(455,126,'accounting','legal_document_generate','legal','109','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 20:23:17'),
(456,126,'accounting','legal_document_generate','legal','110','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 20:23:17'),
(457,125,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:23:17'),
(460,125,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 20:23:17'),
(461,125,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 20:23:17'),
(462,125,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 20:23:17'),
(463,131,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 20:27:42'),
(464,132,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 20:27:42'),
(465,130,'owner','partner_save','partner','23','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:27:42'),
(466,131,'accounting','quotation_create','quotation','23','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:27:42'),
(467,131,'accounting','invoice_create','invoice','23','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:27:42'),
(468,131,'accounting','invoice_paid','invoice','23','',NULL,'127.0.0.1','{\"receipt_id\":23,\"amount\":15500000}',NULL,'2026-12-01 20:27:42'),
(469,132,'staff_ops','travel_advance_request','travel','24','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 20:27:42'),
(470,131,'accounting','travel_advance_paid','travel','24','',NULL,'127.0.0.1','{\"journal\":{\"id\":94,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:27:42'),
(471,132,'staff_ops','travel_lpj_submit','travel','24','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 20:27:43'),
(472,131,'accounting','travel_settlement','travel','24','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":95,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:27:43'),
(473,131,'accounting','legal_document_generate','legal','111','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 20:27:43'),
(474,131,'accounting','legal_document_generate','legal','112','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 20:27:43'),
(475,131,'accounting','legal_document_generate','legal','113','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 20:27:43'),
(476,131,'accounting','legal_document_generate','legal','114','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 20:27:43'),
(477,131,'accounting','legal_document_generate','legal','115','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 20:27:43'),
(478,130,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:27:43'),
(481,130,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 20:27:43'),
(482,130,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 20:27:43'),
(483,130,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 20:27:43'),
(484,136,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-01 20:34:07'),
(485,137,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-01 20:34:07'),
(486,135,'owner','partner_save','partner','24','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:34:07'),
(487,136,'accounting','quotation_create','quotation','24','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:34:07'),
(488,136,'accounting','invoice_create','invoice','24','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:34:07'),
(489,136,'accounting','invoice_paid','invoice','24','',NULL,'127.0.0.1','{\"receipt_id\":24,\"amount\":15500000}',NULL,'2026-12-01 20:34:07'),
(490,137,'staff_ops','travel_advance_request','travel','25','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-01 20:34:07'),
(491,136,'accounting','travel_advance_paid','travel','25','',NULL,'127.0.0.1','{\"journal\":{\"id\":98,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:34:07'),
(492,137,'staff_ops','travel_lpj_submit','travel','25','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-01 20:34:07'),
(493,136,'accounting','travel_settlement','travel','25','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":99,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-01 20:34:07'),
(494,136,'accounting','legal_document_generate','legal','116','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-01 20:34:07'),
(495,136,'accounting','legal_document_generate','legal','117','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-01 20:34:07'),
(496,136,'accounting','legal_document_generate','legal','118','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-01 20:34:07'),
(497,136,'accounting','legal_document_generate','legal','119','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-01 20:34:07'),
(498,136,'accounting','legal_document_generate','legal','120','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-01 20:34:07'),
(499,135,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-01 20:34:07'),
(502,135,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-01 20:34:07'),
(503,135,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-01 20:34:07'),
(504,135,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-01 20:34:07'),
(505,65,'owner','partner_save','partner','25','',NULL,'114.122.73.92','[]',NULL,'2026-12-02 00:32:29'),
(506,141,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-02 01:02:59'),
(507,142,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 01:02:59'),
(508,140,'owner','partner_save','partner','26','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 01:02:59'),
(509,141,'accounting','quotation_create','quotation','25','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 01:02:59'),
(510,141,'accounting','invoice_create','invoice','25','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 01:02:59'),
(511,141,'accounting','invoice_paid','invoice','25','',NULL,'127.0.0.1','{\"receipt_id\":25,\"amount\":15500000}',NULL,'2026-12-02 01:02:59'),
(512,142,'staff_ops','travel_advance_request','travel','26','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-02 01:02:59'),
(513,141,'accounting','travel_advance_paid','travel','26','',NULL,'127.0.0.1','{\"journal\":{\"id\":102,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 01:02:59'),
(514,142,'staff_ops','travel_lpj_submit','travel','26','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-02 01:02:59'),
(515,141,'accounting','travel_settlement','travel','26','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":103,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 01:02:59'),
(516,141,'accounting','legal_document_generate','legal','121','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-02 01:02:59'),
(517,141,'accounting','legal_document_generate','legal','122','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-02 01:03:00'),
(518,141,'accounting','legal_document_generate','legal','123','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-02 01:03:00'),
(519,141,'accounting','legal_document_generate','legal','124','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-02 01:03:00'),
(520,141,'accounting','legal_document_generate','legal','125','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-02 01:03:00'),
(521,140,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 01:03:00'),
(524,140,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-02 01:03:00'),
(525,140,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-02 01:03:00'),
(526,140,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-02 01:03:00'),
(527,65,'owner','owner_whatsapp_updated','saas_owner_user','65','',NULL,NULL,'{\"whatsapp_registered\":true}',NULL,'2026-12-02 06:50:54'),
(528,65,'owner','impersonate_tenant','tenant','3','Akses bantuan tenant dari Ringkasan SaaS Owner',NULL,'114.122.73.92','{\"kode_tenant\":\"demo\",\"db_name\":\"nos_t_demo\"}',NULL,'2026-12-02 07:17:38'),
(529,65,'owner','impersonate_tenant','tenant','1','Akses bantuan tenant dari Ringkasan SaaS Owner',NULL,'114.122.73.92','{\"kode_tenant\":\"mabojongjati\",\"db_name\":\"nos_staging\"}',NULL,'2026-12-02 07:17:52'),
(530,65,'owner','impersonate_tenant','tenant','1','Akses bantuan tenant dari Ringkasan SaaS Owner',NULL,'114.122.73.92','{\"kode_tenant\":\"mabojongjati\",\"db_name\":\"nos_staging\"}',NULL,'2026-12-02 07:21:46'),
(531,144,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-02 08:19:29'),
(532,145,'staff_ops','crm_lead_save','lead','0','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 08:19:29'),
(533,143,'owner','partner_save','partner','27','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 08:19:29'),
(534,144,'accounting','quotation_create','quotation','26','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 08:19:29'),
(535,144,'accounting','invoice_create','invoice','26','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 08:19:29'),
(536,144,'accounting','invoice_paid','invoice','26','',NULL,'127.0.0.1','{\"receipt_id\":26,\"amount\":15500000}',NULL,'2026-12-02 08:19:29'),
(537,145,'staff_ops','travel_advance_request','travel','27','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-02 08:19:29'),
(538,144,'accounting','travel_advance_paid','travel','27','',NULL,'127.0.0.1','{\"journal\":{\"id\":106,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 08:19:29'),
(539,145,'staff_ops','travel_lpj_submit','travel','27','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-02 08:19:29'),
(540,144,'accounting','travel_settlement','travel','27','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":107,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 08:19:29'),
(541,144,'accounting','legal_document_generate','legal','126','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-02 08:19:29'),
(542,144,'accounting','legal_document_generate','legal','127','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-02 08:19:29'),
(543,144,'accounting','legal_document_generate','legal','128','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-02 08:19:29'),
(544,144,'accounting','legal_document_generate','legal','129','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-02 08:19:29'),
(545,144,'accounting','legal_document_generate','legal','130','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-02 08:19:29'),
(546,143,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 08:19:30'),
(549,143,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-02 08:19:30'),
(550,143,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-02 08:19:30'),
(551,143,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-02 08:19:30'),
(552,148,'staff_ops','crm_lead_save','lead','49','',NULL,'127.0.0.1','{\"status\":\"lead_baru\"}',NULL,'2026-12-02 09:24:06'),
(553,148,'staff_ops','crm_lead_save','lead','50','',NULL,'127.0.0.1','{\"status\":\"dihubungi\"}',NULL,'2026-12-02 09:24:06'),
(554,148,'staff_ops','crm_lead_save','lead','51','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 09:24:06'),
(555,148,'staff_ops','crm_lead_save','lead','52','',NULL,'127.0.0.1','{\"status\":\"trial\"}',NULL,'2026-12-02 09:24:06'),
(556,148,'staff_ops','crm_lead_save','lead','53','',NULL,'127.0.0.1','{\"status\":\"menunggu_bos\"}',NULL,'2026-12-02 09:24:06'),
(557,148,'staff_ops','crm_lead_save','lead','54','',NULL,'127.0.0.1','{\"status\":\"closing\"}',NULL,'2026-12-02 09:24:06'),
(558,148,'staff_ops','crm_lead_save','lead','55','',NULL,'127.0.0.1','{\"status\":\"batal\"}',NULL,'2026-12-02 09:24:06'),
(559,147,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-02 09:24:07'),
(560,148,'staff_ops','crm_lead_save','lead','56','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 09:24:07'),
(561,146,'owner','partner_save','partner','28','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:24:07'),
(562,147,'accounting','quotation_create','quotation','27','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:24:07'),
(563,147,'accounting','invoice_create','invoice','27','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:24:07'),
(564,147,'accounting','invoice_paid','invoice','27','',NULL,'127.0.0.1','{\"receipt_id\":27,\"amount\":15500000}',NULL,'2026-12-02 09:24:07'),
(565,148,'staff_ops','travel_advance_request','travel','28','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-02 09:24:07'),
(566,147,'accounting','travel_advance_paid','travel','28','',NULL,'127.0.0.1','{\"journal\":{\"id\":110,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 09:24:07'),
(567,148,'staff_ops','travel_lpj_submit','travel','28','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-02 09:24:07'),
(568,147,'accounting','travel_settlement','travel','28','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":111,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 09:24:07'),
(569,147,'accounting','legal_document_generate','legal','131','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-02 09:24:07'),
(570,147,'accounting','legal_document_generate','legal','132','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-02 09:24:07'),
(571,147,'accounting','legal_document_generate','legal','133','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-02 09:24:07'),
(572,147,'accounting','legal_document_generate','legal','134','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-02 09:24:07'),
(573,147,'accounting','legal_document_generate','legal','135','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-02 09:24:07'),
(574,146,'owner','impact_report','tenant','1','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:24:07'),
(577,146,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-02 09:24:07'),
(578,146,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-02 09:24:07'),
(579,146,'owner','tenant_suspend_lifecycle','tenant','1','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-02 09:24:07'),
(580,151,'staff_ops','crm_lead_save','lead','58','',NULL,'127.0.0.1','{\"status\":\"lead_baru\"}',NULL,'2026-12-02 09:25:39'),
(581,151,'staff_ops','crm_lead_save','lead','59','',NULL,'127.0.0.1','{\"status\":\"dihubungi\"}',NULL,'2026-12-02 09:25:39'),
(582,151,'staff_ops','crm_lead_save','lead','60','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 09:25:39'),
(583,151,'staff_ops','crm_lead_save','lead','61','',NULL,'127.0.0.1','{\"status\":\"trial\"}',NULL,'2026-12-02 09:25:39'),
(584,151,'staff_ops','crm_lead_save','lead','62','',NULL,'127.0.0.1','{\"status\":\"menunggu_bos\"}',NULL,'2026-12-02 09:25:39'),
(585,151,'staff_ops','crm_lead_save','lead','63','',NULL,'127.0.0.1','{\"status\":\"closing\"}',NULL,'2026-12-02 09:25:39'),
(586,151,'staff_ops','crm_lead_save','lead','64','',NULL,'127.0.0.1','{\"status\":\"batal\"}',NULL,'2026-12-02 09:25:39'),
(587,150,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-02 09:25:39'),
(588,151,'staff_ops','crm_lead_save','lead','65','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 09:25:39'),
(589,149,'owner','partner_save','partner','29','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:25:39'),
(590,150,'accounting','quotation_create','quotation','28','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:25:39'),
(591,150,'accounting','invoice_create','invoice','28','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:25:39'),
(592,150,'accounting','invoice_paid','invoice','28','',NULL,'127.0.0.1','{\"receipt_id\":28,\"amount\":15500000}',NULL,'2026-12-02 09:25:39'),
(593,151,'staff_ops','travel_advance_request','travel','29','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-02 09:25:40'),
(594,150,'accounting','travel_advance_paid','travel','29','',NULL,'127.0.0.1','{\"journal\":{\"id\":114,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 09:25:40'),
(595,151,'staff_ops','travel_lpj_submit','travel','29','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-02 09:25:40'),
(596,150,'accounting','travel_settlement','travel','29','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":115,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 09:25:40'),
(597,150,'accounting','legal_document_generate','legal','136','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-02 09:25:40'),
(598,150,'accounting','legal_document_generate','legal','137','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-02 09:25:40'),
(599,150,'accounting','legal_document_generate','legal','138','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-02 09:25:40'),
(600,150,'accounting','legal_document_generate','legal','139','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-02 09:25:40'),
(601,150,'accounting','legal_document_generate','legal','140','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-02 09:25:40'),
(602,149,'owner','impact_report','tenant','3','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:25:40'),
(605,149,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-02 09:25:40'),
(606,149,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-02 09:25:40'),
(607,149,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-02 09:25:40'),
(608,154,'staff_ops','crm_lead_save','lead','66','',NULL,'127.0.0.1','{\"status\":\"lead_baru\"}',NULL,'2026-12-02 09:42:00'),
(609,154,'staff_ops','crm_lead_save','lead','67','',NULL,'127.0.0.1','{\"status\":\"dihubungi\"}',NULL,'2026-12-02 09:42:00'),
(610,154,'staff_ops','crm_lead_save','lead','68','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 09:42:00'),
(611,154,'staff_ops','crm_lead_save','lead','69','',NULL,'127.0.0.1','{\"status\":\"trial\"}',NULL,'2026-12-02 09:42:00'),
(612,154,'staff_ops','crm_lead_save','lead','70','',NULL,'127.0.0.1','{\"status\":\"menunggu_bos\"}',NULL,'2026-12-02 09:42:00'),
(613,154,'staff_ops','crm_lead_save','lead','71','',NULL,'127.0.0.1','{\"status\":\"closing\"}',NULL,'2026-12-02 09:42:00'),
(614,154,'staff_ops','crm_lead_save','lead','72','',NULL,'127.0.0.1','{\"status\":\"batal\"}',NULL,'2026-12-02 09:42:00'),
(615,153,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-02 09:42:00'),
(616,154,'staff_ops','crm_lead_save','lead','73','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 09:42:00'),
(617,152,'owner','partner_save','partner','30','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:42:00'),
(618,153,'accounting','quotation_create','quotation','29','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:42:00'),
(619,153,'accounting','invoice_create','invoice','29','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:42:00'),
(620,153,'accounting','invoice_paid','invoice','29','',NULL,'127.0.0.1','{\"receipt_id\":29,\"amount\":15500000}',NULL,'2026-12-02 09:42:00'),
(621,154,'staff_ops','travel_advance_request','travel','30','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-02 09:42:00'),
(622,153,'accounting','travel_advance_paid','travel','30','',NULL,'127.0.0.1','{\"journal\":{\"id\":118,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 09:42:00'),
(623,154,'staff_ops','travel_lpj_submit','travel','30','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-02 09:42:00'),
(624,153,'accounting','travel_settlement','travel','30','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":119,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 09:42:00'),
(625,153,'accounting','legal_document_generate','legal','141','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-02 09:42:00'),
(626,153,'accounting','legal_document_generate','legal','142','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-02 09:42:01'),
(627,153,'accounting','legal_document_generate','legal','143','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-02 09:42:01'),
(628,153,'accounting','legal_document_generate','legal','144','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-02 09:42:01'),
(629,153,'accounting','legal_document_generate','legal','145','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-02 09:42:01'),
(630,152,'owner','impact_report','tenant','3','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:42:01'),
(632,152,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-02 09:42:01'),
(633,152,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-02 09:42:01'),
(634,152,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-02 09:42:01'),
(637,161,'staff_ops','crm_lead_save','lead','74','',NULL,'127.0.0.1','{\"status\":\"lead_baru\"}',NULL,'2026-12-02 09:55:40'),
(638,161,'staff_ops','crm_lead_save','lead','75','',NULL,'127.0.0.1','{\"status\":\"dihubungi\"}',NULL,'2026-12-02 09:55:40'),
(639,161,'staff_ops','crm_lead_save','lead','76','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 09:55:40'),
(640,161,'staff_ops','crm_lead_save','lead','77','',NULL,'127.0.0.1','{\"status\":\"trial\"}',NULL,'2026-12-02 09:55:40'),
(641,161,'staff_ops','crm_lead_save','lead','78','',NULL,'127.0.0.1','{\"status\":\"menunggu_bos\"}',NULL,'2026-12-02 09:55:40'),
(642,161,'staff_ops','crm_lead_save','lead','79','',NULL,'127.0.0.1','{\"status\":\"closing\"}',NULL,'2026-12-02 09:55:40'),
(643,161,'staff_ops','crm_lead_save','lead','80','',NULL,'127.0.0.1','{\"status\":\"batal\"}',NULL,'2026-12-02 09:55:40'),
(644,160,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-02 09:55:40'),
(645,161,'staff_ops','crm_lead_save','lead','81','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 09:55:40'),
(646,159,'owner','partner_save','partner','31','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:55:40'),
(647,159,'owner','partner_save','partner','31','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:55:40'),
(648,160,'accounting','quotation_create','quotation','30','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:55:40'),
(649,160,'accounting','invoice_create','invoice','30','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:55:40'),
(650,160,'accounting','invoice_paid','invoice','30','',NULL,'127.0.0.1','{\"receipt_id\":30,\"amount\":10500000}',NULL,'2026-12-02 09:55:40'),
(651,160,'accounting','partner_commission_payout','partner','31','',NULL,'127.0.0.1','{\"amount\":200000,\"reference\":\"PAY-COM-31-20261202095540-EA3415\",\"journal_id\":122,\"include_saved\":false,\"rows\":1}',NULL,'2026-12-02 09:55:40'),
(652,160,'accounting','partner_commission_payout','partner','31','',NULL,'127.0.0.1','{\"amount\":450000,\"reference\":\"PAY-COM-31-20261202095540-99184F\",\"journal_id\":123,\"include_saved\":false,\"rows\":2}',NULL,'2026-12-02 09:55:40'),
(653,159,'owner','partner_save','partner','32','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:55:40'),
(654,160,'accounting','invoice_create','invoice','31','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:55:40'),
(655,160,'accounting','invoice_paid','invoice','31','',NULL,'127.0.0.1','{\"receipt_id\":31,\"amount\":14500000}',NULL,'2026-12-02 09:55:40'),
(656,160,'accounting','partner_commission_payout','partner','32','',NULL,'127.0.0.1','{\"amount\":410000,\"reference\":\"PAY-COM-32-20261202095540-928174\",\"journal_id\":126,\"include_saved\":true,\"rows\":2}',NULL,'2026-12-02 09:55:40'),
(657,161,'staff_ops','travel_advance_request','travel','31','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-02 09:55:40'),
(658,160,'accounting','travel_advance_paid','travel','31','',NULL,'127.0.0.1','{\"journal\":{\"id\":127,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 09:55:40'),
(659,161,'staff_ops','travel_lpj_submit','travel','31','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-02 09:55:40'),
(660,160,'accounting','travel_settlement','travel','31','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":128,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 09:55:40'),
(661,160,'accounting','legal_document_generate','legal','146','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-02 09:55:40'),
(662,160,'accounting','legal_document_generate','legal','147','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-02 09:55:40'),
(663,160,'accounting','legal_document_generate','legal','148','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-02 09:55:40'),
(664,160,'accounting','legal_document_generate','legal','149','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-02 09:55:40'),
(665,160,'accounting','legal_document_generate','legal','150','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-02 09:55:40'),
(666,159,'owner','impact_report','tenant','3','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 09:55:40'),
(668,159,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-02 09:55:40'),
(669,159,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-02 09:55:40'),
(670,159,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-02 09:55:40'),
(673,164,'staff_ops','crm_lead_save','lead','82','',NULL,'127.0.0.1','{\"status\":\"lead_baru\"}',NULL,'2026-12-02 10:01:32'),
(674,164,'staff_ops','crm_lead_save','lead','83','',NULL,'127.0.0.1','{\"status\":\"dihubungi\"}',NULL,'2026-12-02 10:01:32'),
(675,164,'staff_ops','crm_lead_save','lead','84','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 10:01:32'),
(676,164,'staff_ops','crm_lead_save','lead','85','',NULL,'127.0.0.1','{\"status\":\"trial\"}',NULL,'2026-12-02 10:01:32'),
(677,164,'staff_ops','crm_lead_save','lead','86','',NULL,'127.0.0.1','{\"status\":\"menunggu_bos\"}',NULL,'2026-12-02 10:01:32'),
(678,164,'staff_ops','crm_lead_save','lead','87','',NULL,'127.0.0.1','{\"status\":\"closing\"}',NULL,'2026-12-02 10:01:32'),
(679,164,'staff_ops','crm_lead_save','lead','88','',NULL,'127.0.0.1','{\"status\":\"batal\"}',NULL,'2026-12-02 10:01:32'),
(680,163,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-02 10:01:33'),
(681,164,'staff_ops','crm_lead_save','lead','89','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 10:01:33'),
(682,164,'staff_ops','crm_lead_save','lead','90','',NULL,'127.0.0.1','{\"status\":\"lead_baru\"}',NULL,'2026-12-02 10:01:33'),
(683,162,'owner','partner_save','partner','33','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:01:33'),
(684,162,'owner','partner_save','partner','33','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:01:33'),
(685,163,'accounting','quotation_create','quotation','31','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:01:33'),
(686,163,'accounting','invoice_create','invoice','32','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:01:33'),
(687,163,'accounting','invoice_paid','invoice','32','',NULL,'127.0.0.1','{\"receipt_id\":32,\"amount\":10500000}',NULL,'2026-12-02 10:01:33'),
(688,163,'accounting','partner_commission_payout','partner','33','',NULL,'127.0.0.1','{\"amount\":200000,\"reference\":\"PAY-COM-33-20261202100133-219557\",\"journal_id\":131,\"include_saved\":false,\"rows\":1}',NULL,'2026-12-02 10:01:33'),
(689,163,'accounting','partner_commission_payout','partner','33','',NULL,'127.0.0.1','{\"amount\":450000,\"reference\":\"PAY-COM-33-20261202100133-41C4F2\",\"journal_id\":132,\"include_saved\":false,\"rows\":2}',NULL,'2026-12-02 10:01:33'),
(690,162,'owner','partner_save','partner','34','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:01:33'),
(691,163,'accounting','invoice_create','invoice','33','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:01:33'),
(692,163,'accounting','invoice_paid','invoice','33','',NULL,'127.0.0.1','{\"receipt_id\":33,\"amount\":14500000}',NULL,'2026-12-02 10:01:33'),
(693,163,'accounting','partner_commission_payout','partner','34','',NULL,'127.0.0.1','{\"amount\":410000,\"reference\":\"PAY-COM-34-20261202100133-CF2085\",\"journal_id\":135,\"include_saved\":true,\"rows\":2}',NULL,'2026-12-02 10:01:33'),
(694,164,'staff_ops','travel_advance_request','travel','32','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-02 10:01:33'),
(695,163,'accounting','travel_advance_paid','travel','32','',NULL,'127.0.0.1','{\"journal\":{\"id\":136,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 10:01:33'),
(696,164,'staff_ops','travel_lpj_submit','travel','32','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-02 10:01:33'),
(697,163,'accounting','travel_settlement','travel','32','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":137,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 10:01:33'),
(698,163,'accounting','legal_document_generate','legal','151','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-02 10:01:33'),
(699,163,'accounting','legal_document_generate','legal','152','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-02 10:01:33'),
(700,163,'accounting','legal_document_generate','legal','153','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-02 10:01:33'),
(701,163,'accounting','legal_document_generate','legal','154','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-02 10:01:33'),
(702,163,'accounting','legal_document_generate','legal','155','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-02 10:01:33'),
(703,162,'owner','impact_report','tenant','3','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:01:33'),
(705,162,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-02 10:01:33'),
(706,162,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-02 10:01:33'),
(707,162,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-02 10:01:33'),
(710,167,'staff_ops','crm_lead_save','lead','91','',NULL,'127.0.0.1','{\"status\":\"lead_baru\"}',NULL,'2026-12-02 10:07:42'),
(711,167,'staff_ops','crm_lead_save','lead','92','',NULL,'127.0.0.1','{\"status\":\"dihubungi\"}',NULL,'2026-12-02 10:07:42'),
(712,167,'staff_ops','crm_lead_save','lead','93','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 10:07:42'),
(713,167,'staff_ops','crm_lead_save','lead','94','',NULL,'127.0.0.1','{\"status\":\"trial\"}',NULL,'2026-12-02 10:07:42'),
(714,167,'staff_ops','crm_lead_save','lead','95','',NULL,'127.0.0.1','{\"status\":\"menunggu_bos\"}',NULL,'2026-12-02 10:07:42'),
(715,167,'staff_ops','crm_lead_save','lead','96','',NULL,'127.0.0.1','{\"status\":\"closing\"}',NULL,'2026-12-02 10:07:42'),
(716,167,'staff_ops','crm_lead_save','lead','97','',NULL,'127.0.0.1','{\"status\":\"batal\"}',NULL,'2026-12-02 10:07:42'),
(717,166,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-02 10:07:43'),
(718,167,'staff_ops','crm_lead_save','lead','98','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 10:07:43'),
(719,167,'staff_ops','crm_lead_save','lead','99','',NULL,'127.0.0.1','{\"status\":\"lead_baru\"}',NULL,'2026-12-02 10:07:43'),
(720,165,'owner','partner_save','partner','35','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:07:43'),
(721,165,'owner','partner_save','partner','35','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:07:43'),
(722,166,'accounting','quotation_create','quotation','32','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:07:43'),
(723,166,'accounting','invoice_create','invoice','34','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:07:43'),
(724,166,'accounting','invoice_paid','invoice','34','',NULL,'127.0.0.1','{\"receipt_id\":34,\"amount\":10500000}',NULL,'2026-12-02 10:07:43'),
(725,166,'accounting','partner_commission_payout','partner','35','',NULL,'127.0.0.1','{\"amount\":200000,\"reference\":\"PAY-COM-35-20261202100743-B70BBD\",\"journal_id\":140,\"include_saved\":false,\"rows\":1}',NULL,'2026-12-02 10:07:43'),
(726,166,'accounting','partner_commission_payout','partner','35','',NULL,'127.0.0.1','{\"amount\":450000,\"reference\":\"PAY-COM-35-20261202100743-D1F5FB\",\"journal_id\":141,\"include_saved\":false,\"rows\":2}',NULL,'2026-12-02 10:07:43'),
(727,165,'owner','partner_save','partner','36','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:07:43'),
(728,166,'accounting','invoice_create','invoice','35','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:07:43'),
(729,166,'accounting','invoice_paid','invoice','35','',NULL,'127.0.0.1','{\"receipt_id\":35,\"amount\":14500000}',NULL,'2026-12-02 10:07:43'),
(730,166,'accounting','partner_commission_payout','partner','36','',NULL,'127.0.0.1','{\"amount\":410000,\"reference\":\"PAY-COM-36-20261202100743-0AFB57\",\"journal_id\":144,\"include_saved\":true,\"rows\":2}',NULL,'2026-12-02 10:07:43'),
(731,167,'staff_ops','travel_advance_request','travel','33','',NULL,'127.0.0.1','{\"amount\":1500000}',NULL,'2026-12-02 10:07:43'),
(732,166,'accounting','travel_advance_paid','travel','33','',NULL,'127.0.0.1','{\"journal\":{\"id\":145,\"debit\":1500000,\"credit\":1500000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 10:07:43'),
(733,167,'staff_ops','travel_lpj_submit','travel','33','',NULL,'127.0.0.1','{\"lpj_amount\":1700000}',NULL,'2026-12-02 10:07:43'),
(734,166,'accounting','travel_settlement','travel','33','',NULL,'127.0.0.1','{\"type\":\"reimburse_to_employee\",\"amount\":200000,\"journal\":{\"id\":146,\"debit\":1700000,\"credit\":1700000,\"balanced\":true,\"idempotent\":false}}',NULL,'2026-12-02 10:07:43'),
(735,166,'accounting','legal_document_generate','legal','156','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-02 10:07:43'),
(736,166,'accounting','legal_document_generate','legal','157','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-02 10:07:43'),
(737,166,'accounting','legal_document_generate','legal','158','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-02 10:07:43'),
(738,166,'accounting','legal_document_generate','legal','159','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-02 10:07:43'),
(739,166,'accounting','legal_document_generate','legal','160','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-02 10:07:43'),
(740,165,'owner','impact_report','tenant','3','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:07:43'),
(742,165,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-02 10:07:43'),
(743,165,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-02 10:07:43'),
(744,165,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-02 10:07:43'),
(747,170,'staff_ops','crm_lead_save','lead','100','',NULL,'127.0.0.1','{\"status\":\"lead_baru\"}',NULL,'2026-12-02 10:23:07'),
(748,170,'staff_ops','crm_lead_save','lead','101','',NULL,'127.0.0.1','{\"status\":\"dihubungi\"}',NULL,'2026-12-02 10:23:07'),
(749,170,'staff_ops','crm_lead_save','lead','102','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 10:23:07'),
(750,170,'staff_ops','crm_lead_save','lead','103','',NULL,'127.0.0.1','{\"status\":\"trial\"}',NULL,'2026-12-02 10:23:07'),
(751,170,'staff_ops','crm_lead_save','lead','104','',NULL,'127.0.0.1','{\"status\":\"menunggu_bos\"}',NULL,'2026-12-02 10:23:07'),
(752,170,'staff_ops','crm_lead_save','lead','105','',NULL,'127.0.0.1','{\"status\":\"closing\"}',NULL,'2026-12-02 10:23:07'),
(753,170,'staff_ops','crm_lead_save','lead','106','',NULL,'127.0.0.1','{\"status\":\"batal\"}',NULL,'2026-12-02 10:23:07'),
(754,169,'accounting','payroll_post','payroll','0','',NULL,'127.0.0.1','{\"net_salary\":1000000}',NULL,'2026-12-02 10:23:08'),
(755,170,'staff_ops','crm_lead_save','lead','107','',NULL,'127.0.0.1','{\"status\":\"jadwal_demo\"}',NULL,'2026-12-02 10:23:08'),
(756,168,'owner','partner_save','partner','37','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:23:08'),
(757,168,'owner','partner_save','partner','37','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:23:08'),
(758,169,'accounting','invoice_create','invoice','36','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:23:08'),
(759,168,'owner','partner_save','partner','38','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:23:08'),
(760,169,'accounting','legal_document_generate','legal','161','',NULL,'127.0.0.1','{\"doc_type\":\"pks_spk\"}',NULL,'2026-12-02 10:23:08'),
(761,169,'accounting','legal_document_generate','legal','162','',NULL,'127.0.0.1','{\"doc_type\":\"mou_moa\"}',NULL,'2026-12-02 10:23:08'),
(762,169,'accounting','legal_document_generate','legal','163','',NULL,'127.0.0.1','{\"doc_type\":\"partner_agreement\"}',NULL,'2026-12-02 10:23:08'),
(763,169,'accounting','legal_document_generate','legal','164','',NULL,'127.0.0.1','{\"doc_type\":\"domain_sch_id\"}',NULL,'2026-12-02 10:23:08'),
(764,169,'accounting','legal_document_generate','legal','165','',NULL,'127.0.0.1','{\"doc_type\":\"bast\"}',NULL,'2026-12-02 10:23:08'),
(765,168,'owner','impact_report','tenant','3','',NULL,'127.0.0.1','[]',NULL,'2026-12-02 10:23:08'),
(767,168,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"grace_warning\"}',NULL,'2026-12-02 10:23:08'),
(768,168,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"soft_readonly\"}',NULL,'2026-12-02 10:23:08'),
(769,168,'owner','tenant_suspend_lifecycle','tenant','3','',NULL,'127.0.0.1','{\"stage\":\"active\"}',NULL,'2026-12-02 10:23:08');
/*!40000 ALTER TABLE `saas_owner_audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_owner_password_resets`
--

DROP TABLE IF EXISTS `saas_owner_password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_owner_password_resets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `owner_user_id` int(10) unsigned NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_owner_reset` (`owner_user_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_owner_password_resets`
--

LOCK TABLES `saas_owner_password_resets` WRITE;
/*!40000 ALTER TABLE `saas_owner_password_resets` DISABLE KEYS */;
/*!40000 ALTER TABLE `saas_owner_password_resets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_owner_users`
--

DROP TABLE IF EXISTS `saas_owner_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_owner_users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nama` varchar(120) NOT NULL,
  `role` enum('owner','accounting','staff_ops') NOT NULL DEFAULT 'staff_ops',
  `whatsapp` varchar(32) DEFAULT NULL,
  `otp_secret` varchar(64) DEFAULT NULL,
  `otp_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_owner_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=194 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_owner_users`
--

LOCK TABLES `saas_owner_users` WRITE;
/*!40000 ALTER TABLE `saas_owner_users` DISABLE KEYS */;
INSERT INTO `saas_owner_users` VALUES
(65,'owner','$2y$10$LfVu2jPJrt0P7v2S6hx.1uvZBSxA1/QVqaazejcVmzZRpGVpSmvM.','Pemilik Nalarist','owner','6285175212285',NULL,0,1,'2026-12-01 05:34:15','2026-12-02 07:09:16'),
(66,'accounting','$2y$10$5ndCQqOcqD4NWCUpVTBOvu0j6DzVJ12mpdkaTqM3Ql55QEVq0FYnO','Departemen Keuangan','accounting',NULL,NULL,0,1,'2026-12-01 05:34:15','2026-12-01 05:34:15'),
(67,'staff','$2y$10$wVu6wF8ShdIHfZzLoSe9k.hp9K6CVte0Sp4zJ1YPTr.aNoJSR3sbi','Staf Operasional','staff_ops',NULL,NULL,0,1,'2026-12-01 05:34:15','2026-12-01 05:34:15'),
(192,'b1850f228','$2y$10$qK7KtFgixRV2BBrNs956OuYvtn31YXYoNytPdukMzCm0qT89YPQsK','B18 owner','owner',NULL,NULL,0,1,'2026-12-02 12:37:06','2026-12-02 12:37:06'),
(193,'b18f1a2fb','$2y$10$AelIYzq1.hoDI9i5eTBRKeQOTpkaXkuNRpn.gEcUN5uCy/NPqCDOi','B18 account','accounting',NULL,NULL,0,1,'2026-12-02 12:37:06','2026-12-02 12:37:06');
/*!40000 ALTER TABLE `saas_owner_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_packages`
--

DROP TABLE IF EXISTS `saas_packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_packages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(32) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `harga_bulanan` int(10) unsigned NOT NULL DEFAULT 0,
  `harga_tahunan` int(10) unsigned NOT NULL DEFAULT 0,
  `max_siswa` int(10) unsigned NOT NULL DEFAULT 250,
  `ai_quota_monthly` int(10) unsigned NOT NULL DEFAULT 100,
  `include_custom_domain` tinyint(1) NOT NULL DEFAULT 0,
  `features_json` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `package_code` varchar(80) NOT NULL,
  `package_name` varchar(160) NOT NULL,
  `tagline` varchar(190) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `target_segment` varchar(190) DEFAULT NULL,
  `price_monthly` decimal(14,2) NOT NULL DEFAULT 0.00,
  `price_annual` decimal(14,2) NOT NULL DEFAULT 0.00,
  `setup_fee` decimal(14,2) NOT NULL DEFAULT 0.00,
  `min_siswa` int(10) unsigned NOT NULL DEFAULT 0,
  `include_exambrowser` tinyint(1) NOT NULL DEFAULT 0,
  `badge_text` varchar(80) DEFAULT NULL,
  `is_highlighted` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `setup_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `exam_browser` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`),
  UNIQUE KEY `uq_saas_packages_package_code` (`package_code`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_packages`
--

LOCK TABLES `saas_packages` WRITE;
/*!40000 ALTER TABLE `saas_packages` DISABLE KEYS */;
INSERT INTO `saas_packages` VALUES
(1,'rintisan','Paket Rintisan',250000,2500000,100,30,0,'{\"akademik\":true,\"elearning\":true,\"cbt\":true,\"rapor\":true,\"presensi\":false,\"orangtua\":false,\"keuangan\":false,\"wakamad\":false,\"ai\":true}','2026-11-26 00:02:18','rintisan','Paket Rintisan',NULL,NULL,NULL,250000.00,2500000.00,0.00,0,0,NULL,0,1,0,0.00,0,1,'2026-12-02 10:23:07'),
(2,'tumbuh','Paket Tumbuh',450000,4500000,300,60,0,'{\"akademik\":true,\"elearning\":true,\"cbt\":true,\"rapor\":true,\"presensi\":true,\"orangtua\":true,\"keuangan\":true,\"wakamad\":false,\"ai\":true}','2026-11-26 00:02:18','tumbuh','Paket Tumbuh',NULL,NULL,NULL,450000.00,4500000.00,0.00,0,0,NULL,0,1,0,0.00,0,1,'2026-12-02 10:23:07'),
(3,'maju','Paket Maju',750000,7500000,600,150,1,'{\"akademik\":true,\"elearning\":true,\"cbt\":true,\"rapor\":true,\"presensi\":true,\"orangtua\":true,\"keuangan\":true,\"wakamad\":true,\"ai\":true}','2026-11-26 00:02:18','maju','Paket Maju',NULL,NULL,NULL,750000.00,7500000.00,0.00,0,0,NULL,0,1,0,0.00,0,1,'2026-12-02 10:23:07');
/*!40000 ALTER TABLE `saas_packages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_partner_commissions`
--

DROP TABLE IF EXISTS `saas_partner_commissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_partner_commissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `partner_id` bigint(20) unsigned NOT NULL,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `invoice_id` int(10) unsigned DEFAULT NULL,
  `commission_type` enum('setup','recurring','association') NOT NULL,
  `base_amount` decimal(14,2) NOT NULL,
  `percent` decimal(5,2) NOT NULL,
  `commission_amount` decimal(14,2) NOT NULL,
  `status` enum('held','waiting_clearance','saved_balance','ready_to_payout','paid','cancelled') NOT NULL DEFAULT 'held',
  `payout_reference` varchar(80) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `invoice_paid_at` datetime DEFAULT NULL,
  `eligible_payout_at` datetime DEFAULT NULL,
  `school_tier` varchar(24) NOT NULL DEFAULT 'default',
  `package_name` varchar(120) DEFAULT NULL,
  `paid_out_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_partner_status` (`partner_id`,`status`),
  KEY `idx_invoice` (`invoice_id`)
) ENGINE=InnoDB AUTO_INCREMENT=97 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_partner_commissions`
--

LOCK TABLES `saas_partner_commissions` WRITE;
/*!40000 ALTER TABLE `saas_partner_commissions` DISABLE KEYS */;
INSERT INTO `saas_partner_commissions` VALUES
(55,30,3,29,'setup',3000000.00,70.00,2100000.00,'ready_to_payout',NULL,NULL,'2026-12-02 09:42:00','2026-12-02 09:42:00','unggulan','Paket Unggulan',0.00,'2026-12-02 09:42:00'),
(56,30,3,29,'recurring',12500000.00,15.00,1875000.00,'ready_to_payout',NULL,NULL,'2026-12-02 09:42:00','2026-12-02 09:42:00','unggulan','Paket Unggulan',0.00,'2026-12-02 09:42:00');
/*!40000 ALTER TABLE `saas_partner_commissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_partners`
--

DROP TABLE IF EXISTS `saas_partners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_partners` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `nama` varchar(160) NOT NULL,
  `partner_type` enum('referral','implementator','association') NOT NULL,
  `contact_name` varchar(120) DEFAULT NULL,
  `no_wa` varchar(30) DEFAULT NULL,
  `setup_split_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `recurring_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `setup_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `recurring_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tier_rates_json` text DEFAULT NULL,
  `payout_delay_days` smallint(5) unsigned NOT NULL DEFAULT 0,
  `payout_mode` enum('direct','saved') NOT NULL DEFAULT 'direct',
  `saving_goal_label` varchar(120) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_partner_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_partners`
--

LOCK TABLES `saas_partners` WRITE;
/*!40000 ALTER TABLE `saas_partners` DISABLE KEYS */;
INSERT INTO `saas_partners` VALUES
(25,'001','Subhan Fauzi','referral','','',65.00,15.00,65.00,15.00,NULL,0,'direct',NULL,1,'2026-12-02 00:32:29');
/*!40000 ALTER TABLE `saas_partners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_payroll`
--

DROP TABLE IF EXISTS `saas_payroll`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_payroll` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` int(10) unsigned NOT NULL,
  `employee_name` varchar(120) NOT NULL,
  `ym` varchar(7) NOT NULL,
  `gross_salary` decimal(14,2) NOT NULL,
  `deduction` decimal(14,2) NOT NULL DEFAULT 0.00,
  `net_salary` decimal(14,2) NOT NULL,
  `status` enum('draft','posted','paid','cancelled') NOT NULL DEFAULT 'draft',
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payroll` (`employee_id`,`ym`),
  KEY `idx_ym` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_payroll`
--

LOCK TABLES `saas_payroll` WRITE;
/*!40000 ALTER TABLE `saas_payroll` DISABLE KEYS */;
INSERT INTO `saas_payroll` VALUES
(4,1,'Owner','2026-12',1000000.00,0.00,1000000.00,'posted',NULL,'2026-12-01 01:45:55');
/*!40000 ALTER TABLE `saas_payroll` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_public_rate_limit`
--

DROP TABLE IF EXISTS `saas_public_rate_limit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_public_rate_limit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `rate_key` char(64) NOT NULL,
  `scope` varchar(60) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rate_key_created` (`rate_key`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_public_rate_limit`
--

LOCK TABLES `saas_public_rate_limit` WRITE;
/*!40000 ALTER TABLE `saas_public_rate_limit` DISABLE KEYS */;
INSERT INTO `saas_public_rate_limit` VALUES
(46,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-01 16:47:50'),
(47,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-01 18:06:16'),
(48,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-01 18:06:57'),
(49,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-01 18:08:09'),
(50,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-01 20:13:37'),
(51,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-01 20:17:38'),
(52,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-01 20:18:28'),
(53,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-01 20:19:25'),
(54,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-01 20:20:55'),
(57,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-01 20:34:10'),
(58,'4d6db34cad3d25afb9ee36c119f09cfa326bcc16f12a04a9468bccaa16792ce2','saas_owner_password_reset_request','2026-12-02 07:00:25'),
(59,'4900253765d9278ae47dd0524e8908677d54fdbe44c358f4ed64f0cd39f16bf1','saas_owner_password_reset_request','2026-12-02 07:00:25'),
(62,'c7f3f61d01ba74176940ec9455ffcc187dc108f9e392902ce066243475c8065f','saas_lead','2026-12-02 09:24:07'),
(63,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-02 09:42:23'),
(64,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-02 09:49:19'),
(65,'f60a388a36334e7f2c194537dae49c11800747d2c0c7da84d1e905d42f74a644','saas_owner_password_reset_request','2026-12-02 12:00:59'),
(66,'4900253765d9278ae47dd0524e8908677d54fdbe44c358f4ed64f0cd39f16bf1','saas_owner_password_reset_request','2026-12-02 12:00:59'),
(67,'f60a388a36334e7f2c194537dae49c11800747d2c0c7da84d1e905d42f74a644','saas_owner_password_reset_request','2026-12-02 12:01:16'),
(68,'4900253765d9278ae47dd0524e8908677d54fdbe44c358f4ed64f0cd39f16bf1','saas_owner_password_reset_request','2026-12-02 12:01:16'),
(70,'33f006849772a12f43a13c21a5684e4efefa39178d2d78478955371d48977f54','saas_owner_login','2026-12-02 12:37:09');
/*!40000 ALTER TABLE `saas_public_rate_limit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_quotations`
--

DROP TABLE IF EXISTS `saas_quotations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_quotations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `lead_id` int(10) unsigned DEFAULT NULL,
  `quotation_number` varchar(60) NOT NULL,
  `termin` enum('monthly','semester_bos','annual','bridge_spk_bos') NOT NULL,
  `setup_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `subscription_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `ai_topup_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `partner_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('draft','sent','accepted','converted','cancelled') NOT NULL DEFAULT 'draft',
  `valid_until` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `package_code` varchar(80) DEFAULT NULL,
  `student_capacity` int(10) unsigned DEFAULT NULL,
  `student_count` int(10) unsigned DEFAULT NULL,
  `ai_quota_monthly` smallint(5) unsigned DEFAULT NULL,
  `full_features` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_quote_number` (`quotation_number`),
  KEY `idx_tenant` (`tenant_id`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_quotations`
--

LOCK TABLES `saas_quotations` WRITE;
/*!40000 ALTER TABLE `saas_quotations` DISABLE KEYS */;
INSERT INTO `saas_quotations` VALUES
(6,1,NULL,'QT-261201-1EF0C137','annual',3000000.00,12000000.00,500000.00,6,'converted','2026-12-15','2026-12-01 02:18:16',NULL,NULL,NULL,NULL,1),
(7,1,NULL,'QT-261201-8D02F675','annual',3000000.00,12000000.00,500000.00,7,'converted','2026-12-15','2026-12-01 02:21:24',NULL,NULL,NULL,NULL,1),
(8,1,NULL,'QT-261201-68189664','annual',3000000.00,12000000.00,500000.00,8,'converted','2026-12-15','2026-12-01 02:29:27',NULL,NULL,NULL,NULL,1),
(9,1,NULL,'QT-261201-EAA2D426','annual',3000000.00,12000000.00,500000.00,9,'converted','2026-12-15','2026-12-01 02:30:40',NULL,NULL,NULL,NULL,1),
(10,1,NULL,'QT-261201-60B16F77','annual',3000000.00,12000000.00,500000.00,10,'converted','2026-12-15','2026-12-01 02:33:15',NULL,NULL,NULL,NULL,1),
(11,1,NULL,'QT-261201-B6619B24','annual',3000000.00,12000000.00,500000.00,11,'converted','2026-12-15','2026-12-01 02:36:46',NULL,NULL,NULL,NULL,1),
(12,1,NULL,'QT-261201-53C22B16','annual',3000000.00,12000000.00,500000.00,12,'converted','2026-12-15','2026-12-01 02:39:31',NULL,NULL,NULL,NULL,1),
(13,1,NULL,'QT-261201-17293B21','annual',3000000.00,12000000.00,500000.00,13,'converted','2026-12-15','2026-12-01 10:01:39',NULL,NULL,NULL,NULL,1),
(14,1,NULL,'QT-261201-1600E23A','annual',3000000.00,12000000.00,500000.00,14,'converted','2026-12-15','2026-12-01 10:05:37',NULL,NULL,NULL,NULL,1),
(15,1,NULL,'QT-261201-14497937','annual',3000000.00,12000000.00,500000.00,15,'converted','2026-12-15','2026-12-01 10:08:19',NULL,NULL,NULL,NULL,1),
(16,1,NULL,'QT-261201-DEDEB426','annual',3000000.00,12000000.00,500000.00,16,'converted','2026-12-15','2026-12-01 18:06:15',NULL,NULL,NULL,NULL,1),
(17,1,NULL,'QT-261201-9EA6CECA','annual',3000000.00,12000000.00,500000.00,17,'converted','2026-12-15','2026-12-01 18:06:56',NULL,NULL,NULL,NULL,1),
(18,1,NULL,'QT-261201-3E675F64','annual',3000000.00,12000000.00,500000.00,18,'converted','2026-12-15','2026-12-01 18:08:09',NULL,NULL,NULL,NULL,1),
(19,1,NULL,'QT-261201-8B797E54','annual',3000000.00,12000000.00,500000.00,19,'converted','2026-12-15','2026-12-01 20:13:36',NULL,NULL,NULL,NULL,1),
(20,1,NULL,'QT-261201-E68A8DB4','annual',3000000.00,12000000.00,500000.00,20,'converted','2026-12-15','2026-12-01 20:17:35',NULL,NULL,NULL,NULL,1),
(21,1,NULL,'QT-261201-86361D55','annual',3000000.00,12000000.00,500000.00,21,'converted','2026-12-15','2026-12-01 20:18:24',NULL,NULL,NULL,NULL,1),
(22,1,NULL,'QT-261201-2D36E975','annual',3000000.00,12000000.00,500000.00,22,'converted','2026-12-15','2026-12-01 20:23:17',NULL,NULL,NULL,NULL,1),
(23,1,NULL,'QT-261201-56E131B2','annual',3000000.00,12000000.00,500000.00,23,'converted','2026-12-15','2026-12-01 20:27:42',NULL,NULL,NULL,NULL,1),
(24,1,NULL,'QT-261201-F2608F8A','annual',3000000.00,12000000.00,500000.00,24,'converted','2026-12-15','2026-12-01 20:34:07',NULL,NULL,NULL,NULL,1),
(29,3,NULL,'QT-261202-B3C7AB46','annual',3000000.00,12000000.00,500000.00,30,'converted','2026-12-16','2026-12-02 09:42:00',NULL,NULL,NULL,NULL,1),
(30,3,NULL,'QT-261202-345B318B','annual',2500000.00,7500000.00,500000.00,31,'converted','2026-12-16','2026-12-02 09:55:40','maju',600,400,150,1),
(31,3,NULL,'QT-261202-53ADACED','annual',2500000.00,7500000.00,500000.00,33,'converted','2026-12-16','2026-12-02 10:01:33','maju',600,400,150,1),
(32,3,NULL,'QT-261202-2FEEAB60','annual',2500000.00,7500000.00,500000.00,35,'converted','2026-12-16','2026-12-02 10:07:43','maju',600,400,150,1);
/*!40000 ALTER TABLE `saas_quotations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_receipts`
--

DROP TABLE IF EXISTS `saas_receipts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_receipts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint(20) unsigned NOT NULL,
  `receipt_number` varchar(60) NOT NULL,
  `received_amount` decimal(14,2) NOT NULL,
  `payment_method` varchar(40) DEFAULT NULL,
  `payment_reference` varchar(120) DEFAULT NULL,
  `received_at` datetime NOT NULL,
  `received_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_receipt` (`receipt_number`),
  UNIQUE KEY `uq_invoice_receipt` (`invoice_id`)
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_receipts`
--

LOCK TABLES `saas_receipts` WRITE;
/*!40000 ALTER TABLE `saas_receipts` DISABLE KEYS */;
INSERT INTO `saas_receipts` VALUES
(6,6,'RCT-261201-4F0D953D',15500000.00,'bank','B17-PAID','2026-12-01 02:18:16',25),
(7,7,'RCT-261201-ECAEB853',15500000.00,'bank','B17-PAID','2026-12-01 02:21:24',32),
(8,8,'RCT-261201-4F91FCF4',15500000.00,'bank','B17-PAID','2026-12-01 02:29:28',37),
(9,9,'RCT-261201-06C36180',15500000.00,'bank','B17-PAID','2026-12-01 02:30:40',42),
(10,10,'RCT-261201-B9AB4C37',15500000.00,'bank','B17-PAID','2026-12-01 02:33:15',49),
(11,11,'RCT-261201-9DAADAAF',15500000.00,'bank','B17-PAID','2026-12-01 02:36:46',54),
(12,12,'RCT-261201-071DC629',15500000.00,'bank','B17-PAID','2026-12-01 02:39:31',59),
(13,13,'RCT-261201-88DA0E6B',15500000.00,'bank','B17-PAID','2026-12-01 10:01:39',69),
(14,14,'RCT-261201-D6E11200',15500000.00,'bank','B17-PAID','2026-12-01 10:05:37',72),
(15,15,'RCT-261201-7D467E0E',15500000.00,'bank','B17-PAID','2026-12-01 10:08:19',75),
(16,16,'RCT-261201-AF8D01D3',15500000.00,'bank','B17-PAID','2026-12-01 18:06:15',88),
(17,17,'RCT-261201-D7B968ED',15500000.00,'bank','B17-PAID','2026-12-01 18:06:56',93),
(18,18,'RCT-261201-21A6A48E',15500000.00,'bank','B17-PAID','2026-12-01 18:08:09',98),
(19,19,'RCT-261201-5559891B',15500000.00,'bank','B17-PAID','2026-12-01 20:13:36',103),
(20,20,'RCT-261201-595D3AEF',15500000.00,'bank','B17-PAID','2026-12-01 20:17:35',108),
(21,21,'RCT-261201-49F54FE3',15500000.00,'bank','B17-PAID','2026-12-01 20:18:24',113),
(22,22,'RCT-261201-5DB693D2',15500000.00,'bank','B17-PAID','2026-12-01 20:23:17',126),
(23,23,'RCT-261201-1770D968',15500000.00,'bank','B17-PAID','2026-12-01 20:27:42',131),
(24,24,'RCT-261201-EBBE8192',15500000.00,'bank','B17-PAID','2026-12-01 20:34:07',136),
(25,25,'RCT-261202-FAD62906',15500000.00,'bank','B17-PAID','2026-12-02 01:02:59',141),
(26,26,'RCT-261202-F018451B',15500000.00,'bank','B17-PAID','2026-12-02 08:19:29',144),
(27,27,'RCT-261202-38237885',15500000.00,'bank','B17-PAID','2026-12-02 09:24:07',147),
(28,28,'RCT-261202-1693F795',15500000.00,'bank','B17-PAID','2026-12-02 09:25:39',150),
(29,29,'RCT-261202-D50ED4DB',15500000.00,'bank','B17-PAID','2026-12-02 09:42:00',153),
(30,30,'RCT-261202-3F585B52',10500000.00,'bank','B17-PAID','2026-12-02 09:55:40',160),
(31,31,'RCT-261202-90B04636',14500000.00,'bank','B17-SAVED-PAID','2026-12-02 09:55:40',160),
(32,32,'RCT-261202-35BC4A10',10500000.00,'bank','B17-PAID','2026-12-02 10:01:33',163),
(33,33,'RCT-261202-040C50E4',14500000.00,'bank','B17-SAVED-PAID','2026-12-02 10:01:33',163),
(34,34,'RCT-261202-231E6BF3',10500000.00,'bank','B17-PAID','2026-12-02 10:07:43',166),
(35,35,'RCT-261202-A32DBC7F',14500000.00,'bank','B17-SAVED-PAID','2026-12-02 10:07:43',166);
/*!40000 ALTER TABLE `saas_receipts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_sop_checklists`
--

DROP TABLE IF EXISTS `saas_sop_checklists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_sop_checklists` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `sop_code` varchar(30) NOT NULL,
  `title` varchar(160) NOT NULL,
  `checklist_json` text NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sop_code` (`sop_code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_sop_checklists`
--

LOCK TABLES `saas_sop_checklists` WRITE;
/*!40000 ALTER TABLE `saas_sop_checklists` DISABLE KEYS */;
INSERT INTO `saas_sop_checklists` VALUES
(1,'SOP-SALES-15','SOP Sales 15 Menit','[\"Kualifikasi kebutuhan\",\"Tunjukkan modul inti\",\"Jadwalkan demo\",\"Catat follow-up\",\"Minta keputusan/BOs\"]',1,'2026-12-01 01:37:13'),
(2,'SOP-ONBOARD-H2','SOP Onboarding H-2 Import & Pelatihan 3 Hari','[\"Cek backup\",\"Uji Dapodik/EMIS\",\"Kelas & akun guru\",\"Pelatihan hari 1-3\",\"Serah terima BAST\"]',1,'2026-12-01 01:37:13'),
(3,'SOP-HELPDESK','SOP Helpdesk SLA','[\"Triase 3 level\",\"Prioritas server/CBT\",\"Penyelesaian pertama\",\"Escalation owner\",\"Closure + konfirmasi\"]',1,'2026-12-01 01:37:13'),
(4,'SOP-KASBON-H2','SOP Keuangan/Kasbon H+2','[\"Pengajuan alasan\",\"Approval owner/accounting\",\"Pencairan\",\"LPJ & struk\",\"Settlement/refund/reimburse\"]',1,'2026-12-01 01:37:13'),
(5,'SOP-SECURITY','SOP Keamanan & Larangan Update Jam Sekolah','[\"Jadwalkan luar jam CBT\",\"Backup sebelum perubahan\",\"Schema dry-run\",\"Rollback siap\",\"Audit log\"]',1,'2026-12-01 01:37:13');
/*!40000 ALTER TABLE `saas_sop_checklists` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_superadmins`
--

DROP TABLE IF EXISTS `saas_superadmins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_superadmins` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nama` varchar(120) NOT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_superadmins`
--

LOCK TABLES `saas_superadmins` WRITE;
/*!40000 ALTER TABLE `saas_superadmins` DISABLE KEYS */;
INSERT INTO `saas_superadmins` VALUES
(1,'owner','$2y$10$LfVu2jPJrt0P7v2S6hx.1uvZBSxA1/QVqaazejcVmzZRpGVpSmvM.','SaaS Owner','2026-11-26 00:44:58','2026-11-26 00:02:18');
/*!40000 ALTER TABLE `saas_superadmins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_tax_recap`
--

DROP TABLE IF EXISTS `saas_tax_recap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_tax_recap` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ym` varchar(7) NOT NULL,
  `gross_revenue` decimal(14,2) NOT NULL,
  `tax_rate` decimal(5,3) NOT NULL DEFAULT 0.500,
  `tax_amount` decimal(14,2) NOT NULL,
  `status` enum('draft','posted','paid') NOT NULL DEFAULT 'draft',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tax_ym` (`ym`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_tax_recap`
--

LOCK TABLES `saas_tax_recap` WRITE;
/*!40000 ALTER TABLE `saas_tax_recap` DISABLE KEYS */;
INSERT INTO `saas_tax_recap` VALUES
(5,'2026-12',15500000.00,0.500,77500.00,'draft','2026-12-01 02:18:17');
/*!40000 ALTER TABLE `saas_tax_recap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_tenants`
--

DROP TABLE IF EXISTS `saas_tenants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_tenants` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kode_tenant` varchar(40) NOT NULL,
  `nama_sekolah` varchar(150) NOT NULL,
  `db_name` varchar(80) NOT NULL,
  `package_id` int(10) unsigned NOT NULL,
  `status` enum('trial','active','grace_period','suspended','expired','grace_warning','soft_readonly') NOT NULL DEFAULT 'trial',
  `trial_ends_at` date DEFAULT NULL,
  `expired_at` date DEFAULT NULL,
  `max_siswa_override` int(10) unsigned DEFAULT NULL,
  `ai_mode` enum('managed','byok') NOT NULL DEFAULT 'managed',
  `ai_quota_bonus` int(10) unsigned NOT NULL DEFAULT 0,
  `ai_used_this_month` int(10) unsigned NOT NULL DEFAULT 0,
  `ai_quota_reset_ym` varchar(7) NOT NULL DEFAULT '',
  `storage_used_mb` decimal(10,2) NOT NULL DEFAULT 0.00,
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_demo` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_tenant` (`kode_tenant`),
  UNIQUE KEY `db_name` (`db_name`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_tenants`
--

LOCK TABLES `saas_tenants` WRITE;
/*!40000 ALTER TABLE `saas_tenants` DISABLE KEYS */;
INSERT INTO `saas_tenants` VALUES
(1,'mabojongjati','MA Bojongjati (Pilot)','nos_staging',3,'active',NULL,'2027-12-31',NULL,'byok',0,0,'2026-12',0.00,NULL,'2026-11-26 00:02:18',0),
(3,'demo','demo','nos_t_demo',3,'active','2026-12-26','2026-12-26',NULL,'managed',200,150,'2026-12',0.00,NULL,'2026-11-26 00:49:55',1);
/*!40000 ALTER TABLE `saas_tenants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_travel_advances`
--

DROP TABLE IF EXISTS `saas_travel_advances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_travel_advances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` int(10) unsigned NOT NULL,
  `employee_name` varchar(120) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `advance_amount` decimal(14,2) NOT NULL,
  `status` enum('draft','submitted','approved','paid','lpj_submitted','settled','rejected','cancelled') NOT NULL DEFAULT 'draft',
  `lpj_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `lpj_json` text DEFAULT NULL,
  `lpj_proof_path` varchar(255) DEFAULT NULL,
  `settlement_type` enum('none','refund_to_company','reimburse_to_employee') DEFAULT NULL,
  `settlement_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `paid_at` datetime DEFAULT NULL,
  `settled_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_employee_status` (`employee_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_travel_advances`
--

LOCK TABLES `saas_travel_advances` WRITE;
/*!40000 ALTER TABLE `saas_travel_advances` DISABLE KEYS */;
INSERT INTO `saas_travel_advances` VALUES
(6,123,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 02:18:16',NULL,'2026-12-01 02:18:16'),
(7,123,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 02:21:24',NULL,'2026-12-01 02:21:24'),
(8,123,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 02:29:28',NULL,'2026-12-01 02:29:28'),
(9,123,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 02:30:40',NULL,'2026-12-01 02:30:40'),
(10,123,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 02:33:15',NULL,'2026-12-01 02:33:15'),
(11,123,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 02:36:47',NULL,'2026-12-01 02:36:47'),
(12,123,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 02:39:31',NULL,'2026-12-01 02:39:31'),
(13,123,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 10:01:39',NULL,'2026-12-01 10:01:39'),
(14,123,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 10:05:37',NULL,'2026-12-01 10:05:37'),
(15,123,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 10:08:19',NULL,'2026-12-01 10:08:19'),
(16,84,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,NULL,NULL,'2026-12-01 16:47:49'),
(17,89,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 18:06:15',NULL,'2026-12-01 18:06:15'),
(18,94,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 18:06:56',NULL,'2026-12-01 18:06:56'),
(19,99,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 18:08:09',NULL,'2026-12-01 18:08:09'),
(20,104,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 20:13:36',NULL,'2026-12-01 20:13:36'),
(21,109,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 20:17:35',NULL,'2026-12-01 20:17:35'),
(22,114,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 20:18:25',NULL,'2026-12-01 20:18:24'),
(23,127,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 20:23:17',NULL,'2026-12-01 20:23:17'),
(24,132,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 20:27:42',NULL,'2026-12-01 20:27:42'),
(25,137,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-01 20:34:07',NULL,'2026-12-01 20:34:07'),
(26,142,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-02 01:02:59',NULL,'2026-12-02 01:02:59'),
(27,145,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-02 08:19:29',NULL,'2026-12-02 08:19:29'),
(28,148,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-02 09:24:07',NULL,'2026-12-02 09:24:07'),
(29,151,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-02 09:25:40',NULL,'2026-12-02 09:25:40'),
(30,154,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-02 09:42:00',NULL,'2026-12-02 09:42:00'),
(31,161,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-02 09:55:40',NULL,'2026-12-02 09:55:40'),
(32,164,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-02 10:01:33',NULL,'2026-12-02 10:01:33'),
(33,167,'B17 ops','Pelatihan implementasi 3 hari',1500000.00,'lpj_submitted',1700000.00,'[{\"name\":\"hotel\",\"amount\":800000},{\"name\":\"transport\",\"amount\":900000}]','uploads/b17/struk.jpg',NULL,0.00,'2026-12-02 10:07:43',NULL,'2026-12-02 10:07:43');
/*!40000 ALTER TABLE `saas_travel_advances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `school_feature_overrides`
--

DROP TABLE IF EXISTS `school_feature_overrides`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `school_feature_overrides` (
  `feature_key` varchar(50) NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`feature_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `school_feature_overrides`
--

LOCK TABLES `school_feature_overrides` WRITE;
/*!40000 ALTER TABLE `school_feature_overrides` DISABLE KEYS */;
/*!40000 ALTER TABLE `school_feature_overrides` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `school_settings_meta`
--

DROP TABLE IF EXISTS `school_settings_meta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `school_settings_meta` (
  `id_setting` int(11) NOT NULL,
  `jenjang_label` varchar(50) DEFAULT NULL,
  `naungan` varchar(50) DEFAULT NULL,
  `kabupaten` varchar(100) DEFAULT NULL,
  `kota_rapor` varchar(100) DEFAULT NULL,
  `tanggal_rapor` date DEFAULT NULL,
  `kop_surat` longtext DEFAULT NULL,
  `stempel` longtext DEFAULT NULL,
  `jenjang_code` varchar(10) DEFAULT NULL,
  `network_preset` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_setting`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `school_settings_meta`
--

LOCK TABLES `school_settings_meta` WRITE;
/*!40000 ALTER TABLE `school_settings_meta` DISABLE KEYS */;
/*!40000 ALTER TABLE `school_settings_meta` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `smk_pkl_grade`
--

DROP TABLE IF EXISTS `smk_pkl_grade`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `smk_pkl_grade` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `placement_id` int(11) NOT NULL,
  `aspek` varchar(80) NOT NULL,
  `nilai` decimal(5,2) NOT NULL DEFAULT 0.00,
  `deskripsi` text DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pkl_grade` (`placement_id`,`aspek`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `smk_pkl_grade`
--

LOCK TABLES `smk_pkl_grade` WRITE;
/*!40000 ALTER TABLE `smk_pkl_grade` DISABLE KEYS */;
/*!40000 ALTER TABLE `smk_pkl_grade` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `smk_pkl_placement`
--

DROP TABLE IF EXISTS `smk_pkl_placement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `smk_pkl_placement` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `perusahaan` varchar(150) NOT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `bidang` varchar(100) DEFAULT NULL,
  `pembimbing_sekolah` varchar(100) DEFAULT NULL,
  `pembimbing_industri` varchar(100) DEFAULT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `status` enum('direncanakan','berlangsung','selesai','dibatalkan') NOT NULL DEFAULT 'direncanakan',
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pkl_siswa_period` (`id_siswa`,`id_tp`,`id_smt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `smk_pkl_placement`
--

LOCK TABLES `smk_pkl_placement` WRITE;
/*!40000 ALTER TABLE `smk_pkl_placement` DISABLE KEYS */;
/*!40000 ALTER TABLE `smk_pkl_placement` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'nos_saas_master'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-02 12:37:09
